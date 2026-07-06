-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 02, 2026 at 09:22 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `medconnectdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `target_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `action_type`, `description`, `target_user_id`, `created_at`) VALUES
(1, 'VERIFICATION_ACTION', 'You have successfully verified and activated the profile credentials for Dr. Dr. john.', 2, '2026-06-26 02:02:26'),
(2, 'BROADCAST_DISPATCH', 'Dispatched system broadcast bulletin titled \'Gee\' targeting audience: All.', 1, '2026-06-26 02:56:01'),
(3, 'BROADCAST_DISPATCH', 'Dispatched system broadcast bulletin titled \'Checking patients sutisifications\' targeting audience: Patient.', 1, '2026-06-30 14:30:39'),
(4, 'BROADCAST_DISPATCH', 'Dispatched system broadcast bulletin titled \'Checking for any complaints\' targeting audience: Patient.', 1, '2026-06-30 16:06:08'),
(5, 'SETTINGS_UPDATE', 'Updated setting: platform_fee_percentage to 50', 17, '2026-07-01 00:17:16');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `patient_name` varchar(255) NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `appointment_date` date NOT NULL,
  `scheduled_time` time NOT NULL,
  `consultation_type` enum('Chat','Voice','Video') NOT NULL,
  `clinical_issue` text DEFAULT NULL,
  `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `status` enum('pending','active','accepted','completed','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `patient_id`, `patient_name`, `doctor_id`, `appointment_date`, `scheduled_time`, `consultation_type`, `clinical_issue`, `payment_status`, `status`, `created_at`) VALUES
(49, 13, 'galashi magana', 7, '2026-06-30', '14:00:00', 'Chat', 'hhh', 'Paid', 'completed', '2026-06-30 23:24:52');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action` text NOT NULL,
  `target_table` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `cart_id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `consultation_type` enum('Chat','Voice','Video') NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `fee` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `status` enum('Submitted','Under Review','Resolved') NOT NULL DEFAULT 'Submitted',
  `resolution_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `consultations`
--

CREATE TABLE `consultations` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `notes` text DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `follow_up_info` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `doctor_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `status` enum('pending','active','completed','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `consultations`
--

INSERT INTO `consultations` (`id`, `appointment_id`, `notes`, `diagnosis`, `recommendations`, `follow_up_info`, `created_at`, `doctor_id`, `patient_id`, `status`) VALUES
(47, 49, NULL, NULL, NULL, NULL, '2026-06-30 23:44:09', 7, 13, 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_availability`
--

CREATE TABLE `doctor_availability` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `available_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('Available','Booked','Unavailable') NOT NULL DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `doctor_details`
--

CREATE TABLE `doctor_details` (
  `id` int(11) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `specialty` varchar(100) NOT NULL,
  `license_number` varchar(50) NOT NULL,
  `experience_years` int(11) NOT NULL,
  `hospital_affiliation` varchar(150) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `consultation_fee` decimal(10,2) DEFAULT 0.00,
  `biography_summary` text DEFAULT NULL,
  `categories_treated` text DEFAULT NULL,
  `session_duration` int(11) DEFAULT 30,
  `is_verified` tinyint(4) DEFAULT 0 COMMENT '0=Pending, 1=Approved, 2=Rejected',
  `payout_number` varchar(20) DEFAULT NULL,
  `payout_provider` varchar(50) DEFAULT 'M-Pesa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_details`
--

INSERT INTO `doctor_details` (`id`, `user_id`, `specialty`, `license_number`, `experience_years`, `hospital_affiliation`, `gender`, `consultation_fee`, `biography_summary`, `categories_treated`, `session_duration`, `is_verified`, `payout_number`, `payout_provider`) VALUES
(1, 2, 'Cardiologist', 'MCT-2026-U55', 22, 'Bugando hospital', NULL, 20000.00, 'Dr. John is a highly experienced cardiologist with over 22 years of practice. He specializes in diagnosing and treating heart conditions, including coronary artery disease, heart failure, and arrhythmias. He is committed to providing compassionate and comprehensive cardiac care to his patients.', NULL, 30, 1, '0785631247', 'M-Pesa'),
(7, 21, 'Neurologist', 'MCT/REG/5565/2022', 2, 'Bugando', 'Female', 20000.00, 'I am doctor Lorain working at bugando hospital mwanza we wellcome you \n', 'Malaria', 30, 1, NULL, 'M-Pesa');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_documents`
--

CREATE TABLE `doctor_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `document_name` varchar(100) NOT NULL,
  `document_url` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `doctor_wallets`
--

