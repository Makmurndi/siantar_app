<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodProduct extends Model
{
    protected $guarded = [];
    protected $casts = ['is_available' => 'boolean'];

    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function category() { return $this->belongsTo(FoodCategory::class, 'food_category_id'); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
}
