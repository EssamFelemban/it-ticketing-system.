-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 03, 2026 at 11:05 AM
-- Server version: 8.0.46
-- PHP Version: 8.2.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `itsm_ticketing`
--

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` bigint UNSIGNED NOT NULL,
  `identifier` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `attempted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `identifier`, `success`, `attempted_at`) VALUES
(1, 'efelemban@ycc.sa', 1, '2026-12-03 05:42:16'),
(2, 'marwan@ycc.sa', 0, '2026-12-03 05:42:43'),
(3, 'marwan@ycc.sa', 1, '2026-12-03 05:42:50'),
(4, 'efelemban@ycc.sa', 1, '2026-12-03 05:49:21'),
(5, 'efelemban@ycc.sa', 1, '2026-12-03 05:54:30'),
(6, 'efelemban@ycc.sa', 1, '2026-12-03 05:56:12'),
(7, 'e2817', 0, '2026-12-03 06:03:22'),
(8, 'efelemban@ycc.sa', 1, '2026-12-03 06:03:30'),
(9, 'e2817', 0, '2026-12-03 06:13:42'),
(10, 'efelemban@ycc.sa', 1, '2026-12-03 06:44:30'),
(11, 'efelemban@ycc.sa', 1, '2026-12-03 06:49:11'),
(12, 'e2817', 0, '2026-12-03 07:11:39'),
(13, 'efelemban@ycc.sa', 1, '2026-12-03 07:11:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_login_identifier` (`identifier`,`attempted_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
