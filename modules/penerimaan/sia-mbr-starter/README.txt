SIA MBR - STARTER PROJECT TERHUBUNG DATABASE

1. Ekstrak folder sia-mbr-starter ke:
   C:\xampp\htdocs\

2. Pastikan database bernama db_produksi sudah tersedia di MySQL.
   Jangan import ulang file SQL yang memiliki perintah DROP DATABASE jika database
   tersebut sudah berisi data penting.

3. Buka config/database.php. Konfigurasi default:
   Host     : 127.0.0.1
   Database : db_produksi
   Username : root
   Password : (kosong)
   Sesuaikan username/password jika konfigurasi MySQL berbeda.

4. Jalankan Apache dan MySQL melalui XAMPP Control Panel.

5. Buka browser:
   http://localhost/sia-mbr-starter/

File penting:
- index.php                 : dashboard dengan query MySQL
- config/database.php       : koneksi PDO ke db_produksi
- includes/sidebar.php      : navigasi samping
- includes/header.php       : header
- assets/css/style.css      : styling dashboard

Dashboard membaca data dari tabel:
- perintah_produksi
- barang_jadi
- permintaan_bahan
- bahan_baku

Catatan database:
- Database produksi memiliki 15 tabel, trigger, dan procedure sp_hitung_hpp.
- Kolom id_user_* mengacu ke tabel pengguna dari kelompok lain. Tabel pengguna
  belum termasuk dalam file database produksi yang dikirim, sehingga login dan
  nama pengguna asli belum diintegrasikan.
- Halaman modul lain masih placeholder; kita akan membuatnya bertahap.
- Role Staff Produksi pada header masih label tampilan sementara, bukan hasil login.

6. Jika dashboard tampil tanpa desain, pastikan file assets/css/style.css ada.
   Muat ulang browser dengan Ctrl + F5 untuk membersihkan cache.

7. Jika muncul SQLSTATE[HY000] [2002], buka XAMPP Control Panel dan klik Start
   pada MySQL. Pastikan statusnya Running. Jika MySQL memakai port selain 3306,
   sesuaikan DB_PORT pada config/database.php (lihat catatan konfigurasi).
