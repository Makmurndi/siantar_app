<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\RideOrderOffer;

class DriverProfile extends Model
{
    public const STATUS = ['tersedia' => 'Tersedia', 'mengantar' => 'Sedang mengantar', 'offline' => 'Offline'];

    protected $guarded = [];
    protected $casts = ['license_expires_at' => 'date', 'is_active' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function vehicles() { return $this->hasMany(Vehicle::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function ratings() { return $this->hasMany(Rating::class); }

    public function getAverageRatingAttribute(): float
    {
        return round((float) $this->ratings()->avg('score'), 1);
    }
    public function rideOrderOffers()
    {
        return $this->hasMany(RideOrderOffer::class);
    }

    public function rideDriverLocation()
    {
        return $this->hasOne(RideDriverLocation::class);
    }
}
