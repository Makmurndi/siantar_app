# Integrasi Pembayaran Midtrans Snap — SiAntarFood

## Yang sudah disiapkan

- Laravel membuat transaksi Snap dari backend menggunakan `MIDTRANS_SERVER_KEY`.
- Flutter membuka `redirect_url` Midtrans melalui browser/peramban eksternal.
- Webhook `POST /api/v1/midtrans/notification` memverifikasi signature dan nominal transaksi.
- Flutter menyediakan pemeriksaan status manual melalui endpoint sinkronisasi.
- Metode pembayaran aktual dicatat dari `payment_type` Midtrans setelah pembayaran berhasil.

## 1. Ambil Access Keys Midtrans

1. Masuk ke dashboard Midtrans.
2. Gunakan lingkungan **Sandbox** untuk pengujian awal.
3. Buka pengaturan Access Keys.
4. Salin Server Key dan Client Key Sandbox.

Jangan menaruh Server Key di Flutter, source code publik, atau repository. Server Key hanya disimpan di `.env` Laravel.

## 2. Atur `.env` Laravel

Tambahkan atau sesuaikan baris berikut pada file `.env` di folder Laravel:

```dotenv
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxx
MIDTRANS_PRODUCTION=false
```

Gunakan key milik akun kamu sendiri. Jangan memakai contoh key di atas sebagai kredensial asli.

Setelah mengubah `.env`, jalankan:

```powershell
php artisan config:clear
php artisan optimize:clear
```

## 3. Atur URL notifikasi di dashboard Midtrans

Isi Payment Notification URL dengan alamat backend yang bisa dijangkau dari internet:

```text
https://DOMAIN-BACKEND-KAMU/api/v1/midtrans/notification
```

Untuk pengujian lokal, `127.0.0.1` atau `localhost` tidak dapat dijangkau server Midtrans. Gunakan tunnel HTTPS sementara yang kamu kelola, lalu masukkan URL tunnel tersebut. Jangan membagikan URL tunnel atau kredensial secara publik.

Endpoint webhook tidak memerlukan token login pelanggan karena dipanggil oleh Midtrans. Keasliannya diperiksa melalui signature dan kecocokan nominal.

## 4. Alur pengujian Sandbox

1. Jalankan backend Laravel.
2. Pastikan endpoint API dapat diakses oleh Flutter.
3. Login ke SiAntarFood sebagai Customer.
4. Buat pesanan makanan dan pilih **Online via Midtrans**.
5. Flutter akan membuka halaman pembayaran Midtrans.
6. Selesaikan transaksi menggunakan instruksi/test payment Sandbox dari dokumentasi Midtrans.
7. Tunggu webhook atau kembali ke detail pesanan lalu tekan **Cek status bayar**.
8. Pastikan status pembayaran berubah menjadi `lunas` dan metode pembayaran tercatat.

COD tetap tersedia dan tidak menggunakan Midtrans.

## 5. Sebelum Production

- Lengkapi proses aktivasi dan verifikasi akun Midtrans.
- Ganti Server Key dan Client Key ke kredensial Production.
- Ubah `MIDTRANS_PRODUCTION=true`.
- Pastikan backend menggunakan HTTPS dan URL notifikasi Production.
- Uji pembayaran, notifikasi, transaksi kedaluwarsa, pembatalan, serta pemeriksaan status.
- Jangan pernah menganggap redirect pelanggan sebagai bukti pembayaran. Status lunas hanya ditetapkan backend setelah menerima notifikasi valid atau hasil pemeriksaan status Midtrans.

## Catatan teknis

Integrasi Flutter memakai Snap Redirect URL melalui browser eksternal. Midtrans belum menyediakan SDK resmi khusus Flutter; dokumentasi Midtrans menyebut penggunaan WebView atau browser eksternal sebagai pendekatan yang kompatibel. Browser eksternal dipilih di sini agar alur deep link aplikasi pembayaran lebih ditangani oleh sistem operasi.
