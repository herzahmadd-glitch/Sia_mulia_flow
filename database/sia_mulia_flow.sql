-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 09, 2026 at 05:13 PM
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
-- Database: `sia_mulia_flow`
--

-- --------------------------------------------------------

--
-- Table structure for table `ak_akun`
--


--
-- Dumping data for table `ak_akun`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_antrean_jurnal`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_antrean_komponen`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_aturan_jurnal`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_audit_log`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_buku_besar`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_detail_jurnal`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_hak_akses`
--


--
-- Dumping data for table `ak_hak_akses`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_jurnal_umum`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_laporan_siklus`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_pengguna`
--


--
-- Dumping data for table `ak_pengguna`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_periode_akuntansi`
--


--
-- Dumping data for table `ak_periode_akuntansi`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_rekening_bank`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_rekonsiliasi_kas_bank`
--


-- --------------------------------------------------------

--
-- Table structure for table `ak_sumber_peristiwa`
--


--
-- Dumping data for table `ak_sumber_peristiwa`
--


-- --------------------------------------------------------

--
-- Table structure for table `pay_absensi`
--

CREATE TABLE `pay_absensi` (
  `id_absensi` int(11) NOT NULL,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status_kehadiran` enum('Hadir','Izin','Sakit','Alpha') NOT NULL DEFAULT 'Hadir',
  `jam_masuk` time DEFAULT '08:00:00',
  `jam_keluar` time DEFAULT '17:00:00',
  `jam_lembur` double NOT NULL DEFAULT 0,
  `keterangan` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_absensi`
--

INSERT INTO `pay_absensi` (`id_absensi`, `id_karyawan`, `tanggal`, `status_kehadiran`, `jam_masuk`, `jam_keluar`, `jam_lembur`, `keterangan`, `status_verifikasi`) VALUES
(1, 1, '2026-10-20', 'Hadir', '08:00:00', '17:00:00', 0, 'Hadir penuh 22 hari', 'Terverifikasi'),
(2, 2, '2026-10-20', 'Hadir', '08:00:00', '19:00:00', 6, 'Lembur tutup buku', 'Terverifikasi'),
(3, 3, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 8, 'Lembur bongkar muat', 'Terverifikasi'),
(4, 4, '2026-10-20', 'Hadir', '08:00:00', '18:00:00', 4, 'Inspeksi batch akhir', 'Terverifikasi'),
(5, 5, '2026-10-20', 'Hadir', '08:00:00', '21:00:00', 24, 'Shift lembur mesin', 'Terverifikasi'),
(6, 6, '2026-10-20', 'Hadir', '08:00:00', '20:00:00', 18, 'Lembur perakitan', 'Draft');

-- --------------------------------------------------------

--
-- Table structure for table `pay_daftar_gaji`
--

CREATE TABLE `pay_daftar_gaji` (
  `id_daftar_gaji` int(11) NOT NULL,
  `no_daftar_gaji` varchar(30) NOT NULL,
  `id_periode` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `dibuat_oleh` varchar(100) NOT NULL DEFAULT 'Staff MSDM',
  `status` enum('Draft','Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Draft',
  `total_bruto` double NOT NULL DEFAULT 0,
  `total_potongan` double NOT NULL DEFAULT 0,
  `total_bersih` double NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_daftar_gaji`
--

INSERT INTO `pay_daftar_gaji` (`id_daftar_gaji`, `no_daftar_gaji`, `id_periode`, `tanggal`, `dibuat_oleh`, `status`, `total_bruto`, `total_potongan`, `total_bersih`) VALUES
(7, 'GJ-202610-0001', 7, '2026-10-25', 'Staff MSDM', 'Menunggu Persetujuan', 147375000, 18925000, 128450000);

-- --------------------------------------------------------

--
-- Table structure for table `pay_detail_gaji`
--

