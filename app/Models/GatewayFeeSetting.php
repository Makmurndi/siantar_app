<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewayFeeSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'percentage' => 'decimal:4',
        'fixed_amount' => 'integer',
        'tax_included' => 'boolean',
        'verified_at' => 'datetime',
    ];
}
