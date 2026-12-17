# SIA MBR — Sistem Informasi Akuntansi PT Mulia Boga Raya Tbk.

Paket ini difokuskan pada **Siklus Pengeluaran** beserta master data pendukung. Modul Siklus Produksi tidak termasuk ruang lingkup.

## Modul yang tersedia

1. Purchase Requisition
2. Purchase Order
3. Penerimaan Barang + QC
4. Three-Way Matching
5. Faktur Pembelian
6. Pembayaran Utang
7. Approval Pembayaran
8. Laporan Pembelian
9. Laporan Hutang

Master data pendukung: Pelanggan, Pemasok, Item, Karyawan, COA, dan Rekening Bank.

## Menjalankan aplikasi

1. Pastikan Apache dan MySQL aktif di XAMPP.
2. Salin folder `SIA_FINAL` ke `htdocs` XAMPP. Sebelum mengganti folder lama, buat salinan cadangan folder tersebut.
3. Periksa koneksi database di `php/config/database.php` (default: database `sia_mbr`, user `root`, tanpa password).
4. Buka `http://localhost/SIA_FINAL/`.

**Penting untuk database yang sudah dipakai:** jangan impor ulang `database/sia_mbr.sql` ke database aktif. File SQL itu hanya untuk instalasi database baru. Cadangkan database terlebih dahulu sebelum melakukan perubahan skema apa pun.

## Aturan transaksi utama

- Purchase Requisition hanya dapat diedit atau dihapus selama berstatus `DRAFT`.
- Purchase Order dibuat berdasarkan PR. PO hanya dapat diedit selama berstatus `DRAFT` dan belum memiliki penerimaan atau faktur. Referensi PR tidak dapat diganti saat edit.
- Penerimaan barang merekam jumlah diterima, lolos QC, dan ditolak. Hanya kuantitas yang lolos QC yang menambah kuantitas diterima pada PO dan stok item.
- Faktur hanya dapat dibuat atas kuantitas yang sudah lolos QC dan belum pernah ditagihkan. Harga faktur aktual dicatat untuk dibandingkan dengan PO.
- Three-Way Matching memeriksa keterkaitan PO, LPB dari PO yang sama, kuantitas lolos QC kumulatif, harga, dan pajak. Selisih masuk ke status `PERLU_REVIEW`; reviewer aktif dapat menyetujui selisih dengan catatan sebelum faktur menjadi terverifikasi.
- Voucher pembayaran hanya dapat dibuat untuk faktur terverifikasi yang masih memiliki saldo utang. Pembuat voucher tidak boleh menjadi approver untuk voucher yang sama.
- Pembayaran hanya dapat dicatat setelah approval. Saat diselesaikan, sistem mengurangi saldo rekening bank dan sisa utang faktur.
- Laporan Pembelian dan Laporan Hutang mengambil data langsung dari database dan dapat diekspor ke CSV.

## Batasan paket

- Login dan pengaturan hak akses pengguna belum termasuk ruang lingkup paket ini. Label pengguna pada tampilan bukan autentikasi keamanan.
- Pengujian sintaks PHP dan JavaScript sudah dilakukan saat paket disiapkan. Pengujian transaksi end-to-end tetap harus dilakukan pada XAMPP dan database lokal, karena hasilnya bergantung pada skema dan isi database yang digunakan.
