<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function products() { return $this->hasMany(FoodProduct::class); }
    public function orders() { return $this->hasMany(Order::class); }
}
