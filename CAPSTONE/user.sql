-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 23, 2026 at 01:40 PM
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
-- Database: `user`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_residents`
-- (See below for the actual view)
--
CREATE TABLE `active_residents` (
`resident_id` int(11)
,`household_id` int(11)
,`profile_photo` varchar(255)
,`voters` enum('Yes','No')
,`gender` enum('Male','Female')
,`dob` date
,`birthplace` varchar(100)
,`pwd` enum('Yes','No')
,`single_parent` enum('Yes','No')
,`first_name` varchar(50)
,`middle_name` varchar(50)
,`last_name` varchar(50)
,`suffix` varchar(10)
,`civil_status` enum('Single','Married','Widowed','Separated')
,`religion` varchar(50)
,`nationality` varchar(50)
,`house_number` varchar(20)
,`street` varchar(100)
,`address` varchar(255)
,`municipality` varchar(100)
,`zip` varchar(10)
,`barangay` varchar(100)
,`purok` varchar(50)
,`contact_number` varchar(15)
,`email` varchar(100)
,`father_name` varchar(100)
,`mother_name` varchar(100)
,`guardian_name` varchar(100)
,`guardian_contact` varchar(15)
,`created_at` timestamp
,`updated_at` timestamp
,`archived_at` datetime
,`archived_by` varchar(100)
);

-- --------------------------------------------------------

--
-- Table structure for table `active_sessions`
--

CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` datetime DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `module` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `record_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `username`, `action`, `module`, `details`, `ip_address`, `user_agent`, `created_at`, `record_id`) VALUES
(69, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 00:05:37', NULL),
(70, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 00:12:14', NULL),
(71, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 00:30:50', NULL),
(72, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 00:57:03', NULL),
(73, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 04:54:28', NULL),
(74, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 04:54:29', NULL),
(75, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 04:54:30', NULL),
(76, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 04:54:31', NULL),
(77, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 05:15:28', NULL),
(78, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 05:15:29', NULL),
(79, 'Clark', 'UPDATE', 'Profile', 'Updated profile picture', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 05:31:26', NULL),
(80, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 06:04:47', NULL),
(81, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 06:04:47', NULL),
(82, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:24', NULL),
(83, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:24', NULL),
(84, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:24', NULL),
(85, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:24', NULL),
(86, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:25', NULL),
(87, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:25', NULL),
(88, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:26', NULL),
(89, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:26', NULL),
(90, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:32', NULL),
(91, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:32', NULL),
(92, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:32', NULL),
(93, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:47:32', NULL),
(94, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:48:31', NULL),
(95, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:48:31', NULL),
(96, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:48:38', NULL),
(97, 'Clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', '2025-09-26 07:48:38', NULL),
(98, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 01:43:35', NULL),
(99, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 01:43:38', NULL),
(100, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 01:48:11', NULL),
(101, 'clark', 'CREATE', 'Resident', 'Added new resident: Carl Jones Lagarf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 01:54:22', 6),
(102, 'clark', 'ARCHIVE', 'Resident', 'Archived resident: Javan Juario Juario', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 02:14:44', 1),
(103, 'clark', 'CREATE', 'Resident', 'Added new resident: Jezrel Nobleza Nobleza', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 02:23:31', 7),
(104, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 02:52:07', NULL),
(105, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:22:44', NULL),
(106, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:23:04', NULL),
(107, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:23:19', NULL),
(108, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:23:20', NULL),
(109, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:23:28', NULL),
(110, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:23:34', NULL),
(111, 'clark', 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', '2025-10-19 20:26:05', NULL),
(112, 'clark', 'DELETE_BACKUP', 'Backup & Restore', 'Deleted backup file: backup_2025-10-19_22-23-43.sql', '::1', NULL, '2025-10-19 20:26:20', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `archived`
--

CREATE TABLE `archived` (
  `archived` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `archived_residents`
-- (See below for the actual view)
--
CREATE TABLE `archived_residents` (
`resident_id` int(11)
,`household_id` int(11)
,`profile_photo` varchar(255)
,`voters` enum('Yes','No')
,`gender` enum('Male','Female')
,`dob` date
,`birthplace` varchar(100)
,`pwd` enum('Yes','No')
,`single_parent` enum('Yes','No')
,`first_name` varchar(50)
,`middle_name` varchar(50)
,`last_name` varchar(50)
,`suffix` varchar(10)
,`civil_status` enum('Single','Married','Widowed','Separated')
,`religion` varchar(50)
,`nationality` varchar(50)
,`house_number` varchar(20)
,`street` varchar(100)
,`address` varchar(255)
,`municipality` varchar(100)
,`zip` varchar(10)
,`barangay` varchar(100)
,`purok` varchar(50)
,`contact_number` varchar(15)
,`email` varchar(100)
,`father_name` varchar(100)
,`mother_name` varchar(100)
,`guardian_name` varchar(100)
,`guardian_contact` varchar(15)
,`created_at` timestamp
,`updated_at` timestamp
,`archived_at` datetime
,`archived_by` varchar(100)
,`days_archived` int(7)
);

-- --------------------------------------------------------

--
-- Table structure for table `barangay_officials`
--

CREATE TABLE `barangay_officials` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(50) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `term_start` date NOT NULL,
  `term_end` date NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangay_officials`
