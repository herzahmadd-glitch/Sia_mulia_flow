-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 02:22 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_akuntansi`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_balik_jurnal` (IN `p_no_jurnal` VARCHAR(20), IN `p_id_user` INT, IN `p_tanggal` DATE, IN `p_alasan` VARCHAR(150), OUT `p_no_baru` VARCHAR(20))   BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_dibalik VARCHAR(20);
  DECLARE v_siklus VARCHAR(20);
  DECLARE v_ket VARCHAR(200);
  DECLARE v_tgl DATE;
  DECLARE v_err VARCHAR(255);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    DELETE FROM detail_jurnal WHERE no_jurnal = p_no_baru;
    DELETE FROM jurnal_umum WHERE no_jurnal = p_no_baru AND status_posting = 'Draft';
    SET p_no_baru = NULL;
    RESIGNAL;
  END;

  SELECT status_posting, dibalik_oleh, siklus, keterangan
    INTO v_status, v_dibalik, v_siklus, v_ket
  FROM jurnal_umum WHERE no_jurnal = p_no_jurnal FOR UPDATE;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jurnal tidak ditemukan';
  END IF;
  IF v_status <> 'Posted' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya jurnal Posted yang dapat dibalik; jurnal Draft cukup dihapus';
  END IF;
  IF v_dibalik IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jurnal ini sudah pernah dibalik';
  END IF;

  SET v_tgl = COALESCE(p_tanggal, CURDATE());
  CALL sp_pastikan_periode_terbuka(v_tgl);
  CALL sp_nomor_dokumen('JU', v_tgl, p_no_baru);

  INSERT INTO jurnal_umum (no_jurnal, tanggal, siklus, sumber, no_referensi, keterangan,
                           status_posting, no_jurnal_asal, id_user)
  VALUES (p_no_baru, v_tgl, v_siklus, 'Manual', p_no_jurnal,
          LEFT(CONCAT('Pembalik ', p_no_jurnal, ': ', COALESCE(p_alasan, v_ket)), 200),
          'Draft', p_no_jurnal, p_id_user);

  INSERT INTO detail_jurnal (no_jurnal, urutan, kode_akun, debit, kredit, keterangan)
  SELECT p_no_baru, urutan, kode_akun, kredit, debit, keterangan
  FROM detail_jurnal WHERE no_jurnal = p_no_jurnal;

  UPDATE jurnal_umum SET status_posting = 'Posted', id_user_posting = p_id_user WHERE no_jurnal = p_no_baru;
  UPDATE jurnal_umum SET dibalik_oleh = p_no_baru WHERE no_jurnal = p_no_jurnal;

  INSERT INTO audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
  VALUES (p_id_user, 'Jurnal & Laporan', 'Tambah', 'jurnal_umum', p_no_baru, p_no_jurnal, p_alasan);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_buat_jurnal_mutasi` (IN `p_id_mutasi` BIGINT, IN `p_id_user` INT, OUT `p_no_jurnal` VARCHAR(20))   BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_tgl DATE;
  DECLARE v_nominal DECIMAL(15,2);
  DECLARE v_uraian VARCHAR(200);
  DECLARE v_akun VARCHAR(10);
  DECLARE v_s VARCHAR(10);

  SET p_no_jurnal = NULL;

  SELECT m.status_cocok, m.tanggal, m.nominal, m.uraian, r.kode_akun
    INTO v_status, v_tgl, v_nominal, v_uraian, v_akun
  FROM mutasi_bank m
  JOIN rekening_bank r ON r.id_rekening = m.id_rekening
  WHERE m.id_mutasi_bank = p_id_mutasi;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Mutasi bank tidak ditemukan';
  END IF;

  IF BINARY v_status <> BINARY 'Belum Ada Jurnal' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal hanya dibuat untuk mutasi berstatus Belum Ada Jurnal';
  END IF;

  CALL sp_terima_peristiwa(
    IF(v_nominal < 0, 'UM-BANK-BEBAN', 'UM-BANK-BUNGA'),
    CONCAT('MB-', p_id_mutasi),
    v_tgl,
    JSON_ARRAY(JSON_OBJECT('k', 'nilai', 'n', ABS(v_nominal), 'akun', v_akun)),
    p_id_user,
    NULL,
    LEFT(v_uraian, 200),
    p_no_jurnal,
    v_s
  );

  IF BINARY v_s = BINARY 'Berhasil' THEN
    UPDATE mutasi_bank
       SET status_cocok = 'Cocok', no_jurnal = p_no_jurnal
     WHERE id_mutasi_bank = p_id_mutasi;
  ELSE
    SET p_no_jurnal = NULL;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_cocokkan_mutasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7))   BEGIN
    DECLARE v_selesai INT DEFAULT 0;
    DECLARE v_id BIGINT;
    DECLARE v_tgl DATE;
    DECLARE v_nominal DECIMAL(15,2);
    DECLARE v_ref VARCHAR(30);
    DECLARE v_akun VARCHAR(10);
    DECLARE v_j VARCHAR(20);

    DECLARE c_mutasi CURSOR FOR
        SELECT id_mutasi_bank, tanggal, nominal, no_referensi_bank
        FROM mutasi_bank
        WHERE id_rekening = p_id_rekening
          AND BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
          AND BINARY status_cocok <> BINARY 'Cocok'
        ORDER BY tanggal, id_mutasi_bank;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;

    SELECT kode_akun
      INTO v_akun
    FROM rekening_bank
    WHERE id_rekening = p_id_rekening;

    IF v_akun IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rekening bank tidak ditemukan';
    END IF;

    OPEN c_mutasi;

    baca: LOOP
        FETCH c_mutasi INTO v_id, v_tgl, v_nominal, v_ref;

        IF v_selesai = 1 THEN
            LEAVE baca;
        END IF;

        SET v_j = NULL;

        SELECT j.no_jurnal
          INTO v_j
        FROM jurnal_umum j
        JOIN detail_jurnal d
          ON BINARY d.no_jurnal = BINARY j.no_jurnal
         AND BINARY d.kode_akun = BINARY v_akun
         AND (d.debit - d.kredit) = v_nominal
        WHERE BINARY j.status_posting = BINARY 'Posted'
          AND NOT EXISTS (
              SELECT 1
              FROM mutasi_bank x
              WHERE x.no_jurnal IS NOT NULL
                AND BINARY x.no_jurnal = BINARY j.no_jurnal
                AND x.id_rekening = p_id_rekening
                AND BINARY x.status_cocok = BINARY 'Cocok'
          )
          AND (
              (
                  v_ref IS NOT NULL
                  AND j.no_referensi_bank IS NOT NULL
                  AND BINARY j.no_referensi_bank = BINARY v_ref
              )
              OR
              (
                  v_ref IS NULL
                  AND j.no_referensi_bank IS NULL
                  AND j.tanggal BETWEEN v_tgl - INTERVAL 3 DAY
                                    AND v_tgl + INTERVAL 3 DAY
              )
          )
        ORDER BY ABS(DATEDIFF(j.tanggal, v_tgl)), j.no_jurnal
        LIMIT 1;

        -- SELECT ... INTO tanpa hasil memanggil handler NOT FOUND.
        -- Reset agar loop tetap dapat memproses mutasi berikutnya.
        SET v_selesai = 0;

        IF v_j IS NOT NULL THEN
            UPDATE mutasi_bank
               SET status_cocok = 'Cocok',
                   no_jurnal = v_j
             WHERE id_mutasi_bank = v_id;
        ELSE
            UPDATE mutasi_bank
               SET status_cocok = 'Belum Ada Jurnal',
                   no_jurnal = NULL
             WHERE id_mutasi_bank = v_id;
        END IF;
    END LOOP;

    CLOSE c_mutasi;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_hitung_buku_besar` (IN `p_periode` CHAR(7))   BEGIN
  INSERT INTO buku_besar (kode_akun, periode, saldo_awal, total_debit, total_kredit, saldo_akhir)
  SELECT kode_akun, periode, saldo_awal, total_debit, total_kredit, saldo_akhir
  FROM v_buku_besar_live
  WHERE BINARY periode = BINARY p_periode
  ON DUPLICATE KEY UPDATE
    saldo_awal = VALUES(saldo_awal),
    total_debit = VALUES(total_debit),
    total_kredit = VALUES(total_kredit),
    saldo_akhir = VALUES(saldo_akhir);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_isi_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  DECLARE v_deb DECIMAL(15,2);
  DECLARE v_kre DECIMAL(15,2);
  DECLARE v_total INT;
  DECLARE v_kurang INT;
  DECLARE v_draft INT;
  DECLARE v_mutasi INT;
  DECLARE v_antrean INT;
  DECLARE v_rekon INT;

  SELECT COALESCE(SUM(d.debit), 0), COALESCE(SUM(d.kredit), 0)
    INTO v_deb, v_kre
  FROM detail_jurnal d
  JOIN jurnal_umum j ON j.no_jurnal = d.no_jurnal
  WHERE BINARY j.periode = BINARY p_periode
    AND BINARY j.status_posting = BINARY 'Posted';

  SELECT COUNT(*), COALESCE(SUM(t.n < 2), 0)
    INTO v_total, v_kurang
  FROM (
    SELECT j.no_jurnal, COUNT(d.id_detail) AS n
    FROM jurnal_umum j
    LEFT JOIN detail_jurnal d ON d.no_jurnal = j.no_jurnal
    WHERE BINARY j.periode = BINARY p_periode
    GROUP BY j.no_jurnal
  ) t;

  SELECT COUNT(*) INTO v_draft
  FROM jurnal_umum
  WHERE BINARY periode = BINARY p_periode
    AND BINARY status_posting = BINARY 'Draft';

  SELECT COUNT(*) INTO v_mutasi
  FROM mutasi_bank
  WHERE BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
    AND BINARY status_cocok <> BINARY 'Cocok';

  SELECT COUNT(*) INTO v_antrean
  FROM antrean_jurnal
  WHERE BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
    AND BINARY status <> BINARY 'Berhasil';

  SELECT COUNT(*) INTO v_rekon
  FROM rekening_bank rb
  WHERE rb.status_aktif = 1
    AND NOT EXISTS (
      SELECT 1 FROM rekonsiliasi_kas_bank r
      WHERE r.id_rekening = rb.id_rekening
        AND BINARY r.periode = BINARY p_periode
        AND BINARY r.status = BINARY 'Sesuai'
    );

  DELETE FROM hasil_validasi_periode
  WHERE BINARY periode = BINARY p_periode;

  INSERT INTO hasil_validasi_periode
    (periode, kode_cek, judul, detail, status, id_user)
  VALUES
    (p_periode, 'DEBIT_KREDIT', 'Total debit sama dengan total kredit',
      CONCAT('Selisih Rp ', FORMAT(ABS(v_deb - v_kre), 0, 'id_ID')),
      IF(v_deb = v_kre, 'Lulus', 'Gagal'), p_id_user),
    (p_periode, 'MIN_2_BARIS', 'Semua jurnal punya minimal 2 baris',
      CONCAT(v_total, ' jurnal diperiksa'),
      IF(v_kurang = 0, 'Lulus', 'Gagal'), p_id_user),
    (p_periode, 'JURNAL_DRAFT', 'Jurnal berstatus draft',
      CONCAT(v_draft, ' jurnal belum diposting'),
      IF(v_draft = 0, 'Lulus', 'Perlu Ditinjau'), p_id_user),
    (p_periode, 'MUTASI_TANPA_JURNAL', 'Mutasi bank tanpa jurnal',
      CONCAT(v_mutasi, ' transaksi'),
      IF(v_mutasi = 0, 'Lulus', 'Gagal'), p_id_user),
    (p_periode, 'ANTREAN_SINKRON', 'Dokumen siklus yang belum menjadi jurnal',
      CONCAT(v_antrean, ' dokumen belum berhasil dijurnal'),
      IF(v_antrean = 0, 'Lulus', 'Gagal'), p_id_user),
    (p_periode, 'REKONSILIASI', 'Rekonsiliasi kas-bank sesuai untuk semua rekening aktif',
      CONCAT(v_rekon, ' rekening belum sesuai'),
      IF(v_rekon = 0, 'Lulus', 'Gagal'), p_id_user);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_kunci_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL sp_isi_validasi_periode(p_periode, p_id_user);

  IF EXISTS (
    SELECT 1 FROM hasil_validasi_periode
    WHERE BINARY periode = BINARY p_periode
      AND BINARY status <> BINARY 'Lulus'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode belum dapat dikunci: masih ada pemeriksaan yang belum lulus';
  END IF;

  CALL sp_hitung_buku_besar(p_periode);

  UPDATE periode_akuntansi
  SET status = 'Dikunci', tgl_kunci = NOW(), id_user_kunci = p_id_user
  WHERE BINARY periode = BINARY p_periode
    AND BINARY status = BINARY 'Terbuka';

  INSERT INTO audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
  VALUES (p_id_user, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', p_periode, 'Terbuka', 'Dikunci');
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_nomor_dokumen` (IN `p_prefix` VARCHAR(10), IN `p_tanggal` DATE, OUT `p_nomor` VARCHAR(20))   BEGIN
  DECLARE v_ym CHAR(6);
  DECLARE v_n INT;

  SET v_ym = DATE_FORMAT(p_tanggal, '%Y%m');

  INSERT INTO `urutan_dokumen` (`prefix`, `periode`, `terakhir`)
  VALUES (p_prefix, v_ym, 1)
  ON DUPLICATE KEY UPDATE `terakhir` = `terakhir` + 1;

  SELECT `terakhir` INTO v_n
  FROM `urutan_dokumen`
  WHERE BINARY `prefix` = BINARY p_prefix
    AND BINARY `periode` = BINARY v_ym;

  SET p_nomor = CONCAT(p_prefix, '-', v_ym, '-', LPAD(v_n, 4, '0'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_pastikan_periode_terbuka` (IN `p_tanggal` DATE)   BEGIN
  DECLARE v_periode CHAR(7);
  DECLARE v_status VARCHAR(10);

  SET v_periode = DATE_FORMAT(p_tanggal, '%Y-%m');

  SELECT `status` INTO v_status
  FROM `periode_akuntansi`
  WHERE BINARY `periode` = BINARY v_periode;

  IF v_status IS NULL THEN
    INSERT IGNORE INTO `periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`)
    VALUES (v_periode, DATE_FORMAT(p_tanggal, '%Y-%m-01'), LAST_DAY(p_tanggal));
  ELSEIF v_status = 'Dikunci' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode akuntansi sudah dikunci; transaksi tidak dapat diinput';
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_antrean` (IN `p_id` BIGINT)   BEGIN
  DECLARE v_kode VARCHAR(20);
  DECLARE v_ref VARCHAR(30);
  DECLARE v_tgl DATE;
  DECLARE v_ket VARCHAR(200);
  DECLARE v_bank VARCHAR(30);
  DECLARE v_status VARCHAR(10);
  DECLARE v_pengirim INT;
  DECLARE v_siklus VARCHAR(20);
  DECLARE v_awal VARCHAR(100);
  DECLARE v_aktif TINYINT;

  SELECT q.kode_peristiwa, q.no_referensi, q.tanggal, q.keterangan,
         q.no_referensi_bank, q.status, q.id_user_pengirim,
         e.siklus, e.keterangan_awal, e.status_aktif
    INTO v_kode, v_ref, v_tgl, v_ket, v_bank, v_status,
         v_pengirim, v_siklus, v_awal, v_aktif
  FROM antrean_jurnal q
  JOIN sumber_peristiwa e
    ON BINARY e.kode_peristiwa = BINARY q.kode_peristiwa
  WHERE q.id_antrean = p_id
  FOR UPDATE;

  IF v_kode IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris antrean tidak ditemukan';
  END IF;

  IF BINARY v_status <> BINARY 'Berhasil' THEN
    BEGIN
      DECLARE v_no VARCHAR(20);
      DECLARE v_deb DECIMAL(15,2) DEFAULT 0;
      DECLARE v_kre DECIMAL(15,2) DEFAULT 0;
      DECLARE v_baris INT DEFAULT 0;
      DECLARE v_user INT;
      DECLARE v_err VARCHAR(255);
      DECLARE v_pesan VARCHAR(255);

      DECLARE EXIT HANDLER FOR SQLEXCEPTION
      BEGIN
        GET DIAGNOSTICS CONDITION 1 v_err = MESSAGE_TEXT;
        DELETE FROM detail_jurnal
        WHERE BINARY no_jurnal = BINARY v_no;
        DELETE FROM jurnal_umum
        WHERE BINARY no_jurnal = BINARY v_no
          AND BINARY status_posting = BINARY 'Draft';
        UPDATE antrean_jurnal
           SET status = 'Gagal', no_jurnal = NULL,
               pesan_error = LEFT(v_err, 255),
               percobaan = percobaan + 1,
               diproses_at = NOW()
         WHERE id_antrean = p_id;
        INSERT INTO notifikasi
          (id_user_penerima, judul, pesan, jenis, no_referensi)
        SELECT p.id_user, 'Sinkronisasi jurnal gagal',
               CONCAT(v_kode, ' ', v_ref, ': ', LEFT(v_err, 300)),
               'Gagal', v_ref
        FROM pengguna p
        JOIN role r ON r.id_role = p.id_role
        WHERE BINARY r.nama_role = BINARY 'Staff Akuntansi'
          AND p.status_aktif = 1;
      END;

      IF v_aktif = 0 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Peristiwa sumber sedang dinonaktifkan';
      END IF;

      CALL sp_pastikan_periode_terbuka(v_tgl);

      SELECT
        COALESCE(SUM(IF(BINARY r.posisi = BINARY 'Debit',
                        COALESCE(k.nilai, 0), 0)), 0),
        COALESCE(SUM(IF(BINARY r.posisi = BINARY 'Kredit',
                        COALESCE(k.nilai, 0), 0)), 0),
        COALESCE(SUM(COALESCE(k.nilai, 0) > 0), 0)
      INTO v_deb, v_kre, v_baris
      FROM aturan_jurnal r
      LEFT JOIN antrean_komponen k
        ON k.id_antrean = p_id
       AND BINARY k.komponen = BINARY r.komponen
      WHERE BINARY r.kode_peristiwa = BINARY v_kode;

      IF v_baris < 2 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Nilai komponen belum cukup untuk membentuk jurnal (minimal 2 baris bernilai)';
      END IF;

      IF v_deb <> v_kre THEN
        SET v_pesan = CONCAT('Jurnal tidak seimbang: debit ', v_deb,
                             ' kredit ', v_kre);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
      END IF;

      IF EXISTS (
        SELECT 1
        FROM aturan_jurnal r
        JOIN antrean_komponen k
          ON k.id_antrean = p_id
         AND BINARY k.komponen = BINARY r.komponen
         AND k.nilai > 0
        LEFT JOIN akun a
          ON BINARY a.kode_akun = BINARY (
               IF(r.akun_dinamis = 1,
                  COALESCE(k.kode_akun, r.kode_akun), r.kode_akun)
             )
        WHERE BINARY r.kode_peristiwa = BINARY v_kode
          AND (a.kode_akun IS NULL
               OR BINARY a.tipe <> BINARY 'Detail'
               OR a.status_aktif = 0)
      ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Akun pada aturan jurnal tidak ditemukan, nonaktif, atau bukan akun Detail';
      END IF;

      SET v_user = COALESCE(
        v_pengirim,
        (SELECT id_user FROM pengguna
         WHERE BINARY username = BINARY 'sistem')
      );
      IF v_user IS NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pengguna sistem belum tersedia untuk pencatat jurnal otomatis';
      END IF;

      CALL sp_nomor_dokumen('JU', v_tgl, v_no);

      INSERT INTO jurnal_umum
        (no_jurnal, tanggal, siklus, sumber, kode_peristiwa,
         no_referensi, no_referensi_bank, keterangan,
         status_posting, id_user)
      VALUES
        (v_no, v_tgl, v_siklus, 'Otomatis', v_kode,
         v_ref, v_bank, COALESCE(v_ket, CONCAT(v_awal, ' ', v_ref)),
         'Draft', v_user);

      INSERT INTO detail_jurnal
        (no_jurnal, urutan, kode_akun, debit, kredit, keterangan)
      SELECT
        v_no,
        r.urutan,
        IF(r.akun_dinamis = 1,
           COALESCE(k.kode_akun, r.kode_akun), r.kode_akun),
        IF(BINARY r.posisi = BINARY 'Debit', k.nilai, 0),
        IF(BINARY r.posisi = BINARY 'Kredit', k.nilai, 0),
        COALESCE(r.keterangan_baris, r.komponen)
      FROM aturan_jurnal r
      JOIN antrean_komponen k
        ON k.id_antrean = p_id
       AND BINARY k.komponen = BINARY r.komponen
      WHERE BINARY r.kode_peristiwa = BINARY v_kode
        AND k.nilai > 0
      ORDER BY r.urutan;

      UPDATE jurnal_umum
         SET status_posting = 'Posted', id_user_posting = v_user
       WHERE BINARY no_jurnal = BINARY v_no;

      UPDATE antrean_jurnal
         SET status = 'Berhasil', no_jurnal = v_no, pesan_error = NULL,
             percobaan = percobaan + 1, diproses_at = NOW()
       WHERE id_antrean = p_id;
    END;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_antrean_tertunda` ()   BEGIN
  DECLARE v_selesai INT DEFAULT 0;
  DECLARE v_id BIGINT;
  DECLARE c_antrean CURSOR FOR
    SELECT id_antrean FROM antrean_jurnal
    WHERE status IN ('Menunggu', 'Gagal') AND percobaan < 5
    ORDER BY id_antrean;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;

  OPEN c_antrean;
  baca: LOOP
    FETCH c_antrean INTO v_id;
    IF v_selesai = 1 THEN LEAVE baca; END IF;
    CALL sp_proses_antrean(v_id);
  END LOOP;
  CLOSE c_antrean;

  SELECT status, COUNT(*) AS jumlah FROM antrean_jurnal GROUP BY status;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_rekonsiliasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7), IN `p_id_user_kasir` INT, IN `p_id_user_akuntansi` INT)   BEGIN
  DECLARE v_akun VARCHAR(10);
  DECLARE v_bank DECIMAL(15,2);
  DECLARE v_buku DECIMAL(15,2);

  SELECT kode_akun
    INTO v_akun
  FROM rekening_bank
  WHERE id_rekening = p_id_rekening;

  IF v_akun IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Rekening bank tidak ditemukan';
  END IF;

  SELECT saldo_akhir_bank
    INTO v_bank
  FROM rekening_koran_upload
  WHERE id_rekening = p_id_rekening
    AND BINARY periode = BINARY p_periode
  ORDER BY uploaded_at DESC, id_upload DESC
  LIMIT 1;

  IF v_bank IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Rekening koran periode ini belum diunggah';
  END IF;

  CALL sp_cocokkan_mutasi(p_id_rekening, p_periode);

  SELECT saldo_akhir
    INTO v_buku
  FROM v_buku_besar_live
  WHERE BINARY kode_akun = BINARY v_akun
    AND BINARY periode <= BINARY p_periode
  ORDER BY periode DESC
  LIMIT 1;

  IF v_buku IS NULL THEN
    SELECT COALESCE(saldo_debit - saldo_kredit, 0)
      INTO v_buku
    FROM saldo_awal_akun
    WHERE BINARY kode_akun = BINARY v_akun;
    SET v_buku = COALESCE(v_buku, 0);
  END IF;

  INSERT INTO rekonsiliasi_kas_bank
    (id_rekening, periode, saldo_bank, saldo_buku,
     id_user_kasir, id_user_akuntansi)
  VALUES
    (p_id_rekening, p_periode, v_bank, v_buku,
     p_id_user_kasir, p_id_user_akuntansi)
  ON DUPLICATE KEY UPDATE
    saldo_bank = v_bank,
    saldo_buku = v_buku,
    id_user_kasir = p_id_user_kasir,
    id_user_akuntansi = p_id_user_akuntansi,
    tgl_rekonsiliasi = NOW();

  SELECT id_rekening, periode, saldo_buku,
         saldo_bank AS saldo_rekening_koran, selisih, status
  FROM rekonsiliasi_kas_bank
  WHERE id_rekening = p_id_rekening
    AND BINARY periode = BINARY p_periode;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_sinkron_produksi` (IN `p_id_user` INT)   BEGIN
  DECLARE v_selesai INT DEFAULT 0;
  DECLARE v_no VARCHAR(20);
  DECLARE v_tgl DATE;
  DECLARE v_bb DECIMAL(15,2);
  DECLARE v_tkl DECIMAL(15,2);
  DECLARE v_bop DECIMAL(15,2);
  DECLARE v_total DECIMAL(15,2);
  DECLARE v_user INT;
  DECLARE v_j VARCHAR(20);
  DECLARE v_s VARCHAR(10);
  DECLARE v_berhasil INT DEFAULT 0;
  DECLARE v_gagal INT DEFAULT 0;

  DECLARE c_biaya CURSOR FOR
    SELECT b.no_perintah, MAX(b.tanggal_catat),
           SUM(IF(b.jenis_biaya = 'BB',  b.jumlah_biaya, 0)),
           SUM(IF(b.jenis_biaya = 'TKL', b.jumlah_biaya, 0)),
           SUM(IF(b.jenis_biaya = 'BOP', b.jumlah_biaya, 0)),
           MAX(b.id_user_akuntansi)
    FROM db_produksi.biaya_produksi b
    WHERE b.no_perintah NOT IN (SELECT no_referensi FROM antrean_jurnal
                                WHERE kode_peristiwa = 'PR-BIAYA' AND status = 'Berhasil')
    GROUP BY b.no_perintah
    HAVING COUNT(DISTINCT b.jenis_biaya) = 3;

  DECLARE c_hpp CURSOR FOR
    SELECT h.no_perintah, h.tanggal_hitung, h.total_hpp, h.id_user_akuntansi
    FROM db_produksi.hpp_produksi h
    WHERE h.no_jurnal IS NULL
      AND EXISTS (SELECT 1 FROM antrean_jurnal a
                  WHERE a.kode_peristiwa = 'PR-BIAYA' AND a.no_referensi = h.no_perintah AND a.status = 'Berhasil');

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;

  OPEN c_biaya;
  loop_biaya: LOOP
    FETCH c_biaya INTO v_no, v_tgl, v_bb, v_tkl, v_bop, v_user;
    IF v_selesai = 1 THEN LEAVE loop_biaya; END IF;
    SET v_total = v_bb + v_tkl + v_bop;
    CALL sp_terima_peristiwa('PR-BIAYA', v_no, v_tgl,
         JSON_ARRAY(JSON_OBJECT('k', 'bb',  'n', v_bb),
                    JSON_OBJECT('k', 'tkl', 'n', v_tkl),
                    JSON_OBJECT('k', 'bop', 'n', v_bop),
                    JSON_OBJECT('k', 'total', 'n', v_total)),
         COALESCE(v_user, p_id_user), NULL, NULL, v_j, v_s);
    IF v_s = 'Berhasil' THEN SET v_berhasil = v_berhasil + 1; ELSE SET v_gagal = v_gagal + 1; END IF;
  END LOOP;
  CLOSE c_biaya;

  SET v_selesai = 0;
  OPEN c_hpp;
  loop_hpp: LOOP
    FETCH c_hpp INTO v_no, v_tgl, v_total, v_user;
    IF v_selesai = 1 THEN LEAVE loop_hpp; END IF;
    CALL sp_terima_peristiwa('PR-HPP', v_no, v_tgl,
         JSON_ARRAY(JSON_OBJECT('k', 'total', 'n', v_total)),
         COALESCE(v_user, p_id_user), NULL, NULL, v_j, v_s);
    IF v_s = 'Berhasil' THEN
      UPDATE db_produksi.hpp_produksi SET no_jurnal = v_j WHERE no_perintah = v_no;
      SET v_berhasil = v_berhasil + 1;
    ELSE
      SET v_gagal = v_gagal + 1;
    END IF;
  END LOOP;
  CLOSE c_hpp;

  SELECT v_berhasil AS peristiwa_berhasil, v_gagal AS peristiwa_gagal;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_terima_peristiwa` (IN `p_kode` VARCHAR(20), IN `p_no_referensi` VARCHAR(30), IN `p_tanggal` DATE, IN `p_komponen` JSON, IN `p_id_user` INT, IN `p_no_ref_bank` VARCHAR(30), IN `p_keterangan` VARCHAR(200), OUT `p_no_jurnal` VARCHAR(20), OUT `p_status` VARCHAR(10))   sp_main: BEGIN
  DECLARE v_id BIGINT;
  DECLARE v_status VARCHAR(10);

  SET p_no_jurnal = NULL;
  SET p_status = NULL;

  IF NOT EXISTS (
    SELECT 1 FROM sumber_peristiwa
    WHERE BINARY kode_peristiwa = BINARY p_kode
      AND status_aktif = 1
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Kode peristiwa tidak dikenal atau nonaktif';
  END IF;

  IF p_komponen IS NULL
     OR JSON_VALID(p_komponen) = 0
     OR BINARY JSON_TYPE(p_komponen) <> BINARY 'ARRAY' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Komponen harus berupa JSON array [{"k":"nama","n":nilai}]';
  END IF;

  SELECT id_antrean, status
    INTO v_id, v_status
  FROM antrean_jurnal
  WHERE BINARY kode_peristiwa = BINARY p_kode
    AND BINARY no_referensi = BINARY p_no_referensi
  FOR UPDATE;

  IF v_id IS NULL THEN
    INSERT INTO antrean_jurnal
      (kode_peristiwa, no_referensi, tanggal, keterangan,
       no_referensi_bank, id_user_pengirim)
    VALUES
      (p_kode, p_no_referensi, p_tanggal, p_keterangan,
       p_no_ref_bank, p_id_user);
    SET v_id = LAST_INSERT_ID();
  ELSEIF BINARY v_status = BINARY 'Berhasil' THEN
    SELECT no_jurnal INTO p_no_jurnal
    FROM antrean_jurnal
    WHERE id_antrean = v_id;
    SET p_status = 'Berhasil';
    LEAVE sp_main;
  ELSE
    UPDATE antrean_jurnal
       SET tanggal = p_tanggal,
           keterangan = p_keterangan,
           no_referensi_bank = p_no_ref_bank,
           id_user_pengirim = COALESCE(p_id_user, id_user_pengirim),
           status = 'Menunggu'
     WHERE id_antrean = v_id;
    DELETE FROM antrean_komponen WHERE id_antrean = v_id;
  END IF;

  INSERT INTO antrean_komponen (id_antrean, komponen, nilai, kode_akun)
  SELECT v_id, jt.k, jt.n, jt.akun
  FROM JSON_TABLE(p_komponen, '$[*]' COLUMNS (
         k VARCHAR(30) PATH '$.k',
         n DECIMAL(15,2) PATH '$.n',
         akun VARCHAR(10) PATH '$.akun' NULL ON EMPTY
       )) AS jt;

  CALL sp_proses_antrean(v_id);

  SELECT status, no_jurnal
    INTO p_status, p_no_jurnal
  FROM antrean_jurnal
  WHERE id_antrean = v_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL sp_isi_validasi_periode(p_periode, p_id_user);
  SELECT kode_cek, judul, detail, status, dijalankan_at
  FROM hasil_validasi_periode
  WHERE BINARY periode = BINARY p_periode
  ORDER BY id_hasil;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `kode_akun` varchar(10) NOT NULL COMMENT 'Mis. 1102 Bank BCA',
  `nama_akun` varchar(100) NOT NULL,
  `kelompok` enum('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') NOT NULL,
  `saldo_normal` enum('Debit','Kredit') NOT NULL,
  `kode_induk` varchar(10) DEFAULT NULL COMMENT 'Akun induk (hierarki)',
  `tipe` enum('Header','Detail') NOT NULL DEFAULT 'Detail' COMMENT 'Hanya akun Detail yang boleh dijurnal',
  `kas_bank` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = akun kas/bank (kartu Saldo kas & bank, rekonsiliasi)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bagan akun (Chart of Accounts).';

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`kode_akun`, `nama_akun`, `kelompok`, `saldo_normal`, `kode_induk`, `tipe`, `kas_bank`, `status_aktif`) VALUES
('1000', 'ASET', 'Aset', 'Debit', NULL, 'Header', 0, 1),
('1100', 'Kas dan Bank', 'Aset', 'Debit', '1000', 'Header', 0, 1),
('1101', 'Kas', 'Aset', 'Debit', '1100', 'Detail', 1, 1),
('1102', 'Bank BCA', 'Aset', 'Debit', '1100', 'Detail', 1, 1),
('1200', 'Piutang', 'Aset', 'Debit', '1000', 'Header', 0, 1),
('1201', 'Piutang Usaha', 'Aset', 'Debit', '1200', 'Detail', 0, 1),
('1300', 'Persediaan', 'Aset', 'Debit', '1000', 'Header', 0, 1),
('1301', 'Persediaan Bahan Baku', 'Aset', 'Debit', '1300', 'Detail', 0, 1),
('1302', 'Barang Dalam Proses', 'Aset', 'Debit', '1300', 'Detail', 0, 1),
('1303', 'Persediaan Barang Jadi', 'Aset', 'Debit', '1300', 'Detail', 0, 1),
('1400', 'Pajak Dibayar Dimuka', 'Aset', 'Debit', '1000', 'Header', 0, 1),
('1401', 'PPN Masukan', 'Aset', 'Debit', '1400', 'Detail', 0, 1),
('2000', 'KEWAJIBAN', 'Kewajiban', 'Kredit', NULL, 'Header', 0, 1),
('2100', 'Kewajiban Lancar', 'Kewajiban', 'Kredit', '2000', 'Header', 0, 1),
('2101', 'Utang Usaha', 'Kewajiban', 'Kredit', '2100', 'Detail', 0, 1),
('2102', 'Utang Gaji', 'Kewajiban', 'Kredit', '2100', 'Detail', 0, 1),
('2103', 'Utang PPh 21', 'Kewajiban', 'Kredit', '2100', 'Detail', 0, 1),
('2104', 'Utang BPJS', 'Kewajiban', 'Kredit', '2100', 'Detail', 0, 1),
('2105', 'PPN Keluaran', 'Kewajiban', 'Kredit', '2100', 'Detail', 0, 1),
('3000', 'EKUITAS', 'Ekuitas', 'Kredit', NULL, 'Header', 0, 1),
('3101', 'Modal Disetor', 'Ekuitas', 'Kredit', '3000', 'Detail', 0, 1),
('3201', 'Laba Ditahan', 'Ekuitas', 'Kredit', '3000', 'Detail', 0, 1),
('3301', 'Laba Tahun Berjalan', 'Ekuitas', 'Kredit', '3000', 'Detail', 0, 1),
('4000', 'PENDAPATAN', 'Pendapatan', 'Kredit', NULL, 'Header', 0, 1),
('4101', 'Pendapatan Penjualan', 'Pendapatan', 'Kredit', '4000', 'Detail', 0, 1),
('4102', 'Potongan Penjualan', 'Pendapatan', 'Debit', '4000', 'Detail', 0, 1),
('4201', 'Pendapatan Bunga dan Jasa Giro', 'Pendapatan', 'Kredit', '4000', 'Detail', 0, 1),
('5000', 'BEBAN', 'Beban', 'Debit', NULL, 'Header', 0, 1),
('5101', 'Harga Pokok Penjualan', 'Beban', 'Debit', '5000', 'Detail', 0, 1),
('5201', 'Beban Gaji dan Tunjangan', 'Beban', 'Debit', '5000', 'Detail', 0, 1),
('5203', 'Alokasi TKL ke Produksi', 'Beban', 'Kredit', '5000', 'Detail', 0, 1),
('5301', 'Beban Listrik, Air, dan Telepon', 'Beban', 'Debit', '5000', 'Detail', 0, 1),
('5302', 'Beban Administrasi Bank', 'Beban', 'Debit', '5000', 'Detail', 0, 1),
('5401', 'Beban Overhead Pabrik Dibebankan', 'Beban', 'Kredit', '5000', 'Detail', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `antrean_jurnal`
--

CREATE TABLE `antrean_jurnal` (
  `id_antrean` bigint(20) NOT NULL,
  `kode_peristiwa` varchar(20) NOT NULL,
  `no_referensi` varchar(30) NOT NULL COMMENT 'No. dokumen siklus asal (INV, LPB, PRD, ...)',
  `tanggal` date NOT NULL,
  `keterangan` varchar(200) DEFAULT NULL,
  `no_referensi_bank` varchar(30) DEFAULT NULL,
  `status` enum('Menunggu','Berhasil','Gagal') NOT NULL DEFAULT 'Menunggu',
  `no_jurnal` varchar(20) DEFAULT NULL COMMENT 'Jurnal hasil, bila Berhasil',
  `pesan_error` varchar(255) DEFAULT NULL,
  `percobaan` int(11) NOT NULL DEFAULT 0,
  `id_user_pengirim` int(11) DEFAULT NULL COMMENT 'Pengguna siklus asal yang menyetor data',
  `diterima_at` datetime NOT NULL DEFAULT current_timestamp(),
  `diproses_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Kotak masuk sinkronisasi: satu baris per dokumen siklus yang perlu dijurnal.';

--
-- Dumping data for table `antrean_jurnal`
--

INSERT INTO `antrean_jurnal` (`id_antrean`, `kode_peristiwa`, `no_referensi`, `tanggal`, `keterangan`, `no_referensi_bank`, `status`, `no_jurnal`, `pesan_error`, `percobaan`, `id_user_pengirim`, `diterima_at`, `diproses_at`) VALUES
(1, 'UM-BANK-BEBAN', 'MB-2', '2026-12-09', 'BIAYA ADMINISTRASI BANK', NULL, 'Berhasil', 'JU-202612-0003', NULL, 1, 2, '2026-12-09 19:23:16', '2026-12-09 19:23:17');

--
-- Triggers `antrean_jurnal`
--
DELIMITER $$
CREATE TRIGGER `trg_antrean_bd` BEFORE DELETE ON `antrean_jurnal` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Antrean sinkronisasi merupakan jejak audit dan tidak boleh dihapus';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `antrean_komponen`
--

CREATE TABLE `antrean_komponen` (
  `id` bigint(20) NOT NULL,
  `id_antrean` bigint(20) NOT NULL,
  `komponen` varchar(30) NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  `kode_akun` varchar(10) DEFAULT NULL COMMENT 'Penimpa akun untuk baris aturan ber-akun_dinamis'
) ;

--
-- Dumping data for table `antrean_komponen`
--

INSERT INTO `antrean_komponen` (`id`, `id_antrean`, `komponen`, `nilai`, `kode_akun`) VALUES
(1, 1, 'nilai', 15000.00, '1102');

-- --------------------------------------------------------

--
-- Table structure for table `aturan_jurnal`
--

CREATE TABLE `aturan_jurnal` (
  `id_aturan` int(11) NOT NULL,
  `kode_peristiwa` varchar(20) NOT NULL,
  `urutan` smallint(6) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `posisi` enum('Debit','Kredit') NOT NULL,
  `komponen` varchar(30) NOT NULL COMMENT 'Nama komponen nilai yang dikirim siklus asal',
  `akun_dinamis` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = akun boleh ditimpa dari komponen (mis. rekening bank yang dipakai)',
  `keterangan_baris` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Template jurnal per peristiwa: akun, posisi, dan komponen nilainya.';

--
-- Dumping data for table `aturan_jurnal`
--

INSERT INTO `aturan_jurnal` (`id_aturan`, `kode_peristiwa`, `urutan`, `kode_akun`, `posisi`, `komponen`, `akun_dinamis`, `keterangan_baris`) VALUES
(1, 'PD-INVOICE', 1, '1201', 'Debit', 'total', 0, 'Piutang usaha'),
(2, 'PD-INVOICE', 2, '4102', 'Debit', 'diskon', 0, 'Potongan penjualan'),
(3, 'PD-INVOICE', 3, '4101', 'Kredit', 'subtotal', 0, 'Pendapatan penjualan'),
(4, 'PD-INVOICE', 4, '2105', 'Kredit', 'ppn', 0, 'PPN keluaran'),
(5, 'PD-HPP', 1, '5101', 'Debit', 'hpp', 0, 'Harga pokok penjualan'),
(6, 'PD-HPP', 2, '1303', 'Kredit', 'hpp', 0, 'Persediaan barang jadi'),
(7, 'PD-KAS', 1, '1102', 'Debit', 'jumlah', 1, 'Kas/bank (rekening dapat ditimpa)'),
(8, 'PD-KAS', 2, '1201', 'Kredit', 'jumlah', 0, 'Piutang usaha'),
(9, 'PG-UTANG', 1, '1301', 'Debit', 'dpp', 0, 'Persediaan bahan baku'),
(10, 'PG-UTANG', 2, '1401', 'Debit', 'ppn', 0, 'PPN masukan'),
(11, 'PG-UTANG', 3, '2101', 'Kredit', 'total', 0, 'Utang usaha'),
(12, 'PG-RETUR', 1, '2101', 'Debit', 'nilai', 0, 'Utang usaha'),
(13, 'PG-RETUR', 2, '1301', 'Kredit', 'nilai', 0, 'Persediaan bahan baku'),
(14, 'PG-BAYAR', 1, '2101', 'Debit', 'jumlah', 0, 'Utang usaha'),
(15, 'PG-BAYAR', 2, '1102', 'Kredit', 'jumlah', 1, 'Kas/bank (rekening dapat ditimpa)'),
(16, 'PR-BIAYA', 1, '1302', 'Debit', 'total', 0, 'Barang dalam proses'),
(17, 'PR-BIAYA', 2, '1301', 'Kredit', 'bb', 0, 'Bahan baku dipakai'),
(18, 'PR-BIAYA', 3, '5203', 'Kredit', 'tkl', 0, 'Alokasi tenaga kerja langsung'),
(19, 'PR-BIAYA', 4, '5401', 'Kredit', 'bop', 0, 'Overhead pabrik dibebankan'),
(20, 'PR-HPP', 1, '1303', 'Debit', 'total', 0, 'Persediaan barang jadi'),
(21, 'PR-HPP', 2, '1302', 'Kredit', 'total', 0, 'Barang dalam proses'),
(22, 'GJ-GAJI', 1, '5201', 'Debit', 'bruto', 0, 'Beban gaji dan tunjangan'),
(23, 'GJ-GAJI', 2, '2103', 'Kredit', 'pph21', 0, 'Utang PPh 21'),
(24, 'GJ-GAJI', 3, '2104', 'Kredit', 'bpjs', 0, 'Utang BPJS'),
(25, 'GJ-GAJI', 4, '2102', 'Kredit', 'bersih', 0, 'Utang gaji'),
(26, 'GJ-BAYAR', 1, '2102', 'Debit', 'bersih', 0, 'Utang gaji'),
(27, 'GJ-BAYAR', 2, '2103', 'Debit', 'pph21', 0, 'Setor PPh 21'),
(28, 'GJ-BAYAR', 3, '2104', 'Debit', 'bpjs', 0, 'Setor BPJS'),
(29, 'GJ-BAYAR', 4, '1102', 'Kredit', 'total', 1, 'Kas/bank (rekening dapat ditimpa)'),
(30, 'UM-BANK-BEBAN', 1, '5302', 'Debit', 'nilai', 0, 'Beban administrasi bank'),
(31, 'UM-BANK-BEBAN', 2, '1102', 'Kredit', 'nilai', 1, 'Kas/bank'),
(32, 'UM-BANK-BUNGA', 1, '1102', 'Debit', 'nilai', 1, 'Kas/bank'),
(33, 'UM-BANK-BUNGA', 2, '4201', 'Kredit', 'nilai', 0, 'Pendapatan bunga dan jasa giro');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id_log` bigint(20) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) DEFAULT NULL,
  `modul` varchar(40) NOT NULL,
  `aksi` enum('Tambah','Ubah','Hapus','Setuju','Tolak','Login','Logout') NOT NULL,
  `tabel_target` varchar(50) DEFAULT NULL,
  `id_record` varchar(30) DEFAULT NULL,
  `nilai_lama` text DEFAULT NULL,
  `nilai_baru` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Jejak audit seluruh siklus; tidak dapat diubah atau dihapus.';

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id_log`, `waktu`, `id_user`, `modul`, `aksi`, `tabel_target`, `id_record`, `nilai_lama`, `nilai_baru`, `ip_address`) VALUES
(1, '2026-12-09 18:23:59', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0002', 'Draft', 'Posted', NULL),
(2, '2026-12-09 18:24:05', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0001', 'Draft', 'Posted', NULL),
(3, '2026-12-09 19:23:17', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0003', 'Draft', 'Posted', NULL),
(4, '2026-12-09 20:03:34', 4, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', '2026-12', 'Terbuka', 'Dikunci', NULL);

--
-- Triggers `audit_log`
--
DELIMITER $$
CREATE TRIGGER `trg_audit_bd` BEFORE DELETE ON `audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak boleh dihapus';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_audit_bu` BEFORE UPDATE ON `audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak dapat diubah';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `buku_besar`
--

CREATE TABLE `buku_besar` (
  `id_bb` int(11) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `periode` char(7) NOT NULL,
  `saldo_awal` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Bertanda menurut sisi normal akun (positif = sesuai sisi normal)',
  `total_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_akhir` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Foto saldo akun per periode (diisi sp_hitung_buku_besar saat periode dikunci). Data langsung: v_buku_besar_live.';

--
-- Dumping data for table `buku_besar`
--

INSERT INTO `buku_besar` (`id_bb`, `kode_akun`, `periode`, `saldo_awal`, `total_debit`, `total_kredit`, `saldo_akhir`) VALUES
(1, '1101', '2026-12', 0.00, 100000.00, 0.00, 100000.00),
(2, '1102', '2026-12', 0.00, 100000.00, 15000.00, 85000.00),
(3, '1201', '2026-12', 0.00, 0.00, 200000.00, -200000.00),
(4, '5302', '2026-12', 0.00, 15000.00, 0.00, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `detail_jurnal`
--

CREATE TABLE `detail_jurnal` (
  `id_detail` int(11) NOT NULL,
  `no_jurnal` varchar(20) NOT NULL,
  `urutan` smallint(6) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(150) DEFAULT NULL
) ;

--
-- Dumping data for table `detail_jurnal`
--

INSERT INTO `detail_jurnal` (`id_detail`, `no_jurnal`, `urutan`, `kode_akun`, `debit`, `kredit`, `keterangan`) VALUES
(5, 'JU-202612-0002', 1, '1102', 100000.00, 0.00, NULL),
(6, 'JU-202612-0002', 2, '1201', 0.00, 100000.00, NULL),
(7, 'JU-202612-0001', 1, '1101', 100000.00, 0.00, NULL),
(8, 'JU-202612-0001', 2, '1201', 0.00, 100000.00, NULL),
(9, 'JU-202612-0003', 1, '5302', 15000.00, 0.00, 'Beban administrasi bank'),
(10, 'JU-202612-0003', 2, '1102', 0.00, 15000.00, 'Kas/bank');

--
-- Triggers `detail_jurnal`
--
DELIMITER $$
CREATE TRIGGER `trg_dj_bd` BEFORE DELETE ON `detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  SELECT status_posting INTO v_status FROM jurnal_umum WHERE no_jurnal = OLD.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris jurnal Posted tidak boleh dihapus';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dj_bi` BEFORE INSERT ON `detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_tipe VARCHAR(10);
  DECLARE v_aktif TINYINT;
  SELECT status_posting INTO v_status FROM jurnal_umum WHERE no_jurnal = NEW.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris hanya dapat ditambah pada jurnal berstatus Draft';
  END IF;
  SELECT tipe, status_aktif INTO v_tipe, v_aktif FROM akun WHERE kode_akun = NEW.kode_akun;
  IF v_tipe <> 'Detail' OR v_aktif = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Akun harus berupa akun Detail yang aktif';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dj_bu` BEFORE UPDATE ON `detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_tipe VARCHAR(10);
  DECLARE v_aktif TINYINT;
  IF NEW.no_jurnal <> OLD.no_jurnal THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Baris jurnal tidak dapat dipindah ke jurnal lain';
  END IF;
  SELECT status_posting INTO v_status FROM jurnal_umum WHERE no_jurnal = OLD.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris jurnal Posted tidak dapat diubah; koreksi dengan jurnal pembalik';
  END IF;
  SELECT tipe, status_aktif INTO v_tipe, v_aktif FROM akun WHERE kode_akun = NEW.kode_akun;
  IF v_tipe <> 'Detail' OR v_aktif = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun harus berupa akun Detail yang aktif';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `hak_akses`
--

CREATE TABLE `hak_akses` (
  `id_hak` int(11) NOT NULL,
  `id_role` int(11) NOT NULL,
  `modul` varchar(40) NOT NULL COMMENT 'Pendapatan, Pengeluaran, Produksi, Penggajian, Jurnal & Laporan',
  `bisa_lihat` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_input` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_ubah` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_setujui` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriks hak akses per peran per modul (Bab 7.2).';

--
-- Dumping data for table `hak_akses`
--

INSERT INTO `hak_akses` (`id_hak`, `id_role`, `modul`, `bisa_lihat`, `bisa_input`, `bisa_ubah`, `bisa_setujui`) VALUES
(1, 1, 'Pendapatan', 1, 1, 1, 0),
(2, 2, 'Pendapatan', 1, 1, 1, 0),
(3, 3, 'Pendapatan', 1, 0, 0, 1),
(4, 4, 'Pendapatan', 1, 1, 1, 0),
(5, 5, 'Pengeluaran', 1, 1, 1, 0),
(6, 6, 'Pengeluaran', 1, 0, 0, 1),
(7, 7, 'Pendapatan', 1, 1, 1, 0),
(8, 7, 'Pengeluaran', 1, 1, 1, 0),
(9, 7, 'Produksi', 1, 1, 1, 0),
(10, 8, 'Pengeluaran', 1, 1, 1, 0),
(11, 8, 'Produksi', 1, 1, 1, 0),
(12, 9, 'Produksi', 1, 1, 1, 0),
(13, 9, 'Penggajian', 1, 1, 1, 0),
(14, 10, 'Produksi', 1, 0, 0, 1),
(15, 11, 'Penggajian', 1, 1, 1, 0),
(16, 12, 'Penggajian', 1, 0, 0, 1),
(17, 13, 'Pendapatan', 1, 1, 1, 0),
(18, 13, 'Pengeluaran', 1, 1, 1, 0),
(19, 13, 'Produksi', 1, 1, 1, 0),
(20, 13, 'Penggajian', 1, 1, 1, 0),
(21, 13, 'Jurnal & Laporan', 1, 1, 1, 0),
(22, 14, 'Pendapatan', 1, 1, 1, 0),
(23, 14, 'Pengeluaran', 1, 1, 1, 0),
(24, 14, 'Penggajian', 1, 1, 1, 0),
(25, 14, 'Jurnal & Laporan', 1, 1, 1, 0),
(26, 15, 'Pendapatan', 1, 0, 0, 0),
(27, 15, 'Pengeluaran', 1, 0, 0, 1),
(28, 15, 'Produksi', 1, 0, 0, 0),
(29, 15, 'Penggajian', 1, 0, 0, 1),
(30, 15, 'Jurnal & Laporan', 1, 0, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `hasil_validasi_periode`
--

CREATE TABLE `hasil_validasi_periode` (
  `id_hasil` int(11) NOT NULL,
  `periode` char(7) NOT NULL,
  `kode_cek` varchar(30) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `detail` varchar(200) DEFAULT NULL,
  `status` enum('Lulus','Perlu Ditinjau','Gagal') NOT NULL,
  `dijalankan_at` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Hasil pemeriksaan layar Validasi Laporan (diisi sp_validasi_periode).';

--
-- Dumping data for table `hasil_validasi_periode`
--

INSERT INTO `hasil_validasi_periode` (`id_hasil`, `periode`, `kode_cek`, `judul`, `detail`, `status`, `dijalankan_at`, `id_user`) VALUES
(19, '2026-12', 'DEBIT_KREDIT', 'Total debit sama dengan total kredit', 'Selisih Rp 0', 'Lulus', '2026-12-09 20:03:34', 4),
(20, '2026-12', 'MIN_2_BARIS', 'Semua jurnal punya minimal 2 baris', '3 jurnal diperiksa', 'Lulus', '2026-12-09 20:03:34', 4),
(21, '2026-12', 'JURNAL_DRAFT', 'Jurnal berstatus draft', '0 jurnal belum diposting', 'Lulus', '2026-12-09 20:03:34', 4),
(22, '2026-12', 'MUTASI_TANPA_JURNAL', 'Mutasi bank tanpa jurnal', '0 transaksi', 'Lulus', '2026-12-09 20:03:34', 4),
(23, '2026-12', 'ANTREAN_SINKRON', 'Dokumen siklus yang belum menjadi jurnal', '0 dokumen belum berhasil dijurnal', 'Lulus', '2026-12-09 20:03:34', 4),
(24, '2026-12', 'REKONSILIASI', 'Rekonsiliasi kas-bank sesuai untuk semua rekening aktif', '0 rekening belum sesuai', 'Lulus', '2026-12-09 20:03:34', 4);

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_umum`
--

CREATE TABLE `jurnal_umum` (
  `no_jurnal` varchar(20) NOT NULL COMMENT 'Format JU-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `periode` char(7) NOT NULL COMMENT 'Diisi trigger dari tanggal',
  `siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan') NOT NULL COMMENT 'Layar menampilkan Pendapatan sebagai Penerimaan',
  `sumber` enum('Manual','Otomatis') NOT NULL DEFAULT 'Manual' COMMENT 'Otomatis = dibentuk dari peristiwa siklus lain',
  `kode_peristiwa` varchar(20) DEFAULT NULL COMMENT 'Peristiwa sumber (jurnal otomatis)',
  `no_referensi` varchar(30) DEFAULT NULL COMMENT 'Dokumen sumber: INV, LPB, PRD, GJ, dst.',
  `no_referensi_bank` varchar(30) DEFAULT NULL COMMENT 'Referensi mutasi bank untuk pencocokan rekonsiliasi',
  `keterangan` varchar(200) NOT NULL,
  `status_posting` enum('Draft','Posted') NOT NULL DEFAULT 'Draft' COMMENT 'Posted tidak dapat diubah; koreksi dengan jurnal pembalik',
  `no_jurnal_asal` varchar(20) DEFAULT NULL COMMENT 'Diisi pada jurnal pembalik',
  `dibalik_oleh` varchar(20) DEFAULT NULL COMMENT 'No. jurnal pembalik, bila jurnal ini sudah dibalik',
  `id_user` int(11) NOT NULL COMMENT 'Pembuat',
  `id_user_posting` int(11) DEFAULT NULL,
  `tgl_posting` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `jurnal_umum`
--

INSERT INTO `jurnal_umum` (`no_jurnal`, `tanggal`, `periode`, `siklus`, `sumber`, `kode_peristiwa`, `no_referensi`, `no_referensi_bank`, `keterangan`, `status_posting`, `no_jurnal_asal`, `dibalik_oleh`, `id_user`, `id_user_posting`, `tgl_posting`, `created_at`) VALUES
('JU-202612-0001', '2026-12-09', '2026-12', 'Pendapatan', 'Manual', NULL, NULL, NULL, 'bayar utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:24:05', '2026-12-09 18:21:07'),
('JU-202612-0002', '2026-12-09', '2026-12', 'Produksi', 'Manual', NULL, NULL, NULL, 'masuk utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:23:59', '2026-12-09 18:23:10'),
('JU-202612-0003', '2026-12-09', '2026-12', 'Pengeluaran', 'Otomatis', 'UM-BANK-BEBAN', 'MB-2', NULL, 'BIAYA ADMINISTRASI BANK', 'Posted', NULL, NULL, 2, 2, '2026-12-09 19:23:17', '2026-12-09 19:23:16');

--
-- Triggers `jurnal_umum`
--
DELIMITER $$
CREATE TRIGGER `trg_ju_au` AFTER UPDATE ON `jurnal_umum` FOR EACH ROW BEGIN
  IF NEW.status_posting = 'Posted' AND OLD.status_posting = 'Draft' THEN
    INSERT INTO audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
    VALUES (NEW.id_user_posting, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', NEW.no_jurnal, 'Draft', 'Posted');
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ju_bd` BEFORE DELETE ON `jurnal_umum` FOR EACH ROW BEGIN
  IF OLD.status_posting = 'Posted' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal Posted tidak boleh dihapus; koreksi dengan jurnal pembalik';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ju_bi` BEFORE INSERT ON `jurnal_umum` FOR EACH ROW BEGIN
  IF NEW.status_posting <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal baru harus berstatus Draft; posting dilakukan setelah baris detail lengkap';
  END IF;
  CALL sp_pastikan_periode_terbuka(NEW.tanggal);
  SET NEW.periode = DATE_FORMAT(NEW.tanggal, '%Y-%m');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ju_bu` BEFORE UPDATE ON `jurnal_umum` FOR EACH ROW BEGIN
  DECLARE v_baris INT DEFAULT 0;
  DECLARE v_debit DECIMAL(15,2) DEFAULT 0;
  DECLARE v_kredit DECIMAL(15,2) DEFAULT 0;

  IF OLD.status_posting = 'Posted' THEN
    -- Jurnal Posted terkunci; hanya penanda dibalik_oleh yang boleh diisi.
    IF NOT (NEW.tanggal <=> OLD.tanggal AND NEW.periode <=> OLD.periode
            AND NEW.siklus <=> OLD.siklus AND NEW.sumber <=> OLD.sumber
            AND NEW.kode_peristiwa <=> OLD.kode_peristiwa AND NEW.no_referensi <=> OLD.no_referensi
            AND NEW.no_referensi_bank <=> OLD.no_referensi_bank AND NEW.keterangan <=> OLD.keterangan
            AND NEW.status_posting <=> OLD.status_posting AND NEW.no_jurnal_asal <=> OLD.no_jurnal_asal
            AND NEW.id_user <=> OLD.id_user AND NEW.id_user_posting <=> OLD.id_user_posting
            AND NEW.tgl_posting <=> OLD.tgl_posting) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Jurnal Posted tidak dapat diubah; koreksi dengan jurnal pembalik';
    END IF;
  ELSE
    IF NOT (NEW.tanggal <=> OLD.tanggal) THEN
      CALL sp_pastikan_periode_terbuka(NEW.tanggal);
      SET NEW.periode = DATE_FORMAT(NEW.tanggal, '%Y-%m');
    END IF;

    IF NEW.status_posting = 'Posted' THEN
      CALL sp_pastikan_periode_terbuka(NEW.tanggal);
      SELECT COUNT(*), COALESCE(SUM(debit), 0), COALESCE(SUM(kredit), 0)
        INTO v_baris, v_debit, v_kredit
      FROM detail_jurnal WHERE no_jurnal = OLD.no_jurnal;

      IF v_baris < 2 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jurnal minimal memiliki 2 baris untuk diposting';
      END IF;
      IF v_debit <> v_kredit THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Total debit harus sama dengan total kredit untuk diposting';
      END IF;
      IF v_debit <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nilai jurnal harus lebih dari nol';
      END IF;
      IF NEW.id_user_posting IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengguna yang memposting wajib dicatat';
      END IF;
      SET NEW.tgl_posting = IFNULL(NEW.tgl_posting, NOW());
    END IF;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_siklus`
--

CREATE TABLE `laporan_siklus` (
  `id_laporan` int(11) NOT NULL,
  `jenis_laporan` varchar(50) NOT NULL COMMENT 'Laporan Siklus, Laba Rugi, Neraca, Arus Kas',
  `siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Gabungan') NOT NULL DEFAULT 'Gabungan',
  `periode` char(7) NOT NULL,
  `total_nilai` decimal(15,2) DEFAULT NULL COMMENT 'Nilai pada kartu Laporan Siklus saat laporan disusun',
  `status_validasi` enum('Draft','Valid','Perlu Koreksi') NOT NULL DEFAULT 'Draft' COMMENT 'Perlu koreksi -> kembali ke UM-2 (alur G)',
  `catatan_koreksi` varchar(255) DEFAULT NULL,
  `tgl_validasi` datetime DEFAULT NULL,
  `id_user_penyusun` int(11) NOT NULL COMMENT 'Staff Akuntansi / Kasir',
  `id_user_validator` int(11) DEFAULT NULL COMMENT 'Manajer Keuangan & Akuntansi',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `laporan_siklus`
--

INSERT INTO `laporan_siklus` (`id_laporan`, `jenis_laporan`, `siklus`, `periode`, `total_nilai`, `status_validasi`, `catatan_koreksi`, `tgl_validasi`, `id_user_penyusun`, `id_user_validator`, `created_at`) VALUES
(1, 'Laporan Siklus', 'Pendapatan', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 19:59:20', 2, 4, '2026-12-09 19:56:10'),
(2, 'Laporan Siklus', 'Pengeluaran', '2026-12', 15000.00, 'Valid', NULL, '2026-12-09 19:59:24', 2, 4, '2026-12-09 19:56:12'),
(3, 'Laporan Siklus', 'Produksi', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 20:03:27', 2, 4, '2026-12-09 19:56:13');

--
-- Triggers `laporan_siklus`
--
DELIMITER $$
CREATE TRIGGER `trg_laporan_bu` BEFORE UPDATE ON `laporan_siklus` FOR EACH ROW BEGIN
  IF OLD.status_validasi = 'Valid' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Laporan yang sudah Valid terkunci; buat koreksi pada periode berikutnya';
  END IF;
  IF NEW.status_validasi = 'Valid' THEN
    IF NEW.id_user_validator IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validator (Manajer Keuangan & Akuntansi) wajib diisi';
    END IF;
    IF EXISTS (SELECT 1 FROM hasil_validasi_periode WHERE periode = OLD.periode AND status = 'Gagal') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Laporan tidak dapat divalidasi: ada pemeriksaan periode yang Gagal';
    END IF;
    SET NEW.tgl_validasi = IFNULL(NEW.tgl_validasi, NOW());
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_bank`
--

CREATE TABLE `mutasi_bank` (
  `id_mutasi_bank` bigint(20) NOT NULL,
  `id_upload` int(11) NOT NULL,
  `id_rekening` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `uraian` varchar(200) NOT NULL COMMENT 'Mis. TRSF PT SUMBER NIAGA',
  `nominal` decimal(15,2) NOT NULL COMMENT 'Positif = uang masuk, negatif = uang keluar',
  `no_referensi_bank` varchar(30) DEFAULT NULL,
  `status_cocok` enum('Belum Dicocokkan','Cocok','Belum Ada Jurnal') NOT NULL DEFAULT 'Belum Dicocokkan',
  `no_jurnal` varchar(20) DEFAULT NULL COMMENT 'Jurnal yang cocok'
) ;

--
-- Dumping data for table `mutasi_bank`
--

INSERT INTO `mutasi_bank` (`id_mutasi_bank`, `id_upload`, `id_rekening`, `tanggal`, `uraian`, `nominal`, `no_referensi_bank`, `status_cocok`, `no_jurnal`) VALUES
(1, 1, 1, '2026-12-09', 'TRANSFER MASUK UJI COBA', 100000.00, 'REF-UJI-001', 'Cocok', 'JU-202612-0002'),
(2, 1, 1, '2026-12-09', 'BIAYA ADMINISTRASI BANK', -15000.00, 'REF-UJI-002', 'Cocok', 'JU-202612-0003');

--
-- Triggers `mutasi_bank`
--
DELIMITER $$
CREATE TRIGGER `trg_mutasi_bank_bd` BEFORE DELETE ON `mutasi_bank` FOR EACH ROW BEGIN
  IF OLD.status_cocok = 'Cocok' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mutasi bank yang sudah cocok tidak boleh dihapus';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` bigint(20) NOT NULL,
  `id_user_penerima` int(11) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `pesan` varchar(500) NOT NULL,
  `jenis` enum('Info','Berhasil','Peringatan','Gagal') NOT NULL DEFAULT 'Info',
  `no_referensi` varchar(30) DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Notifikasi bagi pengguna (mis. sinkronisasi jurnal gagal).';

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_user` int(11) NOT NULL,
  `username` varchar(40) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Hash bcrypt, bukan teks asli',
  `nama_lengkap` varchar(100) NOT NULL,
  `id_role` int(11) NOT NULL,
  `id_karyawan` varchar(10) DEFAULT NULL COMMENT 'FK eksternal ke karyawan.id_karyawan (Siklus Penggajian)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Akun pengguna sistem; dirujuk oleh semua siklus (id_user_...).';

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_user`, `username`, `password_hash`, `nama_lengkap`, `id_role`, `id_karyawan`, `status_aktif`, `last_login`) VALUES
(1, 'sistem', '!', 'Sinkronisasi Otomatis', 16, NULL, 0, NULL),
(2, 'Abi', '$2y$12$bjF.UXxa.88aXjlUiuhkqe/9XH77d8ImFgX/6uldtpeJ7JxPcpjRq', 'Abi Rasyad', 13, NULL, 1, '2026-12-09 19:52:46'),
(3, 'Ocid', '$2y$12$pIv/vGfqxu3WPpyzwgBxMOcG135ccwzZrJ8dFAdfKYvDy.kO/ES6i', 'Ocid Bau', 14, NULL, 1, NULL),
(4, 'sasa', '$2y$12$aSr4EjsCsYBmEKVhjVpI9.ySas6EDj304cEmYRhoYhPQ.tlt51/Ha', 'sisil', 15, NULL, 1, '2026-12-09 19:56:44');

-- --------------------------------------------------------

--
-- Table structure for table `periode_akuntansi`
--

CREATE TABLE `periode_akuntansi` (
  `periode` char(7) NOT NULL COMMENT 'Format YYYY-MM',
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `status` enum('Terbuka','Dikunci') NOT NULL DEFAULT 'Terbuka' COMMENT 'Dikunci = tombol Kunci periode pada Validasi Laporan',
  `tgl_kunci` datetime DEFAULT NULL,
  `id_user_kunci` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Periode akuntansi bulanan; periode dikunci tidak dapat diinput.';

--
-- Dumping data for table `periode_akuntansi`
--

INSERT INTO `periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`, `status`, `tgl_kunci`, `id_user_kunci`) VALUES
('2026-12', '2026-12-01', '2026-12-31', 'Dikunci', '2026-12-09 20:03:34', 4);

--
-- Triggers `periode_akuntansi`
--
DELIMITER $$
CREATE TRIGGER `trg_periode_bu` BEFORE UPDATE ON `periode_akuntansi` FOR EACH ROW BEGIN
  IF BINARY OLD.status = BINARY 'Dikunci' AND BINARY NEW.status <> BINARY 'Dikunci' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode yang sudah dikunci tidak dapat dibuka kembali';
  END IF;

  IF BINARY OLD.status = BINARY 'Terbuka' AND BINARY NEW.status = BINARY 'Dikunci' THEN
    IF EXISTS (
      SELECT 1 FROM jurnal_umum
      WHERE BINARY periode = BINARY OLD.periode
        AND BINARY status_posting = BINARY 'Draft'
    ) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Periode belum dapat dikunci: masih ada jurnal berstatus Draft';
    END IF;

    IF EXISTS (
      SELECT 1 FROM antrean_jurnal
      WHERE BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY OLD.periode
        AND BINARY status <> BINARY 'Berhasil'
    ) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Periode belum dapat dikunci: ada dokumen siklus yang belum menjadi jurnal';
    END IF;

    SET NEW.tgl_kunci = IFNULL(NEW.tgl_kunci, NOW());
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `rekening_bank`
--

CREATE TABLE `rekening_bank` (
  `id_rekening` int(11) NOT NULL,
  `nama_bank` varchar(50) NOT NULL,
  `no_rekening` varchar(30) NOT NULL,
  `atas_nama` varchar(100) NOT NULL,
  `kode_akun` varchar(10) NOT NULL COMMENT 'Akun kas/bank terkait (mis. 1102)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Rekening bank perusahaan; dipakai PD-5, PG-5, GJ-4, UM-1.';

--
-- Dumping data for table `rekening_bank`
--

INSERT INTO `rekening_bank` (`id_rekening`, `nama_bank`, `no_rekening`, `atas_nama`, `kode_akun`, `status_aktif`) VALUES
(1, 'Bank BCA', 'DATA-UJI-1102', 'PT Mulia Boga Raya Tbk', '1102', 1);

-- --------------------------------------------------------

--
-- Table structure for table `rekening_koran_upload`
--

CREATE TABLE `rekening_koran_upload` (
  `id_upload` int(11) NOT NULL,
  `id_rekening` int(11) NOT NULL,
  `periode` char(7) NOT NULL,
  `nama_berkas` varchar(150) NOT NULL COMMENT 'Mis. BCA_Nov2026.csv',
  `jumlah_mutasi` int(11) NOT NULL DEFAULT 0,
  `saldo_akhir_bank` decimal(15,2) NOT NULL COMMENT 'Saldo akhir pada rekening koran',
  `id_user` int(11) NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Riwayat unggah rekening koran (kartu Unggah rekening koran).';

--
-- Dumping data for table `rekening_koran_upload`
--

INSERT INTO `rekening_koran_upload` (`id_upload`, `id_rekening`, `periode`, `nama_berkas`, `jumlah_mutasi`, `saldo_akhir_bank`, `id_user`, `uploaded_at`) VALUES
(1, 1, '2026-12', 'contoh_rekening_koran_uji.csv', 2, 85000.00, 2, '2026-12-09 18:47:45');

-- --------------------------------------------------------

--
-- Table structure for table `rekonsiliasi_kas_bank`
--

CREATE TABLE `rekonsiliasi_kas_bank` (
  `id_rekonsiliasi` int(11) NOT NULL,
  `id_rekening` int(11) NOT NULL,
  `periode` char(7) NOT NULL,
  `saldo_bank` decimal(15,2) NOT NULL,
  `saldo_buku` decimal(15,2) NOT NULL,
  `selisih` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'saldo_bank - saldo_buku (dihitung trigger)',
  `status` enum('Sesuai','Tidak Sesuai') NOT NULL DEFAULT 'Tidak Sesuai' COMMENT 'Tidak sesuai -> koreksi (alur F)',
  `id_user_kasir` int(11) NOT NULL,
  `id_user_akuntansi` int(11) DEFAULT NULL,
  `tgl_rekonsiliasi` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `rekonsiliasi_kas_bank`
--

INSERT INTO `rekonsiliasi_kas_bank` (`id_rekonsiliasi`, `id_rekening`, `periode`, `saldo_bank`, `saldo_buku`, `selisih`, `status`, `id_user_kasir`, `id_user_akuntansi`, `tgl_rekonsiliasi`) VALUES
(1, 1, '2026-12', 85000.00, 85000.00, 0.00, 'Sesuai', 3, 2, '2026-12-09 19:32:15');

--
-- Triggers `rekonsiliasi_kas_bank`
--
DELIMITER $$
CREATE TRIGGER `trg_rekon_bi` BEFORE INSERT ON `rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rekon_bu` BEFORE UPDATE ON `rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `id_role` int(11) NOT NULL,
  `nama_role` varchar(60) NOT NULL,
  `deskripsi` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Peran pengguna (15 aktor use case + Administrator Sistem).';

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`id_role`, `nama_role`, `deskripsi`) VALUES
(1, 'Staff Penjualan', 'Membuat sales order (PD-1)'),
(2, 'Staff Pemasaran', 'Mengelola data insentif dan diskon (PD-4)'),
(3, 'Manajer Pemasaran & Penjualan', 'Menyetujui sales order'),
(4, 'Staff Pengiriman', 'Mengirim barang dan menerbitkan surat jalan (PD-3)'),
(5, 'Staff Pembelian', 'Membuat PO (PG-2)'),
(6, 'Manajer Pembelian', 'Menyetujui PO'),
(7, 'Staff Gudang', 'Permintaan pembelian, penerimaan barang, pengeluaran bahan, penerimaan barang jadi, penyiapan barang'),
(8, 'Staff Quality Control', 'Memeriksa barang datang dan mutu hasil produksi'),
(9, 'Staff Produksi', 'Menjalankan produksi; menyampaikan pemakaian bahan dan jam kerja TKL'),
(10, 'Manajer Produksi', 'Menyetujui transaksi produksi'),
(11, 'Staff HRD', 'Data karyawan, rekap kehadiran, perhitungan gaji, slip gaji'),
(12, 'Manajer HRD', 'Menyetujui daftar gaji'),
(13, 'Staff Akuntansi', 'Piutang, utang, biaya produksi, HPP, jurnal, penyusunan laporan'),
(14, 'Staff Kasir', 'Penerimaan dan pengeluaran kas, rekonsiliasi kas-bank'),
(15, 'Manajer Keuangan & Akuntansi', 'Menyetujui pembayaran (PG-5, GJ-4) dan memvalidasi laporan (UM-3)'),
(16, 'Administrator Sistem', 'Mengelola pengguna dan peran; tidak membuat atau menyetujui transaksi bisnis');

-- --------------------------------------------------------

--
-- Table structure for table `saldo_awal_akun`
--

CREATE TABLE `saldo_awal_akun` (
  `kode_akun` varchar(10) NOT NULL,
  `tanggal_saldo` date NOT NULL COMMENT 'Tanggal saldo awal (sebelum jurnal pertama)',
  `saldo_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_kredit` decimal(15,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `sumber_peristiwa`
--

CREATE TABLE `sumber_peristiwa` (
  `kode_peristiwa` varchar(20) NOT NULL COMMENT 'Mis. PD-INVOICE, PR-HPP',
  `siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan') NOT NULL,
  `kode_proses` varchar(10) NOT NULL COMMENT 'Kode proses flowchart (PD-4, PR-5, ...)',
  `deskripsi` varchar(150) NOT NULL,
  `keterangan_awal` varchar(100) NOT NULL COMMENT 'Awalan keterangan jurnal, ditambah no. dokumen',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Katalog peristiwa siklus yang menghasilkan jurnal otomatis.';

--
-- Dumping data for table `sumber_peristiwa`
--

INSERT INTO `sumber_peristiwa` (`kode_peristiwa`, `siklus`, `kode_proses`, `deskripsi`, `keterangan_awal`, `status_aktif`) VALUES
('GJ-BAYAR', 'Penggajian', 'GJ-4', 'Pembayaran gaji dan setor potongan', 'Pembayaran gaji', 1),
('GJ-GAJI', 'Penggajian', 'GJ-3', 'Jurnal gaji, PPh 21, dan BPJS', 'Gaji karyawan', 1),
('PD-HPP', 'Pendapatan', 'PD-3', 'HPP barang jadi yang dikirim ke pelanggan', 'HPP pengiriman', 1),
('PD-INVOICE', 'Pendapatan', 'PD-4', 'Invoice dan piutang usaha dari penjualan', 'Penjualan kredit', 1),
('PD-KAS', 'Pendapatan', 'PD-5', 'Penerimaan kas dari pelanggan (pelunasan piutang)', 'Pelunasan piutang', 1),
('PG-BAYAR', 'Pengeluaran', 'PG-5', 'Pembayaran utang pemasok', 'Pembayaran utang', 1),
('PG-RETUR', 'Pengeluaran', 'PG-3', 'Retur pembelian ke pemasok', 'Retur pembelian', 1),
('PG-UTANG', 'Pengeluaran', 'PG-4', 'Utang usaha dari penerimaan barang dan faktur pemasok', 'Pembelian bahan baku', 1),
('PR-BIAYA', 'Produksi', 'PR-4', 'Biaya produksi BB, TKL, dan BOP masuk barang dalam proses', 'Biaya produksi', 1),
('PR-HPP', 'Produksi', 'PR-5', 'HPP dipindah ke persediaan barang jadi', 'HPP produksi', 1),
('UM-BANK-BEBAN', 'Pengeluaran', 'UM-1', 'Biaya bank dari rekonsiliasi kas-bank', 'Biaya bank', 1),
('UM-BANK-BUNGA', 'Pendapatan', 'UM-1', 'Bunga dan jasa giro dari rekonsiliasi kas-bank', 'Pendapatan bank', 1);

-- --------------------------------------------------------

--
-- Table structure for table `urutan_dokumen`
--

CREATE TABLE `urutan_dokumen` (
  `prefix` varchar(10) NOT NULL,
  `periode` char(6) NOT NULL COMMENT 'YYYYMM',
  `terakhir` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Penghitung nomor dokumen otomatis (JU-YYYYMM-0001).';

--
-- Dumping data for table `urutan_dokumen`
--

INSERT INTO `urutan_dokumen` (`prefix`, `periode`, `terakhir`) VALUES
('JU', '202612', 3);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_antrean_bermasalah`
-- (See below for the actual view)
--
CREATE TABLE `v_antrean_bermasalah` (
`id_antrean` bigint(20)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`kode_peristiwa` varchar(20)
,`no_referensi` varchar(30)
,`tanggal` date
,`status` enum('Menunggu','Berhasil','Gagal')
,`pesan_error` varchar(255)
,`percobaan` int(11)
,`diterima_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_buku_besar_live`
-- (See below for the actual view)
--
CREATE TABLE `v_buku_besar_live` (
`kode_akun` varchar(10)
,`periode` char(7)
,`total_debit` decimal(37,2)
,`total_kredit` decimal(37,2)
,`saldo_awal` decimal(62,2)
,`saldo_akhir` decimal(61,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_jejak_sinkronisasi`
-- (See below for the actual view)
--
CREATE TABLE `v_jejak_sinkronisasi` (
`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`kode_peristiwa` varchar(20)
,`kode_proses` varchar(10)
,`no_dokumen_sumber` varchar(30)
,`tanggal` date
,`status` enum('Menunggu','Berhasil','Gagal')
,`no_jurnal` varchar(20)
,`status_posting` enum('Draft','Posted')
,`diproses_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_jurnal_umum_list`
-- (See below for the actual view)
--
CREATE TABLE `v_jurnal_umum_list` (
`no_jurnal` varchar(20)
,`tanggal` date
,`periode` char(7)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`sumber` enum('Manual','Otomatis')
,`no_referensi` varchar(30)
,`keterangan` varchar(200)
,`total_debit` decimal(37,2)
,`total_kredit` decimal(37,2)
,`jumlah_baris` bigint(21)
,`status_posting` enum('Draft','Posted')
,`id_user` int(11)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laba_rugi`
-- (See below for the actual view)
--
CREATE TABLE `v_laba_rugi` (
`periode` char(7)
,`pendapatan` decimal(38,2)
,`beban` decimal(38,2)
,`laba_bersih` decimal(39,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laporan_siklus_ringkas`
-- (See below for the actual view)
--
CREATE TABLE `v_laporan_siklus_ringkas` (
`periode` char(7)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`jumlah_jurnal` bigint(21)
,`nilai_transaksi` decimal(37,2)
,`status_validasi` varchar(13)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_mutasi_akun`
-- (See below for the actual view)
--
CREATE TABLE `v_mutasi_akun` (
`kode_akun` varchar(10)
,`nama_akun` varchar(100)
,`periode` char(7)
,`tanggal` date
,`no_jurnal` varchar(20)
,`urutan` smallint(6)
,`keterangan` varchar(200)
,`debit` decimal(15,2)
,`kredit` decimal(15,2)
,`saldo` decimal(39,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_mutasi_bank_belum_cocok`
-- (See below for the actual view)
--
CREATE TABLE `v_mutasi_bank_belum_cocok` (
`id_mutasi_bank` bigint(20)
,`id_rekening` int(11)
,`periode` varchar(7)
,`tanggal` date
,`uraian` varchar(200)
,`nominal` decimal(15,2)
,`no_jurnal` varchar(20)
,`status_cocok` enum('Belum Dicocokkan','Cocok','Belum Ada Jurnal')
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_neraca_saldo`
-- (See below for the actual view)
--
CREATE TABLE `v_neraca_saldo` (
`periode` char(7)
,`kode_akun` varchar(10)
,`nama_akun` varchar(100)
,`debit` decimal(39,2)
,`kredit` decimal(39,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_notifikasi_belum_dibaca`
-- (See below for the actual view)
--
CREATE TABLE `v_notifikasi_belum_dibaca` (
`id_notifikasi` bigint(20)
,`id_user_penerima` int(11)
,`judul` varchar(120)
,`pesan` varchar(500)
,`jenis` enum('Info','Berhasil','Peringatan','Gagal')
,`no_referensi` varchar(30)
,`created_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_penerimaan_per_siklus`
-- (See below for the actual view)
--
CREATE TABLE `v_penerimaan_per_siklus` (
`periode` char(7)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`penerimaan` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_ringkasan_dashboard`
-- (See below for the actual view)
--
CREATE TABLE `v_ringkasan_dashboard` (
`periode` char(7)
,`status_periode` enum('Terbuka','Dikunci')
,`total_jurnal` bigint(21)
,`jurnal_belum_diposting` bigint(21)
,`saldo_kas_bank` decimal(39,2)
,`selisih_rekonsiliasi` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_status_siklus`
-- (See below for the actual view)
--
CREATE TABLE `v_status_siklus` (
`periode` char(7)
,`siklus` varchar(11)
,`status_siklus` varchar(8)
,`peristiwa_diterima` bigint(21)
,`peristiwa_belum_jurnal` decimal(23,0)
,`jurnal_total` bigint(21)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`kode_akun`),
  ADD KEY `fk_akun_induk` (`kode_induk`);

--
-- Indexes for table `antrean_jurnal`
--
ALTER TABLE `antrean_jurnal`
  ADD PRIMARY KEY (`id_antrean`),
  ADD UNIQUE KEY `uq_antrean_dok` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_antrean_status` (`status`,`tanggal`),
  ADD KEY `fk_antrean_jurnal` (`no_jurnal`),
  ADD KEY `fk_antrean_user` (`id_user_pengirim`);

--
-- Indexes for table `antrean_komponen`
--
ALTER TABLE `antrean_komponen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ak_komponen` (`id_antrean`,`komponen`),
  ADD KEY `fk_ak_akun` (`kode_akun`);

--
-- Indexes for table `aturan_jurnal`
--
ALTER TABLE `aturan_jurnal`
  ADD PRIMARY KEY (`id_aturan`),
  ADD UNIQUE KEY `uq_aturan_urut` (`kode_peristiwa`,`urutan`),
  ADD KEY `fk_aturan_akun` (`kode_akun`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_audit_user_waktu` (`id_user`,`waktu`),
  ADD KEY `idx_audit_target` (`tabel_target`,`id_record`);

--
-- Indexes for table `buku_besar`
--
ALTER TABLE `buku_besar`
  ADD PRIMARY KEY (`id_bb`),
  ADD UNIQUE KEY `uq_bb_akun_periode` (`kode_akun`,`periode`);

--
-- Indexes for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dj_urutan` (`no_jurnal`,`urutan`),
  ADD KEY `idx_dj_akun` (`kode_akun`);

--
-- Indexes for table `hak_akses`
--
ALTER TABLE `hak_akses`
  ADD PRIMARY KEY (`id_hak`),
  ADD UNIQUE KEY `uq_hak_role_modul` (`id_role`,`modul`);

--
-- Indexes for table `hasil_validasi_periode`
--
ALTER TABLE `hasil_validasi_periode`
  ADD PRIMARY KEY (`id_hasil`),
  ADD UNIQUE KEY `uq_hvp` (`periode`,`kode_cek`),
  ADD KEY `fk_hvp_user` (`id_user`);

--
-- Indexes for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD PRIMARY KEY (`no_jurnal`),
  ADD UNIQUE KEY `uq_ju_peristiwa` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_ju_periode` (`periode`,`siklus`,`status_posting`),
  ADD KEY `idx_ju_ref_bank` (`no_referensi_bank`),
  ADD KEY `fk_ju_asal` (`no_jurnal_asal`),
  ADD KEY `fk_ju_user` (`id_user`),
  ADD KEY `fk_ju_user_posting` (`id_user_posting`);

--
-- Indexes for table `laporan_siklus`
--
ALTER TABLE `laporan_siklus`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uq_laporan` (`jenis_laporan`,`siklus`,`periode`),
  ADD KEY `fk_lap_penyusun` (`id_user_penyusun`),
  ADD KEY `fk_lap_validator` (`id_user_validator`);

--
-- Indexes for table `mutasi_bank`
--
ALTER TABLE `mutasi_bank`
  ADD PRIMARY KEY (`id_mutasi_bank`),
  ADD KEY `idx_mb_rek_tgl` (`id_rekening`,`tanggal`),
  ADD KEY `idx_mb_status` (`status_cocok`),
  ADD KEY `fk_mb_upload` (`id_upload`),
  ADD KEY `fk_mb_jurnal` (`no_jurnal`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_pengguna_username` (`username`),
  ADD KEY `fk_pengguna_role` (`id_role`);

--
-- Indexes for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD PRIMARY KEY (`periode`),
  ADD KEY `fk_periode_user_kunci` (`id_user_kunci`);

--
-- Indexes for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  ADD PRIMARY KEY (`id_rekening`),
  ADD UNIQUE KEY `uq_rekening_no` (`no_rekening`),
  ADD KEY `fk_rek_akun` (`kode_akun`);

--
-- Indexes for table `rekening_koran_upload`
--
ALTER TABLE `rekening_koran_upload`
  ADD PRIMARY KEY (`id_upload`),
  ADD KEY `idx_rku_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rku_user` (`id_user`);

--
-- Indexes for table `rekonsiliasi_kas_bank`
--
ALTER TABLE `rekonsiliasi_kas_bank`
  ADD PRIMARY KEY (`id_rekonsiliasi`),
  ADD UNIQUE KEY `uq_rekon_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rekon_kasir` (`id_user_kasir`),
  ADD KEY `fk_rekon_akuntansi` (`id_user_akuntansi`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `uq_role_nama` (`nama_role`);

--
-- Indexes for table `saldo_awal_akun`
--
ALTER TABLE `saldo_awal_akun`
  ADD PRIMARY KEY (`kode_akun`);

--
-- Indexes for table `sumber_peristiwa`
--
ALTER TABLE `sumber_peristiwa`
  ADD PRIMARY KEY (`kode_peristiwa`);

--
-- Indexes for table `urutan_dokumen`
--
ALTER TABLE `urutan_dokumen`
  ADD PRIMARY KEY (`prefix`,`periode`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `antrean_jurnal`
--
ALTER TABLE `antrean_jurnal`
  MODIFY `id_antrean` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `antrean_komponen`
--
ALTER TABLE `antrean_komponen`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `aturan_jurnal`
--
ALTER TABLE `aturan_jurnal`
  MODIFY `id_aturan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id_log` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `buku_besar`
--
ALTER TABLE `buku_besar`
  MODIFY `id_bb` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hak_akses`
--
ALTER TABLE `hak_akses`
  MODIFY `id_hak` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `hasil_validasi_periode`
--
ALTER TABLE `hasil_validasi_periode`
  MODIFY `id_hasil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `laporan_siklus`
--
ALTER TABLE `laporan_siklus`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mutasi_bank`
--
ALTER TABLE `mutasi_bank`
  MODIFY `id_mutasi_bank` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  MODIFY `id_rekening` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rekening_koran_upload`
--
ALTER TABLE `rekening_koran_upload`
  MODIFY `id_upload` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rekonsiliasi_kas_bank`
--
ALTER TABLE `rekonsiliasi_kas_bank`
  MODIFY `id_rekonsiliasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

-- --------------------------------------------------------

--
-- Structure for view `v_antrean_bermasalah`
--
DROP TABLE IF EXISTS `v_antrean_bermasalah`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_antrean_bermasalah`  AS SELECT `q`.`id_antrean` AS `id_antrean`, `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `q`.`no_referensi` AS `no_referensi`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`pesan_error` AS `pesan_error`, `q`.`percobaan` AS `percobaan`, `q`.`diterima_at` AS `diterima_at` FROM (`antrean_jurnal` `q` join `sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) WHERE `q`.`status` <> 'Berhasil' ;

-- --------------------------------------------------------

--
-- Structure for view `v_buku_besar_live`
--
DROP TABLE IF EXISTS `v_buku_besar_live`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_buku_besar_live`  AS SELECT `x`.`kode_akun` AS `kode_akun`, `x`.`periode` AS `periode`, `x`.`total_debit` AS `total_debit`, `x`.`total_kredit` AS `total_kredit`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) - `x`.`mutasi` AS `saldo_awal`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) AS `saldo_akhir` FROM (select `d`.`kode_akun` AS `kode_akun`,`j`.`periode` AS `periode`,sum(`d`.`debit`) AS `total_debit`,sum(`d`.`kredit`) AS `total_kredit`,sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) AS `mutasi`,coalesce(max(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) AS `saldo_pembuka` from (((`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) group by `d`.`kode_akun`,`j`.`periode`) AS `x` ;

-- --------------------------------------------------------

--
-- Structure for view `v_jejak_sinkronisasi`
--
DROP TABLE IF EXISTS `v_jejak_sinkronisasi`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_jejak_sinkronisasi`  AS SELECT `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `e`.`kode_proses` AS `kode_proses`, `q`.`no_referensi` AS `no_dokumen_sumber`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`no_jurnal` AS `no_jurnal`, `j`.`status_posting` AS `status_posting`, `q`.`diproses_at` AS `diproses_at` FROM ((`antrean_jurnal` `q` join `sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) left join `jurnal_umum` `j` on(`j`.`no_jurnal` = `q`.`no_jurnal`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_jurnal_umum_list`
--
DROP TABLE IF EXISTS `v_jurnal_umum_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_jurnal_umum_list`  AS SELECT `j`.`no_jurnal` AS `no_jurnal`, `j`.`tanggal` AS `tanggal`, `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, `j`.`sumber` AS `sumber`, `j`.`no_referensi` AS `no_referensi`, `j`.`keterangan` AS `keterangan`, coalesce(sum(`d`.`debit`),0) AS `total_debit`, coalesce(sum(`d`.`kredit`),0) AS `total_kredit`, count(`d`.`id_detail`) AS `jumlah_baris`, `j`.`status_posting` AS `status_posting`, `j`.`id_user` AS `id_user` FROM (`jurnal_umum` `j` left join `detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) GROUP BY `j`.`no_jurnal`, `j`.`tanggal`, `j`.`periode`, `j`.`siklus`, `j`.`sumber`, `j`.`no_referensi`, `j`.`keterangan`, `j`.`status_posting`, `j`.`id_user` ;

-- --------------------------------------------------------

--
-- Structure for view `v_laba_rugi`
--
DROP TABLE IF EXISTS `v_laba_rugi`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laba_rugi`  AS SELECT `j`.`periode` AS `periode`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) AS `pendapatan`, sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `beban`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) - sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `laba_bersih` FROM ((`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) GROUP BY `j`.`periode` ;

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_siklus_ringkas`
--
DROP TABLE IF EXISTS `v_laporan_siklus_ringkas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_siklus_ringkas`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, count(distinct `j`.`no_jurnal`) AS `jumlah_jurnal`, sum(`d`.`debit`) AS `nilai_transaksi`, coalesce(`l`.`status_validasi`,'Draft') AS `status_validasi` FROM ((`jurnal_umum` `j` join `detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) left join `laporan_siklus` `l` on(`l`.`siklus` = `j`.`siklus` and `l`.`periode` = `j`.`periode` and `l`.`jenis_laporan` = 'Laporan Siklus')) WHERE `j`.`status_posting` = 'Posted' AND `j`.`siklus` <> 'Penutupan' GROUP BY `j`.`periode`, `j`.`siklus`, `l`.`status_validasi` ;

-- --------------------------------------------------------

--
-- Structure for view `v_mutasi_akun`
--
DROP TABLE IF EXISTS `v_mutasi_akun`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_mutasi_akun`  AS SELECT `d`.`kode_akun` AS `kode_akun`, `a`.`nama_akun` AS `nama_akun`, `j`.`periode` AS `periode`, `j`.`tanggal` AS `tanggal`, `j`.`no_jurnal` AS `no_jurnal`, `d`.`urutan` AS `urutan`, `j`.`keterangan` AS `keterangan`, `d`.`debit` AS `debit`, `d`.`kredit` AS `kredit`, coalesce(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`),0) + sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) over ( partition by `d`.`kode_akun` order by `j`.`tanggal`,`j`.`no_jurnal`,`d`.`urutan` rows between  unbounded  preceding and  current row ) AS `saldo` FROM (((`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_mutasi_bank_belum_cocok`
--
DROP TABLE IF EXISTS `v_mutasi_bank_belum_cocok`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_mutasi_bank_belum_cocok`  AS SELECT `m`.`id_mutasi_bank` AS `id_mutasi_bank`, `m`.`id_rekening` AS `id_rekening`, date_format(`m`.`tanggal`,'%Y-%m') AS `periode`, `m`.`tanggal` AS `tanggal`, `m`.`uraian` AS `uraian`, `m`.`nominal` AS `nominal`, `m`.`no_jurnal` AS `no_jurnal`, `m`.`status_cocok` AS `status_cocok` FROM `mutasi_bank` AS `m` WHERE `m`.`status_cocok` <> 'Cocok' ;

-- --------------------------------------------------------

--
-- Structure for view `v_neraca_saldo`
--
DROP TABLE IF EXISTS `v_neraca_saldo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_neraca_saldo`  AS SELECT `t`.`periode` AS `periode`, `t`.`kode_akun` AS `kode_akun`, `t`.`nama_akun` AS `nama_akun`, greatest(`t`.`net`,0) AS `debit`, greatest(-`t`.`net`,0) AS `kredit` FROM (select `p`.`periode` AS `periode`,`a`.`kode_akun` AS `kode_akun`,`a`.`nama_akun` AS `nama_akun`,coalesce((select sum(`d`.`debit` - `d`.`kredit`) from (`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) where `d`.`kode_akun` = `a`.`kode_akun`),0) + coalesce((select `s`.`saldo_debit` - `s`.`saldo_kredit` from `saldo_awal_akun` `s` where `s`.`kode_akun` = `a`.`kode_akun`),0) AS `net` from (`periode_akuntansi` `p` join `akun` `a`) where `a`.`tipe` = 'Detail') AS `t` WHERE `t`.`net` <> 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `v_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_notifikasi_belum_dibaca`  AS SELECT `notifikasi`.`id_notifikasi` AS `id_notifikasi`, `notifikasi`.`id_user_penerima` AS `id_user_penerima`, `notifikasi`.`judul` AS `judul`, `notifikasi`.`pesan` AS `pesan`, `notifikasi`.`jenis` AS `jenis`, `notifikasi`.`no_referensi` AS `no_referensi`, `notifikasi`.`created_at` AS `created_at` FROM `notifikasi` WHERE `notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_penerimaan_per_siklus`
--
DROP TABLE IF EXISTS `v_penerimaan_per_siklus`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_penerimaan_per_siklus`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, sum(`d`.`debit`) AS `penerimaan` FROM ((`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1)) GROUP BY `j`.`periode`, `j`.`siklus` ;

-- --------------------------------------------------------

--
-- Structure for view `v_ringkasan_dashboard`
--
DROP TABLE IF EXISTS `v_ringkasan_dashboard`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_ringkasan_dashboard`  AS SELECT `p`.`periode` AS `periode`, `p`.`status` AS `status_periode`, (select count(0) from `jurnal_umum` `j` where `j`.`periode` = `p`.`periode`) AS `total_jurnal`, (select count(0) from `jurnal_umum` `j` where `j`.`periode` = `p`.`periode` and `j`.`status_posting` = 'Draft') AS `jurnal_belum_diposting`, (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)),0) from ((`detail_jurnal` `d` join `jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) join `akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1))) + (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) from (`saldo_awal_akun` `s` join `akun` `a` on(`a`.`kode_akun` = `s`.`kode_akun` and `a`.`kas_bank` = 1))) AS `saldo_kas_bank`, (select coalesce(sum(abs(`r`.`selisih`)),0) from `rekonsiliasi_kas_bank` `r` where `r`.`periode` = `p`.`periode`) AS `selisih_rekonsiliasi` FROM `periode_akuntansi` AS `p` ;

-- --------------------------------------------------------

--
-- Structure for view `v_status_siklus`
--
DROP TABLE IF EXISTS `v_status_siklus`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_status_siklus`  AS SELECT `p`.`periode` AS `periode`, `s`.`siklus` AS `siklus`, CASE WHEN coalesce(`a`.`total`,0) = 0 AND coalesce(`j`.`total`,0) = 0 THEN 'Belum' WHEN coalesce(`a`.`belum`,0) = 0 THEN 'Selesai' ELSE 'Berjalan' END AS `status_siklus`, coalesce(`a`.`total`,0) AS `peristiwa_diterima`, coalesce(`a`.`belum`,0) AS `peristiwa_belum_jurnal`, coalesce(`j`.`total`,0) AS `jurnal_total` FROM (((`periode_akuntansi` `p` join (select distinct `sumber_peristiwa`.`siklus` AS `siklus` from `sumber_peristiwa` where `sumber_peristiwa`.`siklus` <> 'Penutupan') `s`) left join (select date_format(`q`.`tanggal`,'%Y-%m') AS `periode`,`e`.`siklus` AS `siklus`,count(0) AS `total`,sum(`q`.`status` <> 'Berhasil') AS `belum` from (`antrean_jurnal` `q` join `sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) group by date_format(`q`.`tanggal`,'%Y-%m'),`e`.`siklus`) `a` on(`a`.`periode` = `p`.`periode` and `a`.`siklus` = `s`.`siklus`)) left join (select `jurnal_umum`.`periode` AS `periode`,`jurnal_umum`.`siklus` AS `siklus`,count(0) AS `total` from `jurnal_umum` group by `jurnal_umum`.`periode`,`jurnal_umum`.`siklus`) `j` on(`j`.`periode` = `p`.`periode` and `j`.`siklus` = `s`.`siklus`))union all select `p`.`periode` AS `periode`,'Penutupan' AS `Penutupan`,if(`p`.`status` = 'Dikunci','Selesai','Belum') AS `IF(p.status = 'Dikunci', 'Selesai', 'Belum')`,0 AS `0`,0 AS `0`,0 AS `0` from `periode_akuntansi` `p`  ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akun`
--
ALTER TABLE `akun`
  ADD CONSTRAINT `fk_akun_induk` FOREIGN KEY (`kode_induk`) REFERENCES `akun` (`kode_akun`);

--
-- Constraints for table `antrean_jurnal`
--
ALTER TABLE `antrean_jurnal`
  ADD CONSTRAINT `fk_antrean_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_antrean_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `fk_antrean_user` FOREIGN KEY (`id_user_pengirim`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `antrean_komponen`
--
ALTER TABLE `antrean_komponen`
  ADD CONSTRAINT `fk_ak_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`),
  ADD CONSTRAINT `fk_ak_antrean` FOREIGN KEY (`id_antrean`) REFERENCES `antrean_jurnal` (`id_antrean`);

--
-- Constraints for table `aturan_jurnal`
--
ALTER TABLE `aturan_jurnal`
  ADD CONSTRAINT `fk_aturan_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`),
  ADD CONSTRAINT `fk_aturan_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `sumber_peristiwa` (`kode_peristiwa`);

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `buku_besar`
--
ALTER TABLE `buku_besar`
  ADD CONSTRAINT `fk_bb_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`);

--
-- Constraints for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD CONSTRAINT `fk_dj_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`),
  ADD CONSTRAINT `fk_dj_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `jurnal_umum` (`no_jurnal`);

--
-- Constraints for table `hak_akses`
--
ALTER TABLE `hak_akses`
  ADD CONSTRAINT `fk_hak_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`);

--
-- Constraints for table `hasil_validasi_periode`
--
ALTER TABLE `hasil_validasi_periode`
  ADD CONSTRAINT `fk_hvp_user` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD CONSTRAINT `fk_ju_asal` FOREIGN KEY (`no_jurnal_asal`) REFERENCES `jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_ju_periode` FOREIGN KEY (`periode`) REFERENCES `periode_akuntansi` (`periode`),
  ADD CONSTRAINT `fk_ju_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `fk_ju_user` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`),
  ADD CONSTRAINT `fk_ju_user_posting` FOREIGN KEY (`id_user_posting`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `laporan_siklus`
--
ALTER TABLE `laporan_siklus`
  ADD CONSTRAINT `fk_lap_penyusun` FOREIGN KEY (`id_user_penyusun`) REFERENCES `pengguna` (`id_user`),
  ADD CONSTRAINT `fk_lap_validator` FOREIGN KEY (`id_user_validator`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `mutasi_bank`
--
ALTER TABLE `mutasi_bank`
  ADD CONSTRAINT `fk_mb_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_mb_rek` FOREIGN KEY (`id_rekening`) REFERENCES `rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `fk_mb_upload` FOREIGN KEY (`id_upload`) REFERENCES `rekening_koran_upload` (`id_upload`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`id_user_penerima`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `fk_pengguna_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`);

--
-- Constraints for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD CONSTRAINT `fk_periode_user_kunci` FOREIGN KEY (`id_user_kunci`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  ADD CONSTRAINT `fk_rek_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`);

--
-- Constraints for table `rekening_koran_upload`
--
ALTER TABLE `rekening_koran_upload`
  ADD CONSTRAINT `fk_rku_rek` FOREIGN KEY (`id_rekening`) REFERENCES `rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `fk_rku_user` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`);

--
-- Constraints for table `rekonsiliasi_kas_bank`
--
ALTER TABLE `rekonsiliasi_kas_bank`
  ADD CONSTRAINT `fk_rekon_akuntansi` FOREIGN KEY (`id_user_akuntansi`) REFERENCES `pengguna` (`id_user`),
  ADD CONSTRAINT `fk_rekon_kasir` FOREIGN KEY (`id_user_kasir`) REFERENCES `pengguna` (`id_user`),
  ADD CONSTRAINT `fk_rekon_rek` FOREIGN KEY (`id_rekening`) REFERENCES `rekening_bank` (`id_rekening`);

--
-- Constraints for table `saldo_awal_akun`
--
ALTER TABLE `saldo_awal_akun`
  ADD CONSTRAINT `fk_sa_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun` (`kode_akun`);

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `ev_sinkron_akuntansi` ON SCHEDULE EVERY 5 MINUTE STARTS '2026-12-09 17:57:52' ON COMPLETION NOT PRESERVE DISABLE COMMENT 'Sinkronisasi siklus ke jurnal otomatis dan ulang antrean tertund' DO BEGIN
  CALL sp_sinkron_produksi(NULL);
  CALL sp_proses_antrean_tertunda();
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
