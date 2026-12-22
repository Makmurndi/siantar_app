<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public function order() { return $this->belongsTo(Order::class); }
}
