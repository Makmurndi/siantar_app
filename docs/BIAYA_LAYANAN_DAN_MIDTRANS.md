# Biaya Layanan SiAntar dan biaya Midtrans

## Biaya layanan aplikasi

- Pengaturan tersedia di panel Admin: **Keuangan → Biaya Layanan SiAntar**.
- Nilai awal pada migrasi adalah **Rp2.000 per pesanan**. Admin dapat mengubah nominal atau menonaktifkannya.
- Biaya ini diterapkan sama pada pesanan makanan, SiAntar Jek, dan SiAntar Car, tanpa membedakan COD, QRIS, DANA, OVO, GoPay, atau transfer.
- Nilai biaya disalin (snapshot) ke masing-masing pesanan ketika pesanan dibuat. Perubahan pengaturan tidak mengubah pesanan lama.
- Nilai yang dibebankan kepada pelanggan masuk ke total pembayaran dan nilai transaksi Midtrans; untuk COD tetap tercatat dalam jumlah yang harus ditagihkan/dikelola pada penyelesaian tunai.

## Biaya penyedia pembayaran (Midtrans)

Biaya yang dipotong Midtrans merupakan biaya penyedia pembayaran dan berbeda dari Biaya Layanan Aplikasi SiAntar. Jangan menambahkan biaya gateway secara dinamis ke pelanggan atau membuat nominal berbeda per metode pembayaran tanpa verifikasi ketentuan merchant dan regulasi yang berlaku.

Tarif Midtrans dapat bergantung pada kontrak/akun, kanal, dan ketentuan yang berlaku. Project ini tidak mengklaim memiliki endpoint publik Midtrans untuk mengambil tabel tarif merchant secara real-time. Karena itu, angka tarif gateway tidak dibuat-buat dan tidak ditampilkan sebagai data live. Cocokkan tarif resmi dengan dashboard/kontrak Midtrans dan rekonsiliasi biaya aktual melalui laporan settlement Midtrans.

## Batas implementasi saat ini

- Panel **Keuangan → Referensi Biaya Midtrans** menyediakan daftar QRIS, GoPay, DANA, dan OVO untuk dicatat manual berdasarkan tarif akun yang telah diverifikasi. Kolom kosong berarti tarif belum diverifikasi. Ini bukan sinkronisasi otomatis dengan Midtrans.
- Rincian biaya layanan dikirim sebagai `item_details` pada pembuatan transaksi Snap, dan `gross_amount` mengikuti total pesanan.
- Biaya layanan disimpan terpisah dari tarif dasar perjalanan agar tidak masuk ke pendapatan driver. Dashboard API Admin juga mengembalikan jumlah biaya layanan pada pesanan selesai, sebelum biaya Midtrans/operasional.
- Setoran biaya layanan dari transaksi COD belum memiliki dompet/ledger dan rekonsiliasi otomatis. Karena driver menerima uang tunai dari pelanggan, Admin tetap perlu menetapkan dan mencatat mekanisme setoran driver sebelum operasional produksi. Jangan menganggap nilai biaya COD otomatis sudah masuk ke rekening/platform.
- Pembagian dana otomatis ke mitra, driver, dan platform (split settlement/payout) juga belum diimplementasikan oleh revisi ini; alur pencairan yang ada tidak diubah.
