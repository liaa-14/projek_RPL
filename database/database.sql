-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 16, 2026 at 08:14 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `unila_id`
--

-- --------------------------------------------------------

--
-- Table structure for table `arsip_laporan`
--

CREATE TABLE `arsip_laporan` (
  `laporan_id` int UNSIGNED NOT NULL,
  `archived_by` int UNSIGNED NOT NULL,
  `diarsipkan_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `civitas`
--

CREATE TABLE `civitas` (
  `id` int UNSIGNED NOT NULL,
  `jenis` enum('mahasiswa','dosen','karyawan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_induk` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fakultas_unit` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `civitas`
--

INSERT INTO `civitas` (`id`, `jenis`, `nomor_induk`, `nama`, `fakultas_unit`, `jabatan`, `email`, `no_hp`, `dibuat_pada`) VALUES
(1, 'mahasiswa', '2517052000', 'akun demo', 'FMIPA', NULL, 'testing@gmail.com', NULL, '2026-12-09 14:52:26'),
(2, 'mahasiswa', '2517052200', 'akun demo 2', 'FMIPA', NULL, 'testing2@gmail.com', NULL, '2026-12-09 15:19:52'),
(3, 'mahasiswa', '25170520001', 'Penemu', 'Fakultas Teknik', NULL, 'penemu@gmail.com', NULL, '2026-12-16 06:56:20'),
(4, 'mahasiswa', '21570520002', 'Pencari', 'Fakultas Ekonomi Bisnis', NULL, 'pencari@gmail.com', NULL, '2026-12-16 06:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `kartu_identitas`
--

CREATE TABLE `kartu_identitas` (
  `id` int UNSIGNED NOT NULL,
  `civitas_id` int UNSIGNED NOT NULL,
  `jenis_kartu` enum('KTM','Tanda Pengenal Dosen','Tanda Pengenal Karyawan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_kartu` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_terbit` date DEFAULT NULL,
  `berlaku_sampai` date DEFAULT NULL,
  `file_scan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kartu` enum('aktif','hilang','kedaluwarsa','dicabut') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `verifikasi` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kartu_identitas`
--

INSERT INTO `kartu_identitas` (`id`, `civitas_id`, `jenis_kartu`, `nomor_kartu`, `tanggal_terbit`, `berlaku_sampai`, `file_scan`, `keterangan`, `status_kartu`, `verifikasi`, `dibuat_pada`) VALUES
(1, 1, 'KTM', '2517052000', NULL, NULL, 'private/29111b845043313a3cf57edacbddb0af.png', NULL, 'aktif', 'disetujui', '2026-12-09 14:52:26'),
(2, 2, 'KTM', '2517052200', NULL, NULL, 'private/17e85b64e6bbad12dcf790874300e2e7.png', NULL, 'aktif', 'disetujui', '2026-12-09 15:19:52'),
(3, 3, 'KTM', '25170520001', NULL, NULL, 'private/25442ff6bf0fba72a6973c026597ccd8.jpg', NULL, 'aktif', 'disetujui', '2026-12-16 06:56:20'),
(4, 4, 'KTM', '21570520002', NULL, NULL, 'private/5f30a74397d9e94bd0bd8b5d0569e34a.jpg', NULL, 'aktif', 'disetujui', '2026-12-16 06:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `klaim`
--

CREATE TABLE `klaim` (
  `id` int UNSIGNED NOT NULL,
  `laporan_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `bukti` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('menunggu','diterima','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_barang`
--

CREATE TABLE `laporan_barang` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `jenis` enum('hilang','temuan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_kejadian` date NOT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('menunggu','diterima','ditolak','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `judul` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pesan` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `dibaca_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `url`, `dibuat_pada`, `dibaca_pada`) VALUES
(1, 1, 'Pendaftaran pengguna baru', 'akun demo menunggu persetujuan akun dan verifikasi kartu identitas.', '/admin/pengguna.php', '2026-12-09 14:52:26', NULL),
(3, 1, 'Pendaftaran pengguna baru', 'akun demo 2 menunggu persetujuan akun dan verifikasi kartu identitas.', '/admin/pengguna.php', '2026-12-09 15:19:52', NULL),
(5, 1, 'Laporan barang baru', 'Charger ip 18 promax menunggu verifikasi.', '/admin/verifikasi.php', '2026-12-09 15:23:14', NULL),
(10, 1, 'Pengajuan klaim baru', 'Ada klaim baru untuk laporan Charger ip 18 promax.', '/admin/verifikasi.php?status=menunggu', '2026-12-09 15:34:44', NULL),
(13, 1, 'Pendaftaran pengguna baru', 'Penemu menunggu persetujuan akun dan verifikasi kartu identitas.', '/admin/pengguna.php', '2026-12-16 06:56:20', NULL),
(14, 1, 'Pendaftaran pengguna baru', 'Pencari menunggu persetujuan akun dan verifikasi kartu identitas.', '/admin/pengguna.php', '2026-12-16 06:57:33', NULL),
(15, 5, 'Status pendaftaran diperbarui', 'Pendaftaran akun Anda disetujui oleh admin.', '/login.php', '2026-12-16 06:58:23', NULL),
(16, 4, 'Status pendaftaran diperbarui', 'Pendaftaran akun Anda disetujui oleh admin.', '/login.php', '2026-12-16 06:58:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `percakapan`
--

CREATE TABLE `percakapan` (
  `id` bigint UNSIGNED NOT NULL,
  `laporan_id` int UNSIGNED NOT NULL,
  `user1_id` int UNSIGNED NOT NULL,
  `user2_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesan_chat`
--

CREATE TABLE `pesan_chat` (
  `id` bigint UNSIGNED NOT NULL,
  `percakapan_id` bigint UNSIGNED NOT NULL,
  `pengirim_id` int UNSIGNED NOT NULL,
  `isi` varchar(2000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `dibaca_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','pengguna') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pengguna',
  `civitas_id` int UNSIGNED DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password_hash`, `role`, `civitas_id`, `dibuat_pada`) VALUES
(1, 'Administrator', 'admin@unila.ac.id', '$2y$12$wnJFS9.Ihzd5UmNth96rvuwn0MfSvL3bfH4YwTxitVZQ5Hes1q5wC', 'admin', NULL, '2026-12-09 14:39:04'),
(4, 'Penemu', 'penemu@gmail.com', '$2y$10$5CZb1e2R/3bZb9.1P9G.serzeljs80ka7xnpbCOfnWU2uKa5uLbfK', 'pengguna', 3, '2026-12-16 06:56:20'),
(5, 'Pencari', 'pencari@gmail.com', '$2y$10$oujLvbrVS45p/JAsmPjBN.fhinvtIwyZRZRP1RuKwgy7VXm9aHOyu', 'pengguna', 4, '2026-12-16 06:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `verifikasi_pengguna`
--

CREATE TABLE `verifikasi_pengguna` (
  `user_id` int UNSIGNED NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `file_identitas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `verifikasi_pengguna`
--

INSERT INTO `verifikasi_pengguna` (`user_id`, `status`, `file_identitas`, `diperbarui_pada`) VALUES
(4, 'disetujui', NULL, '2026-12-16 06:58:27'),
(5, 'disetujui', NULL, '2026-12-16 06:58:23');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `arsip_laporan`
--
ALTER TABLE `arsip_laporan`
  ADD PRIMARY KEY (`laporan_id`),
  ADD KEY `fk_arsip_user` (`archived_by`),
  ADD KEY `idx_arsip_date` (`diarsipkan_pada`);

--
-- Indexes for table `civitas`
--
ALTER TABLE `civitas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_induk` (`nomor_induk`),
  ADD KEY `jenis` (`jenis`),
  ADD KEY `nama` (`nama`);

--
-- Indexes for table `kartu_identitas`
--
ALTER TABLE `kartu_identitas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_kartu` (`nomor_kartu`),
  ADD KEY `fk_kartu_civitas` (`civitas_id`),
  ADD KEY `jenis_kartu` (`jenis_kartu`),
  ADD KEY `verifikasi` (`verifikasi`);

--
-- Indexes for table `klaim`
--
ALTER TABLE `klaim`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_klaim_user` (`user_id`),
  ADD KEY `status` (`status`),
  ADD KEY `dibuat_pada` (`dibuat_pada`),
  ADD KEY `idx_klaim_laporan_user_status` (`laporan_id`,`user_id`,`status`);

--
-- Indexes for table `laporan_barang`
--
ALTER TABLE `laporan_barang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_laporan_user` (`user_id`),
  ADD KEY `jenis` (`jenis`),
  ADD KEY `kategori` (`kategori`),
  ADD KEY `status` (`status`),
  ADD KEY `dibuat_pada` (`dibuat_pada`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifikasi_user_unread` (`user_id`,`dibaca_pada`,`dibuat_pada`);

--
-- Indexes for table `percakapan`
--
ALTER TABLE `percakapan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_percakapan_laporan_peserta` (`laporan_id`,`user1_id`,`user2_id`),
  ADD KEY `fk_percakapan_user2` (`user2_id`),
  ADD KEY `idx_percakapan_peserta` (`user1_id`,`user2_id`,`dibuat_pada`);

--
-- Indexes for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pesan_percakapan_waktu` (`percakapan_id`,`dibuat_pada`),
  ADD KEY `idx_pesan_pengirim` (`pengirim_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_user_civitas` (`civitas_id`);

--
-- Indexes for table `verifikasi_pengguna`
--
ALTER TABLE `verifikasi_pengguna`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `civitas`
--
ALTER TABLE `civitas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kartu_identitas`
--
ALTER TABLE `kartu_identitas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `klaim`
--
ALTER TABLE `klaim`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `laporan_barang`
--
ALTER TABLE `laporan_barang`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `percakapan`
--
ALTER TABLE `percakapan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `arsip_laporan`
--
ALTER TABLE `arsip_laporan`
  ADD CONSTRAINT `fk_arsip_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_barang` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_arsip_user` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `kartu_identitas`
--
ALTER TABLE `kartu_identitas`
  ADD CONSTRAINT `fk_kartu_civitas` FOREIGN KEY (`civitas_id`) REFERENCES `civitas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `klaim`
--
ALTER TABLE `klaim`
  ADD CONSTRAINT `fk_klaim_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_barang` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_klaim_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `laporan_barang`
--
ALTER TABLE `laporan_barang`
  ADD CONSTRAINT `fk_laporan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `percakapan`
--
ALTER TABLE `percakapan`
  ADD CONSTRAINT `fk_percakapan_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_barang` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_percakapan_user1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_percakapan_user2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  ADD CONSTRAINT `fk_pesan_pengirim` FOREIGN KEY (`pengirim_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pesan_percakapan` FOREIGN KEY (`percakapan_id`) REFERENCES `percakapan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_civitas` FOREIGN KEY (`civitas_id`) REFERENCES `civitas` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `verifikasi_pengguna`
--
ALTER TABLE `verifikasi_pengguna`
  ADD CONSTRAINT `fk_verifikasi_pengguna_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- Data demo laporan tersedia untuk akun pengguna yang tercantum pada dump ini.
INSERT INTO `laporan_barang`
  (`user_id`,`jenis`,`nama_barang`,`kategori`,`deskripsi`,`lokasi`,`tanggal_kejadian`,`status`)
SELECT u.`id`,'temuan','Tumbler Stainless Biru','Elektronik dan gadget',
  'Tumbler stainless warna biru navy dengan tutup hitam dan stiker gunung kecil di bagian bawah. Barang ditemukan dalam keadaan baik.',
  'Gedung Kuliah 2, lantai 1, area tempat duduk','2026-12-15','diterima'
FROM `users` u WHERE u.`email`='penemu@gmail.com' AND u.`role`='pengguna';

INSERT INTO `laporan_barang`
  (`user_id`,`jenis`,`nama_barang`,`kategori`,`deskripsi`,`lokasi`,`tanggal_kejadian`,`status`)
SELECT u.`id`,'temuan','Dompet Cokelat','Dompet dan uang',
  'Dompet lipat berbahan kulit sintetis warna cokelat. Isi dan ciri khusus tidak dicantumkan agar dapat dipakai untuk verifikasi klaim.',
  'Perpustakaan pusat, lantai 2, meja baca dekat jendela','2026-12-14','diterima'
FROM `users` u WHERE u.`email`='pencari@gmail.com' AND u.`role`='pengguna';

INSERT INTO `laporan_barang`
  (`user_id`,`jenis`,`nama_barang`,`kategori`,`deskripsi`,`lokasi`,`tanggal_kejadian`,`status`)
SELECT u.`id`,'temuan','Earbuds Putih','Elektronik dan gadget',
  'Sepasang earbuds putih dalam wadah pengisi daya putih dengan satu goresan tipis pada sisi kanan wadah.',
  'Gedung GIK, lantai 2, dekat ruang diskusi','2026-12-13','diterima'
FROM `users` u WHERE u.`email`='penemu@gmail.com' AND u.`role`='pengguna';

INSERT INTO `percakapan` (`laporan_id`,`user1_id`,`user2_id`)
SELECT r.`id`,LEAST(r.`user_id`,u.`id`),GREATEST(r.`user_id`,u.`id`)
FROM `laporan_barang` r
JOIN `users` u ON u.`email`='pencari@gmail.com' AND u.`role`='pengguna'
WHERE r.`nama_barang`='Tumbler Stainless Biru' AND r.`user_id`<>u.`id`;

INSERT INTO `pesan_chat` (`percakapan_id`,`pengirim_id`,`isi`)
SELECT c.`id`,u.`id`,'Halo, saya ingin memastikan apakah tumbler yang ditemukan memiliki ciri yang cocok dengan barang saya.'
FROM `percakapan` c
JOIN `laporan_barang` r ON r.`id`=c.`laporan_id`
JOIN `users` u ON u.`email`='pencari@gmail.com' AND u.`role`='pengguna'
WHERE r.`nama_barang`='Tumbler Stainless Biru';

INSERT INTO `pesan_chat` (`percakapan_id`,`pengirim_id`,`isi`)
SELECT c.`id`,u.`id`,'Boleh jelaskan satu ciri khusus yang tidak tertulis di deskripsi? Saya akan cocokkan sebelum proses klaim.'
FROM `percakapan` c
JOIN `laporan_barang` r ON r.`id`=c.`laporan_id`
JOIN `users` u ON u.`email`='penemu@gmail.com' AND u.`role`='pengguna'
WHERE r.`nama_barang`='Tumbler Stainless Biru';
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
