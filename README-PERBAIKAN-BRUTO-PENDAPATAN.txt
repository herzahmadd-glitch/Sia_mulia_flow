PERBAIKAN TOTAL BRUTO SIKLUS PENDAPATAN

PENYEBAB
Form pesanan sudah menampilkan perkiraan total di browser, tetapi proses penyimpanan
membuat header Sales Order dengan total_bruto = 0 dan tidak memperbaruinya setelah
detail barang dimasukkan. Akibatnya daftar Sales Order, persetujuan, laporan, dan
penerbitan invoice dapat membaca bruto nol.

PERBAIKAN
- Setelah detail Sales Order disimpan, aplikasi menghitung SUM(subtotal) dari tabel
  pd_sales_order_detail dan menyimpan hasilnya ke pd_sales_order.total_bruto.
- File database/FIX_TOTAL_BRUTO_PENDAPATAN.sql disediakan untuk memperbaiki
  Sales Order lama yang sudah tersimpan dengan nilai bruto yang salah.

CARA MEMASANG
1. Backup folder project dan database terlebih dahulu.
2. Ekstrak patch ke C:\xampp\htdocs\ dan pilih Replace bila diminta.
3. Buka http://localhost/phpmyadmin/.
4. Pilih database sia_mulia_flow, buka tab SQL.
5. Buka file database/FIX_TOTAL_BRUTO_PENDAPATAN.sql, salin seluruh isinya,
   tempel ke tab SQL, lalu klik Go/Jalankan. Jalankan satu kali saja.
6. Buka kembali menu Siklus Pendapatan > Pesanan Penjualan, lalu tekan Ctrl+F5.
7. Buat SO percobaan dengan satu atau lebih barang. Total Bruto pada daftar SO
   seharusnya sama dengan jumlah qty x harga satuan dari seluruh detail.

CATATAN
Script backfill hanya memperbarui total_bruto pada Sales Order yang memiliki detail.
Nilai invoice dan jurnal yang sudah pernah diterbitkan tidak diubah otomatis, karena
koreksi dokumen yang sudah dijurnal perlu diperiksa melalui prosedur akuntansi.