--

INSERT INTO `barangay_officials` (`id`, `name`, `position`, `contact_number`, `email`, `address`, `term_start`, `term_end`, `status`, `photo`, `created_at`, `updated_at`, `archived_at`, `archived_by`, `is_archived`) VALUES
(2, 'test', 'Barangay Tanod', '09123456789', 'test@gmail.com', 'testasaasdas', '2025-09-26', '2027-11-26', 'Active', NULL, '2025-09-26 00:11:19', '2026-01-14 14:47:52', NULL, NULL, 1),
(3, 'joshua cuizon', 'Barangay Captain', '09056649281', 'cuizonjoshua@gmail.com', 'sibonga', '2025-03-31', '2026-05-21', 'Active', NULL, '2026-01-14 14:26:08', '2026-01-14 14:26:08', NULL, NULL, 0),
(4, 'claiden montoya', 'SK Chairman', '09056649281', 'claidenmontoya@gmail.com', 'carcar', '2024-04-01', '2026-03-01', 'Active', NULL, '2026-01-14 14:27:27', '2026-01-14 14:27:27', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `barangay_settings`
--

CREATE TABLE `barangay_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `barangay_name` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `region` varchar(100) NOT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email_address` varchar(100) DEFAULT NULL,
  `barangay_logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangay_settings`
--

INSERT INTO `barangay_settings` (`id`, `barangay_name`, `municipality`, `province`, `region`, `zip_code`, `contact_number`, `email_address`, `barangay_logo`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Barangay Sabang', 'Sibonga', 'Cebu', 'Central Visayas (Region VII)', '6329', '(038) 123-4567', 'barangaysabang@gmail.com', '', 'Barangay Sabang is a progressive rural barangay located in the municipality of Sibonga, Cebu. Known for its peaceful community and dedicated public service.', '2025-09-25 23:41:38', '2026-01-14 14:46:20');

-- --------------------------------------------------------

--
-- Table structure for table `blotter_records`
--

CREATE TABLE `blotter_records` (
  `id` int(11) NOT NULL,
  `case_number` varchar(20) NOT NULL,
  `incident_type` varchar(50) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `incident_location` varchar(255) NOT NULL,
  `complainant_name` varchar(100) NOT NULL,
  `complainant_contact` varchar(15) DEFAULT NULL,
  `complainant_address` text DEFAULT NULL,
  `respondent_name` varchar(100) NOT NULL,
  `respondent_contact` varchar(15) DEFAULT NULL,
  `respondent_address` text DEFAULT NULL,
  `incident_details` text NOT NULL,
  `witness_names` text DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `status` enum('Pending','Under Investigation','Resolved','Dismissed') NOT NULL DEFAULT 'Pending',
  `reported_by` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blotter_records`
--

INSERT INTO `blotter_records` (`id`, `case_number`, `incident_type`, `incident_date`, `incident_time`, `incident_location`, `complainant_name`, `complainant_contact`, `complainant_address`, `respondent_name`, `respondent_contact`, `respondent_address`, `incident_details`, `witness_names`, `action_taken`, `status`, `reported_by`, `created_at`, `updated_at`, `archived_at`, `archived_by`) VALUES
(1, 'BLT-2025-5738', 'Physical Assault', '2025-09-25', '20:11:00', 'asdasddas', 'asasd', '12123123', 'asdasas', 'asdasdas', 'adasda', 'asdasdasd', 'asdasd', 'asasdas', 'adasdasd', 'Resolved', 'clark', '2025-09-26 00:12:01', '2025-09-26 00:56:57', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `certificate_activity_log`
--

CREATE TABLE `certificate_activity_log` (
  `id` int(11) NOT NULL,
  `certificate_request_id` int(11) NOT NULL,
  `action` enum('created','approved','rejected','deleted','updated') NOT NULL,
  `performed_by` varchar(100) NOT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `details` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `certificate_requests`
--

CREATE TABLE `certificate_requests` (
  `id` int(11) NOT NULL,
  `request_type` enum('Barangay Clearance','Certificate of Residency','Certificate of Indigency','Business Permit Clearance','Certificate of Good Moral','Certificate of Employment') NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `resident_name` varchar(255) NOT NULL,
  `purpose` text NOT NULL,
  `requested_by` varchar(100) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `processed_by` varchar(100) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `admin_remarks` text DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT 0.00,
  `or_number` varchar(50) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificate_requests`
--

INSERT INTO `certificate_requests` (`id`, `request_type`, `resident_id`, `resident_name`, `purpose`, `requested_by`, `requested_at`, `status`, `processed_by`, `processed_at`, `admin_remarks`, `amount`, `or_number`, `archived_at`, `archived_by`, `created_at`, `updated_at`) VALUES
(2, 'Certificate of Residency', NULL, 'Test test', 'asdas', 'dave', '2025-09-26 00:13:04', 'approved', 'clark', '2025-09-26 00:13:35', 'asasddsad', 1000.00, '123455', NULL, NULL, '2025-10-19 10:42:10', '2025-10-19 10:42:10'),
(4, 'Barangay Clearance', 8, 'joshua qwewqe', 'dsda', 'johncel', '2026-01-22 13:11:08', 'approved', 'joshua', '2026-01-22 13:11:37', '', 100.00, '43444', NULL, NULL, '2026-01-22 21:11:08', '2026-01-22 21:11:37');

-- --------------------------------------------------------

--
-- Table structure for table `failed_login_attempts`
--

CREATE TABLE `failed_login_attempts` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `households`
--

CREATE TABLE `households` (
  `household_id` int(11) NOT NULL,
  `household_head_id` int(11) DEFAULT NULL,
  `household_number` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT 'Abugon',
  `municipality` varchar(100) NOT NULL,
  `zip` varchar(10) DEFAULT NULL,
  `house_type` enum('Owned','Rented','Shared','Government Housing') DEFAULT 'Owned',
  `electricity` enum('Yes','No') DEFAULT 'Yes',
  `water_source` enum('LWUA','Deep Well','Artesian Well','Spring','Other') DEFAULT 'LWUA',
  `toilet_facility` enum('Water Sealed','Pit Latrine','None') DEFAULT 'Water Sealed',
  `garbage_disposal` enum('Collected','Burned','Buried','Thrown Away') DEFAULT 'Collected',
  `total_members` int(11) DEFAULT 0,
  `monthly_income` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `households`
--

INSERT INTO `households` (`household_id`, `household_head_id`, `household_number`, `address`, `purok`, `barangay`, `municipality`, `zip`, `house_type`, `electricity`, `water_source`, `toilet_facility`, `garbage_disposal`, `total_members`, `monthly_income`, `status`, `created_at`, `updated_at`, `archived_at`, `archived_by`) VALUES
(1, 1, 'HH-001', 'abugon', 'abugon', 'Abugon', 'sibonga', '6020', 'Owned', 'Yes', 'Deep Well', 'Water Sealed', 'Collected', 0, 20.00, 'active', '2025-09-25 22:46:28', '2026-01-16 12:38:29', '2026-01-16 20:38:29', 'joshua'),
(2, NULL, 'HH-002', 'test', 'test', 'Abugon', 'sibonga', '6020', 'Owned', 'Yes', 'Deep Well', 'Water Sealed', 'Collected', 0, 500.00, 'active', '2025-09-26 00:10:19', '2025-09-26 00:10:19', NULL, NULL),
(3, NULL, 'HH-003', 'brgy abugon', 'asasd', 'Abugon', 'sibonga', '6020', 'Owned', 'Yes', 'Spring', 'Water Sealed', 'Collected', 0, 500.00, 'active', '2025-09-26 00:56:20', '2025-09-26 00:56:20', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `attempt_time` datetime NOT NULL,
  `block_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `username`, `attempt_time`, `block_until`) VALUES
(1, '12324', '2025-09-15 15:54:40', NULL),
(2, '12324', '2025-09-15 15:54:44', NULL),
(3, '12324', '2025-09-15 15:54:48', NULL),
(4, '12324', '2025-09-15 15:54:48', '2025-09-15 09:59:48'),
(5, '12324', '2025-09-15 17:10:16', NULL),
(6, '12324', '2025-09-15 17:10:16', NULL),
(7, '12324', '2025-09-15 17:39:00', NULL),
(8, '12324', '2025-09-15 17:39:05', NULL),
(9, '12324', '2025-09-15 17:39:08', NULL),
(10, '12324', '2025-09-15 17:39:08', '2025-09-15 11:44:08'),
(11, '12324', '2025-09-15 17:39:16', NULL),
(12, '12324', '2025-09-15 17:39:16', '2025-09-15 11:44:16'),
(13, '12324', '2025-09-15 17:41:03', NULL),
(14, '12324', '2025-09-15 17:41:03', '2025-09-15 11:46:03'),
(15, '12324', '2025-09-15 17:44:06', NULL),
(16, '12324', '2025-09-15 17:44:06', '2025-09-15 11:49:06'),
(17, '12324', '2025-09-15 17:44:11', NULL),
(18, '12324', '2025-09-15 17:44:11', '2025-09-15 11:49:11'),
(19, '12324', '2025-09-15 17:44:15', NULL),
(20, '12324', '2025-09-15 17:44:15', '2025-09-15 11:49:15'),
(22, '12324', '2025-09-15 17:47:41', NULL),
(23, '12324', '2025-09-15 17:47:41', '2025-09-15 11:52:41'),
(24, '3243', '2025-09-15 17:51:53', NULL),
(25, '1234', '2025-09-15 17:52:06', NULL),
(26, '12324', '2025-09-15 17:52:50', NULL),
(27, '12324', '2025-09-15 17:52:50', '2025-09-15 11:57:50'),
(28, '12324', '2025-09-15 17:52:55', NULL),
(29, '12324', '2025-09-15 17:52:55', '2025-09-15 11:57:55'),
(30, '12324', '2025-09-15 17:53:13', NULL),
(31, '12324', '2025-09-15 17:53:13', '2025-09-15 11:58:13'),
(32, '12324', '2025-09-16 21:00:20', NULL),
(33, '12324', '2025-09-16 21:10:09', NULL),
(34, '12324', '2025-09-16 21:10:46', NULL),
(35, '12324', '2025-09-16 21:10:46', '2025-09-16 15:15:46'),
(36, '12324', '2025-09-16 21:10:55', NULL),
(37, '12324', '2025-09-16 21:10:55', '2025-09-16 15:15:55'),
(38, '12324', '2025-09-16 21:11:01', NULL),
(39, '12324', '2025-09-16 21:11:01', '2025-09-16 15:16:01'),
(40, '12324', '2025-09-16 21:11:10', NULL),
(41, '12324', '2025-09-16 21:11:10', '2025-09-16 15:16:10'),
(42, '12324', '2025-09-16 21:12:05', NULL),
(43, '12324', '2025-09-16 21:12:05', '2025-09-16 15:17:05'),
(44, '12324', '2025-09-16 21:12:09', NULL),
(45, '12324', '2025-09-16 21:12:09', '2025-09-16 15:17:09'),
(46, '12324', '2025-09-16 21:12:16', NULL),
(47, '12324', '2025-09-16 21:12:16', '2025-09-16 15:17:16'),
(48, '12324', '2025-09-16 21:13:14', NULL),
(49, '12324', '2025-09-16 21:13:14', '2025-09-16 15:18:14'),
(50, '12324', '2025-09-18 16:40:23', NULL),
(51, '12324', '2025-09-18 19:42:12', NULL),
(52, '12324', '2025-09-18 19:42:17', NULL),
(53, '12324', '2025-09-18 19:42:20', NULL),
(54, '12324', '2025-09-18 19:42:20', '2025-09-18 13:47:20'),
(55, '12324', '2025-09-18 19:50:40', NULL),
(56, '12324', '2025-09-18 19:50:40', '2025-09-18 13:55:40'),
(57, '12324', '2025-09-18 19:50:48', NULL),
(58, '12324', '2025-09-18 19:50:48', '2025-09-18 13:55:48'),
(62, 'admin123', '2025-09-21 19:22:25', NULL),
(67, 'admin123', '2025-09-23 21:17:05', NULL),
(68, 'admin123', '2025-09-25 14:13:04', NULL),
(69, 'admin', '2025-09-26 07:01:21', NULL),
(70, 'asdasd', '2025-09-26 08:25:42', NULL),
(71, 'asdads', '2025-09-26 08:25:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_lock`
--

CREATE TABLE `login_lock` (
  `id` int(11) NOT NULL DEFAULT 1,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_lock`
--

INSERT INTO `login_lock` (`id`, `failed_attempts`, `lockout_time`) VALUES
(1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `status` enum('failed','success') NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `username`, `role`, `status`, `timestamp`) VALUES
(1, 'clark', 'admin', 'success', '2025-09-25 22:39:02'),
(2, 'woodrow', 'admin', 'success', '2025-09-25 22:39:34'),
(3, 'dave', 'staff', 'success', '2025-09-25 23:01:06'),
(4, 'admin', 'admin', 'failed', '2025-09-25 23:01:21'),
(5, 'clark', 'admin', 'success', '2025-09-25 23:01:34'),
(6, 'dave', 'staff', 'success', '2025-09-25 23:13:27'),
(7, 'clark', 'admin', 'success', '2025-09-25 23:13:51'),
(8, 'clark', 'admin', 'success', '2025-09-25 23:21:14'),
(9, 'dave', 'staff', 'success', '2025-09-25 23:34:59'),
(10, 'clark', 'admin', 'success', '2025-09-25 23:35:37'),
(11, 'dave', 'staff', 'success', '2025-09-25 23:52:58'),
(12, 'clark', 'admin', 'success', '2025-09-25 23:53:12'),
(13, 'clark', 'admin', 'success', '2025-09-26 00:08:38'),
(14, 'dave', 'staff', 'success', '2025-09-26 00:12:40'),
(15, 'clark', 'admin', 'success', '2025-09-26 00:13:28'),
(16, 'clark', 'admin', 'success', '2025-09-26 00:18:01'),
(17, 'Clark', 'admin', 'success', '2025-09-26 00:25:32'),
(18, 'asdasd', 'admin', 'failed', '2025-09-26 00:25:42'),
(19, 'asdads', 'admin', 'failed', '2025-09-26 00:25:47'),
(20, 'Clark', 'admin', 'success', '2025-09-26 00:25:55'),
(21, 'Clark', 'admin', 'success', '2025-09-26 00:29:50'),
(22, 'clark', 'admin', 'success', '2025-09-26 00:54:48'),
(23, 'Clark', 'admin', 'success', '2025-09-26 00:57:50'),
(24, 'clark', 'admin', 'success', '2025-09-26 04:07:14'),
(25, 'Clark', 'admin', 'success', '2025-09-26 04:08:47'),
(26, 'Clark', 'admin', 'success', '2025-09-26 04:15:24'),
(27, 'Clark', 'admin', 'success', '2025-09-26 04:21:59'),
(28, 'Clark', 'admin', 'success', '2025-09-26 04:22:32'),
(29, 'dave', 'staff', 'success', '2025-09-26 04:44:50'),
(30, 'Clark', 'admin', 'success', '2025-09-26 04:45:06'),
(31, 'dave', 'staff', 'success', '2025-09-26 04:52:12'),
(32, 'clark', 'admin', 'success', '2025-09-26 04:52:43'),
(33, 'Clark', 'admin', 'success', '2025-09-26 04:55:03'),
(34, 'Clark', 'admin', 'success', '2025-09-26 05:02:53'),
(35, 'dave', 'staff', 'success', '2025-09-26 05:43:27'),
(36, 'clark', 'admin', 'success', '2025-09-26 05:44:27'),
(37, 'dave', 'staff', 'failed', '2025-09-26 06:16:58'),
(38, 'dave', 'staff', 'success', '2025-09-26 06:17:08'),
(39, 'clark', 'admin', 'success', '2025-09-26 06:17:33'),
(40, 'clark', 'admin', 'success', '2025-09-26 06:51:21'),
(41, 'Clark', 'admin', 'success', '2025-09-26 07:16:58'),
(42, 'clark', 'admin', 'success', '2025-09-26 08:32:46'),
(43, 'root', 'admin', 'success', '2025-09-26 08:37:58'),
(44, 'Clark', 'admin', 'success', '2025-09-26 08:38:19'),
(45, 'clark', 'admin', 'success', '2025-10-19 01:27:25'),
(46, 'dave', 'staff', 'success', '2025-10-19 02:23:55'),
(47, 'clark', 'admin', 'success', '2025-10-19 02:24:14'),
(48, 'clark', 'admin', 'success', '2025-10-19 20:22:01'),
(49, 'clark', 'admin', 'success', '2025-10-19 20:25:29'),
(50, 'jess', 'admin', 'success', '2026-01-14 12:58:47'),
(51, 'joshua', 'admin', 'success', '2026-01-14 13:00:22'),
(52, 'joshua', 'admin', 'success', '2026-01-14 13:48:28'),
(53, 'joshua', 'admin', 'success', '2026-01-14 14:05:53'),
(54, 'staff', 'staff', 'success', '2026-01-14 14:44:56'),
(55, 'joshua', 'admin', 'success', '2026-01-14 14:46:51'),
(56, 'joshua', 'admin', 'success', '2026-01-15 11:52:43'),
(57, 'joshua', 'admin', 'success', '2026-01-15 12:00:10'),
(58, 'joshua', 'admin', 'success', '2026-01-15 13:10:12'),
(59, 'joshua', 'admin', 'success', '2026-01-16 12:37:36'),
(60, 'joshua', 'admin', 'success', '2026-01-16 13:20:30'),
(61, 'staff', 'admin', 'failed', '2026-01-16 13:32:30'),
(62, 'joshua', 'admin', 'success', '2026-01-16 13:33:13'),
(63, 'staff', 'staff', 'success', '2026-01-16 13:42:07'),
(64, 'joshua', 'admin', 'success', '2026-01-17 01:00:49'),
(65, 'joshua', 'admin', 'success', '2026-01-17 01:40:29'),
(66, 'staff', 'staff', 'success', '2026-01-17 01:48:12'),
(67, 'joshua', 'admin', 'success', '2026-01-18 12:43:56'),
(68, 'staff', 'admin', 'failed', '2026-01-18 12:45:02'),
(69, 'staff', 'staff', 'success', '2026-01-18 12:45:12'),
(70, 'joshua', 'admin', 'success', '2026-01-21 01:07:18'),
(71, 'joshua', 'admin', 'success', '2026-01-21 02:19:25'),
(72, 'joshua', 'admin', 'success', '2026-01-21 02:21:02'),
(73, 'joshua', 'admin', 'success', '2026-01-21 02:49:07'),
(74, 'joshua', 'admin', 'success', '2026-01-21 07:22:28'),
(75, 'joshua', 'admin', 'success', '2026-01-21 07:26:39'),
(76, 'staff', 'staff', 'success', '2026-01-21 07:26:53'),
(77, 'joshua', 'admin', 'success', '2026-01-21 07:40:36'),
(78, 'joshua', 'admin', 'success', '2026-01-21 07:44:29'),
(79, 'joshua', 'admin', 'success', '2026-01-21 07:50:51'),
(80, 'staff', 'staff', 'success', '2026-01-21 07:51:07'),
(81, 'joshua', 'admin', 'success', '2026-01-21 07:53:02'),
(82, 'joshua', 'admin', 'success', '2026-01-21 07:58:47'),
(83, 'joshua', 'admin', 'success', '2026-01-21 13:27:08'),
(84, 'joshua', 'admin', 'success', '2026-01-21 13:44:28'),
(85, 'jay', 'admin', 'failed', '2026-01-21 13:45:23'),
(86, 'jay', 'staff', 'failed', '2026-01-21 13:45:36'),
(87, 'joshua', 'admin', 'success', '2026-01-21 13:47:45'),
(88, 'jay', 'staff', 'success', '2026-01-21 13:50:39'),
(89, 'joshua', 'admin', 'success', '2026-01-21 13:51:02'),
(90, 'joshua', 'admin', 'success', '2026-01-21 14:05:08'),
(91, 'joshua', 'admin', 'success', '2026-01-22 00:58:51'),
(92, 'joshua', 'admin', 'success', '2026-01-22 12:47:39'),
(93, 'johncel', 'admin', 'failed', '2026-01-22 13:06:06'),
(94, 'joshua', 'admin', 'success', '2026-01-22 13:06:26'),
(95, 'johncel', 'staff', 'success', '2026-01-22 13:10:06'),
(96, 'joshua', 'admin', 'success', '2026-01-22 13:11:21'),
(97, 'johncel', 'staff', 'success', '2026-01-22 13:11:49'),
(98, 'joshua', 'admin', 'success', '2026-01-22 13:52:16'),
(99, 'joshua', 'admin', 'success', '2026-01-23 12:34:12');

-- --------------------------------------------------------

--
-- Table structure for table `residents`
--

CREATE TABLE `residents` (
  `resident_id` int(11) NOT NULL,
  `household_id` int(11) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `voters` enum('Yes','No') NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `dob` date NOT NULL,
  `birthplace` varchar(100) NOT NULL,
  `pwd` enum('Yes','No') NOT NULL,
  `single_parent` enum('Yes','No') NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') NOT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `house_number` varchar(20) DEFAULT NULL,
  `street` varchar(100) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `zip` varchar(10) DEFAULT NULL,
  `barangay` varchar(100) NOT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_contact` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `income` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `residents`
--

INSERT INTO `residents` (`resident_id`, `household_id`, `profile_photo`, `voters`, `gender`, `dob`, `birthplace`, `pwd`, `single_parent`, `first_name`, `middle_name`, `last_name`, `suffix`, `civil_status`, `religion`, `nationality`, `house_number`, `street`, `address`, `municipality`, `zip`, `barangay`, `purok`, `contact_number`, `email`, `father_name`, `mother_name`, `guardian_name`, `guardian_contact`, `created_at`, `updated_at`, `archived_at`, `archived_by`, `income`) VALUES
(1, NULL, NULL, 'Yes', 'Male', '2025-09-26', 'carcar', 'No', 'No', 'Javan', 'Juario', 'Juario', 'jr', 'Single', 'catholic', 'Filipino', '123', 'test', 'test', 'test', '6019', 'Abugon', 'abugon', 'test', 'test@gmail.com', 'test', 'test', 'test', 'test', '2025-09-25 22:36:28', '2026-01-16 12:38:29', '2025-10-19 10:14:44', 'clark', NULL),
(6, NULL, NULL, 'Yes', 'Male', '2005-10-19', 'sibonga', 'Yes', 'Yes', 'Carl', 'Jones', 'Lagarf', 'jr', 'Single', 'catholic', 'Filipino', '123', 'test', 'test', 'Sibonga', '6020', 'Abugon', 'purok2', '09123456789', 'test@gmail.com', '', 'test', 'test', 'test', '2025-10-19 01:54:22', '2026-01-16 12:38:19', '2026-01-16 20:38:19', 'joshua', NULL),
(7, NULL, NULL, 'Yes', 'Male', '1994-10-19', 'sibonga', 'Yes', 'Yes', 'Jezrel', 'Nobleza', 'Nobleza', 'jr', 'Single', 'catholic', 'Filipino', '123', 'test', 'test', 'Sibonga', '6020', 'Abugon', 'purok2', '09123456789', 'test@gmail.com', 'test', 'test', 'test', 'test', '2025-10-19 02:23:31', '2026-01-22 13:14:43', NULL, NULL, NULL),
(8, NULL, NULL, 'Yes', 'Male', '2003-02-03', 'sibonga', 'Yes', 'No', 'joshua', 'gonzales ', 'qwewqe', '', 'Single', 'catholic', 'Filipino', '23213', 'ewqe', 'qewqe', 'wqe', '6020', 'Abugon', '2', '09056649281', 'cuizonjoshua@gmail.com', 'ewqeqw', 'wqewqe', 'wqewqe', 'qwewqe', '2026-01-16 13:31:32', '2026-01-16 13:31:32', NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `session_timeout` int(11) NOT NULL DEFAULT 1800,
  `max_login_attempts` int(11) NOT NULL DEFAULT 3,
  `lockout_duration` int(11) NOT NULL DEFAULT 300,
  `password_min_length` int(11) NOT NULL DEFAULT 6,
  `require_password_uppercase` tinyint(1) NOT NULL DEFAULT 0,
  `require_password_numbers` tinyint(1) NOT NULL DEFAULT 0,
  `require_password_symbols` tinyint(1) NOT NULL DEFAULT 0,
  `backup_frequency` enum('daily','weekly','monthly','manual') NOT NULL DEFAULT 'weekly',
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `session_timeout`, `max_login_attempts`, `lockout_duration`, `password_min_length`, `require_password_uppercase`, `require_password_numbers`, `require_password_symbols`, `backup_frequency`, `maintenance_mode`, `created_at`, `updated_at`) VALUES
(1, 1800, 3, 300, 6, 0, 1, 0, 'weekly', 0, '2025-09-25 23:41:54', '2025-09-25 23:41:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL,
  `q1` varchar(100) NOT NULL,
  `q2` varchar(100) NOT NULL,
  `q3` varchar(100) NOT NULL,
  `q4` varchar(100) NOT NULL,
  `q5` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `login_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `q1`, `q2`, `q3`, `q4`, `q5`, `created_at`, `login_attempts`, `lockout_time`, `profile_picture`) VALUES
(7, 'joshua', '$2y$10$.DDN0iKx6/dT7YPl0x6zGenz1KVFZHi/e0F8.GgmsVtceEFuKJckW', 'admin', 'asdasd', 'sfsfsaf', 'sfsdfasf', 'dsfdsf', 'fdsfsdf', '2026-01-14 12:59:30', 0, NULL, NULL),
(8, 'staff', '$2y$10$obr4Gzko93pF8ektWx9CG.C55MS3t1ddsYcEle3hC4zOEvQ9PiNei', 'staff', 'sadsad', 'dsgfsdb', 'sfdsfdsf', 'sfsdfdsf', 'fdsfdsfds', '2026-01-14 12:59:50', 0, NULL, NULL),
(11, 'jay', '$2y$10$mo8GxebETc5rLTamuLhknun5iIg14ExyGofZRDWMPNCCHBL24e51u', 'staff', 'ddsdsads', 'dsadasdsd', 'sdsadsd', 'dsadsad', 'ddfdf', '2026-01-21 13:50:13', 0, NULL, NULL),
(13, 'johncel', '$2y$10$99XgxxxDaskuu3tz/3KTkOcM35X.NScZuTnF7MS4ZJxrWMGFw/VyS', 'staff', 'asasa', 'asasa', 'xZXzx', 'xzxz', 'zxzxz', '2026-01-22 13:09:51', 0, NULL, NULL);

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `log_user_changes` AFTER UPDATE ON `users` FOR EACH ROW BEGIN
    IF OLD.password != NEW.password THEN
        INSERT INTO activity_logs (username, action, module, details, ip_address)
        VALUES (NEW.username, 'PASSWORD_CHANGE', 'User Management', 'Password was changed', '127.0.0.1');
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `user_notification_settings`
--

CREATE TABLE `user_notification_settings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `sms_notifications` tinyint(1) NOT NULL DEFAULT 0,
  `browser_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `daily_reports` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure for view `active_residents`
--
DROP TABLE IF EXISTS `active_residents`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_residents`  AS SELECT `residents`.`resident_id` AS `resident_id`, `residents`.`household_id` AS `household_id`, `residents`.`profile_photo` AS `profile_photo`, `residents`.`voters` AS `voters`, `residents`.`gender` AS `gender`, `residents`.`dob` AS `dob`, `residents`.`birthplace` AS `birthplace`, `residents`.`pwd` AS `pwd`, `residents`.`single_parent` AS `single_parent`, `residents`.`first_name` AS `first_name`, `residents`.`middle_name` AS `middle_name`, `residents`.`last_name` AS `last_name`, `residents`.`suffix` AS `suffix`, `residents`.`civil_status` AS `civil_status`, `residents`.`religion` AS `religion`, `residents`.`nationality` AS `nationality`, `residents`.`house_number` AS `house_number`, `residents`.`street` AS `street`, `residents`.`address` AS `address`, `residents`.`municipality` AS `municipality`, `residents`.`zip` AS `zip`, `residents`.`barangay` AS `barangay`, `residents`.`purok` AS `purok`, `residents`.`contact_number` AS `contact_number`, `residents`.`email` AS `email`, `residents`.`father_name` AS `father_name`, `residents`.`mother_name` AS `mother_name`, `residents`.`guardian_name` AS `guardian_name`, `residents`.`guardian_contact` AS `guardian_contact`, `residents`.`created_at` AS `created_at`, `residents`.`updated_at` AS `updated_at`, `residents`.`archived_at` AS `archived_at`, `residents`.`archived_by` AS `archived_by` FROM `residents` WHERE `residents`.`archived_at` is null ORDER BY `residents`.`last_name` ASC, `residents`.`first_name` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `archived_residents`
--
DROP TABLE IF EXISTS `archived_residents`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `archived_residents`  AS SELECT `residents`.`resident_id` AS `resident_id`, `residents`.`household_id` AS `household_id`, `residents`.`profile_photo` AS `profile_photo`, `residents`.`voters` AS `voters`, `residents`.`gender` AS `gender`, `residents`.`dob` AS `dob`, `residents`.`birthplace` AS `birthplace`, `residents`.`pwd` AS `pwd`, `residents`.`single_parent` AS `single_parent`, `residents`.`first_name` AS `first_name`, `residents`.`middle_name` AS `middle_name`, `residents`.`last_name` AS `last_name`, `residents`.`suffix` AS `suffix`, `residents`.`civil_status` AS `civil_status`, `residents`.`religion` AS `religion`, `residents`.`nationality` AS `nationality`, `residents`.`house_number` AS `house_number`, `residents`.`street` AS `street`, `residents`.`address` AS `address`, `residents`.`municipality` AS `municipality`, `residents`.`zip` AS `zip`, `residents`.`barangay` AS `barangay`, `residents`.`purok` AS `purok`, `residents`.`contact_number` AS `contact_number`, `residents`.`email` AS `email`, `residents`.`father_name` AS `father_name`, `residents`.`mother_name` AS `mother_name`, `residents`.`guardian_name` AS `guardian_name`, `residents`.`guardian_contact` AS `guardian_contact`, `residents`.`created_at` AS `created_at`, `residents`.`updated_at` AS `updated_at`, `residents`.`archived_at` AS `archived_at`, `residents`.`archived_by` AS `archived_by`, to_days(curdate()) - to_days(cast(`residents`.`archived_at` as date)) AS `days_archived` FROM `residents` WHERE `residents`.`archived_at` is not null ORDER BY `residents`.`archived_at` DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_id` (`session_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_last_activity` (`last_activity`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_module` (`module`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_composite` (`username`,`action`,`created_at`),
  ADD KEY `idx_record_id` (`record_id`);

--
-- Indexes for table `barangay_officials`
--
ALTER TABLE `barangay_officials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_position` (`position`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_term` (`term_start`,`term_end`),
  ADD KEY `idx_archived_at` (`archived_at`);

--
-- Indexes for table `barangay_settings`
--
ALTER TABLE `barangay_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blotter_records`
--
ALTER TABLE `blotter_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_number` (`case_number`),
  ADD UNIQUE KEY `unique_case_number` (`case_number`),
  ADD KEY `idx_incident_type` (`incident_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_incident_date` (`incident_date`),
  ADD KEY `idx_complainant` (`complainant_name`),
  ADD KEY `idx_respondent` (`respondent_name`),
  ADD KEY `idx_archived_at` (`archived_at`);

--
-- Indexes for table `certificate_activity_log`
--
ALTER TABLE `certificate_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_certificate_request_id` (`certificate_request_id`),
  ADD KEY `idx_action_date` (`action_date`);

--
-- Indexes for table `certificate_requests`
--
ALTER TABLE `certificate_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `idx_requested_at` (`requested_at`),
  ADD KEY `idx_processed_at` (`processed_at`);

--
-- Indexes for table `failed_login_attempts`
--
ALTER TABLE `failed_login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username_ip` (`username`,`ip_address`),
  ADD KEY `idx_attempt_time` (`attempt_time`);

--
-- Indexes for table `households`
--
ALTER TABLE `households`
  ADD PRIMARY KEY (`household_id`),
  ADD UNIQUE KEY `household_number` (`household_number`),
  ADD KEY `household_head_id` (`household_head_id`),
  ADD KEY `idx_archived_at` (`archived_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_attempt_time` (`attempt_time`),
  ADD KEY `idx_block_until` (`block_until`);

--
-- Indexes for table `login_lock`
--
ALTER TABLE `login_lock`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `residents`
--
ALTER TABLE `residents`
  ADD PRIMARY KEY (`resident_id`),
  ADD KEY `household_id` (`household_id`),
  ADD KEY `idx_archived_at` (`archived_at`),
  ADD KEY `idx_status` (`archived_at`,`created_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_notification_settings`
--
ALTER TABLE `user_notification_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_settings` (`user_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `active_sessions`
--
ALTER TABLE `active_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `barangay_officials`
--
ALTER TABLE `barangay_officials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `blotter_records`
--
ALTER TABLE `blotter_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `certificate_activity_log`
--
ALTER TABLE `certificate_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `certificate_requests`
--
ALTER TABLE `certificate_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `failed_login_attempts`
--
ALTER TABLE `failed_login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `households`
--
ALTER TABLE `households`
  MODIFY `household_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `resident_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `user_notification_settings`
--
ALTER TABLE `user_notification_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `certificate_activity_log`
--
ALTER TABLE `certificate_activity_log`
  ADD CONSTRAINT `fk_activity_certificate` FOREIGN KEY (`certificate_request_id`) REFERENCES `certificate_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `certificate_requests`
--
ALTER TABLE `certificate_requests`
  ADD CONSTRAINT `certificate_requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`) ON DELETE SET NULL;

--
-- Constraints for table `households`
--
ALTER TABLE `households`
  ADD CONSTRAINT `households_ibfk_1` FOREIGN KEY (`household_head_id`) REFERENCES `residents` (`resident_id`) ON DELETE SET NULL;

--
-- Constraints for table `residents`
--
ALTER TABLE `residents`
  ADD CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`household_id`) REFERENCES `households` (`household_id`) ON DELETE SET NULL;

--
-- Constraints for table `user_notification_settings`
--
ALTER TABLE `user_notification_settings`
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
