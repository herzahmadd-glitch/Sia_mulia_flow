# Database SIA MBR — Siklus Pengeluaran

## Kebutuhan
- MySQL 8.0 atau lebih baru
- phpMyAdmin / MySQL Workbench / terminal MySQL

## Cara membuat database
1. Buka phpMyAdmin atau MySQL Workbench.
2. Import file `sia_mbr.sql`, atau jalankan dari terminal:
   ```bash
   mysql -u root -p < sia_mbr.sql
   ```
3. Database `sia_mbr` akan dibuat beserta tabel-tabel master data, pembelian, penerimaan, matching, pembayaran, dan approval.

## Kelompok tabel
- Pengguna dan karyawan: `roles`, `users`, `employees`.
- Master data: `customers`, `suppliers`, `items`, `chart_of_accounts`, `bank_accounts`.
- Siklus Pengeluaran: `purchase_requisitions`, `purchase_requisition_details`, `purchase_orders`, `purchase_order_details`, `goods_receipts`, `goods_receipt_details`, `quality_inspections`, `supplier_invoices`, `invoice_details`, `three_way_matchings`, `payable_payments`, `payment_approvals`.

## Catatan implementasi
- File ini adalah rancangan database relasional untuk MySQL 8.0.
- Password pengguna wajib disimpan sebagai hash dari aplikasi, bukan teks biasa.
- Matching memeriksa kesesuaian PO, kuantitas yang diterima dan lolos QC, serta harga faktur.
- Pembayaran harus melalui approval; saldo rekening dan sisa utang diperbarui ketika voucher ditandai sudah dibayar.
- Laporan pembelian dan hutang membaca data transaksi dari tabel database.

## Catatan untuk versi portal terpadu (SIA-Mulia-Flow)
- Di portal, modul ini memakai database terpadu `sia_mulia_flow` dengan tabel berawalan `pg_` (mis. `pg_purchase_orders`), bukan database `sia_mbr`. Import `database/sia_mulia_flow.sql` di root paket.
- `sia_mbr.sql` di folder ini hanya untuk instalasi mandiri (tanpa portal). Kode API di portal sudah disesuaikan ke tabel `pg_*`.
- Seluruh endpoint `php/api/*.php` dilindungi `config/guard.php` (wajib login dan akses siklus `pengeluaran`).
