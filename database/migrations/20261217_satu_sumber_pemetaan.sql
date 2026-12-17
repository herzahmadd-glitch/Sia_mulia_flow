-- MuliaFlow: satukan skema lintas siklus ke satu sumber.
-- 1) Tabel persetujuan integrasi dan pemetaan persediaan yang sebelumnya hanya ada di file migrasi lepas.
-- 2) Akun 5402 (Beban TKL) yang dipakai aturan jurnal GJ-GAJI.
-- 3) Pemetaan Produksi -> Pendapatan dipindahkan ke sia_pemetaan_persediaan, satu-satunya tabel yang dibaca alur PB, antrean PPIC, persetujuan PBJ, dan pengiriman.
-- Idempotent: aman dijalankan ulang. Jalankan di database sia_mulia_flow.

CREATE TABLE IF NOT EXISTS `ak_persetujuan_integrasi` (
  `id_persetujuan_integrasi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_peristiwa` VARCHAR(20) NOT NULL,
  `no_referensi` VARCHAR(30) NOT NULL,
  `tanggal` DATE NOT NULL,
  `keterangan` VARCHAR(200) DEFAULT NULL,
  `no_referensi_bank` VARCHAR(30) DEFAULT NULL,
  `komponen_json` LONGTEXT NOT NULL,
  `status` ENUM('Menunggu','Disetujui','Ditolak','Gagal') NOT NULL DEFAULT 'Menunggu',
  `id_user_pengaju` INT DEFAULT NULL,
  `id_user_penyetuju` INT DEFAULT NULL,
  `catatan_penyetuju` VARCHAR(500) DEFAULT NULL,
  `no_jurnal` VARCHAR(20) DEFAULT NULL,
  `pesan_error` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_persetujuan_integrasi`),
  UNIQUE KEY `uq_integrasi_event_ref` (`kode_peristiwa`,`no_referensi`),
  KEY `idx_integrasi_status_tanggal` (`status`,`tanggal`),
  CONSTRAINT `chk_integrasi_json` CHECK (JSON_VALID(`komponen_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ak_akun` (`kode_akun`,`nama_akun`,`kelompok`,`saldo_normal`,`kode_induk`,`tipe`,`kas_bank`,`status_aktif`)
VALUES ('5402','Beban Tenaga Kerja Tidak Langsung','Beban','Debit','5000','Detail',0,1)
ON DUPLICATE KEY UPDATE `nama_akun`=VALUES(`nama_akun`),`status_aktif`=1;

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

INSERT INTO `sia_pemetaan_persediaan` (`jenis_integrasi`,`id_sumber`,`id_tujuan`,`faktor_konversi`,`aktif`)
SELECT 'PRODUKSI_KE_PENDAPATAN', m.`id_barang_pr`, m.`kode_barang_pd`, m.`konversi_pd_per_pr`, 1
FROM `ak_pemetaan_persediaan` m
WHERE m.`aktif` = 1
ON DUPLICATE KEY UPDATE `id_tujuan`=VALUES(`id_tujuan`), `faktor_konversi`=VALUES(`faktor_konversi`), `aktif`=1;

INSERT INTO `sia_schema_version` (`version_code`,`description`)
VALUES ('2026.12.17-satu-sumber-v1','Satu sumber pemetaan persediaan lintas siklus, tabel persetujuan integrasi, dan akun 5402')
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`);
