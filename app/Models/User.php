<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Satu tabel untuk admin, pelanggan, dan driver (dibedakan kolom `role`).
 * Hanya role "admin" yang boleh masuk panel Filament.
 */
class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'address', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'admin' && $this->is_active;
    }

    /** Relatif; aplikasi menggabungkannya dengan alamat server. */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? '/api/v1/profile-photo/'.basename($this->photo_path) : null;
    }

    public function merchant() { return $this->hasOne(Merchant::class); }
    public function merchantApplication() { return $this->hasOne(MerchantApplication::class); }
    public function driverProfile() { return $this->hasOne(DriverProfile::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function ratingsGiven() { return $this->hasMany(Rating::class); }
}
