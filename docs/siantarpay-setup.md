# SiAntarPay — konfigurasi integrasi pembayaran

SiAntarPay adalah nama pembayaran yang ditampilkan kepada pelanggan. Gateway teknis yang digunakan di backend tetap Midtrans.

## Konfigurasi Laravel

Tambahkan nilai berikut pada `.env` lokal Laravel (jangan commit atau membagikan Server Key):

```dotenv
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxx
MIDTRANS_PRODUCTION=false
```

Gunakan Server Key Sandbox untuk pengujian. Ubah `MIDTRANS_PRODUCTION=true` hanya setelah akun produksi dan kredensial produksi siap.

Setelah mengubah `.env`, jalankan:

```bash
php artisan config:clear
php artisan migrate
```

Migrasi menambahkan relasi pembayaran perjalanan pada tabel `payments`. Kolom `order_id` dibuat nullable agar satu tabel pembayaran dapat mencatat pesanan makanan dan perjalanan.

## Alur pembayaran

- SiAntar Food: pilihan Tunai atau SiAntarPay. Untuk SiAntarPay, backend membuat Snap transaction dari total pesanan yang dihitung server.
- SiAntar Jek dan SiAntar Car: pilihan Tunai atau SiAntarPay. Backend tetap menentukan tarif final dan nominal Snap dari `ride_orders.fare`.
- Status lunas hanya diperbarui setelah notifikasi terverifikasi atau sinkronisasi status dari API gateway.
- Pembayaran yang gagal/kedaluwarsa tidak mengubah tarif atau status perjalanan.

## Webhook

Atur URL notifikasi pada dashboard gateway ke:

`https://<domain-api-publik>/api/v1/midtrans/notification`

Endpoint harus dapat dijangkau dari internet melalui HTTPS. `127.0.0.1` dan `localhost` tidak dapat menerima notifikasi dari gateway. Untuk pengujian lokal, gunakan tunnel HTTPS sementara dan jangan memasukkan Server Key ke aplikasi Flutter.

## Catatan pengujian

Arsip kode ini belum membuktikan transaksi Sandbox/Production berhasil. Lakukan uji checkout, pembayaran sukses, pembayaran gagal/kedaluwarsa, sinkronisasi status, dan notifikasi webhook setelah konfigurasi kredensial serta URL webhook tersedia.
