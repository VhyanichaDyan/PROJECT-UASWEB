-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 06, 2026 at 07:21 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.1.17

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `jurnal_kampus`
--

-- --------------------------------------------------------

--
-- Table structure for table `edisi`
--

CREATE TABLE `edisi` (
  `id` int(11) NOT NULL,
  `nama_edisi` varchar(100) NOT NULL,
  `volume` varchar(20) DEFAULT NULL,
  `nomor` int(11) DEFAULT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal_terbit` date DEFAULT NULL,
  `status` enum('upcoming','published','closed') DEFAULT 'upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `edisi`
--

INSERT INTO `edisi` (`id`, `nama_edisi`, `volume`, `nomor`, `tahun`, `tanggal_terbit`, `status`, `created_at`) VALUES
(1, 'Vol. 1 No. 1 (2024)', '1', 1, '2024', '2024-03-01', 'published', '2026-05-04 03:26:30'),
(3, 'Vol. 1 No. 16 (2026)', '1', 16, '2026', '2026-05-05', 'upcoming', '2026-05-06 00:49:36'),
(4, 'Vol. 2 No. 5 (2025)', '2', 5, '2025', '2025-03-03', 'published', '2026-05-06 02:20:15'),
(5, 'Vol. 2 No. 1 (2025)', '2', 1, '2025', '2025-04-30', 'published', '2026-05-06 02:20:50'),
(6, 'Vol. 2 No. 4 (2026)', '2', 4, '2026', '2026-06-08', 'published', '2026-06-04 07:16:58'),
(7, 'Vol. 2 No. 4 (2026)', '2', 4, '2026', '2026-06-12', 'upcoming', '2026-06-04 07:28:54');

-- --------------------------------------------------------

--
-- Table structure for table `naskah`
--

CREATE TABLE `naskah` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `penulis` varchar(100) NOT NULL,
  `penulis_id` int(11) DEFAULT NULL,
  `abstrak` text DEFAULT NULL,
  `topik` varchar(100) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('draft','submitted','reviewing','accepted','rejected') DEFAULT 'draft',
  `edisi_id` int(11) DEFAULT NULL,
  `reviewer_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `naskah`
--

INSERT INTO `naskah` (`id`, `judul`, `penulis`, `penulis_id`, `abstrak`, `topik`, `file_path`, `status`, `edisi_id`, `reviewer_id`, `created_at`) VALUES
(4, 'Analisis Kecerdasan Buatan dalam Pendidikan Dasar', 'Caca Marica', NULL, 'hyyhy', 'Teknologi', 'uploads/naskah_1777868245_69f81dd599951.pdf', 'reviewing', 4, 2, '2026-05-18 02:08:18'),
(6, 'Pengaruh Media Sosial Tiktok untuk Pembaca Novel di Bawah Umur', 'Caca Marica', 6, 'ahahaa', 'Psikologi, Kesehatan Mental', 'uploads/naskah_1778033817_69faa499a019a.pdf', 'rejected', NULL, 2, '2026-05-16 02:08:18'),
(7, 'Pembuatan Sistem  Manajemen Digital Menggunakan Metode WASPAS', 'Caca Marica', 6, 'Masih banyaknya perusahaan yang belum memiliki sistem manajemen digital untuk proses bisnisnya dikarenakan...', 'Teknologi, Pendidikan', 'uploads/naskah_1779242400_6a0d15a01da2d.pdf', 'reviewing', 4, 2, '2026-05-20 02:00:00'),
(8, 'Peran Parenting terhadap tumbuh kembang anak', 'Caca Marica', 6, 'HAHAHAHAHAHA', 'Pyschology', 'uploads/naskah_1780559748_6a212f840c36e.pdf', 'reviewing', 4, 2, '2026-06-04 07:55:48');

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `id` int(11) NOT NULL,
  `naskah_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `skor` int(11) NOT NULL,
  `komentar` text DEFAULT NULL,
  `rekomendasi` enum('accept','revise','reject') NOT NULL,
  `reviewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`id`, `naskah_id`, `reviewer_id`, `skor`, `komentar`, `rekomendasi`, `reviewed_at`) VALUES
(2, 4, 2, 7, 'Jangan lupa masukan edisi dan abstrak diperbarui', 'revise', '2026-05-20 01:15:38'),
(6, 6, 2, 6, 'Buat abstrak dan masukan file pdf', 'revise', '2026-05-20 01:16:16'),
(8, 7, 2, 8, 'Bagus, sudah lengkap dan baik tolong direvisi lebih baik', 'revise', '2026-06-04 07:38:15'),
(9, 8, 2, 7, 'Lengkapi abstrak', 'revise', '2026-06-04 07:58:08');

-- --------------------------------------------------------

--
-- Table structure for table `reviewer`
--

CREATE TABLE `reviewer` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bidang_keahlian` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviewer`
--

INSERT INTO `reviewer` (`id`, `user_id`, `bidang_keahlian`, `status`, `created_at`) VALUES
(2, 4, 'Manajemen', 'active', '2026-05-04 03:50:32'),
(5, 4, 'Manajemen', 'active', '2026-06-04 07:29:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','reviewer','penulis') NOT NULL DEFAULT 'penulis',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin@jurnal.com', '$2y$10$8rIaRlAHeb4QVQHPdTI4IOSlO/whz3uCGbsjiUixHh..JayDH0FES', 'admin', '2026-05-04 03:26:29'),
(4, 'Celsiana Putri', 'celput@gmail.com', '$2y$10$MfbWwfAhUbirqOlO9FL0eeFPpt6jjUeP6PKban8iYZQAlS9NqbOxi', 'reviewer', '2026-05-04 03:50:32'),
(6, 'Caca Marica', 'cacaMarica@gmail.com', '$2y$10$G5arybbuF.OUSRw0hA4pNOBVs0tmQUHFuMunbjdXlYkATndhJtJU.', 'penulis', '2026-05-06 02:09:01'),
(8, 'Muhammad Wafin', 'muhwafin@gmail.com', '$2y$10$iUJwxbWBJuxwOmkL615j1.e3eizDLuS5zJn33lVXg4AfOY6vgWMbi', 'penulis', '2026-05-20 02:28:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `edisi`
--
ALTER TABLE `edisi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `naskah`
--
ALTER TABLE `naskah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `edisi_id` (`edisi_id`),
  ADD KEY `reviewer_id` (`reviewer_id`),
  ADD KEY `penulis_id` (`penulis_id`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id`),
  ADD KEY `naskah_id` (`naskah_id`),
  ADD KEY `reviewer_id` (`reviewer_id`);

--
-- Indexes for table `reviewer`
--
ALTER TABLE `reviewer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `edisi`
--
ALTER TABLE `edisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `naskah`
--
ALTER TABLE `naskah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reviewer`
--
ALTER TABLE `reviewer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `naskah`
--
ALTER TABLE `naskah`
  ADD CONSTRAINT `naskah_ibfk_1` FOREIGN KEY (`edisi_id`) REFERENCES `edisi` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `naskah_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `reviewer` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `naskah_ibfk_3` FOREIGN KEY (`penulis_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`naskah_id`) REFERENCES `naskah` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `reviewer` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviewer`
--
ALTER TABLE `reviewer`
  ADD CONSTRAINT `reviewer_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
