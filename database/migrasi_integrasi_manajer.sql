-- Upgrade integrasi manajer MuliaFlow untuk database yang sudah berisi data.
-- Pilih database sia_mulia_flow di phpMyAdmin sebelum menjalankan file ini.
-- Backup database terlebih dahulu.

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

DELETE FROM `ak_aturan_jurnal` WHERE `kode_peristiwa`='GJ-GAJI';
INSERT INTO `ak_aturan_jurnal` (`id_aturan`,`kode_peristiwa`,`urutan`,`kode_akun`,`posisi`,`komponen`,`akun_dinamis`,`keterangan_baris`) VALUES
(34,'GJ-GAJI',1,'1302','Debit','btkl',0,'Tenaga kerja langsung ke barang dalam proses'),
(35,'GJ-GAJI',2,'5402','Debit','bop',0,'Tenaga kerja tidak langsung / overhead'),
(36,'GJ-GAJI',3,'5201','Debit','adm',0,'Beban gaji administrasi'),
(37,'GJ-GAJI',4,'2102','Kredit','bersih',0,'Utang gaji bersih'),
(38,'GJ-GAJI',5,'2103','Kredit','pph21',0,'Utang PPh 21'),
(39,'GJ-GAJI',6,'2104','Kredit','bpjs',0,'Utang BPJS');

ALTER EVENT `ev_sinkron_akuntansi` DISABLE;

DELIMITER $$
DROP PROCEDURE IF EXISTS `sp_terima_peristiwa`;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_terima_peristiwa` (IN `p_kode` VARCHAR(20), IN `p_no_referensi` VARCHAR(30), IN `p_tanggal` DATE, IN `p_komponen` JSON, IN `p_id_user` INT, IN `p_no_ref_bank` VARCHAR(30), IN `p_keterangan` VARCHAR(200), OUT `p_no_jurnal` VARCHAR(20), OUT `p_status` VARCHAR(10))   sp_main: BEGIN
  DECLARE v_id BIGINT;
  DECLARE v_status VARCHAR(10);
  DECLARE v_idx INT DEFAULT 0;
  DECLARE v_len INT DEFAULT 0;

  SET p_no_jurnal = NULL;
  SET p_status = NULL;

  IF NOT EXISTS (
    SELECT 1 FROM ak_sumber_peristiwa
    WHERE BINARY kode_peristiwa = BINARY p_kode
      AND status_aktif = 1
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Kode peristiwa tidak dikenal atau nonaktif';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM ak_persetujuan_integrasi a
    WHERE BINARY a.kode_peristiwa = BINARY p_kode
      AND BINARY a.no_referensi = BINARY p_no_referensi
      AND BINARY a.status = BINARY 'Disetujui'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Dokumen belum memperoleh persetujuan manajer';
  END IF;

  IF p_komponen IS NULL
     OR JSON_VALID(p_komponen) = 0
     OR BINARY JSON_TYPE(p_komponen) <> BINARY 'ARRAY' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Komponen harus berupa JSON array [{"k":"nama","n":nilai}]';
  END IF;

  SELECT id_antrean, status
    INTO v_id, v_status
  FROM ak_antrean_jurnal
  WHERE BINARY kode_peristiwa = BINARY p_kode
    AND BINARY no_referensi = BINARY p_no_referensi
  FOR UPDATE;

  IF v_id IS NULL THEN
    INSERT INTO ak_antrean_jurnal
      (kode_peristiwa, no_referensi, tanggal, keterangan,
       no_referensi_bank, id_user_pengirim)
    VALUES
      (p_kode, p_no_referensi, p_tanggal, p_keterangan,
       p_no_ref_bank, p_id_user);
    SET v_id = LAST_INSERT_ID();
  ELSEIF BINARY v_status = BINARY 'Berhasil' THEN
    SELECT no_jurnal INTO p_no_jurnal
    FROM ak_antrean_jurnal
    WHERE id_antrean = v_id;
    SET p_status = 'Berhasil';
    LEAVE sp_main;
  ELSE
    UPDATE ak_antrean_jurnal
       SET tanggal = p_tanggal,
           keterangan = p_keterangan,
           no_referensi_bank = p_no_ref_bank,
           id_user_pengirim = COALESCE(p_id_user, id_user_pengirim),
           status = 'Menunggu'
     WHERE id_antrean = v_id;
    DELETE FROM ak_antrean_komponen WHERE id_antrean = v_id;
  END IF;

  SET v_len = JSON_LENGTH(p_komponen);
  SET v_idx = 0;
  WHILE v_idx < v_len DO
    INSERT INTO ak_antrean_komponen (id_antrean, komponen, nilai, kode_akun)
    VALUES (
      v_id,
      JSON_UNQUOTE(JSON_EXTRACT(p_komponen, CONCAT('$[', v_idx, '].k'))),
      CAST(JSON_UNQUOTE(JSON_EXTRACT(p_komponen, CONCAT('$[', v_idx, '].n'))) AS DECIMAL(15,2)),
      NULLIF(JSON_UNQUOTE(JSON_EXTRACT(p_komponen, CONCAT('$[', v_idx, '].akun'))), 'null')
    );
    SET v_idx = v_idx + 1;
  END WHILE;

  CALL sp_proses_antrean(v_id);

  SELECT status, no_jurnal
    INTO p_status, p_no_jurnal
  FROM ak_antrean_jurnal
  WHERE id_antrean = v_id;
END$$
DROP PROCEDURE IF EXISTS `sp_proses_antrean_tertunda`;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_antrean_tertunda` ()   BEGIN
  DECLARE v_selesai INT DEFAULT 0;
  DECLARE v_id BIGINT;
  DECLARE c_antrean CURSOR FOR
    SELECT q.id_antrean FROM ak_antrean_jurnal q
    JOIN ak_persetujuan_integrasi a
      ON BINARY a.kode_peristiwa = BINARY q.kode_peristiwa
     AND BINARY a.no_referensi = BINARY q.no_referensi
    WHERE q.status IN ('Menunggu', 'Gagal') AND q.percobaan < 5
      AND BINARY a.status = BINARY 'Disetujui'
    ORDER BY q.id_antrean;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;

  OPEN c_antrean;
  baca: LOOP
    FETCH c_antrean INTO v_id;
    IF v_selesai = 1 THEN LEAVE baca; END IF;
    CALL sp_proses_antrean(v_id);
  END LOOP;
  CLOSE c_antrean;

  SELECT status, COUNT(*) AS jumlah FROM ak_antrean_jurnal GROUP BY status;
END$$
DROP PROCEDURE IF EXISTS `sp_sinkron_produksi`;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_sinkron_produksi` (IN `p_id_user` INT)   BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Sinkronisasi otomatis lama dinonaktifkan. Ajukan biaya/HPP melalui modul Produksi dan minta persetujuan manajer.';
END$$
DELIMITER ;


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
