UPDATE MULIAFLOW — INTEGRASI PERMINTAAN PRODUKSI KE PURCHASE REQUISITION

File yang diperbarui:
modules/produksi/sia-mbr-starter/pages/permintaan-bahan.php

PERILAKU BARU
1. Saat permintaan bahan dibuat, sistem menghitung kebutuhan bahan dari BOM dan Qty Rencana Produksi.
2. Sistem memperhitungkan stok fisik dikurangi permintaan bahan lain yang masih berstatus Diajukan.
3. Jika stok cukup, permintaan tetap masuk ke antrean Gudang dan PR tidak dibuat.
4. Jika ada kekurangan, sistem otomatis membuat Purchase Requisition berstatus DIAJUKAN di Siklus Pengeluaran.
5. Detail PR hanya berisi jumlah kekurangan, bukan seluruh kebutuhan, agar stok yang tersedia tidak dibeli ulang.
6. Referensi nomor PR tampil pada daftar Permintaan & Pengeluaran Bahan Baku.
7. Identitas pemohon akan ditautkan ke data karyawan Siklus Pengeluaran; profil penghubung dibuat otomatis bila belum ada.

SYARAT
Sebelum membuat permintaan bahan yang stoknya kurang, buka menu Produksi > Integrasi Persediaan.
Pada bagian Pengeluaran → Produksi, pastikan setiap bahan yang mungkin perlu dibeli sudah dipetakan ke Item Siklus Pengeluaran yang aktif dengan faktor konversi yang benar.

CARA MEMASANG
1. Backup folder project lama.
2. Ekstrak ZIP patch dengan mempertahankan struktur folder.
3. Salin folder modules ke C:\xampp\htdocs\SIA-Mulia-Flow\ dan pilih Replace.
4. Tidak perlu menjalankan/import SQL tambahan untuk patch ini.
5. Tekan Ctrl + F5 pada browser.

CATATAN
- Fitur ini berlaku untuk permintaan bahan baru setelah patch dipasang.
- PB lama yang sudah ada tidak otomatis dibuatkan PR ulang.
- PR otomatis berstatus DIAJUKAN dan dapat dilihat di Siklus Pengeluaran > Purchase Requisition.
- Bahan tetap dikeluarkan Gudang setelah persediaan tersedia; penerimaan pembelian yang lolos QC akan menambah stok Produksi sesuai pemetaan integrasi.
