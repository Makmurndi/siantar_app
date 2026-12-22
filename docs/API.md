# Dokumentasi API SiAntarFood v1

Base URL: `http://127.0.0.1:8000/api/v1`   |   Format: JSON   |   Auth: `Authorization: Bearer <token>`

## Daftar endpoint

### Publik
| Method | URL | Keterangan |
|---|---|---|
| POST | /auth/register | Daftar pelanggan: name, email, phone, password, address? |
| POST | /auth/login | login (email atau no. HP), password, device_name? -> token + user |
| GET | /categories | Daftar kategori makanan |
| GET | /merchants?q=&category_id=&page= | Daftar mitra aktif (ada `is_open`) |
| GET | /merchants/{id} | Detail mitra + menu yang tersedia |
| GET | /fee-estimate?distance_km=7.5 | Estimasi ongkir dari tarif aktif |

### Semua pengguna login
| Method | URL | Keterangan |
|---|---|---|
| GET | /me | Profil sendiri |
| PUT | /me | Ubah name, phone, address |
| POST | /auth/logout | Hapus token perangkat ini |

### Aplikasi pelanggan (role customer) - prefix /customer
| Method | URL | Keterangan |
|---|---|---|
| GET | /customer/orders?status= | Riwayat pesanan |
| POST | /customer/orders | Buat pesanan (lihat contoh) |
| GET | /customer/orders/{code} | Detail + riwayat status + pembayaran + rating |
| POST | /customer/orders/{code}/cancel | Batalkan (hanya saat status menunggu) |
| POST | /customer/orders/{code}/payments | method, reference? (pembayaran non-tunai) |
| POST | /customer/orders/{code}/rating | score 1-5, comment? (setelah selesai) |

### Aplikasi driver (role driver) - prefix /driver
| Method | URL | Keterangan |
|---|---|---|
| GET | /driver/profile | Profil + kendaraan + status |
| PATCH | /driver/status | status: tersedia / offline |
| GET | /driver/orders/available | Pesanan menunggu driver |
| POST | /driver/orders/{code}/accept | Ambil pesanan (status -> diproses) |
| POST | /driver/orders/{code}/status | status: diantar, lalu selesai |
| GET | /driver/orders?status= | Pesanan milik driver |
| GET | /driver/orders/{code} | Detail pesanan |
| GET | /driver/earnings?from=&to= | Ringkasan: jumlah antar, total ongkir, jarak, rating |

## Alur pesanan
    Pelanggan buat pesanan -> menunggu
    Driver accept          -> diproses   (driver jadi "mengantar")
    Driver status=diantar  -> diantar
    Driver status=selesai  -> selesai    (pembayaran tunai otomatis lunas, driver kembali "tersedia")
    Pelanggan kirim rating setelah selesai.
Setiap perubahan status tercatat otomatis di `status_history`.

## Contoh (curl)
Login:
    curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
      -H "Accept: application/json" -H "Content-Type: application/json" \
      -d '{"login":"dewi@siantarfood.test","password":"admin123"}'

Buat pesanan (harga TIDAK dikirim; server mengambil harga dari database):
    curl -X POST http://127.0.0.1:8000/api/v1/customer/orders \
      -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer TOKEN" \
      -d '{"merchant_id":1,"delivery_address":"Jl. Merdeka No. 5","distance_km":6,"payment_method":"tunai",
           "notes":"Jangan pedas","items":[{"food_product_id":1,"quantity":2},{"food_product_id":3,"quantity":2}]}'
Respons (201) berisi `code` (mis. SA261203AB12), `subtotal`, `delivery_fee`, `total`, `items`, `payments`, `status_history`.

Driver ambil pesanan:
    curl -X POST http://127.0.0.1:8000/api/v1/driver/orders/SA261203AB12/accept \
      -H "Accept: application/json" -H "Authorization: Bearer TOKEN_DRIVER"

## Kode galat umum
401 belum login / token salah | 403 role tidak sesuai atau akun nonaktif | 404 data bukan milik Anda / tidak ada
409 pesanan sudah diambil driver lain / sudah dinilai | 422 validasi gagal atau aksi tidak valid di status saat ini
503 tarif ongkir belum diatur (aktifkan satu tarif di panel admin)
Galat validasi (422): {"message": "...", "errors": {"field": ["pesan"]}}

## Akun contoh (dari siantarfood_v2.sql, kata sandi admin123)
Pelanggan: dewi@siantarfood.test | Driver: budi@siantarfood.test (status tersedia)

## Belum tercakup (perlu ditambah bila dibutuhkan)
- Pelacakan lokasi driver real-time dan notifikasi push (FCM) - butuh tabel koordinat + layanan push
- Payment gateway (Midtrans/Xendit) - saat ini pembayaran non-tunai dikonfirmasi admin di panel
- Hitung jarak di server: jarak_km saat ini dikirim aplikasi (dihitung lewat Google Maps di sisi aplikasi)
