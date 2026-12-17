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
