<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\RideOrderOffer;

class DriverProfile extends Model
{
    public const STATUS = ['tersedia' => 'Tersedia', 'mengantar' => 'Sedang mengantar', 'offline' => 'Offline'];

    protected $guarded = [];
    protected $casts = ['license_expires_at' => 'date', 'is_active' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function vehicles() { return $this->hasMany(Vehicle::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function ratings() { return $this->hasMany(Rating::class); }
    public function jastips() { return $this->hasMany(Jastip::class); }
    public function rideOrders() { return $this->hasMany(RideOrder::class); }

    public function getAverageRatingAttribute(): float
    {
        return round((float) $this->ratings()->avg('score'), 1);
    }
    public function rideOrderOffers()
    {
        return $this->hasMany(RideOrderOffer::class);
    }

    /** Driver yang tidak sedang menjalankan pesanan makanan maupun ojek/mobil. */
    public function scopeBebas($query)
    {
        return $query
            ->whereDoesntHave('rideOrders', fn ($q) => $q->whereIn('status', ['diterima', 'menuju_penjemputan', 'perjalanan']))
            ->whereDoesntHave('jastips', fn ($q) => $q->whereIn('status', ['diproses', 'diantar']))
            ->whereDoesntHave('orders', fn ($q) => $q->whereIn('status', ['diproses', 'diantar']));
    }

    /** Status "mengantar" yang tertinggal (mis. pesanan dibatalkan admin) dikembalikan ke online. */
    public static function pulihkanStatus(): void
    {
        static::where('status', 'mengantar')->bebas()->update(['status' => 'tersedia']);
    }

    public function sedangBertugas(): bool
    {
        return ! static::whereKey($this->id)->bebas()->exists();
    }

    /** Foto, plat nomor, dan jenis motor wajib ada sebelum driver bisa online. */
    public function sudahLengkap(): bool
    {
        return filled($this->photo)
            && $this->vehicles()->where('plate_number', '!=', '')->where('brand', '!=', '')->exists();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return \App\Support\MediaUrl::make($this->photo);
    }

    public function rideDriverLocation()
    {
        return $this->hasOne(RideDriverLocation::class);
    }
}
