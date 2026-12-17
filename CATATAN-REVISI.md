# Catatan Revisi SIA MuliaFlow

## Perubahan yang diterapkan
1. Menu **Persetujuan Integrasi** ditambahkan ke navigasi modul Akuntansi agar halaman antrean persetujuan dapat dibuka langsung dari menu.
2. Daftar **Jurnal Umum** sekarang menampilkan kolom **Disusun oleh**, dengan nama diambil dari `ak_pengguna.nama_lengkap` berdasarkan `id_user` jurnal. Jika akun tidak ditemukan, ditampilkan fallback `User #<id>`.
3. Tombol **Cetak Jurnal** ditambahkan pada halaman Jurnal Umum. Nama penyusun ikut tercetak; elemen navigasi/filter disembunyikan saat print.

## Pemeriksaan yang sudah dilakukan
- Pemeriksaan sintaks PHP untuk seluruh 148 file PHP: lulus (`php -l`).
- Tidak ada data atau tabel yang dihapus/diubah oleh patch ini.

## Pekerjaan yang masih perlu diuji pada database dan browser
Berikut permintaan yang belum dapat dinyatakan selesai hanya dari pemeriksaan kode statis:
- Tombol pada dashboard persetujuan yang tidak merespons.
- Otomatisasi alur permintaan produksi ke PR/perintah produksi (perlu dipastikan arti PR dan aturan jadwal/BOM/persetujuan yang dikehendaki).
- Perhitungan bruto pada seluruh variasi transaksi pendapatan, bukan hanya pembuatan Sales Order.
- Pemilihan invoice saat penerimaan kas, pencocokan otomatis dengan mutasi bank, serta pencegahan alokasi ganda/lebih bayar.
- Tombol-tombol pada siklus penggajian (perlu uji sesuai role Staff/Manajer dan respons browser).
- Otomatisasi lintas siklus dari transaksi sumber sampai jurnal, persediaan, kas/bank, dan laporan.

## Catatan keselamatan data
Jangan jalankan ulang file SQL dump penuh di database yang sudah berisi data. Lakukan backup terlebih dahulu dan gunakan migrasi `ALTER/CREATE` yang idempoten setelah skema aktual diverifikasi. Paket ini belum diuji terhadap server MySQL/XAMPP pengguna, sehingga jangan dianggap sebagai rilis final produksi.

## Revisi lanjutan (17 Desember 2026)
4. Form penerimaan kas: memilih mutasi bank yang belum terpakai akan mengisi nominal penerimaan dari nominal mutasi.
5. Form alokasi penerimaan: setelah memilih bukti penerimaan, daftar invoice otomatis difilter ke pelanggan yang sama. Jika hanya ada satu invoice terbuka, sistem memilihnya otomatis. Nominal alokasi disarankan otomatis sebesar nilai terkecil antara sisa kas dan sisa invoice; validasi server tetap menjadi pengaman utama.
6. Hak akses payroll: akun Administrator Terpadu (`admin`) sekarang juga dikenali sebagai staf untuk aksi input payroll, selain tetap memiliki hak manajer. Ini mencegah tombol input payroll terkunci saat menggunakan akun admin.

## Verifikasi tambahan
- JavaScript baru pada halaman penerimaan lolos `node --check`.
- Seluruh 148 file PHP pada paket lolos `php -l`.
- Pengujian transaksi nyata tetap memerlukan database MySQL dan sesi browser pengguna; belum dilakukan pada mesin ini.
