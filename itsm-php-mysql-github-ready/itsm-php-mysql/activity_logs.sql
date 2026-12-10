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
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `ticket_id` bigint UNSIGNED DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `ticket_id`, `actor_id`, `action`, `details`, `created_at`) VALUES
(1, 1, 1, 'Created', 'Priority: medium', '2026-12-01 10:22:59'),
(2, 1, 1, 'Updated', 'Ticket details updated', '2026-12-01 10:54:42'),
(3, 1, 1, 'IT update', 'Status: closed; Assignee: Unassigned', '2026-12-01 10:54:42'),
(4, 2, 5, 'Created', 'Priority: medium', '2026-12-01 10:56:40'),
(5, 1, 1, 'Updated', 'Ticket details updated', '2026-12-01 10:57:39'),
(6, 1, 1, 'IT update', 'Status: resolved; Assignee: Unassigned', '2026-12-01 10:57:39'),
(7, 3, 6, 'Created', 'Priority: medium', '2026-12-01 10:59:43'),
(8, 3, 1, 'Updated', 'Ticket details updated', '2026-12-02 05:13:16'),
(9, 3, 1, 'IT update', 'Status: resolved; Assignee: Unassigned', '2026-12-02 05:13:16'),
(10, 2, 1, 'Updated', 'Ticket details updated', '2026-12-02 05:13:17'),
(11, 2, 1, 'IT update', 'Status: open; Assignee: Unassigned', '2026-12-02 05:13:17'),
(12, 2, 1, 'Updated', 'Ticket details updated', '2026-12-02 05:13:20'),
(13, 2, 1, 'IT update', 'Status: resolved; Assignee: Unassigned', '2026-12-02 05:13:20'),
(14, 3, 1, 'Updated', 'Ticket details updated', '2026-12-02 05:13:49'),
(15, 3, 1, 'IT update', 'Status: resolved; Assignee: 1', '2026-12-02 05:13:49'),
(16, 3, 1, 'Updated', 'Ticket details updated', '2026-12-02 06:00:55'),
(17, 3, 1, 'IT update', 'Status: closed; Assignee: 1', '2026-12-02 06:00:55'),
(18, 3, 1, 'Updated', 'Ticket details updated', '2026-12-02 06:01:15'),
(19, 3, 1, 'IT update', 'Status: open; Assignee: 1', '2026-12-02 06:01:15'),
(20, 4, 6, 'Created', 'Priority: medium', '2026-12-02 06:05:04'),
(21, 5, 5, 'Created', 'Priority: medium', '2026-12-02 06:06:03'),
(22, 5, 10, 'Updated', 'Ticket details updated', '2026-12-02 06:56:03'),
(23, 5, 10, 'IT update', 'Status: open; Assignee: 1', '2026-12-02 06:56:03'),
(24, 4, 10, 'Updated', 'Ticket details updated', '2026-12-02 06:56:18'),
(25, 4, 10, 'IT update', 'Status: open; Assignee: 7', '2026-12-02 06:56:18'),
(26, 3, 10, 'Updated', 'Ticket details updated', '2026-12-02 06:56:32'),
(27, 3, 10, 'IT update', 'Status: open; Assignee: 8', '2026-12-02 06:56:32'),
(28, 2, 10, 'Updated', 'Ticket details updated', '2026-12-02 07:09:41'),
(29, 2, 10, 'IT update', 'Status: closed; Assignee: Unassigned', '2026-12-02 07:09:41'),
(30, 1, 10, 'Updated', 'Ticket details updated', '2026-12-02 07:09:44'),
(31, 1, 10, 'IT update', 'Status: closed; Assignee: Unassigned', '2026-12-02 07:09:44'),
(32, 4, 7, 'Updated', 'Ticket details updated', '2026-12-02 07:11:47'),
(33, 4, 7, 'IT update', 'Status: closed; Assignee: 7', '2026-12-02 07:11:47'),
(34, 4, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:16:47'),
(35, 4, 8, 'IT update', 'Status: closed; Assignee: 7', '2026-12-02 07:16:47'),
(36, 3, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:16:53'),
(37, 3, 8, 'IT update', 'Status: resolved; Assignee: 8', '2026-12-02 07:16:53'),
(38, 4, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:32:51'),
(39, 4, 8, 'IT update', 'Status: closed; Assignee: 7', '2026-12-02 07:32:51'),
(40, 5, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:35:02'),
(41, 5, 8, 'IT update', 'Status: closed; Assignee: 1', '2026-12-02 07:35:02'),
(42, 6, 6, 'Created', 'Priority: medium', '2026-12-02 07:39:58'),
(43, 6, 10, 'Updated', 'Ticket details updated', '2026-12-02 07:40:47'),
(44, 6, 10, 'IT update', 'Status: open; Assignee: 8', '2026-12-02 07:40:47'),
(45, 6, 10, 'Updated', 'Ticket details updated', '2026-12-02 07:43:16'),
(46, 6, 10, 'IT update', 'Status: open; Assignee: 8', '2026-12-02 07:43:16'),
(47, 3, 10, 'Updated', 'Ticket details updated', '2026-12-02 07:45:09'),
(48, 3, 10, 'IT update', 'Status: closed; Assignee: 8', '2026-12-02 07:45:09'),
(49, 6, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:55:52'),
(50, 6, 8, 'IT update', 'Status: resolved; Assignee: 8', '2026-12-02 07:55:52'),
(51, 6, 8, 'Updated', 'Ticket details updated', '2026-12-02 07:56:01'),
(52, 6, 8, 'IT update', 'Status: closed; Assignee: 8', '2026-12-02 07:56:01'),
(53, 7, 7, 'Created', 'Priority: medium', '2026-12-02 10:55:48'),
(54, 7, 8, 'IT update', 'Status: open; Assignee: 8', '2026-12-02 11:07:03'),
(55, 7, 8, 'Updated', 'Ticket details updated', '2026-12-02 11:07:30'),
(56, 7, 8, 'IT update', 'Status: resolved; Assignee: 8', '2026-12-02 11:07:30'),
(57, 7, 8, 'Updated', 'Ticket details updated', '2026-12-02 11:07:34'),
(58, 7, 8, 'IT update', 'Status: closed; Assignee: 8', '2026-12-02 11:07:34'),
(59, 7, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:15:44'),
(60, 7, 1, 'IT update', 'Status: open; Assignee: 8', '2026-12-02 11:15:44'),
(61, 7, 1, 'IT update', 'Status: open; Assignee: 9', '2026-12-02 11:15:51'),
(62, 7, 9, 'Updated', 'Ticket details updated', '2026-12-02 11:16:24'),
(63, 7, 9, 'IT update', 'Status: resolved; Assignee: 9', '2026-12-02 11:16:24'),
(64, 8, 6, 'Created', 'Priority: medium', '2026-12-02 11:34:51'),
(65, 8, 1, 'IT update', 'Status: open; Assignee: 1', '2026-12-02 11:35:17'),
(66, 8, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:36:01'),
(67, 8, 1, 'IT update', 'Status: resolved; Assignee: 1', '2026-12-02 11:36:01'),
(68, 8, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:36:31'),
(69, 8, 1, 'IT update', 'Status: closed; Assignee: 1', '2026-12-02 11:36:31'),
(70, 7, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:36:36'),
(71, 7, 1, 'IT update', 'Status: closed; Assignee: 9', '2026-12-02 11:36:36'),
(72, 9, 7, 'Created', 'Priority: medium', '2026-12-02 11:53:31'),
(73, 9, 7, 'IT update', 'Status: open; Assignee: 7', '2026-12-02 11:53:52'),
(74, 7, 9, 'Updated', 'Ticket details updated', '2026-12-02 11:55:09'),
(75, 7, 9, 'IT update', 'Status: closed; Assignee: 9', '2026-12-02 11:55:09'),
(76, 7, 9, 'Updated', 'Ticket details updated', '2026-12-02 11:55:13'),
(77, 7, 9, 'IT update', 'Status: closed; Assignee: 9', '2026-12-02 11:55:13'),
(78, 9, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:56:39'),
(79, 9, 1, 'IT update', 'Status: resolved; Assignee: 7', '2026-12-02 11:56:39'),
(80, 9, 1, 'Updated', 'Ticket details updated', '2026-12-02 11:56:42'),
(81, 9, 1, 'IT update', 'Status: closed; Assignee: 7', '2026-12-02 11:56:42'),
(82, 10, 6, 'Created', 'Priority: medium', '2026-12-02 12:16:49'),
(83, 10, 7, 'IT update', 'Status: open; Assignee: 7', '2026-12-02 12:17:29'),
(84, 10, 7, 'Updated', 'Ticket details updated', '2026-12-02 12:18:29'),
(85, 10, 7, 'IT update', 'Status: resolved; Assignee: 7', '2026-12-02 12:18:29'),
(86, 10, 7, 'Comment', 'The network Issues Resolved to the end-user', '2026-12-02 12:18:29'),
(87, 10, 1, 'Updated', 'Ticket details updated', '2026-12-02 12:26:02'),
(88, 10, 1, 'IT update', 'Status: closed; Assignee: 7', '2026-12-02 12:26:02'),
(89, 10, 10, 'Updated', 'Ticket details updated', '2026-12-02 12:34:26'),
(90, 10, 10, 'IT update', 'Status: open; Assignee: 1', '2026-12-02 12:34:26'),
(91, 10, 10, 'IT update', 'Status: open; Assignee: 9', '2026-12-02 12:34:37'),
(92, 8, 10, 'Updated', 'Ticket details updated', '2026-12-02 12:36:05'),
(93, 8, 10, 'IT update', 'Status: open; Assignee: 7', '2026-12-02 12:36:05'),
(94, 8, 7, 'Updated', 'Ticket details updated', '2026-12-02 12:36:42'),
(95, 8, 7, 'IT update', 'Status: resolved; Assignee: 7', '2026-12-02 12:36:42'),
(96, 8, 7, 'Comment', 'Resloved', '2026-12-02 12:36:42'),
(97, 10, 1, 'Updated', 'Ticket details updated', '2026-12-02 12:42:56'),
(98, 10, 1, 'IT update', 'Status: resolved; Assignee: 9', '2026-12-02 12:42:56'),
(99, 11, 6, 'Created', 'Priority: medium', '2026-12-02 12:46:26'),
(100, 11, 10, 'Updated', 'Ticket details updated', '2026-12-02 12:47:43'),
(101, 11, 10, 'IT update', 'Status: open; Assignee: 9', '2026-12-02 12:47:43'),
(102, 11, 9, 'Updated', 'Ticket details updated', '2026-12-02 12:49:16'),
(103, 11, 9, 'IT update', 'Status: resolved; Assignee: 9', '2026-12-02 12:49:16'),
(104, 11, 9, 'Comment', 'rpohgpothj', '2026-12-02 12:49:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_activity_ticket` (`ticket_id`),
  ADD KEY `fk_activity_actor` (`actor_id`),
  ADD KEY `idx_activity_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_activity_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
