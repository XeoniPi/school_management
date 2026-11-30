-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 03:42 PM
-- Server version: 10.1.38-MariaDB
-- PHP Version: 7.3.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kma_school`
--

-- --------------------------------------------------------

--
-- Table structure for table `acc_accounts`
--

CREATE TABLE `acc_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_key` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cash_type` enum('cash','bank','mobile') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_control` tinyint(1) NOT NULL DEFAULT '0',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_accounts`
--

INSERT INTO `acc_accounts` (`id`, `group_id`, `code`, `name`, `system_key`, `cash_type`, `is_control`, `is_system`, `is_active`, `description`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, '1001', 'Cash in Hand', 'cash', 'cash', 0, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(2, 1, '1002', 'Bank Account', NULL, 'bank', 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(3, 1, '1003', 'Mobile Banking (bKash / Nagad)', NULL, 'mobile', 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(4, 1, '1101', 'Student Fee Receivable', 'student_receivable', NULL, 1, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(5, 1, '1201', 'Inventory - Stock in Hand', 'inventory_stock', NULL, 1, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(6, 2, '1301', 'Fixed Assets (Furniture & Equipment)', 'fixed_assets', NULL, 1, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(7, 3, '2001', 'Accounts Payable (Suppliers)', 'supplier_payable', NULL, 1, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(8, 4, '3001', 'Opening Balance Equity', 'opening_equity', NULL, 0, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(9, 5, '4001', 'Admission Fee Income', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(10, 5, '4002', 'Monthly Fee Income', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(11, 5, '4003', 'Exam Fee Income', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(12, 5, '4004', 'Donation Income', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(13, 5, '4005', 'Other Income', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(14, 5, '4006', 'Sales Income (Books & Items)', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(15, 6, '5001', 'Salary Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(16, 6, '5002', 'Bonus Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(17, 6, '5003', 'Utilities Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(18, 6, '5004', 'Electric Bill Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(19, 6, '5005', 'Internet Bill Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(20, 6, '5006', 'Office Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(21, 6, '5007', 'Event Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(22, 6, '5008', 'Meeting Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(23, 6, '5009', 'Other Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(24, 6, '5010', 'Stock Consumption Expense', NULL, NULL, 0, 0, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(25, 6, '5100', 'Fee Discounts & Waivers', 'fee_discount', NULL, 0, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(26, 6, '5101', 'Stock Adjustment (Gain / Loss)', 'stock_adjustment', NULL, 0, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(27, 6, '5102', 'Cost of Goods Sold', 'cogs', NULL, 0, 1, 1, NULL, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32');

-- --------------------------------------------------------

--
-- Table structure for table `acc_audit_log`
--

CREATE TABLE `acc_audit_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_audit_log`
--

INSERT INTO `acc_audit_log` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 5, 'disable', 'acc_heads', 1, '[]', '::1', '2026-11-09 19:02:13'),
(2, 5, 'enable', 'acc_heads', 1, '[]', '::1', '2026-11-09 19:02:23'),
(3, 5, 'create', 'inv_supplier', 1, '{\"name\":\"BookBuyBD\"}', '::1', '2026-11-09 19:20:25'),
(4, 5, 'create', 'inv_item', 1, '{\"sku\":\"EN-L0\",\"name\":\"English Phonics L0\"}', '::1', '2026-11-09 19:26:00'),
(5, 5, 'post', 'voucher', 3, '{\"no\":\"PUV-2026-00001\",\"type\":\"purchase\",\"amount\":\"3300.00\"}', '::1', '2026-11-30 14:08:47'),
(6, 5, 'create', 'inv_doc', 1, '{\"no\":\"PUR-2026-00001\",\"type\":\"purchase\",\"total\":\"3300.00\"}', '::1', '2026-11-30 14:08:47'),
(7, 5, 'update', 'inv_item', 1, '{\"name\":\"English Phonics L0\"}', '::1', '2026-11-30 14:10:07'),
(8, 5, 'create', 'inv_item', 2, '{\"sku\":\"BN-L0\",\"name\":\"Bangla Phonics L0\"}', '::1', '2026-11-30 14:11:59'),
(9, 5, 'post', 'voucher', 4, '{\"no\":\"PUV-2026-00002\",\"type\":\"purchase\",\"amount\":\"3300.00\"}', '::1', '2026-11-30 14:13:06'),
(10, 5, 'create', 'inv_doc', 2, '{\"no\":\"PUR-2026-00002\",\"type\":\"purchase\",\"total\":\"3300.00\"}', '::1', '2026-11-30 14:13:06'),
(11, 5, 'create', 'inv_item', 3, '{\"sku\":\"MT-L0\",\"name\":\"Math Phonics L0\"}', '::1', '2026-11-30 14:16:05'),
(12, 5, 'post', 'voucher', 5, '{\"no\":\"PUV-2026-00003\",\"type\":\"purchase\",\"amount\":\"1800.00\"}', '::1', '2026-11-30 14:17:08'),
(13, 5, 'create', 'inv_doc', 3, '{\"no\":\"PUR-2026-00003\",\"type\":\"purchase\",\"total\":\"1800.00\"}', '::1', '2026-11-30 14:17:08'),
(14, 5, 'post', 'voucher', 6, '{\"no\":\"SPV-2026-00001\",\"type\":\"purchase_payment\",\"amount\":\"500.00\"}', '::1', '2026-11-30 14:17:41'),
(15, 5, 'post', 'voucher', 7, '{\"no\":\"RV-2026-00001\",\"type\":\"receipt\",\"amount\":\"500.00\"}', '::1', '2026-11-30 14:25:31'),
(16, 5, 'post', 'voucher', 8, '{\"no\":\"FV-2026-00001\",\"type\":\"fee_invoice\",\"amount\":\"300.00\"}', '::1', '2026-11-30 14:33:25'),
(17, 5, 'create', 'fee_invoice', 1, '{\"no\":\"FEE-2026-00001\",\"student_id\":1,\"total\":\"250.00\"}', '::1', '2026-11-30 14:33:25');

-- --------------------------------------------------------

--
-- Table structure for table `acc_groups`
--

CREATE TABLE `acc_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nature` enum('asset','liability','equity','income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint(6) NOT NULL DEFAULT '0',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_groups`
--

INSERT INTO `acc_groups` (`id`, `parent_id`, `code`, `name`, `nature`, `is_system`, `is_active`, `sort_order`, `created_by`, `created_at`, `updated_at`) VALUES
(1, NULL, '1000', 'Current Assets', 'asset', 1, 1, 10, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(2, NULL, '1100', 'Fixed Assets', 'asset', 1, 1, 20, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(3, NULL, '2000', 'Current Liabilities', 'liability', 1, 1, 30, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(4, NULL, '3000', 'Capital & Reserves', 'equity', 1, 1, 40, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(5, NULL, '4000', 'Operating Income', 'income', 1, 1, 50, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(6, NULL, '5000', 'Operating Expenses', 'expense', 1, 1, 60, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32');

-- --------------------------------------------------------

--
-- Table structure for table `acc_heads`
--

CREATE TABLE `acc_heads` (
  `id` int(10) UNSIGNED NOT NULL,
  `head_kind` enum('fee','income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_heads`
--

INSERT INTO `acc_heads` (`id`, `head_kind`, `code`, `name`, `account_id`, `description`, `is_system`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'fee', 'ADM-FEE', 'Admission Fee', 9, 'One-time admission fee', 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 19:02:23'),
(2, 'fee', 'MON-FEE', 'Monthly Fee', 10, 'Monthly tuition fee', 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(3, 'fee', 'EXAM-FEE', 'Exam Fee', 11, 'Examination fee', 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(4, 'income', 'DONATION', 'Donation', 12, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(5, 'income', 'OTHER-INC', 'Other Income', 13, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(6, 'income', 'SALES', 'Sales (Books & Items)', 14, 'Sale of resale stock items', 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(7, 'expense', 'SALARY', 'Salary', 15, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(8, 'expense', 'BONUS', 'Bonus', 16, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(9, 'expense', 'UTILITIES', 'Utilities', 17, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(10, 'expense', 'ELECTRIC', 'Electric Bill', 18, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(11, 'expense', 'INTERNET', 'Internet Bill', 19, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(12, 'expense', 'OFFICE', 'Office Expense', 20, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(13, 'expense', 'EVENT', 'Event', 21, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(14, 'expense', 'MEETING', 'Meeting', 22, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(15, 'expense', 'OTHER-EXP', 'Other Expense', 23, NULL, 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(16, 'expense', 'STOCK-USE', 'Stock Consumption', 24, 'Used when stock is issued for use', 0, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32');

-- --------------------------------------------------------

--
-- Table structure for table `acc_sequences`
--

CREATE TABLE `acc_sequences` (
  `seq_key` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seq_year` smallint(5) UNSIGNED NOT NULL,
  `last_no` int(10) UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_sequences`
--

INSERT INTO `acc_sequences` (`seq_key`, `seq_year`, `last_no`) VALUES
('fee_invoice', 2026, 1),
('inv_purchase', 2026, 3),
('student', 2026, 1),
('v_fee_invoice', 2026, 1),
('v_purchase', 2026, 3),
('v_purchase_payment', 2026, 1),
('v_receipt', 2026, 1);

-- --------------------------------------------------------

--
-- Table structure for table `acc_settings`
--

CREATE TABLE `acc_settings` (
  `key_name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_settings`
--

INSERT INTO `acc_settings` (`key_name`, `value`) VALUES
('lock_date', ''),
('schema_version', '2026_11_07_001'),
('students_schema', '2026_11_12_001');

-- --------------------------------------------------------

--
-- Table structure for table `acc_vouchers`
--

CREATE TABLE `acc_vouchers` (
  `id` int(10) UNSIGNED NOT NULL,
  `voucher_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `voucher_type` enum('receipt','payment','journal','fee_invoice','fee_payment','purchase','purchase_payment','purchase_return','stock_issue','stock_sale','stock_adjust','opening_stock','reversal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `voucher_date` date NOT NULL,
  `narration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `party_type` enum('student','faculty','supplier','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `faculty_id` int(10) UNSIGNED DEFAULT NULL,
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `party_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `status` enum('posted','reversed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `reverses_voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `reversed_by_voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `source_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` int(10) UNSIGNED DEFAULT NULL,
  `legacy_transaction_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_vouchers`
--

INSERT INTO `acc_vouchers` (`id`, `voucher_no`, `voucher_type`, `voucher_date`, `narration`, `reference_no`, `party_type`, `student_id`, `faculty_id`, `supplier_id`, `party_name`, `total_amount`, `status`, `reverses_voucher_id`, `reversed_by_voucher_id`, `source_type`, `source_id`, `legacy_transaction_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'INV-2026-00001', 'receipt', '2026-09-01', 'total amdission fees = 5700/-tk', NULL, 'student', 1, NULL, NULL, '', '3000.00', 'posted', NULL, NULL, 'legacy', 1, 1, 5, '2026-09-01 19:07:13', '2026-11-09 18:52:32'),
(2, 'INV-2026-00002', 'payment', '2026-09-01', 'due = 3000/-tk', NULL, 'faculty', NULL, 2, NULL, '', '5000.00', 'posted', NULL, NULL, 'legacy', 2, 2, 5, '2026-09-01 19:08:03', '2026-11-09 18:52:32'),
(3, 'PUV-2026-00001', 'purchase', '2026-11-30', 'Purchase PUR-2026-00001 — BookBuyBD', '2102112', 'supplier', NULL, NULL, 1, NULL, '3300.00', 'posted', NULL, NULL, 'inv_doc', 1, NULL, 5, '2026-11-30 14:08:47', '2026-11-30 14:08:47'),
(4, 'PUV-2026-00002', 'purchase', '2026-11-30', 'Purchase PUR-2026-00002 — BookBuyBD', '2102112', 'supplier', NULL, NULL, 1, NULL, '3300.00', 'posted', NULL, NULL, 'inv_doc', 2, NULL, 5, '2026-11-30 14:13:06', '2026-11-30 14:13:06'),
(5, 'PUV-2026-00003', 'purchase', '2026-11-28', 'Purchase PUR-2026-00003 — BookBuyBD', '2102142', 'supplier', NULL, NULL, 1, NULL, '1800.00', 'posted', NULL, NULL, 'inv_doc', 3, NULL, 5, '2026-11-30 14:17:08', '2026-11-30 14:17:08'),
(6, 'SPV-2026-00001', 'purchase_payment', '2026-11-30', 'Payment to BookBuyBD — keya book', '2102142', 'supplier', NULL, NULL, 1, NULL, '500.00', 'posted', NULL, NULL, 'supplier_payment', NULL, NULL, 5, '2026-11-30 14:17:41', '2026-11-30 14:17:41'),
(7, 'RV-2026-00001', 'receipt', '2026-11-30', 'payment', 'admission', 'student', 1, NULL, NULL, NULL, '500.00', 'posted', NULL, NULL, 'voucher', NULL, NULL, 5, '2026-11-30 14:25:31', '2026-11-30 14:25:31'),
(8, 'FV-2026-00001', 'fee_invoice', '2026-11-30', 'Fee invoice FEE-2026-00001 (december 2026)', 'FEE-2026-00001', 'student', 1, NULL, NULL, NULL, '300.00', 'posted', NULL, NULL, 'fee_invoice', 1, NULL, 5, '2026-11-30 14:33:25', '2026-11-30 14:33:25');

-- --------------------------------------------------------

--
-- Table structure for table `acc_voucher_lines`
--

CREATE TABLE `acc_voucher_lines` (
  `id` int(10) UNSIGNED NOT NULL,
  `voucher_id` int(10) UNSIGNED NOT NULL,
  `line_no` smallint(6) NOT NULL DEFAULT '1',
  `account_id` int(10) UNSIGNED NOT NULL,
  `head_id` int(10) UNSIGNED DEFAULT NULL,
  `head_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `debit` decimal(14,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(14,2) NOT NULL DEFAULT '0.00',
  `narration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `acc_voucher_lines`
--

INSERT INTO `acc_voucher_lines` (`id`, `voucher_id`, `line_no`, `account_id`, `head_id`, `head_name`, `debit`, `credit`, `narration`) VALUES
(1, 1, 1, 1, NULL, NULL, '3000.00', '0.00', NULL),
(2, 2, 1, 1, NULL, NULL, '0.00', '5000.00', NULL),
(4, 1, 2, 9, 1, 'Admission Fee', '0.00', '3000.00', NULL),
(5, 2, 2, 15, 7, 'Salary', '5000.00', '0.00', NULL),
(6, 3, 1, 5, NULL, NULL, '3300.00', '0.00', 'PUR-2026-00001'),
(7, 3, 2, 2, NULL, NULL, '0.00', '3300.00', 'PUR-2026-00001'),
(8, 4, 1, 5, NULL, NULL, '3300.00', '0.00', 'PUR-2026-00002'),
(9, 4, 2, 2, NULL, NULL, '0.00', '3300.00', 'PUR-2026-00002'),
(10, 5, 1, 5, NULL, NULL, '1800.00', '0.00', 'PUR-2026-00003'),
(11, 5, 2, 7, NULL, NULL, '0.00', '1800.00', 'PUR-2026-00003'),
(12, 6, 1, 7, NULL, NULL, '500.00', '0.00', NULL),
(13, 6, 2, 1, NULL, NULL, '0.00', '500.00', NULL),
(14, 7, 1, 1, NULL, NULL, '500.00', '0.00', NULL),
(15, 7, 2, 9, 1, 'Admission Fee', '0.00', '500.00', NULL),
(16, 8, 1, 4, NULL, NULL, '250.00', '0.00', 'FEE-2026-00001'),
(17, 8, 2, 25, NULL, NULL, '50.00', '0.00', 'Discount / waiver'),
(18, 8, 3, 11, 3, 'Exam Fee', '0.00', '300.00', 'Exam Fee');

-- --------------------------------------------------------

--
-- Table structure for table `admin_permissions`
--

CREATE TABLE `admin_permissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `module_key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `can_read` tinyint(1) NOT NULL DEFAULT '0',
  `can_insert` tinyint(1) NOT NULL DEFAULT '0',
  `can_edit` tinyint(1) NOT NULL DEFAULT '0',
  `can_delete` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_permissions`
--

INSERT INTO `admin_permissions` (`id`, `admin_id`, `module_key`, `can_read`, `can_insert`, `can_edit`, `can_delete`) VALUES
(1, 6, 'notices', 1, 1, 1, 0),
(2, 6, 'admissions', 1, 1, 0, 0),
(3, 6, 'classes', 1, 1, 1, 0),
(4, 6, 'faculty', 1, 0, 0, 0),
(5, 6, 'holidays', 1, 1, 1, 0),
(6, 6, 'exam_schedule', 1, 1, 1, 0),
(7, 6, 'downloads', 1, 1, 1, 0),
(8, 6, 'gallery', 1, 1, 1, 0),
(9, 6, 'accounts', 0, 0, 0, 0),
(10, 6, 'settings', 0, 0, 0, 0),
(11, 6, 'users', 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('super_admin','admin','editor','accounts','moderator') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'editor',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(5, 'admin', 'mdroky2016s.s.c@gmail.com', '$2y$10$q5XQIYp.imnZj8bCKMQvT.PjpYAEra.SE85Yjsl8clIk8Vhw3DAzC', 'ABDUR RAHMAN ROKY', 'super_admin', 1, '2026-11-30 19:43:58', '2026-08-19 09:02:04', '2026-11-30 13:43:58'),
(6, 'moderator', 'm@gmail.com', '$2y$10$oRpcubRRW3X9d12kBxchueJQstXCwbLjA8ksSAsYxgFF35QvVSQPW', 'abd', 'moderator', 1, '2026-10-15 18:08:11', '2026-09-01 18:37:24', '2026-10-15 12:08:11');

-- --------------------------------------------------------

--
-- Table structure for table `admissions`
--

CREATE TABLE `admissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `app_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_name_bn` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_name_en` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dob` date NOT NULL,
  `gender` enum('male','female','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `religion` enum('islam','hinduism','christianity','buddhism','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'islam',
  `blood_group` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `apply_class_id` int(10) UNSIGNED NOT NULL,
  `prev_school` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_cert_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `father_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mother_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `father_occupation` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mother_occupation` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_phone` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guardian_email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `father_nid` varchar(17) COLLATE utf8mb4_unicode_ci NOT NULL,
  `annual_income` enum('low','medium','high','higher') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `upazila` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `post_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scholarship_apply` tinyint(1) NOT NULL DEFAULT '0',
  `hear_about` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_cert_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected','enrolled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `source` enum('website','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'website',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admissions`
--

INSERT INTO `admissions` (`id`, `app_no`, `student_name_bn`, `student_name_en`, `dob`, `gender`, `religion`, `blood_group`, `apply_class_id`, `prev_school`, `birth_cert_no`, `father_name`, `mother_name`, `father_occupation`, `mother_occupation`, `guardian_phone`, `guardian_email`, `father_nid`, `annual_income`, `address`, `district`, `upazila`, `post_code`, `scholarship_apply`, `hear_about`, `remarks`, `photo_path`, `birth_cert_path`, `status`, `source`, `reviewed_by`, `reviewed_at`, `review_note`, `ip_address`, `created_at`, `updated_at`) VALUES
(1, 'KMA-2026-0001', 'md arif hossain', 'Arif', '2020-11-19', 'male', 'islam', 'B+', 3, '14no primary school', '20005167852121789', 'kasem', 'halima', 'business', 'homemaker', '01445783690', 'kasem@gmail.com', '1254863892', 'medium', 'খলিল মেম্বার বাড়ির রোড়, জালাল সারেং জামে মসজিদ, চরজুবলী, মধ্যম বাগ্যা, সুবর্ণচর, নোয়াখালী।', 'নোয়াখালী', 'সুবর্ণচর', '3812', 1, 'social', 'document ki ki lagbe?', 'photo_1788289465_005bde83.jpeg', 'cert_1788289465_df74d1ef.jpeg', 'enrolled', 'website', 5, '2026-09-02 01:06:04', 'admission done', '::1', '2026-09-01 19:04:25', '2026-09-01 19:06:04'),
(2, 'KMA-2026-0002', 'abdullah', 'mia', '2017-02-09', 'male', 'islam', 'O+', 6, 'ak primary school', '12453698745213658', 'soikat', 'rokiya', 'Probashi', 'homemaker', '01536546981', 'soikat@gmail.com', '253644789952', 'higher', 'middle bagga, ward-04, Pankhar bazer, charjabbar', 'noakhali', 'subarnachar', '3812', 1, 'banner', 'test adminssion', 'photo_1789756930_b3280419.png', 'cert_1789756930_68302202.jpeg', 'rejected', 'website', 5, '2026-09-19 00:53:33', 'in this time class five donot start it.', '::1', '2026-09-18 18:42:10', '2026-09-18 18:53:33');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_key` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_name_en` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `age_range` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `total_seats` smallint(6) NOT NULL DEFAULT '60',
  `sort_order` tinyint(4) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class_key`, `class_name`, `class_name_en`, `age_range`, `description`, `total_seats`, `sort_order`, `is_active`) VALUES
(1, 'pk', 'প্রাক-প্রাথমিক', 'Pre-Primary', '৪–৫ বছর', 'খেলার ছলে শেখার মাধ্যমে মৌলিক দক্ষতা অর্জন।', 60, 0, 1),
(2, 'c1', 'প্রথম শ্রেণি', 'Class One', '৫–৬ বছর', 'জাতীয় পাঠ্যক্রম অনুসরণ করে মূল বিষয়ে ভিত্তি গড়ে তোলা।', 60, 1, 1),
(3, 'c2', 'দ্বিতীয় শ্রেণি', 'Class Two', '৬–৭ বছর', 'ভাষাগত দক্ষতা ও বিজ্ঞান সচেতনতা বিকাশ।', 50, 2, 1),
(4, 'c3', 'তৃতীয় শ্রেণি', 'Class Three', '৭–৮ বছর', 'পূর্ণাঙ্গ বিষয় পাঠদান ও মানসিক বিকাশ।', 50, 3, 1),
(5, 'c4', 'চতুর্থ শ্রেণি', 'Class Four', '৮–৯ বছর', 'পঞ্চম শ্রেণির প্রস্তুতিপর্ব।', 40, 4, 1),
(6, 'c5', 'পঞ্চম শ্রেণি', 'Class Five', '৯–১০ বছর', 'PECE প্রস্তুতি শ্রেণি।', 40, 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `class_routines`
--

CREATE TABLE `class_routines` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` tinyint(4) NOT NULL,
  `period_no` tinyint(4) NOT NULL,
  `period_type` enum('assembly','subject','break') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'subject',
  `subject_id` int(10) UNSIGNED DEFAULT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `teacher_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` tinyint(4) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_subjects`
--

INSERT INTO `class_subjects` (`id`, `class_id`, `subject_id`, `teacher_name`, `sort_order`) VALUES
(1, 1, 1, 'মোছা. শাহিদা পারভীন', 0),
(2, 1, 2, 'মোছা. সুমাইয়া বেগম', 1),
(3, 1, 3, 'মো. কামরুল ইসলাম', 2),
(4, 1, 6, 'মোছা. নাসরিন আক্তার', 3),
(5, 2, 1, 'মোছা. শাহিদা পারভীন', 0),
(6, 2, 2, 'মো. জাহিদ হাসান', 1),
(7, 2, 3, 'মো. কামরুল ইসলাম', 2),
(8, 2, 6, 'মোছা. নাসরিন আক্তার', 3),
(9, 3, 1, 'মোছা. শাহিদা পারভীন', 0),
(10, 3, 2, 'মো. জাহিদ হাসান', 1),
(11, 3, 3, 'মো. কামরুল ইসলাম', 2),
(12, 3, 5, 'মোছা. নাসরিন আক্তার', 3),
(13, 3, 6, 'মোছা. নাসরিন আক্তার', 4),
(14, 4, 1, 'মোছা. শাহিদা পারভীন', 0),
(15, 4, 2, 'মো. জাহিদ হাসান', 1),
(16, 4, 3, 'মো. আবদুর রহিম', 2),
(17, 4, 5, 'মোছা. নাসরিন আক্তার', 3),
(18, 4, 6, 'মোছা. নাসরিন আক্তার', 4),
(19, 4, 7, 'মো. জাহিদ হাসান', 5),
(20, 5, 1, 'মোছা. শাহিদা পারভীন', 0),
(21, 5, 2, 'মো. জাহিদ হাসান', 1),
(22, 5, 3, 'মো. আবদুর রহিম', 2),
(23, 5, 4, 'মো. কামরুল ইসলাম', 3),
(24, 5, 5, 'মোছা. নাসরিন আক্তার', 4),
(25, 5, 6, 'মোছা. নাসরিন আক্তার', 5),
(26, 5, 7, 'মো. জাহিদ হাসান', 6),
(27, 6, 1, 'মোছা. শাহিদা পারভীন', 0),
(28, 6, 2, 'মো. জাহিদ হাসান', 1),
(29, 6, 3, 'মো. আবদুর রহিম', 2),
(30, 6, 4, 'মো. কামরুল ইসলাম', 3),
(31, 6, 5, 'মোছা. নাসরিন আক্তার', 4),
(32, 6, 6, 'মোছা. নাসরিন আক্তার', 5),
(33, 6, 7, 'মো. জাহিদ হাসান', 6),
(34, 6, 9, 'মো. রফিকুল ইসলাম', 7),
(35, 1, 4, 'mohin uddin', 4);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `relation` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_method` enum('phone','email','whatsapp') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'phone',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `downloads`
--

CREATE TABLE `downloads` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` enum('routine','syllabus','exam_schedule','holiday','form','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `class_id` int(10) UNSIGNED DEFAULT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pdf',
  `download_count` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `uploaded_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `exam_type` enum('first_term','mid_term','annual','monthly') COLLATE utf8mb4_unicode_ci NOT NULL,
  `exam_date` date NOT NULL,
  `day_name` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` int(10) UNSIGNED DEFAULT NULL,
  `subject_label` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `time_start` time DEFAULT NULL,
  `time_end` time DEFAULT NULL,
  `full_marks` smallint(6) DEFAULT NULL,
  `mark_type` enum('full','half','oral','practical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full',
  `class_id` int(10) UNSIGNED NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` smallint(6) NOT NULL DEFAULT '2026',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` tinyint(4) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_schedules`
--

INSERT INTO `exam_schedules` (`id`, `exam_type`, `exam_date`, `day_name`, `subject_id`, `subject_label`, `time_start`, `time_end`, `full_marks`, `mark_type`, `class_id`, `notes`, `year`, `is_active`, `sort_order`) VALUES
(1, 'first_term', '2026-03-10', NULL, 1, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 1),
(2, 'first_term', '2026-03-11', NULL, 2, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 2),
(3, 'first_term', '2026-03-12', NULL, 3, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 3),
(4, 'first_term', '2026-03-10', NULL, 1, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 1),
(5, 'first_term', '2026-03-11', NULL, 2, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 2),
(6, 'first_term', '2026-03-12', NULL, 3, NULL, '10:00:00', '12:00:00', 100, 'full', 2, NULL, 2026, 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `faculty`
--

CREATE TABLE `faculty` (
  `id` int(10) UNSIGNED NOT NULL,
  `name_bn` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `designation` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('administration','teacher','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'teacher',
  `education` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `experience` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `portfolio_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `sort_order` smallint(6) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `uploaded_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty`
--

INSERT INTO `faculty` (`id`, `name_bn`, `name_en`, `designation`, `category`, `education`, `experience`, `photo_path`, `email`, `phone`, `portfolio_url`, `bio`, `sort_order`, `is_active`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 'abdur rahman roky', 'abdur rahman roky', 'Owner', 'administration', 'BSc in CSE', '4', 'faculty_1792063856_0525e9.png', 'arr@gmail.com', '0175463871', 'https://xeonipi.github.io/CodeWithRoky/', 'শিক্ষার আলো ছড়িয়ে দেওয়ার মহৎ লক্ষ্যকে সামনে রেখে খলিল উল্ল্যাহ মেমোরিয়াল একাডেমি প্রতিষ্ঠার সিদ্ধান্ত নেওয়া হয় ২৯ অক্টোবর ২০২৫ সালে। ০৩ নভেম্বর ২০২৫ তারিখে প্রস্তাবটি সামাজিক পর্যায়ে উপস্থাপন করা হয়। ০৯ নভেম্বর ২০২৫ তারিখে চূড়ান্ত সিদ্ধান্ত গৃহীত হয় এবং ২০২৬ সাল থেকে একাডেমিক কার্যক্রম শুরু হয়।\r\n\r\nপ্রতিষ্ঠাতা অ্যাডভোকেট মো. হারুন উর রশীদ হারুন এবং আব্দুর রহমান রকির অক্লান্ত প্রচেষ্টায় আজ এই বিদ্যালয় থেকে মেধাবী শিক্ষার্থীরা উজ্জ্বল ভবিষ্যতের পথে এগিয়ে যাচ্ছে।', 1, 1, 5, '2026-09-01 18:40:40', '2026-10-15 11:30:56'),
(2, 'মোঃ মহিনউদ্দিন', 'Md. Mohin Uddin', 'Head Master', 'teacher', 'Alim Pass', '6', 'faculty_1788288892_554cc7.jpg', 'mu@gmail.com', '01554639871', '', 'There is now a time-based compatibility policy for AGP and Android Studio. Each Android Studio version will support AGP versions released within the previous 3 years. AGP versions older than 3 years will no longer be supported in newer Android Studio versions. If your project\'s AGP version is incompatible, Android Studio will require you to update AGP.', 1, 1, 5, '2026-09-01 18:54:52', '2026-11-06 19:11:21'),
(3, 'abdur rahman roky', 'abdur rahman roky', 'Head Master', 'staff', 'BSc in CSE', '4', 'faculty_1792066190_5d0da4.png', 'arr@gmail.com', '0175463871', 'https://xeonipi.github.io/CodeWithRoky/', 'text', 0, 1, 6, '2026-10-15 12:09:50', '2026-10-15 12:09:50');

-- --------------------------------------------------------

--
-- Table structure for table `fee_invoices`
--

CREATE TABLE `fee_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `period_label` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  `discount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `total` decimal(14,2) NOT NULL,
  `status` enum('open','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `remark` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_invoices`
--

INSERT INTO `fee_invoices` (`id`, `invoice_no`, `student_id`, `invoice_date`, `due_date`, `period_label`, `subtotal`, `discount`, `total`, `status`, `voucher_id`, `remark`, `idempotency_key`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'FEE-2026-00001', 1, '2026-11-30', '2026-12-01', 'december 2026', '300.00', '50.00', '250.00', 'open', 8, 'Mr. Karim', '899a5bb259b0003a106ae227eb9eaaf5', 5, '2026-11-30 14:33:25', '2026-11-30 14:33:25');

-- --------------------------------------------------------

--
-- Table structure for table `fee_invoice_items`
--

CREATE TABLE `fee_invoice_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `head_id` int(10) UNSIGNED NOT NULL,
  `head_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_invoice_items`
--

INSERT INTO `fee_invoice_items` (`id`, `invoice_id`, `head_id`, `head_name`, `description`, `amount`) VALUES
(1, 1, 3, 'Exam Fee', 'full pay', '300.00');

-- --------------------------------------------------------

--
-- Table structure for table `fee_payments`
--

CREATE TABLE `fee_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `receipt_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remark` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('posted','reversed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `reversal_voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `idempotency_key` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_payment_allocations`
--

CREATE TABLE `fee_payment_allocations` (
  `id` int(10) UNSIGNED NOT NULL,
  `payment_id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` smallint(6) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `uploaded_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `caption`, `image_path`, `category`, `sort_order`, `is_active`, `uploaded_by`, `created_at`) VALUES
(4, 'আপনার আবেদন আমরা পেয়েছি। ৪৮ ঘণ্টার মধ্যে আপনার মোবাইলে কল করা হবে।', 'আপনার আবেদন আমরা পেয়েছি। ৪৮ ঘণ্টার মধ্যে আপনার মোবাইলে কল করা হবে।', 'gallery_1789757294_66b76d.jpg', 'sports', 1, 1, 5, '2026-09-18 18:48:14');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `type` enum('govt','school','exam','event') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'govt',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `duration` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` smallint(6) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `title`, `description`, `type`, `start_date`, `end_date`, `duration`, `year`, `is_active`) VALUES
(1, 'ইংরেজি নববর্ষ', '', 'govt', '2026-01-01', '2026-01-03', '৩ দিন', 2026, 1),
(2, 'শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস', NULL, 'govt', '2026-02-21', '2026-02-21', '১ দিন', 2026, 1),
(3, 'ঐতিহাসিক ৭ই মার্চ দিবস', NULL, 'govt', '2026-03-07', '2026-03-07', '১ দিন', 2026, 1),
(4, 'বঙ্গবন্ধুর জন্মবার্ষিকী ও জাতীয় শিশু দিবস', NULL, 'govt', '2026-03-17', '2026-03-17', '১ দিন', 2026, 1),
(5, 'মহান স্বাধীনতা ও জাতীয় দিবস', NULL, 'govt', '2026-03-26', '2026-03-26', '১ দিন', 2026, 1),
(6, 'পহেলা বৈশাখ – বাংলা নববর্ষ', NULL, 'govt', '2026-04-14', '2026-04-14', '১ দিন', 2026, 1),
(7, 'মে দিবস – আন্তর্জাতিক শ্রম দিবস', NULL, 'govt', '2026-05-01', '2026-05-01', '১ দিন', 2026, 1),
(8, 'বার্ষিক পুরস্কার বিতরণী ও সাংস্কৃতিক অনুষ্ঠান', NULL, 'event', '2026-05-28', '2026-05-28', '১ দিন', 2026, 1),
(9, 'ঈদুল আযহার বিদ্যালয় ছুটি', NULL, 'school', '2026-06-10', '2026-06-18', '৯ দিন', 2026, 1),
(10, 'জাতীয় শোক দিবস', NULL, 'govt', '2026-08-15', '2026-08-15', '১ দিন', 2026, 1),
(11, 'বিদ্যালয় বার্ষিক ক্রীড়া প্রতিযোগিতা', NULL, 'event', '2026-09-05', '2026-09-05', '১ দিন', 2026, 1),
(12, 'জেলহত্যা দিবস', NULL, 'govt', '2026-11-03', '2026-11-03', '১ দিন', 2026, 1),
(13, 'মহান বিজয় দিবস', NULL, 'govt', '2026-12-16', '2026-12-16', '১ দিন', 2026, 1),
(14, 'শীতকালীন ছুটি', NULL, 'school', '2026-12-22', '2026-12-31', '১০ দিন', 2026, 1);

-- --------------------------------------------------------

--
-- Table structure for table `inv_categories`
--

CREATE TABLE `inv_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_type` enum('consumable','resale','fixed_asset') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'consumable',
  `inventory_account_id` int(10) UNSIGNED NOT NULL,
  `default_expense_head_id` int(10) UNSIGNED DEFAULT NULL,
  `default_income_head_id` int(10) UNSIGNED DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_categories`
--

INSERT INTO `inv_categories` (`id`, `code`, `name`, `item_type`, `inventory_account_id`, `default_expense_head_id`, `default_income_head_id`, `description`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'STATIONERY', 'Stationery', 'consumable', 5, 16, NULL, NULL, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(2, 'BOOKS', 'Books', 'resale', 5, 16, 6, NULL, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(3, 'FURNITURE', 'Furniture', 'fixed_asset', 6, NULL, NULL, NULL, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(4, 'COMPUTER', 'Computer Equipment', 'fixed_asset', 6, NULL, NULL, NULL, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32'),
(5, 'ELECTRONICS', 'Electronics', 'fixed_asset', 6, NULL, NULL, NULL, 1, NULL, '2026-11-09 18:52:32', '2026-11-09 18:52:32');

-- --------------------------------------------------------

--
-- Table structure for table `inv_documents`
--

CREATE TABLE `inv_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `doc_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_type` enum('purchase','purchase_return','issue','sale','adjustment','opening_stock') COLLATE utf8mb4_unicode_ci NOT NULL,
  `doc_date` date NOT NULL,
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `party_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ref_doc_id` int(10) UNSIGNED DEFAULT NULL,
  `reference_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `head_id` int(10) UNSIGNED DEFAULT NULL,
  `account_id` int(10) UNSIGNED DEFAULT NULL,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('posted','reversed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `reversal_voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `idempotency_key` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_documents`
--

INSERT INTO `inv_documents` (`id`, `doc_no`, `doc_type`, `doc_date`, `supplier_id`, `student_id`, `party_name`, `ref_doc_id`, `reference_no`, `head_id`, `account_id`, `paid_amount`, `total_amount`, `reason`, `status`, `voucher_id`, `reversal_voucher_id`, `idempotency_key`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'PUR-2026-00001', 'purchase', '2026-11-30', 1, NULL, NULL, NULL, '2102112', NULL, 2, '3300.00', '3300.00', 'keya book', 'posted', 3, NULL, '9e47cb9d047c2fb5956e67b6afd5b60c', 5, '2026-11-30 14:08:47', '2026-11-30 14:08:47'),
(2, 'PUR-2026-00002', 'purchase', '2026-11-30', 1, NULL, NULL, NULL, '2102112', NULL, 2, '3300.00', '3300.00', 'ifty books', 'posted', 4, NULL, '65a759c8453a17f5c37290ad7710f443', 5, '2026-11-30 14:13:06', '2026-11-30 14:13:06'),
(3, 'PUR-2026-00003', 'purchase', '2026-11-28', 1, NULL, NULL, NULL, '2102142', NULL, NULL, '0.00', '1800.00', 'ifty books', 'posted', 5, NULL, '4b88836963b4d6d1f2a18a144333c8f6', 5, '2026-11-30 14:17:08', '2026-11-30 14:17:08');

-- --------------------------------------------------------

--
-- Table structure for table `inv_document_items`
--

CREATE TABLE `inv_document_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `doc_id` int(10) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `qty` decimal(14,3) NOT NULL,
  `unit_cost` decimal(14,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `sale_unit_price` decimal(14,2) DEFAULT NULL,
  `sale_total` decimal(14,2) DEFAULT NULL,
  `ref_item_id` int(10) UNSIGNED DEFAULT NULL,
  `system_qty` decimal(14,3) DEFAULT NULL,
  `counted_qty` decimal(14,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_document_items`
--

INSERT INTO `inv_document_items` (`id`, `doc_id`, `item_id`, `qty`, `unit_cost`, `line_total`, `sale_unit_price`, `sale_total`, `ref_item_id`, `system_qty`, `counted_qty`) VALUES
(1, 1, 1, '15.000', '220.00', '3300.00', NULL, NULL, NULL, NULL, NULL),
(2, 2, 2, '15.000', '220.00', '3300.00', NULL, NULL, NULL, NULL, NULL),
(3, 3, 3, '15.000', '120.00', '1800.00', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inv_items`
--

CREATE TABLE `inv_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `sku` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pcs',
  `min_stock` decimal(14,3) NOT NULL DEFAULT '0.000',
  `sale_price` decimal(14,2) DEFAULT NULL,
  `qty_on_hand` decimal(14,3) NOT NULL DEFAULT '0.000',
  `stock_value` decimal(14,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_items`
--

INSERT INTO `inv_items` (`id`, `category_id`, `sku`, `name`, `unit`, `min_stock`, `sale_price`, `qty_on_hand`, `stock_value`, `description`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 2, 'EN-L0', 'English Phonics L0', 'pcs', '2.000', '150.00', '15.000', '3300.00', 'Level zero English book', 1, 5, '2026-11-09 19:26:00', '2026-11-30 14:10:07'),
(2, 2, 'BN-L0', 'Bangla Phonics L0', 'pcs', '2.000', '150.00', '15.000', '3300.00', 'Level zero Bangla book', 1, 5, '2026-11-30 14:11:59', '2026-11-30 14:13:06'),
(3, 2, 'MT-L0', 'Math Phonics L0', 'pcs', '2.000', '190.00', '15.000', '1800.00', 'Math books', 1, 5, '2026-11-30 14:16:05', '2026-11-30 14:17:08');

-- --------------------------------------------------------

--
-- Table structure for table `inv_stock_movements`
--

CREATE TABLE `inv_stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `doc_id` int(10) UNSIGNED NOT NULL,
  `movement_type` enum('purchase','purchase_return','issue','sale','adjustment','opening','reversal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `movement_date` date NOT NULL,
  `qty_change` decimal(14,3) NOT NULL,
  `value_change` decimal(14,2) NOT NULL,
  `qty_after` decimal(14,3) NOT NULL,
  `value_after` decimal(14,2) NOT NULL,
  `voucher_id` int(10) UNSIGNED DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_stock_movements`
--

INSERT INTO `inv_stock_movements` (`id`, `item_id`, `doc_id`, `movement_type`, `movement_date`, `qty_change`, `value_change`, `qty_after`, `value_after`, `voucher_id`, `note`, `created_by`, `created_at`) VALUES
(1, 1, 1, 'purchase', '2026-11-30', '15.000', '3300.00', '15.000', '3300.00', 3, 'PUR-2026-00001', 5, '2026-11-30 14:08:47'),
(2, 2, 2, 'purchase', '2026-11-30', '15.000', '3300.00', '15.000', '3300.00', 4, 'PUR-2026-00002', 5, '2026-11-30 14:13:06'),
(3, 3, 3, 'purchase', '2026-11-28', '15.000', '1800.00', '15.000', '1800.00', 5, 'PUR-2026-00003', 5, '2026-11-30 14:17:08');

-- --------------------------------------------------------

--
-- Table structure for table `inv_suppliers`
--

CREATE TABLE `inv_suppliers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inv_suppliers`
--

INSERT INTO `inv_suppliers` (`id`, `name`, `phone`, `email`, `address`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'BookBuyBD', '01601-007703', 'bookbuybd@gmail.com', 'P9MP+G6G, Dhaka 1205, Bangladesh', 1, 5, '2026-11-09 19:20:25', '2026-11-09 19:20:25');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('exam','notice','holiday','event','general') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `notice_date` date NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_pinned` tinyint(1) NOT NULL DEFAULT '0',
  `views` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `title`, `content`, `category`, `notice_date`, `file_path`, `is_active`, `is_pinned`, `views`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'অর্ধ-বার্ষিক পরীক্ষার সময়সূচি প্রকাশিত হয়েছে', 'সকল শিক্ষার্থীকে জানানো যাচ্ছে যে, ২০২৬ সালের অর্ধ-বার্ষিক পরীক্ষার সময়সূচি প্রকাশিত হয়েছে। অফিস থেকে সংগ্রহ করতে বলা হচ্ছে।', 'exam', '2026-09-24', NULL, 1, 0, 4, 1, '2026-06-14 20:56:02', '2026-09-01 14:05:55'),
(2, '২০২৫-২৬ শিক্ষাবর্ষের ভর্তি কার্যক্রম শুরু', 'আসন সীমিত, দ্রুত ভর্তি নিশ্চিত করুন। বিস্তারিত জানতে অফিসে যোগাযোগ করুন।', 'notice', '2025-05-18', NULL, 1, 1, 1, 1, '2026-06-14 20:56:02', '2026-10-15 17:31:08'),
(3, 'ঈদুল আযহা উপলক্ষে ছুটি', '১০ জুন থেকে ১৮ জুন পর্যন্ত বিদ্যালয় বন্ধ থাকবে।', 'holiday', '2025-05-15', NULL, 1, 0, 0, 1, '2026-06-14 20:56:02', '2026-06-14 20:56:02'),
(4, 'বার্ষিক পুরস্কার বিতরণী অনুষ্ঠান', 'বার্ষিক পুরস্কার বিতরণী ও সাংস্কৃতিক অনুষ্ঠান আগামী ২৮ মে অনুষ্ঠিত হবে।', 'event', '2025-05-10', NULL, 1, 0, 0, 1, '2026-06-14 20:56:02', '2026-06-14 20:56:02'),
(5, 'মাসিক মূল্যায়ন পরীক্ষা', '২ জুন থেকে মাসিক মূল্যায়ন পরীক্ষা শুরু হবে।', 'exam', '2025-05-05', NULL, 1, 0, 0, 1, '2026-06-14 20:56:02', '2026-06-14 20:56:02'),
(6, 'অভিভাবক সমাবেশ', '২৫ মে রবিবার সকাল ১০টায় বিদ্যালয় মিলনায়তনে অভিভাবক সমাবেশ অনুষ্ঠিত হবে।', 'notice', '2025-05-01', NULL, 1, 0, 0, 1, '2026-06-14 20:56:02', '2026-06-14 20:56:02');

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `key_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`key_name`, `value`, `description`) VALUES
('admission_open', '1', '1=open, 0=closed'),
('current_year', '2026', 'Academic year'),
('footer_text', '', NULL),
('logo_path', 'assets/images/logo.jpg', NULL),
('meta_description', '', NULL),
('office_hours', 'শনিবার – বৃহস্পতিবার: সকাল ৮:০০ – দুপুর ১:৩০', 'Office hours'),
('school_address', 'খলিল মেম্বার বাড়ির রোড, পাংখার বাজার, চরজুবলী, সুবর্ণচর, নোয়াখালী, বাংলাদেশ।', 'Address'),
('school_email', 'info@kma.edu.bd', 'Email address'),
('school_email2', 'admission@gmail.com', NULL),
('school_facebook', 'https://www.facebook.com/KhalilullahMemorialAcademy', 'Facebook URL'),
('school_map_url', '', NULL),
('school_name_bn', 'খলিল উল্ল্যাহ মেমোরিয়াল একাডেমি', 'বিদ্যালয়ের বাংলা নাম'),
('school_name_en', 'Khalilullah Memorial Academy-(KMA)', 'School name in English'),
('school_phone', '+880 1601-751015', 'Phone number'),
('school_phone2', '+880 1581-903072', NULL),
('school_tagline', 'Modern Education, Timeless Values', NULL),
('school_whatsapp', '+8801866751015', 'WhatsApp number'),
('school_youtube', 'https://www.youtube.com/@KhalilullahMemorialAcademy', 'YouTube URL');

-- --------------------------------------------------------

--
-- Table structure for table `student_class_history`
--

CREATE TABLE `student_class_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED DEFAULT NULL,
  `section` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `roll_no` smallint(5) UNSIGNED DEFAULT NULL,
  `session_year` smallint(5) UNSIGNED DEFAULT NULL,
  `from_date` date NOT NULL,
  `to_date` date DEFAULT NULL,
  `reason` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_class_history`
--

INSERT INTO `student_class_history` (`id`, `student_id`, `class_id`, `section`, `roll_no`, `session_year`, `from_date`, `to_date`, `reason`, `changed_by`, `created_at`) VALUES
(1, 1, 3, '', NULL, 2026, '2026-09-02', NULL, 'Admitted', NULL, '2026-11-30 13:55:08');

-- --------------------------------------------------------

--
-- Table structure for table `student_documents`
--

CREATE TABLE `student_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `doc_type` enum('birth_certificate','transfer_certificate','report_card','medical','guardian_id','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `mime` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_notes`
--

CREATE TABLE `student_notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `category` enum('general','academic','behavior','health','achievement','guardian') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_profiles`
--

CREATE TABLE `student_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `student_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` int(10) UNSIGNED DEFAULT NULL,
  `section` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `roll_no` smallint(5) UNSIGNED DEFAULT NULL,
  `session_year` smallint(5) UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive','transferred','passed_out','dropped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `joined_on` date DEFAULT NULL,
  `emergency_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_phone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_relation` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medical_notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_profiles`
--

INSERT INTO `student_profiles` (`id`, `student_id`, `student_code`, `class_id`, `section`, `roll_no`, `session_year`, `status`, `joined_on`, `emergency_name`, `emergency_phone`, `emergency_relation`, `medical_notes`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'S-2026-0001', 3, '', NULL, 2026, 'active', '2026-09-02', NULL, NULL, NULL, NULL, NULL, '2026-11-30 13:55:08', '2026-11-30 13:55:08');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('core','religion','extra','optional') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'core',
  `color_class` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 's-bn',
  `sort_order` tinyint(4) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `code`, `name_bn`, `name_en`, `type`, `color_class`, `sort_order`, `is_active`) VALUES
(1, 'bn', 'বাংলা', 'Bangla', 'core', 's-bn', 0, 1),
(2, 'en', 'ইংরেজি', 'English', 'core', 's-en', 0, 1),
(3, 'math', 'গণিত', 'Math', 'core', 's-math', 0, 1),
(4, 'sci', 'বিজ্ঞান', 'Science', 'core', 's-sci', 0, 1),
(5, 'soc', 'সমাজ', 'Social Studies', 'core', 's-soc', 0, 1),
(6, 'rel', 'ধর্ম ও নৈতিক শিক্ষা', 'Religion & Moral', 'religion', 's-rel', 0, 1),
(7, 'ict', 'তথ্যপ্রযুক্তি', 'ICT', 'extra', 's-ict', 0, 1),
(8, 'art', 'চারুকলা', 'Art & Craft', 'extra', 's-art', 0, 1),
(9, 'pe', 'শারীরিক শিক্ষা', 'Physical Education', 'extra', 's-pe', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_chapters`
--

CREATE TABLE `syllabus_chapters` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `chapter_no` tinyint(4) NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `topics` text COLLATE utf8mb4_unicode_ci,
  `is_exam` tinyint(1) NOT NULL DEFAULT '0',
  `is_important` tinyint(1) NOT NULL DEFAULT '0',
  `book_title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `book_author` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remark` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `party_type` enum('student','faculty','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `faculty_id` int(10) UNSIGNED DEFAULT NULL,
  `party_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `invoice_no`, `type`, `category`, `amount`, `transaction_date`, `payment_method`, `remark`, `party_type`, `student_id`, `faculty_id`, `party_name`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'INV-2026-00001', 'income', 'admission_fee', '3000.00', '2026-09-01', 'cash', 'total amdission fees = 5700/-tk', 'student', 1, NULL, '', 5, '2026-09-01 19:07:13', '2026-09-01 19:07:13'),
(2, 'INV-2026-00002', 'expense', 'salary', '5000.00', '2026-09-01', 'cash', 'due = 3000/-tk', 'faculty', NULL, 2, '', 5, '2026-09-01 19:08:03', '2026-09-01 19:08:03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `acc_accounts`
--
ALTER TABLE `acc_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_account_code` (`code`),
  ADD UNIQUE KEY `uq_account_syskey` (`system_key`),
  ADD KEY `idx_account_group` (`group_id`);

--
-- Indexes for table `acc_audit_log`
--
ALTER TABLE `acc_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_audit_time` (`created_at`);

--
-- Indexes for table `acc_groups`
--
ALTER TABLE `acc_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_group_code` (`code`),
  ADD KEY `idx_group_parent` (`parent_id`);

--
-- Indexes for table `acc_heads`
--
ALTER TABLE `acc_heads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_head_code` (`code`),
  ADD UNIQUE KEY `uq_head_kind_name` (`head_kind`,`name`),
  ADD KEY `idx_head_account` (`account_id`);

--
-- Indexes for table `acc_sequences`
--
ALTER TABLE `acc_sequences`
  ADD PRIMARY KEY (`seq_key`,`seq_year`);

--
-- Indexes for table `acc_settings`
--
ALTER TABLE `acc_settings`
  ADD PRIMARY KEY (`key_name`);

--
-- Indexes for table `acc_vouchers`
--
ALTER TABLE `acc_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_voucher_no` (`voucher_no`),
  ADD UNIQUE KEY `uq_voucher_reverses` (`reverses_voucher_id`),
  ADD UNIQUE KEY `uq_voucher_legacy` (`legacy_transaction_id`),
  ADD KEY `idx_voucher_date` (`voucher_date`),
  ADD KEY `idx_voucher_type` (`voucher_type`),
  ADD KEY `idx_voucher_student` (`student_id`),
  ADD KEY `idx_voucher_faculty` (`faculty_id`),
  ADD KEY `idx_voucher_supplier` (`supplier_id`),
  ADD KEY `idx_voucher_source` (`source_type`,`source_id`),
  ADD KEY `fk_voucher_user` (`created_by`),
  ADD KEY `fk_voucher_revby` (`reversed_by_voucher_id`);

--
-- Indexes for table `acc_voucher_lines`
--
ALTER TABLE `acc_voucher_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_line_voucher` (`voucher_id`),
  ADD KEY `idx_line_account` (`account_id`),
  ADD KEY `idx_line_head` (`head_id`);

--
-- Indexes for table `admin_permissions`
--
ALTER TABLE `admin_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admin_module` (`admin_id`,`module_key`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `admissions`
--
ALTER TABLE `admissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `app_no` (`app_no`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_class` (`apply_class_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_key` (`class_key`);

--
-- Indexes for table `class_routines`
--
ALTER TABLE `class_routines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_routine` (`class_id`,`day_of_week`,`period_no`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_class_subj` (`class_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `downloads`
--
ALTER TABLE `downloads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_type` (`exam_type`),
  ADD KEY `idx_class_id` (`class_id`),
  ADD KEY `idx_subject_id` (`subject_id`);

--
-- Indexes for table `faculty`
--
ALTER TABLE `faculty`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `faculty_ibfk_admin` (`uploaded_by`);

--
-- Indexes for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feeinv_no` (`invoice_no`),
  ADD UNIQUE KEY `uq_feeinv_idem` (`idempotency_key`),
  ADD KEY `idx_feeinv_student` (`student_id`),
  ADD KEY `idx_feeinv_date` (`invoice_date`),
  ADD KEY `idx_feeinv_status` (`status`),
  ADD KEY `fk_feeinv_voucher` (`voucher_id`);

--
-- Indexes for table `fee_invoice_items`
--
ALTER TABLE `fee_invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feeitem_head` (`invoice_id`,`head_id`),
  ADD KEY `idx_feeitem_head` (`head_id`);

--
-- Indexes for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feepay_no` (`receipt_no`),
  ADD UNIQUE KEY `uq_feepay_idem` (`idempotency_key`),
  ADD KEY `idx_feepay_student` (`student_id`),
  ADD KEY `idx_feepay_date` (`payment_date`),
  ADD KEY `fk_feepay_account` (`account_id`),
  ADD KEY `fk_feepay_voucher` (`voucher_id`);

--
-- Indexes for table `fee_payment_allocations`
--
ALTER TABLE `fee_payment_allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_alloc` (`payment_id`,`invoice_id`),
  ADD KEY `idx_alloc_invoice` (`invoice_id`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_start_date` (`start_date`),
  ADD KEY `idx_year` (`year`);

--
-- Indexes for table `inv_categories`
--
ALTER TABLE `inv_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invcat_code` (`code`),
  ADD UNIQUE KEY `uq_invcat_name` (`name`),
  ADD KEY `fk_invcat_account` (`inventory_account_id`),
  ADD KEY `fk_invcat_exp` (`default_expense_head_id`),
  ADD KEY `fk_invcat_inc` (`default_income_head_id`);

--
-- Indexes for table `inv_documents`
--
ALTER TABLE `inv_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invdoc_no` (`doc_no`),
  ADD UNIQUE KEY `uq_invdoc_idem` (`idempotency_key`),
  ADD KEY `idx_invdoc_type_date` (`doc_type`,`doc_date`),
  ADD KEY `idx_invdoc_supplier` (`supplier_id`),
  ADD KEY `idx_invdoc_ref` (`ref_doc_id`),
  ADD KEY `fk_invdoc_student` (`student_id`),
  ADD KEY `fk_invdoc_head` (`head_id`),
  ADD KEY `fk_invdoc_account` (`account_id`),
  ADD KEY `fk_invdoc_voucher` (`voucher_id`);

--
-- Indexes for table `inv_document_items`
--
ALTER TABLE `inv_document_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_docitem_doc` (`doc_id`),
  ADD KEY `idx_docitem_item` (`item_id`),
  ADD KEY `idx_docitem_ref` (`ref_item_id`);

--
-- Indexes for table `inv_items`
--
ALTER TABLE `inv_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_item_sku` (`sku`),
  ADD KEY `idx_item_category` (`category_id`),
  ADD KEY `idx_item_name` (`name`);

--
-- Indexes for table `inv_stock_movements`
--
ALTER TABLE `inv_stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mov_item` (`item_id`,`id`),
  ADD KEY `idx_mov_doc` (`doc_id`),
  ADD KEY `idx_mov_date` (`movement_date`);

--
-- Indexes for table `inv_suppliers`
--
ALTER TABLE `inv_suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_name` (`name`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_notice_date` (`notice_date`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`key_name`);

--
-- Indexes for table `student_class_history`
--
ALTER TABLE `student_class_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sch_student` (`student_id`),
  ADD KEY `fk_sch_class` (`class_id`);

--
-- Indexes for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sd_student` (`student_id`);

--
-- Indexes for table `student_notes`
--
ALTER TABLE `student_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sn_student` (`student_id`,`id`);

--
-- Indexes for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sp_student` (`student_id`),
  ADD UNIQUE KEY `uq_sp_code` (`student_code`),
  ADD UNIQUE KEY `uq_sp_roll` (`class_id`,`session_year`,`section`,`roll_no`),
  ADD KEY `idx_sp_status` (`status`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `syllabus_chapters`
--
ALTER TABLE `syllabus_chapters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `idx_class_subj` (`class_id`,`subject_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_date` (`transaction_date`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_faculty` (`faculty_id`),
  ADD KEY `transactions_ibfk_admin` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `acc_accounts`
--
ALTER TABLE `acc_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `acc_audit_log`
--
ALTER TABLE `acc_audit_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `acc_groups`
--
ALTER TABLE `acc_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `acc_heads`
--
ALTER TABLE `acc_heads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `acc_vouchers`
--
ALTER TABLE `acc_vouchers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `acc_voucher_lines`
--
ALTER TABLE `acc_voucher_lines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `admin_permissions`
--
ALTER TABLE `admin_permissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `admissions`
--
ALTER TABLE `admissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `class_routines`
--
ALTER TABLE `class_routines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `downloads`
--
ALTER TABLE `downloads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `faculty`
--
ALTER TABLE `faculty`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_invoice_items`
--
ALTER TABLE `fee_invoice_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_payments`
--
ALTER TABLE `fee_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_payment_allocations`
--
ALTER TABLE `fee_payment_allocations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `inv_categories`
--
ALTER TABLE `inv_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `inv_documents`
--
ALTER TABLE `inv_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inv_document_items`
--
ALTER TABLE `inv_document_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inv_items`
--
ALTER TABLE `inv_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inv_stock_movements`
--
ALTER TABLE `inv_stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inv_suppliers`
--
ALTER TABLE `inv_suppliers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `student_class_history`
--
ALTER TABLE `student_class_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_documents`
--
ALTER TABLE `student_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_notes`
--
ALTER TABLE `student_notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_profiles`
--
ALTER TABLE `student_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `syllabus_chapters`
--
ALTER TABLE `syllabus_chapters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `acc_accounts`
--
ALTER TABLE `acc_accounts`
  ADD CONSTRAINT `fk_account_group` FOREIGN KEY (`group_id`) REFERENCES `acc_groups` (`id`);

--
-- Constraints for table `acc_groups`
--
ALTER TABLE `acc_groups`
  ADD CONSTRAINT `fk_group_parent` FOREIGN KEY (`parent_id`) REFERENCES `acc_groups` (`id`);

--
-- Constraints for table `acc_heads`
--
ALTER TABLE `acc_heads`
  ADD CONSTRAINT `fk_head_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`);

--
-- Constraints for table `acc_vouchers`
--
ALTER TABLE `acc_vouchers`
  ADD CONSTRAINT `fk_voucher_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`),
  ADD CONSTRAINT `fk_voucher_revby` FOREIGN KEY (`reversed_by_voucher_id`) REFERENCES `acc_vouchers` (`id`),
  ADD CONSTRAINT `fk_voucher_reverses` FOREIGN KEY (`reverses_voucher_id`) REFERENCES `acc_vouchers` (`id`),
  ADD CONSTRAINT `fk_voucher_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`),
  ADD CONSTRAINT `fk_voucher_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `inv_suppliers` (`id`),
  ADD CONSTRAINT `fk_voucher_user` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `acc_voucher_lines`
--
ALTER TABLE `acc_voucher_lines`
  ADD CONSTRAINT `fk_line_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`),
  ADD CONSTRAINT `fk_line_head` FOREIGN KEY (`head_id`) REFERENCES `acc_heads` (`id`),
  ADD CONSTRAINT `fk_line_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`);

--
-- Constraints for table `admin_permissions`
--
ALTER TABLE `admin_permissions`
  ADD CONSTRAINT `admin_permissions_ibfk_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admissions`
--
ALTER TABLE `admissions`
  ADD CONSTRAINT `admissions_ibfk_1` FOREIGN KEY (`apply_class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `admissions_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `class_routines`
--
ALTER TABLE `class_routines`
  ADD CONSTRAINT `class_routines_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_routines_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD CONSTRAINT `class_subjects_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_subjects_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `downloads`
--
ALTER TABLE `downloads`
  ADD CONSTRAINT `downloads_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `downloads_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD CONSTRAINT `exam_schedules_ibfk_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `faculty`
--
ALTER TABLE `faculty`
  ADD CONSTRAINT `faculty_ibfk_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  ADD CONSTRAINT `fk_feeinv_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`),
  ADD CONSTRAINT `fk_feeinv_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`);

--
-- Constraints for table `fee_invoice_items`
--
ALTER TABLE `fee_invoice_items`
  ADD CONSTRAINT `fk_feeitem_head` FOREIGN KEY (`head_id`) REFERENCES `acc_heads` (`id`),
  ADD CONSTRAINT `fk_feeitem_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `fee_invoices` (`id`);

--
-- Constraints for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD CONSTRAINT `fk_feepay_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`),
  ADD CONSTRAINT `fk_feepay_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`),
  ADD CONSTRAINT `fk_feepay_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`);

--
-- Constraints for table `fee_payment_allocations`
--
ALTER TABLE `fee_payment_allocations`
  ADD CONSTRAINT `fk_alloc_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `fee_invoices` (`id`),
  ADD CONSTRAINT `fk_alloc_payment` FOREIGN KEY (`payment_id`) REFERENCES `fee_payments` (`id`);

--
-- Constraints for table `gallery`
--
ALTER TABLE `gallery`
  ADD CONSTRAINT `gallery_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `inv_categories`
--
ALTER TABLE `inv_categories`
  ADD CONSTRAINT `fk_invcat_account` FOREIGN KEY (`inventory_account_id`) REFERENCES `acc_accounts` (`id`),
  ADD CONSTRAINT `fk_invcat_exp` FOREIGN KEY (`default_expense_head_id`) REFERENCES `acc_heads` (`id`),
  ADD CONSTRAINT `fk_invcat_inc` FOREIGN KEY (`default_income_head_id`) REFERENCES `acc_heads` (`id`);

--
-- Constraints for table `inv_documents`
--
ALTER TABLE `inv_documents`
  ADD CONSTRAINT `fk_invdoc_account` FOREIGN KEY (`account_id`) REFERENCES `acc_accounts` (`id`),
  ADD CONSTRAINT `fk_invdoc_head` FOREIGN KEY (`head_id`) REFERENCES `acc_heads` (`id`),
  ADD CONSTRAINT `fk_invdoc_ref` FOREIGN KEY (`ref_doc_id`) REFERENCES `inv_documents` (`id`),
  ADD CONSTRAINT `fk_invdoc_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`),
  ADD CONSTRAINT `fk_invdoc_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `inv_suppliers` (`id`),
  ADD CONSTRAINT `fk_invdoc_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`);

--
-- Constraints for table `inv_document_items`
--
ALTER TABLE `inv_document_items`
  ADD CONSTRAINT `fk_docitem_doc` FOREIGN KEY (`doc_id`) REFERENCES `inv_documents` (`id`),
  ADD CONSTRAINT `fk_docitem_item` FOREIGN KEY (`item_id`) REFERENCES `inv_items` (`id`);

--
-- Constraints for table `inv_items`
--
ALTER TABLE `inv_items`
  ADD CONSTRAINT `fk_item_category` FOREIGN KEY (`category_id`) REFERENCES `inv_categories` (`id`);

--
-- Constraints for table `inv_stock_movements`
--
ALTER TABLE `inv_stock_movements`
  ADD CONSTRAINT `fk_mov_doc` FOREIGN KEY (`doc_id`) REFERENCES `inv_documents` (`id`),
  ADD CONSTRAINT `fk_mov_item` FOREIGN KEY (`item_id`) REFERENCES `inv_items` (`id`);

--
-- Constraints for table `notices`
--
ALTER TABLE `notices`
  ADD CONSTRAINT `notices_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`);

--
-- Constraints for table `student_class_history`
--
ALTER TABLE `student_class_history`
  ADD CONSTRAINT `fk_sch_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `fk_sch_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`);

--
-- Constraints for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD CONSTRAINT `fk_sd_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`);

--
-- Constraints for table `student_notes`
--
ALTER TABLE `student_notes`
  ADD CONSTRAINT `fk_sn_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`);

--
-- Constraints for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD CONSTRAINT `fk_sp_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `fk_sp_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`);

--
-- Constraints for table `syllabus_chapters`
--
ALTER TABLE `syllabus_chapters`
  ADD CONSTRAINT `syllabus_chapters_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `syllabus_chapters_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_admin` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`),
  ADD CONSTRAINT `transactions_ibfk_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `transactions_ibfk_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