CREATE TABLE `doctor_wallets` (
  `id` int(11) NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `total_earned` decimal(15,2) DEFAULT 0.00,
  `total_withdrawn` decimal(15,2) DEFAULT 0.00,
  `pending_balance` decimal(15,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_wallets`
--

INSERT INTO `doctor_wallets` (`id`, `doctor_id`, `balance`, `total_earned`, `total_withdrawn`, `pending_balance`, `updated_at`) VALUES
(1, 2, 84470.60, 84470.60, 0.00, 36000.00, '2026-06-30 15:11:18');

-- --------------------------------------------------------

--
-- Table structure for table `escrow_transactions`
--

CREATE TABLE `escrow_transactions` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `platform_fee` decimal(15,2) NOT NULL,
  `doctor_amount` decimal(15,2) NOT NULL,
  `status` enum('pending','held','released','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `patient_paid_at` timestamp NULL DEFAULT NULL,
  `doctor_paid_at` timestamp NULL DEFAULT NULL,
  `platform_fee_collected_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `escrow_transactions`
--

INSERT INTO `escrow_transactions` (`id`, `appointment_id`, `patient_id`, `doctor_id`, `amount`, `platform_fee`, `doctor_amount`, `status`, `payment_method`, `transaction_reference`, `patient_paid_at`, `doctor_paid_at`, `platform_fee_collected_at`, `created_at`) VALUES
(6, 14, 13, 2, 51634.00, 5163.40, 46470.60, 'released', 'M-Pesa', 'ESC-6A424843ED128', '2026-06-29 10:26:11', '2026-06-29 10:33:57', '2026-06-29 10:33:57', '2026-06-29 10:26:11'),
(7, 40, 13, 2, 20000.00, 2000.00, 18000.00, 'refunded', 'wallet', 'PAY-6A43CAED76B9A', '2026-06-30 13:55:57', NULL, NULL, '2026-06-30 13:55:57'),
(8, 41, 13, 2, 20000.00, 2000.00, 18000.00, 'refunded', 'wallet', 'PAY-6A43CB9C84579', '2026-06-30 13:58:52', NULL, NULL, '2026-06-30 13:58:52'),
(9, 42, 13, 2, 20000.00, 2000.00, 18000.00, 'released', 'wallet', 'PAY-6A43CC40E4D3B', '2026-06-30 14:01:36', '2026-06-30 14:09:30', '2026-06-30 14:09:30', '2026-06-30 14:01:36'),
(10, 43, 12, 2, 20000.00, 10000.00, 10000.00, 'released', 'wallet', 'PAY-6A43D7E0C57F4', '2026-06-30 14:51:12', '2026-06-30 14:53:16', '2026-06-30 14:53:16', '2026-06-30 14:51:12'),
(11, 44, 13, 2, 20000.00, 10000.00, 10000.00, 'released', 'wallet', 'PAY-6A43DBCC550F6', '2026-06-30 15:07:56', '2026-06-30 15:11:18', '2026-06-30 15:11:18', '2026-06-30 15:07:56'),
(12, 46, 13, 6, 20000.00, 10000.00, 10000.00, 'refunded', 'wallet', 'PAY-6A44393655820', '2026-06-30 21:46:30', NULL, NULL, '2026-06-30 21:46:30'),
(13, 47, 13, 6, 20000.00, 10000.00, 10000.00, 'refunded', 'wallet', 'PAY-6A4447C4CEE28', '2026-06-30 22:48:36', NULL, NULL, '2026-06-30 22:48:36'),
(14, 48, 13, 7, 20000.00, 10000.00, 10000.00, 'refunded', 'wallet', 'PAY-6A444C05B5E53', '2026-06-30 23:06:45', NULL, NULL, '2026-06-30 23:06:45'),
(15, 49, 13, 7, 20000.00, 10000.00, 10000.00, 'released', 'wallet', 'PAY-6A44504496C42', '2026-06-30 23:24:52', '2026-06-30 23:44:09', '2026-06-30 23:44:09', '2026-06-30 23:24:52'),
(16, 50, 13, 7, 20000.00, 10000.00, 10000.00, 'refunded', 'wallet', 'PAY-6A4450FA6207C', '2026-06-30 23:27:54', NULL, NULL, '2026-06-30 23:27:54');

-- --------------------------------------------------------

--
-- Table structure for table `medical_records`
--

CREATE TABLE `medical_records` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `record_details` text NOT NULL,
  `laboratory_results` text DEFAULT NULL,
  `document_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `attachment_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sender_role` enum('patient','doctor','system') DEFAULT 'patient'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 'Account Approved! 🎉', 'Congratulations Dr. Dr. john, your medical credentials have been successfully verified by our board.', 0, '2026-06-26 02:02:26'),
(4, 2, 'Gee', 'hello', 0, '2026-06-26 02:56:01'),
(12, 2, 'Account Approved! 🎉', 'Congratulations Dr. Dr. john, your medical credentials have been successfully verified by our board.', 0, '2026-06-26 21:32:00'),
(14, 2, 'New Appointment', 'Gideon has booked a Chat consultation with you.', 0, '2026-06-27 21:35:51'),
(16, 2, 'New Appointment', 'Gideon has booked a Video consultation with you.', 0, '2026-06-27 21:40:18'),
(19, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-28 00:35:22'),
(20, 2, 'New Review', 'Patient rated you 3 stars: This so good', 0, '2026-06-28 00:35:22'),
(21, 2, 'New Appointment', 'Gideon has booked a Video consultation with you.', 0, '2026-06-28 01:37:59'),
(24, 2, 'New Appointment', 'Gideon has booked a Chat consultation with you.', 0, '2026-06-28 12:50:57'),
(27, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-28 12:56:03'),
(28, 2, 'New Review', 'Patient rated you 2 stars: Good ', 0, '2026-06-28 12:56:03'),
(29, 2, 'New Appointment', 'Gideon has booked a Chat consultation with you.', 0, '2026-06-28 13:40:24'),
(32, 2, 'New Appointment', 'Gideon has booked a Video consultation with you.', 0, '2026-06-28 13:45:25'),
(36, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-28 14:10:29'),
(37, 2, 'New Review', 'Patient rated you 3 stars: ', 0, '2026-06-28 14:10:29'),
(44, 2, 'New Appointment', 'Gideon has booked a Chat consultation with you.', 0, '2026-06-29 08:10:50'),
(47, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you.', 0, '2026-06-29 08:54:52'),
(49, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you.', 0, '2026-06-29 09:55:36'),
(51, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you.', 0, '2026-06-29 09:57:08'),
(55, 2, 'New Appointment Pending Payment', 'galashi magana has requested a Chat consultation. Payment pending.', 0, '2026-06-29 10:15:15'),
(59, 2, 'New Appointment Pending Payment', 'galashi magana has requested a Chat consultation. Payment pending.', 0, '2026-06-29 10:18:41'),
(63, 2, 'Payment Received - Escrow', 'A patient has paid TZS 51,634 for a consultation. Payment is held in escrow until consultation is completed.', 0, '2026-06-29 10:26:11'),
(66, 2, 'Payment Released', 'TZS 46,471 has been released to your wallet.', 0, '2026-06-29 10:33:57'),
(68, 15, 'Consultation Completed', 'Your consultation has been completed. Diagnosis: Jjsh', 1, '2026-06-29 11:27:19'),
(69, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-29 12:02:21'),
(70, 2, 'New Review', 'Patient rated you 2 stars: No comment', 0, '2026-06-29 12:02:21'),
(71, 2, 'New Appointment Pending Payment', 'galashi magana has requested a Chat consultation. Payment pending.', 0, '2026-06-29 16:32:29'),
(73, 2, 'New Appointment Pending Payment', 'galashi magana has requested a Chat consultation. Payment pending.', 0, '2026-06-29 16:40:55'),
(75, 2, 'New Appointment Pending Payment', 'galashi magana has requested a Chat consultation. Payment pending.', 0, '2026-06-29 16:55:28'),
(77, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 17:25:17'),
(79, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 17:37:35'),
(84, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-29 17:43:32'),
(85, 2, 'New Review', 'Patient rated you 1 stars: No comment', 0, '2026-06-29 17:43:32'),
(86, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 18:38:08'),
(88, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 19:05:32'),
(91, 2, 'Appointment Cancelled', 'Patient galashi magana has cancelled the consultation scheduled for June 29, 2026 at 11:00 PM. Payment has been refunded to the patient.', 0, '2026-06-29 19:14:34'),
(93, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 19:18:32'),
(96, 2, 'Appointment Cancelled', 'Patient galashi magana has cancelled the consultation scheduled for June 29, 2026 at 11:30 PM. Payment has been refunded to the patient.', 0, '2026-06-29 19:18:41'),
(99, 2, 'Appointment Cancelled', 'A patient has cancelled their consultation.', 0, '2026-06-29 19:46:53'),
(101, 2, 'Appointment Cancelled', 'A patient has cancelled their consultation.', 0, '2026-06-29 19:46:56'),
(103, 2, 'Appointment Cancelled', 'A patient has cancelled their consultation.', 0, '2026-06-29 19:46:58'),
(104, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 19:57:08'),
(107, 2, 'Appointment Deleted', 'Patient galashi magana has cancelled and deleted their consultation scheduled for June 29, 2026 at 11:00 PM. A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-29 19:57:32'),
(108, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 20:01:41'),
(111, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 29, 2026 at 11:30 PM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-29 20:02:24'),
(113, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 20:05:21'),
(116, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 29, 2026 at 5:00 AM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-29 20:05:51'),
(118, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-29 20:50:11'),
(121, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 29, 2026 at 12:00 AM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-29 20:50:41'),
(123, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 07:06:37'),
(126, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 11:30 AM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-30 07:25:47'),
(128, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 07:29:07'),
(130, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 07:37:23'),
(133, 2, 'Appointment Cancelled', 'Patient galashi magana has cancelled the consultation scheduled for June 30, 2026 at 11:00 AM. Payment has been refunded to the patient.', 0, '2026-06-30 07:37:34'),
(136, 2, 'Appointment Cancelled', 'Patient galashi magana has cancelled the consultation scheduled for June 30, 2026 at 11:30 AM. Payment has been refunded to the patient.', 0, '2026-06-30 07:37:59'),
(138, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 07:43:19'),
(141, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 11:00 AM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-30 07:43:35'),
(143, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 07:49:26'),
(146, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 11:00 AM A refund of TZS 25,000 has been processed to the patient.', 0, '2026-06-30 07:49:50'),
(149, 2, 'Prescription Sent', 'Prescription for Galashi Magana has been sent successfully.', 0, '2026-06-30 10:36:37'),
(151, 2, 'Prescription Sent', 'Prescription for galashi magana has been sent successfully.', 0, '2026-06-30 11:44:03'),
(152, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 12:12:03'),
(155, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 12:30:39'),
(157, 2, 'New Appointment', 'Patient has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 12:39:24'),
(160, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 4:00 PM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 12:42:01'),
(162, 2, 'New Appointment', 'galashi magana has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 12:46:54'),
(164, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 12:49:44'),
(165, 2, 'New Review', 'Patient rated you 4 stars: I was good', 0, '2026-06-30 12:49:44'),
(166, 2, 'New Appointment', 'Gideon has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 12:58:52'),
(167, 15, 'Booking Confirmed', 'Your consultation has been booked successfully. Payment confirmed.', 1, '2026-06-30 12:58:52'),
(168, 15, 'Consultation Accepted', 'Dr. has accepted your consultation. Please proceed to chat or video.', 1, '2026-06-30 12:59:23'),
(169, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 13:03:30'),
(170, 2, 'New Review', 'Patient rated you 5 stars: So good', 0, '2026-06-30 13:03:31'),
(171, 2, 'New Appointment', 'Gideon has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 13:10:53'),
(172, 15, 'Booking Confirmed', 'Your consultation has been booked successfully. Payment confirmed.', 1, '2026-06-30 13:10:53'),
(174, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 13:14:14'),
(175, 2, 'New Review', 'Patient rated you 5 stars: Good', 0, '2026-06-30 13:14:14'),
(176, 2, 'New Appointment', 'galashi magana has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 13:37:37'),
(179, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 5:30 PM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 13:37:50'),
(181, 2, 'New Appointment', 'galashi magana has booked a Chat consultation. Payment confirmed.', 0, '2026-06-30 13:42:19'),
(184, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 5:30 PM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 13:45:11'),
(186, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 13:55:57'),
(188, 2, 'Payment Held in Escrow', 'A payment of TZS 20,000 has been made by the patient and is being held in escrow. Funds will be released to your account upon completion of the consultation.', 0, '2026-06-30 13:55:57'),
(190, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 5:30 PM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 13:56:25'),
(192, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 13:58:52'),
(194, 2, 'Payment Received', 'Payment of TZS 20,000 has been received and held in escrow for your consultation.', 0, '2026-06-30 13:58:52'),
(196, 2, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 5:30 PM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 14:00:27'),
(198, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 14:01:36'),
(200, 2, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received and held in escrow for your consultation with galashi magana. Please accept the appointment to start the consultation.', 0, '2026-06-30 14:01:36'),
(202, 2, 'Payment Released from Escrow', 'TZS 18,000 has been released to your wallet for consultation #42', 0, '2026-06-30 14:09:30'),
(204, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 14:09:30'),
(205, 2, 'New Review', 'Patient rated you 5 stars: Good', 0, '2026-06-30 14:09:30'),
(206, 15, 'Checking patients sutisifications', 'Any complaints', 1, '2026-06-30 14:30:39'),
(208, 2, 'New Appointment', 'Gideon has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 14:51:12'),
(209, 15, 'Payment Confirmed', 'Your payment of TZS 20,000 has been confirmed. 50% is held in escrow for the doctor.', 1, '2026-06-30 14:51:12'),
(210, 2, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.', 0, '2026-06-30 14:51:12'),
(212, 2, 'Payment Released from Escrow', 'TZS 10,000 (50% of consultation fee) has been released to your wallet for consultation #43', 0, '2026-06-30 14:53:16'),
(214, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 14:53:16'),
(215, 2, 'New Review', 'Patient rated you 1 stars: Good', 0, '2026-06-30 14:53:16'),
(216, 2, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 15:07:56'),
(218, 2, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.', 0, '2026-06-30 15:07:56'),
(220, 2, 'Payment Released from Escrow', 'TZS 10,000 (50% of consultation fee) has been released to your wallet for consultation #44', 0, '2026-06-30 15:11:18'),
(222, 2, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 15:11:18'),
(223, 2, 'New Review', 'Patient rated you 1 stars: Hhh', 0, '2026-06-30 15:11:18'),
(224, 15, 'Checking for any complaints', 'Heloo patients it’s your admin victor.\nHope yo do well, i want to acknowledge of any complaints ', 0, '2026-06-30 16:06:08'),
(231, 16, 'Refund Processed', 'Your payment of TZS 20,000 has been refunded to your wallet for the cancelled consultation with Dr. Amina. Reference: REF-6A44478BB675C', 1, '2026-06-30 22:47:39'),
(233, 16, 'Appointment Deleted', 'You have deleted your consultation with Dr. Amina scheduled for June 30, 2026 at 9:30 AM. A refund of TZS 20,000 has been processed to your wallet. Reference: REF-6A44478BB675C', 1, '2026-06-30 22:47:39'),
(235, 16, 'Payment Confirmed', 'Your payment of TZS 20,000 has been confirmed. 50% is held in escrow for the doctor.', 1, '2026-06-30 22:48:36'),
(237, 16, 'Refund Processed', 'Your payment of TZS 20,000 has been refunded to your wallet for the cancelled consultation with Dr. Amina. Reference: REF-6A444B28C1A11', 1, '2026-06-30 23:03:04'),
(239, 16, 'Appointment Deleted', 'You have deleted your consultation with Dr. Amina scheduled for June 30, 2026 at 7:00 AM. A refund of TZS 20,000 has been processed to your wallet. Reference: REF-6A444B28C1A11', 1, '2026-06-30 23:03:04'),
(240, 21, 'Account Approved!', 'Congratulations Dr. Lorain, your medical credentials have been successfully verified by our board.', 0, '2026-06-30 23:03:49'),
(242, 21, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 23:06:45'),
(243, 16, 'Payment Confirmed', 'Your payment of TZS 20,000 has been confirmed. 50% is held in escrow for the doctor.', 1, '2026-06-30 23:06:45'),
(244, 21, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.', 0, '2026-06-30 23:06:45'),
(245, 21, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 23:24:52'),
(247, 21, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.', 0, '2026-06-30 23:24:52'),
(248, 21, 'New Appointment', 'galashi magana has booked a Chat consultation with you. Payment pending.', 0, '2026-06-30 23:27:54'),
(249, 16, 'Payment Confirmed', 'Your payment of TZS 20,000 has been confirmed. 50% is held in escrow for the doctor.', 1, '2026-06-30 23:27:54'),
(250, 21, 'Payment Received - Awaiting Acceptance', 'Payment of TZS 20,000 has been received. Your share (50%) is held in escrow. Please accept the appointment to start the consultation.', 0, '2026-06-30 23:27:54'),
(251, 16, 'Refund Processed', 'Your payment of TZS 20,000 has been refunded to your wallet for the cancelled consultation with Dr. Lorain. Reference: REF-6A4453ABB2DF0', 1, '2026-06-30 23:39:23'),
(252, 21, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 6:30 AM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 23:39:23'),
(253, 16, 'Appointment Deleted', 'You have deleted your consultation with Dr. Lorain scheduled for June 30, 2026 at 6:30 AM. A refund of TZS 20,000 has been processed to your wallet. Reference: REF-6A4453ABB2DF0', 1, '2026-06-30 23:39:23'),
(254, 16, 'Refund Processed', 'Your payment of TZS 20,000 has been refunded to your wallet for the cancelled consultation with Dr. Lorain. Reference: REF-6A4453AE777EE', 1, '2026-06-30 23:39:26'),
(255, 21, 'Appointment Deleted', 'Patient galashi magana has deleted the consultation scheduled for June 30, 2026 at 8:30 AM A refund of TZS 20,000 has been processed to the patient.', 0, '2026-06-30 23:39:26'),
(256, 16, 'Appointment Deleted', 'You have deleted your consultation with Dr. Lorain scheduled for June 30, 2026 at 8:30 AM. A refund of TZS 20,000 has been processed to your wallet. Reference: REF-6A4453AE777EE', 1, '2026-06-30 23:39:26'),
(257, 16, 'Consultation Accepted', 'Dr. has accepted your consultation. Please proceed to chat or video.', 1, '2026-06-30 23:40:00'),
(258, 21, 'Payment Released from Escrow', 'TZS 10,000 (50% of consultation fee) has been released to your wallet for consultation #49', 0, '2026-06-30 23:44:09'),
(259, 16, 'Payment Released to Doctor', 'Your payment of TZS 20,000 has been split 50/50.', 1, '2026-06-30 23:44:09'),
(260, 21, 'Consultation Completed', 'The patient has ended the consultation.', 0, '2026-06-30 23:44:09'),
(261, 21, 'New Review', 'Patient rated you 5 stars: Very good ', 0, '2026-06-30 23:44:09');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `address` text DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `emergency_contact_name` varchar(100) NOT NULL,
  `emergency_contact_phone` varchar(20) NOT NULL,
  `medical_history_summary` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `user_id`, `gender`, `date_of_birth`, `address`, `blood_group`, `emergency_contact_name`, `emergency_contact_phone`, `medical_history_summary`) VALUES
(12, 15, 'Other', '2026-06-27', NULL, NULL, 'Emergency Contact', '0000000000', NULL),
(13, 16, 'Other', '2026-06-29', '', NULL, 'Emergency Contact', '0000000000', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `patient_transactions`
--

CREATE TABLE `patient_transactions` (
  `id` int(11) NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `transaction_type` enum('deposit','payment','refund','withdrawal') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('pending','completed','failed','refunded','cancelled') DEFAULT 'pending',
  `description` varchar(255) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `appointment_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patient_transactions`
--

INSERT INTO `patient_transactions` (`id`, `patient_id`, `transaction_type`, `amount`, `status`, `description`, `reference`, `payment_method`, `appointment_id`, `created_at`) VALUES
(1, 12, 'deposit', 50000.00, 'completed', 'Welcome bonus - Initial deposit', 'DEP-WELCOME-001', 'System', NULL, '2026-06-29 14:30:05'),
(2, 12, 'deposit', 25000.00, 'completed', 'Wallet top-up via M-Pesa', 'DEP-MPESA-001', 'M-Pesa', NULL, '2026-06-27 14:30:05'),
(3, 12, 'payment', 35000.00, 'completed', 'Consultation payment - Dr. John', 'PAY-CONSULT-001', 'wallet', NULL, '2026-06-28 14:30:05'),
(4, 12, 'deposit', 10000.00, 'pending', 'Pending deposit - Tigo Pesa', 'DEP-TIGO-001', 'Tigo Pesa', NULL, '2026-06-29 11:30:05'),
(8, 13, 'deposit', 500000.00, 'completed', 'Wallet deposit via tigo_pesa', 'DEP-6A42890F1E925', 'tigo_pesa', NULL, '2026-06-29 15:02:39'),
(9, 13, 'deposit', 1000000.00, 'completed', 'Wallet deposit via m-pesa (Phone: 0762354286)', 'DEP-6A42898C8B6FD', 'm-pesa', NULL, '2026-06-29 15:04:44'),
(10, 13, 'payment', 44870.00, 'completed', 'Consultation payment for appointment #15', 'PAY-6A429E2E0A625', 'M-Pesa', NULL, '2026-06-29 16:32:46'),
(11, 13, 'payment', 54495.00, 'completed', 'Consultation payment for appointment #16', 'PAY-6A42A0211803C', 'M-Pesa', NULL, '2026-06-29 16:41:05'),
(12, 13, 'payment', 49110.00, 'completed', 'Consultation payment for appointment #17', 'PAY-6A42A390E3A5C', 'M-Pesa', NULL, '2026-06-29 16:55:44'),
(13, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42AA7D7D9BA', 'M-Pesa', NULL, '2026-06-29 17:25:17'),
(14, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42AD5FABA95', 'wallet', NULL, '2026-06-29 17:37:35'),
(15, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42BB905853C', 'wallet', NULL, '2026-06-29 18:38:08'),
(16, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42C1FC2243F', 'wallet', NULL, '2026-06-29 19:05:32'),
(17, 13, 'refund', 25000.00, 'completed', 'Refund for cancelled consultation #21', 'REF-6A42C41A7A03F', '', NULL, '2026-06-29 19:14:34'),
(18, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42C5081FEFE', 'wallet', NULL, '2026-06-29 19:18:32'),
(20, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42CE147E501', 'wallet', NULL, '2026-06-29 19:57:08'),
(22, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42CF252B9B7', 'wallet', NULL, '2026-06-29 20:01:41'),
(24, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42D001B1C0C', 'wallet', NULL, '2026-06-29 20:05:21'),
(26, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A42DA832CBE2', 'M-Pesa', NULL, '2026-06-29 20:50:11'),
(28, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A436AFD4B273', 'wallet', NULL, '2026-06-30 07:06:37'),
(30, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A437043DBC1E', 'wallet', NULL, '2026-06-30 07:29:07'),
(31, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A43723386D2B', 'wallet', NULL, '2026-06-30 07:37:23'),
(32, 13, 'refund', 25000.00, 'completed', 'Refund for cancelled consultation #29', 'REF-6A43723E06A63', 'wallet', NULL, '2026-06-30 07:37:34'),
(33, 13, 'refund', 25000.00, 'completed', 'Refund for cancelled consultation #28', 'REF-6A43725798A1F', 'wallet', NULL, '2026-06-30 07:37:59'),
(34, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A437397DD70D', 'wallet', NULL, '2026-06-30 07:43:19'),
(36, 13, 'payment', 25000.00, 'completed', 'Wallet payment', 'PAY-6A437506D975F', 'wallet', NULL, '2026-06-30 07:49:26'),
(37, 13, 'refund', 25000.00, 'completed', 'Refund for cancelled consultation #31', 'REF-6A43751E256FF', 'wallet', NULL, '2026-06-30 07:49:50'),
(38, 12, 'deposit', 50000.00, 'completed', 'Wallet deposit via m-pesa (Phone: 0852369857)', 'DEP-6A43858566E09', 'm-pesa', NULL, '2026-06-30 08:59:49'),
(39, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43B2930E6B4', 'wallet', NULL, '2026-06-30 12:12:03'),
(40, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43B6EF71AE9', 'wallet', NULL, '2026-06-30 12:30:39'),
(41, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43B8FCCE70F', 'wallet', NULL, '2026-06-30 12:39:24'),
(42, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #34', 'REF-6A43B999D5CBD', 'wallet', NULL, '2026-06-30 12:42:01'),
(43, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43BABE4220C', 'wallet', NULL, '2026-06-30 12:46:54'),
(44, 12, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43BD8CAED11', 'wallet', NULL, '2026-06-30 12:58:52'),
(45, 12, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43C05D3F478', 'wallet', NULL, '2026-06-30 13:10:53'),
(46, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43C6A155BE7', 'M-Pesa', NULL, '2026-06-30 13:37:37'),
(47, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #38', 'REF-6A43C6AE2F26D', 'M-Pesa', NULL, '2026-06-30 13:37:50'),
(49, 13, 'payment', 20000.00, 'completed', 'Wallet payment', 'PAY-6A43C7BB61CA4', 'wallet', NULL, '2026-06-30 13:42:19'),
(50, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #39', 'REF-6A43C86756469', 'wallet', NULL, '2026-06-30 13:45:11'),
(52, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #40', 'REF-6A43CB0967552', 'wallet', NULL, '2026-06-30 13:56:25'),
(54, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #41', 'REF-6A43CBFB902EE', 'wallet', NULL, '2026-06-30 14:00:27'),
(55, 13, 'payment', 20000.00, 'completed', 'Consultation payment for appointment #42', 'PAY-6A43CC40E4D3B', 'wallet', NULL, '2026-06-30 14:01:36'),
(56, 12, 'deposit', 50000.00, 'completed', 'Wallet deposit via tigo_pesa', 'DEP-6A43D7C1EEB9C', 'tigo_pesa', NULL, '2026-06-30 14:50:41'),
(57, 12, 'payment', 20000.00, 'completed', 'Consultation payment for appointment #43', 'PAY-6A43D7E0C57F4', 'wallet', NULL, '2026-06-30 14:51:12'),
(58, 13, 'payment', 20000.00, 'completed', 'Consultation payment for appointment #44', 'PAY-6A43DBCC550F6', 'wallet', NULL, '2026-06-30 15:07:56'),
(60, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #46', 'REF-6A44478BB675C', 'wallet', NULL, '2026-06-30 22:47:39'),
(62, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #47', 'REF-6A444B28C1A11', 'wallet', NULL, '2026-06-30 23:03:04'),
(64, 13, 'payment', 20000.00, 'completed', 'Consultation payment for appointment #49', 'PAY-6A44504496C42', 'wallet', 49, '2026-06-30 23:24:52'),
(66, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #48', 'REF-6A4453ABB2DF0', 'wallet', NULL, '2026-06-30 23:39:23'),
(67, 13, 'refund', 20000.00, 'completed', 'Refund for cancelled consultation #50', 'REF-6A4453AE777EE', 'wallet', NULL, '2026-06-30 23:39:26');

-- --------------------------------------------------------

--
-- Table structure for table `patient_wallets`
--

CREATE TABLE `patient_wallets` (
  `id` int(11) NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `total_deposited` decimal(15,2) DEFAULT 0.00,
  `total_spent` decimal(15,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patient_wallets`
--

INSERT INTO `patient_wallets` (`id`, `patient_id`, `balance`, `total_deposited`, `total_spent`, `updated_at`) VALUES
(1, 12, 40000.00, 100000.00, 60000.00, '2026-06-30 14:51:12'),
(2, 13, 1300000.00, 1500000.00, 580000.00, '2026-06-30 23:39:26');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('M-Pesa','Tigo Pesa','Airtel Money','Bank Transfer','wallet') NOT NULL DEFAULT 'wallet',
  `transaction_reference` varchar(100) NOT NULL,
  `status` enum('Pending','Completed','Failed') NOT NULL DEFAULT 'Pending',
  `paid_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `appointment_id`, `amount`, `payment_method`, `transaction_reference`, `status`, `paid_at`) VALUES
(40, 49, 20000.00, 'wallet', 'PAY-6A44504496C42', 'Completed', '2026-06-30 23:24:52');

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'platform_fee_percentage', '50', 'Platform fee percentage taken from each consultation', '2026-07-01 00:17:16');

-- --------------------------------------------------------

--
-- Table structure for table `platform_wallet`
--

CREATE TABLE `platform_wallet` (
  `id` int(11) NOT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `total_revenue` decimal(15,2) DEFAULT 0.00,
  `total_withdrawn` decimal(15,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_wallet`
--

INSERT INTO `platform_wallet` (`id`, `balance`, `total_revenue`, `total_withdrawn`, `updated_at`) VALUES
(1, 32000.00, 83634.00, 0.00, '2026-06-30 23:44:09');

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `id` int(11) NOT NULL,
  `consultation_id` int(11) DEFAULT NULL,
  `patient_id` int(11) NOT NULL,
  `patient_name` varchar(255) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `doctor_name` varchar(255) NOT NULL,
  `diagnosis` text DEFAULT NULL,
  `medication` varchar(255) NOT NULL,
  `dosage` varchar(100) NOT NULL,
  `strength` varchar(50) DEFAULT NULL,
  `frequency` varchar(50) DEFAULT 'Once Daily',
  `quantity` varchar(50) DEFAULT NULL,
  `duration_days` int(11) NOT NULL,
  `timing` varchar(50) DEFAULT 'After Food',
  `instructions` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`id`, `consultation_id`, `patient_id`, `patient_name`, `doctor_id`, `doctor_name`, `diagnosis`, `medication`, `dosage`, `strength`, `frequency`, `quantity`, `duration_days`, `timing`, `instructions`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 14, 13, 'Galashi Magana', 2, 'Dr. Unknown', 'You have malaria ', 'Panadol', '2', '400mg', 'Twice Daily', '24', 7, 'Before Food', 'Take medicine responsibly', 'Panadol tttt', 'active', '2026-06-30 10:36:37', '2026-06-30 10:36:37'),
(2, 14, 13, 'galashi magana', 2, 'Dr. john', 'Gogo una gono😂😂😂', 'Azuma', '3', '500mg', 'Twice Daily', '20', 7, 'After Food', 'Dogo kunywa dawa mapema kabla hujafa', 'mpe huyo dogo azuma asije akatufia', 'active', '2026-06-30 11:44:03', '2026-06-30 11:44:03');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED DEFAULT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL CHECK (`rating` between 1 and 5),
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `appointment_id`, `patient_id`, `doctor_id`, `rating`, `review_text`, `created_at`) VALUES
(19, 49, 13, 7, 5, 'Very good ', '2026-06-30 23:44:09');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `payment_id` int(10) UNSIGNED DEFAULT NULL,
  `doctor_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `amount` int(11) NOT NULL,
  `status` enum('completed','refunded','held') DEFAULT 'completed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `profile_completed` tinyint(1) DEFAULT 0,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Patient','Doctor','Admin') NOT NULL,
  `profile_photo_url` varchar(255) DEFAULT NULL,
  `is_2fa_enabled` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `profile_completed`, `email`, `phone`, `password_hash`, `role`, `profile_photo_url`, `is_2fa_enabled`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'Dr. john', 1, 'john@gmail.com', '0762613459', '$2y$10$NTObsZu8gyblb/ls7FAkgOi7kMSbY/fhnFw1KagILD6zbmzl4n4Qy', 'Doctor', 'uploads/profiles/profile_2_1782518703.jpg', 0, 1, '2026-06-25 23:02:29', '2026-06-30 15:03:15'),
(3, 'victor', 0, 'no-email-6a3dc56a22b10@afyadirect.com', '0205859112', '$2y$10$x8JgB/dXigmGWWHivbKfUeKkTHkX15cbr.n2lWsH74qPUdrRLGXNu', 'Admin', 'uploads/profiles/admin_3_1782450945.jpg', 1, 1, '2026-06-26 00:18:50', '2026-06-26 06:00:40'),
(15, 'Gideon', 0, 'walkergideon66@gmail.com', '0963312109', '$2y$10$upD9ESp5TwENZaIQOv0A9Oad.FWNSf0c44k7i7jPLQ6agX.04mNdq', 'Patient', 'uploads/profiles/profile_15_1782736848.jpg', 1, 1, '2026-06-27 02:59:08', '2026-06-29 12:40:48'),
(16, 'galashi magana', 0, 'magana@gmail.com', '0754838532', '$2y$10$asxrXXhf34XEi0BTMIoxpeJYHs68luMB2PPaEM5VYWrIdx.M.Rhdm', 'Patient', 'uploads/profiles/profile_16_1782736413.jpg', 1, 1, '2026-06-29 08:37:17', '2026-06-29 12:47:06'),
(17, 'Samwel', 0, 'sam@gmail.com', '', '$2y$10$hlEVNePv8MnaRm143oVmPO1/8cHFmJOskc8I7wHuds4enRF1MKL.i', 'Admin', 'uploads/profiles/admin_17_1782864081.jpg', 1, 1, '2026-06-30 17:40:17', '2026-07-01 00:01:21'),
(21, 'Lorain', 1, 'lorain@gmail.com', '0145300865', '$2y$10$Qq/M32jF241.xh6M8ddHKOGOUDOGT6H5apsF5ijn3NoiE7nUkKNEy', 'Doctor', NULL, 1, 1, '2026-06-30 20:59:39', '2026-06-30 21:11:52');

-- --------------------------------------------------------

--
-- Table structure for table `video_sessions`
--

CREATE TABLE `video_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `session_link` varchar(255) NOT NULL,
  `duration_minutes` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('Scheduled','Active','Completed','Missed') NOT NULL DEFAULT 'Scheduled',
  `started_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `withdrawal_requests`
--

CREATE TABLE `withdrawal_requests` (
  `id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `transaction_reference` varchar(100) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_appointment_lookup` (`appointment_date`,`status`),
  ADD KEY `fk_appointments_patient` (`patient_id`),
  ADD KEY `idx_appointments_doctor` (`doctor_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_admin` (`admin_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_patient_cart` (`patient_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cart_items_cart` (`cart_id`),
  ADD KEY `idx_cart_items_doctor` (`doctor_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_complaints_patient` (`patient_id`),
  ADD KEY `idx_complaints_doctor` (`doctor_id`);

--
-- Indexes for table `consultations`
--
ALTER TABLE `consultations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_appointment_consult` (`appointment_id`);

--
-- Indexes for table `doctor_availability`
--
ALTER TABLE `doctor_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_availability_date` (`available_date`),
  ADD KEY `idx_availability_doctor` (`doctor_id`);

--
-- Indexes for table `doctor_details`
--
ALTER TABLE `doctor_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_user` (`user_id`);

--
-- Indexes for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_documents_doctor` (`doctor_id`);

