<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RideOrderOffer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    public function rideOrder(): BelongsTo
    {
        return $this->belongsTo(RideOrder::class);
    }

    public function driverProfile(): BelongsTo
    {
        return $this->belongsTo(DriverProfile::class);
    }

    public function offeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'offered_by');
    }

    protected static function booted(): void
    {
        static::creating(fn (self $o) => abort_if((bool) RideOrder::whereKey($o->ride_order_id)->value('awaiting_payment'), 422, 'Pesanan belum dibayar.'));
    }
}
