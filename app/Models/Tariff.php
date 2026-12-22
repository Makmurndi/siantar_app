<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    /** Hanya satu tarif yang boleh aktif. */
    protected static function booted(): void
    {
        static::saved(function (self $t) {
            if ($t->is_active) {
                static::where('id', '!=', $t->id)->where('is_active', true)->update(['is_active' => false]);
            }
        });
    }

    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('id')->first();
    }

    /** base_fee + (km s.d. batas x rate_near) + (km di atas batas x rate_far) */
    public function calculate(float $km): int
    {
        $km = max($km, 0);

        return (int) round($this->base_fee
            + min($km, $this->threshold_km) * $this->rate_near
            + max($km - $this->threshold_km, 0) * $this->rate_far);
    }
}
