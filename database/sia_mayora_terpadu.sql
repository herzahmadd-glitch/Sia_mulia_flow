-- Import ke MySQL/MariaDB. Satu database untuk seluruh modul.
-- Tabel sumber diprefix: prod_, peng_, terima_, pay_, akun_.
-- Login pusat: mf_users. Password tersimpan sebagai hash bcrypt.
CREATE DATABASE IF NOT EXISTS `sia_mayora_terpadu` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sia_mayora_terpadu`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- ============================================================
-- DATABASE TERPADU SIA PT MAYORA INDAH TBK / MULIAFLOW
-- Seluruh tabel sumber dipertahankan dengan prefix modul.
-- Akun login terpusat ada di tabel mf_users.
-- ============================================================
CREATE TABLE IF NOT EXISTS `mf_users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `siklus` VARCHAR(20) NOT NULL COMMENT 'produksi/pengeluaran/penerimaan/penggajian/akuntansi atau * untuk semua',
  `nama_role` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mf_user_cycle` (`username`,`siklus`),
  KEY `idx_mf_user_cycle_active` (`siklus`,`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mf_users` (`username`,`siklus`,`nama_role`,`password_hash`,`aktif`) VALUES
('ppic','produksi','Produksi / PPIC','$2y$12$9UuMuml6nLq7KJwMtw6bJ.qsuKUtNTsHjdlAvNAZy48Iz0LWIrnv.',1),
('gudang','produksi','Gudang','$2y$12$TYiLxKZfhTf6XlPgtctzleQVAELTS9TjIqycZXUiN8frM5wycL9Wi',1),
('qc','produksi','Quality Control (QC)','$2y$12$wBhMoUu.VH7rmsCFGE1BLO5sVF3mtF7hbscGlxIUQjd/ADLrjg..i',1),
('manager','produksi','Manager','$2y$12$9z2ldPxInasgT9YdtjbdnOY5WWsyA6kkSNhlIZayBElUFIeHwwafy',1),
('finance','produksi','Finance','$2y$12$XbuVAGUO9ISKiLTD2HpZSuoCqacPBE206hHszEG2GF3GOtx9q/F.y',1),
('purchasing','pengeluaran','Purchasing','$2y$12$twThNCFtU3igQgqUP.Mak.ChmFzjmhDDe9qWLafRFOpx9cbH/oFYW',1),
('gudang','pengeluaran','Gudang','$2y$12$/EVVouiO2jw4d60tIRE8d.fIL8B8W9fIF/zCsxz5bWD1fVMbC0T3m',1),
('qc','pengeluaran','Quality Control (QC)','$2y$12$uFTU82.PpcDxceoQNbH9Wu1MNHUgKFZvdsjf0TDzDNikRsFAsgPLy',1),
('finance','pengeluaran','Finance','$2y$12$jUJkt8dPonLCNsZhRjBx5O56d988Cz2.bxRk.R9I2bXchXitzEf6q',1),
('manager','pengeluaran','Manager','$2y$12$LUh/fzganvHMThrRTQzw8ua/Nw4mPUhPDNTmnnr8sEZNB8oArhY7K',1),
('penjualan','penerimaan','Penjualan','$2y$12$U/F6IL1df1nqSLRPrUT6uu5ut5l7vRDCtV1hxNHX5kcFRrg8nD.9m',1),
('gudang','penerimaan','Gudang','$2y$12$IDmbGXY6v6NpJWpo4wM6A.CUglffXO0nSt7rMYq6iqCfaJrj9SYjK',1),
('finance','penerimaan','Finance','$2y$12$dAVoD0/XXF1GOxv0yIVQIOEFntXG5G9ACCjHFrlvsGpGBDE/7JGvW',1),
('manager','penerimaan','Manager','$2y$12$OCtIc.Zqz34memsg4Mi0TOHN3VgWYhnPsaCfivKJySA6bm/piOM46',1),
('hr','penggajian','HR / Payroll','$2y$12$nweyXQ67Ngw9Fh7JStZmGe4NLrgM1rl5FBEOD7bxBRXfb0DjFuH9O',1),
('finance','penggajian','Finance','$2y$12$47xCT/lGxlj6f3jTPFvFJOa7oBuHdKipi8QEdObYFULm2Xj1wMs4a',1),
('manager','penggajian','Manager','$2y$12$QRh2Lw9E2vUVYM2yFcBcCuwrIty5bgMOVFZHYFEdrcVb5VihENzr2',1),
('finance','akuntansi','Finance','$2y$12$ObuFdd8VLPl5xKpKS08GpOX4bP485yLkTf42O8ncYCDWVFdqJ/JPy',1),
('manager','akuntansi','Manager','$2y$12$ff0XvSt25ij3CBnlSpS5s.ZG/cV997zRoqCg521YniHBxSsRkOepm',1),
('admin','*','Administrator','$2y$12$7vb0EVdYZ1vYEWQzXWzP2.9X/GK/uNxLvrqPX0COYaHBhV3t.zhza',1)
ON DUPLICATE KEY UPDATE `nama_role`=VALUES(`nama_role`), `password_hash`=VALUES(`password_hash`), `aktif`=VALUES(`aktif`);

-- ===== Modul prod dari db_produksi.sql =====
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 09, 2026 at 01:36 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_produksi`
--

-- --------------------------------------------------------

--
-- Table structure for table `prod_bahan_baku`
--

CREATE TABLE `prod_bahan_baku` (
  `id_bahan` varchar(10) NOT NULL COMMENT 'Mis. BHN-0001',
  `nama_bahan` varchar(100) NOT NULL,
  `kategori` enum('Susu','Bahan Pembuat Keju','Kemasan','Lainnya') NOT NULL,
  `satuan` varchar(10) NOT NULL,
  `stok_saat_ini` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tidak boleh negatif',
  `stok_minimum` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Pemicu permintaan pembelian',
  `harga_rata_rata` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Dasar biaya bahan baku',
  `lokasi_gudang` varchar(30) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0 = dinonaktifkan'
) ;

--
-- Dumping data for table `prod_bahan_baku`
--

INSERT INTO `prod_bahan_baku` (`id_bahan`, `nama_bahan`, `kategori`, `satuan`, `stok_saat_ini`, `stok_minimum`, `harga_rata_rata`, `lokasi_gudang`, `status_aktif`) VALUES
('BHN-0001', 'Susu Sapi Segar', 'Susu', 'Liter', 999.00, 200.00, 9500.00, 'Gudang Dingin A', 1),
('BHN-0002', 'Enzim Rennet & Kultur', 'Bahan Pembuat Keju', 'Kg', 78.00, 10.00, 125000.00, 'Gudang Bahan B', 1),
('BHN-0003', 'Garam Halus Industri', 'Lainnya', 'Kg', 200.00, 30.00, 8000.00, 'Gudang Bahan B', 1),
('BHN-0004', 'Karton & Foil Kemasan', 'Kemasan', 'Pcs', 1999.00, 300.00, 2500.00, 'Gudang Kemasan C', 1);

-- --------------------------------------------------------

--
-- Table structure for table `prod_barang_jadi`
--

