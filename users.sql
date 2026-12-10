-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 03, 2026 at 11:04 AM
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
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('employee','support','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `reset_requested_at` datetime DEFAULT NULL,
  `source` enum('local','fusion') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local',
  `last_synced_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `employee_id`, `department`, `email`, `password_hash`, `role`, `is_active`, `created_at`, `must_change_password`, `reset_requested_at`, `source`, `last_synced_at`) VALUES
(1, 'Essam Felemban', '2817', 'IT', 'efelemban@ycc.sa', '$2y$12$WndJXQmhB7YwcDAwF1w8pOerbBB07ZbnhUAmbqZZ2Mxc5RbXsC5gy', 'admin', 1, '2026-12-01 10:22:20', 0, NULL, 'local', NULL),
(5, 'Jams loe', '2811', 'HR', 'essamfelemban0@gmail.com', '$2y$12$qINlZhbNlbvQE9x5qU21luQhmuL1HuCpPrueQ5t.XAweGsOGe5Bqq', 'employee', 1, '2026-12-01 10:56:04', 0, NULL, 'local', NULL),
(6, 'Rayan Salah', '1080', 'Finance', 'essamfelemboo@gmail.com', '$2y$12$02U73whC6Iiwn7vYLeZz3OevUrmhXeqO083.MUyhmEt0fC973a8Ui', 'employee', 1, '2026-12-01 10:58:29', 0, NULL, 'local', NULL),
(7, 'Marwan Aljohani', '2188', 'IT', 'marwan@ycc.sa', '$2y$12$cWxryJ5MaGztS1zZop6uZeRi4XbGML55Z.66OFGttTZ4mb6bH8T.i', 'support', 1, '2026-12-02 06:44:04', 0, NULL, 'local', NULL),
(8, 'Ahmad Al-nakly', '2185', 'IT', 'amazker@ycc.sa', '$2y$12$1jrw1ZFMWhLsvuZty..KC.Pqk0oTJZdpDR3FPXOqXNiYVTgO5uzCy', 'support', 1, '2026-12-02 06:45:24', 0, NULL, 'local', NULL),
(9, 'Mohammed Yousef', '2182', 'IT', 'mbensaed@ycc.sa', '$2y$12$evy91JcbKJc9GU1.kR5iuex343I9UXmUyXGCBQPB3uh7N6MoLLrNq', 'support', 1, '2026-12-02 06:47:10', 0, NULL, 'local', NULL),
(10, 'Nasir Marnad', '2184', 'IT', 'nasir@ycc.sa', '$2y$12$EZg70DrCZ46.oPYl95PEYOp4hDx1HWUqNBT08l28kU9lKe3fsS4sW', 'admin', 1, '2026-12-02 06:49:22', 0, NULL, 'local', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
