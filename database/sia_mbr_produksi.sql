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
-- Table structure for table `bahan_baku`
--

CREATE TABLE `bahan_baku` (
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
-- Dumping data for table `bahan_baku`
--

INSERT INTO `bahan_baku` (`id_bahan`, `nama_bahan`, `kategori`, `satuan`, `stok_saat_ini`, `stok_minimum`, `harga_rata_rata`, `lokasi_gudang`, `status_aktif`) VALUES
('BHN-0001', 'Susu Sapi Segar', 'Susu', 'Liter', 999.00, 200.00, 9500.00, 'Gudang Dingin A', 1),
('BHN-0002', 'Enzim Rennet & Kultur', 'Bahan Pembuat Keju', 'Kg', 78.00, 10.00, 125000.00, 'Gudang Bahan B', 1),
('BHN-0003', 'Garam Halus Industri', 'Lainnya', 'Kg', 200.00, 30.00, 8000.00, 'Gudang Bahan B', 1),
('BHN-0004', 'Karton & Foil Kemasan', 'Kemasan', 'Pcs', 1999.00, 300.00, 2500.00, 'Gudang Kemasan C', 1);

-- --------------------------------------------------------

--
-- Table structure for table `barang_jadi`
--

CREATE TABLE `barang_jadi` (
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
-- Dumping data for table `barang_jadi`
--

INSERT INTO `barang_jadi` (`id_barang`, `nama_produk`, `varian`, `satuan`, `stok_saat_ini`, `harga_jual`, `hpp_per_unit`, `status_aktif`) VALUES
('BRG-0001', 'Prochiz Cheddar', '160g', 'Box', 11, 18500.00, 21000.00, 1),
('BRG-0002', 'Prochiz Gold', '160g', 'Box', 3, 16000.00, 2500.00, 1),
('BRG-0003', 'Prochiz Spready', '160g', 'Cup', 2, 17500.00, 620000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `biaya_produksi`
--

CREATE TABLE `biaya_produksi` (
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
-- Table structure for table `bom`
--

CREATE TABLE `bom` (
  `id_bom` int(11) NOT NULL,
  `id_barang` varchar(10) NOT NULL,
  `versi` varchar(10) NOT NULL,
  `tanggal_berlaku` date NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bom`
--

INSERT INTO `bom` (`id_bom`, `id_barang`, `versi`, `tanggal_berlaku`, `status_aktif`) VALUES
(1, 'BRG-0001', '1.0', '2026-12-07', 1);

-- --------------------------------------------------------

--
-- Table structure for table `detail_bom`
--

CREATE TABLE `detail_bom` (
  `id_detail` int(11) NOT NULL,
  `id_bom` int(11) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_per_batch` decimal(12,3) NOT NULL,
  `satuan` varchar(10) NOT NULL
) ;

--
-- Dumping data for table `detail_bom`
--

INSERT INTO `detail_bom` (`id_detail`, `id_bom`, `id_bahan`, `qty_per_batch`, `satuan`) VALUES
(1, 1, 'BHN-0002', 1.000, 'Kg');

-- --------------------------------------------------------

--
-- Table structure for table `detail_jam_kerja_tkl`
--

CREATE TABLE `detail_jam_kerja_tkl` (
  `id_detail` int(11) NOT NULL,
  `no_jam_kerja` varchar(20) NOT NULL,
  `id_karyawan` varchar(10) NOT NULL,
  `jam_kerja` decimal(5,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_permintaan_bahan`
--

CREATE TABLE `detail_permintaan_bahan` (
  `id_detail` int(11) NOT NULL,
  `no_pb` varchar(20) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_diminta` decimal(12,2) NOT NULL,
  `qty_dikeluarkan` decimal(12,2) DEFAULT NULL,
  `harga_satuan` decimal(15,2) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `hpp_produksi`
--

CREATE TABLE `hpp_produksi` (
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
-- Table structure for table `jam_kerja_tkl`
--

CREATE TABLE `jam_kerja_tkl` (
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
-- Table structure for table `mutasi_stok`
--

CREATE TABLE `mutasi_stok` (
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
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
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
-- Table structure for table `pemeriksaan_mutu`
--

CREATE TABLE `pemeriksaan_mutu` (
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
-- Triggers `pemeriksaan_mutu`
--
DELIMITER $$
CREATE TRIGGER `trg_pm_ai` AFTER INSERT ON `pemeriksaan_mutu` FOR EACH ROW BEGIN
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
CREATE TRIGGER `trg_pm_bi` BEFORE INSERT ON `pemeriksaan_mutu` FOR EACH ROW BEGIN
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
-- Table structure for table `penerimaan_barang_jadi`
--

CREATE TABLE `penerimaan_barang_jadi` (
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
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `peran` varchar(50) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_user`, `nama_lengkap`, `username`, `password`, `peran`, `status_aktif`) VALUES
(1, 'Soekarno Hatta', 'produksi', '123', 'Staff Produksi', 1),
(2, 'Soeharto', 'gudang', '123', 'Staff Gudang', 1),
(3, 'Bahrudin', 'qc', '123', 'Staff QC', 1),
(4, 'Joko Widodo', 'manajer', '123', 'Manajer Produksi', 1),
(5, 'Prabowo', 'akutansi', '123', 'Staff Akuntansi', 1);

-- --------------------------------------------------------

--
-- Table structure for table `perintah_produksi`
--

CREATE TABLE `perintah_produksi` (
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
-- Triggers `perintah_produksi`
--
DELIMITER $$
CREATE TRIGGER `trg_pp_bu` BEFORE UPDATE ON `perintah_produksi` FOR EACH ROW BEGIN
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
-- Table structure for table `permintaan_bahan`
--

CREATE TABLE `permintaan_bahan` (
  `no_pb` varchar(20) NOT NULL COMMENT 'Format PB-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `status_pb` enum('Diajukan','Dikeluarkan','Ditolak') NOT NULL DEFAULT 'Diajukan',
  `id_user_produksi` int(11) NOT NULL COMMENT 'Pemohon',
  `id_user_gudang` int(11) DEFAULT NULL COMMENT 'Staff Gudang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tarif_pembebanan`
--

CREATE TABLE `tarif_pembebanan` (
  `id_tarif` int(11) NOT NULL,
  `jenis` enum('TKL','BOP') NOT NULL,
  `dasar_pembebanan` varchar(30) DEFAULT NULL,
  `tarif` decimal(15,2) NOT NULL,
  `berlaku_mulai` date NOT NULL
) ;

--
-- Dumping data for table `tarif_pembebanan`
--

INSERT INTO `tarif_pembebanan` (`id_tarif`, `jenis`, `dasar_pembebanan`, `tarif`, `berlaku_mulai`) VALUES
(1, 'TKL', 'Jam Kerja Langsung', 25000.00, '2026-01-01'),
(2, 'BOP', 'Jam Kerja Langsung', 15000.00, '2026-01-01');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_antrean_persetujuan`
-- (See below for the actual view)
--
CREATE TABLE `v_antrean_persetujuan` (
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
-- Stand-in structure for view `v_notifikasi_belum_dibaca`
-- (See below for the actual view)
--
CREATE TABLE `v_notifikasi_belum_dibaca` (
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
-- Stand-in structure for view `v_stok_menipis`
-- (See below for the actual view)
--
CREATE TABLE `v_stok_menipis` (
`id_bahan` varchar(10)
,`nama_bahan` varchar(100)
,`satuan` varchar(10)
,`stok_saat_ini` decimal(12,2)
,`stok_minimum` decimal(12,2)
,`kekurangan` decimal(13,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_total_jam_kerja_perintah`
-- (See below for the actual view)
--
CREATE TABLE `v_total_jam_kerja_perintah` (
`no_perintah` varchar(20)
,`jumlah_karyawan` bigint(21)
,`total_jam_kerja` decimal(27,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_antrean_persetujuan`
--
DROP TABLE IF EXISTS `v_antrean_persetujuan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_antrean_persetujuan`  AS SELECT 'Perintah Produksi' AS `jenis`, `p`.`no_perintah` AS `no_dokumen`, `p`.`tanggal` AS `tanggal`, `b`.`nama_produk` AS `nama_produk`, `p`.`qty_rencana` AS `qty`, `p`.`id_user_produksi` AS `id_pengaju`, `p`.`status_persetujuan` AS `status_persetujuan` FROM (`perintah_produksi` `p` join `barang_jadi` `b` on(`b`.`id_barang` = `p`.`id_barang`)) WHERE `p`.`status_persetujuan` = 'Menunggu'union all select 'Penerimaan Barang Jadi' AS `Penerimaan Barang Jadi`,`r`.`no_pbj` AS `no_pbj`,`r`.`tanggal` AS `tanggal`,`b`.`nama_produk` AS `nama_produk`,`r`.`qty_diterima` AS `qty_diterima`,`r`.`id_user_gudang` AS `id_user_gudang`,`r`.`status_persetujuan` AS `status_persetujuan` from (`penerimaan_barang_jadi` `r` join `barang_jadi` `b` on(`b`.`id_barang` = `r`.`id_barang`)) where `r`.`status_persetujuan` = 'Menunggu'  ;

-- --------------------------------------------------------

--
-- Structure for view `v_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `v_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_notifikasi_belum_dibaca`  AS SELECT `notifikasi`.`id_notifikasi` AS `id_notifikasi`, `notifikasi`.`id_user_penerima` AS `id_user_penerima`, `notifikasi`.`judul` AS `judul`, `notifikasi`.`pesan` AS `pesan`, `notifikasi`.`jenis` AS `jenis`, `notifikasi`.`no_referensi` AS `no_referensi`, `notifikasi`.`created_at` AS `created_at` FROM `notifikasi` WHERE `notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_stok_menipis`
--
DROP TABLE IF EXISTS `v_stok_menipis`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_stok_menipis`  AS SELECT `bahan_baku`.`id_bahan` AS `id_bahan`, `bahan_baku`.`nama_bahan` AS `nama_bahan`, `bahan_baku`.`satuan` AS `satuan`, `bahan_baku`.`stok_saat_ini` AS `stok_saat_ini`, `bahan_baku`.`stok_minimum` AS `stok_minimum`, `bahan_baku`.`stok_minimum`- `bahan_baku`.`stok_saat_ini` AS `kekurangan` FROM `bahan_baku` WHERE `bahan_baku`.`status_aktif` = 1 AND `bahan_baku`.`stok_saat_ini` < `bahan_baku`.`stok_minimum` ;

-- --------------------------------------------------------

--
-- Structure for view `v_total_jam_kerja_perintah`
--
DROP TABLE IF EXISTS `v_total_jam_kerja_perintah`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_total_jam_kerja_perintah`  AS SELECT `h`.`no_perintah` AS `no_perintah`, count(distinct `d`.`id_karyawan`) AS `jumlah_karyawan`, sum(`d`.`jam_kerja`) AS `total_jam_kerja` FROM (`jam_kerja_tkl` `h` join `detail_jam_kerja_tkl` `d` on(`d`.`no_jam_kerja` = `h`.`no_jam_kerja`)) WHERE `h`.`status_integrasi` = 'Tersedia' GROUP BY `h`.`no_perintah` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD PRIMARY KEY (`id_bahan`);

--
-- Indexes for table `barang_jadi`
--
ALTER TABLE `barang_jadi`
  ADD PRIMARY KEY (`id_barang`);

--
-- Indexes for table `biaya_produksi`
--
ALTER TABLE `biaya_produksi`
  ADD PRIMARY KEY (`id_biaya`),
  ADD KEY `fk_biaya_produksi_no_perintah` (`no_perintah`);

--
-- Indexes for table `bom`
--
ALTER TABLE `bom`
  ADD PRIMARY KEY (`id_bom`),
  ADD UNIQUE KEY `uq_bom_barang_versi` (`id_barang`,`versi`),
  ADD UNIQUE KEY `uq_bom_id_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `detail_bom`
--
ALTER TABLE `detail_bom`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dbom_bahan` (`id_bom`,`id_bahan`),
  ADD KEY `fk_detail_bom_id_bahan` (`id_bahan`);

--
-- Indexes for table `detail_jam_kerja_tkl`
--
ALTER TABLE `detail_jam_kerja_tkl`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_jk_karyawan` (`no_jam_kerja`,`id_karyawan`);

--
-- Indexes for table `detail_permintaan_bahan`
--
ALTER TABLE `detail_permintaan_bahan`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dpb_bahan` (`no_pb`,`id_bahan`),
  ADD KEY `fk_detail_permintaan_bahan_id_bahan` (`id_bahan`);

--
-- Indexes for table `hpp_produksi`
--
ALTER TABLE `hpp_produksi`
  ADD PRIMARY KEY (`id_hpp`),
  ADD UNIQUE KEY `uq_hpp_perintah` (`no_perintah`);

--
-- Indexes for table `jam_kerja_tkl`
--
ALTER TABLE `jam_kerja_tkl`
  ADD PRIMARY KEY (`no_jam_kerja`),
  ADD KEY `idx_jk_perintah` (`no_perintah`);

--
-- Indexes for table `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD PRIMARY KEY (`id_mutasi`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `pemeriksaan_mutu`
--
ALTER TABLE `pemeriksaan_mutu`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD KEY `fk_pemeriksaan_mutu_no_perintah` (`no_perintah`);

--
-- Indexes for table `penerimaan_barang_jadi`
--
ALTER TABLE `penerimaan_barang_jadi`
  ADD PRIMARY KEY (`no_pbj`),
  ADD KEY `fk_penerimaan_barang_jadi_no_perintah` (`no_perintah`),
  ADD KEY `fk_penerimaan_barang_jadi_id_barang` (`id_barang`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `perintah_produksi`
--
ALTER TABLE `perintah_produksi`
  ADD PRIMARY KEY (`no_perintah`),
  ADD KEY `fk_perintah_produksi_id_barang` (`id_barang`),
  ADD KEY `fk_pp_bom_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `permintaan_bahan`
--
ALTER TABLE `permintaan_bahan`
  ADD PRIMARY KEY (`no_pb`),
  ADD KEY `fk_permintaan_bahan_no_perintah` (`no_perintah`);

--
-- Indexes for table `tarif_pembebanan`
--
ALTER TABLE `tarif_pembebanan`
  ADD PRIMARY KEY (`id_tarif`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `biaya_produksi`
--
ALTER TABLE `biaya_produksi`
  MODIFY `id_biaya` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bom`
--
ALTER TABLE `bom`
  MODIFY `id_bom` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_bom`
--
ALTER TABLE `detail_bom`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_jam_kerja_tkl`
--
ALTER TABLE `detail_jam_kerja_tkl`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_permintaan_bahan`
--
ALTER TABLE `detail_permintaan_bahan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hpp_produksi`
--
ALTER TABLE `hpp_produksi`
  MODIFY `id_hpp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  MODIFY `id_mutasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pemeriksaan_mutu`
--
ALTER TABLE `pemeriksaan_mutu`
  MODIFY `id_pemeriksaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tarif_pembebanan`
--
ALTER TABLE `tarif_pembebanan`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `biaya_produksi`
--
ALTER TABLE `biaya_produksi`
  ADD CONSTRAINT `fk_biaya_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);

--
-- Constraints for table `bom`
--
ALTER TABLE `bom`
  ADD CONSTRAINT `fk_bom_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_jadi` (`id_barang`);

--
-- Constraints for table `detail_bom`
--
ALTER TABLE `detail_bom`
  ADD CONSTRAINT `fk_detail_bom_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `fk_detail_bom_id_bom` FOREIGN KEY (`id_bom`) REFERENCES `bom` (`id_bom`);

--
-- Constraints for table `detail_jam_kerja_tkl`
--
ALTER TABLE `detail_jam_kerja_tkl`
  ADD CONSTRAINT `fk_detail_jam_kerja_tkl_no_jam_kerja` FOREIGN KEY (`no_jam_kerja`) REFERENCES `jam_kerja_tkl` (`no_jam_kerja`);

--
-- Constraints for table `detail_permintaan_bahan`
--
ALTER TABLE `detail_permintaan_bahan`
  ADD CONSTRAINT `fk_detail_permintaan_bahan_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `fk_detail_permintaan_bahan_no_pb` FOREIGN KEY (`no_pb`) REFERENCES `permintaan_bahan` (`no_pb`);

--
-- Constraints for table `hpp_produksi`
--
ALTER TABLE `hpp_produksi`
  ADD CONSTRAINT `fk_hpp_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);

--
-- Constraints for table `jam_kerja_tkl`
--
ALTER TABLE `jam_kerja_tkl`
  ADD CONSTRAINT `fk_jam_kerja_tkl_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pemeriksaan_mutu`
--
ALTER TABLE `pemeriksaan_mutu`
  ADD CONSTRAINT `fk_pemeriksaan_mutu_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);

--
-- Constraints for table `penerimaan_barang_jadi`
--
ALTER TABLE `penerimaan_barang_jadi`
  ADD CONSTRAINT `fk_penerimaan_barang_jadi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_jadi` (`id_barang`),
  ADD CONSTRAINT `fk_penerimaan_barang_jadi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);

--
-- Constraints for table `perintah_produksi`
--
ALTER TABLE `perintah_produksi`
  ADD CONSTRAINT `fk_perintah_produksi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang_jadi` (`id_barang`),
  ADD CONSTRAINT `fk_pp_bom_barang` FOREIGN KEY (`id_bom`,`id_barang`) REFERENCES `bom` (`id_bom`, `id_barang`);

--
-- Constraints for table `permintaan_bahan`
--
ALTER TABLE `permintaan_bahan`
  ADD CONSTRAINT `fk_permintaan_bahan_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `perintah_produksi` (`no_perintah`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
