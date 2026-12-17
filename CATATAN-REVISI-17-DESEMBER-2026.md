# Catatan Revisi Lanjutan — 17 Desember 2026

## Perubahan kode pada paket ini
1. **Persetujuan payroll untuk admin terpadu**: fungsi `isManajer()` kini mengizinkan akun `admin` terpadu melakukan persetujuan payroll, selain akun dengan peran `manajer`. Ini memperbaiki kondisi tombol Setuju/Tolak yang sebelumnya tidak tampil untuk admin terpadu.
2. **Total bruto Sales Order otomatis di database**: ditambahkan migrasi `database/migrations/20261217_auto_total_bruto_sales_order.sql`. Trigger menghitung ulang `pd_sales_order.total_bruto` setiap detail Sales Order ditambah, diubah, atau dihapus; migrasi juga melakukan backfill pada SO lama yang mempunyai detail.

## Fitur yang sudah tersedia di basis kode sebelumnya
- Permintaan bahan produksi menghitung kekurangan stok dan membuat Purchase Requisition (PR) otomatis untuk kekurangan yang belum tersedia, dengan prasyarat pemetaan item pada menu Integrasi Persediaan.
- Penerimaan kas mendukung referensi mutasi bank dan alokasi ke invoice; form revisi sebelumnya sudah memiliki pengisian nominal dari mutasi bank serta pemfilteran invoice berdasarkan pelanggan.
- Jurnal Umum menampilkan nama penyusun dan memiliki tombol cetak.

## Pemasangan
1. Backup folder website dan database.
2. Ekstrak paket ini ke folder proyek XAMPP dengan mempertahankan struktur folder.
3. Pilih Replace jika diminta.
4. Di phpMyAdmin, pilih database `sia_mulia_flow`, buka tab SQL, lalu jalankan file `database/migrations/20261217_auto_total_bruto_sales_order.sql`.
5. Jangan import ulang dump database penuh.
6. Logout lalu login kembali, kemudian hard refresh browser (Ctrl+F5).

## Status verifikasi dan batasan
- Pemeriksaan sintaks PHP: seluruh 148 file PHP lolos `php -l`.
- Pengujian transaksi end-to-end belum dilakukan karena lingkungan ini tidak memiliki koneksi MySQL/phpMyAdmin dan sesi browser XAMPP pengguna.
- Karena itu tombol dashboard persetujuan, alur penerimaan kas/mutasi bank, dan otomatisasi seluruh siklus masih wajib diuji di lingkungan XAMPP. Paket ini bukan klaim bahwa seluruh siklus sudah tervalidasi 100%.

## Hasil uji alur (sandbox MariaDB, dijalankan oleh asisten)
- Total bruto Sales Order: trigger otomatis diuji untuk tambah, ubah qty, dan hapus detail. Hasil benar (130.000 → 230.000 → 200.000).
- Penerimaan kas manual: pencatatan dari mutasi bank dan alokasi ke invoice diuji. Jurnal PD-KAS terposting (Berhasil).
- Perbaikan: alokasi penerimaan sebelumnya tidak memperbarui status_bayar invoice maupun status_alokasi penerimaan (tidak ada trigger di database). Sekarang `includes/penerimaan.php` memperbarui keduanya dalam transaksi yang sama. Alokasi yang melebihi sisa tetap ditolak.
- Catatan: akun `admin` kini dapat menginput sekaligus menyetujui payroll. Ini menggabungkan pemisahan tugas; pertimbangkan untuk memisahkan akun.
- Belum diuji: persetujuan produksi, pembuatan PR dari permintaan bahan, dan tombol browser.

## Paket final: semua poin revisi (diuji di MariaDB sandbox)
1. Tombol dashboard persetujuan Produksi: alur memakai status_persetujuan. Perintah yang belum melewati Pemeriksaan Mutu ditolak trigger; perintah yang sudah QC disetujui dan status produksi menjadi Disetujui. (Diuji.)
2. Permintaan produksi ke PR: kekurangan bahan membuat PR otomatis (contoh: 195 kg, PR-20261217-123E23, status Diajukan). Prasyarat: bahan sudah dipetakan di Integrasi Persediaan. (Diuji.)
3. Total bruto Sales Order: dihitung otomatis oleh trigger untuk tambah, ubah, dan hapus detail. (Diuji.)
4. Penerimaan kas otomatis: menu "Penerimaan Otomatis" memilih mutasi bank, pelanggan, dan invoice (FIFO jatuh tempo), lalu membuat penerimaan, alokasi, status, dan jurnal PD-KAS dalam satu transaksi. Penerimaan manual juga memperbarui status invoice. (Diuji.)
5. Nama pada cetak jurnal: Jurnal Umum (Akuntansi) dan Jurnal Gaji (Penggajian) mencantumkan nama pencetak. Jurnal Umum diuji secara kode; cetak di browser belum diuji.
6. Tombol penggajian: akun admin dapat menginput dan menyetujui payroll. Belum diuji di browser.
7. Satu base: semua modul memakai sia_mulia_flow; pemetaan persediaan disatukan ke sia_pemetaan_persediaan dengan migrasi 20261217_satu_sumber_pemetaan.sql (juga ditambahkan ke dump).

Catatan: akun admin menggabungkan peran input dan persetujuan payroll. Pertimbangkan pemisahan.