CREATE TABLE `pay_detail_gaji` (
  `id_detail_gaji` int(11) NOT NULL,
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
  `manual` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pay_detail_jurnal`
--

CREATE TABLE `pay_detail_jurnal` (
  `id_detail_jurnal` int(11) NOT NULL,
  `id_jurnal` int(11) NOT NULL,
  `kode_akun` varchar(20) NOT NULL,
  `nama_akun` varchar(100) NOT NULL,
  `debit` double NOT NULL DEFAULT 0,
  `kredit` double NOT NULL DEFAULT 0,
  `pusat_biaya` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pay_jabatan`
--

CREATE TABLE `pay_jabatan` (
  `id_jabatan` int(11) NOT NULL,
  `nama_jabatan` varchar(100) NOT NULL,
  `departemen` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_jabatan`
--

INSERT INTO `pay_jabatan` (`id_jabatan`, `nama_jabatan`, `departemen`, `keterangan`) VALUES
(1, 'Manajer Produksi', 'Produksi', 'Kepala divisi produksi'),
(2, 'Staf Akuntansi', 'Akuntansi & Keuangan', 'Pengelola pembukuan & payroll'),
(3, 'Staf Gudang', 'Gudang & Logistik', 'Operasional gudang & logistik'),
(4, 'Supervisor QC', 'QC', 'Pengawas kualitas produk'),
(5, 'Operator Mesin', 'Produksi', 'Tenaga kerja langsung mesin produksi'),
(6, 'Operator Produksi', 'Produksi', 'Tenaga kerja langsung perakitan'),
(7, 'Staf MSDM', 'MSDM & Umum', 'Administrasi SDM dan penggajian');

-- --------------------------------------------------------

--
-- Table structure for table `pay_jam_kerja_tkl`
--

CREATE TABLE `pay_jam_kerja_tkl` (
  `id_jam_tkl` int(11) NOT NULL,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_pesanan` varchar(50) NOT NULL,
  `jam_normal` double NOT NULL DEFAULT 0,
  `jam_lembur` double NOT NULL DEFAULT 0,
  `tarif` double NOT NULL DEFAULT 35000,
  `biaya_tkl` double NOT NULL DEFAULT 0,
  `status` enum('Terverifikasi','Draft') NOT NULL DEFAULT 'Terverifikasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_jam_kerja_tkl`
--

INSERT INTO `pay_jam_kerja_tkl` (`id_jam_tkl`, `id_karyawan`, `tanggal`, `no_pesanan`, `jam_normal`, `jam_lembur`, `tarif`, `biaya_tkl`, `status`) VALUES
(1, 5, '2026-10-22', 'PR-202610-0001', 176, 24, 35000, 7420000, 'Terverifikasi'),
(2, 6, '2026-10-22', 'PR-202610-0001', 176, 18, 33000, 6699000, 'Terverifikasi'),
(3, 7, '2026-10-22', 'PR-202610-0002', 180, 32, 33000, 7491000, 'Terverifikasi'),
(4, 8, '2026-10-22', 'PR-202610-0002', 176, 22, 32000, 6688000, 'Terverifikasi'),
(5, 9, '2026-10-22', 'PR-202610-0003', 180, 20, 34000, 7140000, 'Draft');

-- --------------------------------------------------------

--
-- Table structure for table `pay_jurnal_gaji`
--

CREATE TABLE `pay_jurnal_gaji` (
  `id_jurnal` int(11) NOT NULL,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `no_jurnal` varchar(30) NOT NULL,
  `status` enum('Draft','Posted') NOT NULL DEFAULT 'Draft',
  `keterangan` varchar(255) DEFAULT NULL,
  `total_debit` double NOT NULL DEFAULT 0,
  `total_kredit` double NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pay_karyawan`
--

CREATE TABLE `pay_karyawan` (
  `id_karyawan` int(11) NOT NULL,
  `NIK` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `id_jabatan` int(11) NOT NULL,
  `jenis_pegawai` enum('Tetap','TKL') NOT NULL DEFAULT 'Tetap',
  `gaji_pokok` double NOT NULL DEFAULT 0,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `no_rekening` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_karyawan`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `pay_pembayaran_gaji`
--

CREATE TABLE `pay_pembayaran_gaji` (
  `id_pembayaran` int(11) NOT NULL,
  `no_pembayaran` varchar(30) NOT NULL,
  `id_daftar_gaji` int(11) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `rekening_sumber` varchar(100) NOT NULL,
  `total_bayar` double NOT NULL DEFAULT 0,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak','Dibayar') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `referensi_bank` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pay_periode_gaji`
--

CREATE TABLE `pay_periode_gaji` (
  `id_periode` int(11) NOT NULL,
  `kode_periode` varchar(30) NOT NULL,
  `bulan` int(11) NOT NULL,
  `tahun` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_akhir` date NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `status` enum('Draft','Berjalan','Selesai') NOT NULL DEFAULT 'Berjalan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pay_periode_gaji`
--

INSERT INTO `pay_periode_gaji` (`id_periode`, `kode_periode`, `bulan`, `tahun`, `tanggal_mulai`, `tanggal_akhir`, `tanggal_bayar`, `status`) VALUES
(1, 'PG-202604', 4, 2026, '2026-04-01', '2026-04-30', '2026-04-30', 'Selesai'),
(2, 'PG-202605', 5, 2026, '2026-05-01', '2026-05-31', '2026-05-31', 'Selesai'),
(3, 'PG-202606', 6, 2026, '2026-06-01', '2026-06-30', '2026-06-30', 'Selesai'),
(4, 'PG-202607', 7, 2026, '2026-07-01', '2026-07-31', '2026-07-31', 'Selesai'),
(5, 'PG-202608', 8, 2026, '2026-08-01', '2026-08-31', '2026-08-31', 'Selesai'),
(6, 'PG-202609', 9, 2026, '2026-09-01', '2026-09-30', '2026-09-30', 'Selesai'),
(7, 'PG-202610', 10, 2026, '2026-10-01', '2026-10-31', '2026-10-28', 'Berjalan');

-- --------------------------------------------------------

--
-- Table structure for table `pay_persetujuan_gaji`
--

CREATE TABLE `pay_persetujuan_gaji` (
  `id_persetujuan` int(11) NOT NULL,
  `id_daftar_gaji` int(11) NOT NULL,
  `jenis_dokumen` varchar(50) NOT NULL DEFAULT 'Daftar Gaji',
  `approver` varchar(100) NOT NULL DEFAULT 'Manajer Keuangan',
  `tanggal` date NOT NULL,
  `status` enum('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_alokasi_penerimaan`
--

CREATE TABLE `pd_alokasi_penerimaan` (
  `id_alokasi` int(11) NOT NULL,
  `no_bukti` varchar(20) NOT NULL,
  `no_invoice` varchar(20) NOT NULL,
  `jumlah_alokasi` decimal(15,2) NOT NULL,
  `dialokasi_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_barang`
--

CREATE TABLE `pd_barang` (
  `kode_barang` varchar(10) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `satuan` varchar(10) NOT NULL DEFAULT 'kg',
  `harga_standar` decimal(15,2) NOT NULL,
  `stok` decimal(12,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_barang`
--

INSERT INTO `pd_barang` (`kode_barang`, `nama_barang`, `satuan`, `harga_standar`, `stok`) VALUES
('BRG-001', 'Prochiz Cheddar', 'kg', 30000.00, 25000.000),
('BRG-002', 'Prochiz Mozzarella', 'kg', 32500.00, 8000.000),
('BRG-003', 'Prochiz Cream Cheese', 'kg', 32000.00, 90.000),
('BRG-004', 'Prochiz Processed', 'kg', 33000.00, 5000.000);

-- --------------------------------------------------------

--
-- Table structure for table `pd_diskon_penjualan`
--

CREATE TABLE `pd_diskon_penjualan` (
  `kode_diskon` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `diajukan_oleh` int(11) NOT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_invoice`
--

CREATE TABLE `pd_invoice` (
  `no_invoice` varchar(20) NOT NULL,
  `no_sj` varchar(20) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  `diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `jatuh_tempo` date NOT NULL,
  `status_bayar` enum('Belum dibayar','Sebagian dibayar','Lunas') NOT NULL DEFAULT 'Belum dibayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_jurnal_koreksi`
--

CREATE TABLE `pd_jurnal_koreksi` (
  `no_jurnal` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `id_rekon` int(11) NOT NULL,
  `akun_debit` varchar(50) NOT NULL,
  `akun_kredit` varchar(50) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `alasan` varchar(200) NOT NULL,
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_laporan`
--

CREATE TABLE `pd_laporan` (
  `id_laporan` int(11) NOT NULL,
  `nomor_laporan` varchar(30) NOT NULL,
  `jenis` enum('Laporan Penjualan','Laporan Piutang & Aging','Laporan Penerimaan Kas & Rekonsiliasi') NOT NULL,
  `periode` char(7) NOT NULL,
  `kode_pelanggan` varchar(10) DEFAULT NULL,
  `disusun_oleh` int(11) NOT NULL,
  `diketahui_oleh` int(11) NOT NULL,
  `disetujui_oleh` int(11) NOT NULL,
  `tgl_cetak` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_mutasi_bank`
--

CREATE TABLE `pd_mutasi_bank` (
  `referensi_bank` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `jumlah` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_notifikasi`
--

CREATE TABLE `pd_notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `pesan` varchar(200) NOT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_pelanggan`
--

CREATE TABLE `pd_pelanggan` (
  `kode_pelanggan` varchar(10) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `pihak_berelasi` tinyint(1) NOT NULL DEFAULT 0,
  `batas_kredit` decimal(15,2) NOT NULL,
  `termin_hari` smallint(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_pelanggan`
--

INSERT INTO `pd_pelanggan` (`kode_pelanggan`, `nama_pelanggan`, `pihak_berelasi`, `batas_kredit`, `termin_hari`) VALUES
('C-001', 'PT Sinarniaga Sejahtera', 1, 500000000.00, 30),
('C-002', 'Toko Keju Makmur', 0, 50000000.00, 14),
('C-003', 'CV Boga Rasa', 0, 25000000.00, 14),
('C-004', 'Toko Roti Sari', 0, 20000000.00, 14);

-- --------------------------------------------------------

--
-- Table structure for table `pd_penerimaan_kas`
--

CREATE TABLE `pd_penerimaan_kas` (
  `no_bukti` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `referensi_bank` varchar(20) DEFAULT NULL,
  `status_alokasi` enum('Belum dialokasikan','Dialokasikan') NOT NULL DEFAULT 'Belum dialokasikan',
  `dicatat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_pengaturan`
--

CREATE TABLE `pd_pengaturan` (
  `kunci` varchar(30) NOT NULL,
  `nilai` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_pengaturan`
--

INSERT INTO `pd_pengaturan` (`kunci`, `nilai`) VALUES
('tanggal_acuan', '2026-11-22');

-- --------------------------------------------------------

--
-- Table structure for table `pd_pengguna`
--

CREATE TABLE `pd_pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(60) NOT NULL,
  `peran` enum('Staff Penjualan','Staff Marketing','Staff Kasir/Keuangan','Staff Akuntansi','Manajer Pemasaran & Penjualan','Manajer Keuangan & Akuntansi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_persetujuan`
--

CREATE TABLE `pd_persetujuan` (
  `id_persetujuan` int(11) NOT NULL,
  `jenis` enum('Sales Order','Diskon') NOT NULL,
  `no_so` varchar(20) DEFAULT NULL,
  `kode_diskon` varchar(20) DEFAULT NULL,
  `alasan_pengajuan` varchar(200) DEFAULT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `diputuskan_oleh` int(11) DEFAULT NULL,
  `tgl_keputusan` datetime DEFAULT NULL,
  `alasan_tolak` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_rekonsiliasi`
--

CREATE TABLE `pd_rekonsiliasi` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_sales_order`
--

CREATE TABLE `pd_sales_order` (
  `no_so` varchar(20) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_pelanggan` varchar(10) NOT NULL,
  `pihak_berelasi` tinyint(1) NOT NULL DEFAULT 0,
  `catatan` varchar(200) DEFAULT NULL,
  `status` enum('Draft','Menunggu','Disetujui','Pending','Ditolak','Selesai') NOT NULL DEFAULT 'Draft',
  `total_bruto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_sales_order_detail`
--

CREATE TABLE `pd_sales_order_detail` (
  `id_detail` int(11) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `qty` decimal(12,3) NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) GENERATED ALWAYS AS (`qty` * `harga_satuan`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_surat_jalan`
--

CREATE TABLE `pd_surat_jalan` (
  `no_sj` varchar(20) NOT NULL,
  `no_so` varchar(20) NOT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `tgl_diterima` date DEFAULT NULL,
  `status` enum('Siap kirim','Dikirim','Diterima') NOT NULL DEFAULT 'Siap kirim',
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pd_tahap_siklus`
--

CREATE TABLE `pd_tahap_siklus` (
  `kode_tahap` varchar(5) NOT NULL,
  `nama_tahap` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_tahap_siklus`
--

INSERT INTO `pd_tahap_siklus` (`kode_tahap`, `nama_tahap`) VALUES
('PN-1', 'Catat Sales Order'),
('PN-2', 'Setujui & cek stok'),
('PN-3', 'Kirim & Surat Jalan'),
('PN-4', 'Invoice & piutang'),
('PN-5', 'Kas & rekonsiliasi');

-- --------------------------------------------------------

--
-- Table structure for table `pg_employees`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_goods_receipts`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_items`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_payable_payments`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_purchase_orders`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_purchase_requisitions`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_roles`
--


--
-- Dumping data for table `pg_roles`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_suppliers`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_supplier_invoices`
--


-- --------------------------------------------------------

--
-- Table structure for table `pg_users`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_bahan_baku`
--


--
-- Dumping data for table `pr_bahan_baku`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_barang_jadi`
--


--
-- Dumping data for table `pr_barang_jadi`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_biaya_produksi`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_bom`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_detail_bom`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_detail_permintaan_bahan`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_hpp_produksi`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_jam_kerja_tkl`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_mutasi_stok`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_pemeriksaan_mutu`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_penerimaan_barang_jadi`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_perintah_produksi`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_permintaan_bahan`
--


-- --------------------------------------------------------

--
-- Table structure for table `pr_tarif_pembebanan`
--


--
-- Dumping data for table `pr_tarif_pembebanan`
--


-- --------------------------------------------------------

--
-- Stand-in structure for view `v_rekap_5_siklus`
-- (See below for the actual view)
--

-- --------------------------------------------------------

--
-- Structure for view `v_rekap_5_siklus`
--
DROP TABLE IF EXISTS `v_rekap_5_siklus`;


--
-- Indexes for dumped tables
--

--
-- Indexes for table `ak_akun`
--

--
-- Indexes for table `ak_antrean_jurnal`
--

--
-- Indexes for table `ak_antrean_komponen`
--

--
-- Indexes for table `ak_aturan_jurnal`
--

--
-- Indexes for table `ak_audit_log`
--

--
-- Indexes for table `ak_buku_besar`
--

--
-- Indexes for table `ak_detail_jurnal`
--

--
-- Indexes for table `ak_hak_akses`
--

--
-- Indexes for table `ak_jurnal_umum`
--

--
-- Indexes for table `ak_laporan_siklus`
--

--
-- Indexes for table `ak_pengguna`
--

--
-- Indexes for table `ak_periode_akuntansi`
--

--
-- Indexes for table `ak_rekening_bank`
--

--
-- Indexes for table `ak_rekonsiliasi_kas_bank`
--

--
-- Indexes for table `ak_sumber_peristiwa`
--

--
-- Indexes for table `pay_absensi`
--
ALTER TABLE `pay_absensi`
  ADD PRIMARY KEY (`id_absensi`);

--
-- Indexes for table `pay_daftar_gaji`
--
ALTER TABLE `pay_daftar_gaji`
  ADD PRIMARY KEY (`id_daftar_gaji`),
  ADD UNIQUE KEY `uq_pay_no_daftar_gaji` (`no_daftar_gaji`);

--
-- Indexes for table `pay_detail_gaji`
--
ALTER TABLE `pay_detail_gaji`
  ADD PRIMARY KEY (`id_detail_gaji`);

--
-- Indexes for table `pay_detail_jurnal`
--
ALTER TABLE `pay_detail_jurnal`
  ADD PRIMARY KEY (`id_detail_jurnal`);

--
-- Indexes for table `pay_jabatan`
--
ALTER TABLE `pay_jabatan`
  ADD PRIMARY KEY (`id_jabatan`);

--
-- Indexes for table `pay_jam_kerja_tkl`
--
ALTER TABLE `pay_jam_kerja_tkl`
  ADD PRIMARY KEY (`id_jam_tkl`);

--
-- Indexes for table `pay_jurnal_gaji`
--
ALTER TABLE `pay_jurnal_gaji`
  ADD PRIMARY KEY (`id_jurnal`);

--
-- Indexes for table `pay_karyawan`
--
ALTER TABLE `pay_karyawan`
  ADD PRIMARY KEY (`id_karyawan`),
  ADD UNIQUE KEY `uq_pay_nik` (`NIK`);

--
-- Indexes for table `pay_pembayaran_gaji`
--
ALTER TABLE `pay_pembayaran_gaji`
  ADD PRIMARY KEY (`id_pembayaran`);

--
-- Indexes for table `pay_periode_gaji`
--
ALTER TABLE `pay_periode_gaji`
  ADD PRIMARY KEY (`id_periode`),
  ADD UNIQUE KEY `uq_pay_kode_periode` (`kode_periode`);

--
-- Indexes for table `pay_persetujuan_gaji`
--
ALTER TABLE `pay_persetujuan_gaji`
  ADD PRIMARY KEY (`id_persetujuan`);

--
-- Indexes for table `pd_alokasi_penerimaan`
--
ALTER TABLE `pd_alokasi_penerimaan`
  ADD PRIMARY KEY (`id_alokasi`);

--
-- Indexes for table `pd_barang`
--
ALTER TABLE `pd_barang`
  ADD PRIMARY KEY (`kode_barang`);

--
-- Indexes for table `pd_diskon_penjualan`
--
ALTER TABLE `pd_diskon_penjualan`
  ADD PRIMARY KEY (`kode_diskon`);

--
-- Indexes for table `pd_invoice`
--
ALTER TABLE `pd_invoice`
  ADD PRIMARY KEY (`no_invoice`);

--
-- Indexes for table `pd_jurnal_koreksi`
--
ALTER TABLE `pd_jurnal_koreksi`
  ADD PRIMARY KEY (`no_jurnal`);

--
-- Indexes for table `pd_laporan`
--
ALTER TABLE `pd_laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uq_pd_nomor_laporan` (`nomor_laporan`);

--
-- Indexes for table `pd_mutasi_bank`
--
ALTER TABLE `pd_mutasi_bank`
  ADD PRIMARY KEY (`referensi_bank`);

--
-- Indexes for table `pd_notifikasi`
--
ALTER TABLE `pd_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`);

--
-- Indexes for table `pd_pelanggan`
--
ALTER TABLE `pd_pelanggan`
  ADD PRIMARY KEY (`kode_pelanggan`);

--
-- Indexes for table `pd_penerimaan_kas`
--
ALTER TABLE `pd_penerimaan_kas`
  ADD PRIMARY KEY (`no_bukti`);

--
-- Indexes for table `pd_pengaturan`
--
ALTER TABLE `pd_pengaturan`
  ADD PRIMARY KEY (`kunci`);

--
-- Indexes for table `pd_pengguna`
--
ALTER TABLE `pd_pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pd_username` (`username`);

--
-- Indexes for table `pd_persetujuan`
--
ALTER TABLE `pd_persetujuan`
  ADD PRIMARY KEY (`id_persetujuan`);

--
-- Indexes for table `pd_rekonsiliasi`
--
ALTER TABLE `pd_rekonsiliasi`
  ADD PRIMARY KEY (`id_rekon`);

--
-- Indexes for table `pd_sales_order`
--
ALTER TABLE `pd_sales_order`
  ADD PRIMARY KEY (`no_so`);

--
-- Indexes for table `pd_sales_order_detail`
--
ALTER TABLE `pd_sales_order_detail`
  ADD PRIMARY KEY (`id_detail`);

--
-- Indexes for table `pd_surat_jalan`
--
ALTER TABLE `pd_surat_jalan`
  ADD PRIMARY KEY (`no_sj`);

--
-- Indexes for table `pd_tahap_siklus`
--
ALTER TABLE `pd_tahap_siklus`
  ADD PRIMARY KEY (`kode_tahap`);

--
-- Indexes for table `pg_employees`
--

--
-- Indexes for table `pg_goods_receipts`
--

--
-- Indexes for table `pg_items`
--

--
-- Indexes for table `pg_payable_payments`
--

--
-- Indexes for table `pg_purchase_orders`
--

--
-- Indexes for table `pg_purchase_requisitions`
--

--
-- Indexes for table `pg_roles`
--

--
-- Indexes for table `pg_suppliers`
--

--
-- Indexes for table `pg_supplier_invoices`
--

--
-- Indexes for table `pg_users`
--

--
-- Indexes for table `pr_bahan_baku`
--

--
-- Indexes for table `pr_barang_jadi`
--

--
-- Indexes for table `pr_biaya_produksi`
--

--
-- Indexes for table `pr_bom`
--

--
-- Indexes for table `pr_detail_bom`
--

--
-- Indexes for table `pr_detail_permintaan_bahan`
--

--
-- Indexes for table `pr_hpp_produksi`
--

--
-- Indexes for table `pr_jam_kerja_tkl`
--

--
-- Indexes for table `pr_mutasi_stok`
--

--
-- Indexes for table `pr_pemeriksaan_mutu`
--

--
-- Indexes for table `pr_penerimaan_barang_jadi`
--

--
-- Indexes for table `pr_perintah_produksi`
--

--
-- Indexes for table `pr_permintaan_bahan`
--

--
-- Indexes for table `pr_tarif_pembebanan`
--

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ak_antrean_jurnal`
--

--
-- AUTO_INCREMENT for table `ak_antrean_komponen`
--

--
-- AUTO_INCREMENT for table `ak_aturan_jurnal`
--

--
-- AUTO_INCREMENT for table `ak_audit_log`
--

--
-- AUTO_INCREMENT for table `ak_buku_besar`
--

--
-- AUTO_INCREMENT for table `ak_detail_jurnal`
--

--
-- AUTO_INCREMENT for table `ak_hak_akses`
--

--
-- AUTO_INCREMENT for table `ak_laporan_siklus`
--

--
-- AUTO_INCREMENT for table `ak_pengguna`
--

--
-- AUTO_INCREMENT for table `ak_rekening_bank`
--

--
-- AUTO_INCREMENT for table `ak_rekonsiliasi_kas_bank`
--

--
-- AUTO_INCREMENT for table `pay_absensi`
--
ALTER TABLE `pay_absensi`
  MODIFY `id_absensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pay_daftar_gaji`
--
ALTER TABLE `pay_daftar_gaji`
  MODIFY `id_daftar_gaji` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pay_detail_gaji`
--
ALTER TABLE `pay_detail_gaji`
  MODIFY `id_detail_gaji` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pay_detail_jurnal`
--
ALTER TABLE `pay_detail_jurnal`
  MODIFY `id_detail_jurnal` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pay_jabatan`
--
ALTER TABLE `pay_jabatan`
  MODIFY `id_jabatan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pay_jam_kerja_tkl`
--
ALTER TABLE `pay_jam_kerja_tkl`
  MODIFY `id_jam_tkl` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pay_jurnal_gaji`
--
ALTER TABLE `pay_jurnal_gaji`
  MODIFY `id_jurnal` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pay_karyawan`
--
ALTER TABLE `pay_karyawan`
  MODIFY `id_karyawan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pay_pembayaran_gaji`
--
ALTER TABLE `pay_pembayaran_gaji`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pay_periode_gaji`
--
ALTER TABLE `pay_periode_gaji`
  MODIFY `id_periode` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pay_persetujuan_gaji`
--
ALTER TABLE `pay_persetujuan_gaji`
  MODIFY `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_alokasi_penerimaan`
--
ALTER TABLE `pd_alokasi_penerimaan`
  MODIFY `id_alokasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_laporan`
--
ALTER TABLE `pd_laporan`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_notifikasi`
--
ALTER TABLE `pd_notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_pengguna`
--
ALTER TABLE `pd_pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_persetujuan`
--
ALTER TABLE `pd_persetujuan`
  MODIFY `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_rekonsiliasi`
--
ALTER TABLE `pd_rekonsiliasi`
  MODIFY `id_rekon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pd_sales_order_detail`
--
ALTER TABLE `pd_sales_order_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pg_employees`
--

--
-- AUTO_INCREMENT for table `pg_goods_receipts`
--

--
-- AUTO_INCREMENT for table `pg_items`
--

--
-- AUTO_INCREMENT for table `pg_payable_payments`
--

--
-- AUTO_INCREMENT for table `pg_purchase_orders`
--

--
-- AUTO_INCREMENT for table `pg_purchase_requisitions`
--

--
-- AUTO_INCREMENT for table `pg_roles`
--

--
-- AUTO_INCREMENT for table `pg_suppliers`
--

--
-- AUTO_INCREMENT for table `pg_supplier_invoices`
--

--
-- AUTO_INCREMENT for table `pg_users`
--

--
-- AUTO_INCREMENT for table `pr_biaya_produksi`
--

--
-- AUTO_INCREMENT for table `pr_detail_bom`
--

--
-- AUTO_INCREMENT for table `pr_detail_permintaan_bahan`
--

--
-- AUTO_INCREMENT for table `pr_hpp_produksi`
--

--
-- AUTO_INCREMENT for table `pr_jam_kerja_tkl`
--

--
-- AUTO_INCREMENT for table `pr_mutasi_stok`
--

--
-- AUTO_INCREMENT for table `pr_pemeriksaan_mutu`
--

--
-- AUTO_INCREMENT for table `pr_tarif_pembebanan`
--
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Seed pd_pengguna
INSERT IGNORE INTO `pd_pengguna` (`id_pengguna`, `username`, `password_hash`, `nama`, `peran`) VALUES
(1, 'staff.penjualan', 'GANTI_DENGAN_HASH', 'Staff Penjualan', 'Staff Penjualan'),
(2, 'staff.marketing', 'GANTI_DENGAN_HASH', 'Staff Marketing', 'Staff Marketing'),
(3, 'staff.kasir', 'GANTI_DENGAN_HASH', 'Staff Kasir/Keuangan', 'Staff Kasir/Keuangan'),
(4, 'staff.akuntansi', 'GANTI_DENGAN_HASH', 'Staff Akuntansi', 'Staff Akuntansi'),
(5, 'mgr.penjualan', 'GANTI_DENGAN_HASH', 'Manajer Pemasaran & Penjualan', 'Manajer Pemasaran & Penjualan'),
(6, 'mgr.keuangan', 'GANTI_DENGAN_HASH', 'Manajer Keuangan & Akuntansi', 'Manajer Keuangan & Akuntansi');


-- View v_stok_menipis untuk modul Produksi

-- === SIKLUS PRODUKSI (pr_*) ===
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 09, 2026 at 01:36 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4








--
-- Database: `db_produksi`
--

-- --------------------------------------------------------

--
-- Table structure for table `pr_bahan_baku`
--

CREATE TABLE `pr_bahan_baku` (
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
-- Dumping data for table `pr_bahan_baku`
--

INSERT IGNORE INTO `pr_bahan_baku` (`id_bahan`, `nama_bahan`, `kategori`, `satuan`, `stok_saat_ini`, `stok_minimum`, `harga_rata_rata`, `lokasi_gudang`, `status_aktif`) VALUES
('BHN-0001', 'Susu Sapi Segar', 'Susu', 'Liter', 999.00, 200.00, 9500.00, 'Gudang Dingin A', 1),
('BHN-0002', 'Enzim Rennet & Kultur', 'Bahan Pembuat Keju', 'Kg', 78.00, 10.00, 125000.00, 'Gudang Bahan B', 1),
('BHN-0003', 'Garam Halus Industri', 'Lainnya', 'Kg', 200.00, 30.00, 8000.00, 'Gudang Bahan B', 1),
('BHN-0004', 'Karton & Foil Kemasan', 'Kemasan', 'Pcs', 1999.00, 300.00, 2500.00, 'Gudang Kemasan C', 1);

-- --------------------------------------------------------

--
-- Table structure for table `pr_barang_jadi`
--

CREATE TABLE `pr_barang_jadi` (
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
-- Dumping data for table `pr_barang_jadi`
--

INSERT IGNORE INTO `pr_barang_jadi` (`id_barang`, `nama_produk`, `varian`, `satuan`, `stok_saat_ini`, `harga_jual`, `hpp_per_unit`, `status_aktif`) VALUES
('BRG-0001', 'Prochiz Cheddar', '160g', 'Box', 11, 18500.00, 21000.00, 1),
('BRG-0002', 'Prochiz Gold', '160g', 'Box', 3, 16000.00, 2500.00, 1),
('BRG-0003', 'Prochiz Spready', '160g', 'Cup', 2, 17500.00, 620000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pr_biaya_produksi`
--

CREATE TABLE `pr_biaya_produksi` (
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
-- Table structure for table `pr_bom`
--

CREATE TABLE `pr_bom` (
  `id_bom` int(11) NOT NULL,
  `id_barang` varchar(10) NOT NULL,
  `versi` varchar(10) NOT NULL,
  `tanggal_berlaku` date NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pr_bom`
--

INSERT IGNORE INTO `pr_bom` (`id_bom`, `id_barang`, `versi`, `tanggal_berlaku`, `status_aktif`) VALUES
(1, 'BRG-0001', '1.0', '2026-12-07', 1);

-- --------------------------------------------------------

--
-- Table structure for table `pr_detail_bom`
--

CREATE TABLE `pr_detail_bom` (
  `id_detail` int(11) NOT NULL,
  `id_bom` int(11) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_per_batch` decimal(12,3) NOT NULL,
  `satuan` varchar(10) NOT NULL
) ;

--
-- Dumping data for table `pr_detail_bom`
--

INSERT IGNORE INTO `pr_detail_bom` (`id_detail`, `id_bom`, `id_bahan`, `qty_per_batch`, `satuan`) VALUES
(1, 1, 'BHN-0002', 1.000, 'Kg');

-- --------------------------------------------------------

--
-- Table structure for table `pr_detail_jam_kerja_tkl`
--

CREATE TABLE `pr_detail_jam_kerja_tkl` (
  `id_detail` int(11) NOT NULL,
  `no_jam_kerja` varchar(20) NOT NULL,
  `id_karyawan` varchar(10) NOT NULL,
  `jam_kerja` decimal(5,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pr_detail_permintaan_bahan`
--

CREATE TABLE `pr_detail_permintaan_bahan` (
  `id_detail` int(11) NOT NULL,
  `no_pb` varchar(20) NOT NULL,
  `id_bahan` varchar(10) NOT NULL,
  `qty_diminta` decimal(12,2) NOT NULL,
  `qty_dikeluarkan` decimal(12,2) DEFAULT NULL,
  `harga_satuan` decimal(15,2) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pr_hpp_produksi`
--

CREATE TABLE `pr_hpp_produksi` (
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
-- Table structure for table `pr_jam_kerja_tkl`
--

CREATE TABLE `pr_jam_kerja_tkl` (
  `no_jam_kerja` varchar(20) NOT NULL COMMENT 'Format JK-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `status_integrasi` enum('Tersedia','Dikoreksi') NOT NULL DEFAULT 'Tersedia',
  `id_user_produksi` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pr_mutasi_stok`
--

CREATE TABLE `pr_mutasi_stok` (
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
-- Table structure for table `pr_notifikasi`
--

CREATE TABLE `pr_notifikasi` (
  `id_notifikasi` bigint(20) NOT NULL,
  `id_user_penerima` int(11) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `pesan` varchar(500) NOT NULL,
  `jenis` enum('Info','Berhasil','Peringatan','Gagal') NOT NULL DEFAULT 'Info',
  `no_referensi` varchar(20) DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pr_pemeriksaan_mutu`
--

CREATE TABLE `pr_pemeriksaan_mutu` (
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
-- Triggers `pr_pemeriksaan_mutu`
--
DELIMITER $$
CREATE TRIGGER `trg_pm_ai` AFTER INSERT ON `pr_pemeriksaan_mutu` FOR EACH ROW BEGIN
  IF NEW.hasil = 'Tidak Sesuai' THEN
    UPDATE pr_perintah_produksi
    SET status_produksi = 'Produksi Ulang'
    WHERE no_perintah = NEW.no_perintah
      AND status_produksi IN ('Berjalan','Pemeriksaan Mutu');
  ELSEIF NEW.hasil = 'Sesuai' THEN
    UPDATE pr_perintah_produksi
    SET status_produksi = 'Pemeriksaan Mutu'
    WHERE no_perintah = NEW.no_perintah
      AND status_produksi = 'Berjalan';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_pm_bi` BEFORE INSERT ON `pr_pemeriksaan_mutu` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(30);
  SELECT status_produksi INTO v_status
  FROM pr_perintah_produksi WHERE no_perintah = NEW.no_perintah;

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
-- Table structure for table `pr_penerimaan_barang_jadi`
--

CREATE TABLE `pr_penerimaan_barang_jadi` (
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
-- Table structure for table `pr_pengguna`
--

CREATE TABLE `pr_pengguna` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `peran` varchar(50) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pr_pengguna`
--

INSERT IGNORE INTO `pr_pengguna` (`id_user`, `nama_lengkap`, `username`, `password`, `peran`, `status_aktif`) VALUES
(1, 'Soekarno Hatta', 'produksi', '123', 'Staff Produksi', 1),
(2, 'Soeharto', 'gudang', '123', 'Staff Gudang', 1),
(3, 'Bahrudin', 'qc', '123', 'Staff QC', 1),
(4, 'Joko Widodo', 'manajer', '123', 'Manajer Produksi', 1),
(5, 'Prabowo', 'akutansi', '123', 'Staff Akuntansi', 1);

-- --------------------------------------------------------

--
-- Table structure for table `pr_perintah_produksi`
--

CREATE TABLE `pr_perintah_produksi` (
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
-- Triggers `pr_perintah_produksi`
--
DELIMITER $$
CREATE TRIGGER `trg_pp_bu` BEFORE UPDATE ON `pr_perintah_produksi` FOR EACH ROW BEGIN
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
-- Table structure for table `pr_permintaan_bahan`
--

CREATE TABLE `pr_permintaan_bahan` (
  `no_pb` varchar(20) NOT NULL COMMENT 'Format PB-YYYYMM-0001',
  `tanggal` date NOT NULL,
  `no_perintah` varchar(20) NOT NULL,
  `status_pb` enum('Diajukan','Dikeluarkan','Ditolak') NOT NULL DEFAULT 'Diajukan',
  `id_user_produksi` int(11) NOT NULL COMMENT 'Pemohon',
  `id_user_gudang` int(11) DEFAULT NULL COMMENT 'Staff Gudang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pr_tarif_pembebanan`
--

CREATE TABLE `pr_tarif_pembebanan` (
  `id_tarif` int(11) NOT NULL,
  `jenis` enum('TKL','BOP') NOT NULL,
  `dasar_pembebanan` varchar(30) DEFAULT NULL,
  `tarif` decimal(15,2) NOT NULL,
  `berlaku_mulai` date NOT NULL
) ;

--
-- Dumping data for table `pr_tarif_pembebanan`
--

INSERT IGNORE INTO `pr_tarif_pembebanan` (`id_tarif`, `jenis`, `dasar_pembebanan`, `tarif`, `berlaku_mulai`) VALUES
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

CREATE ALGORITHM=UNDEFINED VIEW `v_antrean_persetujuan`  AS SELECT 'Perintah Produksi' AS `jenis`, `p`.`no_perintah` AS `no_dokumen`, `p`.`tanggal` AS `tanggal`, `b`.`nama_produk` AS `nama_produk`, `p`.`qty_rencana` AS `qty`, `p`.`id_user_produksi` AS `id_pengaju`, `p`.`status_persetujuan` AS `status_persetujuan` FROM (`pr_perintah_produksi` `p` join `pr_barang_jadi` `b` on(`b`.`id_barang` = `p`.`id_barang`)) WHERE `p`.`status_persetujuan` = 'Menunggu'union all select 'Penerimaan Barang Jadi' AS `Penerimaan Barang Jadi`,`r`.`no_pbj` AS `no_pbj`,`r`.`tanggal` AS `tanggal`,`b`.`nama_produk` AS `nama_produk`,`r`.`qty_diterima` AS `qty_diterima`,`r`.`id_user_gudang` AS `id_user_gudang`,`r`.`status_persetujuan` AS `status_persetujuan` from (`pr_penerimaan_barang_jadi` `r` join `pr_barang_jadi` `b` on(`b`.`id_barang` = `r`.`id_barang`)) where `r`.`status_persetujuan` = 'Menunggu'  ;

-- --------------------------------------------------------

--
-- Structure for view `v_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `v_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED VIEW `v_notifikasi_belum_dibaca`  AS SELECT `pr_notifikasi`.`id_notifikasi` AS `id_notifikasi`, `pr_notifikasi`.`id_user_penerima` AS `id_user_penerima`, `pr_notifikasi`.`judul` AS `judul`, `pr_notifikasi`.`pesan` AS `pesan`, `pr_notifikasi`.`jenis` AS `jenis`, `pr_notifikasi`.`no_referensi` AS `no_referensi`, `pr_notifikasi`.`created_at` AS `created_at` FROM `pr_notifikasi` WHERE `pr_notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_stok_menipis`
--
DROP TABLE IF EXISTS `v_stok_menipis`;

CREATE ALGORITHM=UNDEFINED VIEW `v_stok_menipis`  AS SELECT `pr_bahan_baku`.`id_bahan` AS `id_bahan`, `pr_bahan_baku`.`nama_bahan` AS `nama_bahan`, `pr_bahan_baku`.`satuan` AS `satuan`, `pr_bahan_baku`.`stok_saat_ini` AS `stok_saat_ini`, `pr_bahan_baku`.`stok_minimum` AS `stok_minimum`, `pr_bahan_baku`.`stok_minimum`- `pr_bahan_baku`.`stok_saat_ini` AS `kekurangan` FROM `pr_bahan_baku` WHERE `pr_bahan_baku`.`status_aktif` = 1 AND `pr_bahan_baku`.`stok_saat_ini` < `pr_bahan_baku`.`stok_minimum` ;

-- --------------------------------------------------------

--
-- Structure for view `v_total_jam_kerja_perintah`
--
DROP TABLE IF EXISTS `v_total_jam_kerja_perintah`;

CREATE ALGORITHM=UNDEFINED VIEW `v_total_jam_kerja_perintah`  AS SELECT `h`.`no_perintah` AS `no_perintah`, count(distinct `d`.`id_karyawan`) AS `jumlah_karyawan`, sum(`d`.`jam_kerja`) AS `total_jam_kerja` FROM (`pr_jam_kerja_tkl` `h` join `pr_detail_jam_kerja_tkl` `d` on(`d`.`no_jam_kerja` = `h`.`no_jam_kerja`)) WHERE `h`.`status_integrasi` = 'Tersedia' GROUP BY `h`.`no_perintah` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pr_bahan_baku`
--
ALTER TABLE `pr_bahan_baku`
  ADD PRIMARY KEY (`id_bahan`);

--
-- Indexes for table `pr_barang_jadi`
--
ALTER TABLE `pr_barang_jadi`
  ADD PRIMARY KEY (`id_barang`);

--
-- Indexes for table `pr_biaya_produksi`
--
ALTER TABLE `pr_biaya_produksi`
  ADD PRIMARY KEY (`id_biaya`),
  ADD KEY `fk_biaya_produksi_no_perintah` (`no_perintah`);

--
-- Indexes for table `pr_bom`
--
ALTER TABLE `pr_bom`
  ADD PRIMARY KEY (`id_bom`),
  ADD UNIQUE KEY `uq_bom_barang_versi` (`id_barang`,`versi`),
  ADD UNIQUE KEY `uq_bom_id_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `pr_detail_bom`
--
ALTER TABLE `pr_detail_bom`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dbom_bahan` (`id_bom`,`id_bahan`),
  ADD KEY `fk_detail_bom_id_bahan` (`id_bahan`);

--
-- Indexes for table `pr_detail_jam_kerja_tkl`
--
ALTER TABLE `pr_detail_jam_kerja_tkl`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_jk_karyawan` (`no_jam_kerja`,`id_karyawan`);

--
-- Indexes for table `pr_detail_permintaan_bahan`
--
ALTER TABLE `pr_detail_permintaan_bahan`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dpb_bahan` (`no_pb`,`id_bahan`),
  ADD KEY `fk_detail_permintaan_bahan_id_bahan` (`id_bahan`);

--
-- Indexes for table `pr_hpp_produksi`
--
ALTER TABLE `pr_hpp_produksi`
  ADD PRIMARY KEY (`id_hpp`),
  ADD UNIQUE KEY `uq_hpp_perintah` (`no_perintah`);

--
-- Indexes for table `pr_jam_kerja_tkl`
--
ALTER TABLE `pr_jam_kerja_tkl`
  ADD PRIMARY KEY (`no_jam_kerja`),
  ADD KEY `idx_jk_perintah` (`no_perintah`);

--
-- Indexes for table `pr_mutasi_stok`
--
ALTER TABLE `pr_mutasi_stok`
  ADD PRIMARY KEY (`id_mutasi`);

--
-- Indexes for table `pr_notifikasi`
--
ALTER TABLE `pr_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `pr_pemeriksaan_mutu`
--
ALTER TABLE `pr_pemeriksaan_mutu`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD KEY `fk_pemeriksaan_mutu_no_perintah` (`no_perintah`);

--
-- Indexes for table `pr_penerimaan_barang_jadi`
--
ALTER TABLE `pr_penerimaan_barang_jadi`
  ADD PRIMARY KEY (`no_pbj`),
  ADD KEY `fk_penerimaan_barang_jadi_no_perintah` (`no_perintah`),
  ADD KEY `fk_penerimaan_barang_jadi_id_barang` (`id_barang`);

--
-- Indexes for table `pr_pengguna`
--
ALTER TABLE `pr_pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `pr_perintah_produksi`
--
ALTER TABLE `pr_perintah_produksi`
  ADD PRIMARY KEY (`no_perintah`),
  ADD KEY `fk_perintah_produksi_id_barang` (`id_barang`),
  ADD KEY `fk_pp_bom_barang` (`id_bom`,`id_barang`);

--
-- Indexes for table `pr_permintaan_bahan`
--
ALTER TABLE `pr_permintaan_bahan`
  ADD PRIMARY KEY (`no_pb`),
  ADD KEY `fk_permintaan_bahan_no_perintah` (`no_perintah`);

--
-- Indexes for table `pr_tarif_pembebanan`
--
ALTER TABLE `pr_tarif_pembebanan`
  ADD PRIMARY KEY (`id_tarif`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pr_biaya_produksi`
--
ALTER TABLE `pr_biaya_produksi`
  MODIFY `id_biaya` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_bom`
--
ALTER TABLE `pr_bom`
  MODIFY `id_bom` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pr_detail_bom`
--
ALTER TABLE `pr_detail_bom`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_detail_jam_kerja_tkl`
--
ALTER TABLE `pr_detail_jam_kerja_tkl`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_detail_permintaan_bahan`
--
ALTER TABLE `pr_detail_permintaan_bahan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_hpp_produksi`
--
ALTER TABLE `pr_hpp_produksi`
  MODIFY `id_hpp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_mutasi_stok`
--
ALTER TABLE `pr_mutasi_stok`
  MODIFY `id_mutasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_notifikasi`
--
ALTER TABLE `pr_notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_pemeriksaan_mutu`
--
ALTER TABLE `pr_pemeriksaan_mutu`
  MODIFY `id_pemeriksaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pr_pengguna`
--
ALTER TABLE `pr_pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pr_tarif_pembebanan`
--
ALTER TABLE `pr_tarif_pembebanan`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pr_biaya_produksi`
--
ALTER TABLE `pr_biaya_produksi`
  ADD CONSTRAINT `fk_biaya_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pr_bom`
--
ALTER TABLE `pr_bom`
  ADD CONSTRAINT `fk_bom_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `pr_barang_jadi` (`id_barang`);

--
-- Constraints for table `pr_detail_bom`
--
ALTER TABLE `pr_detail_bom`
  ADD CONSTRAINT `fk_detail_bom_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `pr_bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `fk_detail_bom_id_bom` FOREIGN KEY (`id_bom`) REFERENCES `pr_bom` (`id_bom`);

--
-- Constraints for table `pr_detail_jam_kerja_tkl`
--
ALTER TABLE `pr_detail_jam_kerja_tkl`
  ADD CONSTRAINT `fk_detail_jam_kerja_tkl_no_jam_kerja` FOREIGN KEY (`no_jam_kerja`) REFERENCES `pr_jam_kerja_tkl` (`no_jam_kerja`);

--
-- Constraints for table `pr_detail_permintaan_bahan`
--
ALTER TABLE `pr_detail_permintaan_bahan`
  ADD CONSTRAINT `fk_detail_permintaan_bahan_id_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `pr_bahan_baku` (`id_bahan`),
  ADD CONSTRAINT `fk_detail_permintaan_bahan_no_pb` FOREIGN KEY (`no_pb`) REFERENCES `pr_permintaan_bahan` (`no_pb`);

--
-- Constraints for table `pr_hpp_produksi`
--
ALTER TABLE `pr_hpp_produksi`
  ADD CONSTRAINT `fk_hpp_produksi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pr_jam_kerja_tkl`
--
ALTER TABLE `pr_jam_kerja_tkl`
  ADD CONSTRAINT `fk_jam_kerja_tkl_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pr_pemeriksaan_mutu`
--
ALTER TABLE `pr_pemeriksaan_mutu`
  ADD CONSTRAINT `fk_pemeriksaan_mutu_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pr_penerimaan_barang_jadi`
--
ALTER TABLE `pr_penerimaan_barang_jadi`
  ADD CONSTRAINT `fk_penerimaan_barang_jadi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `pr_barang_jadi` (`id_barang`),
  ADD CONSTRAINT `fk_penerimaan_barang_jadi_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);

--
-- Constraints for table `pr_perintah_produksi`
--
ALTER TABLE `pr_perintah_produksi`
  ADD CONSTRAINT `fk_perintah_produksi_id_barang` FOREIGN KEY (`id_barang`) REFERENCES `pr_barang_jadi` (`id_barang`),
  ADD CONSTRAINT `fk_pp_bom_barang` FOREIGN KEY (`id_bom`,`id_barang`) REFERENCES `pr_bom` (`id_bom`, `id_barang`);

--
-- Constraints for table `pr_permintaan_bahan`
--
ALTER TABLE `pr_permintaan_bahan`
  ADD CONSTRAINT `fk_permintaan_bahan_no_perintah` FOREIGN KEY (`no_perintah`) REFERENCES `pr_perintah_produksi` (`no_perintah`);





-- === SIKLUS PENGELUARAN (pg_*) ===
-- SIA MBR - MySQL 8.0+
-- Basis: modul pada desain SIA MBR (Master Data, Siklus Pengeluaran, Siklus Produksi)
-- Jalankan: mysql -u root -p < sia_mbr.sql



CREATE TABLE pg_roles (
  role_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE pg_employees (
  employee_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(30) NOT NULL UNIQUE,
  employee_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30), email VARCHAR(120), position_name VARCHAR(80),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pg_users (
  user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id BIGINT UNSIGNED UNIQUE,
  role_id BIGINT UNSIGNED NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  last_login DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_employee FOREIGN KEY (employee_id) REFERENCES pg_employees(employee_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES pg_roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE pg_customers (
  customer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  customer_type VARCHAR(40) NOT NULL DEFAULT 'Retail',
  phone VARCHAR(30), email VARCHAR(120),
  credit_limit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  address TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pg_suppliers (
  supplier_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_code VARCHAR(30) NOT NULL UNIQUE,
  supplier_name VARCHAR(120) NOT NULL,
  supplier_type VARCHAR(40) NOT NULL DEFAULT 'Bahan Baku',
  payment_term_days INT NOT NULL DEFAULT 30,
  contact_person VARCHAR(120), phone VARCHAR(30), email VARCHAR(120), address TEXT,
  bank_name VARCHAR(100), bank_account_no VARCHAR(60), bank_account_name VARCHAR(120),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pg_items (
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

CREATE TABLE pg_chart_of_accounts (
  account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_code VARCHAR(30) NOT NULL UNIQUE,
  account_name VARCHAR(120) NOT NULL,
  account_type ENUM('ASET','LIABILITAS','EKUITAS','PENDAPATAN','BEBAN') NOT NULL,
  normal_balance ENUM('DEBIT','KREDIT') NOT NULL,
  parent_account_id BIGINT UNSIGNED,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_coa_parent FOREIGN KEY (parent_account_id) REFERENCES pg_chart_of_accounts(account_id)
) ENGINE=InnoDB;

CREATE TABLE pg_bank_accounts (
  bank_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_name VARCHAR(100) NOT NULL,
  bank_name VARCHAR(100) NOT NULL,
  account_number VARCHAR(60) NOT NULL UNIQUE,
  account_holder VARCHAR(120) NOT NULL,
  coa_account_id BIGINT UNSIGNED,
  current_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_bank_coa FOREIGN KEY (coa_account_id) REFERENCES pg_chart_of_accounts(account_id)
) ENGINE=InnoDB;

-- Siklus Pengeluaran
CREATE TABLE pg_purchase_requisitions (
  pr_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_number VARCHAR(40) NOT NULL UNIQUE,
  request_date DATE NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  department VARCHAR(80), purpose TEXT,
  status ENUM('DRAFT','DIAJUKAN','DISETUJUI','DITOLAK','DIPROSES','SELESAI') NOT NULL DEFAULT 'DRAFT',
  approved_by BIGINT UNSIGNED,
  approved_at DATETIME,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (requested_by) REFERENCES pg_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_purchase_requisition_details (
  pr_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pr_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  needed_date DATE,
  notes VARCHAR(255),
  FOREIGN KEY (pr_id) REFERENCES pg_purchase_requisitions(pr_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES pg_items(item_id),
  CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE pg_purchase_orders (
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
  FOREIGN KEY (pr_id) REFERENCES pg_purchase_requisitions(pr_id),
  FOREIGN KEY (supplier_id) REFERENCES pg_suppliers(supplier_id),
  FOREIGN KEY (created_by) REFERENCES pg_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_purchase_order_details (
  po_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  received_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (po_id) REFERENCES pg_purchase_orders(po_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES pg_items(item_id),
  CHECK (quantity > 0), CHECK (unit_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE pg_goods_receipts (
  receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_number VARCHAR(40) NOT NULL UNIQUE,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_date DATE NOT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  delivery_note_no VARCHAR(60),
  status ENUM('DRAFT','MENUNGGU_QC','DITERIMA','DITERIMA_SEBAGIAN','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  notes TEXT,
  FOREIGN KEY (po_id) REFERENCES pg_purchase_orders(po_id),
  FOREIGN KEY (received_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_goods_receipt_details (
  receipt_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity_received DECIMAL(18,3) NOT NULL,
  quantity_accepted DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_rejected DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (receipt_id) REFERENCES pg_goods_receipts(receipt_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES pg_purchase_order_details(po_detail_id),
  CHECK (quantity_received >= 0), CHECK (quantity_accepted >= 0), CHECK (quantity_rejected >= 0)
) ENGINE=InnoDB;

CREATE TABLE pg_quality_inspections (
  inspection_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_detail_id BIGINT UNSIGNED NOT NULL,
  inspection_date DATETIME NOT NULL,
  inspected_by BIGINT UNSIGNED NOT NULL,
  result ENUM('LOLOS','GAGAL','LOLOS_SEBAGIAN') NOT NULL,
  accepted_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  rejected_quantity DECIMAL(18,3) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (receipt_detail_id) REFERENCES pg_goods_receipt_details(receipt_detail_id) ON DELETE CASCADE,
  FOREIGN KEY (inspected_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_supplier_invoices (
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
  FOREIGN KEY (supplier_id) REFERENCES pg_suppliers(supplier_id),
  FOREIGN KEY (po_id) REFERENCES pg_purchase_orders(po_id),
  FOREIGN KEY (created_by) REFERENCES pg_employees(employee_id),
  UNIQUE KEY uq_supplier_invoice (supplier_id, supplier_invoice_no)
) ENGINE=InnoDB;

CREATE TABLE pg_invoice_details (
  invoice_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_detail_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(18,3) NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES pg_supplier_invoices(invoice_id) ON DELETE CASCADE,
  FOREIGN KEY (po_detail_id) REFERENCES pg_purchase_order_details(po_detail_id)
) ENGINE=InnoDB;

CREATE TABLE pg_three_way_matchings (
  matching_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  po_id BIGINT UNSIGNED NOT NULL,
  receipt_id BIGINT UNSIGNED NOT NULL,
  matched_by BIGINT UNSIGNED NOT NULL,
  matched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  result ENUM('COCOK','TIDAK_COCOK','PERLU_REVIEW') NOT NULL,
  difference_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  notes TEXT,
  FOREIGN KEY (invoice_id) REFERENCES pg_supplier_invoices(invoice_id),
  FOREIGN KEY (po_id) REFERENCES pg_purchase_orders(po_id),
  FOREIGN KEY (receipt_id) REFERENCES pg_goods_receipts(receipt_id),
  FOREIGN KEY (matched_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_payable_payments (
  payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  invoice_id BIGINT UNSIGNED NOT NULL,
  bank_account_id BIGINT UNSIGNED NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  payment_method ENUM('TRANSFER','TUNAI','GIRO','LAINNYA') NOT NULL,
  reference_no VARCHAR(80), status ENUM('DRAFT','MENUNGGU_APPROVAL','DISETUJUI','DIBAYAR','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  created_by BIGINT UNSIGNED NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES pg_supplier_invoices(invoice_id),
  FOREIGN KEY (bank_account_id) REFERENCES pg_bank_accounts(bank_account_id),
  FOREIGN KEY (created_by) REFERENCES pg_employees(employee_id),
  CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE pg_payment_approvals (
  approval_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  approver_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  decision_at DATETIME,
  notes TEXT,
  FOREIGN KEY (payment_id) REFERENCES pg_payable_payments(payment_id) ON DELETE CASCADE,
  FOREIGN KEY (approver_id) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

-- Siklus Produksi
CREATE TABLE pg_products (
  product_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL UNIQUE,
  product_description TEXT,
  FOREIGN KEY (item_id) REFERENCES pg_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE pg_bills_of_materials (
  bom_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  version_no VARCHAR(20) NOT NULL DEFAULT '1',
  effective_date DATE NOT NULL,
  status ENUM('DRAFT','AKTIF','NONAKTIF') NOT NULL DEFAULT 'DRAFT',
  output_quantity DECIMAL(18,3) NOT NULL DEFAULT 1,
  notes TEXT,
  FOREIGN KEY (product_id) REFERENCES pg_products(product_id),
  UNIQUE KEY uq_bom_version (product_id, version_no)
) ENGINE=InnoDB;

CREATE TABLE pg_bom_details (
  bom_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bom_id BIGINT UNSIGNED NOT NULL,
  material_item_id BIGINT UNSIGNED NOT NULL,
  quantity_required DECIMAL(18,3) NOT NULL,
  scrap_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (bom_id) REFERENCES pg_bills_of_materials(bom_id) ON DELETE CASCADE,
  FOREIGN KEY (material_item_id) REFERENCES pg_items(item_id),
  CHECK (quantity_required > 0)
) ENGINE=InnoDB;

CREATE TABLE pg_production_orders (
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
  FOREIGN KEY (product_id) REFERENCES pg_products(product_id),
  FOREIGN KEY (bom_id) REFERENCES pg_bills_of_materials(bom_id),
  FOREIGN KEY (created_by) REFERENCES pg_employees(employee_id),
  CHECK (planned_quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE pg_material_requests (
  material_request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_number VARCHAR(40) NOT NULL UNIQUE,
  production_order_id BIGINT UNSIGNED NOT NULL,
  request_date DATE NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  status ENUM('DRAFT','DIAJUKAN','DISETUJUI','DIPENUHI','DITOLAK') NOT NULL DEFAULT 'DRAFT',
  approved_by BIGINT UNSIGNED,
  FOREIGN KEY (production_order_id) REFERENCES pg_production_orders(production_order_id),
  FOREIGN KEY (requested_by) REFERENCES pg_employees(employee_id),
  FOREIGN KEY (approved_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_material_request_details (
  material_request_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  material_request_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  quantity_requested DECIMAL(18,3) NOT NULL,
  quantity_issued DECIMAL(18,3) NOT NULL DEFAULT 0,
  FOREIGN KEY (material_request_id) REFERENCES pg_material_requests(material_request_id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES pg_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE pg_material_issues (
  material_issue_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  issue_number VARCHAR(40) NOT NULL UNIQUE,
  material_request_id BIGINT UNSIGNED NOT NULL,
  issue_date DATE NOT NULL,
  issued_by BIGINT UNSIGNED NOT NULL,
  notes TEXT,
  FOREIGN KEY (material_request_id) REFERENCES pg_material_requests(material_request_id),
  FOREIGN KEY (issued_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_material_issue_details (
  material_issue_detail_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  material_issue_id BIGINT UNSIGNED NOT NULL,
  material_request_detail_id BIGINT UNSIGNED NOT NULL,
  quantity_issued DECIMAL(18,3) NOT NULL,
  unit_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (material_issue_id) REFERENCES pg_material_issues(material_issue_id) ON DELETE CASCADE,
  FOREIGN KEY (material_request_detail_id) REFERENCES pg_material_request_details(material_request_detail_id)
) ENGINE=InnoDB;

CREATE TABLE pg_production_quality_checks (
  production_qc_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  production_order_id BIGINT UNSIGNED NOT NULL,
  inspection_date DATETIME NOT NULL,
  inspected_by BIGINT UNSIGNED NOT NULL,
  quantity_checked DECIMAL(18,3) NOT NULL,
  quantity_passed DECIMAL(18,3) NOT NULL DEFAULT 0,
  quantity_failed DECIMAL(18,3) NOT NULL DEFAULT 0,
  result ENUM('LOLOS','GAGAL','LOLOS_SEBAGIAN') NOT NULL,
  notes TEXT,
  FOREIGN KEY (production_order_id) REFERENCES pg_production_orders(production_order_id),
  FOREIGN KEY (inspected_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_finished_goods_receipts (
  finished_receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  finished_receipt_number VARCHAR(40) NOT NULL UNIQUE,
  production_order_id BIGINT UNSIGNED NOT NULL,
  receipt_date DATE NOT NULL,
  quantity_received DECIMAL(18,3) NOT NULL,
  received_by BIGINT UNSIGNED NOT NULL,
  notes TEXT,
  FOREIGN KEY (production_order_id) REFERENCES pg_production_orders(production_order_id),
  FOREIGN KEY (received_by) REFERENCES pg_employees(employee_id)
) ENGINE=InnoDB;

CREATE TABLE pg_production_costs (
  production_cost_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  production_order_id BIGINT UNSIGNED NOT NULL,
  cost_date DATE NOT NULL,
  cost_type ENUM('BAHAN_BAKU','TENAGA_KERJA','OVERHEAD') NOT NULL,
  description VARCHAR(255),
  amount DECIMAL(18,2) NOT NULL,
  account_id BIGINT UNSIGNED,
  FOREIGN KEY (production_order_id) REFERENCES pg_production_orders(production_order_id),
  FOREIGN KEY (account_id) REFERENCES pg_chart_of_accounts(account_id)
) ENGINE=InnoDB;

CREATE TABLE pg_inventory_movements (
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
  FOREIGN KEY (item_id) REFERENCES pg_items(item_id),
  FOREIGN KEY (created_by) REFERENCES pg_employees(employee_id),
  CHECK (quantity_in >= 0), CHECK (quantity_out >= 0)
) ENGINE=InnoDB;

-- Seed role awal (akun pengguna dibuat melalui proses administrasi; password wajib di-hash aplikasi)
INSERT IGNORE INTO pg_roles(role_name, description) VALUES
('ADMIN_MASTER_DATA','Mengelola data referensi'),
('STAFF_KASIR','Mengelola transaksi pembayaran'),
('STAFF_AKUNTANSI','Mengelola transaksi akuntansi, pembelian, dan produksi');

-- === SIKLUS AKUNTANSI (ak_*) ===
-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 02:22 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.4.28








--
-- Database: `db_akuntansi`
--

DELIMITER $$
--
-- Procedures
--
CREATE PROCEDURE `sp_balik_jurnal` (IN `p_no_jurnal` VARCHAR(20), IN `p_id_user` INT, IN `p_tanggal` DATE, IN `p_alasan` VARCHAR(150), OUT `p_no_baru` VARCHAR(20))   BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_dibalik VARCHAR(20);
  DECLARE v_siklus VARCHAR(20);
  DECLARE v_ket VARCHAR(200);
  DECLARE v_tgl DATE;
  DECLARE v_err VARCHAR(255);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    DELETE FROM ak_detail_jurnal WHERE no_jurnal = p_no_baru;
    DELETE FROM ak_jurnal_umum WHERE no_jurnal = p_no_baru AND status_posting = 'Draft';
    SET p_no_baru = NULL;
    RESIGNAL;
  END;

  SELECT status_posting, dibalik_oleh, siklus, keterangan
    INTO v_status, v_dibalik, v_siklus, v_ket
  FROM ak_jurnal_umum WHERE no_jurnal = p_no_jurnal FOR UPDATE;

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

  INSERT INTO ak_jurnal_umum (no_jurnal, tanggal, siklus, sumber, no_referensi, keterangan,
                           status_posting, no_jurnal_asal, id_user)
  VALUES (p_no_baru, v_tgl, v_siklus, 'Manual', p_no_jurnal,
          LEFT(CONCAT('Pembalik ', p_no_jurnal, ': ', COALESCE(p_alasan, v_ket)), 200),
          'Draft', p_no_jurnal, p_id_user);

  INSERT INTO ak_detail_jurnal (no_jurnal, urutan, kode_akun, debit, kredit, keterangan)
  SELECT p_no_baru, urutan, kode_akun, kredit, debit, keterangan
  FROM ak_detail_jurnal WHERE no_jurnal = p_no_jurnal;

  UPDATE ak_jurnal_umum SET status_posting = 'Posted', id_user_posting = p_id_user WHERE no_jurnal = p_no_baru;
  UPDATE ak_jurnal_umum SET dibalik_oleh = p_no_baru WHERE no_jurnal = p_no_jurnal;

  INSERT INTO ak_audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
  VALUES (p_id_user, 'Jurnal & Laporan', 'Tambah', 'jurnal_umum', p_no_baru, p_no_jurnal, p_alasan);
END$$

CREATE PROCEDURE `sp_buat_jurnal_mutasi` (IN `p_id_mutasi` BIGINT, IN `p_id_user` INT, OUT `p_no_jurnal` VARCHAR(20))   BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_tgl DATE;
  DECLARE v_nominal DECIMAL(15,2);
  DECLARE v_uraian VARCHAR(200);
  DECLARE v_akun VARCHAR(10);
  DECLARE v_s VARCHAR(10);

  SET p_no_jurnal = NULL;

  SELECT m.status_cocok, m.tanggal, m.nominal, m.uraian, r.kode_akun
    INTO v_status, v_tgl, v_nominal, v_uraian, v_akun
  FROM ak_mutasi_bank m
  JOIN ak_rekening_bank r ON r.id_rekening = m.id_rekening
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
    UPDATE ak_mutasi_bank
       SET status_cocok = 'Cocok', no_jurnal = p_no_jurnal
     WHERE id_mutasi_bank = p_id_mutasi;
  ELSE
    SET p_no_jurnal = NULL;
  END IF;
END$$

CREATE PROCEDURE `sp_cocokkan_mutasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7))   BEGIN
    DECLARE v_selesai INT DEFAULT 0;
    DECLARE v_id BIGINT;
    DECLARE v_tgl DATE;
    DECLARE v_nominal DECIMAL(15,2);
    DECLARE v_ref VARCHAR(30);
    DECLARE v_akun VARCHAR(10);
    DECLARE v_j VARCHAR(20);

    DECLARE c_mutasi CURSOR FOR
        SELECT id_mutasi_bank, tanggal, nominal, no_referensi_bank
        FROM ak_mutasi_bank
        WHERE id_rekening = p_id_rekening
          AND BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
          AND BINARY status_cocok <> BINARY 'Cocok'
        ORDER BY tanggal, id_mutasi_bank;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_selesai = 1;

    SELECT kode_akun
      INTO v_akun
    FROM ak_rekening_bank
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
        FROM ak_jurnal_umum j
        JOIN ak_detail_jurnal d
          ON BINARY d.no_jurnal = BINARY j.no_jurnal
         AND BINARY d.kode_akun = BINARY v_akun
         AND (d.debit - d.kredit) = v_nominal
        WHERE BINARY j.status_posting = BINARY 'Posted'
          AND NOT EXISTS (
              SELECT 1
              FROM ak_mutasi_bank x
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
            UPDATE ak_mutasi_bank
               SET status_cocok = 'Cocok',
                   no_jurnal = v_j
             WHERE id_mutasi_bank = v_id;
        ELSE
            UPDATE ak_mutasi_bank
               SET status_cocok = 'Belum Ada Jurnal',
                   no_jurnal = NULL
             WHERE id_mutasi_bank = v_id;
        END IF;
    END LOOP;

    CLOSE c_mutasi;
END$$

CREATE PROCEDURE `sp_hitung_buku_besar` (IN `p_periode` CHAR(7))   BEGIN
  INSERT INTO ak_buku_besar (kode_akun, periode, saldo_awal, total_debit, total_kredit, saldo_akhir)
  SELECT kode_akun, periode, saldo_awal, total_debit, total_kredit, saldo_akhir
  FROM v_buku_besar_live
  WHERE BINARY periode = BINARY p_periode
  ON DUPLICATE KEY UPDATE
    saldo_awal = VALUES(saldo_awal),
    total_debit = VALUES(total_debit),
    total_kredit = VALUES(total_kredit),
    saldo_akhir = VALUES(saldo_akhir);
END$$

CREATE PROCEDURE `sp_isi_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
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
  FROM ak_detail_jurnal d
  JOIN ak_jurnal_umum j ON j.no_jurnal = d.no_jurnal
  WHERE BINARY j.periode = BINARY p_periode
    AND BINARY j.status_posting = BINARY 'Posted';

  SELECT COUNT(*), COALESCE(SUM(t.n < 2), 0)
    INTO v_total, v_kurang
  FROM (
    SELECT j.no_jurnal, COUNT(d.id_detail) AS n
    FROM ak_jurnal_umum j
    LEFT JOIN ak_detail_jurnal d ON d.no_jurnal = j.no_jurnal
    WHERE BINARY j.periode = BINARY p_periode
    GROUP BY j.no_jurnal
  ) t;

  SELECT COUNT(*) INTO v_draft
  FROM ak_jurnal_umum
  WHERE BINARY periode = BINARY p_periode
    AND BINARY status_posting = BINARY 'Draft';

  SELECT COUNT(*) INTO v_mutasi
  FROM ak_mutasi_bank
  WHERE BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
    AND BINARY status_cocok <> BINARY 'Cocok';

  SELECT COUNT(*) INTO v_antrean
  FROM ak_antrean_jurnal
  WHERE BINARY DATE_FORMAT(tanggal, '%Y-%m') = BINARY p_periode
    AND BINARY status <> BINARY 'Berhasil';

  SELECT COUNT(*) INTO v_rekon
  FROM ak_rekening_bank rb
  WHERE rb.status_aktif = 1
    AND NOT EXISTS (
      SELECT 1 FROM ak_rekonsiliasi_kas_bank r
      WHERE r.id_rekening = rb.id_rekening
        AND BINARY r.periode = BINARY p_periode
        AND BINARY r.status = BINARY 'Sesuai'
    );

  DELETE FROM ak_hasil_validasi_periode
  WHERE BINARY periode = BINARY p_periode;

  INSERT INTO ak_hasil_validasi_periode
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

CREATE PROCEDURE `sp_kunci_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL sp_isi_validasi_periode(p_periode, p_id_user);

  IF EXISTS (
    SELECT 1 FROM ak_hasil_validasi_periode
    WHERE BINARY periode = BINARY p_periode
      AND BINARY status <> BINARY 'Lulus'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode belum dapat dikunci: masih ada pemeriksaan yang belum lulus';
  END IF;

  CALL sp_hitung_buku_besar(p_periode);

  UPDATE ak_periode_akuntansi
  SET status = 'Dikunci', tgl_kunci = NOW(), id_user_kunci = p_id_user
  WHERE BINARY periode = BINARY p_periode
    AND BINARY status = BINARY 'Terbuka';

  INSERT INTO ak_audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
  VALUES (p_id_user, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', p_periode, 'Terbuka', 'Dikunci');
END$$

CREATE PROCEDURE `sp_nomor_dokumen` (IN `p_prefix` VARCHAR(10), IN `p_tanggal` DATE, OUT `p_nomor` VARCHAR(20))   BEGIN
  DECLARE v_ym CHAR(6);
  DECLARE v_n INT;

  SET v_ym = DATE_FORMAT(p_tanggal, '%Y%m');

  INSERT INTO `ak_urutan_dokumen` (`prefix`, `periode`, `terakhir`)
  VALUES (p_prefix, v_ym, 1)
  ON DUPLICATE KEY UPDATE `terakhir` = `terakhir` + 1;

  SELECT `terakhir` INTO v_n
  FROM `ak_urutan_dokumen`
  WHERE BINARY `prefix` = BINARY p_prefix
    AND BINARY `periode` = BINARY v_ym;

  SET p_nomor = CONCAT(p_prefix, '-', v_ym, '-', LPAD(v_n, 4, '0'));
END$$

CREATE PROCEDURE `sp_pastikan_periode_terbuka` (IN `p_tanggal` DATE)   BEGIN
  DECLARE v_periode CHAR(7);
  DECLARE v_status VARCHAR(10);

  SET v_periode = DATE_FORMAT(p_tanggal, '%Y-%m');

  SELECT `status` INTO v_status
  FROM `ak_periode_akuntansi`
  WHERE BINARY `periode` = BINARY v_periode;

  IF v_status IS NULL THEN
    INSERT IGNORE INTO `ak_periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`)
    VALUES (v_periode, DATE_FORMAT(p_tanggal, '%Y-%m-01'), LAST_DAY(p_tanggal));
  ELSEIF v_status = 'Dikunci' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode akuntansi sudah dikunci; transaksi tidak dapat diinput';
  END IF;
END$$

CREATE PROCEDURE `sp_proses_antrean` (IN `p_id` BIGINT)   BEGIN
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
  FROM ak_antrean_jurnal q
  JOIN ak_sumber_peristiwa e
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
        DELETE FROM ak_detail_jurnal
        WHERE BINARY no_jurnal = BINARY v_no;
        DELETE FROM ak_jurnal_umum
        WHERE BINARY no_jurnal = BINARY v_no
          AND BINARY status_posting = BINARY 'Draft';
        UPDATE ak_antrean_jurnal
           SET status = 'Gagal', no_jurnal = NULL,
               pesan_error = LEFT(v_err, 255),
               percobaan = percobaan + 1,
               diproses_at = NOW()
         WHERE id_antrean = p_id;
        INSERT INTO ak_notifikasi
          (id_user_penerima, judul, pesan, jenis, no_referensi)
        SELECT p.id_user, 'Sinkronisasi jurnal gagal',
               CONCAT(v_kode, ' ', v_ref, ': ', LEFT(v_err, 300)),
               'Gagal', v_ref
        FROM ak_pengguna p
        JOIN ak_role r ON r.id_role = p.id_role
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
      FROM ak_aturan_jurnal r
      LEFT JOIN ak_antrean_komponen k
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
        FROM ak_aturan_jurnal r
        JOIN ak_antrean_komponen k
          ON k.id_antrean = p_id
         AND BINARY k.komponen = BINARY r.komponen
         AND k.nilai > 0
        LEFT JOIN ak_akun a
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
        (SELECT id_user FROM ak_pengguna
         WHERE BINARY username = BINARY 'sistem')
      );
      IF v_user IS NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pengguna sistem belum tersedia untuk pencatat jurnal otomatis';
      END IF;

      CALL sp_nomor_dokumen('JU', v_tgl, v_no);

      INSERT INTO ak_jurnal_umum
        (no_jurnal, tanggal, siklus, sumber, kode_peristiwa,
         no_referensi, no_referensi_bank, keterangan,
         status_posting, id_user)
      VALUES
        (v_no, v_tgl, v_siklus, 'Otomatis', v_kode,
         v_ref, v_bank, COALESCE(v_ket, CONCAT(v_awal, ' ', v_ref)),
         'Draft', v_user);

      INSERT INTO ak_detail_jurnal
        (no_jurnal, urutan, kode_akun, debit, kredit, keterangan)
      SELECT
        v_no,
        r.urutan,
        IF(r.akun_dinamis = 1,
           COALESCE(k.kode_akun, r.kode_akun), r.kode_akun),
        IF(BINARY r.posisi = BINARY 'Debit', k.nilai, 0),
        IF(BINARY r.posisi = BINARY 'Kredit', k.nilai, 0),
        COALESCE(r.keterangan_baris, r.komponen)
      FROM ak_aturan_jurnal r
      JOIN ak_antrean_komponen k
        ON k.id_antrean = p_id
       AND BINARY k.komponen = BINARY r.komponen
      WHERE BINARY r.kode_peristiwa = BINARY v_kode
        AND k.nilai > 0
      ORDER BY r.urutan;

      UPDATE ak_jurnal_umum
         SET status_posting = 'Posted', id_user_posting = v_user
       WHERE BINARY no_jurnal = BINARY v_no;

      UPDATE ak_antrean_jurnal
         SET status = 'Berhasil', no_jurnal = v_no, pesan_error = NULL,
             percobaan = percobaan + 1, diproses_at = NOW()
       WHERE id_antrean = p_id;
    END;
  END IF;
END$$

CREATE PROCEDURE `sp_proses_antrean_tertunda` ()   BEGIN
  DECLARE v_selesai INT DEFAULT 0;
  DECLARE v_id BIGINT;
  DECLARE c_antrean CURSOR FOR
    SELECT id_antrean FROM ak_antrean_jurnal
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

  SELECT status, COUNT(*) AS jumlah FROM ak_antrean_jurnal GROUP BY status;
END$$

CREATE PROCEDURE `sp_rekonsiliasi` (IN `p_id_rekening` INT, IN `p_periode` CHAR(7), IN `p_id_user_kasir` INT, IN `p_id_user_akuntansi` INT)   BEGIN
  DECLARE v_akun VARCHAR(10);
  DECLARE v_bank DECIMAL(15,2);
  DECLARE v_buku DECIMAL(15,2);

  SELECT kode_akun
    INTO v_akun
  FROM ak_rekening_bank
  WHERE id_rekening = p_id_rekening;

  IF v_akun IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Rekening bank tidak ditemukan';
  END IF;

  SELECT saldo_akhir_bank
    INTO v_bank
  FROM ak_rekening_koran_upload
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
    FROM ak_saldo_awal_akun
    WHERE BINARY kode_akun = BINARY v_akun;
    SET v_buku = COALESCE(v_buku, 0);
  END IF;

  INSERT INTO ak_rekonsiliasi_kas_bank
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
  FROM ak_rekonsiliasi_kas_bank
  WHERE id_rekening = p_id_rekening
    AND BINARY periode = BINARY p_periode;
END$$

CREATE PROCEDURE `sp_sinkron_produksi` (IN `p_id_user` INT)   BEGIN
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
    WHERE b.no_perintah NOT IN (SELECT no_referensi FROM ak_antrean_jurnal
                                WHERE kode_peristiwa = 'PR-BIAYA' AND status = 'Berhasil')
    GROUP BY b.no_perintah
    HAVING COUNT(DISTINCT b.jenis_biaya) = 3;

  DECLARE c_hpp CURSOR FOR
    SELECT h.no_perintah, h.tanggal_hitung, h.total_hpp, h.id_user_akuntansi
    FROM db_produksi.hpp_produksi h
    WHERE h.no_jurnal IS NULL
      AND EXISTS (SELECT 1 FROM ak_antrean_jurnal a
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

CREATE PROCEDURE `sp_terima_peristiwa` (IN `p_kode` VARCHAR(20), IN `p_no_referensi` VARCHAR(30), IN `p_tanggal` DATE, IN `p_komponen` JSON, IN `p_id_user` INT, IN `p_no_ref_bank` VARCHAR(30), IN `p_keterangan` VARCHAR(200), OUT `p_no_jurnal` VARCHAR(20), OUT `p_status` VARCHAR(10))   sp_main: BEGIN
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

CREATE PROCEDURE `sp_validasi_periode` (IN `p_periode` CHAR(7), IN `p_id_user` INT)   BEGIN
  CALL sp_isi_validasi_periode(p_periode, p_id_user);
  SELECT kode_cek, judul, detail, status, dijalankan_at
  FROM ak_hasil_validasi_periode
  WHERE BINARY periode = BINARY p_periode
  ORDER BY id_hasil;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_akun`
--

CREATE TABLE `ak_akun` (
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
-- Dumping data for table `ak_akun`
--

INSERT INTO `ak_akun` (`kode_akun`, `nama_akun`, `kelompok`, `saldo_normal`, `kode_induk`, `tipe`, `kas_bank`, `status_aktif`) VALUES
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
-- Table structure for table `ak_antrean_jurnal`
--

CREATE TABLE `ak_antrean_jurnal` (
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
-- Dumping data for table `ak_antrean_jurnal`
--

INSERT INTO `ak_antrean_jurnal` (`id_antrean`, `kode_peristiwa`, `no_referensi`, `tanggal`, `keterangan`, `no_referensi_bank`, `status`, `no_jurnal`, `pesan_error`, `percobaan`, `id_user_pengirim`, `diterima_at`, `diproses_at`) VALUES
(1, 'UM-BANK-BEBAN', 'MB-2', '2026-12-09', 'BIAYA ADMINISTRASI BANK', NULL, 'Berhasil', 'JU-202612-0003', NULL, 1, 2, '2026-12-09 19:23:16', '2026-12-09 19:23:17');

--
-- Triggers `ak_antrean_jurnal`
--
DELIMITER $$
CREATE TRIGGER `trg_antrean_bd` BEFORE DELETE ON `ak_antrean_jurnal` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Antrean sinkronisasi merupakan jejak audit dan tidak boleh dihapus';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_antrean_komponen`
--

CREATE TABLE `ak_antrean_komponen` (
  `id` bigint(20) NOT NULL,
  `id_antrean` bigint(20) NOT NULL,
  `komponen` varchar(30) NOT NULL,
  `nilai` decimal(15,2) NOT NULL,
  `kode_akun` varchar(10) DEFAULT NULL COMMENT 'Penimpa akun untuk baris aturan ber-akun_dinamis'
) ;

--
-- Dumping data for table `ak_antrean_komponen`
--

INSERT INTO `ak_antrean_komponen` (`id`, `id_antrean`, `komponen`, `nilai`, `kode_akun`) VALUES
(1, 1, 'nilai', 15000.00, '1102');

-- --------------------------------------------------------

--
-- Table structure for table `ak_aturan_jurnal`
--

CREATE TABLE `ak_aturan_jurnal` (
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
-- Dumping data for table `ak_aturan_jurnal`
--

INSERT INTO `ak_aturan_jurnal` (`id_aturan`, `kode_peristiwa`, `urutan`, `kode_akun`, `posisi`, `komponen`, `akun_dinamis`, `keterangan_baris`) VALUES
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
-- Table structure for table `ak_audit_log`
--

CREATE TABLE `ak_audit_log` (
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
-- Dumping data for table `ak_audit_log`
--

INSERT INTO `ak_audit_log` (`id_log`, `waktu`, `id_user`, `modul`, `aksi`, `tabel_target`, `id_record`, `nilai_lama`, `nilai_baru`, `ip_address`) VALUES
(1, '2026-12-09 18:23:59', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0002', 'Draft', 'Posted', NULL),
(2, '2026-12-09 18:24:05', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0001', 'Draft', 'Posted', NULL),
(3, '2026-12-09 19:23:17', 2, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', 'JU-202612-0003', 'Draft', 'Posted', NULL),
(4, '2026-12-09 20:03:34', 4, 'Jurnal & Laporan', 'Ubah', 'periode_akuntansi', '2026-12', 'Terbuka', 'Dikunci', NULL);

--
-- Triggers `ak_audit_log`
--
DELIMITER $$
CREATE TRIGGER `trg_audit_bd` BEFORE DELETE ON `ak_audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak boleh dihapus';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_audit_bu` BEFORE UPDATE ON `ak_audit_log` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log tidak dapat diubah';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_buku_besar`
--

CREATE TABLE `ak_buku_besar` (
  `id_bb` int(11) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `periode` char(7) NOT NULL,
  `saldo_awal` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Bertanda menurut sisi normal akun (positif = sesuai sisi normal)',
  `total_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_akhir` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Foto saldo akun per periode (diisi sp_hitung_buku_besar saat periode dikunci). Data langsung: v_buku_besar_live.';

--
-- Dumping data for table `ak_buku_besar`
--

INSERT INTO `ak_buku_besar` (`id_bb`, `kode_akun`, `periode`, `saldo_awal`, `total_debit`, `total_kredit`, `saldo_akhir`) VALUES
(1, '1101', '2026-12', 0.00, 100000.00, 0.00, 100000.00),
(2, '1102', '2026-12', 0.00, 100000.00, 15000.00, 85000.00),
(3, '1201', '2026-12', 0.00, 0.00, 200000.00, -200000.00),
(4, '5302', '2026-12', 0.00, 15000.00, 0.00, 15000.00);

-- --------------------------------------------------------

--
-- Table structure for table `ak_detail_jurnal`
--

CREATE TABLE `ak_detail_jurnal` (
  `id_detail` int(11) NOT NULL,
  `no_jurnal` varchar(20) NOT NULL,
  `urutan` smallint(6) NOT NULL,
  `kode_akun` varchar(10) NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(150) DEFAULT NULL
) ;

--
-- Dumping data for table `ak_detail_jurnal`
--

INSERT INTO `ak_detail_jurnal` (`id_detail`, `no_jurnal`, `urutan`, `kode_akun`, `debit`, `kredit`, `keterangan`) VALUES
(5, 'JU-202612-0002', 1, '1102', 100000.00, 0.00, NULL),
(6, 'JU-202612-0002', 2, '1201', 0.00, 100000.00, NULL),
(7, 'JU-202612-0001', 1, '1101', 100000.00, 0.00, NULL),
(8, 'JU-202612-0001', 2, '1201', 0.00, 100000.00, NULL),
(9, 'JU-202612-0003', 1, '5302', 15000.00, 0.00, 'Beban administrasi bank'),
(10, 'JU-202612-0003', 2, '1102', 0.00, 15000.00, 'Kas/bank');

--
-- Triggers `ak_detail_jurnal`
--
DELIMITER $$
CREATE TRIGGER `trg_dj_bd` BEFORE DELETE ON `ak_detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  SELECT status_posting INTO v_status FROM ak_jurnal_umum WHERE no_jurnal = OLD.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris jurnal Posted tidak boleh dihapus';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dj_bi` BEFORE INSERT ON `ak_detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_tipe VARCHAR(10);
  DECLARE v_aktif TINYINT;
  SELECT status_posting INTO v_status FROM ak_jurnal_umum WHERE no_jurnal = NEW.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris hanya dapat ditambah pada jurnal berstatus Draft';
  END IF;
  SELECT tipe, status_aktif INTO v_tipe, v_aktif FROM ak_akun WHERE kode_akun = NEW.kode_akun;
  IF v_tipe <> 'Detail' OR v_aktif = 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Akun harus berupa akun Detail yang aktif';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dj_bu` BEFORE UPDATE ON `ak_detail_jurnal` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(10);
  DECLARE v_tipe VARCHAR(10);
  DECLARE v_aktif TINYINT;
  IF NEW.no_jurnal <> OLD.no_jurnal THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Baris jurnal tidak dapat dipindah ke jurnal lain';
  END IF;
  SELECT status_posting INTO v_status FROM ak_jurnal_umum WHERE no_jurnal = OLD.no_jurnal;
  IF v_status <> 'Draft' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Baris jurnal Posted tidak dapat diubah; koreksi dengan jurnal pembalik';
  END IF;
  SELECT tipe, status_aktif INTO v_tipe, v_aktif FROM ak_akun WHERE kode_akun = NEW.kode_akun;
  IF v_tipe <> 'Detail' OR v_aktif = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun harus berupa akun Detail yang aktif';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_hak_akses`
--

CREATE TABLE `ak_hak_akses` (
  `id_hak` int(11) NOT NULL,
  `id_role` int(11) NOT NULL,
  `modul` varchar(40) NOT NULL COMMENT 'Pendapatan, Pengeluaran, Produksi, Penggajian, Jurnal & Laporan',
  `bisa_lihat` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_input` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_ubah` tinyint(1) NOT NULL DEFAULT 0,
  `bisa_setujui` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Matriks hak akses per peran per modul (Bab 7.2).';

--
-- Dumping data for table `ak_hak_akses`
--

INSERT INTO `ak_hak_akses` (`id_hak`, `id_role`, `modul`, `bisa_lihat`, `bisa_input`, `bisa_ubah`, `bisa_setujui`) VALUES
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
-- Table structure for table `ak_hasil_validasi_periode`
--

CREATE TABLE `ak_hasil_validasi_periode` (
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
-- Dumping data for table `ak_hasil_validasi_periode`
--

INSERT INTO `ak_hasil_validasi_periode` (`id_hasil`, `periode`, `kode_cek`, `judul`, `detail`, `status`, `dijalankan_at`, `id_user`) VALUES
(19, '2026-12', 'DEBIT_KREDIT', 'Total debit sama dengan total kredit', 'Selisih Rp 0', 'Lulus', '2026-12-09 20:03:34', 4),
(20, '2026-12', 'MIN_2_BARIS', 'Semua jurnal punya minimal 2 baris', '3 jurnal diperiksa', 'Lulus', '2026-12-09 20:03:34', 4),
(21, '2026-12', 'JURNAL_DRAFT', 'Jurnal berstatus draft', '0 jurnal belum diposting', 'Lulus', '2026-12-09 20:03:34', 4),
(22, '2026-12', 'MUTASI_TANPA_JURNAL', 'Mutasi bank tanpa jurnal', '0 transaksi', 'Lulus', '2026-12-09 20:03:34', 4),
(23, '2026-12', 'ANTREAN_SINKRON', 'Dokumen siklus yang belum menjadi jurnal', '0 dokumen belum berhasil dijurnal', 'Lulus', '2026-12-09 20:03:34', 4),
(24, '2026-12', 'REKONSILIASI', 'Rekonsiliasi kas-bank sesuai untuk semua rekening aktif', '0 rekening belum sesuai', 'Lulus', '2026-12-09 20:03:34', 4);

-- --------------------------------------------------------

--
-- Table structure for table `ak_jurnal_umum`
--

CREATE TABLE `ak_jurnal_umum` (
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
-- Dumping data for table `ak_jurnal_umum`
--

INSERT INTO `ak_jurnal_umum` (`no_jurnal`, `tanggal`, `periode`, `siklus`, `sumber`, `kode_peristiwa`, `no_referensi`, `no_referensi_bank`, `keterangan`, `status_posting`, `no_jurnal_asal`, `dibalik_oleh`, `id_user`, `id_user_posting`, `tgl_posting`, `created_at`) VALUES
('JU-202612-0001', '2026-12-09', '2026-12', 'Pendapatan', 'Manual', NULL, NULL, NULL, 'bayar utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:24:05', '2026-12-09 18:21:07'),
('JU-202612-0002', '2026-12-09', '2026-12', 'Produksi', 'Manual', NULL, NULL, NULL, 'masuk utang', 'Posted', NULL, NULL, 2, 2, '2026-12-09 18:23:59', '2026-12-09 18:23:10'),
('JU-202612-0003', '2026-12-09', '2026-12', 'Pengeluaran', 'Otomatis', 'UM-BANK-BEBAN', 'MB-2', NULL, 'BIAYA ADMINISTRASI BANK', 'Posted', NULL, NULL, 2, 2, '2026-12-09 19:23:17', '2026-12-09 19:23:16');

--
-- Triggers `ak_jurnal_umum`
--
DELIMITER $$
CREATE TRIGGER `trg_ju_au` AFTER UPDATE ON `ak_jurnal_umum` FOR EACH ROW BEGIN
  IF NEW.status_posting = 'Posted' AND OLD.status_posting = 'Draft' THEN
    INSERT INTO ak_audit_log (id_user, modul, aksi, tabel_target, id_record, nilai_lama, nilai_baru)
    VALUES (NEW.id_user_posting, 'Jurnal & Laporan', 'Ubah', 'jurnal_umum', NEW.no_jurnal, 'Draft', 'Posted');
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ju_bd` BEFORE DELETE ON `ak_jurnal_umum` FOR EACH ROW BEGIN
  IF OLD.status_posting = 'Posted' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jurnal Posted tidak boleh dihapus; koreksi dengan jurnal pembalik';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ju_bi` BEFORE INSERT ON `ak_jurnal_umum` FOR EACH ROW BEGIN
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
CREATE TRIGGER `trg_ju_bu` BEFORE UPDATE ON `ak_jurnal_umum` FOR EACH ROW BEGIN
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
      FROM ak_detail_jurnal WHERE no_jurnal = OLD.no_jurnal;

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
-- Table structure for table `ak_laporan_siklus`
--

CREATE TABLE `ak_laporan_siklus` (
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
-- Dumping data for table `ak_laporan_siklus`
--

INSERT INTO `ak_laporan_siklus` (`id_laporan`, `jenis_laporan`, `siklus`, `periode`, `total_nilai`, `status_validasi`, `catatan_koreksi`, `tgl_validasi`, `id_user_penyusun`, `id_user_validator`, `created_at`) VALUES
(1, 'Laporan Siklus', 'Pendapatan', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 19:59:20', 2, 4, '2026-12-09 19:56:10'),
(2, 'Laporan Siklus', 'Pengeluaran', '2026-12', 15000.00, 'Valid', NULL, '2026-12-09 19:59:24', 2, 4, '2026-12-09 19:56:12'),
(3, 'Laporan Siklus', 'Produksi', '2026-12', 100000.00, 'Valid', NULL, '2026-12-09 20:03:27', 2, 4, '2026-12-09 19:56:13');

--
-- Triggers `ak_laporan_siklus`
--
DELIMITER $$
CREATE TRIGGER `trg_laporan_bu` BEFORE UPDATE ON `ak_laporan_siklus` FOR EACH ROW BEGIN
  IF OLD.status_validasi = 'Valid' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Laporan yang sudah Valid terkunci; buat koreksi pada periode berikutnya';
  END IF;
  IF NEW.status_validasi = 'Valid' THEN
    IF NEW.id_user_validator IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Validator (Manajer Keuangan & Akuntansi) wajib diisi';
    END IF;
    IF EXISTS (SELECT 1 FROM ak_hasil_validasi_periode WHERE periode = OLD.periode AND status = 'Gagal') THEN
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
-- Table structure for table `ak_mutasi_bank`
--

CREATE TABLE `ak_mutasi_bank` (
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
-- Dumping data for table `ak_mutasi_bank`
--

INSERT INTO `ak_mutasi_bank` (`id_mutasi_bank`, `id_upload`, `id_rekening`, `tanggal`, `uraian`, `nominal`, `no_referensi_bank`, `status_cocok`, `no_jurnal`) VALUES
(1, 1, 1, '2026-12-09', 'TRANSFER MASUK UJI COBA', 100000.00, 'REF-UJI-001', 'Cocok', 'JU-202612-0002'),
(2, 1, 1, '2026-12-09', 'BIAYA ADMINISTRASI BANK', -15000.00, 'REF-UJI-002', 'Cocok', 'JU-202612-0003');

--
-- Triggers `ak_mutasi_bank`
--
DELIMITER $$
CREATE TRIGGER `trg_mutasi_bank_bd` BEFORE DELETE ON `ak_mutasi_bank` FOR EACH ROW BEGIN
  IF OLD.status_cocok = 'Cocok' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mutasi bank yang sudah cocok tidak boleh dihapus';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_notifikasi`
--

CREATE TABLE `ak_notifikasi` (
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
-- Table structure for table `ak_pengguna`
--

CREATE TABLE `ak_pengguna` (
  `id_user` int(11) NOT NULL,
  `username` varchar(40) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Hash bcrypt, bukan teks asli',
  `nama_lengkap` varchar(100) NOT NULL,
  `siklus_akses` varchar(100) NOT NULL DEFAULT 'semua',
  `id_role` int(11) NOT NULL,
  `id_karyawan` varchar(10) DEFAULT NULL COMMENT 'FK eksternal ke karyawan.id_karyawan (Siklus Penggajian)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Akun pengguna sistem; dirujuk oleh semua siklus (id_user_...).';

--
-- Dumping data for table `ak_pengguna`
--

INSERT INTO `ak_pengguna` (`id_user`, `username`, `password_hash`, `nama_lengkap`, `id_role`, `id_karyawan`, `status_aktif`, `last_login`) VALUES
(1, 'sistem', '!', 'Sinkronisasi Otomatis', 16, NULL, 0, NULL),
(2, 'Abi', '$2y$12$bjF.UXxa.88aXjlUiuhkqe/9XH77d8ImFgX/6uldtpeJ7JxPcpjRq', 'Abi Rasyad', 13, NULL, 1, '2026-12-09 19:52:46'),
(3, 'Ocid', '$2y$12$pIv/vGfqxu3WPpyzwgBxMOcG135ccwzZrJ8dFAdfKYvDy.kO/ES6i', 'Ocid Bau', 14, NULL, 1, NULL),
(4, 'sasa', '$2y$12$aSr4EjsCsYBmEKVhjVpI9.ySas6EDj304cEmYRhoYhPQ.tlt51/Ha', 'sisil', 15, NULL, 1, '2026-12-09 19:56:44');

-- --------------------------------------------------------

--
-- Table structure for table `ak_periode_akuntansi`
--

CREATE TABLE `ak_periode_akuntansi` (
  `periode` char(7) NOT NULL COMMENT 'Format YYYY-MM',
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `status` enum('Terbuka','Dikunci') NOT NULL DEFAULT 'Terbuka' COMMENT 'Dikunci = tombol Kunci periode pada Validasi Laporan',
  `tgl_kunci` datetime DEFAULT NULL,
  `id_user_kunci` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Periode akuntansi bulanan; periode dikunci tidak dapat diinput.';

--
-- Dumping data for table `ak_periode_akuntansi`
--

INSERT INTO `ak_periode_akuntansi` (`periode`, `tgl_mulai`, `tgl_selesai`, `status`, `tgl_kunci`, `id_user_kunci`) VALUES
('2026-12', '2026-12-01', '2026-12-31', 'Dikunci', '2026-12-09 20:03:34', 4);

--
-- Triggers `ak_periode_akuntansi`
--
DELIMITER $$
CREATE TRIGGER `trg_periode_bu` BEFORE UPDATE ON `ak_periode_akuntansi` FOR EACH ROW BEGIN
  IF BINARY OLD.status = BINARY 'Dikunci' AND BINARY NEW.status <> BINARY 'Dikunci' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Periode yang sudah dikunci tidak dapat dibuka kembali';
  END IF;

  IF BINARY OLD.status = BINARY 'Terbuka' AND BINARY NEW.status = BINARY 'Dikunci' THEN
    IF EXISTS (
      SELECT 1 FROM ak_jurnal_umum
      WHERE BINARY periode = BINARY OLD.periode
        AND BINARY status_posting = BINARY 'Draft'
    ) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Periode belum dapat dikunci: masih ada jurnal berstatus Draft';
    END IF;

    IF EXISTS (
      SELECT 1 FROM ak_antrean_jurnal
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
-- Table structure for table `ak_rekening_bank`
--

CREATE TABLE `ak_rekening_bank` (
  `id_rekening` int(11) NOT NULL,
  `nama_bank` varchar(50) NOT NULL,
  `no_rekening` varchar(30) NOT NULL,
  `atas_nama` varchar(100) NOT NULL,
  `kode_akun` varchar(10) NOT NULL COMMENT 'Akun kas/bank terkait (mis. 1102)',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Rekening bank perusahaan; dipakai PD-5, PG-5, GJ-4, UM-1.';

--
-- Dumping data for table `ak_rekening_bank`
--

INSERT INTO `ak_rekening_bank` (`id_rekening`, `nama_bank`, `no_rekening`, `atas_nama`, `kode_akun`, `status_aktif`) VALUES
(1, 'Bank BCA', 'DATA-UJI-1102', 'PT Mulia Boga Raya Tbk', '1102', 1);

-- --------------------------------------------------------

--
-- Table structure for table `ak_rekening_koran_upload`
--

CREATE TABLE `ak_rekening_koran_upload` (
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
-- Dumping data for table `ak_rekening_koran_upload`
--

INSERT INTO `ak_rekening_koran_upload` (`id_upload`, `id_rekening`, `periode`, `nama_berkas`, `jumlah_mutasi`, `saldo_akhir_bank`, `id_user`, `uploaded_at`) VALUES
(1, 1, '2026-12', 'contoh_rekening_koran_uji.csv', 2, 85000.00, 2, '2026-12-09 18:47:45');

-- --------------------------------------------------------

--
-- Table structure for table `ak_rekonsiliasi_kas_bank`
--

CREATE TABLE `ak_rekonsiliasi_kas_bank` (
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
-- Dumping data for table `ak_rekonsiliasi_kas_bank`
--

INSERT INTO `ak_rekonsiliasi_kas_bank` (`id_rekonsiliasi`, `id_rekening`, `periode`, `saldo_bank`, `saldo_buku`, `selisih`, `status`, `id_user_kasir`, `id_user_akuntansi`, `tgl_rekonsiliasi`) VALUES
(1, 1, '2026-12', 85000.00, 85000.00, 0.00, 'Sesuai', 3, 2, '2026-12-09 19:32:15');

--
-- Triggers `ak_rekonsiliasi_kas_bank`
--
DELIMITER $$
CREATE TRIGGER `trg_rekon_bi` BEFORE INSERT ON `ak_rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rekon_bu` BEFORE UPDATE ON `ak_rekonsiliasi_kas_bank` FOR EACH ROW BEGIN
  SET NEW.selisih = NEW.saldo_bank - NEW.saldo_buku;
  SET NEW.status = IF(NEW.selisih = 0, 'Sesuai', 'Tidak Sesuai');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_role`
--

CREATE TABLE `ak_role` (
  `id_role` int(11) NOT NULL,
  `nama_role` varchar(60) NOT NULL,
  `deskripsi` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Peran pengguna (15 aktor use case + Administrator Sistem).';

--
-- Dumping data for table `ak_role`
--

INSERT INTO `ak_role` (`id_role`, `nama_role`, `deskripsi`) VALUES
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
-- Table structure for table `ak_saldo_awal_akun`
--

CREATE TABLE `ak_saldo_awal_akun` (
  `kode_akun` varchar(10) NOT NULL,
  `tanggal_saldo` date NOT NULL COMMENT 'Tanggal saldo awal (sebelum jurnal pertama)',
  `saldo_debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_kredit` decimal(15,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ak_sumber_peristiwa`
--

CREATE TABLE `ak_sumber_peristiwa` (
  `kode_peristiwa` varchar(20) NOT NULL COMMENT 'Mis. PD-INVOICE, PR-HPP',
  `siklus` enum('Pendapatan','Pengeluaran','Produksi','Penggajian','Penutupan') NOT NULL,
  `kode_proses` varchar(10) NOT NULL COMMENT 'Kode proses flowchart (PD-4, PR-5, ...)',
  `deskripsi` varchar(150) NOT NULL,
  `keterangan_awal` varchar(100) NOT NULL COMMENT 'Awalan keterangan jurnal, ditambah no. dokumen',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Katalog peristiwa siklus yang menghasilkan jurnal otomatis.';

--
-- Dumping data for table `ak_sumber_peristiwa`
--

INSERT INTO `ak_sumber_peristiwa` (`kode_peristiwa`, `siklus`, `kode_proses`, `deskripsi`, `keterangan_awal`, `status_aktif`) VALUES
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
-- Table structure for table `ak_urutan_dokumen`
--

CREATE TABLE `ak_urutan_dokumen` (
  `prefix` varchar(10) NOT NULL,
  `periode` char(6) NOT NULL COMMENT 'YYYYMM',
  `terakhir` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Penghitung nomor dokumen otomatis (JU-YYYYMM-0001).';

--
-- Dumping data for table `ak_urutan_dokumen`
--

INSERT INTO `ak_urutan_dokumen` (`prefix`, `periode`, `terakhir`) VALUES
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
-- Stand-in structure for view `v_ak_notifikasi_belum_dibaca`
-- (See below for the actual view)
--
CREATE TABLE `v_ak_notifikasi_belum_dibaca` (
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
-- Indexes for table `ak_akun`
--
ALTER TABLE `ak_akun`
  ADD PRIMARY KEY (`kode_akun`),
  ADD KEY `fk_akun_induk` (`kode_induk`);

--
-- Indexes for table `ak_antrean_jurnal`
--
ALTER TABLE `ak_antrean_jurnal`
  ADD PRIMARY KEY (`id_antrean`),
  ADD UNIQUE KEY `uq_antrean_dok` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_antrean_status` (`status`,`tanggal`),
  ADD KEY `fk_antrean_jurnal` (`no_jurnal`),
  ADD KEY `fk_antrean_user` (`id_user_pengirim`);

--
-- Indexes for table `ak_antrean_komponen`
--
ALTER TABLE `ak_antrean_komponen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ak_komponen` (`id_antrean`,`komponen`),
  ADD KEY `fk_ak_akun` (`kode_akun`);

--
-- Indexes for table `ak_aturan_jurnal`
--
ALTER TABLE `ak_aturan_jurnal`
  ADD PRIMARY KEY (`id_aturan`),
  ADD UNIQUE KEY `uq_aturan_urut` (`kode_peristiwa`,`urutan`),
  ADD KEY `fk_aturan_akun` (`kode_akun`);

--
-- Indexes for table `ak_audit_log`
--
ALTER TABLE `ak_audit_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_audit_user_waktu` (`id_user`,`waktu`),
  ADD KEY `idx_audit_target` (`tabel_target`,`id_record`);

--
-- Indexes for table `ak_buku_besar`
--
ALTER TABLE `ak_buku_besar`
  ADD PRIMARY KEY (`id_bb`),
  ADD UNIQUE KEY `uq_bb_akun_periode` (`kode_akun`,`periode`);

--
-- Indexes for table `ak_detail_jurnal`
--
ALTER TABLE `ak_detail_jurnal`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_dj_urutan` (`no_jurnal`,`urutan`),
  ADD KEY `idx_dj_akun` (`kode_akun`);

--
-- Indexes for table `ak_hak_akses`
--
ALTER TABLE `ak_hak_akses`
  ADD PRIMARY KEY (`id_hak`),
  ADD UNIQUE KEY `uq_hak_role_modul` (`id_role`,`modul`);

--
-- Indexes for table `ak_hasil_validasi_periode`
--
ALTER TABLE `ak_hasil_validasi_periode`
  ADD PRIMARY KEY (`id_hasil`),
  ADD UNIQUE KEY `uq_hvp` (`periode`,`kode_cek`),
  ADD KEY `fk_hvp_user` (`id_user`);

--
-- Indexes for table `ak_jurnal_umum`
--
ALTER TABLE `ak_jurnal_umum`
  ADD PRIMARY KEY (`no_jurnal`),
  ADD UNIQUE KEY `uq_ju_peristiwa` (`kode_peristiwa`,`no_referensi`),
  ADD KEY `idx_ju_periode` (`periode`,`siklus`,`status_posting`),
  ADD KEY `idx_ju_ref_bank` (`no_referensi_bank`),
  ADD KEY `fk_ju_asal` (`no_jurnal_asal`),
  ADD KEY `fk_ju_user` (`id_user`),
  ADD KEY `fk_ju_user_posting` (`id_user_posting`);

--
-- Indexes for table `ak_laporan_siklus`
--
ALTER TABLE `ak_laporan_siklus`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uq_laporan` (`jenis_laporan`,`siklus`,`periode`),
  ADD KEY `fk_lap_penyusun` (`id_user_penyusun`),
  ADD KEY `fk_lap_validator` (`id_user_validator`);

--
-- Indexes for table `ak_mutasi_bank`
--
ALTER TABLE `ak_mutasi_bank`
  ADD PRIMARY KEY (`id_mutasi_bank`),
  ADD KEY `idx_mb_rek_tgl` (`id_rekening`,`tanggal`),
  ADD KEY `idx_mb_status` (`status_cocok`),
  ADD KEY `fk_mb_upload` (`id_upload`),
  ADD KEY `fk_mb_jurnal` (`no_jurnal`);

--
-- Indexes for table `ak_notifikasi`
--
ALTER TABLE `ak_notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notifikasi_user_baca` (`id_user_penerima`,`dibaca`,`created_at`);

--
-- Indexes for table `ak_pengguna`
--
ALTER TABLE `ak_pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_pengguna_username` (`username`),
  ADD KEY `fk_pengguna_role` (`id_role`);

--
-- Indexes for table `ak_periode_akuntansi`
--
ALTER TABLE `ak_periode_akuntansi`
  ADD PRIMARY KEY (`periode`),
  ADD KEY `fk_periode_user_kunci` (`id_user_kunci`);

--
-- Indexes for table `ak_rekening_bank`
--
ALTER TABLE `ak_rekening_bank`
  ADD PRIMARY KEY (`id_rekening`),
  ADD UNIQUE KEY `uq_rekening_no` (`no_rekening`),
  ADD KEY `fk_rek_akun` (`kode_akun`);

--
-- Indexes for table `ak_rekening_koran_upload`
--
ALTER TABLE `ak_rekening_koran_upload`
  ADD PRIMARY KEY (`id_upload`),
  ADD KEY `idx_rku_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rku_user` (`id_user`);

--
-- Indexes for table `ak_rekonsiliasi_kas_bank`
--
ALTER TABLE `ak_rekonsiliasi_kas_bank`
  ADD PRIMARY KEY (`id_rekonsiliasi`),
  ADD UNIQUE KEY `uq_rekon_rek_periode` (`id_rekening`,`periode`),
  ADD KEY `fk_rekon_kasir` (`id_user_kasir`),
  ADD KEY `fk_rekon_akuntansi` (`id_user_akuntansi`);

--
-- Indexes for table `ak_role`
--
ALTER TABLE `ak_role`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `uq_role_nama` (`nama_role`);

--
-- Indexes for table `ak_saldo_awal_akun`
--
ALTER TABLE `ak_saldo_awal_akun`
  ADD PRIMARY KEY (`kode_akun`);

--
-- Indexes for table `ak_sumber_peristiwa`
--
ALTER TABLE `ak_sumber_peristiwa`
  ADD PRIMARY KEY (`kode_peristiwa`);

--
-- Indexes for table `ak_urutan_dokumen`
--
ALTER TABLE `ak_urutan_dokumen`
  ADD PRIMARY KEY (`prefix`,`periode`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ak_antrean_jurnal`
--
ALTER TABLE `ak_antrean_jurnal`
  MODIFY `id_antrean` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ak_antrean_komponen`
--
ALTER TABLE `ak_antrean_komponen`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_aturan_jurnal`
--
ALTER TABLE `ak_aturan_jurnal`
  MODIFY `id_aturan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `ak_audit_log`
--
ALTER TABLE `ak_audit_log`
  MODIFY `id_log` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ak_buku_besar`
--
ALTER TABLE `ak_buku_besar`
  MODIFY `id_bb` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `ak_detail_jurnal`
--
ALTER TABLE `ak_detail_jurnal`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_hak_akses`
--
ALTER TABLE `ak_hak_akses`
  MODIFY `id_hak` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `ak_hasil_validasi_periode`
--
ALTER TABLE `ak_hasil_validasi_periode`
  MODIFY `id_hasil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `ak_laporan_siklus`
--
ALTER TABLE `ak_laporan_siklus`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_mutasi_bank`
--
ALTER TABLE `ak_mutasi_bank`
  MODIFY `id_mutasi_bank` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_notifikasi`
--
ALTER TABLE `ak_notifikasi`
  MODIFY `id_notifikasi` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_pengguna`
--
ALTER TABLE `ak_pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ak_rekening_bank`
--
ALTER TABLE `ak_rekening_bank`
  MODIFY `id_rekening` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ak_rekening_koran_upload`
--
ALTER TABLE `ak_rekening_koran_upload`
  MODIFY `id_upload` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ak_rekonsiliasi_kas_bank`
--
ALTER TABLE `ak_rekonsiliasi_kas_bank`
  MODIFY `id_rekonsiliasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ak_role`
--
ALTER TABLE `ak_role`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

-- --------------------------------------------------------

--
-- Structure for view `v_antrean_bermasalah`
--
DROP TABLE IF EXISTS `v_antrean_bermasalah`;

CREATE ALGORITHM=UNDEFINED VIEW `v_antrean_bermasalah`  AS SELECT `q`.`id_antrean` AS `id_antrean`, `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `q`.`no_referensi` AS `no_referensi`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`pesan_error` AS `pesan_error`, `q`.`percobaan` AS `percobaan`, `q`.`diterima_at` AS `diterima_at` FROM (`ak_antrean_jurnal` `q` join `ak_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) WHERE `q`.`status` <> 'Berhasil' ;

-- --------------------------------------------------------

--
-- Structure for view `v_buku_besar_live`
--
DROP TABLE IF EXISTS `v_buku_besar_live`;

CREATE ALGORITHM=UNDEFINED VIEW `v_buku_besar_live`  AS SELECT `x`.`kode_akun` AS `kode_akun`, `x`.`periode` AS `periode`, `x`.`total_debit` AS `total_debit`, `x`.`total_kredit` AS `total_kredit`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) - `x`.`mutasi` AS `saldo_awal`, `x`.`saldo_pembuka`+ sum(`x`.`mutasi`) over ( partition by `x`.`kode_akun` order by `x`.`periode`) AS `saldo_akhir` FROM (select `d`.`kode_akun` AS `kode_akun`,`j`.`periode` AS `periode`,sum(`d`.`debit`) AS `total_debit`,sum(`d`.`kredit`) AS `total_kredit`,sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) AS `mutasi`,coalesce(max(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) AS `saldo_pembuka` from (((`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `ak_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `ak_saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) group by `d`.`kode_akun`,`j`.`periode`) AS `x` ;

-- --------------------------------------------------------

--
-- Structure for view `v_jejak_sinkronisasi`
--
DROP TABLE IF EXISTS `v_jejak_sinkronisasi`;

CREATE ALGORITHM=UNDEFINED VIEW `v_jejak_sinkronisasi`  AS SELECT `e`.`siklus` AS `siklus`, `q`.`kode_peristiwa` AS `kode_peristiwa`, `e`.`kode_proses` AS `kode_proses`, `q`.`no_referensi` AS `no_dokumen_sumber`, `q`.`tanggal` AS `tanggal`, `q`.`status` AS `status`, `q`.`no_jurnal` AS `no_jurnal`, `j`.`status_posting` AS `status_posting`, `q`.`diproses_at` AS `diproses_at` FROM ((`ak_antrean_jurnal` `q` join `ak_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) left join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `q`.`no_jurnal`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_jurnal_umum_list`
--
DROP TABLE IF EXISTS `v_jurnal_umum_list`;

CREATE ALGORITHM=UNDEFINED VIEW `v_jurnal_umum_list`  AS SELECT `j`.`no_jurnal` AS `no_jurnal`, `j`.`tanggal` AS `tanggal`, `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, `j`.`sumber` AS `sumber`, `j`.`no_referensi` AS `no_referensi`, `j`.`keterangan` AS `keterangan`, coalesce(sum(`d`.`debit`),0) AS `total_debit`, coalesce(sum(`d`.`kredit`),0) AS `total_kredit`, count(`d`.`id_detail`) AS `jumlah_baris`, `j`.`status_posting` AS `status_posting`, `j`.`id_user` AS `id_user` FROM (`ak_jurnal_umum` `j` left join `ak_detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) GROUP BY `j`.`no_jurnal`, `j`.`tanggal`, `j`.`periode`, `j`.`siklus`, `j`.`sumber`, `j`.`no_referensi`, `j`.`keterangan`, `j`.`status_posting`, `j`.`id_user` ;

-- --------------------------------------------------------

--
-- Structure for view `v_laba_rugi`
--
DROP TABLE IF EXISTS `v_laba_rugi`;

CREATE ALGORITHM=UNDEFINED VIEW `v_laba_rugi`  AS SELECT `j`.`periode` AS `periode`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) AS `pendapatan`, sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `beban`, sum(if(`a`.`kelompok` = 'Pendapatan',`d`.`kredit` - `d`.`debit`,0)) - sum(if(`a`.`kelompok` = 'Beban',`d`.`debit` - `d`.`kredit`,0)) AS `laba_bersih` FROM ((`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `ak_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) GROUP BY `j`.`periode` ;

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_siklus_ringkas`
--
DROP TABLE IF EXISTS `v_laporan_siklus_ringkas`;

CREATE ALGORITHM=UNDEFINED VIEW `v_laporan_siklus_ringkas`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, count(distinct `j`.`no_jurnal`) AS `jumlah_jurnal`, sum(`d`.`debit`) AS `nilai_transaksi`, coalesce(`l`.`status_validasi`,'Draft') AS `status_validasi` FROM ((`ak_jurnal_umum` `j` join `ak_detail_jurnal` `d` on(`d`.`no_jurnal` = `j`.`no_jurnal`)) left join `ak_laporan_siklus` `l` on(`l`.`siklus` = `j`.`siklus` and `l`.`periode` = `j`.`periode` and `l`.`jenis_laporan` = 'Laporan Siklus')) WHERE `j`.`status_posting` = 'Posted' AND `j`.`siklus` <> 'Penutupan' GROUP BY `j`.`periode`, `j`.`siklus`, `l`.`status_validasi` ;

-- --------------------------------------------------------

--
-- Structure for view `v_mutasi_akun`
--
DROP TABLE IF EXISTS `v_mutasi_akun`;

CREATE ALGORITHM=UNDEFINED VIEW `v_mutasi_akun`  AS SELECT `d`.`kode_akun` AS `kode_akun`, `a`.`nama_akun` AS `nama_akun`, `j`.`periode` AS `periode`, `j`.`tanggal` AS `tanggal`, `j`.`no_jurnal` AS `no_jurnal`, `d`.`urutan` AS `urutan`, `j`.`keterangan` AS `keterangan`, `d`.`debit` AS `debit`, `d`.`kredit` AS `kredit`, coalesce(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`),0) + sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)) over ( partition by `d`.`kode_akun` order by `j`.`tanggal`,`j`.`no_jurnal`,`d`.`urutan` rows between  unbounded  preceding and  current row ) AS `saldo` FROM (((`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `ak_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun`)) left join `ak_saldo_awal_akun` `s` on(`s`.`kode_akun` = `d`.`kode_akun`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_mutasi_bank_belum_cocok`
--
DROP TABLE IF EXISTS `v_mutasi_bank_belum_cocok`;

CREATE ALGORITHM=UNDEFINED VIEW `v_mutasi_bank_belum_cocok`  AS SELECT `m`.`id_mutasi_bank` AS `id_mutasi_bank`, `m`.`id_rekening` AS `id_rekening`, date_format(`m`.`tanggal`,'%Y-%m') AS `periode`, `m`.`tanggal` AS `tanggal`, `m`.`uraian` AS `uraian`, `m`.`nominal` AS `nominal`, `m`.`no_jurnal` AS `no_jurnal`, `m`.`status_cocok` AS `status_cocok` FROM `ak_mutasi_bank` AS `m` WHERE `m`.`status_cocok` <> 'Cocok' ;

-- --------------------------------------------------------

--
-- Structure for view `v_neraca_saldo`
--
DROP TABLE IF EXISTS `v_neraca_saldo`;

CREATE ALGORITHM=UNDEFINED VIEW `v_neraca_saldo`  AS SELECT `t`.`periode` AS `periode`, `t`.`kode_akun` AS `kode_akun`, `t`.`nama_akun` AS `nama_akun`, greatest(`t`.`net`,0) AS `debit`, greatest(-`t`.`net`,0) AS `kredit` FROM (select `p`.`periode` AS `periode`,`a`.`kode_akun` AS `kode_akun`,`a`.`nama_akun` AS `nama_akun`,coalesce((select sum(`d`.`debit` - `d`.`kredit`) from (`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) where `d`.`kode_akun` = `a`.`kode_akun`),0) + coalesce((select `s`.`saldo_debit` - `s`.`saldo_kredit` from `ak_saldo_awal_akun` `s` where `s`.`kode_akun` = `a`.`kode_akun`),0) AS `net` from (`ak_periode_akuntansi` `p` join `ak_akun` `a`) where `a`.`tipe` = 'Detail') AS `t` WHERE `t`.`net` <> 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_ak_notifikasi_belum_dibaca`
--
DROP TABLE IF EXISTS `v_ak_notifikasi_belum_dibaca`;

CREATE ALGORITHM=UNDEFINED VIEW `v_ak_notifikasi_belum_dibaca`  AS SELECT `ak_notifikasi`.`id_notifikasi` AS `id_notifikasi`, `ak_notifikasi`.`id_user_penerima` AS `id_user_penerima`, `ak_notifikasi`.`judul` AS `judul`, `ak_notifikasi`.`pesan` AS `pesan`, `ak_notifikasi`.`jenis` AS `jenis`, `ak_notifikasi`.`no_referensi` AS `no_referensi`, `ak_notifikasi`.`created_at` AS `created_at` FROM `ak_notifikasi` WHERE `ak_notifikasi`.`dibaca` = 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_penerimaan_per_siklus`
--
DROP TABLE IF EXISTS `v_penerimaan_per_siklus`;

CREATE ALGORITHM=UNDEFINED VIEW `v_penerimaan_per_siklus`  AS SELECT `j`.`periode` AS `periode`, `j`.`siklus` AS `siklus`, sum(`d`.`debit`) AS `penerimaan` FROM ((`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted')) join `ak_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1)) GROUP BY `j`.`periode`, `j`.`siklus` ;

-- --------------------------------------------------------

--
-- Structure for view `v_ringkasan_dashboard`
--
DROP TABLE IF EXISTS `v_ringkasan_dashboard`;

CREATE ALGORITHM=UNDEFINED VIEW `v_ringkasan_dashboard`  AS SELECT `p`.`periode` AS `periode`, `p`.`status` AS `status_periode`, (select count(0) from `ak_jurnal_umum` `j` where `j`.`periode` = `p`.`periode`) AS `total_jurnal`, (select count(0) from `ak_jurnal_umum` `j` where `j`.`periode` = `p`.`periode` and `j`.`status_posting` = 'Draft') AS `jurnal_belum_diposting`, (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`d`.`debit` - `d`.`kredit`,`d`.`kredit` - `d`.`debit`)),0) from ((`ak_detail_jurnal` `d` join `ak_jurnal_umum` `j` on(`j`.`no_jurnal` = `d`.`no_jurnal` and `j`.`status_posting` = 'Posted' and `j`.`periode` <= `p`.`periode`)) join `ak_akun` `a` on(`a`.`kode_akun` = `d`.`kode_akun` and `a`.`kas_bank` = 1))) + (select coalesce(sum(if(`a`.`saldo_normal` = 'Debit',`s`.`saldo_debit` - `s`.`saldo_kredit`,`s`.`saldo_kredit` - `s`.`saldo_debit`)),0) from (`ak_saldo_awal_akun` `s` join `ak_akun` `a` on(`a`.`kode_akun` = `s`.`kode_akun` and `a`.`kas_bank` = 1))) AS `saldo_kas_bank`, (select coalesce(sum(abs(`r`.`selisih`)),0) from `ak_rekonsiliasi_kas_bank` `r` where `r`.`periode` = `p`.`periode`) AS `selisih_rekonsiliasi` FROM `ak_periode_akuntansi` AS `p` ;

-- --------------------------------------------------------

--
-- Structure for view `v_status_siklus`
--
DROP TABLE IF EXISTS `v_status_siklus`;

CREATE ALGORITHM=UNDEFINED VIEW `v_status_siklus`  AS SELECT `p`.`periode` AS `periode`, `s`.`siklus` AS `siklus`, CASE WHEN coalesce(`a`.`total`,0) = 0 AND coalesce(`j`.`total`,0) = 0 THEN 'Belum' WHEN coalesce(`a`.`belum`,0) = 0 THEN 'Selesai' ELSE 'Berjalan' END AS `status_siklus`, coalesce(`a`.`total`,0) AS `peristiwa_diterima`, coalesce(`a`.`belum`,0) AS `peristiwa_belum_jurnal`, coalesce(`j`.`total`,0) AS `jurnal_total` FROM (((`ak_periode_akuntansi` `p` join (select distinct `ak_sumber_peristiwa`.`siklus` AS `siklus` from `ak_sumber_peristiwa` where `ak_sumber_peristiwa`.`siklus` <> 'Penutupan') `s`) left join (select date_format(`q`.`tanggal`,'%Y-%m') AS `periode`,`e`.`siklus` AS `siklus`,count(0) AS `total`,sum(`q`.`status` <> 'Berhasil') AS `belum` from (`ak_antrean_jurnal` `q` join `ak_sumber_peristiwa` `e` on(`e`.`kode_peristiwa` = `q`.`kode_peristiwa`)) group by date_format(`q`.`tanggal`,'%Y-%m'),`e`.`siklus`) `a` on(`a`.`periode` = `p`.`periode` and `a`.`siklus` = `s`.`siklus`)) left join (select `ak_jurnal_umum`.`periode` AS `periode`,`ak_jurnal_umum`.`siklus` AS `siklus`,count(0) AS `total` from `ak_jurnal_umum` group by `ak_jurnal_umum`.`periode`,`ak_jurnal_umum`.`siklus`) `j` on(`j`.`periode` = `p`.`periode` and `j`.`siklus` = `s`.`siklus`))union all select `p`.`periode` AS `periode`,'Penutupan' AS `Penutupan`,if(`p`.`status` = 'Dikunci','Selesai','Belum') AS `IF(p.status = 'Dikunci', 'Selesai', 'Belum')`,0 AS `0`,0 AS `0`,0 AS `0` from `ak_periode_akuntansi` `p`  ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ak_akun`
--
ALTER TABLE `ak_akun`
  ADD CONSTRAINT `fk_akun_induk` FOREIGN KEY (`kode_induk`) REFERENCES `ak_akun` (`kode_akun`);

--
-- Constraints for table `ak_antrean_jurnal`
--
ALTER TABLE `ak_antrean_jurnal`
  ADD CONSTRAINT `fk_antrean_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `ak_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_antrean_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `ak_sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `fk_antrean_user` FOREIGN KEY (`id_user_pengirim`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_antrean_komponen`
--
ALTER TABLE `ak_antrean_komponen`
  ADD CONSTRAINT `fk_ak_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`),
  ADD CONSTRAINT `fk_ak_antrean` FOREIGN KEY (`id_antrean`) REFERENCES `ak_antrean_jurnal` (`id_antrean`);

--
-- Constraints for table `ak_aturan_jurnal`
--
ALTER TABLE `ak_aturan_jurnal`
  ADD CONSTRAINT `fk_aturan_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`),
  ADD CONSTRAINT `fk_aturan_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `ak_sumber_peristiwa` (`kode_peristiwa`);

--
-- Constraints for table `ak_audit_log`
--
ALTER TABLE `ak_audit_log`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`id_user`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_buku_besar`
--
ALTER TABLE `ak_buku_besar`
  ADD CONSTRAINT `fk_bb_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`);

--
-- Constraints for table `ak_detail_jurnal`
--
ALTER TABLE `ak_detail_jurnal`
  ADD CONSTRAINT `fk_dj_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`),
  ADD CONSTRAINT `fk_dj_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `ak_jurnal_umum` (`no_jurnal`);

--
-- Constraints for table `ak_hak_akses`
--
ALTER TABLE `ak_hak_akses`
  ADD CONSTRAINT `fk_hak_role` FOREIGN KEY (`id_role`) REFERENCES `ak_role` (`id_role`);

--
-- Constraints for table `ak_hasil_validasi_periode`
--
ALTER TABLE `ak_hasil_validasi_periode`
  ADD CONSTRAINT `fk_hvp_user` FOREIGN KEY (`id_user`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_jurnal_umum`
--
ALTER TABLE `ak_jurnal_umum`
  ADD CONSTRAINT `fk_ju_asal` FOREIGN KEY (`no_jurnal_asal`) REFERENCES `ak_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_ju_periode` FOREIGN KEY (`periode`) REFERENCES `ak_periode_akuntansi` (`periode`),
  ADD CONSTRAINT `fk_ju_peristiwa` FOREIGN KEY (`kode_peristiwa`) REFERENCES `ak_sumber_peristiwa` (`kode_peristiwa`),
  ADD CONSTRAINT `fk_ju_user` FOREIGN KEY (`id_user`) REFERENCES `ak_pengguna` (`id_user`),
  ADD CONSTRAINT `fk_ju_user_posting` FOREIGN KEY (`id_user_posting`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_laporan_siklus`
--
ALTER TABLE `ak_laporan_siklus`
  ADD CONSTRAINT `fk_lap_penyusun` FOREIGN KEY (`id_user_penyusun`) REFERENCES `ak_pengguna` (`id_user`),
  ADD CONSTRAINT `fk_lap_validator` FOREIGN KEY (`id_user_validator`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_mutasi_bank`
--
ALTER TABLE `ak_mutasi_bank`
  ADD CONSTRAINT `fk_mb_jurnal` FOREIGN KEY (`no_jurnal`) REFERENCES `ak_jurnal_umum` (`no_jurnal`),
  ADD CONSTRAINT `fk_mb_rek` FOREIGN KEY (`id_rekening`) REFERENCES `ak_rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `fk_mb_upload` FOREIGN KEY (`id_upload`) REFERENCES `ak_rekening_koran_upload` (`id_upload`);

--
-- Constraints for table `ak_notifikasi`
--
ALTER TABLE `ak_notifikasi`
  ADD CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`id_user_penerima`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_pengguna`
--
ALTER TABLE `ak_pengguna`
  ADD CONSTRAINT `fk_pengguna_role` FOREIGN KEY (`id_role`) REFERENCES `ak_role` (`id_role`);

--
-- Constraints for table `ak_periode_akuntansi`
--
ALTER TABLE `ak_periode_akuntansi`
  ADD CONSTRAINT `fk_periode_user_kunci` FOREIGN KEY (`id_user_kunci`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_rekening_bank`
--
ALTER TABLE `ak_rekening_bank`
  ADD CONSTRAINT `fk_rek_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`);

--
-- Constraints for table `ak_rekening_koran_upload`
--
ALTER TABLE `ak_rekening_koran_upload`
  ADD CONSTRAINT `fk_rku_rek` FOREIGN KEY (`id_rekening`) REFERENCES `ak_rekening_bank` (`id_rekening`),
  ADD CONSTRAINT `fk_rku_user` FOREIGN KEY (`id_user`) REFERENCES `ak_pengguna` (`id_user`);

--
-- Constraints for table `ak_rekonsiliasi_kas_bank`
--
ALTER TABLE `ak_rekonsiliasi_kas_bank`
  ADD CONSTRAINT `fk_rekon_akuntansi` FOREIGN KEY (`id_user_akuntansi`) REFERENCES `ak_pengguna` (`id_user`),
  ADD CONSTRAINT `fk_rekon_kasir` FOREIGN KEY (`id_user_kasir`) REFERENCES `ak_pengguna` (`id_user`),
  ADD CONSTRAINT `fk_rekon_rek` FOREIGN KEY (`id_rekening`) REFERENCES `ak_rekening_bank` (`id_rekening`);

--
-- Constraints for table `ak_saldo_awal_akun`
--
ALTER TABLE `ak_saldo_awal_akun`
  ADD CONSTRAINT `fk_sa_akun` FOREIGN KEY (`kode_akun`) REFERENCES `ak_akun` (`kode_akun`);

DELIMITER $$
--
-- Events
--
CREATE EVENT `ev_sinkron_akuntansi` ON SCHEDULE EVERY 5 MINUTE STARTS '2026-12-09 17:57:52' ON COMPLETION NOT PRESERVE DISABLE COMMENT 'Sinkronisasi siklus ke jurnal otomatis dan ulang antrean tertund' DO BEGIN
  CALL sp_sinkron_produksi(NULL);
  CALL sp_proses_antrean_tertunda();
END$$

DELIMITER ;





-- Tambahan kolom siklus_akses pada ak_pengguna untuk login terpadu MuliaFlow
ALTER TABLE `ak_pengguna` ADD COLUMN IF NOT EXISTS `siklus_akses` varchar(100) NOT NULL DEFAULT 'semua' AFTER `nama_lengkap`;
INSERT INTO `ak_pengguna` (`username`, `password_hash`, `nama_lengkap`, `id_role`, `siklus_akses`, `status_aktif`) VALUES
('ppic', 'password', 'Produksi / PPIC', 9, 'produksi', 1),
('gudang', 'password', 'Staff Gudang', 7, 'produksi,pengeluaran,penerimaan', 1),
('qc', 'password', 'Quality Control (QC)', 8, 'produksi,pengeluaran', 1),
('purchasing', 'password', 'Staff Purchasing', 5, 'pengeluaran', 1),
('penjualan', 'password', 'Staff Penjualan', 1, 'penerimaan', 1),
('hr', 'password', 'HR / Payroll', 11, 'penggajian', 1),
('finance', 'password', 'Finance & Akuntansi', 14, 'produksi,pengeluaran,penerimaan,penggajian,akuntansi', 1),
('manager', 'password', 'Manajer Keuangan & Akuntansi', 15, 'produksi,pengeluaran,penerimaan,penggajian,akuntansi', 1),
('admin', 'admin123', 'Administrator Terpadu', 16, 'semua', 1)
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `nama_lengkap` = VALUES(`nama_lengkap`), `id_role` = VALUES(`id_role`), `siklus_akses` = VALUES(`siklus_akses`), `status_aktif` = 1;

-- View rekap 5 siklus
DROP VIEW IF EXISTS `v_rekap_5_siklus`;
CREATE VIEW `v_rekap_5_siklus` AS
SELECT 'Penggajian' AS `siklus`, COUNT(*) AS `jumlah_record` FROM `pay_daftar_gaji`
UNION ALL SELECT 'Pendapatan', COUNT(*) FROM `pd_sales_order`
UNION ALL SELECT 'Produksi', COUNT(*) FROM `pr_barang_jadi`
UNION ALL SELECT 'Pengeluaran', COUNT(*) FROM `pg_purchase_orders`
UNION ALL SELECT 'Akuntansi', COUNT(*) FROM `ak_jurnal_umum`;

COMMIT;

-- Integrasi operasional persediaan lintas siklus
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

-- Integrasi tahap 4: Sales Order -> antrean PPIC
CREATE TABLE IF NOT EXISTS `sia_permintaan_produksi_so` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_so` VARCHAR(20) NOT NULL,
  `id_detail_so` INT NOT NULL,
  `kode_barang` VARCHAR(10) NOT NULL,
  `id_barang_produksi` VARCHAR(10) DEFAULT NULL,
  `qty_pesanan` DECIMAL(12,3) NOT NULL,
  `stok_tersedia` DECIMAL(12,3) NOT NULL DEFAULT 0,
  `qty_perintah_terbuka` DECIMAL(12,3) NOT NULL DEFAULT 0,
  `qty_kebutuhan_produksi` DECIMAL(12,3) NOT NULL DEFAULT 0,
  `faktor_konversi` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `status` ENUM('PERLU_PPIC','PERINTAH_DIBUAT','TIDAK_PERLU_PRODUKSI','TIDAK_DIPETAKAN') NOT NULL DEFAULT 'PERLU_PPIC',
  `no_perintah` VARCHAR(20) DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_sia_so_detail_ppic` (`no_so`,`id_detail_so`),
  KEY `idx_sia_ppic_status` (`status`), KEY `idx_sia_ppic_product` (`id_barang_produksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Integrasi pemakaian bahan baku ke biaya produksi (BB)
-- Audit integrasi pemakaian bahan baku Produksi -> biaya BB perintah produksi.
CREATE TABLE IF NOT EXISTS `sia_integrasi_bb_produksi` (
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

-- Penanda versi schema pusat (dapat dijalankan berulang kali).
CREATE TABLE IF NOT EXISTS `sia_schema_version` (
  `version_code` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `sia_schema_version` (`version_code`,`description`)
VALUES ('2026.12.13-integrated-v1','Schema pusat lintas siklus MuliaFlow: PD, PG, PR, PAY, AK dan audit integrasi')
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`);


-- ===== Migrasi 2026.12.17 satu sumber =====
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
