-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 01, 2026 at 04:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_parkir`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_area_parkir`
--

CREATE TABLE `tb_area_parkir` (
  `id_area` int(11) NOT NULL,
  `nama_area` varchar(50) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `terisi` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_area_parkir`
--

INSERT INTO `tb_area_parkir` (`id_area`, `nama_area`, `kapasitas`, `terisi`, `created_at`) VALUES
(2, 'Area Mobil', 100, 43, '2026-02-03 04:10:23'),
(4, 'area motor', 1000, 23, '2026-02-04 10:45:24');

-- --------------------------------------------------------

--
-- Table structure for table `tb_kendaraan`
--

CREATE TABLE `tb_kendaraan` (
  `id_kendaraan` int(11) NOT NULL,
  `plat_nomor` varchar(20) NOT NULL,
  `jenis_kendaraan` varchar(50) NOT NULL,
  `warna` varchar(30) DEFAULT NULL,
  `pemilik` varchar(100) DEFAULT NULL,
  `kontak` varchar(100) DEFAULT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `id_user` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_kendaraan`
--

INSERT INTO `tb_kendaraan` (`id_kendaraan`, `plat_nomor`, `jenis_kendaraan`, `warna`, `pemilik`, `kontak`, `keterangan`, `updated_at`, `id_user`, `created_at`) VALUES
(3, 'D 1234 XYZ', 'Mobil', 'hitan putih', 'BROOO', '1234567890', '', '2026-03-29 23:54:42', 2, '2026-02-05 11:49:22'),
(4, 'D 1123', 'mobil cv', 'hitan ', NULL, NULL, NULL, '2026-03-30 03:15:42', 2, '2026-02-11 02:20:44'),
(5, '2', 'Mobil', 'Biruu', NULL, NULL, NULL, '2026-02-20 03:12:11', 2, '2026-02-12 07:41:27'),
(8, 'D 1123 DRE', 'Mobil', 'Biruu', NULL, NULL, NULL, '2026-02-20 03:15:15', 2, '2026-02-20 08:31:59'),
(9, 'D 1123 BREW', 'motor beat', 'hitan ', NULL, NULL, NULL, '2026-03-31 21:50:18', 2, '2026-02-20 02:48:50'),
(10, 'D 4444', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:18:55'),
(11, 'D 1122', 'Mobil', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:25:16'),
(12, 'D 9999', 'mobil cv', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:31:23'),
(13, 'D 2343', 'Mobil', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:42:35'),
(14, 'D 1212', 'Mobil', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:49:37'),
(15, 'D 2222', 'mobil cv', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-30 03:58:12'),
(17, 'D 22', 'Mobil', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-30 20:33:00'),
(18, 'D 13', 'Mobil', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-30 21:06:05'),
(19, 'D 44', 'motor beat', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-30 21:11:55'),
(20, 'D 55', 'motor beat', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-30 21:52:35'),
(22, 'B 77', 'motor beat', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-30 21:59:42'),
(23, 'B 33', 'motor beat', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-30 22:07:58'),
(24, 'B 99', 'motor beat', 'hitan ', NULL, NULL, '', '2026-03-31 04:44:54', 1, '2026-03-30 22:59:00'),
(25, 'D 12', 'Mobil', 'hitan ', NULL, NULL, '', '2026-03-31 05:08:08', 2, '2026-03-30 23:47:50'),
(26, 'D 01', 'motor beat', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-31 00:38:47'),
(27, 'D 66', 'Mobil', 'hitan putih', NULL, NULL, NULL, NULL, 2, '2026-03-31 01:26:40'),
(28, 'D 34', 'Mobil', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-31 05:08:14'),
(29, 'D 75', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 05:19:35'),
(30, 'B 22', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 19:04:58'),
(31, 'B 45', 'motor beat', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:02:15'),
(32, 'B 23', 'motor beat', 'hitan putihh', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:05:48'),
(33, 'B 88', 'motor beat', 'Biruu', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:10:07'),
(34, 'B 68', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:15:53'),
(35, 'B  66', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:16:16'),
(36, 'B 66', 'bus', 'Biruu', NULL, NULL, NULL, '2026-03-31 20:18:17', 2, '2026-03-31 20:16:44'),
(37, 'B 08', 'Mobil', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:27:42'),
(38, 'D 45', 'motor beat', 'hitan ', NULL, NULL, NULL, NULL, 2, '2026-03-31 20:36:20');

-- --------------------------------------------------------

--
-- Table structure for table `tb_log_aktivitas`
--

CREATE TABLE `tb_log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `waktu_aktivitas` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_log_aktivitas`
--

INSERT INTO `tb_log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `waktu_aktivitas`) VALUES
(2, 2, 'Login sebagai Petugas Parkir', '2026-02-03 07:15:31'),
(4, 1, 'Login sebagai Administrator', '2026-02-03 07:16:36'),
(5, 1, 'Login sebagai Administrator', '2026-02-03 07:47:11'),
(6, 1, 'Mengedit user: petugas (Role: petugas)', '2026-02-03 07:47:48'),
(7, 2, 'Login sebagai Petugas Parkir', '2026-02-04 10:13:09'),
(8, 2, 'Logout dari sistem', '2026-02-04 10:13:24'),
(9, 2, 'Login sebagai Petugas Parkir', '2026-02-04 10:13:49'),
(10, 2, 'Logout dari sistem', '2026-02-04 10:17:47'),
(11, 1, 'Login sebagai Administrator', '2026-02-04 10:18:00'),
(12, 1, 'Mengedit tarif: Motor (Rp 2.000) ? Motor (Rp 7.000)', '2026-02-04 10:19:12'),
(13, 1, 'Mengedit tarif: Mobil (Rp 5.000) ? Mobil (Rp 9.000)', '2026-02-04 10:19:26'),
(14, 1, 'Menambah tarif baru: bus - Rp 400.000.000/jam', '2026-02-04 10:19:55'),
(15, 1, 'Menambah user baru: pekerja (Role: admin)', '2026-02-04 10:36:12'),
(16, 1, 'Mengedit area parkir: Area Mobil (50 slot, 0 terisi) ? Area Mobil (100 slot)', '2026-02-04 10:44:09'),
(17, 1, 'Menghapus area parkir: Area Motor (Kapasitas: 100 slot, Terisi: 0)', '2026-02-04 10:44:20'),
(18, 1, 'Menambah area parkir baru: area kereta (Kapasitas: 99 slot)', '2026-02-04 10:45:24'),
(19, 2, 'Login sebagai Petugas Parkir', '2026-02-04 10:48:01'),
(20, 2, 'Logout dari sistem', '2026-02-04 10:49:04'),
(21, 1, 'Login sebagai Administrator', '2026-02-04 10:49:14'),
(22, 1, 'Mengedit user: admin (Role: admin)', '2026-02-04 11:34:52'),
(23, 1, 'Menghapus user: pekerja (andre)', '2026-02-04 11:35:25'),
(24, 1, 'Menambah user baru: pengemis (Role: petugas)', '2026-02-04 11:36:23'),
(26, 1, 'Menghapus tarif: Motor (Rp 6.900/jam)', '2026-02-04 11:37:03'),
(27, 1, 'Menambah tarif baru: gg - Rp 100/jam', '2026-02-04 11:37:21'),
(28, 1, 'Mengedit area parkir: area kereta (99 slot, 0 terisi) ? area kereta (100 slot)', '2026-02-04 11:37:44'),
(29, 1, 'Menambah area parkir baru: ghftd (Kapasitas: 22 slot)', '2026-02-04 11:37:58'),
(30, 1, 'Menghapus area parkir: ghftd (Kapasitas: 22 slot, Terisi: 0)', '2026-02-04 11:38:07'),
(31, 1, 'Mengedit user: petugas (Role: petugas)', '2026-02-04 12:00:10'),
(32, 2, 'Login sebagai Petugas Parkir', '2026-02-04 12:00:45'),
(33, 1, 'Login sebagai Administrator', '2026-02-04 13:37:57'),
(34, 1, 'Login sebagai Administrator', '2026-02-05 06:03:32'),
(35, 1, 'Mengedit tarif: bus (Rp 100.000.000) ? bus (Rp 73.000)', '2026-02-05 06:31:14'),
(36, 1, 'Login sebagai Administrator', '2026-02-05 11:42:13'),
(37, 1, 'Menambah user baru: andre2 (Role: admin)', '2026-02-05 11:43:17'),
(38, 1, 'Menghapus user: andre2 (andre2)', '2026-02-05 11:43:28'),
(39, 2, 'Login sebagai Petugas Parkir', '2026-02-05 11:45:17'),
(40, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-05 11:49:22'),
(41, 2, 'Logout dari sistem', '2026-02-05 11:50:01'),
(42, 1, 'Login sebagai Administrator', '2026-02-05 23:57:27'),
(43, 2, 'Login sebagai Petugas Parkir', '2026-02-06 01:00:25'),
(44, 2, 'Logout dari sistem', '2026-02-06 01:11:23'),
(45, 1, 'Login sebagai Administrator', '2026-02-06 01:11:33'),
(46, 2, 'Login sebagai Petugas Parkir', '2026-02-06 01:24:50'),
(47, 2, 'Logout dari sistem', '2026-02-06 01:25:05'),
(48, 1, 'Login sebagai Administrator', '2026-02-06 01:25:20'),
(49, 2, 'Login sebagai Petugas Parkir', '2026-02-06 02:12:17'),
(50, 2, 'Logout dari sistem', '2026-02-06 02:13:38'),
(51, 1, 'Login sebagai Administrator', '2026-02-06 02:13:49'),
(52, 1, 'Login sebagai Administrator', '2026-02-07 10:30:15'),
(53, 1, 'Login sebagai Administrator', '2026-02-07 11:22:42'),
(54, 1, 'Login sebagai Administrator', '2026-02-10 03:56:51'),
(55, 2, 'Login sebagai Petugas Parkir', '2026-02-10 04:00:51'),
(56, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-10 04:01:30'),
(57, 2, 'Logout dari sistem', '2026-02-10 04:04:54'),
(58, 2, 'Login sebagai Petugas Parkir', '2026-02-10 07:18:37'),
(59, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-10 07:19:11'),
(60, 2, 'Logout dari sistem', '2026-02-10 07:20:15'),
(61, 1, 'Login sebagai Administrator', '2026-02-10 07:20:29'),
(62, 2, 'Login sebagai Petugas Parkir', '2026-02-10 07:20:55'),
(63, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-10 07:21:20'),
(64, 2, 'Login sebagai Petugas Parkir', '2026-02-10 12:12:47'),
(65, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-10 12:13:28'),
(66, 2, 'Logout dari sistem', '2026-02-10 12:14:47'),
(67, 1, 'Login sebagai Administrator', '2026-02-10 12:15:00'),
(68, 1, 'Login sebagai Administrator', '2026-02-10 12:16:06'),
(69, 1, 'Menambah user baru: r6t8887t7665 (Role: admin)', '2026-02-10 12:16:52'),
(70, 1, 'Login sebagai Administrator', '2026-02-10 12:22:11'),
(71, 1, 'Login sebagai Administrator', '2026-02-11 00:52:16'),
(72, 2, 'Login sebagai Petugas Parkir', '2026-02-11 00:54:11'),
(73, 2, 'Logout dari sistem', '2026-02-11 00:54:44'),
(74, 2, 'Login sebagai Petugas Parkir', '2026-02-11 01:08:25'),
(75, 2, 'Logout dari sistem', '2026-02-11 01:55:57'),
(76, 1, 'Login sebagai Administrator', '2026-02-11 01:56:10'),
(77, 2, 'Login sebagai Petugas Parkir', '2026-02-11 01:56:53'),
(78, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 01:57:22'),
(79, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 02:09:30'),
(80, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 02:11:21'),
(81, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 02:19:48'),
(82, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 02:20:11'),
(83, 2, 'Parkir masuk: D 1123', '2026-02-11 02:20:44'),
(84, 2, 'Logout dari sistem', '2026-02-11 02:21:26'),
(85, 1, 'Login sebagai Administrator', '2026-02-11 02:21:37'),
(86, 2, 'Login sebagai Petugas Parkir', '2026-02-11 02:43:42'),
(87, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 02:44:10'),
(88, 2, 'Logout dari sistem', '2026-02-11 02:44:58'),
(89, 1, 'Login sebagai Administrator', '2026-02-11 02:45:09'),
(90, 2, 'Login sebagai Petugas Parkir', '2026-02-11 02:46:51'),
(91, 2, 'Login sebagai Petugas Parkir', '2026-02-11 12:58:52'),
(92, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 12:59:14'),
(93, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 12:59:57'),
(94, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-11 13:00:19'),
(95, 1, 'Login sebagai Administrator', '2026-02-12 06:42:54'),
(96, 1, 'Mengedit user: 123456789 (Role: petugas)', '2026-02-12 06:46:25'),
(97, 1, 'Mengedit area parkir: area kereta (100 slot, 1 terisi) ? area motor (1000 slot)', '2026-02-12 06:48:08'),
(98, 2, 'Login sebagai Petugas Parkir', '2026-02-12 06:49:31'),
(99, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 06:49:54'),
(100, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 06:50:41'),
(101, 2, 'Logout dari sistem', '2026-02-12 06:52:06'),
(102, 1, 'Login sebagai Administrator', '2026-02-12 07:01:00'),
(103, 2, 'Login sebagai Petugas Parkir', '2026-02-12 07:02:47'),
(104, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:03:14'),
(105, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:03:43'),
(106, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:08:38'),
(107, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:14:17'),
(108, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:24:02'),
(109, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:24:17'),
(110, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:34:30'),
(111, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:41:03'),
(112, 2, 'Parkir masuk: 2', '2026-02-12 07:41:27'),
(113, 2, 'Parkir masuk: 2', '2026-02-12 07:47:48'),
(114, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-12 07:48:06'),
(115, 1, 'Login sebagai Administrator', '2026-02-19 11:01:31'),
(116, 2, 'Login sebagai Petugas Parkir', '2026-02-19 11:14:16'),
(117, 1, 'Login sebagai Administrator', '2026-02-20 07:56:03'),
(118, 2, 'Login sebagai Petugas Parkir', '2026-02-20 08:03:05'),
(119, 2, 'Parkir masuk: D 1234 XYZ', '2026-02-20 08:03:31'),
(120, 2, 'Parkir masuk: D 1234 XYZ (Mobil)', '2026-02-20 08:31:26'),
(121, 2, 'Parkir masuk: D 1123 DRE (Mobil)', '2026-02-20 08:31:59'),
(122, 2, 'Parkir masuk: D 1234 XYZ (bus)', '2026-02-20 08:40:35'),
(123, 2, 'Parkir masuk: D 1123 BREW (Mobil)', '2026-02-20 08:48:50'),
(124, 2, 'Parkir masuk: D 1123 BREW (Mobil)', '2026-02-20 08:50:21'),
(125, 2, 'Parkir masuk: D 1123 BREW (Mobil)', '2026-02-20 08:50:50'),
(126, 2, 'Logout dari sistem', '2026-02-20 08:52:22'),
(127, 2, 'Login sebagai Petugas Parkir', '2026-02-20 08:52:33'),
(129, 2, 'Logout dari sistem', '2026-02-20 09:17:58'),
(130, 1, 'Login sebagai Administrator', '2026-02-20 09:18:13'),
(131, 1, 'Menambah tarif baru: motor - Rp 2.000/jam', '2026-02-20 09:19:04'),
(132, 1, 'Mengedit tarif: gg (Rp 100) ? bemo (Rp 100)', '2026-02-20 09:19:35'),
(133, 2, 'Login sebagai Petugas Parkir', '2026-02-20 09:20:41'),
(134, 2, 'Parkir keluar: D 1234 XYZ - Bayar Rp 9.000', '2026-02-20 09:26:23'),
(135, 2, 'Parkir keluar: D 1123 BREW - Bayar Rp 54.000', '2026-02-20 09:30:09'),
(136, 2, 'Login sebagai Petugas Parkir', '2026-02-20 09:42:09'),
(137, 2, 'Logout dari sistem', '2026-02-20 09:42:35'),
(138, 1, 'Login sebagai Administrator', '2026-02-20 09:42:46'),
(139, 1, 'Menghapus log aktivitas: Parkir masuk: D 1234 XYZ (bus)', '2026-02-20 03:52:57'),
(140, 1, 'Menghapus log aktivitas: Login sebagai Petugas Parkir', '2026-02-20 03:55:49'),
(141, 1, 'Login sebagai Administrator', '2026-02-20 09:58:10'),
(142, 2, 'Login sebagai Petugas Parkir', '2026-02-20 10:02:09'),
(143, 2, 'Login sebagai Petugas Parkir', '2026-02-20 10:10:58'),
(144, 2, 'Logout dari sistem', '2026-02-20 10:12:46'),
(145, 1, 'Login sebagai Administrator', '2026-02-20 10:13:08'),
(146, 2, 'Login sebagai Petugas Parkir', '2026-02-20 13:27:03'),
(147, 2, 'Parkir keluar: D 1234 XYZ - Bayar Rp 54.000', '2026-02-20 13:28:15'),
(148, 2, 'Logout dari sistem', '2026-02-20 13:29:20'),
(149, 1, 'Login sebagai Administrator', '2026-02-20 13:29:30'),
(150, 1, 'Login sebagai Administrator', '2026-02-26 14:20:08'),
(151, 2, 'Login sebagai Petugas Parkir', '2026-02-26 14:20:37'),
(152, 2, 'Parkir keluar: D 1234 XYZ - Bayar Rp 54.000', '2026-02-26 14:22:05'),
(153, 1, 'Login sebagai Administrator', '2026-03-30 04:48:53'),
(154, 2, 'Login sebagai Petugas Parkir', '2026-03-30 04:49:52'),
(155, 2, 'Logout dari sistem', '2026-03-30 04:51:19'),
(156, 1, 'Login sebagai Administrator', '2026-03-30 04:51:30'),
(157, 2, 'Login sebagai Petugas Parkir', '2026-03-30 04:54:16'),
(158, 2, 'Parkir keluar: D 1234 XYZ - Bayar Rp 45.000', '2026-03-30 04:55:27'),
(159, 2, 'Logout dari sistem', '2026-03-30 04:55:42'),
(160, 1, 'Login sebagai Administrator', '2026-03-30 04:55:54'),
(161, 1, 'Mengedit tarif: bus (Rp 73.000) ? motor beat (Rp 10.000)', '2026-03-30 05:15:00'),
(162, 1, 'Mengedit tarif: bemo (Rp 100) ? mobil cv (Rp 10.000)', '2026-03-30 05:15:34'),
(163, 1, 'Menghapus tarif: motor (Rp 2.000/jam)', '2026-03-30 05:15:45'),
(164, 1, 'Mengedit tarif: Truk (Rp 10.000) ? Truk (Rp 10.000)', '2026-03-30 05:16:38'),
(166, 1, 'Menghapus log aktivitas: Menghapus area parkir: Area Truk (Kapasitas: 20 slot, Terisi: 0)', '2026-03-30 00:27:04'),
(167, 2, 'Login sebagai Petugas Parkir', '2026-03-30 05:35:57'),
(168, 2, 'Parkir keluar: D 1123 BREW - Bayar Rp 45.000', '2026-03-30 05:36:59'),
(169, 2, 'Logout dari sistem', '2026-03-30 07:58:01'),
(170, 1, 'Login sebagai Administrator', '2026-03-30 07:58:11'),
(171, 1, 'Login sebagai Administrator', '2026-03-30 08:14:33'),
(172, 1, 'Mengedit user: petugas11 (Role: petugas)', '2026-03-30 08:15:02'),
(176, 1, 'Login sebagai Administrator', '2026-03-30 08:16:47'),
(177, 2, 'Login sebagai Petugas Parkir', '2026-03-30 08:17:45'),
(178, 2, 'Parkir keluar: D 4444 - Bayar Rp 50.000', '2026-03-30 08:24:43'),
(179, 2, 'Logout dari sistem', '2026-03-30 08:43:31'),
(180, 1, 'Login sebagai Administrator', '2026-03-30 08:43:44'),
(181, 2, 'Login sebagai Petugas Parkir', '2026-03-30 08:49:02'),
(182, 2, 'Logout dari sistem', '2026-03-30 08:50:58'),
(183, 1, 'Login sebagai Administrator', '2026-03-30 08:51:12'),
(184, 2, 'Login sebagai Petugas Parkir', '2026-03-30 08:57:49'),
(185, 2, 'Parkir keluar: D 21 - Bayar Rp 50.000', '2026-03-30 09:22:38'),
(186, 2, 'Logout dari sistem', '2026-03-30 09:25:41'),
(187, 1, 'Login sebagai Administrator', '2026-03-30 09:25:50'),
(188, 2, 'Login sebagai Petugas Parkir', '2026-03-31 01:32:02'),
(189, 2, 'Parkir keluar: D 22 - Bayar Rp 45.000', '2026-03-31 01:34:02'),
(190, 2, 'Logout dari sistem', '2026-03-31 01:55:03'),
(191, 1, 'Login sebagai Administrator', '2026-03-31 01:55:15'),
(192, 2, 'Login sebagai Petugas Parkir', '2026-03-31 02:05:41'),
(193, 2, 'Parkir keluar: D 44 - Bayar Rp 50.000', '2026-03-31 02:25:47'),
(194, 2, 'Logout dari sistem', '2026-03-31 02:25:56'),
(195, 1, 'Login sebagai Administrator', '2026-03-31 02:26:10'),
(196, 2, 'Login sebagai Petugas Parkir', '2026-03-31 02:52:07'),
(197, 2, 'Logout dari sistem', '2026-03-31 02:53:39'),
(198, 1, 'Login sebagai Administrator', '2026-03-31 02:53:51'),
(199, 2, 'Login sebagai Petugas Parkir', '2026-03-31 02:55:49'),
(200, 2, 'Parkir keluar: D 66 - Bayar Rp 50.000', '2026-03-31 02:57:46'),
(201, 2, 'Logout dari sistem', '2026-03-31 04:15:50'),
(202, 1, 'Login sebagai Administrator', '2026-03-31 04:19:53'),
(203, 1, 'Mengedit user: 123456789 (Role: petugas)', '2026-03-31 04:20:29'),
(204, 1, 'Mengedit tarif: Truk (Rp 10.000) ? bus (Rp 5.000)', '2026-03-31 04:21:37'),
(205, 2, 'Login sebagai Petugas Parkir', '2026-03-31 04:46:35'),
(206, 1, 'Login sebagai Administrator', '2026-03-31 05:20:27'),
(207, 1, 'Mengedit tarif: Mobil (Rp 9.000) ? Mobil (Rp 10.000)', '2026-03-31 05:21:44'),
(208, 2, 'Login sebagai Petugas Parkir', '2026-03-31 05:38:00'),
(209, 2, 'Logout dari sistem', '2026-03-31 05:40:50'),
(210, 1, 'Login sebagai Administrator', '2026-03-31 05:41:03'),
(211, 1, 'Login sebagai Administrator', '2026-03-31 06:21:50'),
(212, 1, 'Mengedit tarif: bus (Rp 5.000) ? bus (Rp 10.000)', '2026-03-31 06:24:12'),
(213, 2, 'Login sebagai Petugas Parkir', '2026-03-31 06:26:12'),
(214, 2, 'Logout dari sistem', '2026-03-31 06:29:17'),
(215, 2, 'Login sebagai Petugas Parkir', '2026-03-31 10:07:25'),
(216, 2, 'Logout dari sistem', '2026-03-31 10:08:54'),
(217, 1, 'Login sebagai Administrator', '2026-03-31 10:09:09'),
(218, 2, 'Login sebagai Petugas Parkir', '2026-03-31 10:15:06'),
(219, 2, 'Logout dari sistem', '2026-03-31 10:21:45'),
(220, 1, 'Login sebagai Administrator', '2026-03-31 10:22:02'),
(221, 1, 'Login sebagai Administrator', '2026-04-01 00:02:18'),
(222, 2, 'Login sebagai Petugas Parkir', '2026-04-01 00:03:11'),
(223, 1, 'Login sebagai Administrator', '2026-04-01 00:58:10'),
(224, 2, 'Login sebagai Petugas Parkir', '2026-04-01 01:00:53'),
(225, 2, 'Logout dari sistem', '2026-04-01 01:37:25'),
(226, 1, 'Login sebagai Administrator', '2026-04-01 01:37:36'),
(227, 2, 'Login sebagai Petugas Parkir', '2026-04-01 02:50:01'),
(228, 2, 'Logout dari sistem', '2026-04-01 02:51:03'),
(229, 1, 'Login sebagai Administrator', '2026-04-01 02:51:15');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tarif`
--

CREATE TABLE `tb_tarif` (
  `id_tarif` int(11) NOT NULL,
  `jenis_kendaraan` varchar(50) NOT NULL,
  `tarif_per_jam` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_tarif`
--

INSERT INTO `tb_tarif` (`id_tarif`, `jenis_kendaraan`, `tarif_per_jam`, `created_at`) VALUES
(2, 'Mobil', 10000.00, '2026-02-03 04:10:23'),
(3, 'bus', 10000.00, '2026-02-03 04:10:23'),
(4, 'motor beat', 10000.00, '2026-02-04 10:19:54'),
(5, 'mobil cv', 10000.00, '2026-02-04 11:37:21'),
(7, 'motor ninja', 5000.00, '2026-03-31 05:37:18'),
(8, 'Pesawat', 100000.00, '2026-04-01 01:41:05');

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaksi`
--

CREATE TABLE `tb_transaksi` (
  `id_parkir` int(11) NOT NULL,
  `id_kendaraan` int(11) NOT NULL,
  `waktu_masuk` datetime NOT NULL,
  `waktu_keluar` datetime DEFAULT NULL,
  `id_tarif` int(11) NOT NULL,
  `durasi_jam` int(11) DEFAULT NULL,
  `biaya_total` decimal(10,2) DEFAULT NULL,
  `status` enum('masuk','keluar') DEFAULT 'masuk',
  `id_user` int(11) DEFAULT NULL,
  `id_area` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_transaksi`
--

INSERT INTO `tb_transaksi` (`id_parkir`, `id_kendaraan`, `waktu_masuk`, `waktu_keluar`, `id_tarif`, `durasi_jam`, `biaya_total`, `status`, `id_user`, `id_area`, `created_at`) VALUES
(1, 37, '2026-04-01 03:27:42', NULL, 2, NULL, NULL, 'masuk', 2, 2, '2026-03-31 20:27:42'),
(2, 38, '2026-04-01 03:36:20', NULL, 4, NULL, NULL, 'masuk', 2, 4, '2026-03-31 20:36:20'),
(3, 9, '2026-04-01 04:50:18', NULL, 4, NULL, NULL, 'masuk', 2, 4, '2026-03-31 21:50:18');

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas') NOT NULL DEFAULT 'petugas',
  `status_aktif` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `created_at`) VALUES
(1, 'Administratorr', 'admin', 'admin123', 'admin', 1, '2026-02-03 04:10:23'),
(2, 'Petugas Parkirr1', 'petugas', 'petugas123', 'petugas', 1, '2026-02-03 04:10:23'),
(7, 'padilah', '123456789', '123456', 'petugas', 1, '2026-02-10 12:16:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_area_parkir`
--
ALTER TABLE `tb_area_parkir`
  ADD PRIMARY KEY (`id_area`);

--
-- Indexes for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  ADD PRIMARY KEY (`id_kendaraan`),
  ADD UNIQUE KEY `plat_nomor` (`plat_nomor`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  ADD PRIMARY KEY (`id_tarif`);

--
-- Indexes for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  ADD PRIMARY KEY (`id_parkir`),
  ADD KEY `id_kendaraan` (`id_kendaraan`),
  ADD KEY `id_tarif` (`id_tarif`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_area` (`id_area`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_area_parkir`
--
ALTER TABLE `tb_area_parkir`
  MODIFY `id_area` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  MODIFY `id_kendaraan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=230;

--
-- AUTO_INCREMENT for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  MODIFY `id_tarif` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  MODIFY `id_parkir` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_kendaraan`
--
ALTER TABLE `tb_kendaraan`
  ADD CONSTRAINT `tb_kendaraan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`);

--
-- Constraints for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD CONSTRAINT `tb_log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`);

--
-- Constraints for table `tb_transaksi`
--
ALTER TABLE `tb_transaksi`
  ADD CONSTRAINT `tb_transaksi_ibfk_1` FOREIGN KEY (`id_kendaraan`) REFERENCES `tb_kendaraan` (`id_kendaraan`),
  ADD CONSTRAINT `tb_transaksi_ibfk_2` FOREIGN KEY (`id_tarif`) REFERENCES `tb_tarif` (`id_tarif`),
  ADD CONSTRAINT `tb_transaksi_ibfk_3` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`),
  ADD CONSTRAINT `tb_transaksi_ibfk_4` FOREIGN KEY (`id_area`) REFERENCES `tb_area_parkir` (`id_area`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
