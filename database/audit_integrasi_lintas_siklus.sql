-- MULIAFLOW | AUDIT INTEGRASI LINTAS SIKLUS
-- Seluruh perintah di bawah bersifat READ-ONLY (SELECT). Jalankan setelah seluruh
-- migration integrasi diterapkan pada database sia_mulia_flow.
-- Hasil perlu ditinjau; tidak semua selisih otomatis merupakan kesalahan.

-- 1. Sales Order yang sudah disetujui/pending tetapi belum memiliki antrean PPIC.
SELECT 'SO_TANPA_ANTREAN_PPIC' AS pemeriksaan, so.no_so, so.status,
       COUNT(d.id_detail) AS jumlah_detail
FROM pd_sales_order so
JOIN pd_sales_order_detail d ON d.no_so = so.no_so
LEFT JOIN sia_permintaan_produksi_so q
       ON q.no_so = d.no_so AND q.id_detail_so = d.id_detail
WHERE so.status IN ('Disetujui','Pending') AND q.id IS NULL
GROUP BY so.no_so, so.status;

-- 2. Antrean PPIC yang menyatakan perintah dibuat tetapi referensinya tidak valid.
SELECT 'ANTREAN_PPIC_PERINTAH_TIDAK_DITEMUKAN' AS pemeriksaan,
       q.id, q.no_so, q.kode_barang, q.no_perintah, q.status
FROM sia_permintaan_produksi_so q
LEFT JOIN pr_perintah_produksi pp ON pp.no_perintah = q.no_perintah
WHERE q.status = 'PERINTAH_DIBUAT'
  AND (q.no_perintah IS NULL OR pp.no_perintah IS NULL);

-- 3. Perintah produksi selesai tetapi belum memiliki HPP.
SELECT 'PRODUKSI_SELESAI_TANPA_HPP' AS pemeriksaan,
       pp.no_perintah, pp.id_barang, pp.qty_rencana, pp.status_produksi
FROM pr_perintah_produksi pp
LEFT JOIN pr_hpp_produksi h ON h.no_perintah = pp.no_perintah
WHERE pp.status_produksi = 'Selesai' AND h.no_perintah IS NULL;

-- 4. HPP produksi yang belum memiliki jurnal PR-HPP berhasil/Posted.
SELECT '_HPP_TANPA_JURNAL_PR_HPP' AS pemeriksaan,
       h.no_perintah, h.total_hpp, h.no_jurnal,
       a.status AS status_antrean, a.no_jurnal AS jurnal_antrean
FROM pr_hpp_produksi h
LEFT JOIN ak_antrean_jurnal a
       ON a.kode_peristiwa = 'PR-HPP' AND a.no_referensi = h.no_perintah
LEFT JOIN ak_jurnal_umum j ON j.no_jurnal = h.no_jurnal
WHERE h.no_jurnal IS NULL OR a.status <> 'Berhasil'
   OR j.no_jurnal IS NULL OR j.status_posting <> 'Posted';

-- 5. Biaya produksi lengkap yang belum menghasilkan peristiwa PR-BIAYA berhasil.
SELECT 'BIAYA_PRODUKSI_TANPA_JURNAL_PR_BIAYA' AS pemeriksaan,
       b.no_perintah,
       SUM(CASE WHEN b.jenis_biaya='BB' THEN b.jumlah_biaya ELSE 0 END) AS total_bb,
       SUM(CASE WHEN b.jenis_biaya='TKL' THEN b.jumlah_biaya ELSE 0 END) AS total_tkl,
       SUM(CASE WHEN b.jenis_biaya='BOP' THEN b.jumlah_biaya ELSE 0 END) AS total_bop,
       a.status AS status_antrean, a.pesan_error
FROM pr_biaya_produksi b
LEFT JOIN ak_antrean_jurnal a
       ON a.kode_peristiwa='PR-BIAYA' AND a.no_referensi=b.no_perintah
GROUP BY b.no_perintah, a.status, a.pesan_error
HAVING COUNT(DISTINCT b.jenis_biaya)=3 AND (a.status IS NULL OR a.status <> 'Berhasil');

-- 6. Pemakaian bahan yang sudah dikeluarkan tetapi tidak memiliki jejak integrasi biaya BB.
SELECT 'PB_DIKELUARKAN_TANPA_AUDIT_BB' AS pemeriksaan,
       pb.no_pb, pb.no_perintah, d.id_bahan, d.qty_dikeluarkan,
       m.nilai_mutasi
FROM pr_permintaan_bahan pb
JOIN pr_detail_permintaan_bahan d ON d.no_pb = pb.no_pb
LEFT JOIN sia_integrasi_bb_produksi x
       ON x.no_pb = pb.no_pb AND x.id_bahan = d.id_bahan
LEFT JOIN pr_mutasi_stok m
       ON m.no_referensi = pb.no_pb AND m.id_item = d.id_bahan
      AND m.jenis_item = 'Bahan' AND m.jenis_mutasi = 'Keluar'
WHERE pb.status_pb = 'Dikeluarkan'
  AND (x.id_integrasi IS NULL OR m.id_mutasi IS NULL);

-- 7. Audit biaya TKL yang kehilangan baris biaya produksinya.
SELECT 'AUDIT_TKL_TANPA_BIAYA_PRODUKSI' AS pemeriksaan,
       x.id_integrasi, x.id_jam_tkl, x.id_daftar_gaji,
       x.id_biaya, x.no_perintah, x.nilai_tkl
