# SIA MBR — Website Jurnal & Laporan

Website dibangun dengan PHP Native + PDO dan MariaDB/MySQL. Database `db_akuntansi` sudah dipasang terpisah melalui file SQL yang diberikan.

## Struktur utama
- `config/database.php` — koneksi lokal ke database.
- `includes/` — session, autentikasi, fungsi umum, dan layout.
- `dashboard.php` — ringkasan jurnal, saldo kas-bank, status siklus, dan jurnal terbaru.
- `jurnal_umum.php` — daftar jurnal dengan filter periode, siklus, dan pencarian.
- `entri_jurnal.php` — form jurnal manual, draft, dan posting.
- `buku_besar.php` — mutasi akun dan saldo berjalan.
- `rekonsiliasi.php`, `laporan_siklus.php`, `validasi_laporan.php` — halaman modul tahap lanjutan.

## Menjalankan website
1. Simpan folder website di `C:\xampp\htdocs\sia_mbr`.
2. Pastikan Apache dan MySQL/MariaDB berjalan dari XAMPP.
3. Periksa `config/database.php` agar host, nama database, username, dan password sesuai komputer lokal.
4. Buka `http://localhost/sia_mbr/` dan login menggunakan akun yang sudah dibuat.

## Tahap 2 — Entri Jurnal dan Buku Besar
1. Buka **Entri Jurnal**.
2. Isi data jurnal dan pilih siklus.
3. Tambahkan akun Detail aktif serta nominal debit/kredit.
4. Simpan sebagai Draft atau langsung Posting Jurnal.
5. Posting hanya dapat dilakukan jika minimal dua baris, debit sama dengan kredit, dan nilainya lebih dari nol. Database juga memvalidasi syarat ini melalui trigger.
6. Draft bisa dibuka kembali dari tabel Draft atau melalui tombol **Edit draft** di Jurnal Umum.
7. Jurnal Posted terkunci. Koreksi transaksi Posted harus dilakukan memakai jurnal pembalik sesuai rancangan database.
8. Buka **Buku Besar** untuk memeriksa mutasi jurnal Posted per akun dan periode.

## Catatan
- Jangan mengimpor ulang SQL hanya untuk memperbarui file PHP.
- Jangan menaruh kembali `setup_user.php` atau `tes_koneksi.php` ke folder website setelah akun pertama selesai dibuat.
- Angka demo pada screenshot desain bukan transaksi asli. Jika belum ada transaksi, dashboard dan laporan dapat menampilkan nilai nol/kosong.
- Modul Rekonsiliasi, Laporan Siklus, Validasi Laporan, ekspor PDF, dan sinkronisasi antarsiklus masih perlu diaktifkan serta diuji bertahap.
