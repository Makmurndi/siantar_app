<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHOD = ['tunai' => 'Tunai (COD)', 'transfer' => 'Transfer bank', 'qris' => 'QRIS', 'ewallet' => 'E-wallet', 'dana' => 'DANA', 'ovo' => 'OVO', 'gopay' => 'GoPay'];
    public const STATUS = ['belum_bayar' => 'Belum bayar', 'lunas' => 'Lunas', 'gagal' => 'Gagal', 'refund' => 'Refund'];

    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn (self $p) => static::release($p));
        static::saving(function (self $p) {
            if ($p->status === 'lunas' && ! $p->paid_at) {
                $p->paid_at = now();
            }
        });
    }

    protected static function release(self $p): void
    {
        $target = $p->ride_order_id ? $p->rideOrder : $p->order;
        if (! $target) {
            return;
        }
        $total = $p->ride_order_id ? $target->total_amount : $target->total;
        $cod = $p->method === 'tunai' && $p->status === 'belum_bayar';
        if ($cod || ($p->status === 'lunas' && $target->paid_amount >= $total)) {
            $target->releaseFromPayment();
        }
    }

    public function order() { return $this->belongsTo(Order::class); }
    public function rideOrder() { return $this->belongsTo(RideOrder::class); }
}
