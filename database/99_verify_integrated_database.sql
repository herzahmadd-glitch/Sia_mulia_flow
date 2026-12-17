-- MULIAFLOW | VERIFIKASI STRUKTUR DATABASE PUSAT
-- Pilih schema sia_mulia_flow sebelum menjalankan. Semua query read-only.
SELECT DATABASE() AS database_aktif,
       VERSION() AS versi_server,
       @@character_set_database AS charset_database,
       @@collation_database AS collation_database;

-- 1. Tabel inti dan integrasi yang wajib tersedia.
SELECT expected.table_name,
       CASE WHEN actual.table_name IS NULL THEN 'MISSING' ELSE 'OK' END AS status
FROM (
  SELECT 'ak_pengguna' table_name UNION ALL SELECT 'ak_antrean_jurnal'
  UNION ALL SELECT 'ak_aturan_jurnal' UNION ALL SELECT 'ak_jurnal_umum'
  UNION ALL SELECT 'pd_barang' UNION ALL SELECT 'pd_sales_order'
  UNION ALL SELECT 'pd_sales_order_detail' UNION ALL SELECT 'pd_surat_jalan'
  UNION ALL SELECT 'pg_items' UNION ALL SELECT 'pg_goods_receipts'
  UNION ALL SELECT 'pg_supplier_invoices' UNION ALL SELECT 'pr_bahan_baku'
  UNION ALL SELECT 'pr_perintah_produksi' UNION ALL SELECT 'pr_permintaan_bahan'
  UNION ALL SELECT 'pr_biaya_produksi' UNION ALL SELECT 'pr_hpp_produksi'
  UNION ALL SELECT 'pay_karyawan' UNION ALL SELECT 'pay_jam_kerja_tkl'
  UNION ALL SELECT 'pay_daftar_gaji' UNION ALL SELECT 'sia_pemetaan_persediaan'
  UNION ALL SELECT 'pd_mutasi_persediaan' UNION ALL SELECT 'sia_integrasi_payroll_tkl'
  UNION ALL SELECT 'sia_permintaan_produksi_so' UNION ALL SELECT 'sia_integrasi_bb_produksi'
  UNION ALL SELECT 'sia_schema_version'
) expected
LEFT JOIN information_schema.tables actual
  ON actual.table_schema = DATABASE() AND actual.table_name = expected.table_name
ORDER BY status DESC, expected.table_name;

-- 2. Stored procedure inti.
SELECT expected.routine_name,
       CASE WHEN r.routine_name IS NULL THEN 'MISSING' ELSE 'OK' END AS status
FROM (
  SELECT 'sp_terima_peristiwa' routine_name UNION ALL
  SELECT 'sp_pastikan_periode_terbuka' UNION ALL
  SELECT 'sp_nomor_dokumen'
) expected
LEFT JOIN information_schema.routines r
  ON r.routine_schema=DATABASE() AND r.routine_type='PROCEDURE'
 AND r.routine_name=expected.routine_name
ORDER BY expected.routine_name;

-- 3. Versi schema yang terpasang.
SELECT version_code, description, applied_at
FROM sia_schema_version
ORDER BY applied_at DESC;

-- 4. Jumlah objek per keluarga tabel.
SELECT CASE
  WHEN table_name LIKE 'pd\\_%' THEN 'PENDAPATAN'
  WHEN table_name LIKE 'pg\\_%' THEN 'PENGELUARAN'
  WHEN table_name LIKE 'pr\\_%' THEN 'PRODUKSI'
  WHEN table_name LIKE 'pay\\_%' THEN 'PENGGAJIAN'
  WHEN table_name LIKE 'ak\\_%' THEN 'AKUNTANSI'
  WHEN table_name LIKE 'sia\\_%' THEN 'INTEGRASI'
  ELSE 'LAINNYA' END AS modul,
  COUNT(*) AS jumlah_tabel
FROM information_schema.tables
WHERE table_schema=DATABASE() AND table_type='BASE TABLE'
GROUP BY modul ORDER BY modul;
