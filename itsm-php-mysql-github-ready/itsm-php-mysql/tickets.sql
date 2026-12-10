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
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` bigint UNSIGNED NOT NULL,
  `ticket_number` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_id` bigint UNSIGNED NOT NULL,
  `subject` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','in-progress','pending','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `request_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Incident',
  `category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Other',
  `assignee_id` bigint UNSIGNED DEFAULT NULL,
  `assignment_group` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sla_due` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `ticket_number`, `requester_id`, `subject`, `description`, `priority`, `status`, `request_type`, `category`, `assignee_id`, `assignment_group`, `sla_due`, `created_at`, `updated_at`) VALUES
(1, 'INC-120579105', 1, 'Computer Issue', 'Computer Issue', 'medium', 'closed', 'Incident', 'Hardware', NULL, 'Applications / ERP', '2026-12-02 10:22:59', '2026-12-01 10:22:59', '2026-12-02 07:09:44'),
(2, 'INC-122600966', 5, 'Computer Issue', 'My computer is not working', 'medium', 'closed', 'Incident', 'Hardware', NULL, 'Applications / ERP', '2026-12-02 10:56:40', '2026-12-01 10:56:40', '2026-12-02 07:09:41'),
(3, 'INC-122783883', 6, 'My laptop needs to be replaced', 'Please Can you check my laptop', 'medium', 'closed', 'Incident', 'Hardware', 8, 'Service Desk', '2026-12-02 10:59:43', '2026-12-01 10:59:43', '2026-12-02 07:45:09'),
(4, 'INC-191504937', 6, 'I need support on ZATCA', 'I need support on ZATCA', 'medium', 'closed', 'Incident', 'Hardware', 7, 'Service Desk', '2026-12-03 06:05:04', '2026-12-02 06:05:04', '2026-12-02 07:16:47'),
(5, 'INC-191563594', 5, 'I need support on HCM', 'I need support on HCM', 'medium', 'closed', 'Service Request', 'Software', 1, 'Applications / ERP', '2026-12-03 06:06:03', '2026-12-02 06:06:03', '2026-12-02 07:35:02'),
(6, 'INC-197198496', 6, 'My Computer need Workstation Re-image', 'My Computer need Workstation Re-image', 'medium', 'closed', 'Incident', 'Software', 8, 'Service Desk', '2026-12-03 07:39:58', '2026-12-02 07:39:58', '2026-12-02 07:56:01'),
(7, 'INC-208948363', 7, 'PC 10.200.2.2 need to fix', 'PC 10.200.2.2 need to fix', 'medium', 'closed', 'Incident', 'Hardware', 9, 'Applications / ERP', '2026-12-03 10:55:48', '2026-12-02 10:55:48', '2026-12-02 11:55:13'),
(8, 'INC-211291480', 6, 'My Computer need Workstation Re-image', 'My Computer need Workstation Re-image', 'medium', 'resolved', 'Incident', 'Hardware', 7, 'Applications / ERP', '2026-12-03 11:34:51', '2026-12-02 11:34:51', '2026-12-02 12:36:42'),
(9, 'INC-212411571', 7, 'PC 10.200.2.3 need to fix', 'Resolved The Computer issue', 'medium', 'closed', 'Incident', 'Hardware', 7, 'Applications / ERP', '2026-12-03 11:53:31', '2026-12-02 11:53:31', '2026-12-02 11:56:42'),
(10, 'INC-213809656', 6, 'I have Network issue', 'I have Network issue', 'medium', 'resolved', 'Incident', 'Network', 9, 'Applications / ERP', '2026-12-03 12:16:49', '2026-12-02 12:16:49', '2026-12-02 12:42:56'),
(11, 'INC-215586294', 6, 'I have Network issue', 'I have Network issue', 'medium', 'resolved', 'Incident', 'Network', 9, 'Infrastructure & Network', '2026-12-03 12:46:26', '2026-12-02 12:46:26', '2026-12-02 12:49:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `fk_ticket_assignee` (`assignee_id`),
  ADD KEY `idx_ticket_requester` (`requester_id`),
  ADD KEY `idx_ticket_status` (`status`),
  ADD KEY `idx_ticket_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_ticket_assignee` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ticket_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
