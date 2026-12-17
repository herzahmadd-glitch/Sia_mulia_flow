-- MuliaFlow: pemetaan persediaan Pendapatan <-> Produksi
-- Isi pemetaan secara manual setelah memeriksa SKU, varian, dan satuan.
CREATE TABLE IF NOT EXISTS `ak_pemetaan_persediaan` (
  `id_pemetaan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_barang_pd` VARCHAR(10) NOT NULL,
  `id_barang_pr` VARCHAR(10) NOT NULL,
  `konversi_pd_per_pr` DECIMAL(18,6) NOT NULL COMMENT 'Jumlah satuan pd_barang untuk 1 satuan pr_barang_jadi',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `catatan_verifikasi` VARCHAR(255) DEFAULT NULL,
  `dibuat_oleh` INT DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pemetaan`),
  UNIQUE KEY `uq_pemetaan_pd` (`kode_barang_pd`),
  UNIQUE KEY `uq_pemetaan_pr` (`id_barang_pr`),
  CONSTRAINT `chk_konversi_pd_pr` CHECK (`konversi_pd_per_pr` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log mutasi lintas modul untuk audit dan idempotensi.
CREATE TABLE IF NOT EXISTS `ak_mutasi_persediaan_siklus` (
  `id_mutasi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_referensi` VARCHAR(40) NOT NULL,
  `jenis_mutasi` ENUM('PRODUKSI_MASUK','PENJUALAN_KELUAR') NOT NULL,
  `kode_barang_pd` VARCHAR(10) NOT NULL,
  `id_barang_pr` VARCHAR(10) NOT NULL,
  `qty_pd` DECIMAL(18,3) NOT NULL,
  `qty_pr` DECIMAL(18,3) NOT NULL,
  `hpp_total` DECIMAL(18,2) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mutasi`),
  UNIQUE KEY `uq_mutasi_ref_item` (`no_referensi`,`jenis_mutasi`,`kode_barang_pd`),
  KEY `idx_mutasi_barang` (`kode_barang_pd`,`id_barang_pr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
