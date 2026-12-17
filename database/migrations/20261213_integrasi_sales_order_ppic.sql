-- Integrasi Sales Order yang disetujui / pending stok ke antrean PPIC.
-- Jalankan satu kali pada database sia_mulia_flow.
CREATE TABLE IF NOT EXISTS sia_permintaan_produksi_so (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_so VARCHAR(20) NOT NULL,
  id_detail_so INT NOT NULL,
  kode_barang VARCHAR(10) NOT NULL,
  id_barang_produksi VARCHAR(10) DEFAULT NULL,
  qty_pesanan DECIMAL(12,3) NOT NULL,
  stok_tersedia DECIMAL(12,3) NOT NULL DEFAULT 0,
  qty_perintah_terbuka DECIMAL(12,3) NOT NULL DEFAULT 0,
  qty_kebutuhan_produksi DECIMAL(12,3) NOT NULL DEFAULT 0,
  faktor_konversi DECIMAL(18,6) NOT NULL DEFAULT 1,
  status ENUM('PERLU_PPIC','PERINTAH_DIBUAT','TIDAK_PERLU_PRODUKSI','TIDAK_DIPETAKAN') NOT NULL DEFAULT 'PERLU_PPIC',
  no_perintah VARCHAR(20) DEFAULT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sia_so_detail_ppic (no_so,id_detail_so),
  KEY idx_sia_ppic_status (status),
  KEY idx_sia_ppic_product (id_barang_produksi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
