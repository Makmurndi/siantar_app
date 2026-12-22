# SiAntarFood v2 - struktur database sesuai ERD

Isi: `sql/siantarfood_v2.sql` (impor phpMyAdmin), `database/migrations/` (Laravel), `app/Models/` (11 model).

## Relasi (sesuai diagram)
- users 1-0..1 driver_profiles   | users 1-N orders (memesan) | users 1-N ratings (memberikan)
- driver_profiles 1-N vehicles (menggunakan) | 1-N orders (menjalankan) | 1-N ratings (menerima)
- merchants 1-N food_products (menyediakan) | 1-N orders (menerima)
- food_categories 1-N food_products | food_products 1-N order_items (dipesan)
- orders 1-N order_items | 1-N order_status_histories (mencatat) | 1-N payments (dibayar) | 1-0..1 ratings (dinilai)
- Tambahan di luar ERD: tabel `tariffs` untuk menghitung orders.delivery_fee.

## Dua cara memakai
A. phpMyAdmin: impor `sql/siantarfood_v2.sql` (menghapus tabel lama versi pertama!).
B. Laravel: `php artisan migrate` (jalankan `migrate:fresh` bila tabel versi pertama sudah ada).

## Tambahkan ke app/Models/User.php (jangan timpa seluruh file)
    use Filament\Models\Contracts\FilamentUser;
    use Filament\Panel;

    class User extends Authenticatable implements FilamentUser
    {
        public function canAccessPanel(Panel $panel): bool
        {
            return $this->role === 'admin' && $this->is_active;
        }
        public function driverProfile() { return $this->hasOne(\App\Models\DriverProfile::class); }
        public function orders() { return $this->hasMany(\App\Models\Order::class); }
        public function ratingsGiven() { return $this->hasMany(\App\Models\Rating::class); }
    }
Tambahkan juga 'phone', 'role', 'address', 'is_active' ke daftar fillable User.

PENTING: `php artisan make:filament-user` membuat role `customer` (default), sehingga tidak bisa masuk panel.
Ubah lewat tinker: `php artisan tinker` lalu `User::where('email','emailanda')->update(['role'=>'admin']);`
