<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'diantar' => 'Diantar',
        'selesai' => 'Selesai', 'batal' => 'Batal',
    ];

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (self $o) {
            if (! $o->code) {
                $o->code = 'SA' . now()->format('ymd') . strtoupper(Str::random(4));
            }
        });
        // Setiap pesanan baru / perubahan status otomatis tercatat di order_status_histories.
        static::created(fn (self $o) => $o->statusHistories()->create(['status' => $o->status, 'note' => 'Pesanan dibuat']));
        static::updated(function (self $o) {
            if ($o->wasChanged('status')) {
                $o->statusHistories()->create(['status' => $o->status]);
            }
        });
    }

    public function customer() { return $this->belongsTo(User::class, 'user_id'); }
    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function driverProfile() { return $this->belongsTo(DriverProfile::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function statusHistories() { return $this->hasMany(OrderStatusHistory::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function rating() { return $this->hasOne(Rating::class); }

    public function getPaidAmountAttribute(): int
    {
        return (int) $this->payments()->where('status', 'lunas')->sum('amount');
    }

    /** Hitung subtotal, ongkir (tarif aktif), dan total. */
    public function recalculate(): void
    {
        $subtotal = $this->items()->get()->sum(fn ($i) => $i->price * $i->quantity);
        $fee = Tariff::current()?->calculate((float) $this->distance_km) ?? 0;
        $this->forceFill(['subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $subtotal + $fee])->saveQuietly();
    }
}
