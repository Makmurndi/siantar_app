<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceFeeSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'is_active' => 'boolean',
        'ppn_active' => 'boolean',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new self([
            'amount' => 2000,
            'is_active' => true,
            'label' => 'Biaya Layanan Aplikasi',
        ]);
    }

    /** PPN dihitung dari biaya layanan saja. */
    public function ppn(): int
    {
        return $this->ppn_active ? (int) round($this->charge() * $this->ppn_rate / 100) : 0;
    }

    public function charge(): int
    {
        return $this->is_active ? max(0, (int) $this->amount) : 0;
    }
}
