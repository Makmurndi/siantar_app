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

    /** Waktu warung untuk menekan Terima / Tolak. */
    public const MERCHANT_RESPONSE_MINUTES = 3;

    /** Batas pelanggan membayar pesanan non-tunai. */
    public const PAYMENT_MINUTES = 15;

    /** Batas mencari driver, dihitung sejak warung menekan Terima. */
    public const DRIVER_SEARCH_MINUTES = 5;

    protected $guarded = [];

    protected $casts = [
        'merchant_deadline_at' => 'datetime',
        'offer_expires_at' => 'datetime',
        'tried_driver_ids' => 'array',
    ];

    /** Batalkan pesanan yang tidak direspons warung tepat waktu. */
    public static function expireOverdue(): int
    {
        static::where('awaiting_payment', true)->where('status', 'menunggu')
            ->where('created_at', '<=', now()->subMinutes(self::PAYMENT_MINUTES))
            ->get()->each->batalkan('Tidak dibayar dalam ' . self::PAYMENT_MINUTES . ' menit');

        return static::expireUnanswered() + static::expireWithoutDriver();
    }

    private static function expireWithoutDriver(): int
    {
        $limit = now()->subMinutes(self::DRIVER_SEARCH_MINUTES);
        $ids = static::where('status', 'diproses')->whereNull('driver_profile_id')
            ->whereHas('statusHistories', fn ($q) => $q->where('status', 'diproses')->where('created_at', '<=', $limit))
            ->pluck('id');

        return $ids->filter(fn ($id) => \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $order = static::whereKey($id)->lockForUpdate()->first();
            if (! $order || $order->status !== 'diproses' || $order->driver_profile_id) {
                return false;
            }
            // Driver yang sedang ditawari diberi kesempatan sampai tawarannya habis.
            if ($order->offered_driver_id && $order->offer_expires_at && \Illuminate\Support\Carbon::parse($order->offer_expires_at)->isFuture()) {
                return false;
            }
            $order->batalkan('Tidak ada driver dalam ' . self::DRIVER_SEARCH_MINUTES . ' menit');

            return true;
        }))->count();
    }

    private static function expireUnanswered(): int
    {
        $ids = static::where('status', 'menunggu')->where('merchant_deadline_at', '<=', now())->pluck('id');

        return $ids->filter(fn ($id) => \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $order = static::whereKey($id)->lockForUpdate()->first();
            if (! $order || $order->status !== 'menunggu') {
                return false;
            }
            $order->batalkan('Warung tidak merespons dalam ' . self::MERCHANT_RESPONSE_MINUTES . ' menit');

            return true;
        }))->count();
    }

    public function batalkan(string $reason): void
    {
        $this->update(['status' => 'batal', 'cancel_reason' => $reason]);
        $this->statusHistories()->where('status', 'batal')->latest('id')->first()?->update(['note' => $reason]);
        $this->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']);
    }

    /** Pembayaran sudah masuk (atau diganti COD): teruskan ke warung. */
    public function releaseFromPayment(): void
    {
        if (! $this->awaiting_payment || $this->status !== 'menunggu') {
            return;
        }
        $this->update([
            'awaiting_payment' => false,
            'merchant_deadline_at' => now()->addMinutes(self::MERCHANT_RESPONSE_MINUTES),
        ]);
        if ($userId = $this->merchant?->user_id) {
            \App\Events\MerchantOrderCreated::dispatch((int) $userId, (int) $this->id, (string) $this->code);
        }
    }

    protected static function booted(): void
    {
        static::creating(function (self $o) {
            if (! $o->code) {
                $o->code = 'SA' . now()->format('ymd') . strtoupper(Str::random(4));
            }
            if (($o->status ?? 'menunggu') === 'menunggu') {
                $o->merchant_deadline_at = now()->addMinutes(self::MERCHANT_RESPONSE_MINUTES);
            }
            // Salinan biaya saat pesanan dibuat.
            $setting = ServiceFeeSetting::current();
            $o->service_fee = $setting->charge();
            $o->ppn_amount = $setting->ppn();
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
        $this->forceFill(['subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $subtotal + $fee + (int) $this->service_fee + (int) $this->ppn_amount])->saveQuietly();
    }
}
