<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideDispatchSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'auto_dispatch_enabled' => 'boolean',
        'offer_duration_minutes' => 'integer',
        'auto_dispatch_after_minutes' => 'integer',
    ];

    /**
     * Pengaturan tunggal untuk proses penugasan perjalanan.
     * ID 1 digunakan agar seluruh proses membaca konfigurasi yang sama.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'auto_dispatch_enabled' => true,
                'offer_duration_minutes' => 2,
                'auto_dispatch_after_minutes' => 2,
            ],
        );
    }
}
