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
