# Database runtime MuliaFlow

## Prinsip arsitektur

**Semua modul runtime wajib menggunakan satu database: `sia_mulia_flow`.** Tabel operasional sudah digabung dengan prefix agar tidak bertabrakan:

- `pd_*` — Pendapatan / Penjualan
- `pg_*` — Pengeluaran / Pengadaan
- `pr_*` — Produksi
- `pay_*` — SDM & Penggajian
- `ak_*` — Akuntansi dan jurnal
- `sia_*` — pemetaan, antrean PPIC, audit integrasi, dan versi schema

Pemisahan koneksi per modul/database tidak didukung untuk runtime integrasi karena beberapa proses memakai transaksi dan stored procedure lintas modul dalam koneksi yang sama. Database `sia_mayora_terpadu` beserta tabel `prod_*`, `peng_*`, `terima_*`, `pay_*`, `akun_*` adalah arsip/konsolidasi sumber, bukan database runtime MuliaFlow. Jangan import file arsip itu ke schema runtime.

## Instalasi baru (XAMPP / MariaDB)

1. Backup database lama jika ada. Jangan gunakan `migrate:fresh`, `DROP DATABASE`, atau import ke schema berisi transaksi.
2. Buat schema dengan `database/00_create_database.sql` atau melalui phpMyAdmin: `sia_mulia_flow`, charset `utf8mb4`, collation `utf8mb4_general_ci`.
3. Pilih schema `sia_mulia_flow`, lalu import **hanya** `database/sia_mulia_flow.sql`.
4. Jalankan `database/99_verify_integrated_database.sql`. Pastikan semua tabel dan prosedur berstatus `OK` dan `sia_schema_version` menampilkan `2026.12.13-integrated-v1`.
5. Buka aplikasi dan uji login serta masing-masing siklus menggunakan akun demo yang disediakan README utama. Ganti seluruh password demo sebelum dipakai bersama atau dipublikasikan.

CLI alternatif (jalankan dari root project, kredensial diminta secara interaktif):

```bash
mysql -u root -p < database/00_create_database.sql
mysql -u root -p sia_mulia_flow < database/sia_mulia_flow.sql
mysql -u root -p sia_mulia_flow < database/99_verify_integrated_database.sql
```

Jika `CREATE DATABASE` sudah dilakukan, langkah pertama boleh dilewati. Dump utama berisi DDL, data awal, trigger, view, dan stored procedure. Import ulang dump penuh bukan mekanisme update karena tabel/objek sudah ada; gunakan migration khusus.

## Upgrade database yang sudah berjalan

1. Buat backup konsisten (dump schema + data) sebelum perubahan.
2. Pastikan database aktif benar-benar `sia_mulia_flow`.
3. Jalankan `database/UPGRADE_DATABASE_LINTAS_SIKLUS.sql` satu kali. File ini menggabungkan DDL migration integrasi yang memakai `CREATE TABLE IF NOT EXISTS`.
4. Jalankan `database/99_verify_integrated_database.sql`, lalu `database/audit_integrasi_lintas_siklus.sql`.
5. Periksa hasil audit dan lakukan rekonsiliasi sebelum mengaktifkan alur transaksi produksi/penjualan.

Migration `CREATE TABLE IF NOT EXISTS` dapat dijalankan berulang untuk tabel baru, tetapi tetap lakukan backup dan jangan menganggap itu menjamin semua perubahan data lama aman.

## Environment variable tunggal

Seluruh file koneksi runtime membaca nilai yang sama:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=sia_mulia_flow
DB_USER=muliaflow_app
DB_PASS=GANTI_DENGAN_PASSWORD_KUAT
DB_SSL=false
```

Jangan set `DB_PRODUKSI_NAME`, `DB_PENGELUARAN_NAME`, `DB_PENDAPATAN_NAME`, atau database berbeda per siklus. Variabel tersebut sengaja tidak dipakai lagi pada konfigurasi runtime agar integrasi tidak diam-diam terpecah ke schema lain.

Buat user database dengan hak minimum yang diperlukan aplikasi. Import dump/stored procedure dapat memerlukan akun admin DB; jangan jalankan aplikasi sehari-hari memakai root. Jika server menolak pembuatan routine/trigger, minta administrator memberikan privilege yang diperlukan saat proses import.

## Pemeriksaan setelah import

- `99_verify_integrated_database.sql`: tabel inti, stored procedure, versi schema, dan hitungan tabel per modul.
- `audit_integrasi_lintas_siklus.sql`: pemeriksaan relasi transaksi, antrean jurnal, biaya produksi, TKL, pengiriman, dan kartu mutasi.
- Periksa mapping SKU, satuan, BOM, akun jurnal, rekening bank, periode akuntansi, dan saldo awal sebelum transaksi real.

Hasil query audit perlu ditinjau manusia. Selisih kartu mutasi terhadap master stok dapat berasal dari saldo awal legacy yang belum dimigrasikan, bukan selalu bug.

## Batas validasi

Paket ini telah diperiksa secara statis dan file PHP dilint. Namun SQL dump, stored procedures, triggers, migration, dan transaksi end-to-end **belum dapat dinyatakan lolos runtime** sampai diimpor dan diuji pada versi MariaDB/MySQL target. Dump pusat berasal dari lingkungan MariaDB 10.4.x; lakukan uji kompatibilitas pada versi server yang akan dipakai.
