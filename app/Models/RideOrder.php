<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RideOrder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'pickup_latitude' => 'float',
        'pickup_longitude' => 'float',
        'destination_latitude' => 'float',
        'destination_longitude' => 'float',
        'distance_km' => 'float',
        'fare' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function driverProfile()
    {
        return $this->belongsTo(DriverProfile::class);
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
