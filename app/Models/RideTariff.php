<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideTariff extends Model
{
    protected $guarded = [];

    protected $casts = [
        'rate_per_km' => 'integer',
    ];

    public const VEHICLES = [
        'motor' => 'Motor',
        'mobil' => 'Mobil',
    ];

    public const CATEGORIES = [
        'reguler' => 'Reguler',
        'hujan' => 'Hujan',
        'malam' => 'Malam',
    ];

    public static function findTariff(
        string $serviceType,
        string $category
    ): ?self {
        return static::query()
            ->where('service_type', $serviceType)
            ->where('category', $category)
            ->first();
    }

    public function calculate(float $distanceKm): int
    {
        return (int) round(
            max($distanceKm, 0) * $this->rate_per_km
        );
    }

    public function getDisplayNameAttribute(): string
    {
        return (self::VEHICLES[$this->service_type] ?? $this->service_type)
            . ' '
            . (self::CATEGORIES[$this->category] ?? $this->category);
    }
}
