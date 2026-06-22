-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 04, 2026 at 08:11 AM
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
-- Database: `pln_kontrak`
--

-- --------------------------------------------------------

--
-- Table structure for table `kontrak`
--

CREATE TABLE `kontrak` (
  `id` int(11) NOT NULL,
  `nomor_kontrak` varchar(100) NOT NULL,
  `perusahaan_id` int(11) DEFAULT NULL,
  `up3` text NOT NULL,
  `nilai_kontrak` bigint(20) DEFAULT 0,
  `tahun` year(4) NOT NULL,
  `status` enum('Aktif','Selesai') DEFAULT 'Aktif',
  `jenis_barang` text NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `file_kr` varchar(500) DEFAULT NULL,
  `file_ba_efektif` varchar(500) DEFAULT NULL,
  `file_amandemen` varchar(500) DEFAULT NULL,
  `file_bg` varchar(500) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kontrak`
--

INSERT INTO `kontrak` (`id`, `nomor_kontrak`, `perusahaan_id`, `up3`, `nilai_kontrak`, `tahun`, `status`, `jenis_barang`, `tanggal_mulai`, `tanggal_selesai`, `file_kr`, `file_ba_efektif`, `file_amandemen`, `file_bg`, `keterangan`, `created_by`, `created_at`) VALUES
(15, '0544.PJ', 8, 'Bengkulu', 388448785, '0000', 'Aktif', 'Tiang Beton', '2025-11-11', '2026-11-11', 'kr_1780133593_6a1aaed957c43.pdf', NULL, NULL, NULL, '', NULL, '2026-05-30 09:33:13'),
(16, '0545 PJ', 8, 'Muaro Bungo', 2426465550, '0000', 'Aktif', 'Tiang Beton', '2026-11-11', '2027-11-11', 'kr_1780142563_6a1ad1e317491.pdf', NULL, NULL, NULL, '', NULL, '2026-05-30 12:02:43'),
(18, '0546 PJ', 8, 'Jambi', 57437679, '0000', 'Aktif', 'Tiang Beton', '2025-11-11', '2025-12-12', 'kr_1780143318_6a1ad4d6c1d4b.pdf', NULL, NULL, NULL, '', NULL, '2026-05-30 12:15:18'),
(19, '0543 PJ', 10, 'Bengkulu', 1000000000, '0000', 'Aktif', 'Tiang Beton', '2022-06-14', '2026-06-14', 'kr_1780360410_6a1e24da8c0f9.pdf', NULL, NULL, NULL, '', NULL, '2026-06-02 00:33:30');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(2, 2, '5a736042b8ccfc5aa4760673ac1b6cbf715aab5a085f9aba774631fc9b2ff552', '2026-05-18 18:18:53', 1, '2026-05-18 10:48:53'),
(3, 1, 'e1f2129869e7988536301dc9fd8719928e35022ad429c29ae0c794babc36ca3c', '2026-05-18 18:21:08', 1, '2026-05-18 10:51:08');

-- --------------------------------------------------------

--
-- Table structure for table `perusahaan`
--

CREATE TABLE `perusahaan` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `npwp` varchar(25) DEFAULT NULL,
  `bidang_usaha` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `kota` varchar(80) DEFAULT NULL,
  `provinsi` varchar(80) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `pic_nama` varchar(100) DEFAULT NULL,
  `pic_jabatan` varchar(100) DEFAULT NULL,
  `pic_telepon` varchar(20) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `perusahaan`
--

INSERT INTO `perusahaan` (`id`, `nama`, `npwp`, `bidang_usaha`, `alamat`, `kota`, `provinsi`, `telepon`, `email`, `pic_nama`, `pic_jabatan`, `pic_telepon`, `keterangan`, `created_at`) VALUES
(7, 'PT Tonggak Ampuh', '', NULL, '', '', 'Sumatera Selatan', '', '', '', '', '', '', '2026-05-30 09:28:06'),
(8, 'PT Ratu Pola Bumi', '', NULL, '', '', '', '', '', '', '', '', '', '2026-05-30 09:28:16'),
(9, 'PT Maxima Daya Indonesia', '', NULL, '', '', '', '', '', '', '', '', '', '2026-05-30 09:28:26'),
(10, 'PT Wijaya Karya Beton', '', NULL, '', '', '', '', '', '', '', '', '', '2026-05-30 09:28:43'),
(11, 'PT MASTERGREEN ELECTRIC', '', NULL, '', '', '', '', '', '', '', '', '', '2026-05-30 12:06:10'),
(12, 'PT Powerindo', '', NULL, '', '', '', '', '', '', '', '', '', '2026-05-31 08:06:30'),
(13, 'PT Winda Jaya', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-31 08:13:08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `email` varchar(100) DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `email`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$8xozoTP2v434WyBjlC17NOmKjOiqlqhH6rPdCUuE95JlOTWStm0Ia', 'admin', 'windaelfira07@gmail.com', 'Aktif', '2026-05-11 09:54:36'),
(7, 'Winda', 'winduycantik', '$2y$10$Jfk0atIF324KG28VFmPV.ekVieA7z2cI8LV5Ce3OfBlfAZEcmgHOq', 'user', 'windaelf@gmail.com', 'Aktif', '2026-05-26 10:21:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kontrak`
--
ALTER TABLE `kontrak`
  ADD PRIMARY KEY (`id`),
  ADD KEY `perusahaan_id` (`perusahaan_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `perusahaan`
--
ALTER TABLE `perusahaan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kontrak`
--
ALTER TABLE `kontrak`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `perusahaan`
--
ALTER TABLE `perusahaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kontrak`
--
ALTER TABLE `kontrak`
  ADD CONSTRAINT `kontrak_ibfk_1` FOREIGN KEY (`perusahaan_id`) REFERENCES `perusahaan` (`id`),
  ADD CONSTRAINT `kontrak_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
