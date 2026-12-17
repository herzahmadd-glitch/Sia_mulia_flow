# CHANGELOG - Integrasi Lintas Siklus MuliaFlow

## Perubahan
- `includes/intercycle.php`: helper pemanggil stored procedure `sp_terima_peristiwa` pada koneksi PDO dan transaksi yang sama.
- Siklus Pengeluaran:
  - `three_way_matching_create.php`: faktur yang lolos matching mengirim `PG-UTANG`.
  - `three_way_matching_review.php`: faktur yang lolos review selisih mengirim `PG-UTANG`.
  - `payable_payments_settle.php`: pembayaran yang diselesaikan mengirim `PG-BAYAR`; rekening bank wajib memiliki pemetaan COA.
- Siklus Pendapatan:
  - `includes/penerimaan.php`: penerimaan kas pelanggan mengirim `PD-KAS` dalam transaksi yang sama.
- `README-INTEGRASI.md`: dokumentasi peta integrasi, prasyarat, batasan, dan skenario uji.

## Pemeriksaan yang sudah dilakukan
- PHP syntax lint: 140 file PHP, 0 syntax error.

## Belum diverifikasi
- Uji runtime end-to-end belum dapat dilakukan karena lingkungan pengerjaan tidak menjalankan MySQL/MariaDB.
- Integrasi operasional kuantitas stok antara `pg_goods_receipts` dan `pr_bahan_baku` belum diaktifkan. Perlu pemetaan SKU/satuan, status QC, dan kebijakan serah-terima.
- Sales Order ke Perintah Produksi belum otomatis dibuat karena belum ada aturan perencanaan produksi dan reservasi stok yang disepakati.
- Seluruh halaman UI belum melalui pengujian browser manual; perubahan ini fokus pada integrasi transaksi lintas siklus dan jurnal pusat.

## Tahap 2 — integrasi operasional persediaan
- Menambahkan tabel pemetaan item lintas siklus dan tabel audit mutasi persediaan Pendapatan.
- Menambahkan menu Produksi → Integrasi Persediaan untuk memetakan item Pengeluaran ke bahan Produksi serta produk Produksi ke barang Pendapatan.
- Penerimaan pembelian yang lolos QC dapat menambah stok dan nilai rata-rata bahan Produksi melalui pemetaan.
- PBJ yang disetujui dapat menambah stok barang Pendapatan dan mencatat audit mutasi.
- Menambahkan perlindungan agar PBJ tidak dapat disetujui berulang kali.
- PHP lint tahap 2: 141 file PHP, 0 syntax error.


## Tahap 3 — integrasi Penggajian ke biaya Produksi
- Menambahkan `sia_integrasi_payroll_tkl` sebagai audit sinkronisasi timesheet payroll ke biaya produksi.
- Persetujuan Daftar Gaji memicu pemindahan timesheet TKL terverifikasi ke `pr_biaya_produksi`, berdasarkan nomor perintah produksi dan periode gaji yang sama.
- Setiap `id_jam_tkl` hanya dapat dipindahkan satu kali; produksi yang sudah memiliki HPP tidak menerima tambahan biaya TKL otomatis.
- Menambahkan validasi server-side untuk pencatatan biaya produksi: jenis biaya harus valid, nominal positif, dan perintah produksi masih aktif.
- Menambahkan dokumentasi migrasi serta skenario uji Payroll → Produksi → HPP.

## Tahap 5 — HPP penjualan saat pengiriman
- Pengiriman Surat Jalan mengurangi persediaan Pendapatan dan mencatat mutasi keluar persediaan.
- HPP dihitung dari nilai penerimaan produksi yang telah memiliki HPP final; pengiriman ditahan bila terdapat penerimaan produksi yang belum difinalisasi HPP-nya.
- Peristiwa `PD-HPP` dikirim ke jurnal terpusat secara atomik bersama transaksi pengiriman.
- Kalkulasi HPP produksi memperbarui nilai mutasi penerimaan barang jadi pada kartu persediaan Pendapatan menggunakan HPP final dan faktor konversi.
- Untuk saldo awal lama tanpa kartu mutasi, harga standar masih menjadi fallback dan wajib direkonsiliasi.


## Tahap 6 — Pemakaian bahan baku menjadi biaya produksi
- Pengeluaran bahan dari gudang sekarang membentuk biaya BB pada perintah produksi terkait.
- Pengeluaran ulang permintaan bahan yang telah diproses ditolak untuk mencegah stok dan biaya ganda.
- Tabel audit integrasi BB mengunci keunikan sumber PB dan bahan.
- Input BB manual ditutup agar tidak menggandakan biaya dari pemakaian bahan.

## Paket integrasi lintas siklus — cakupan operasional
- Menambahkan aliran pengiriman Pendapatan ke mutasi persediaan keluar dan jurnal HPP penjualan (`PD-HPP`).
- Pengiriman ditahan bila penerimaan barang jadi dari Produksi belum memiliki HPP final.
- Nilai mutasi barang jadi pada Pendapatan diperbarui dari HPP final Produksi dengan faktor konversi.
- Pengeluaran bahan baku Produksi membentuk biaya BB secara otomatis pada perintah produksi.
- Permintaan bahan hanya dapat dikeluarkan satu kali; stok dan biaya BB dijalankan atomik.

## Tahap Database — Penyatuan koneksi dan prosedur pemasangan

- Menegaskan satu schema runtime `sia_mulia_flow` untuk seluruh modul. Konfigurasi Produksi, Pengeluaran, Pendapatan, Penggajian, Akuntansi, portal, dan session handler kini memakai `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` yang sama; override nama database per siklus dihapus agar transaksi lintas siklus tidak terpecah.
- Menambahkan `database/00_create_database.sql` untuk membuat schema runtime.
- Menambahkan `database/99_verify_integrated_database.sql` untuk memeriksa tabel inti, stored procedure, versi schema, dan jumlah tabel per modul.
- Menambahkan `database/audit_integrasi_lintas_siklus.sql` ke folder database agar pemeriksaan transaksi mudah ditemukan.
- Menambahkan `sia_schema_version` sebagai penanda versi schema pada dump instalasi baru dan migration idempotent `20261213_schema_version.sql` untuk database yang sudah berjalan.
- Memperbarui `database/README_DATABASE.md`, `.env.example`, dan README utama agar tidak lagi memberi instruksi konfigurasi database terpisah.
- Validasi PHP statis: seluruh 142 file PHP diperiksa dengan `php -l`. SQL runtime belum dapat dieksekusi pada lingkungan ini karena server/client MySQL/MariaDB tidak tersedia.