--
-- Indexes for table `doctor_wallets`
--
ALTER TABLE `doctor_wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_doctor` (`doctor_id`);

--
-- Indexes for table `escrow_transactions`
--
ALTER TABLE `escrow_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_records_patient` (`patient_id`),
  ADD KEY `idx_records_doctor` (`doctor_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat_history` (`appointment_id`,`sent_at`),
  ADD KEY `fk_messages_sender` (`sender_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_notifications` (`user_id`,`is_read`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_patient_user` (`user_id`);

--
-- Indexes for table `patient_transactions`
--
ALTER TABLE `patient_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patient_transactions` (`patient_id`),
  ADD KEY `idx_patient_transactions_appointment` (`appointment_id`);

--
-- Indexes for table `patient_wallets`
--
ALTER TABLE `patient_wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_patient` (`patient_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_transaction` (`transaction_reference`),
  ADD UNIQUE KEY `idx_unique_appointment_payment` (`appointment_id`),
  ADD UNIQUE KEY `idx_payment_ref` (`transaction_reference`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `platform_wallet`
--
ALTER TABLE `platform_wallet`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patient` (`patient_id`),
  ADD KEY `idx_doctor` (`doctor_id`),
  ADD KEY `idx_consultation` (`consultation_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reviews_patient` (`patient_id`),
  ADD KEY `idx_reviews_appointment` (`appointment_id`),
  ADD KEY `idx_reviews_doctor` (`doctor_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_doctor` (`doctor_id`),
  ADD KEY `fk_transaction_payment` (`payment_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_email` (`email`),
  ADD UNIQUE KEY `idx_unique_phone` (`phone`);

--
-- Indexes for table `video_sessions`
--
ALTER TABLE `video_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_appointment_video` (`appointment_id`);

--
-- Indexes for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `consultations`
--
ALTER TABLE `consultations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `doctor_availability`
--
ALTER TABLE `doctor_availability`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `doctor_details`
--
ALTER TABLE `doctor_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `doctor_wallets`
--
ALTER TABLE `doctor_wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `escrow_transactions`
--
ALTER TABLE `escrow_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `medical_records`
--
ALTER TABLE `medical_records`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=262;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `patient_transactions`
--
ALTER TABLE `patient_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `patient_wallets`
--
ALTER TABLE `patient_wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `platform_wallet`
--
ALTER TABLE `platform_wallet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `video_sessions`
--
ALTER TABLE `video_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `fk_complaints_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `consultations`
--
ALTER TABLE `consultations`
  ADD CONSTRAINT `fk_consultations_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `doctor_details`
--
ALTER TABLE `doctor_details`
  ADD CONSTRAINT `doctor_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_wallets`
--
ALTER TABLE `doctor_wallets`
  ADD CONSTRAINT `fk_doctor_wallets_user` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD CONSTRAINT `fk_records_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `patient_transactions`
--
ALTER TABLE `patient_transactions`
  ADD CONSTRAINT `fk_patient_transactions_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_patient_transactions_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `patient_wallets`
--
ALTER TABLE `patient_wallets`
  ADD CONSTRAINT `fk_patient_wallet_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transaction_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `video_sessions`
--
ALTER TABLE `video_sessions`
  ADD CONSTRAINT `fk_video_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
