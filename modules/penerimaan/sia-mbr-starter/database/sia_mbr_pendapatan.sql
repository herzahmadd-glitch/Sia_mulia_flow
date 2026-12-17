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
-- Table structure for table `alokasi_penerimaan`
--

CREATE TABLE `alokasi_penerimaan` (
  `id_alokasi` int(11) NOT NULL,
  `no_bukti` varchar(20) NOT NULL,
  `no_invoice` varchar(20) NOT NULL,
  `jumlah_alokasi` decimal(15,2) NOT NULL CHECK (`jumlah_alokasi` > 0),
  `dialokasi_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `alokasi_penerimaan`
--
DELIMITER $$
CREATE TRIGGER `ai_alokasi` AFTER INSERT ON `alokasi_penerimaan` FOR EACH ROW BEGIN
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
CREATE TRIGGER `bi_alokasi` BEFORE INSERT ON `alokasi_penerimaan` FOR EACH ROW BEGIN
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
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `kode_barang` varchar(10) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `satuan` varchar(10) NOT NULL DEFAULT 'kg',
  `harga_standar` decimal(15,2) NOT NULL,
  `stok` decimal(12,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`kode_barang`, `nama_barang`, `satuan`, `harga_standar`, `stok`) VALUES
('BRG-001', 'Prochiz Cheddar', 'kg', 30000.00, 25000.000),
('BRG-002', 'Prochiz Mozzarella', 'kg', 32500.00, 8000.000),
('BRG-003', 'Prochiz Cream Cheese', 'kg', 32000.00, 90.000),
('BRG-004', 'Prochiz Processed', 'kg', 33000.00, 5000.000);

-- --------------------------------------------------------

--
-- Table structure for table `diskon_penjualan`
--

CREATE TABLE `diskon_penjualan` (
  `kode_diskon` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `diajukan_oleh` int(11) NOT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice`
--

CREATE TABLE `invoice` (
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
-- Triggers `invoice`
--
DELIMITER $$
CREATE TRIGGER `bi_invoice` BEFORE INSERT ON `invoice` FOR EACH ROW BEGIN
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
-- Table structure for table `jurnal_koreksi`
--

CREATE TABLE `jurnal_koreksi` (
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
-- Table structure for table `laporan`
--

CREATE TABLE `laporan` (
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
-- Table structure for table `mutasi_bank`
--

CREATE TABLE `mutasi_bank` (
  `referensi_bank` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `jumlah` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `pesan` varchar(200) NOT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `kode_pelanggan` varchar(10) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `pihak_berelasi` tinyint(1) NOT NULL DEFAULT 0,
  `batas_kredit` decimal(15,2) NOT NULL,
  `termin_hari` smallint(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`kode_pelanggan`, `nama_pelanggan`, `pihak_berelasi`, `batas_kredit`, `termin_hari`) VALUES
('C-001', 'PT Sinarniaga Sejahtera', 1, 500000000.00, 30),
('C-002', 'Toko Keju Makmur', 0, 50000000.00, 14),
('C-003', 'CV Boga Rasa', 0, 25000000.00, 14),
('C-004', 'Toko Roti Sari', 0, 20000000.00, 14);

-- --------------------------------------------------------

--
-- Table structure for table `penerimaan_kas`
--

CREATE TABLE `penerimaan_kas` (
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
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `kunci` varchar(30) NOT NULL,
  `nilai` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`kunci`, `nilai`) VALUES
('tanggal_acuan', '2026-11-22');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(60) NOT NULL,
  `peran` enum('Staff Penjualan','Staff Marketing','Staff Kasir/Keuangan','Staff Akuntansi','Manajer Pemasaran & Penjualan','Manajer Keuangan & Akuntansi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `username`, `password_hash`, `nama`, `peran`) VALUES
(1, 'staff.penjualan', 'GANTI_DENGAN_HASH', 'Staff Penjualan', 'Staff Penjualan'),
(2, 'staff.marketing', 'GANTI_DENGAN_HASH', 'Staff Marketing', 'Staff Marketing'),
(3, 'staff.kasir', 'GANTI_DENGAN_HASH', 'Staff Kasir/Keuangan', 'Staff Kasir/Keuangan'),
(4, 'staff.akuntansi', 'GANTI_DENGAN_HASH', 'Staff Akuntansi', 'Staff Akuntansi'),
(5, 'mgr.penjualan', 'GANTI_DENGAN_HASH', 'Manajer Pemasaran & Penjualan', 'Manajer Pemasaran & Penjualan'),
(6, 'mgr.keuangan', 'GANTI_DENGAN_HASH', 'Manajer Keuangan & Akuntansi', 'Manajer Keuangan & Akuntansi');

-- --------------------------------------------------------

--
-- Table structure for table `persetujuan`
--

CREATE TABLE `persetujuan` (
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
-- Table structure for table `rekonsiliasi`
--

CREATE TABLE `rekonsiliasi` (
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
-- Table structure for table `sales_order`
--

CREATE TABLE `sales_order` (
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
-- Triggers `sales_order`
--
DELIMITER $$
CREATE TRIGGER `bi_sales_order` BEFORE INSERT ON `sales_order` FOR EACH ROW BEGIN
  SET NEW.pihak_berelasi = (SELECT pihak_berelasi FROM pelanggan
                            WHERE kode_pelanggan = NEW.kode_pelanggan);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `sales_order_detail`
--

CREATE TABLE `sales_order_detail` (
  `id_detail` int(11) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `qty` decimal(12,3) NOT NULL CHECK (`qty` > 0),
  `harga_satuan` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) GENERATED ALWAYS AS (`qty` * `harga_satuan`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `sales_order_detail`
--
DELIMITER $$
CREATE TRIGGER `ai_so_detail` AFTER INSERT ON `sales_order_detail` FOR EACH ROW BEGIN
  UPDATE sales_order
     SET total_bruto = (SELECT COALESCE(SUM(subtotal),0) FROM sales_order_detail
                        WHERE no_so = NEW.no_so)
   WHERE no_so = NEW.no_so;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `surat_jalan`
--

CREATE TABLE `surat_jalan` (
  `no_sj` varchar(20) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `tgl_diterima` date DEFAULT NULL,
  `status` enum('Siap kirim','Dikirim','Diterima') NOT NULL DEFAULT 'Siap kirim',
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tahap_siklus`
--

CREATE TABLE `tahap_siklus` (
  `kode_tahap` varchar(5) NOT NULL,
  `nama_tahap` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tahap_siklus`
--

INSERT INTO `tahap_siklus` (`kode_tahap`, `nama_tahap`) VALUES
('PN-1', 'Catat Sales Order'),
('PN-2', 'Setujui & cek stok'),
('PN-3', 'Kirim & Surat Jalan'),
('PN-4', 'Invoice & piutang'),
('PN-5', 'Kas & rekonsiliasi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alokasi_penerimaan`
--
ALTER TABLE `alokasi_penerimaan`
  ADD PRIMARY KEY (`id_alokasi`),
  ADD KEY `no_bukti` (`no_bukti`),
  ADD KEY `no_invoice` (`no_invoice`),
  ADD KEY `dialokasi_oleh` (`dialokasi_oleh`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`kode_barang`);

--
-- Indexes for table `diskon_penjualan`
--
ALTER TABLE `diskon_penjualan`
  ADD PRIMARY KEY (`kode_diskon`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `diajukan_oleh` (`diajukan_oleh`);

--
-- Indexes for table `invoice`
--
ALTER TABLE `invoice`
  ADD PRIMARY KEY (`no_invoice`),
  ADD UNIQUE KEY `no_sj` (`no_sj`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`);

--
-- Indexes for table `jurnal_koreksi`
--
ALTER TABLE `jurnal_koreksi`
  ADD PRIMARY KEY (`no_jurnal`),
  ADD KEY `id_rekon` (`id_rekon`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `nomor_laporan` (`nomor_laporan`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `disusun_oleh` (`disusun_oleh`),
  ADD KEY `diketahui_oleh` (`diketahui_oleh`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`);

--
-- Indexes for table `mutasi_bank`
--
ALTER TABLE `mutasi_bank`
  ADD PRIMARY KEY (`referensi_bank`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`kode_pelanggan`);

--
-- Indexes for table `penerimaan_kas`
--
ALTER TABLE `penerimaan_kas`
  ADD PRIMARY KEY (`no_bukti`),
  ADD UNIQUE KEY `referensi_bank` (`referensi_bank`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`kunci`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `persetujuan`
--
ALTER TABLE `persetujuan`
  ADD PRIMARY KEY (`id_persetujuan`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_diskon` (`kode_diskon`),
  ADD KEY `diputuskan_oleh` (`diputuskan_oleh`);

--
-- Indexes for table `rekonsiliasi`
--
ALTER TABLE `rekonsiliasi`
  ADD PRIMARY KEY (`id_rekon`),
  ADD UNIQUE KEY `no_bukti` (`no_bukti`),
  ADD KEY `referensi_bank` (`referensi_bank`),
  ADD KEY `dijalankan_oleh` (`dijalankan_oleh`);

--
-- Indexes for table `sales_order`
--
ALTER TABLE `sales_order`
  ADD PRIMARY KEY (`no_so`),
  ADD KEY `kode_pelanggan` (`kode_pelanggan`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `sales_order_detail`
--
ALTER TABLE `sales_order_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `surat_jalan`
--
ALTER TABLE `surat_jalan`
  ADD PRIMARY KEY (`no_sj`),
  ADD KEY `no_so` (`no_so`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `tahap_siklus`
--
ALTER TABLE `tahap_siklus`
  ADD PRIMARY KEY (`kode_tahap`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alokasi_penerimaan`
--
ALTER TABLE `alokasi_penerimaan`
  MODIFY `id_alokasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `persetujuan`
--
ALTER TABLE `persetujuan`
  MODIFY `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rekonsiliasi`
--
ALTER TABLE `rekonsiliasi`
  MODIFY `id_rekon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales_order_detail`
--
ALTER TABLE `sales_order_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alokasi_penerimaan`
--
ALTER TABLE `alokasi_penerimaan`
  ADD CONSTRAINT `alokasi_penerimaan_ibfk_1` FOREIGN KEY (`no_bukti`) REFERENCES `penerimaan_kas` (`no_bukti`),
  ADD CONSTRAINT `alokasi_penerimaan_ibfk_2` FOREIGN KEY (`no_invoice`) REFERENCES `invoice` (`no_invoice`),
  ADD CONSTRAINT `alokasi_penerimaan_ibfk_3` FOREIGN KEY (`dialokasi_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `diskon_penjualan`
--
ALTER TABLE `diskon_penjualan`
  ADD CONSTRAINT `diskon_penjualan_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `diskon_penjualan_ibfk_2` FOREIGN KEY (`diajukan_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `invoice`
--
ALTER TABLE `invoice`
  ADD CONSTRAINT `invoice_ibfk_1` FOREIGN KEY (`no_sj`) REFERENCES `surat_jalan` (`no_sj`),
  ADD CONSTRAINT `invoice_ibfk_2` FOREIGN KEY (`no_so`) REFERENCES `sales_order` (`no_so`),
  ADD CONSTRAINT `invoice_ibfk_3` FOREIGN KEY (`kode_pelanggan`) REFERENCES `pelanggan` (`kode_pelanggan`);

--
-- Constraints for table `jurnal_koreksi`
--
ALTER TABLE `jurnal_koreksi`
  ADD CONSTRAINT `jurnal_koreksi_ibfk_1` FOREIGN KEY (`id_rekon`) REFERENCES `rekonsiliasi` (`id_rekon`),
  ADD CONSTRAINT `jurnal_koreksi_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`disusun_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `laporan_ibfk_3` FOREIGN KEY (`diketahui_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `laporan_ibfk_4` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `penerimaan_kas`
--
ALTER TABLE `penerimaan_kas`
  ADD CONSTRAINT `penerimaan_kas_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `penerimaan_kas_ibfk_2` FOREIGN KEY (`referensi_bank`) REFERENCES `mutasi_bank` (`referensi_bank`),
  ADD CONSTRAINT `penerimaan_kas_ibfk_3` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `persetujuan`
--
ALTER TABLE `persetujuan`
  ADD CONSTRAINT `persetujuan_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `sales_order` (`no_so`),
  ADD CONSTRAINT `persetujuan_ibfk_2` FOREIGN KEY (`kode_diskon`) REFERENCES `diskon_penjualan` (`kode_diskon`),
  ADD CONSTRAINT `persetujuan_ibfk_3` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `rekonsiliasi`
--
ALTER TABLE `rekonsiliasi`
  ADD CONSTRAINT `rekonsiliasi_ibfk_1` FOREIGN KEY (`no_bukti`) REFERENCES `penerimaan_kas` (`no_bukti`),
  ADD CONSTRAINT `rekonsiliasi_ibfk_2` FOREIGN KEY (`referensi_bank`) REFERENCES `mutasi_bank` (`referensi_bank`),
  ADD CONSTRAINT `rekonsiliasi_ibfk_3` FOREIGN KEY (`dijalankan_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `sales_order`
--
ALTER TABLE `sales_order`
  ADD CONSTRAINT `sales_order_ibfk_1` FOREIGN KEY (`kode_pelanggan`) REFERENCES `pelanggan` (`kode_pelanggan`),
  ADD CONSTRAINT `sales_order_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Constraints for table `sales_order_detail`
--
ALTER TABLE `sales_order_detail`
  ADD CONSTRAINT `sales_order_detail_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `sales_order` (`no_so`) ON DELETE CASCADE,
  ADD CONSTRAINT `sales_order_detail_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode_barang`);

--
-- Constraints for table `surat_jalan`
--
ALTER TABLE `surat_jalan`
  ADD CONSTRAINT `surat_jalan_ibfk_1` FOREIGN KEY (`no_so`) REFERENCES `sales_order` (`no_so`),
  ADD CONSTRAINT `surat_jalan_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
