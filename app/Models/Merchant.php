<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'is_temporarily_closed' => 'boolean'];

    public function isOpenNow(): bool
    {
        return $this->is_active && ! $this->is_temporarily_closed
            && \App\Support\OpenHours::isOpen($this->opens_at, $this->closes_at);
    }

    public function user() { return $this->belongsTo(User::class); }
    public function products() { return $this->hasMany(FoodProduct::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function ratings() { return $this->hasMany(Rating::class); }
}
