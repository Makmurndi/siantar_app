<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    protected $guarded = [];

    public function order() { return $this->belongsTo(Order::class); }
    public function rideOrder() { return $this->belongsTo(RideOrder::class); }
    public function customer() { return $this->belongsTo(User::class, 'user_id'); }
    public function driverProfile() { return $this->belongsTo(DriverProfile::class); }
    public function merchant() { return $this->belongsTo(Merchant::class); }
}
