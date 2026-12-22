<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHOD = ['tunai' => 'Tunai (COD)', 'transfer' => 'Transfer bank', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'];
    public const STATUS = ['belum_bayar' => 'Belum bayar', 'lunas' => 'Lunas', 'gagal' => 'Gagal', 'refund' => 'Refund'];

    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            if ($p->status === 'lunas' && ! $p->paid_at) {
                $p->paid_at = now();
            }
        });
    }

    public function order() { return $this->belongsTo(Order::class); }
}
