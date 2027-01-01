<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RideOrder extends Model
{
    /** Batas waktu mencari driver sebelum pesanan otomatis dibatalkan. */
    public const DRIVER_SEARCH_MINUTES = 5;

    protected $guarded = [];

    protected $casts = [
        'pickup_latitude' => 'float',
        'pickup_longitude' => 'float',
        'destination_latitude' => 'float',
        'destination_longitude' => 'float',
        'distance_km' => 'float',
        'fare' => 'integer',
    ];

    /** Batalkan perjalanan yang terlalu lama tidak mendapat driver. */
    public static function expireOverdue(): int
    {
        static::where('awaiting_payment', true)->where('status', 'menunggu')
            ->where('created_at', '<=', now()->subMinutes(Order::PAYMENT_MINUTES))
            ->get()->each(function (self $ride) {
                $ride->update(['status' => 'batal']);
                $ride->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']);
            });

        $ids = static::where('status', 'menunggu')->whereNull('driver_profile_id')
            ->where('awaiting_payment', false)
            ->whereRaw('COALESCE(released_at, created_at) <= ?', [now()->subMinutes(self::DRIVER_SEARCH_MINUTES)])
            ->pluck('id');

        return $ids->filter(fn ($id) => \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $ride = static::whereKey($id)->lockForUpdate()->first();
            if (! $ride || $ride->status !== 'menunggu' || $ride->driver_profile_id) {
                return false;
            }
            // Driver yang sedang ditawari diberi kesempatan sampai tawarannya habis.
            if ($ride->offers()->where('status', 'pending')->where('expires_at', '>', now())->exists()) {
                return false;
            }
            $ride->update(['status' => 'batal']);
            $ride->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']);

            return true;
        }))->count();
    }

    public function releaseFromPayment(): void
    {
        if ($this->awaiting_payment && $this->status === 'menunggu') {
            $this->update(['awaiting_payment' => false, 'released_at' => now()]);
        }
    }

    protected static function booted(): void
    {
        static::creating(function (self $r) {
            $setting = ServiceFeeSetting::current();
            $r->service_fee = $setting->charge();
            $r->ppn_amount = $setting->ppn();
        });
        static::saving(function (self $r) {
            $r->total_amount = (int) $r->fare + (int) $r->service_fee + (int) $r->ppn_amount;
        });
        // Tarif berubah (mis. tarif hujan): tagihan yang belum dibayar ikut berubah.
        static::updated(function (self $r) {
            if ($r->wasChanged('total_amount')) {
                $r->payments()->where('status', 'belum_bayar')->update(['amount' => $r->total_amount]);
            }
        });
    }

    public function rating()
    {
        return $this->hasOne(Rating::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function driverProfile()
    {
        return $this->belongsTo(DriverProfile::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getPaidAmountAttribute(): int
    {
        return (int) $this->payments()->where('status', 'lunas')->sum('amount');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(RideOrderOffer::class);
    }
    public function driverLocation()
    {
        return $this->hasOne(RideDriverLocation::class);
    }
}