CREATE TABLE `prod_barang_jadi` (
  `id_barang` varchar(10) NOT NULL COMMENT 'Mis. BRG-0001',
  `nama_produk` varchar(100) NOT NULL,
  `varian` varchar(50) DEFAULT NULL,
  `satuan` varchar(10) NOT NULL,
  `stok_saat_ini` int(11) NOT NULL DEFAULT 0,
  `harga_jual` decimal(15,2) NOT NULL DEFAULT 0.00,
  `hpp_per_unit` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Diperbarui dari hasil PR-5',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `prod_barang_jadi`
--

INSERT INTO `prod_barang_jadi` (`id_barang`, `nama_produk`, `varian`, `satuan`, `stok_saat_ini`, `harga_jual`, `hpp_per_unit`, `status_aktif`) VALUES
('BRG-0001', 'Prochiz Cheddar', '160g', 'Box', 11, 18500.00, 21000.00, 1),
('BRG-0002', 'Prochiz Gold', '160g', 'Box', 3, 16000.00, 2500.00, 1),
('BRG-0003', 'Prochiz Spready', '160g', 'Cup', 2, 17500.00, 620000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `prod_biaya_produksi`
--

CREATE TABLE `prod_biaya_produksi` (
  `id_biaya` int(11) NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `jenis_biaya` enum('BB','TKL','BOP') NOT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `jumlah_biaya` decimal(15,2) NOT NULL,
  `tanggal_catat` date NOT NULL,
  `id_user_akuntansi` int(11) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_bom`
--

CREATE TABLE `prod_bom` (
  `id_bom` int(11) NOT NULL,
  `id_barang` varchar(10) NOT NULL,
  `versi` varchar(10) NOT NULL,
  `tanggal_berlaku` date NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prod_bom`
--

INSERT INTO `prod_bom` (`id_bom`, `id_barang`, `versi`, `tanggal_berlaku`, `status_aktif`) VALUES
(1, 'BRG-0001', '1.0', '2026-12-07', 1);

-- --------------------------------------------------------

--
-- Table structure for table `prod_detail_bom`
--

CREATE TABLE `prod_detail_bom` (
  `id_detail` int(11) NOT NULL,
  `id_bom` int(11) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_per_batch` decimal(12,3) NOT NULL,
  `satuan` varchar(10) NOT NULL
) ;

--
-- Dumping data for table `prod_detail_bom`
--

INSERT INTO `prod_detail_bom` (`id_detail`, `id_bom`, `id_bahan`, `qty_per_batch`, `satuan`) VALUES
(1, 1, 'BHN-0002', 1.000, 'Kg');

-- --------------------------------------------------------

--
-- Table structure for table `prod_detail_jam_kerja_tkl`
--

CREATE TABLE `prod_detail_jam_kerja_tkl` (
  `id_detail` int(11) NOT NULL,
  `no_jam_kerja` varchar(20) NOT NULL,
  `id_karyawan` varchar(10) NOT NULL,
  `jam_kerja` decimal(5,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_detail_permintaan_bahan`
--

CREATE TABLE `prod_detail_permintaan_bahan` (
  `id_detail` int(11) NOT NULL,
  `no_pb` varchar(20) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_diminta` decimal(12,2) NOT NULL,
  `qty_dikeluarkan` decimal(12,2) DEFAULT NULL,
  `harga_satuan` decimal(15,2) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_hpp_produksi`
--

CREATE TABLE `prod_hpp_produksi` (
  `id_hpp` int(11) NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `total_bb` decimal(15,2) NOT NULL,
  `total_tkl` decimal(15,2) NOT NULL,
  `total_bop` decimal(15,2) NOT NULL,
  `total_hpp` decimal(15,2) NOT NULL,
  `qty_jadi` int(11) NOT NULL,
  `hpp_per_unit` decimal(15,2) NOT NULL,
  `tanggal_hitung` date NOT NULL,
  `status_persediaan` enum('Belum Dipindah','Sudah Dipindah') NOT NULL DEFAULT 'Belum Dipindah',
  `id_user_akuntansi` int(11) NOT NULL,
  `no_jurnal` varchar(20) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_jam_kerja_tkl`
--

CREATE TABLE `prod_jam_kerja_tkl` (
  `no_jam_kerja` varchar(20) NOT NULL COMMENT 'Format JK-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `status_integrasi` enum('Tersedia','Dikoreksi') NOT NULL DEFAULT 'Tersedia',
  `id_user_produksi` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prod_mutasi_stok`
--

CREATE TABLE `prod_mutasi_stok` (
  `id_mutasi` int(11) NOT NULL,
  `tanggal` datetime DEFAULT NULL,
  `jenis_item` enum('Bahan','Barang Jadi') NOT NULL,
  `id_item` varchar(10) DEFAULT NULL,
  `jenis_mutasi` enum('Masuk','Keluar') NOT NULL,
  `qty` decimal(12,2) NOT NULL,
  `no_referensi` varchar(20) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `nilai_mutasi` decimal(15,2) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_notifikasi`
--

CREATE TABLE `prod_notifikasi` (
  `id_notifikasi` bigint(20) NOT NULL,
  `id_user_penerima` int(11) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `pesan` varchar(500) NOT NULL,
  `jenis` enum('Info','Berhasil','Peringatan','Gagal') NOT NULL DEFAULT 'Info',
  `no_referensi` varchar(20) DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prod_pemeriksaan_mutu`
--

CREATE TABLE `prod_pemeriksaan_mutu` (
  `id_pemeriksaan` int(11) NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `tanggal_periksa` date NOT NULL,
  `hasil` enum('Sesuai','Tidak Sesuai') NOT NULL,
  `qty_lolos` int(11) NOT NULL DEFAULT 0,
  `qty_tidak_lolos` int(11) NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `id_user_qc` int(11) NOT NULL COMMENT 'Staff QC'
) ;

--
-- Triggers `prod_pemeriksaan_mutu`
--
DELIMITER $$
CREATE TRIGGER `prod_trg_pm_ai` AFTER INSERT ON `prod_pemeriksaan_mutu` FOR EACH ROW BEGIN
  IF NEW.hasil = 'Tidak Sesuai' THEN
    UPDATE perintah_produksi
    SET status_produksi = 'Produksi Ulang'
    WHERE no_perintah = NEW.no_perintah
      AND status_produksi IN ('Berjalan','Pemeriksaan Mutu');
  ELSEIF NEW.hasil = 'Sesuai' THEN
    UPDATE perintah_produksi
    SET status_produksi = 'Pemeriksaan Mutu'
    WHERE no_perintah = NEW.no_perintah
      AND status_produksi = 'Berjalan';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prod_trg_pm_bi` BEFORE INSERT ON `prod_pemeriksaan_mutu` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(30);
  SELECT status_produksi INTO v_status
  FROM perintah_produksi WHERE no_perintah = NEW.no_perintah;

  IF v_status <> 'Berjalan' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Pemeriksaan mutu hanya dapat dicatat saat produksi berstatus Berjalan';
  END IF;
  IF NEW.qty_lolos + NEW.qty_tidak_lolos <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jumlah hasil pemeriksaan harus lebih dari nol';
  END IF;
  IF NEW.hasil = 'Sesuai' AND NEW.qty_lolos <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Hasil Sesuai harus memiliki jumlah produk lolos lebih dari nol';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_penerimaan_barang_jadi`
--

CREATE TABLE `prod_penerimaan_barang_jadi` (
  `no_pbj` varchar(20) NOT NULL COMMENT 'Format PBJ-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `id_barang` varchar(10) NOT NULL,
  `qty_diterima` int(11) NOT NULL,
  `no_batch` varchar(30) DEFAULT NULL,
  `tgl_kedaluwarsa` date DEFAULT NULL,
  `id_user_gudang` int(11) NOT NULL COMMENT 'Staff Gudang',
  `status_persetujuan` enum('Belum Diajukan','Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Belum Diajukan',
  `id_user_penyetuju` int(11) DEFAULT NULL COMMENT 'Manajer Produksi',
  `tgl_persetujuan` datetime DEFAULT NULL,
  `catatan_persetujuan` varchar(255) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_pengguna`
--

CREATE TABLE `prod_pengguna` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `peran` varchar(50) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prod_pengguna`
--

INSERT INTO `prod_pengguna` (`id_user`, `nama_lengkap`, `username`, `password`, `peran`, `status_aktif`) VALUES
(1, 'Soekarno Hatta', 'produksi', '123', 'Staff Produksi', 1),
(2, 'Soeharto', 'gudang', '123', 'Staff Gudang', 1),
(3, 'Bahrudin', 'qc', '123', 'Staff QC', 1),
(4, 'Joko Widodo', 'manajer', '123', 'Manajer Produksi', 1),
(5, 'Prabowo', 'akutansi', '123', 'Staff Akuntansi', 1);

-- --------------------------------------------------------

--
-- Table structure for table `prod_perintah_produksi`
--

CREATE TABLE `prod_perintah_produksi` (
  `no_perintah` varchar(20) NOT NULL COMMENT 'Format PRD-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `id_barang` varchar(10) NOT NULL,
  `id_bom` int(11) NOT NULL,
  `qty_rencana` int(11) NOT NULL,
  `tgl_mulai` date DEFAULT NULL,
  `tgl_selesai_rencana` date DEFAULT NULL,
  `status_produksi` enum('Direncanakan','Berjalan','Pemeriksaan Mutu','Produksi Ulang','Disetujui','Selesai') NOT NULL DEFAULT 'Direncanakan',
  `id_user_produksi` int(11) NOT NULL COMMENT 'Staff Produksi',
  `id_user_penyetuju` int(11) DEFAULT NULL COMMENT 'Manajer Produksi',
  `status_persetujuan` enum('Belum Diajukan','Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Belum Diajukan',
  `tgl_persetujuan` datetime DEFAULT NULL,
  `catatan_persetujuan` varchar(255) DEFAULT NULL
) ;

--
-- Triggers `prod_perintah_produksi`
--
DELIMITER $$
CREATE TRIGGER `prod_trg_pp_bu` BEFORE UPDATE ON `prod_perintah_produksi` FOR EACH ROW BEGIN
  IF OLD.status_persetujuan <> 'Disetujui' AND NEW.status_persetujuan = 'Disetujui' THEN
    IF OLD.status_produksi <> 'Pemeriksaan Mutu' THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Perintah produksi hanya dapat disetujui setelah melewati Pemeriksaan Mutu';
    END IF;
    SET NEW.status_produksi = 'Disetujui';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `prod_permintaan_bahan`
--

CREATE TABLE `prod_permintaan_bahan` (
  `no_pb` varchar(20) NOT NULL COMMENT 'Format PB-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `status_pb` enum('Diajukan','Dikeluarkan','Ditolak') NOT NULL DEFAULT 'Diajukan',
  `id_user_produksi` int(11) NOT NULL COMMENT 'Pemohon',
  `id_user_gudang` int(11) DEFAULT NULL COMMENT 'Staff Gudang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prod_tarif_pembebanan`
--

CREATE TABLE `prod_tarif_pembebanan` (
  `id_tarif` int(11) NOT NULL,
  `jenis` enum('TKL','BOP') NOT NULL,
  `dasar_pembebanan` varchar(30) DEFAULT NULL,
  `tarif` decimal(15,2) NOT NULL,
  `berlaku_mulai` date NOT NULL
) ;

--
-- Dumping data for table `prod_tarif_pembebanan`
--

INSERT INTO `prod_tarif_pembebanan` (`id_tarif`, `jenis`, `dasar_pembebanan`, `tarif`, `berlaku_mulai`) VALUES
(1, 'TKL', 'Jam Kerja Langsung', 25000.00, '2026-01-01'),
(2, 'BOP', 'Jam Kerja Langsung', 15000.00, '2026-01-01');

-- --------------------------------------------------------

--
-- Stand-in structure for view `prod_v_antrean_persetujuan`
-- (See below for the actual view)
--
CREATE TABLE `prod_v_antrean_persetujuan` (
`jenis` varchar(22)
,`no_dokumen` varchar(20)
,`tanggal` date
,`nama_produk` varchar(100)
,`qty` int(11)
,`id_pengaju` int(11)
,`status_persetujuan` varchar(14)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `prod_v_notifikasi_belum_dibaca`
-- (See below for the actual view)
--
CREATE TABLE `prod_v_notifikasi_belum_dibaca` (
`id_notifikasi` bigint(20)
,`id_user_penerima` int(11)
,`judul` varchar(120)
,`pesan` varchar(500)
,`jenis` enum('Info','Berhasil','Peringatan','Gagal')
,`no_referensi` varchar(20)
,`created_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `prod_v_stok_menipis`
-- (See below for the actual view)
--
CREATE TABLE `prod_v_stok_menipis` (
`id_bahan` varchar(10)
,`nama_bahan` varchar(100)
,`satuan` varchar(10)
,`stok_saat_ini` decimal(12,2)
,`stok_minimum` decimal(12,2)
,`kekurangan` decimal(13,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `prod_v_total_jam_kerja_perintah`
-- (See below for the actual view)
--
CREATE TABLE `prod_v_total_jam_kerja_perintah` (
`no_perintah` varchar(20)
,`jumlah_karyawan` bigint(21)
,`total_jam_kerja` decimal(27,2)
);

-- --------------------------------------------------------

--
-- Structure for view `prod_v_antrean_persetujuan`
--
DROP TABLE IF EXISTS `prod_v_antrean_persetujuan`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `prod_v_antrean_persetujuan`  AS SELECT 'Perintah Produksi' AS `jenis`, `p`.`no_perintah` AS `no_dokumen`, `p`.`tanggal` AS `tanggal`, `b`.`nama_produk` AS `nama_produk`, `p`.`qty_rencana` AS `qty`, `p`.`id_user_produksi` AS `id_pengaju`, `p`.`status_persetujuan` AS `status_persetujuan` FROM (`prod_perintah_produksi` `p` join `prod_barang_jadi` `b` on(`b`.`id_barang` = `p`.`id_barang`)) WHERE `p`.`status_persetujuan` = 'Menunggu'union all select 'Penerimaan Barang Jadi' AS `Penerimaan Barang Jadi`,`r`.`no_pbj` AS `no_pbj`,`r`.`tanggal` AS `tanggal`,`b`.`nama_produk` AS `nama_produk`,`r`.`qty_diterima` AS `qty_diterima`,`r`.`id_user_gudang` AS `id_user_gudang`,`r`.`status_persetujuan` AS `status_persetujuan` from (`prod_penerimaan_barang_jadi` `r` join `prod_barang_jadi` `b` on(`b`.`id_barang` = `r`.`id_barang`)) where `r`.`status_persetujuan` = 'Menunggu'  ;

-- --------------------------------------------------------

--
-- Structure for view `prod_v_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `prod_v_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `prod_v_notifikasi_belum_dibaca`  AS SELECT `prod_notifikasi`.`id_notifikasi` AS `id_notifikasi`, `prod_notifikasi`.`id_user_penerima` AS `id_user_penerima`, `prod_notifikasi`.`judul` AS `judul`, `prod_notifikasi`.`pesan` AS `pesan`, `prod_notifikasi`.`jenis` AS `jenis`, `prod_notifikasi`.`no_referensi` AS `no_referensi`, `prod_notifikasi`.`created_at` AS `created_at` FROM `prod_notifikasi` WHERE `prod_notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `prod_v_stok_menipis`
--
DROP TABLE IF EXISTS `prod_v_stok_menipis`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `prod_v_stok_menipis`  AS SELECT `prod_bahan_baku`.`id_bahan` AS `id_bahan`, `prod_bahan_baku`.`nama_bahan` AS `nama_bahan`, `prod_bahan_baku`.`satuan` AS `satuan`, `prod_bahan_baku`.`stok_saat_ini` AS `stok_saat_ini`, `prod_bahan_baku`.`stok_minimum` AS `stok_minimum`, `prod_bahan_baku`.`stok_minimum`- `prod_bahan_baku`.`stok_saat_ini` AS `kekurangan` FROM `prod_bahan_baku` WHERE `prod_bahan_baku`.`status_aktif` = 1 AND `prod_bahan_baku`.`stok_saat_ini` < `prod_bahan_baku`.`stok_minimum` ;

-- --------------------------------------------------------

--
-- Structure for view `prod_v_total_jam_kerja_perintah`
--
DROP TABLE IF EXISTS `prod_v_total_jam_kerja_perintah`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `prod_v_total_jam_kerja_perintah`  AS SELECT `h`.`no_perintah` AS `no_perintah`, count(distinct `d`.`id_karyawan`) AS `jumlah_karyawan`, sum(`d`.`jam_kerja`) AS `total_jam_kerja` FROM (`prod_jam_kerja_tkl` `h` join `prod_detail_jam_kerja_tkl` `d` on(`d`.`no_jam_kerja` = `h`.`no_jam_kerja`)) WHERE `h`.`status_integrasi` = 'Tersedia' GROUP BY `h`.`no_perintah` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `prod_bahan_baku`
--
ALTER TABLE `prod_bahan_baku`
  ADD PRIMARY KEY (`id_bahan`);

--
-- Indexes for table `prod_barang_jadi`
--
ALTER TABLE `prod_barang_jadi`
  ADD PRIMARY KEY (`id_barang`);

--
-- Indexes for table `prod_biaya_produksi`
--
ALTER TABLE `prod_biaya_produksi`
  ADD PRIMARY KEY (`id_biaya`),
  ADD KEY `fk_biaya_produksi_no_perintah` (`no_perintah`);

--
-- Indexes for table `prod_bom`
--
ALTER TABLE `prod_bom`
  ADD PRIMARY KEY (`id_bom`),
  ADD UNIQUE KEY `uq_bom_barang_versi` (`id_barang`,`versi`),
  ADD UNIQUE KEY `uq_bom_id_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `prod_detail_bom`
--
ALTER TABLE `prod_detail_bom`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dbom_bahan` (`id_bom`,`id_bahan`),
  ADD KEY `fk_detail_bom_id_bahan` (`id_bahan`);

--
-- Indexes for table `prod_detail_jam_kerja_tkl`
--
ALTER TABLE `prod_detail_jam_kerja_tkl`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_jk_karyawan` (`no_jam_kerja`,`id_karyawan`);

--
-- Indexes for table `prod_detail_permintaan_bahan`
--
ALTER TABLE `prod_detail_permintaan_bahan`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dpb_bahan` (`no_pb`,`id_bahan`),
  ADD KEY `fk_detail_permintaan_bahan_id_bahan` (`id_bahan`);

--
-- Indexes for table `prod_hpp_produksi`
--
ALTER TABLE `prod_hpp_produksi`
  ADD PRIMARY KEY (`id_hpp`),
  ADD UNIQUE KEY `uq_hpp_perintah` (`no_perintah`);

--
-- Indexes for table `prod_jam_kerja_tkl`
--
ALTER TABLE `prod_jam_kerja_tkl`
  ADD PRIMARY KEY (`no_jam_kerja`),
  ADD KEY `idx_jk_perintah` (`no_perintah`);

--
-- Indexes for table `prod_mutasi_stok`
--
ALTER TABLE `prod_mutasi_stok`
  ADD PRIMARY KEY (`id_mutasi`);

--
-- Indexes for table `prod_notifikasi`
--
ALTER TABLE `prod_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `prod_pemeriksaan_mutu`
--
ALTER TABLE `prod_pemeriksaan_mutu`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD KEY `fk_pemeriksaan_mutu_no_perintah` (`no_perintah`);

--
-- Indexes for table `prod_penerimaan_barang_jadi`
--
ALTER TABLE `prod_penerimaan_barang_jadi`
  ADD PRIMARY KEY (`no_pbj`),
  ADD KEY `fk_penerimaan_barang_jadi_no_perintah` (`no_perintah`),
  ADD KEY `fk_penerimaan_barang_jadi_id_barang` (`id_barang`);

--
-- Indexes for table `prod_pengguna`
--
ALTER TABLE `prod_pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `prod_perintah_produksi`
--
ALTER TABLE `prod_perintah_produksi`
  ADD PRIMARY KEY (`no_perintah`),
  ADD KEY `fk_perintah_produksi_id_barang` (`id_barang`),
  ADD KEY `fk_pp_bom_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `prod_permintaan_bahan`
--
ALTER TABLE `prod_permintaan_bahan`
  ADD PRIMARY KEY (`no_pb`),
  ADD KEY `fk_permintaan_bahan_no_perintah` (`no_perintah`);

--
-- Indexes for table `prod_tarif_pembebanan`
--
ALTER TABLE `prod_tarif_pembebanan`
  ADD PRIMARY KEY (`id_tarif`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `prod_biaya_produksi`
--
ALTER TABLE `prod_biaya_produksi`
  MODIFY `id_biaya` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_bom`
--
ALTER TABLE `prod_bom`
  MODIFY `id_bom` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `prod_detail_bom`
--
ALTER TABLE `prod_detail_bom`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_detail_jam_kerja_tkl`
--
ALTER TABLE `prod_detail_jam_kerja_tkl`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_detail_permintaan_bahan`
--
ALTER TABLE `prod_detail_permintaan_bahan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_hpp_produksi`
--
ALTER TABLE `prod_hpp_produksi`
  MODIFY `id_hpp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_mutasi_stok`
--
ALTER TABLE `prod_mutasi_stok`
  MODIFY `id_mutasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_notifikasi`
--
ALTER TABLE `prod_notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_pemeriksaan_mutu`
--
ALTER TABLE `prod_pemeriksaan_mutu`
  MODIFY `id_pemeriksaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prod_pengguna`
--
ALTER TABLE `prod_pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `prod_tarif_pembebanan`
--
ALTER TABLE `prod_tarif_pembebanan`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `prod_biaya_produksi`
--
ALTER TABLE `prod_biaya_produksi`
  ADD CONSTRAINT `prod_fk_biaya_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `prod_bom`
--
ALTER TABLE `prod_bom`
  ADD CONSTRAINT `prod_fk_bom_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `prod_barang_jadi` (`id_barang`);

--
-- Constraints for table `prod_detail_bom`
--
ALTER TABLE `prod_detail_bom`
  ADD CONSTRAINT `prod_fk_detail_bom_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `prod_bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `prod_fk_detail_bom_id_bom` FOREIGN KEY (`id_bom`) REFERENCES `prod_bom` (`id_bom`);

--
-- Constraints for table `prod_detail_jam_kerja_tkl`
--
ALTER TABLE `prod_detail_jam_kerja_tkl`
  ADD CONSTRAINT `prod_fk_detail_jam_kerja_tkl_no_jam_kerja` FOREIGN KEY (`no_jam_kerja`) REFERENCES `prod_jam_kerja_tkl` (`no_jam_kerja`);

--
-- Constraints for table `prod_detail_permintaan_bahan`
--
ALTER TABLE `prod_detail_permintaan_bahan`
  ADD CONSTRAINT `prod_fk_detail_permintaan_bahan_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `prod_bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `prod_fk_detail_permintaan_bahan_no_pb` FOREIGN KEY (`no_pb`) REFERENCES `prod_permintaan_bahan` (`no_pb`);

--
-- Constraints for table `prod_hpp_produksi`
--
ALTER TABLE `prod_hpp_produksi`
  ADD CONSTRAINT `prod_fk_hpp_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `prod_jam_kerja_tkl`
--
ALTER TABLE `prod_jam_kerja_tkl`
  ADD CONSTRAINT `prod_fk_jam_kerja_tkl_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `prod_pemeriksaan_mutu`
--
ALTER TABLE `prod_pemeriksaan_mutu`
  ADD CONSTRAINT `prod_fk_pemeriksaan_mutu_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `prod_penerimaan_barang_jadi`
--
ALTER TABLE `prod_penerimaan_barang_jadi`
  ADD CONSTRAINT `prod_fk_penerimaan_barang_jadi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `prod_barang_jadi` (`id_barang`),
  ADD CONSTRAINT `prod_fk_penerimaan_barang_jadi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `prod_perintah_produksi`
--
ALTER TABLE `prod_perintah_produksi`
  ADD CONSTRAINT `prod_fk_perintah_produksi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `prod_barang_jadi` (`id_barang`),
  ADD CONSTRAINT `prod_fk_pp_bom_barang` FOREIGN KEY (`id_bom`,`id_barang`) REFERENCES `prod_bom` (`id_bom`, `id_barang`);

--
-- Constraints for table `prod_permintaan_bahan`
--
ALTER TABLE `prod_permintaan_bahan`
  ADD CONSTRAINT `prod_fk_permintaan_bahan_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `prod_perintah_produksi` (`no_perintah`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- ===== Modul peng dari sia_mbr_pengeluaran_produksi.sql =====
-- SIA MBR - MySQL 8.0+
-- Basis: modul pada desain SIA MBR (Master Data, Siklus Pengeluaran, Siklus Produksi)
-- Jalankan: mysql -u root -p < sia_mbr.sql

CREATE TABLE peng_roles (
  role_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE peng_employees (
  employee_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(30) NOT NULL UNIQUE,
  employee_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30), email VARCHAR(120), position_name VARCHAR(80),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE peng_users (
  user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED UNIQUE,
  role_id BIGINT UNSIGNED NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  last_login DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT peng_fk_users_employee FOREIGN KEY (employee_id) REFERENCES peng_employees(employee_id),
  CONSTRAINT peng_fk_users_role FOREIGN KEY (role_id) REFERENCES peng_roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE peng_customers (
  customer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30), email VARCHAR(120), address TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE peng_suppliers (
  supplier_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_code VARCHAR(30) NOT NULL UNIQUE,
  supplier_name VARCHAR(120) NOT NULL,
  contact_person VARCHAR(120), phone VARCHAR(30), email VARCHAR(120), address TEXT,
  bank_name VARCHAR(100), bank_account_no VARCHAR(60), bank_account_name VARCHAR(120),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE peng_items (
  item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_code VARCHAR(30) NOT NULL UNIQUE,
  item_name VARCHAR(120) NOT NULL,
  item_type ENUM('BAHAN_BAKU','BARANG_JADI','PENOLONG','LAINNYA') NOT NULL,
  unit VARCHAR(20) NOT NULL,
  standard_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(18,2) NOT NULL DEFAULT 0,
  min_stock DECIMAL(18,3) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE peng_chart_of_accounts (
  account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_code VARCHAR(30) NOT NULL UNIQUE,
  account_name VARCHAR(120) NOT NULL,
  account_type ENUM('ASET','LIABILITAS','EKUITAS','PENDAPATAN','BEBAN') NOT NULL,
  normal_balance ENUM('DEBIT','KREDIT') NOT NULL,
  parent_account_id BIGINT UNSIGNED,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT peng_fk_coa_parent FOREIGN KEY (parent_account_id) REFERENCES peng_chart_of_accounts(account_id)
) ENGINE=InnoDB;

CREATE TABLE peng_bank_accounts (
  bank_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_name VARCHAR(100) NOT NULL,
  bank_name VARCHAR(100) NOT NULL,
  account_number VARCHAR(60) NOT NULL UNIQUE,
  account_holder VARCHAR(120) NOT NULL,
  coa_account_id BIGINT UNSIGNED,
  current_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT peng_fk_bank_coa FOREIGN KEY (coa_account_id) REFERENCES peng_chart_of_accounts(account_id)
) ENGINE=InnoDB;

-- Siklus Pengeluaran
CREATE TABLE peng_purchase_requisitions (
  pr_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_number VARCHAR(40) NOT NULL UNIQUE,
  request_date DATE NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  department VARCHAR(80), purpose TEXT,
  status ENUM('DRAFT','DIAJUKAN','DISETUJUI','DITOLAK','DIPROSES','SELESAI') NOT NULL DEFAULT 'DRAFT',
  approved_by BIGINT UNSIGNED,
  approved_at DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (requested_by) REFERENCES peng_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_purchase_requisition_details (
  pr_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  needed_date DATE,
  notes VARCHAR(255),
  FOREIGN KEY (pr_id) REFERENCES peng_purchase_requisitions(pr_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES peng_items(item_id),
  CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE peng_purchase_orders (
  po_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_number VARCHAR(40) NOT NULL UNIQUE,
  pr_id BIGINT UNSIGNED,
  supplier_id BIGINT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  expected_date DATE,
  status ENUM('DRAFT','MENUNGGU_APPROVAL','DISETUJUI','DIKIRIM','SEBAGIAN_DITERIMA','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'DRAFT',
  subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED,
  approved_at DATETIME,
  notes TEXT,
  FOREIGN KEY (pr_id) REFERENCES peng_purchase_requisitions(pr_id),
  FOREIGN KEY (supplier_id) REFERENCES peng_suppliers(supplier_id),
  FOREIGN KEY (created_by) REFERENCES peng_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_purchase_order_details (
  po_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  received_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (po_id) REFERENCES peng_purchase_orders(po_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES peng_items(item_id),
  CHECK (quantity > 0), CHECK (unit_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE peng_goods_receipts (
  receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_number VARCHAR(40) NOT NULL UNIQUE,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_date DATE NOT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  delivery_note_no VARCHAR(60),
  status ENUM('DRAFT','MENUNGGU_QC','DITERIMA','DITERIMA_SEBAGIAN','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  notes TEXT,
  FOREIGN KEY (po_id) REFERENCES peng_purchase_orders(po_id),
  FOREIGN KEY (received_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_goods_receipt_details (
  receipt_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity_received DECIMAL(18,3) NOT NULL,
  quantity_accepted DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_rejected DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (receipt_id) REFERENCES peng_goods_receipts(receipt_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES peng_purchase_order_details(po_detail_id),
  CHECK (quantity_received >= 0), CHECK (quantity_accepted >= 0), CHECK (quantity_rejected >= 0)
) ENGINE=InnoDB;

CREATE TABLE peng_quality_inspections (
  inspection_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_detail_id BIGINT UNSIGNED NOT NULL,
  inspection_date DATETIME NOT NULL,
  inspected_by BIGINT UNSIGNED NOT NULL,
  result ENUM('LOLOS','GAGAL','LOLOS_SEBAGIAN') NOT NULL,
  accepted_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  rejected_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (receipt_detail_id) REFERENCES peng_goods_receipt_details(receipt_detail_id) ON DELETE CASCADE,
  FOREIGN KEY (inspected_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_supplier_invoices (
  invoice_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(40) NOT NULL UNIQUE,
  supplier_invoice_no VARCHAR(60) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  po_id BIGINT UNSIGNED NOT NULL,
  invoice_date DATE NOT NULL,
  due_date DATE NOT NULL,
  subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  outstanding_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  status ENUM('DRAFT','MENUNGGU_MATCHING','TERVERIFIKASI','SEBAGIAN_DIBAYAR','LUNAS','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  FOREIGN KEY (supplier_id) REFERENCES peng_suppliers(supplier_id),
  FOREIGN KEY (po_id) REFERENCES peng_purchase_orders(po_id),
  FOREIGN KEY (created_by) REFERENCES peng_employees(employee_id),
  UNIQUE KEY uq_supplier_invoice (supplier_id, supplier_invoice_no)
) ENGINE=InnoDB;

CREATE TABLE peng_invoice_details (
  invoice_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES peng_supplier_invoices(invoice_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES peng_purchase_order_details(po_detail_id)
) ENGINE=InnoDB;

CREATE TABLE peng_three_way_matchings (
  matching_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_id BIGINT UNSIGNED NOT NULL,
  matched_by BIGINT UNSIGNED NOT NULL,
  matched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  result ENUM('COCOK','TIDAK_COCOK','PERLU_REVIEW') NOT NULL,
  difference_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (invoice_id) REFERENCES peng_supplier_invoices(invoice_id),
  FOREIGN KEY (po_id) REFERENCES peng_purchase_orders(po_id),
  FOREIGN KEY (receipt_id) REFERENCES peng_goods_receipts(receipt_id),
  FOREIGN KEY (matched_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_payable_payments (
  payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  invoice_id BIGINT UNSIGNED NOT NULL,
  bank_account_id BIGINT UNSIGNED NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  payment_method ENUM('TRANSFER','TUNAI','GIRO','LAINNYA') NOT NULL,
  reference_no VARCHAR(80), status ENUM('DRAFT','MENUNGGU_APPROVAL','DISETUJUI','DIBAYAR','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES peng_supplier_invoices(invoice_id),
  FOREIGN KEY (bank_account_id) REFERENCES peng_bank_accounts(bank_account_id),
  FOREIGN KEY (created_by) REFERENCES peng_employees(employee_id),
  CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE peng_payment_approvals (
  approval_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  approver_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  decision_at DATETIME,
  notes TEXT,
  FOREIGN KEY (payment_id) REFERENCES peng_payable_payments(payment_id) ON DELETE CASCADE,
  FOREIGN KEY (approver_id) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

-- Siklus Produksi
CREATE TABLE peng_products (
  product_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL UNIQUE,
  product_description TEXT,
  FOREIGN KEY (item_id) REFERENCES peng_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE peng_bills_of_materials (
  bom_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  version_no VARCHAR(20) NOT NULL DEFAULT '1',
  effective_date DATE NOT NULL,
  status ENUM('DRAFT','AKTIF','NONAKTIF') NOT NULL DEFAULT 'DRAFT',
  output_quantity DECIMAL(18,3) NOT NULL DEFAULT 1,
  notes TEXT,
  FOREIGN KEY (product_id) REFERENCES peng_products(product_id),
  UNIQUE KEY uq_bom_version (product_id, version_no)
) ENGINE=InnoDB;

CREATE TABLE peng_bom_details (
  bom_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bom_id BIGINT UNSIGNED NOT NULL,
  material_item_id BIGINT UNSIGNED NOT NULL,
  quantity_required DECIMAL(18,3) NOT NULL,
  scrap_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (bom_id) REFERENCES peng_bills_of_materials(bom_id) ON DELETE CASCADE,
  FOREIGN KEY (material_item_id) REFERENCES peng_items(item_id),
  CHECK (quantity_required > 0)
) ENGINE=InnoDB;

CREATE TABLE peng_production_orders (
  production_order_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  production_number VARCHAR(40) NOT NULL UNIQUE,
  product_id BIGINT UNSIGNED NOT NULL,
  bom_id BIGINT UNSIGNED NOT NULL,
  planned_quantity DECIMAL(18,3) NOT NULL,
  produced_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  start_date DATE, target_date DATE, finish_date DATE,
  status ENUM('DRAFT','DIRencanakan','BERJALAN','QC','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  notes TEXT,
  FOREIGN KEY (product_id) REFERENCES peng_products(product_id),
  FOREIGN KEY (bom_id) REFERENCES peng_bills_of_materials(bom_id),
  FOREIGN KEY (created_by) REFERENCES peng_employees(employee_id),
  CHECK (planned_quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE peng_material_requests (
  material_request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_number VARCHAR(40) NOT NULL UNIQUE,
  production_order_id BIGINT UNSIGNED NOT NULL,
  request_date DATE NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  status ENUM('DRAFT','DIAJUKAN','DISETUJUI','DIPENUHI','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  approved_by BIGINT UNSIGNED,
  FOREIGN KEY (production_order_id) REFERENCES peng_production_orders(production_order_id),
  FOREIGN KEY (requested_by) REFERENCES peng_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_material_request_details (
  material_request_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  material_request_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity_requested DECIMAL(18,3) NOT NULL,
  quantity_issued DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (material_request_id) REFERENCES peng_material_requests(material_request_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES peng_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE peng_material_issues (
  material_issue_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  issue_number VARCHAR(40) NOT NULL UNIQUE,
  material_request_id BIGINT UNSIGNED NOT NULL,
  issue_date DATE NOT NULL,
  issued_by BIGINT UNSIGNED NOT NULL,
  notes TEXT,
  FOREIGN KEY (material_request_id) REFERENCES peng_material_requests(material_request_id),
  FOREIGN KEY (issued_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_material_issue_details (
  material_issue_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  material_issue_id BIGINT UNSIGNED NOT NULL,
  material_request_detail_id BIGINT UNSIGNED NOT NULL,
  quantity_issued DECIMAL(18,3) NOT NULL,
  unit_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (material_issue_id) REFERENCES peng_material_issues(material_issue_id) ON DELETE CASCADE,
  FOREIGN KEY (material_request_detail_id) REFERENCES peng_material_request_details(material_request_detail_id)
) ENGINE=InnoDB;

CREATE TABLE peng_production_quality_checks (
  production_qc_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  production_order_id BIGINT UNSIGNED NOT NULL,
  inspection_date DATETIME NOT NULL,
  inspected_by BIGINT UNSIGNED NOT NULL,
  quantity_checked DECIMAL(18,3) NOT NULL,
  quantity_passed DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_failed DECIMAL(18,3) NOT NULL DEFAULT 0,
  result ENUM('LOLOS','GAGAL','LOLOS_SEBAGIAN') NOT NULL,
  notes TEXT,
  FOREIGN KEY (production_order_id) REFERENCES peng_production_orders(production_order_id),
  FOREIGN KEY (inspected_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_finished_goods_receipts (
  finished_receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  finished_receipt_number VARCHAR(40) NOT NULL UNIQUE,
  production_order_id BIGINT UNSIGNED NOT NULL,
  receipt_date DATE NOT NULL,
  quantity_received DECIMAL(18,3) NOT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  notes TEXT,
  FOREIGN KEY (production_order_id) REFERENCES peng_production_orders(production_order_id),
  FOREIGN KEY (received_by) REFERENCES peng_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE peng_production_costs (
  production_cost_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  production_order_id BIGINT UNSIGNED NOT NULL,
  cost_date DATE NOT NULL,
  cost_type ENUM('BAHAN_BAKU','TENAGA_KERJA','OVERHEAD') NOT NULL,
  description VARCHAR(255),
  amount DECIMAL(18,2) NOT NULL,
  account_id BIGINT UNSIGNED,
  FOREIGN KEY (production_order_id) REFERENCES peng_production_orders(production_order_id),
  FOREIGN KEY (account_id) REFERENCES peng_chart_of_accounts(account_id)
) ENGINE=InnoDB;

CREATE TABLE peng_inventory_movements (
  movement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  movement_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  movement_type ENUM('SALDO_AWAL','PENERIMAAN_PEMBELIAN','PENGELUARAN_PRODUKSI','PENERIMAAN_PRODUKSI','PENYESUAIAN') NOT NULL,
  reference_type VARCHAR(40) NOT NULL,
  reference_id BIGINT UNSIGNED NOT NULL,
  quantity_in DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_out DECIMAL(18,3) NOT NULL DEFAULT 0,
  unit_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED,
  FOREIGN KEY (item_id) REFERENCES peng_items(item_id),
  FOREIGN KEY (created_by) REFERENCES peng_employees(employee_id),
  CHECK (quantity_in >= 0), CHECK (quantity_out >= 0)
) ENGINE=InnoDB;

-- Seed role awal (akun pengguna dibuat melalui proses administrasi; password wajib di-hash aplikasi)
INSERT IGNORE INTO roles(role_name, description) VALUES
('ADMIN_MASTER_DATA','Mengelola data referensi'),
('STAFF_KASIR','Mengelola transaksi pembayaran'),
('STAFF_AKUNTANSI','Mengelola transaksi akuntansi, pembelian, dan produksi');


-- ===== Modul terima dari sia_mbr_pendapatan.sql =====
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 02:20 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sia_mbr_pendapatan`
--

-- --------------------------------------------------------

--
-- Table structure for table `terima_alokasi_penerimaan`
--

CREATE TABLE `terima_alokasi_penerimaan` (
  `id_alokasi` int(11) NOT NULL,
  `no_bukti` varchar(20) NOT NULL,
  `no_invoice` varchar(20) NOT NULL,
  `jumlah_alokasi` decimal(15,2) NOT NULL CHECK (`jumlah_alokasi` > 0),
  `dialokasi_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `terima_alokasi_penerimaan`
--
DELIMITER $$
CREATE TRIGGER `terima_ai_alokasi` AFTER INSERT ON `terima_alokasi_penerimaan` FOR EACH ROW BEGIN
  DECLARE total_inv DECIMAL(15,2);
  DECLARE nilai_inv DECIMAL(15,2);
  DECLARE total_bkm DECIMAL(15,2);
  DECLARE jumlah_bkm DECIMAL(15,2);

  SELECT COALESCE(SUM(jumlah_alokasi),0) INTO total_inv
    FROM alokasi_penerimaan WHERE no_invoice = NEW.no_invoice;
  SELECT nilai INTO nilai_inv FROM invoice WHERE no_invoice = NEW.no_invoice;
  UPDATE invoice
     SET status_bayar = IF(total_inv >= nilai_inv, 'Lunas', 'Sebagian dibayar')
   WHERE no_invoice = NEW.no_invoice;

  SELECT COALESCE(SUM(jumlah_alokasi),0) INTO total_bkm
    FROM alokasi_penerimaan WHERE no_bukti = NEW.no_bukti;
  SELECT jumlah INTO jumlah_bkm FROM penerimaan_kas WHERE no_bukti = NEW.no_bukti;
  IF total_bkm >= jumlah_bkm THEN
    UPDATE penerimaan_kas SET status_alokasi = 'Dialokasikan' WHERE no_bukti = NEW.no_bukti;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `terima_bi_alokasi` BEFORE INSERT ON `terima_alokasi_penerimaan` FOR EACH ROW BEGIN
  DECLARE sudah_inv DECIMAL(15,2);
  DECLARE nilai_inv DECIMAL(15,2);
  DECLARE sudah_bkm DECIMAL(15,2);
  DECLARE jumlah_bkm DECIMAL(15,2);

  SELECT COALESCE(SUM(jumlah_alokasi),0) INTO sudah_inv
    FROM alokasi_penerimaan WHERE no_invoice = NEW.no_invoice;
  SELECT nilai INTO nilai_inv FROM invoice WHERE no_invoice = NEW.no_invoice;
  IF sudah_inv + NEW.jumlah_alokasi > nilai_inv THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Alokasi melebihi sisa piutang';
  END IF;

  SELECT COALESCE(SUM(jumlah_alokasi),0) INTO sudah_bkm
    FROM alokasi_penerimaan WHERE no_bukti = NEW.no_bukti;
  SELECT jumlah INTO jumlah_bkm FROM penerimaan_kas WHERE no_bukti = NEW.no_bukti;
  IF sudah_bkm + NEW.jumlah_alokasi > jumlah_bkm THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Alokasi melebihi jumlah penerimaan';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `terima_barang`
--

CREATE TABLE `terima_barang` (
  `kode_barang` varchar(10) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `satuan` varchar(10) NOT NULL DEFAULT 'kg',
  `harga_standar` decimal(15,2) NOT NULL,
  `stok` decimal(12,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terima_barang`
--

INSERT INTO `terima_barang` (`kode_barang`, `nama_barang`, `satuan`, `harga_standar`, `stok`) VALUES
('BRG-001', 'Prochiz Cheddar', 'kg', 30000.00, 25000.000),
('BRG-002', 'Prochiz Mozzarella', 'kg', 32500.00, 8000.000),
('BRG-003', 'Prochiz Cream Cheese', 'kg', 32000.00, 90.000),
('BRG-004', 'Prochiz Processed', 'kg', 33000.00, 5000.000);

-- --------------------------------------------------------

--
-- Table structure for table `terima_diskon_penjualan`
--

CREATE TABLE `terima_diskon_penjualan` (
  `kode_diskon` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `diajukan_oleh` int(11) NOT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_invoice`
--

CREATE TABLE `terima_invoice` (
  `no_invoice` varchar(20) NOT NULL,
  `no_sj` varchar(20) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  `diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `jatuh_tempo` date NOT NULL,
  `status_bayar` enum('Belum dibayar','Sebagian dibayar','Lunas') NOT NULL DEFAULT 'Belum dibayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `terima_invoice`
--
DELIMITER $$
CREATE TRIGGER `terima_bi_invoice` BEFORE INSERT ON `terima_invoice` FOR EACH ROW BEGIN
  DECLARE st VARCHAR(20);
  SELECT status INTO st FROM surat_jalan WHERE no_sj = NEW.no_sj;
  IF st IS NULL OR st <> 'Diterima' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Invoice belum bisa terbit: Surat Jalan belum berstatus Diterima';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `terima_jurnal_koreksi`
--

CREATE TABLE `terima_jurnal_koreksi` (
  `no_jurnal` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `id_rekon` int(11) NOT NULL,
  `akun_debit` varchar(50) NOT NULL,
  `akun_kredit` varchar(50) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL CHECK (`jumlah` > 0),
  `alasan` varchar(200) NOT NULL,
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_laporan`
--

CREATE TABLE `terima_laporan` (
  `id_laporan` int(11) NOT NULL,
  `nomor_laporan` varchar(30) NOT NULL,
  `jenis` enum('Laporan Penjualan','Laporan Piutang & Aging','Laporan Penerimaan Kas & Rekonsiliasi') NOT NULL,
  `periode` char(7) NOT NULL,
  `kode_pelanggan` varchar(10) DEFAULT NULL,
  `disusun_oleh` int(11) NOT NULL,
  `diketahui_oleh` int(11) NOT NULL,
  `disetujui_oleh` int(11) NOT NULL,
  `tgl_cetak` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_mutasi_bank`
--

CREATE TABLE `terima_mutasi_bank` (
  `referensi_bank` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `jumlah` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_notifikasi`
--

CREATE TABLE `terima_notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `pesan` varchar(200) NOT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_pelanggan`
--

CREATE TABLE `terima_pelanggan` (
  `kode_pelanggan` varchar(10) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `pihak_berelasi` tinyint(1) NOT NULL DEFAULT 0,
  `batas_kredit` decimal(15,2) NOT NULL,
  `termin_hari` smallint(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terima_pelanggan`
--

INSERT INTO `terima_pelanggan` (`kode_pelanggan`, `nama_pelanggan`, `pihak_berelasi`, `batas_kredit`, `termin_hari`) VALUES
('C-001', 'PT Sinarniaga Sejahtera', 1, 500000000.00, 30),
('C-002', 'Toko Keju Makmur', 0, 50000000.00, 14),
('C-003', 'CV Boga Rasa', 0, 25000000.00, 14),
('C-004', 'Toko Roti Sari', 0, 20000000.00, 14);

-- --------------------------------------------------------

--
-- Table structure for table `terima_penerimaan_kas`
--

CREATE TABLE `terima_penerimaan_kas` (
  `no_bukti` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL CHECK (`jumlah` > 0),
  `referensi_bank` varchar(20) DEFAULT NULL,
  `status_alokasi` enum('Belum dialokasikan','Dialokasikan') NOT NULL DEFAULT 'Belum dialokasikan',
  `dicatat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_pengaturan`
--

CREATE TABLE `terima_pengaturan` (
  `kunci` varchar(30) NOT NULL,
  `nilai` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terima_pengaturan`
--

INSERT INTO `terima_pengaturan` (`kunci`, `nilai`) VALUES
('tanggal_acuan', '2026-11-22');

-- --------------------------------------------------------

--
-- Table structure for table `terima_pengguna`
--

CREATE TABLE `terima_pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(60) NOT NULL,
  `peran` enum('Staff Penjualan','Staff Marketing','Staff Kasir/Keuangan','Staff Akuntansi','Manajer Pemasaran & Penjualan','Manajer Keuangan & Akuntansi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terima_pengguna`
--

INSERT INTO `terima_pengguna` (`id_pengguna`, `username`, `password_hash`, `nama`, `peran`) VALUES
(1, 'staff.penjualan', 'GANTI_DENGAN_HASH', 'Staff Penjualan', 'Staff Penjualan'),
(2, 'staff.marketing', 'GANTI_DENGAN_HASH', 'Staff Marketing', 'Staff Marketing'),
(3, 'staff.kasir', 'GANTI_DENGAN_HASH', 'Staff Kasir/Keuangan', 'Staff Kasir/Keuangan'),
(4, 'staff.akuntansi', 'GANTI_DENGAN_HASH', 'Staff Akuntansi', 'Staff Akuntansi'),
(5, 'mgr.penjualan', 'GANTI_DENGAN_HASH', 'Manajer Pemasaran & Penjualan', 'Manajer Pemasaran & Penjualan'),
(6, 'mgr.keuangan', 'GANTI_DENGAN_HASH', 'Manajer Keuangan & Akuntansi', 'Manajer Keuangan & Akuntansi');

-- --------------------------------------------------------

--
-- Table structure for table `terima_persetujuan`
--

CREATE TABLE `terima_persetujuan` (
  `id_persetujuan` int(11) NOT NULL,
  `jenis` enum('Sales Order','Diskon') NOT NULL,
  `no_so` varchar(20) DEFAULT NULL,
  `kode_diskon` varchar(20) DEFAULT NULL,
  `alasan_pengajuan` varchar(200) DEFAULT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `diputuskan_oleh` int(11) DEFAULT NULL,
  `tgl_keputusan` datetime DEFAULT NULL,
  `alasan_tolak` varchar(200) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `terima_rekonsiliasi`
--

CREATE TABLE `terima_rekonsiliasi` (
  `id_rekon` int(11) NOT NULL,
  `periode` char(7) NOT NULL,
  `no_bukti` varchar(20) NOT NULL,
  `referensi_bank` varchar(20) NOT NULL,
  `jumlah_kas` decimal(15,2) NOT NULL,
  `jumlah_bank` decimal(15,2) NOT NULL,
  `selisih` decimal(15,2) GENERATED ALWAYS AS (`jumlah_bank` - `jumlah_kas`) STORED,
  `status` enum('Sesuai','Selisih','Dikoreksi') NOT NULL,
  `tanggal_rekon` date NOT NULL,
  `dijalankan_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_sales_order`
--

CREATE TABLE `terima_sales_order` (
  `no_so` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `pihak_berelasi` tinyint(1) NOT NULL DEFAULT 0,
  `catatan` varchar(200) DEFAULT NULL,
  `status` enum('Draft','Menunggu','Disetujui','Pending','Ditolak','Selesai') NOT NULL DEFAULT 'Draft',
  `total_bruto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `terima_sales_order`
--
DELIMITER $$
CREATE TRIGGER `terima_bi_sales_order` BEFORE INSERT ON `terima_sales_order` FOR EACH ROW BEGIN
  SET NEW.pihak_berelasi = (SELECT pihak_berelasi FROM pelanggan
                            WHERE kode_pelanggan = NEW.kode_pelanggan);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `terima_sales_order_detail`
--

CREATE TABLE `terima_sales_order_detail` (
  `id_detail` int(11) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `qty` decimal(12,3) NOT NULL CHECK (`qty` > 0),
  `harga_satuan` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) GENERATED ALWAYS AS (`qty` * `harga_satuan`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `terima_sales_order_detail`
--
DELIMITER $$
CREATE TRIGGER `terima_ai_so_detail` AFTER INSERT ON `terima_sales_order_detail` FOR EACH ROW BEGIN
  UPDATE sales_order
     SET total_bruto = (SELECT COALESCE(SUM(subtotal),0) FROM sales_order_detail
                        WHERE no_so = NEW.no_so)
   WHERE no_so = NEW.no_so;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `terima_surat_jalan`
--

CREATE TABLE `terima_surat_jalan` (
  `no_sj` varchar(20) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `tgl_diterima` date DEFAULT NULL,
  `status` enum('Siap kirim','Dikirim','Diterima') NOT NULL DEFAULT 'Siap kirim',
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terima_tahap_siklus`
--

CREATE TABLE `terima_tahap_siklus` (
  `kode_tahap` varchar(5) NOT NULL,
  `nama_tahap` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `terima_tahap_siklus`
--

INSERT INTO `terima_tahap_siklus` (`kode_tahap`, `nama_tahap`) VALUES
('PN-1', 'Catat Sales Order'),
('PN-2', 'Setujui & cek stok'),
('PN-3', 'Kirim & Surat Jalan'),
('PN-4', 'Invoice & piutang'),
('PN-5', 'Kas & rekonsiliasi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `terima_alokasi_penerimaan`
--
ALTER TABLE `terima_alokasi_penerimaan`
  ADD PRIMARY KEY (`id_alokasi`),
  ADD KEY `no_bukti` (`no_bukti`),
  ADD KEY `no_invoice` (`no_invoice`),
  ADD KEY `dialokasi_oleh` (`dialokasi_oleh`);

--
-- Indexes for table `terima_barang`
--
ALTER TABLE `terima_barang`
  ADD PRIMARY KEY (`kode_barang`);

--
-- Indexes for table `terima_diskon_penjualan`
--
ALTER TABLE `terima_diskon_penjualan`
  ADD PRIMARY KEY (`kode_diskon`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `diajukan_oleh` (`diajukan_oleh`);

--
-- Indexes for table `terima_invoice`
--
ALTER TABLE `terima_invoice`
  ADD PRIMARY KEY (`no_invoice`),
  ADD UNIQUE KEY `no_sj` (`no_sj`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`);

--
-- Indexes for table `terima_jurnal_koreksi`
--
ALTER TABLE `terima_jurnal_koreksi`
  ADD PRIMARY KEY (`no_jurnal`),
  ADD KEY `id_rekon` (`id_rekon`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `terima_laporan`
--
ALTER TABLE `terima_laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `nomor_laporan` (`nomor_laporan`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `disusun_oleh` (`disusun_oleh`),
  ADD KEY `diketahui_oleh` (`diketahui_oleh`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`);

--
-- Indexes for table `terima_mutasi_bank`
--
ALTER TABLE `terima_mutasi_bank`
  ADD PRIMARY KEY (`referensi_bank`);

--
-- Indexes for table `terima_notifikasi`
--
ALTER TABLE `terima_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indexes for table `terima_pelanggan`
--
ALTER TABLE `terima_pelanggan`
  ADD PRIMARY KEY (`kode_pelanggan`);

--
-- Indexes for table `terima_penerimaan_kas`
--
ALTER TABLE `terima_penerimaan_kas`
  ADD PRIMARY KEY (`no_bukti`),
  ADD UNIQUE KEY `referensi_bank` (`referensi_bank`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `terima_pengaturan`
--
ALTER TABLE `terima_pengaturan`
  ADD PRIMARY KEY (`kunci`);

--
-- Indexes for table `terima_pengguna`
--
ALTER TABLE `terima_pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `terima_persetujuan`
--
ALTER TABLE `terima_persetujuan`
  ADD PRIMARY KEY (`id_persetujuan`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_diskon` (`kode_diskon`),
  ADD KEY `diputuskan_oleh` (`diputuskan_oleh`);

--
-- Indexes for table `terima_rekonsiliasi`
--
ALTER TABLE `terima_rekonsiliasi`
  ADD PRIMARY KEY (`id_rekon`),
  ADD UNIQUE KEY `no_bukti` (`no_bukti`),
  ADD KEY `referensi_bank` (`referensi_bank`),
  ADD KEY `dijalankan_oleh` (`dijalankan_oleh`);

--
-- Indexes for table `terima_sales_order`
--
ALTER TABLE `terima_sales_order`
  ADD PRIMARY KEY (`no_so`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `terima_sales_order_detail`
--
ALTER TABLE `terima_sales_order_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `terima_surat_jalan`
--
ALTER TABLE `terima_surat_jalan`
  ADD PRIMARY KEY (`no_sj`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `terima_tahap_siklus`
--
ALTER TABLE `terima_tahap_siklus`
  ADD PRIMARY KEY (`kode_tahap`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `terima_alokasi_penerimaan`
--
ALTER TABLE `terima_alokasi_penerimaan`
  MODIFY `id_alokasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terima_laporan`
--
ALTER TABLE `terima_laporan`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terima_notifikasi`
--
ALTER TABLE `terima_notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terima_pengguna`
--
ALTER TABLE `terima_pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `terima_persetujuan`
--
ALTER TABLE `terima_persetujuan`
  MODIFY `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terima_rekonsiliasi`
--
ALTER TABLE `terima_rekonsiliasi`
  MODIFY `id_rekon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terima_sales_order_detail`
--
ALTER TABLE `terima_sales_order_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `terima_alokasi_penerimaan`
--
ALTER TABLE `terima_alokasi_penerimaan`
  ADD CONSTRAINT `terima_alokasi_penerimaan_ibfk_1` FOREIGN KEY (`no_bukti`) REFERENCES `terima_penerimaan_kas` (`no_bukti`),
  ADD CONSTRAINT `terima_alokasi_penerimaan_ibfk_2` FOREIGN KEY (`no_invoice`) REFERENCES `terima_invoice` (`no_invoice`),
  ADD CONSTRAINT `terima_alokasi_penerimaan_ibfk_3` FOREIGN KEY (`dialokasi_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_diskon_penjualan`
--
ALTER TABLE `terima_diskon_penjualan`
  ADD CONSTRAINT `terima_diskon_penjualan_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `terima_pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `terima_diskon_penjualan_ibfk_2` FOREIGN KEY (`diajukan_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_invoice`
--
ALTER TABLE `terima_invoice`
  ADD CONSTRAINT `terima_invoice_ibfk_1` FOREIGN KEY (`no_sj`) REFERENCES `terima_surat_jalan` (`no_sj`),
  ADD CONSTRAINT `terima_invoice_ibfk_2` FOREIGN KEY (`no_so`) REFERENCES `terima_sales_order` (`no_so`),
  ADD CONSTRAINT `terima_invoice_ibfk_3` FOREIGN KEY (`kode_pelanggan`) REFERENCES `terima_pelanggan` (`kode_pelanggan`);

--
-- Constraints for table `terima_jurnal_koreksi`
--
ALTER TABLE `terima_jurnal_koreksi`
  ADD CONSTRAINT `terima_jurnal_koreksi_ibfk_1` FOREIGN KEY (`id_rekon`) REFERENCES `terima_rekonsiliasi` (`id_rekon`),
  ADD CONSTRAINT `terima_jurnal_koreksi_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_laporan`
--
ALTER TABLE `terima_laporan`
  ADD CONSTRAINT `terima_laporan_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `terima_pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `terima_laporan_ibfk_2` FOREIGN KEY (`disusun_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`),
  ADD CONSTRAINT `terima_laporan_ibfk_3` FOREIGN KEY (`diketahui_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`),
  ADD CONSTRAINT `terima_laporan_ibfk_4` FOREIGN KEY (`disetujui_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_notifikasi`
--
ALTER TABLE `terima_notifikasi`
  ADD CONSTRAINT `terima_notifikasi_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_penerimaan_kas`
--
ALTER TABLE `terima_penerimaan_kas`
  ADD CONSTRAINT `terima_penerimaan_kas_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `terima_pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `terima_penerimaan_kas_ibfk_2` FOREIGN KEY (`referensi_bank`) REFERENCES `terima_mutasi_bank` (`referensi_bank`),
  ADD CONSTRAINT `terima_penerimaan_kas_ibfk_3` FOREIGN KEY (`dicatat_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_persetujuan`
--
ALTER TABLE `terima_persetujuan`
  ADD CONSTRAINT `terima_persetujuan_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `terima_sales_order` (`no_so`),
  ADD CONSTRAINT `terima_persetujuan_ibfk_2` FOREIGN KEY (`kode_diskon`) REFERENCES `terima_diskon_penjualan` (`kode_diskon`),
  ADD CONSTRAINT `terima_persetujuan_ibfk_3` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_rekonsiliasi`
--
ALTER TABLE `terima_rekonsiliasi`
  ADD CONSTRAINT `terima_rekonsiliasi_ibfk_1` FOREIGN KEY (`no_bukti`) REFERENCES `terima_penerimaan_kas` (`no_bukti`),
  ADD CONSTRAINT `terima_rekonsiliasi_ibfk_2` FOREIGN KEY (`referensi_bank`) REFERENCES `terima_mutasi_bank` (`referensi_bank`),
  ADD CONSTRAINT `terima_rekonsiliasi_ibfk_3` FOREIGN KEY (`dijalankan_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_sales_order`
--
ALTER TABLE `terima_sales_order`
  ADD CONSTRAINT `terima_sales_order_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `terima_pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `terima_sales_order_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);

--
-- Constraints for table `terima_sales_order_detail`
--
ALTER TABLE `terima_sales_order_detail`
  ADD CONSTRAINT `terima_sales_order_detail_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `terima_sales_order` (`no_so`) ON DELETE CASCADE,
  ADD CONSTRAINT `terima_sales_order_detail_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `terima_barang` (`kode_barang`);

--
-- Constraints for table `terima_surat_jalan`
--
ALTER TABLE `terima_surat_jalan`
  ADD CONSTRAINT `terima_surat_jalan_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `terima_sales_order` (`no_so`),
  ADD CONSTRAINT `terima_surat_jalan_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `terima_pengguna` (`id_pengguna`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- ===== Modul pay dari sia_mbr_payroll.sql =====
-- Database: `sia_mbr_payroll`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- 1. Tabel jabatan
CREATE TABLE `pay_jabatan` (
  `id_jabatan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(100) NOT NULL,
  `departemen` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_jabatan` (`id_jabatan`, `nama_jabatan`, `departemen`, `keterangan`) VALUES
(1, 'Manajer Produksi', 'Produksi', 'Kepala divisi produksi'),
(2, 'Staf Akuntansi', 'Akuntansi & Keuangan', 'Pengelola pembukuan & payroll'),
(3, 'Staf Gudang', 'Gudang & Logistik', 'Operasional gudang & logistik'),
(4, 'Supervisor QC', 'QC', 'Pengawas kualitas produk'),
(5, 'Operator Mesin', 'Produksi', 'Tenaga kerja langsung mesin produksi'),
(6, 'Operator Produksi', 'Produksi', 'Tenaga kerja langsung perakitan'),
(7, 'Staf MSDM', 'MSDM & Umum', 'Administrasi SDM dan penggajian');

-- 2. Tabel karyawan
CREATE TABLE `pay_karyawan` (
  `id_karyawan` int(11) NOT NULL AUTO_INCREMENT,
  `NIK` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `id_jabatan` int(11) NOT NULL,
  `jenis_pegawai` enum('Tetap','TKL') NOT NULL DEFAULT 'Tetap',
  `gaji_pokok` double NOT NULL DEFAULT 0,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `no_rekening` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_karyawan`),
  UNIQUE KEY `uq_nik` (`NIK`),
  CONSTRAINT `pay_fk_karyawan_jabatan` FOREIGN KEY (`id_jabatan`) REFERENCES `pay_jabatan` (`id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_karyawan` (`id_karyawan`, `NIK`, `nama`, `id_jabatan`, `jenis_pegawai`, `gaji_pokok`, `status`, `no_rekening`) VALUES
(1, 'EMP-001', 'Budi Utomo', 1, 'Tetap', 14000000, 'Aktif', 'BCA - 1234567890'),
(2, 'EMP-002', 'Siti Rahma', 2, 'Tetap', 9500000, 'Aktif', 'BCA - 1234567891'),
(3, 'EMP-003', 'Andi Prasetyo', 3, 'Tetap', 7000000, 'Aktif', 'BCA - 1234567892'),
(4, 'EMP-004', 'Dewi Lestari', 4, 'Tetap', 10500000, 'Aktif', 'BCA - 1234567893'),
(5, 'EMP-005', 'Rizky Ramadhan', 5, 'TKL', 6200000, 'Aktif', 'BCA - 1234567894'),
(6, 'EMP-006', 'Maya Anggraini', 6, 'TKL', 6000000, 'Aktif', 'BCA - 1234567895'),
(7, 'EMP-007', 'Joko Santoso', 5, 'TKL', 6100000, 'Aktif', 'BCA - 1234567896'),
(8, 'EMP-008', 'Lina Marlina', 6, 'TKL', 6000000, 'Aktif', 'BCA - 1234567897'),
(9, 'EMP-009', 'Agus Salim', 6, 'TKL', 5900000, 'Aktif', 'BCA - 1234567898'),
(10, 'EMP-010', 'Rina Kartika', 7, 'Tetap', 7500000, 'Aktif', 'BCA - 1234567899');

-- 3. Tabel absensi
CREATE TABLE `pay_absensi` (
  `id_absensi` int(11) NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status_kehadiran` enum('Hadir','Izin','Sakit','Alpha') NOT NULL DEFAULT 'Hadir',
  `jam_masuk` time DEFAULT '08:00:00',
  `jam_keluar` time DEFAULT '17:00:00',
  `jam_lembur` double NOT NULL DEFAULT 0,
  `keterangan` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi',
  PRIMARY KEY (`id_absensi`),
  CONSTRAINT `pay_fk_absensi_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `pay_karyawan` (`id_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_absensi` (`id_absensi`, `id_karyawan`, `tanggal`, `status_kehadiran`, `jam_masuk`, `jam_keluar`, `jam_lembur`, `keterangan`, `status_verifikasi`) VALUES
(1, 1, '2026-10-20', 'Hadir', '08:00:00', '17:00:00', 0, 'Hadir penuh 22 hari', 'Terverifikasi'),
(2, 2, '2026-10-20', 'Hadir', '08:00:00', '19:00:00', 6, 'Lembur tutup buku', 'Terverifikasi'),
(3, 3, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 8, 'Lembur bongkar muat', 'Terverifikasi'),
(4, 4, '2026-10-20', 'Hadir', '08:00:00', '18:00:00', 4, 'Inspeksi batch akhir', 'Terverifikasi'),
(5, 5, '2026-10-20', 'Hadir', '08:00:00', '21:00:00', 24, 'Shift lembur mesin', 'Terverifikasi'),
(6, 6, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 18, 'Lembur perakitan', 'Draft');

-- 4. Tabel jam_kerja_tkl
CREATE TABLE `pay_jam_kerja_tkl` (
  `id_jam_tkl` int(11) NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_pesanan` varchar(50) NOT NULL,
  `jam_normal` double NOT NULL DEFAULT 0,
  `jam_lembur` double NOT NULL DEFAULT 0,
  `tarif` double NOT NULL DEFAULT 35000,
  `biaya_tkl` double NOT NULL DEFAULT 0,
  `status` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi',
  PRIMARY KEY (`id_jam_tkl`),
  CONSTRAINT `pay_fk_tkl_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `pay_karyawan` (`id_karyawan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_jam_kerja_tkl` (`id_jam_tkl`, `id_karyawan`, `tanggal`, `no_pesanan`, `jam_normal`, `jam_lembur`, `tarif`, `biaya_tkl`, `status`) VALUES
(1, 5, '2026-10-22', 'PR-202610-0001', 176, 24, 35000, 7420000, 'Terverifikasi'),
(2, 6, '2026-10-22', 'PR-202610-0001', 176, 18, 33000, 6699000, 'Terverifikasi'),
(3, 7, '2026-10-22', 'PR-202610-0002', 180, 32, 33000, 7491000, 'Terverifikasi'),
(4, 8, '2026-10-22', 'PR-202610-0002', 176, 22, 32000, 6688000, 'Terverifikasi'),
(5, 9, '2026-10-22', 'PR-202610-0003', 180, 20, 34000, 7140000, 'Draft');

-- 5. Tabel periode_gaji
CREATE TABLE `pay_periode_gaji` (
  `id_periode` int(11) NOT NULL AUTO_INCREMENT,
  `kode_periode` varchar(30) NOT NULL,
  `bulan` int(11) NOT NULL,
  `tahun` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_akhir` date NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `status` enum('Draft','Berjalan','Selesai') NOT NULL DEFAULT 'Berjalan',
  PRIMARY KEY (`id_periode`),
  UNIQUE KEY `uq_kode_periode` (`kode_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_periode_gaji` (`id_periode`, `kode_periode`, `bulan`, `tahun`, `tanggal_mulai`, `tanggal_akhir`, `tanggal_bayar`, `status`) VALUES
(1, 'PG-202604', 4, 2026, '2026-04-01', '2026-04-30', '2026-04-30', 'Selesai'),
(2, 'PG-202605', 5, 2026, '2026-05-01', '2026-05-31', '2026-05-31', 'Selesai'),
(3, 'PG-202606', 6, 2026, '2026-06-01', '2026-06-30', '2026-06-30', 'Selesai'),
(4, 'PG-202607', 7, 2026, '2026-07-01', '2026-07-31', '2026-07-31', 'Selesai'),
(5, 'PG-202608', 8, 2026, '2026-08-01', '2026-08-31', '2026-08-31', 'Selesai'),
(6, 'PG-202609', 9, 2026, '2026-09-01', '2026-09-30', '2026-09-30', 'Selesai'),
(7, 'PG-202610', 10, 2026, '2026-10-01', '2026-10-31', '2026-10-28', 'Berjalan');

-- 6. Tabel daftar_gaji
CREATE TABLE `pay_daftar_gaji` (
  `id_daftar_gaji` int(11) NOT NULL AUTO_INCREMENT,
  `no_daftar_gaji` varchar(30) NOT NULL,
  `id_periode` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `dibuat_oleh` varchar(100) NOT NULL DEFAULT 'Staff MSDM',
  `status` enum('Draft','Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Draft',
  `total_bruto` double NOT NULL DEFAULT 0,
  `total_potongan` double NOT NULL DEFAULT 0,
  `total_bersih` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_daftar_gaji`),
  UNIQUE KEY `uq_no_daftar_gaji` (`no_daftar_gaji`),
  CONSTRAINT `pay_fk_daftar_periode` FOREIGN KEY (`id_periode`) REFERENCES `pay_periode_gaji` (`id_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_daftar_gaji` (`id_daftar_gaji`, `no_daftar_gaji`, `id_periode`, `tanggal`, `dibuat_oleh`, `status`, `total_bruto`, `total_potongan`, `total_bersih`) VALUES
(1, 'GJ-202604-0001', 1, '2026-04-30', 'Staff MSDM', 'Dibayar', 136500000, 15000000, 121500000),
(2, 'GJ-202605-0001', 2, '2026-05-31', 'Staff MSDM', 'Dibayar', 139200000, 15400000, 123800000),
(3, 'GJ-202606-0001', 3, '2026-06-30', 'Staff MSDM', 'Dibayar', 141000000, 15800000, 125200000),
(4, 'GJ-202607-0001', 4, '2026-07-31', 'Staff MSDM', 'Dibayar', 143100000, 16400000, 126700000),
(5, 'GJ-202608-0001', 5, '2026-08-31', 'Staff MSDM', 'Dibayar', 144800000, 16900000, 127900000),
(6, 'GJ-202609-0001', 6, '2026-09-30', 'Staff MSDM', 'Dibayar', 146900000, 17300000, 129600000),
(7, 'GJ-202610-0001', 7, '2026-10-25', 'Staff MSDM', 'Menunggu Persetujuan', 147375000, 18925000, 128450000);

-- 7. Tabel detail_gaji
CREATE TABLE `pay_detail_gaji` (
  `id_detail_gaji` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `id_karyawan` int(11) NOT NULL,
  `gaji_pokok` double NOT NULL DEFAULT 0,
  `tunjangan` double NOT NULL DEFAULT 0,
  `lembur` double NOT NULL DEFAULT 0,
  `bruto` double NOT NULL DEFAULT 0,
  `pph21` double NOT NULL DEFAULT 0,
  `bpjs` double NOT NULL DEFAULT 0,
  `potongan_lain` double NOT NULL DEFAULT 0,
  `gaji_bersih` double NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_detail_gaji`),
  CONSTRAINT `pay_fk_detail_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `pay_daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE,
  CONSTRAINT `pay_fk_detail_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `pay_karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_detail_gaji` (`id_detail_gaji`, `id_daftar_gaji`, `id_karyawan`, `gaji_pokok`, `tunjangan`, `lembur`, `bruto`, `pph21`, `bpjs`, `potongan_lain`, `gaji_bersih`) VALUES
(1, 7, 1, 14000000, 2000000, 0, 16000000, 1150000, 480000, 0, 14370000),
(2, 7, 2, 9500000, 1200000, 450000, 11150000, 420000, 380000, 0, 10350000),
(3, 7, 3, 7000000, 800000, 520000, 8320000, 150000, 300000, 0, 7870000),
(4, 7, 5, 6200000, 500000, 1260000, 7960000, 120000, 290000, 0, 7550000);

-- 8. Tabel persetujuan_gaji
CREATE TABLE `pay_persetujuan_gaji` (
  `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `jenis_dokumen` varchar(50) NOT NULL DEFAULT 'Daftar Gaji',
  `approver` varchar(100) NOT NULL DEFAULT 'Manajer Keuangan',
  `tanggal` date NOT NULL,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `catatan` text DEFAULT NULL,
  PRIMARY KEY (`id_persetujuan`),
  CONSTRAINT `pay_fk_persetujuan_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `pay_daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_persetujuan_gaji` (`id_persetujuan`, `id_daftar_gaji`, `jenis_dokumen`, `approver`, `tanggal`, `status`, `catatan`) VALUES
(1, 7, 'Daftar Gaji', 'Direktur Keuangan', '2026-10-25', 'Menunggu Persetujuan', 'Menunggu review rincian lembur dan potongan');

-- 9. Tabel pembayaran_gaji
CREATE TABLE `pay_pembayaran_gaji` (
  `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT,
  `no_pembayaran` varchar(30) NOT NULL,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `rekening_sumber` varchar(100) NOT NULL,
  `total_bayar` double NOT NULL DEFAULT 0,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `referensi_bank` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_pembayaran`),
  CONSTRAINT `pay_fk_pembayaran_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `pay_daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_pembayaran_gaji` (`id_pembayaran`, `no_pembayaran`, `id_daftar_gaji`, `tanggal_bayar`, `rekening_sumber`, `total_bayar`, `status`, `referensi_bank`) VALUES
(1, 'PB-202610-001', 7, '2026-10-28', 'BCA - 1234567890 a.n PT MBR', 42300000, 'Menunggu Persetujuan', 'TRF-202610-01'),
(2, 'PB-202610-002', 7, '2026-10-27', 'BCA - 1234567890 a.n PT MBR', 43200000, 'Disetujui', 'TRF-202610-02'),
(3, 'PB-202610-004', 7, '2026-10-28', 'BCA - 1234567890 a.n PT MBR', 20100000, 'Disetujui', 'TRF-202610-03'),
(4, 'PB-202610-003', 7, '2026-10-27', 'BCA - 1234567890 a.n PT MBR', 22850000, 'Ditolak', 'Nomor rekening batch salah');

-- 10. Tabel jurnal_gaji
CREATE TABLE `pay_jurnal_gaji` (
  `id_jurnal` int(11) NOT NULL AUTO_INCREMENT,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_jurnal` varchar(30) NOT NULL,
  `status` enum('Draft','Posted') NOT NULL DEFAULT 'Draft',
  PRIMARY KEY (`id_jurnal`),
  CONSTRAINT `pay_fk_jurnal_daftar` FOREIGN KEY (`id_daftar_gaji`) REFERENCES `pay_daftar_gaji` (`id_daftar_gaji`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_jurnal_gaji` (`id_jurnal`, `id_daftar_gaji`, `tanggal`, `no_jurnal`, `status`) VALUES
(1, 7, '2026-10-25', 'JG-202610-0001', 'Draft');

-- 11. Tabel detail_jurnal
CREATE TABLE `pay_detail_jurnal` (
  `id_detail_jurnal` int(11) NOT NULL AUTO_INCREMENT,
  `id_jurnal` int(11) NOT NULL,
  `kode_akun` varchar(20) NOT NULL,
  `nama_akun` varchar(100) NOT NULL,
  `debit` double NOT NULL DEFAULT 0,
  `kredit` double NOT NULL DEFAULT 0,
  `pusat_biaya` varchar(100) NOT NULL,
  PRIMARY KEY (`id_detail_jurnal`),
  CONSTRAINT `pay_fk_detail_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `pay_jurnal_gaji` (`id_jurnal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pay_detail_jurnal` (`id_detail_jurnal`, `id_jurnal`, `kode_akun`, `nama_akun`, `debit`, `kredit`, `pusat_biaya`) VALUES
(1, 1, '1-1400', 'Barang Dalam Proses - BTKL', 62000000, 0, 'BTKL -> Barang Dalam Proses'),
(2, 1, '5-2100', 'Biaya Overhead Pabrik - Gaji', 38500000, 0, 'Biaya Overhead Pabrik'),
(3, 1, '6-1100', 'Beban Gaji Administrasi', 46875000, 0, 'Beban Gaji Administrasi'),
(4, 1, '2-1100', 'Utang Gaji', 0, 128450000, 'Kewajiban Gaji'),
(5, 1, '2-1200', 'Utang PPh 21', 0, 9200000, 'Kewajiban Pajak'),
(6, 1, '2-1300', 'Utang BPJS', 0, 9725000, 'Kewajiban BPJS');

COMMIT;


-- ===== Modul akun dari db_akuntansi.sql =====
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
CREATE PROCEDURE `akun_sp_balik_jurnal` (IN `p_no_jurnal` VARCHAR(20), IN `p_id_user` INT, IN `p_tanggal` DATE, IN `p_alasan` VARCHAR(150), OUT `p_no_baru` VARCHAR(20))   BEGIN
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
  CALL akun_sp_pastikan_periode_terbuka(v_tgl);
  CALL akun_sp_nomor_dokumen('JU', v_tgl, p_no_baru);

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

CREATE PROCEDURE `akun_sp_buat_jurnal_mutasi` (IN `p_id_mutasi` BIGINT, IN `p_id_user` INT, OUT `p_no_jurnal` VARCHAR(20))   BEGIN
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

  CALL akun_sp_terima_peristiwa(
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

CREATE PROCEDURE `akun_sp_cocokkan_mutasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7))   BEGIN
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

CREATE PROCEDURE `akun_sp_hitung_buku_besar` (IN `p_periode` CHAR(7))   BEGIN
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

CREATE PROCEDURE `akun_sp_isi_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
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

CREATE PROCEDURE `akun_sp_kunci_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL akun_sp_isi_validasi_periode(p_periode, p_id_user);

  IF EXISTS (
    SELECT 1 FROM hasil_validasi_periode
    WHERE BINARY periode = BINARY p_periode
      AND BINARY status <> BINARY 'Lulus'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode belum dapat dikunci: masih ada pemeriksaan yang belum lulus';
  END IF;

  CALL akun_sp_hitung_buku_besar(p_periode);

  UPDATE periode_akuntansi
  SET status = 'Dikunci', tgl_kunci = NOW(), id_user_kunci = p_id_user
  WHERE BINARY periode = BINARY p_periode
    AND BINARY status = BINARY 'Terbuka';

  INSERT INTO audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
  VALUES (p_id_user, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', p_periode, 'Terbuka', 'Dikunci');
END$$

CREATE PROCEDURE `akun_sp_nomor_dokumen` (IN `p_prefix` VARCHAR(10), IN `p_tanggal` DATE, OUT `p_nomor` VARCHAR(20))   BEGIN
  DECLARE v_ym CHAR(6);
  DECLARE v_n INT;

  SET v_ym = DATE_FORMAT(p_tanggal, '%Y%m');

  INSERT INTO `akun_urutan_dokumen` (`prefix`, `periode`, `terakhir`)
  VALUES (p_prefix, v_ym, 1)
  ON DUPLICATE KEY UPDATE `terakhir` = `terakhir` + 1;

  SELECT `terakhir` INTO v_n
  FROM `akun_urutan_dokumen`
  WHERE BINARY `prefix` = BINARY p_prefix
    AND BINARY `periode` = BINARY v_ym;

  SET p_nomor = CONCAT(p_prefix, '-', v_ym, '-', LPAD(v_n, 4, '0'));
END$$

CREATE PROCEDURE `akun_sp_pastikan_periode_terbuka` (IN `p_tanggal` DATE)   BEGIN
  DECLARE v_periode CHAR(7);
  DECLARE v_status VARCHAR(10);

  SET v_periode = DATE_FORMAT(p_tanggal, '%Y-%m');

  SELECT `status` INTO v_status
  FROM `akun_periode_akuntansi`
  WHERE BINARY `periode` = BINARY v_periode;

  IF v_status IS NULL THEN
    INSERT IGNORE INTO `akun_periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`)
    VALUES (v_periode, DATE_FORMAT(p_tanggal, '%Y-%m-01'), LAST_DAY(p_tanggal));
  ELSEIF v_status = 'Dikunci' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode akuntansi sudah dikunci; transaksi tidak dapat diinput';
  END IF;
END$$

CREATE PROCEDURE `akun_sp_proses_antrean` (IN `p_id` BIGINT)   BEGIN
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

      CALL akun_sp_pastikan_periode_terbuka(v_tgl);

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

      CALL akun_sp_nomor_dokumen('JU', v_tgl, v_no);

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

CREATE PROCEDURE `akun_sp_proses_antrean_tertunda` ()   BEGIN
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
    CALL akun_sp_proses_antrean(v_id);
  END LOOP;
  CLOSE c_antrean;

  SELECT status, COUNT(*) AS jumlah FROM antrean_jurnal GROUP BY status;
END$$

CREATE PROCEDURE `akun_sp_rekonsiliasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7), IN `p_id_user_kasir` INT, IN `p_id_user_akuntansi` INT)   BEGIN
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

  CALL akun_sp_cocokkan_mutasi(p_id_rekening, p_periode);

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

CREATE PROCEDURE `akun_sp_sinkron_produksi` (IN `p_id_user` INT)   BEGIN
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
    CALL akun_sp_terima_peristiwa('PR-BIAYA', v_no, v_tgl,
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
    CALL akun_sp_terima_peristiwa('PR-HPP', v_no, v_tgl,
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

CREATE PROCEDURE `akun_sp_terima_peristiwa` (IN `p_kode` VARCHAR(20), IN `p_no_referensi` VARCHAR(30), IN `p_tanggal` DATE, IN `p_komponen` JSON, IN `p_id_user` INT, IN `p_no_ref_bank` VARCHAR(30), IN `p_keterangan` VARCHAR(200), OUT `p_no_jurnal` VARCHAR(20), OUT `p_status` VARCHAR(10))   sp_main: BEGIN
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

  CALL akun_sp_proses_antrean(v_id);

  SELECT status, no_jurnal
    INTO p_status, p_no_jurnal
  FROM antrean_jurnal
  WHERE id_antrean = v_id;
END$$

CREATE PROCEDURE `akun_sp_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL akun_sp_isi_validasi_periode(p_periode, p_id_user);
  SELECT kode_cek, judul, detail, status, dijalankan_at
  FROM hasil_validasi_periode
  WHERE BINARY periode = BINARY p_periode
  ORDER BY id_hasil;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_akun`
--

CREATE TABLE `akun_akun` (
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
-- Dumping data for table `akun_akun`
--

INSERT INTO `akun_akun` (`kode_akun`, `nama_akun`, `kelompok`, `saldo_normal`, `kode_induk`, `tipe`, `kas_bank`, `status_aktif`) VALUES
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
-- Table structure for table `akun_antrean_jurnal`
--

CREATE TABLE `akun_antrean_jurnal` (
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
-- Dumping data for table `akun_antrean_jurnal`
--

INSERT INTO `akun_antrean_jurnal` (`id_antrean`, `kode_peristiwa`, `no_referensi`, `tanggal`, `keterangan`, `no_referensi_bank`, `status`, `no_jurnal`, `pesan_error`, `percobaan`, `id_user_pengirim`, `diterima_at`, `diproses_at`) VALUES
(1, 'UM-BANK-BEBAN', 'MB-2', '2026-12-09', 'BIAYA ADMINISTRASI BANK', NULL, 'Berhasil', 'JU-202612-0003', NULL, 1, 2, '2026-12-09 19:23:16', '2026-12-09 19:23:17');

--
-- Triggers `akun_antrean_jurnal`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_antrean_bd` BEFORE DELETE ON `akun_antrean_jurnal` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Antrean sinkronisasi merupakan jejak audit dan tidak boleh dihapus';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_antrean_komponen`
--

CREATE TABLE `akun_antrean_komponen` (
  `id` bigint(20) NOT NULL,
  `id_antrean` bigint(20) NOT NULL,
  `komponen` varchar(30) NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  `kode_akun` varchar(10) DEFAULT NULL COMMENT 'Penimpa akun untuk baris aturan ber-akun_dinamis'
) ;

--
-- Dumping data for table `akun_antrean_komponen`
--

INSERT INTO `akun_antrean_komponen` (`id`, `id_antrean`, `komponen`, `nilai`, `kode_akun`) VALUES
(1, 1, 'nilai', 15000.00, '1102');

-- --------------------------------------------------------

--
-- Table structure for table `akun_aturan_jurnal`
--

CREATE TABLE `akun_aturan_jurnal` (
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
-- Dumping data for table `akun_aturan_jurnal`
--

INSERT INTO `akun_aturan_jurnal` (`id_aturan`, `kode_peristiwa`, `urutan`, `kode_akun`, `posisi`, `komponen`, `akun_dinamis`, `keterangan_baris`) VALUES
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
-- Table structure for table `akun_audit_log`
--

CREATE TABLE `akun_audit_log` (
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
-- Dumping data for table `akun_audit_log`
--

INSERT INTO `akun_audit_log` (`id_log`, `waktu`, `id_user`, `modul`, `aksi`, `tabel_target`, `id_record`, `nilai_lama`, `nilai_baru`, `ip_address`) VALUES
(1, '2026-12-09 18:23:59', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0002', 'Draft', 'Posted', NULL),
(2, '2026-12-09 18:24:05', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0001', 'Draft', 'Posted', NULL),
(3, '2026-12-09 19:23:17', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0003', 'Draft', 'Posted', NULL),
(4, '2026-12-09 20:03:34', 4, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', '2026-12', 'Terbuka', 'Dikunci', NULL);

--
-- Triggers `akun_audit_log`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_audit_bd` BEFORE DELETE ON `akun_audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak boleh dihapus';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `akun_trg_audit_bu` BEFORE UPDATE ON `akun_audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak dapat diubah';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_buku_besar`
--

CREATE TABLE `akun_buku_besar` (
  `id_bb` int(11) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `periode` char(7) NOT NULL,
  `saldo_awal` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Bertanda menurut sisi normal akun (positif = sesuai sisi normal)',
  `total_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_akhir` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Foto saldo akun per periode (diisi sp_hitung_buku_besar saat periode dikunci). Data langsung: v_buku_besar_live.';

--
-- Dumping data for table `akun_buku_besar`
--

INSERT INTO `akun_buku_besar` (`id_bb`, `kode_akun`, `periode`, `saldo_awal`, `total_debit`, `total_kredit`, `saldo_akhir`) VALUES
(1, '1101', '2026-12', 0.00, 100000.00, 0.00, 100000.00),
(2, '1102', '2026-12', 0.00, 100000.00, 15000.00, 85000.00),
(3, '1201', '2026-12', 0.00, 0.00, 200000.00, -200000.00),
(4, '5302', '2026-12', 0.00, 15000.00, 0.00, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `akun_detail_jurnal`
--

CREATE TABLE `akun_detail_jurnal` (
  `id_detail` int(11) NOT NULL,
  `no_jurnal` varchar(20) NOT NULL,
  `urutan` smallint(6) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(150) DEFAULT NULL
) ;

--
-- Dumping data for table `akun_detail_jurnal`
--

INSERT INTO `akun_detail_jurnal` (`id_detail`, `no_jurnal`, `urutan`, `kode_akun`, `debit`, `kredit`, `keterangan`) VALUES
(5, 'JU-202612-0002', 1, '1102', 100000.00, 0.00, NULL),
(6, 'JU-202612-0002', 2, '1201', 0.00, 100000.00, NULL),
(7, 'JU-202612-0001', 1, '1101', 100000.00, 0.00, NULL),
(8, 'JU-202612-0001', 2, '1201', 0.00, 100000.00, NULL),
(9, 'JU-202612-0003', 1, '5302', 15000.00, 0.00, 'Beban administrasi bank'),
(10, 'JU-202612-0003', 2, '1102', 0.00, 15000.00, 'Kas/bank');

--
-- Triggers `akun_detail_jurnal`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_dj_bd` BEFORE DELETE ON `akun_detail_jurnal` FOR EACH ROW BEGIN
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
CREATE TRIGGER `akun_trg_dj_bi` BEFORE INSERT ON `akun_detail_jurnal` FOR EACH ROW BEGIN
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
CREATE TRIGGER `akun_trg_dj_bu` BEFORE UPDATE ON `akun_detail_jurnal` FOR EACH ROW BEGIN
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
-- Table structure for table `akun_hak_akses`
--

CREATE TABLE `akun_hak_akses` (
  `id_hak` int(11) NOT NULL,
  `id_role` int(11) NOT NULL,
  `modul` varchar(40) NOT NULL COMMENT 'Pendapatan, Pengeluaran, Produksi, Penggajian, Jurnal & Laporan',
  `bisa_lihat` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_input` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_ubah` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_setujui` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriks hak akses per peran per modul (Bab 7.2).';

--
-- Dumping data for table `akun_hak_akses`
--

INSERT INTO `akun_hak_akses` (`id_hak`, `id_role`, `modul`, `bisa_lihat`, `bisa_input`, `bisa_ubah`, `bisa_setujui`) VALUES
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
-- Table structure for table `akun_hasil_validasi_periode`
--

CREATE TABLE `akun_hasil_validasi_periode` (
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
-- Dumping data for table `akun_hasil_validasi_periode`
--

INSERT INTO `akun_hasil_validasi_periode` (`id_hasil`, `periode`, `kode_cek`, `judul`, `detail`, `status`, `dijalankan_at`, `id_user`) VALUES
(19, '2026-12', 'DEBIT_KREDIT', 'Total debit sama dengan total kredit', 'Selisih Rp 0', 'Lulus', '2026-12-09 20:03:34', 4),
(20, '2026-12', 'MIN_2_BARIS', 'Semua jurnal punya minimal 2 baris', '3 jurnal diperiksa', 'Lulus', '2026-12-09 20:03:34', 4),
(21, '2026-12', 'JURNAL_DRAFT', 'Jurnal berstatus draft', '0 jurnal belum diposting', 'Lulus', '2026-12-09 20:03:34', 4),
(22, '2026-12', 'MUTASI_TANPA_JURNAL', 'Mutasi bank tanpa jurnal', '0 transaksi', 'Lulus', '2026-12-09 20:03:34', 4),
(23, '2026-12', 'ANTREAN_SINKRON', 'Dokumen siklus yang belum menjadi jurnal', '0 dokumen belum berhasil dijurnal', 'Lulus', '2026-12-09 20:03:34', 4),
(24, '2026-12', 'REKONSILIASI', 'Rekonsiliasi kas-bank sesuai untuk semua rekening aktif', '0 rekening belum sesuai', 'Lulus', '2026-12-09 20:03:34', 4);

-- --------------------------------------------------------

--
-- Table structure for table `akun_jurnal_umum`
--

CREATE TABLE `akun_jurnal_umum` (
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
-- Dumping data for table `akun_jurnal_umum`
--

INSERT INTO `akun_jurnal_umum` (`no_jurnal`, `tanggal`, `periode`, `siklus`, `sumber`, `kode_peristiwa`, `no_referensi`, `no_referensi_bank`, `keterangan`, `status_posting`, `no_jurnal_asal`, `dibalik_oleh`, `id_user`, `id_user_posting`, `tgl_posting`, `created_at`) VALUES
('JU-202612-0001', '2026-12-09', '2026-12', 'Pendapatan', 'Manual', NULL, NULL, NULL, 'bayar utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:24:05', '2026-12-09 18:21:07'),
('JU-202612-0002', '2026-12-09', '2026-12', 'Produksi', 'Manual', NULL, NULL, NULL, 'masuk utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:23:59', '2026-12-09 18:23:10'),
('JU-202612-0003', '2026-12-09', '2026-12', 'Pengeluaran', 'Otomatis', 'UM-BANK-BEBAN', 'MB-2', NULL, 'BIAYA ADMINISTRASI BANK', 'Posted', NULL, NULL, 2, 2, '2026-12-09 19:23:17', '2026-12-09 19:23:16');

--
-- Triggers `akun_jurnal_umum`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_ju_au` AFTER UPDATE ON `akun_jurnal_umum` FOR EACH ROW BEGIN
  IF NEW.status_posting = 'Posted' AND OLD.status_posting = 'Draft' THEN
    INSERT INTO audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
    VALUES (NEW.id_user_posting, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', NEW.no_jurnal, 'Draft', 'Posted');
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `akun_trg_ju_bd` BEFORE DELETE ON `akun_jurnal_umum` FOR EACH ROW BEGIN
  IF OLD.status_posting = 'Posted' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal Posted tidak boleh dihapus; koreksi dengan jurnal pembalik';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `akun_trg_ju_bi` BEFORE INSERT ON `akun_jurnal_umum` FOR EACH ROW BEGIN
  IF NEW.status_posting <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal baru harus berstatus Draft; posting dilakukan setelah baris detail lengkap';
  END IF;
  CALL akun_sp_pastikan_periode_terbuka(NEW.tanggal);
  SET NEW.periode = DATE_FORMAT(NEW.tanggal, '%Y-%m');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `akun_trg_ju_bu` BEFORE UPDATE ON `akun_jurnal_umum` FOR EACH ROW BEGIN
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
      CALL akun_sp_pastikan_periode_terbuka(NEW.tanggal);
      SET NEW.periode = DATE_FORMAT(NEW.tanggal, '%Y-%m');
    END IF;

    IF NEW.status_posting = 'Posted' THEN
      CALL akun_sp_pastikan_periode_terbuka(NEW.tanggal);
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
-- Table structure for table `akun_laporan_siklus`
--

CREATE TABLE `akun_laporan_siklus` (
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
-- Dumping data for table `akun_laporan_siklus`
--

INSERT INTO `akun_laporan_siklus` (`id_laporan`, `jenis_laporan`, `siklus`, `periode`, `total_nilai`, `status_validasi`, `catatan_koreksi`, `tgl_validasi`, `id_user_penyusun`, `id_user_validator`, `created_at`) VALUES
(1, 'Laporan Siklus', 'Pendapatan', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 19:59:20', 2, 4, '2026-12-09 19:56:10'),
(2, 'Laporan Siklus', 'Pengeluaran', '2026-12', 15000.00, 'Valid', NULL, '2026-12-09 19:59:24', 2, 4, '2026-12-09 19:56:12'),
(3, 'Laporan Siklus', 'Produksi', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 20:03:27', 2, 4, '2026-12-09 19:56:13');

--
-- Triggers `akun_laporan_siklus`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_laporan_bu` BEFORE UPDATE ON `akun_laporan_siklus` FOR EACH ROW BEGIN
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
-- Table structure for table `akun_mutasi_bank`
--

CREATE TABLE `akun_mutasi_bank` (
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
-- Dumping data for table `akun_mutasi_bank`
--

INSERT INTO `akun_mutasi_bank` (`id_mutasi_bank`, `id_upload`, `id_rekening`, `tanggal`, `uraian`, `nominal`, `no_referensi_bank`, `status_cocok`, `no_jurnal`) VALUES
(1, 1, 1, '2026-12-09', 'TRANSFER MASUK UJI COBA', 100000.00, 'REF-UJI-001', 'Cocok', 'JU-202612-0002'),
(2, 1, 1, '2026-12-09', 'BIAYA ADMINISTRASI BANK', -15000.00, 'REF-UJI-002', 'Cocok', 'JU-202612-0003');

--
-- Triggers `akun_mutasi_bank`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_mutasi_bank_bd` BEFORE DELETE ON `akun_mutasi_bank` FOR EACH ROW BEGIN
  IF OLD.status_cocok = 'Cocok' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mutasi bank yang sudah cocok tidak boleh dihapus';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_notifikasi`
--

CREATE TABLE `akun_notifikasi` (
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
-- Table structure for table `akun_pengguna`
--

CREATE TABLE `akun_pengguna` (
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
-- Dumping data for table `akun_pengguna`
--

INSERT INTO `akun_pengguna` (`id_user`, `username`, `password_hash`, `nama_lengkap`, `id_role`, `id_karyawan`, `status_aktif`, `last_login`) VALUES
(1, 'sistem', '!', 'Sinkronisasi Otomatis', 16, NULL, 0, NULL),
(2, 'Abi', '$2y$12$bjF.UXxa.88aXjlUiuhkqe/9XH77d8ImFgX/6uldtpeJ7JxPcpjRq', 'Abi Rasyad', 13, NULL, 1, '2026-12-09 19:52:46'),
(3, 'Ocid', '$2y$12$pIv/vGfqxu3WPpyzwgBxMOcG135ccwzZrJ8dFAdfKYvDy.kO/ES6i', 'Ocid Bau', 14, NULL, 1, NULL),
(4, 'sasa', '$2y$12$aSr4EjsCsYBmEKVhjVpI9.ySas6EDj304cEmYRhoYhPQ.tlt51/Ha', 'sisil', 15, NULL, 1, '2026-12-09 19:56:44');

-- --------------------------------------------------------

--
-- Table structure for table `akun_periode_akuntansi`
--

CREATE TABLE `akun_periode_akuntansi` (
  `periode` char(7) NOT NULL COMMENT 'Format YYYY-MM',
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `status` enum('Terbuka','Dikunci') NOT NULL DEFAULT 'Terbuka' COMMENT 'Dikunci = tombol Kunci periode pada Validasi Laporan',
  `tgl_kunci` datetime DEFAULT NULL,
  `id_user_kunci` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Periode akuntansi bulanan; periode dikunci tidak dapat diinput.';

--
-- Dumping data for table `akun_periode_akuntansi`
--

INSERT INTO `akun_periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`, `status`, `tgl_kunci`, `id_user_kunci`) VALUES
('2026-12', '2026-12-01', '2026-12-31', 'Dikunci', '2026-12-09 20:03:34', 4);

--
-- Triggers `akun_periode_akuntansi`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_periode_bu` BEFORE UPDATE ON `akun_periode_akuntansi` FOR EACH ROW BEGIN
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
-- Table structure for table `akun_rekening_bank`
--

CREATE TABLE `akun_rekening_bank` (
  `id_rekening` int(11) NOT NULL,
  `nama_bank` varchar(50) NOT NULL,
  `no_rekening` varchar(30) NOT NULL,
  `atas_nama` varchar(100) NOT NULL,
  `kode_akun` varchar(10) NOT NULL COMMENT 'Akun kas/bank terkait (mis. 1102)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Rekening bank perusahaan; dipakai PD-5, PG-5, GJ-4, UM-1.';

--
-- Dumping data for table `akun_rekening_bank`
--

INSERT INTO `akun_rekening_bank` (`id_rekening`, `nama_bank`, `no_rekening`, `atas_nama`, `kode_akun`, `status_aktif`) VALUES
(1, 'Bank BCA', 'DATA-UJI-1102', 'PT Mulia Boga Raya Tbk', '1102', 1);

-- --------------------------------------------------------

--
-- Table structure for table `akun_rekening_koran_upload`
--

CREATE TABLE `akun_rekening_koran_upload` (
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
-- Dumping data for table `akun_rekening_koran_upload`
--

INSERT INTO `akun_rekening_koran_upload` (`id_upload`, `id_rekening`, `periode`, `nama_berkas`, `jumlah_mutasi`, `saldo_akhir_bank`, `id_user`, `uploaded_at`) VALUES
(1, 1, '2026-12', 'contoh_rekening_koran_uji.csv', 2, 85000.00, 2, '2026-12-09 18:47:45');

-- --------------------------------------------------------

--
-- Table structure for table `akun_rekonsiliasi_kas_bank`
--

CREATE TABLE `akun_rekonsiliasi_kas_bank` (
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
-- Dumping data for table `akun_rekonsiliasi_kas_bank`
--

INSERT INTO `akun_rekonsiliasi_kas_bank` (`id_rekonsiliasi`, `id_rekening`, `periode`, `saldo_bank`, `saldo_buku`, `selisih`, `status`, `id_user_kasir`, `id_user_akuntansi`, `tgl_rekonsiliasi`) VALUES
(1, 1, '2026-12', 85000.00, 85000.00, 0.00, 'Sesuai', 3, 2, '2026-12-09 19:32:15');

--
-- Triggers `akun_rekonsiliasi_kas_bank`
--
DELIMITER $$
CREATE TRIGGER `akun_trg_rekon_bi` BEFORE INSERT ON `akun_rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `akun_trg_rekon_bu` BEFORE UPDATE ON `akun_rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_role`
--

CREATE TABLE `akun_role` (
  `id_role` int(11) NOT NULL,
  `nama_role` varchar(60) NOT NULL,
  `deskripsi` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Peran pengguna (15 aktor use case + Administrator Sistem).';

--
-- Dumping data for table `akun_role`
--

INSERT INTO `akun_role` (`id_role`, `nama_role`, `deskripsi`) VALUES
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
-- Table structure for table `akun_saldo_awal_akun`
--

CREATE TABLE `akun_saldo_awal_akun` (
  `kode_akun` varchar(10) NOT NULL,
  `tanggal_saldo` date NOT NULL COMMENT 'Tanggal saldo awal (sebelum jurnal pertama)',
  `saldo_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_kredit` decimal(15,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_sumber_peristiwa`
--

CREATE TABLE `akun_sumber_peristiwa` (
  `kode_peristiwa` varchar(20) NOT NULL COMMENT 'Mis. PD-INVOICE, PR-HPP',
  `siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan') NOT NULL,
  `kode_proses` varchar(10) NOT NULL COMMENT 'Kode proses flowchart (PD-4, PR-5, ...)',
  `deskripsi` varchar(150) NOT NULL,
  `keterangan_awal` varchar(100) NOT NULL COMMENT 'Awalan keterangan jurnal, ditambah no. dokumen',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Katalog peristiwa siklus yang menghasilkan jurnal otomatis.';

--
-- Dumping data for table `akun_sumber_peristiwa`
--

INSERT INTO `akun_sumber_peristiwa` (`kode_peristiwa`, `siklus`, `kode_proses`, `deskripsi`, `keterangan_awal`, `status_aktif`) VALUES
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
-- Table structure for table `akun_urutan_dokumen`
--

CREATE TABLE `akun_urutan_dokumen` (
  `prefix` varchar(10) NOT NULL,
  `periode` char(6) NOT NULL COMMENT 'YYYYMM',
  `terakhir` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Penghitung nomor dokumen otomatis (JU-YYYYMM-0001).';

--
-- Dumping data for table `akun_urutan_dokumen`
--

INSERT INTO `akun_urutan_dokumen` (`prefix`, `periode`, `terakhir`) VALUES
('JU', '202612', 3);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_antrean_bermasalah`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_antrean_bermasalah` (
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
-- Stand-in structure for view `akun_v_buku_besar_live`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_buku_besar_live` (
`kode_akun` varchar(10)
,`periode` char(7)
,`total_debit` decimal(37,2)
,`total_kredit` decimal(37,2)
,`saldo_awal` decimal(62,2)
,`saldo_akhir` decimal(61,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_jejak_sinkronisasi`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_jejak_sinkronisasi` (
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
-- Stand-in structure for view `akun_v_jurnal_umum_list`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_jurnal_umum_list` (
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
-- Stand-in structure for view `akun_v_laba_rugi`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_laba_rugi` (
`periode` char(7)
,`pendapatan` decimal(38,2)
,`beban` decimal(38,2)
,`laba_bersih` decimal(39,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_laporan_siklus_ringkas`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_laporan_siklus_ringkas` (
`periode` char(7)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`jumlah_jurnal` bigint(21)
,`nilai_transaksi` decimal(37,2)
,`status_validasi` varchar(13)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_mutasi_akun`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_mutasi_akun` (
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
-- Stand-in structure for view `akun_v_mutasi_bank_belum_cocok`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_mutasi_bank_belum_cocok` (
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
-- Stand-in structure for view `akun_v_neraca_saldo`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_neraca_saldo` (
`periode` char(7)
,`kode_akun` varchar(10)
,`nama_akun` varchar(100)
,`debit` decimal(39,2)
,`kredit` decimal(39,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_notifikasi_belum_dibaca`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_notifikasi_belum_dibaca` (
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
-- Stand-in structure for view `akun_v_penerimaan_per_siklus`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_penerimaan_per_siklus` (
`periode` char(7)
,`siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan')
,`penerimaan` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_ringkasan_dashboard`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_ringkasan_dashboard` (
`periode` char(7)
,`status_periode` enum('Terbuka','Dikunci')
,`total_jurnal` bigint(21)
,`jurnal_belum_diposting` bigint(21)
,`saldo_kas_bank` decimal(39,2)
,`selisih_rekonsiliasi` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `akun_v_status_siklus`
-- (See below for the actual view)
--
CREATE TABLE `akun_v_status_siklus` (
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
-- Indexes for table `akun_akun`
--
ALTER TABLE `akun_akun`
  ADD PRIMARY KEY (`kode_akun`),
  ADD KEY `fk_akun_induk` (`kode_induk`);

--
-- Indexes for table `akun_antrean_jurnal`
--
ALTER TABLE `akun_antrean_jurnal`
  ADD PRIMARY KEY (`id_antrean`),
  ADD UNIQUE KEY `uq_antrean_dok` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_antrean_status` (`status`,`tanggal`),
  ADD KEY `fk_antrean_jurnal` (`no_jurnal`),
  ADD KEY `fk_antrean_user` (`id_user_pengirim`);

--
-- Indexes for table `akun_antrean_komponen`
--
ALTER TABLE `akun_antrean_komponen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ak_komponen` (`id_antrean`,`komponen`),
  ADD KEY `fk_ak_akun` (`kode_akun`);

--
-- Indexes for table `akun_aturan_jurnal`
--
ALTER TABLE `akun_aturan_jurnal`
  ADD PRIMARY KEY (`id_aturan`),
  ADD UNIQUE KEY `uq_aturan_urut` (`kode_peristiwa`,`urutan`),
  ADD KEY `fk_aturan_akun` (`kode_akun`);

--
-- Indexes for table `akun_audit_log`
--
ALTER TABLE `akun_audit_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_audit_user_waktu` (`id_user`,`waktu`),
  ADD KEY `idx_audit_target` (`tabel_target`,`id_record`);

--
-- Indexes for table `akun_buku_besar`
--
ALTER TABLE `akun_buku_besar`
  ADD PRIMARY KEY (`id_bb`),
  ADD UNIQUE KEY `uq_bb_akun_periode` (`kode_akun`,`periode`);

--
-- Indexes for table `akun_detail_jurnal`
--
ALTER TABLE `akun_detail_jurnal`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dj_urutan` (`no_jurnal`,`urutan`),
  ADD KEY `idx_dj_akun` (`kode_akun`);

--
-- Indexes for table `akun_hak_akses`
--
ALTER TABLE `akun_hak_akses`
  ADD PRIMARY KEY (`id_hak`),
  ADD UNIQUE KEY `uq_hak_role_modul` (`id_role`,`modul`);

--
-- Indexes for table `akun_hasil_validasi_periode`
--
ALTER TABLE `akun_hasil_validasi_periode`
  ADD PRIMARY KEY (`id_hasil`),
  ADD UNIQUE KEY `uq_hvp` (`periode`,`kode_cek`),
  ADD KEY `fk_hvp_user` (`id_user`);

--
-- Indexes for table `akun_jurnal_umum`
--
ALTER TABLE `akun_jurnal_umum`
  ADD PRIMARY KEY (`no_jurnal`),
  ADD UNIQUE KEY `uq_ju_peristiwa` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_ju_periode` (`periode`,`siklus`,`status_posting`),
  ADD KEY `idx_ju_ref_bank` (`no_referensi_bank`),
  ADD KEY `fk_ju_asal` (`no_jurnal_asal`),
  ADD KEY `fk_ju_user` (`id_user`),
  ADD KEY `fk_ju_user_posting` (`id_user_posting`);

--
-- Indexes for table `akun_laporan_siklus`
--
ALTER TABLE `akun_laporan_siklus`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uq_laporan` (`jenis_laporan`,`siklus`,`periode`),
  ADD KEY `fk_lap_penyusun` (`id_user_penyusun`),
  ADD KEY `fk_lap_validator` (`id_user_validator`);

--
-- Indexes for table `akun_mutasi_bank`
--
ALTER TABLE `akun_mutasi_bank`
  ADD PRIMARY KEY (`id_mutasi_bank`),
  ADD KEY `idx_mb_rek_tgl` (`id_rekening`,`tanggal`),
  ADD KEY `idx_mb_status` (`status_cocok`),
  ADD KEY `fk_mb_upload` (`id_upload`),
  ADD KEY `fk_mb_jurnal` (`no_jurnal`);

--
-- Indexes for table `akun_notifikasi`
--
ALTER TABLE `akun_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `akun_pengguna`
--
ALTER TABLE `akun_pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_pengguna_username` (`username`),
  ADD KEY `fk_pengguna_role` (`id_role`);

--
-- Indexes for table `akun_periode_akuntansi`
--
ALTER TABLE `akun_periode_akuntansi`
  ADD PRIMARY KEY (`periode`),
  ADD KEY `fk_periode_user_kunci` (`id_user_kunci`);

--
-- Indexes for table `akun_rekening_bank`
--
ALTER TABLE `akun_rekening_bank`
  ADD PRIMARY KEY (`id_rekening`),
  ADD UNIQUE KEY `uq_rekening_no` (`no_rekening`),
  ADD KEY `fk_rek_akun` (`kode_akun`);

--
-- Indexes for table `akun_rekening_koran_upload`
--
ALTER TABLE `akun_rekening_koran_upload`
  ADD PRIMARY KEY (`id_upload`),
  ADD KEY `idx_rku_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rku_user` (`id_user`);

--
-- Indexes for table `akun_rekonsiliasi_kas_bank`
--
ALTER TABLE `akun_rekonsiliasi_kas_bank`
  ADD PRIMARY KEY (`id_rekonsiliasi`),
  ADD UNIQUE KEY `uq_rekon_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rekon_kasir` (`id_user_kasir`),
  ADD KEY `fk_rekon_akuntansi` (`id_user_akuntansi`);

--
-- Indexes for table `akun_role`
--
ALTER TABLE `akun_role`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `uq_role_nama` (`nama_role`);

--
-- Indexes for table `akun_saldo_awal_akun`
--
ALTER TABLE `akun_saldo_awal_akun`
  ADD PRIMARY KEY (`kode_akun`);

--
-- Indexes for table `akun_sumber_peristiwa`
--
ALTER TABLE `akun_sumber_peristiwa`
  ADD PRIMARY KEY (`kode_peristiwa`);

--
-- Indexes for table `akun_urutan_dokumen`
--
ALTER TABLE `akun_urutan_dokumen`
  ADD PRIMARY KEY (`prefix`,`periode`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akun_antrean_jurnal`
--
ALTER TABLE `akun_antrean_jurnal`
  MODIFY `id_antrean` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `akun_antrean_komponen`
--
ALTER TABLE `akun_antrean_komponen`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_aturan_jurnal`
--
ALTER TABLE `akun_aturan_jurnal`
  MODIFY `id_aturan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `akun_audit_log`
--
ALTER TABLE `akun_audit_log`
  MODIFY `id_log` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `akun_buku_besar`
--
ALTER TABLE `akun_buku_besar`
  MODIFY `id_bb` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `akun_detail_jurnal`
--
ALTER TABLE `akun_detail_jurnal`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_hak_akses`
--
ALTER TABLE `akun_hak_akses`
  MODIFY `id_hak` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `akun_hasil_validasi_periode`
--
ALTER TABLE `akun_hasil_validasi_periode`
  MODIFY `id_hasil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `akun_laporan_siklus`
--
ALTER TABLE `akun_laporan_siklus`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_mutasi_bank`
--
ALTER TABLE `akun_mutasi_bank`
  MODIFY `id_mutasi_bank` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_notifikasi`
--
ALTER TABLE `akun_notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_pengguna`
--
ALTER TABLE `akun_pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `akun_rekening_bank`
--
ALTER TABLE `akun_rekening_bank`
  MODIFY `id_rekening` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `akun_rekening_koran_upload`
--
ALTER TABLE `akun_rekening_koran_upload`
  MODIFY `id_upload` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `akun_rekonsiliasi_kas_bank`
--
ALTER TABLE `akun_rekonsiliasi_kas_bank`
  MODIFY `id_rekonsiliasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_role`
--
ALTER TABLE `akun_role`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_antrean_bermasalah`
--
DROP TABLE IF EXISTS `akun_v_antrean_bermasalah`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_antrean_bermasalah`  AS SELECT `q`.`id_antrean` AS `id_antrean`, `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `q`.`no_referensi` AS `no_referensi`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`pesan_error` AS `pesan_error`, `q`.`percobaan` AS `percobaan`, `q`.`diterima_at` AS `diterima_at` FROM (`akun_antrean_jurnal` `q` join `akun_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) WHERE `q`.`status` <> 'Berhasil' ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_buku_besar_live`
--
DROP TABLE IF EXISTS `akun_v_buku_besar_live`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_buku_besar_live`  AS SELECT `x`.`kode_akun` AS `kode_akun`, `x`.`periode` AS `periode`, `x`.`total_debit` AS `total_debit`, `x`.`total_kredit` AS `total_kredit`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) - `x`.`mutasi` AS `saldo_awal`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) AS `saldo_akhir` FROM (select `d`.`kode_akun` AS `kode_akun`,`j`.`periode` AS `periode`,sum(`d`.`debit`) AS `total_debit`,sum(`d`.`kredit`) AS `total_kredit`,sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) AS `mutasi`,coalesce(max(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) AS `saldo_pembuka` from (((`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `akun_saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) group by `d`.`kode_akun`,`j`.`periode`) AS `x` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_jejak_sinkronisasi`
--
DROP TABLE IF EXISTS `akun_v_jejak_sinkronisasi`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_jejak_sinkronisasi`  AS SELECT `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `e`.`kode_proses` AS `kode_proses`, `q`.`no_referensi` AS `no_dokumen_sumber`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`no_jurnal` AS `no_jurnal`, `j`.`status_posting` AS `status_posting`, `q`.`diproses_at` AS `diproses_at` FROM ((`akun_antrean_jurnal` `q` join `akun_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) left join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `q`.`no_jurnal`)) ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_jurnal_umum_list`
--
DROP TABLE IF EXISTS `akun_v_jurnal_umum_list`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_jurnal_umum_list`  AS SELECT `j`.`no_jurnal` AS `no_jurnal`, `j`.`tanggal` AS `tanggal`, `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, `j`.`sumber` AS `sumber`, `j`.`no_referensi` AS `no_referensi`, `j`.`keterangan` AS `keterangan`, coalesce(sum(`d`.`debit`),0) AS `total_debit`, coalesce(sum(`d`.`kredit`),0) AS `total_kredit`, count(`d`.`id_detail`) AS `jumlah_baris`, `j`.`status_posting` AS `status_posting`, `j`.`id_user` AS `id_user` FROM (`akun_jurnal_umum` `j` left join `akun_detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) GROUP BY `j`.`no_jurnal`, `j`.`tanggal`, `j`.`periode`, `j`.`siklus`, `j`.`sumber`, `j`.`no_referensi`, `j`.`keterangan`, `j`.`status_posting`, `j`.`id_user` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_laba_rugi`
--
DROP TABLE IF EXISTS `akun_v_laba_rugi`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_laba_rugi`  AS SELECT `j`.`periode` AS `periode`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) AS `pendapatan`, sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `beban`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) - sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `laba_bersih` FROM ((`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) GROUP BY `j`.`periode` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_laporan_siklus_ringkas`
--
DROP TABLE IF EXISTS `akun_v_laporan_siklus_ringkas`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_laporan_siklus_ringkas`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, count(distinct `j`.`no_jurnal`) AS `jumlah_jurnal`, sum(`d`.`debit`) AS `nilai_transaksi`, coalesce(`l`.`status_validasi`,'Draft') AS `status_validasi` FROM ((`akun_jurnal_umum` `j` join `akun_detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) left join `akun_laporan_siklus` `l` on(`l`.`siklus` = `j`.`siklus` and `l`.`periode` = `j`.`periode` and `l`.`jenis_laporan` = 'Laporan Siklus')) WHERE `j`.`status_posting` = 'Posted' AND `j`.`siklus` <> 'Penutupan' GROUP BY `j`.`periode`, `j`.`siklus`, `l`.`status_validasi` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_mutasi_akun`
--
DROP TABLE IF EXISTS `akun_v_mutasi_akun`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_mutasi_akun`  AS SELECT `d`.`kode_akun` AS `kode_akun`, `a`.`nama_akun` AS `nama_akun`, `j`.`periode` AS `periode`, `j`.`tanggal` AS `tanggal`, `j`.`no_jurnal` AS `no_jurnal`, `d`.`urutan` AS `urutan`, `j`.`keterangan` AS `keterangan`, `d`.`debit` AS `debit`, `d`.`kredit` AS `kredit`, coalesce(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`),0) + sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) over ( partition by `d`.`kode_akun` order by `j`.`tanggal`,`j`.`no_jurnal`,`d`.`urutan` rows between  unbounded  preceding and  current row ) AS `saldo` FROM (((`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `akun_saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_mutasi_bank_belum_cocok`
--
DROP TABLE IF EXISTS `akun_v_mutasi_bank_belum_cocok`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_mutasi_bank_belum_cocok`  AS SELECT `m`.`id_mutasi_bank` AS `id_mutasi_bank`, `m`.`id_rekening` AS `id_rekening`, date_format(`m`.`tanggal`,'%Y-%m') AS `periode`, `m`.`tanggal` AS `tanggal`, `m`.`uraian` AS `uraian`, `m`.`nominal` AS `nominal`, `m`.`no_jurnal` AS `no_jurnal`, `m`.`status_cocok` AS `status_cocok` FROM `akun_mutasi_bank` AS `m` WHERE `m`.`status_cocok` <> 'Cocok' ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_neraca_saldo`
--
DROP TABLE IF EXISTS `akun_v_neraca_saldo`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_neraca_saldo`  AS SELECT `t`.`periode` AS `periode`, `t`.`kode_akun` AS `kode_akun`, `t`.`nama_akun` AS `nama_akun`, greatest(`t`.`net`,0) AS `debit`, greatest(-`t`.`net`,0) AS `kredit` FROM (select `p`.`periode` AS `periode`,`a`.`kode_akun` AS `kode_akun`,`a`.`nama_akun` AS `nama_akun`,coalesce((select sum(`d`.`debit` - `d`.`kredit`) from (`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) where `d`.`kode_akun` = `a`.`kode_akun`),0) + coalesce((select `s`.`saldo_debit` - `s`.`saldo_kredit` from `akun_saldo_awal_akun` `s` where `s`.`kode_akun` = `a`.`kode_akun`),0) AS `net` from (`akun_periode_akuntansi` `p` join `akun_akun` `a`) where `a`.`tipe` = 'Detail') AS `t` WHERE `t`.`net` <> 0 ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `akun_v_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_notifikasi_belum_dibaca`  AS SELECT `akun_notifikasi`.`id_notifikasi` AS `id_notifikasi`, `akun_notifikasi`.`id_user_penerima` AS `id_user_penerima`, `akun_notifikasi`.`judul` AS `judul`, `akun_notifikasi`.`pesan` AS `pesan`, `akun_notifikasi`.`jenis` AS `jenis`, `akun_notifikasi`.`no_referensi` AS `no_referensi`, `akun_notifikasi`.`created_at` AS `created_at` FROM `akun_notifikasi` WHERE `akun_notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_penerimaan_per_siklus`
--
DROP TABLE IF EXISTS `akun_v_penerimaan_per_siklus`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_penerimaan_per_siklus`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, sum(`d`.`debit`) AS `penerimaan` FROM ((`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `akun_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1)) GROUP BY `j`.`periode`, `j`.`siklus` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_ringkasan_dashboard`
--
DROP TABLE IF EXISTS `akun_v_ringkasan_dashboard`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_ringkasan_dashboard`  AS SELECT `p`.`periode` AS `periode`, `p`.`status` AS `status_periode`, (select count(0) from `akun_jurnal_umum` `j` where `j`.`periode` = `p`.`periode`) AS `total_jurnal`, (select count(0) from `akun_jurnal_umum` `j` where `j`.`periode` = `p`.`periode` and `j`.`status_posting` = 'Draft') AS `jurnal_belum_diposting`, (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)),0) from ((`akun_detail_jurnal` `d` join `akun_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) join `akun_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1))) + (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) from (`akun_saldo_awal_akun` `s` join `akun_akun` `a` on(`a`.`kode_akun` = `s`.`kode_akun` and `a`.`kas_bank` = 1))) AS `saldo_kas_bank`, (select coalesce(sum(abs(`r`.`selisih`)),0) from `akun_rekonsiliasi_kas_bank` `r` where `r`.`periode` = `p`.`periode`) AS `selisih_rekonsiliasi` FROM `akun_periode_akuntansi` AS `p` ;

-- --------------------------------------------------------

--
-- Structure for view `akun_v_status_siklus`
--
DROP TABLE IF EXISTS `akun_v_status_siklus`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `akun_v_status_siklus`  AS SELECT `p`.`periode` AS `periode`, `s`.`siklus` AS `siklus`, CASE WHEN coalesce(`a`.`total`,0) = 0 AND coalesce(`j`.`total`,0) = 0 THEN 'Belum' WHEN coalesce(`a`.`belum`,0) = 0 THEN 'Selesai' ELSE 'Berjalan' END AS `status_siklus`, coalesce(`a`.`total`,0) AS `peristiwa_diterima`, coalesce(`a`.`belum`,0) AS `peristiwa_belum_jurnal`, coalesce(`j`.`total`,0) AS `jurnal_total` FROM (((`akun_periode_akuntansi` `p` join (select distinct `akun_sumber_peristiwa`.`siklus` AS `siklus` from `akun_sumber_peristiwa` where `akun_sumber_peristiwa`.`siklus` <> 'Penutupan') `s`) left join (select date_format(`q`.`tanggal`,'%Y-%m') AS `periode`,`e`.`siklus` AS `siklus`,count(0) AS `total`,sum(`q`.`status` <> 'Berhasil') AS `belum` from (`akun_antrean_jurnal` `q` join `akun_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) group by date_format(`q`.`tanggal`,'%Y-%m'),`e`.`siklus`) `a` on(`a`.`periode` = `p`.`periode` and `a`.`siklus` = `s`.`siklus`)) left join (select `akun_jurnal_umum`.`periode` AS `periode`,`akun_jurnal_umum`.`siklus` AS `siklus`,count(0) AS `total` from `akun_jurnal_umum` group by `akun_jurnal_umum`.`periode`,`akun_jurnal_umum`.`siklus`) `j` on(`j`.`periode` = `p`.`periode` and `j`.`siklus` = `s`.`siklus`))union all select `p`.`periode` AS `periode`,'Penutupan' AS `Penutupan`,if(`p`.`status` = 'Dikunci','Selesai','Belum') AS `IF(p.status = 'Dikunci', 'Selesai', 'Belum')`,0 AS `0`,0 AS `0`,0 AS `0` from `akun_periode_akuntansi` `p`  ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akun_akun`
--
ALTER TABLE `akun_akun`
  ADD CONSTRAINT `akun_fk_akun_induk` FOREIGN KEY (`kode_induk`) REFERENCES `akun_akun` (`kode_akun`);

--
-- Constraints for table `akun_antrean_jurnal`
--
ALTER TABLE `akun_antrean_jurnal`
  ADD CONSTRAINT `akun_fk_antrean_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `akun_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `akun_fk_antrean_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `akun_sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `akun_fk_antrean_user` FOREIGN KEY (`id_user_pengirim`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_antrean_komponen`
--
ALTER TABLE `akun_antrean_komponen`
  ADD CONSTRAINT `akun_fk_ak_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`),
  ADD CONSTRAINT `akun_fk_ak_antrean` FOREIGN KEY (`id_antrean`) REFERENCES `akun_antrean_jurnal` (`id_antrean`);

--
-- Constraints for table `akun_aturan_jurnal`
--
ALTER TABLE `akun_aturan_jurnal`
  ADD CONSTRAINT `akun_fk_aturan_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`),
  ADD CONSTRAINT `akun_fk_aturan_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `akun_sumber_peristiwa` (`kode_peristiwa`);

--
-- Constraints for table `akun_audit_log`
--
ALTER TABLE `akun_audit_log`
  ADD CONSTRAINT `akun_fk_audit_user` FOREIGN KEY (`id_user`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_buku_besar`
--
ALTER TABLE `akun_buku_besar`
  ADD CONSTRAINT `akun_fk_bb_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`);

--
-- Constraints for table `akun_detail_jurnal`
--
ALTER TABLE `akun_detail_jurnal`
  ADD CONSTRAINT `akun_fk_dj_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`),
  ADD CONSTRAINT `akun_fk_dj_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `akun_jurnal_umum` (`no_jurnal`);

--
-- Constraints for table `akun_hak_akses`
--
ALTER TABLE `akun_hak_akses`
  ADD CONSTRAINT `akun_fk_hak_role` FOREIGN KEY (`id_role`) REFERENCES `akun_role` (`id_role`);

--
-- Constraints for table `akun_hasil_validasi_periode`
--
ALTER TABLE `akun_hasil_validasi_periode`
  ADD CONSTRAINT `akun_fk_hvp_user` FOREIGN KEY (`id_user`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_jurnal_umum`
--
ALTER TABLE `akun_jurnal_umum`
  ADD CONSTRAINT `akun_fk_ju_asal` FOREIGN KEY (`no_jurnal_asal`) REFERENCES `akun_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `akun_fk_ju_periode` FOREIGN KEY (`periode`) REFERENCES `akun_periode_akuntansi` (`periode`),
  ADD CONSTRAINT `akun_fk_ju_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `akun_sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `akun_fk_ju_user` FOREIGN KEY (`id_user`) REFERENCES `akun_pengguna` (`id_user`),
  ADD CONSTRAINT `akun_fk_ju_user_posting` FOREIGN KEY (`id_user_posting`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_laporan_siklus`
--
ALTER TABLE `akun_laporan_siklus`
  ADD CONSTRAINT `akun_fk_lap_penyusun` FOREIGN KEY (`id_user_penyusun`) REFERENCES `akun_pengguna` (`id_user`),
  ADD CONSTRAINT `akun_fk_lap_validator` FOREIGN KEY (`id_user_validator`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_mutasi_bank`
--
ALTER TABLE `akun_mutasi_bank`
  ADD CONSTRAINT `akun_fk_mb_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `akun_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `akun_fk_mb_rek` FOREIGN KEY (`id_rekening`) REFERENCES `akun_rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `akun_fk_mb_upload` FOREIGN KEY (`id_upload`) REFERENCES `akun_rekening_koran_upload` (`id_upload`);

--
-- Constraints for table `akun_notifikasi`
--
ALTER TABLE `akun_notifikasi`
  ADD CONSTRAINT `akun_fk_notifikasi_user` FOREIGN KEY (`id_user_penerima`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_pengguna`
--
ALTER TABLE `akun_pengguna`
  ADD CONSTRAINT `akun_fk_pengguna_role` FOREIGN KEY (`id_role`) REFERENCES `akun_role` (`id_role`);

--
-- Constraints for table `akun_periode_akuntansi`
--
ALTER TABLE `akun_periode_akuntansi`
  ADD CONSTRAINT `akun_fk_periode_user_kunci` FOREIGN KEY (`id_user_kunci`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_rekening_bank`
--
ALTER TABLE `akun_rekening_bank`
  ADD CONSTRAINT `akun_fk_rek_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`);

--
-- Constraints for table `akun_rekening_koran_upload`
--
ALTER TABLE `akun_rekening_koran_upload`
  ADD CONSTRAINT `akun_fk_rku_rek` FOREIGN KEY (`id_rekening`) REFERENCES `akun_rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `akun_fk_rku_user` FOREIGN KEY (`id_user`) REFERENCES `akun_pengguna` (`id_user`);

--
-- Constraints for table `akun_rekonsiliasi_kas_bank`
--
ALTER TABLE `akun_rekonsiliasi_kas_bank`
  ADD CONSTRAINT `akun_fk_rekon_akuntansi` FOREIGN KEY (`id_user_akuntansi`) REFERENCES `akun_pengguna` (`id_user`),
  ADD CONSTRAINT `akun_fk_rekon_kasir` FOREIGN KEY (`id_user_kasir`) REFERENCES `akun_pengguna` (`id_user`),
  ADD CONSTRAINT `akun_fk_rekon_rek` FOREIGN KEY (`id_rekening`) REFERENCES `akun_rekening_bank` (`id_rekening`);

--
-- Constraints for table `akun_saldo_awal_akun`
--
ALTER TABLE `akun_saldo_awal_akun`
  ADD CONSTRAINT `akun_fk_sa_akun` FOREIGN KEY (`kode_akun`) REFERENCES `akun_akun` (`kode_akun`);

DELIMITER $$
--
-- Events
--
CREATE EVENT `ev_sinkron_akuntansi` ON SCHEDULE EVERY 5 MINUTE STARTS '2026-12-09 17:57:52' ON COMPLETION NOT PRESERVE DISABLE COMMENT 'Sinkronisasi siklus ke jurnal otomatis dan ulang antrean tertund' DO BEGIN
  CALL akun_sp_sinkron_produksi(NULL);
  CALL akun_sp_proses_antrean_tertunda();
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


SET FOREIGN_KEY_CHECKS=1;
