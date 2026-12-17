-- MULIAFLOW | UPGRADE DATABASE TERPADU
-- Backup database terlebih dahulu. Jalankan pada schema sia_mulia_flow.

-- SOURCE: 20261213_integrasi_persediaan_lintas_siklus.sql
-- MuliaFlow: pemetaan item lintas siklus dan audit mutasi barang jadi Pendapatan
CREATE TABLE IF NOT EXISTS `sia_pemetaan_persediaan` (
  `mapping_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jenis_integrasi` ENUM('PEMBELIAN_KE_PRODUKSI','PRODUKSI_KE_PENDAPATAN') NOT NULL,
  `id_sumber` VARCHAR(50) NOT NULL,
  `id_tujuan` VARCHAR(50) NOT NULL,
  `faktor_konversi` DECIMAL(18,6) NOT NULL DEFAULT 1.000000 COMMENT 'Unit tujuan per 1 unit sumber',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`mapping_id`),
  UNIQUE KEY `uq_sia_map_source` (`jenis_integrasi`,`id_sumber`),
  UNIQUE KEY `uq_sia_map_target` (`jenis_integrasi`,`id_tujuan`),
  CONSTRAINT `chk_sia_map_factor` CHECK (`faktor_konversi` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pd_mutasi_persediaan` (
  `mutation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_barang` VARCHAR(10) NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `jenis_mutasi` ENUM('MASUK_PRODUKSI','KELUAR_PENJUALAN','PENYESUAIAN') NOT NULL,
  `referensi_sumber` VARCHAR(30) NOT NULL,
  `kuantitas` DECIMAL(18,3) NOT NULL,
  `harga_satuan` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `nilai_mutasi` DECIMAL(18,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`mutation_id`),
  UNIQUE KEY `uq_pd_mutasi_ref` (`kode_barang`,`jenis_mutasi`,`referensi_sumber`),
  KEY `idx_pd_mutasi_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- SOURCE: 20261213_integrasi_payroll_tkl.sql
-- Tahap 3: audit integrasi Payroll TKL -> Produksi PR-4 / HPP
-- Jalankan sekali pada database sia_mulia_flow.
CREATE TABLE IF NOT EXISTS `sia_integrasi_payroll_tkl` (
  `id_integrasi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_jam_tkl` INT NOT NULL,
  `id_daftar_gaji` INT NOT NULL,
  `id_biaya` INT NOT NULL,
  `no_perintah` VARCHAR(20) NOT NULL,
  `nilai_tkl` DECIMAL(15,2) NOT NULL,
  `disinkronkan_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_integrasi`),
  UNIQUE KEY `uq_sia_payroll_tkl_jam` (`id_jam_tkl`),
  UNIQUE KEY `uq_sia_payroll_tkl_biaya` (`id_biaya`),
  KEY `idx_sia_payroll_tkl_perintah` (`no_perintah`),
  KEY `idx_sia_payroll_tkl_daftar` (`id_daftar_gaji`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- SOURCE: 20261213_integrasi_sales_order_ppic.sql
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

-- SOURCE: 20261213_integrasi_bb_produksi.sql
-- Jalankan satu kali pada database sia_mulia_flow.
-- Audit integrasi pemakaian bahan baku Produksi -> biaya BB perintah produksi.
CREATE TABLE IF NOT EXISTS sia_integrasi_bb_produksi (
  id_integrasi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_pb VARCHAR(20) NOT NULL,
  id_bahan VARCHAR(10) NOT NULL,
  id_biaya INT NOT NULL,
  no_perintah VARCHAR(20) NOT NULL,
  nilai_bb DECIMAL(15,2) NOT NULL,
  disinkronkan_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_integrasi),
  UNIQUE KEY uq_sia_bb_pb_bahan (no_pb,id_bahan),
  UNIQUE KEY uq_sia_bb_id_biaya (id_biaya),
  KEY idx_sia_bb_perintah (no_perintah)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- SOURCE: 20261213_schema_version.sql
-- Idempotent: aman dijalankan berulang kali pada schema pusat.
CREATE TABLE IF NOT EXISTS `sia_schema_version` (
  `version_code` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sia_schema_version` (`version_code`,`description`)
VALUES ('2026.12.13-integrated-v1','Schema pusat lintas siklus MuliaFlow: PD, PG, PR, PAY, AK dan audit integrasi')
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`);