FROM sia_integrasi_payroll_tkl x
LEFT JOIN pr_biaya_produksi b ON b.id_biaya = x.id_biaya
WHERE b.id_biaya IS NULL;

-- 8. Timesheet TKL terverifikasi yang cocok dengan perintah produksi dan daftar gaji
-- disetujui, tetapi belum tersinkron. Ini perlu ditinjau; sebagian bisa sengaja dilewati
-- bila HPP sudah final atau perintah tidak lagi aktif.
SELECT 'TIMESHEET_TKL_BELUM_TERSINKRON' AS pemeriksaan,
       t.id_jam_tkl, t.id_karyawan, t.tanggal, t.no_pesanan, t.biaya_tkl,
       d.id_daftar_gaji, d.status AS status_daftar_gaji,
       pp.status_produksi
FROM pay_jam_kerja_tkl t
JOIN pr_perintah_produksi pp ON pp.no_perintah = t.no_pesanan
JOIN pay_periode_gaji p ON t.tanggal BETWEEN p.tanggal_mulai AND p.tanggal_akhir
JOIN pay_daftar_gaji d ON d.id_periode = p.id_periode AND d.status = 'Disetujui'
JOIN pay_detail_gaji dg ON dg.id_daftar_gaji = d.id_daftar_gaji
                        AND dg.id_karyawan = t.id_karyawan
LEFT JOIN sia_integrasi_payroll_tkl x ON x.id_jam_tkl = t.id_jam_tkl
LEFT JOIN pr_hpp_produksi h ON h.no_perintah = pp.no_perintah
WHERE t.status = 'Terverifikasi'
  AND t.biaya_tkl > 0
  AND x.id_jam_tkl IS NULL
  AND h.no_perintah IS NULL
  AND pp.status_produksi IN ('Direncanakan','Berjalan','Pemeriksaan Mutu','Produksi Ulang','Disetujui');

-- 9. Surat Jalan terkirim yang belum memiliki jurnal HPP penjualan.
SELECT 'SURAT_JALAN_TANPA_JURNAL_HPP' AS pemeriksaan,
       sj.no_sj, sj.no_so, sj.tgl_kirim,
       a.status AS status_antrean, a.pesan_error
FROM pd_surat_jalan sj
LEFT JOIN ak_antrean_jurnal a
       ON a.kode_peristiwa='PD-HPP' AND a.no_referensi=sj.no_sj
LEFT JOIN ak_jurnal_umum j ON j.no_jurnal = a.no_jurnal
WHERE sj.status IN ('Dikirim','Diterima')
  AND (a.status IS NULL OR a.status <> 'Berhasil'
       OR j.no_jurnal IS NULL OR j.status_posting <> 'Posted');

-- 10. Semua antrean jurnal yang belum berhasil. Ini adalah daftar tindak lanjut utama.
SELECT 'ANTREAN_JURNAL_BERMASALAH' AS pemeriksaan,
       a.kode_peristiwa, a.no_referensi, a.tanggal,
       a.status, a.percobaan, a.pesan_error, a.no_jurnal
FROM ak_antrean_jurnal a
WHERE a.status IN ('Menunggu','Gagal')
ORDER BY a.tanggal, a.kode_peristiwa, a.no_referensi;

-- 11. Selisih saldo stok modul Pendapatan terhadap kartu mutasi integrasi.
-- Selisih bukan otomatis error: saldo awal/penyesuaian legacy mungkin belum dimigrasikan.
SELECT 'SELISIH_STOK_VS_KARTU_MUTASI' AS pemeriksaan,
       b.kode_barang, b.nama_barang, b.stok AS stok_master,
       COALESCE(SUM(CASE
         WHEN m.jenis_mutasi='MASUK_PRODUKSI' THEN m.kuantitas
         WHEN m.jenis_mutasi='KELUAR_PENJUALAN' THEN -m.kuantitas
         WHEN m.jenis_mutasi='PENYESUAIAN' THEN m.kuantitas
         ELSE 0 END),0) AS net_mutasi,
       b.stok - COALESCE(SUM(CASE
         WHEN m.jenis_mutasi='MASUK_PRODUKSI' THEN m.kuantitas
         WHEN m.jenis_mutasi='KELUAR_PENJUALAN' THEN -m.kuantitas
         WHEN m.jenis_mutasi='PENYESUAIAN' THEN m.kuantitas
         ELSE 0 END),0) AS selisih
FROM pd_barang b
LEFT JOIN pd_mutasi_persediaan m ON m.kode_barang=b.kode_barang
GROUP BY b.kode_barang, b.nama_barang, b.stok
HAVING ABS(selisih) > 0.001;

-- 12. Pemetaan persediaan yang tidak lagi menunjuk ke master sumber/tujuan.
-- Karena ID master lintas modul tidak memakai FK, pemeriksaan ini dilakukan manual
-- melalui daftar mapping dan master terkait pada menu Integrasi Persediaan.
SELECT 'DAFTAR_PEMETAAN_AKTIF_PERLU_VERIFIKASI' AS pemeriksaan,
       mapping_id, jenis_integrasi, id_sumber, id_tujuan,
       faktor_konversi, aktif
FROM sia_pemetaan_persediaan
WHERE aktif = 1
ORDER BY jenis_integrasi, id_sumber;
