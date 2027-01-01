<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        // Simpan salinan nama & harga produk agar riwayat pesanan tidak berubah saat menu diedit.
        static::saving(function (self $i) {
            if ($i->food_product_id && (! $i->name || ! $i->price)) {
                $p = FoodProduct::find($i->food_product_id);
                $i->name = $i->name ?: $p?->name;
                $i->price = $i->price ?: ($p?->price ?? 0);
            }
        });
    }

    public function order() { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(FoodProduct::class, 'food_product_id'); }
    public function rating() { return $this->hasOne(ItemRating::class); }
}
