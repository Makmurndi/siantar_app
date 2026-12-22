<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    public const TYPE = ['motor' => 'Motor', 'mobil' => 'Mobil', 'sepeda' => 'Sepeda'];
    public const STATUS = ['aktif' => 'Aktif', 'servis' => 'Sedang servis', 'nonaktif' => 'Nonaktif'];

    protected $guarded = [];
    protected $casts = ['tax_expires_at' => 'date'];

    public function driverProfile() { return $this->belongsTo(DriverProfile::class); }
}
