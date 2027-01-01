<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jastip extends Model
{
    protected $fillable = ['user_id', 'driver_profile_id', 'items', 'buy_address', 'address', 'distance_km', 'ongkos', 'status', 'offered_driver_id', 'offered_at', 'searching_since', 'tried'];

    protected $casts = ['items' => 'array', 'tried' => 'array', 'offered_at' => 'datetime', 'searching_since' => 'datetime'];

    public function rating() { return $this->hasOne(Rating::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function driverProfile() { return $this->belongsTo(DriverProfile::class); }
}
