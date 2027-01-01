<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan driver yang menolak pesanan, supaya Admin tahu. */
class DriverRejection extends Model
{
    protected $guarded = [];

    public function driverProfile() { return $this->belongsTo(DriverProfile::class); }

    public static function record(string $type, int $orderId, int $driverId): void
    {
        static::firstOrCreate(['type' => $type, 'order_id' => $orderId, 'driver_profile_id' => $driverId]);
    }

    /** Nama driver yang menolak satu pesanan. */
    public static function names(string $type, int $orderId): array
    {
        return static::with('driverProfile.user')
            ->where('type', $type)->where('order_id', $orderId)->oldest('id')->get()
            ->map(fn (self $r) => $r->driverProfile?->user?->name ?? 'Driver #' . $r->driver_profile_id)
            ->all();
    }
}
