-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 08, 2026 at 01:52 PM
-- Server version: 8.0.30
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `warnet_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `balance_transactions`
--

CREATE TABLE `balance_transactions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `type` enum('credit','debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `computer_id` bigint UNSIGNED NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `computers`
--

CREATE TABLE `computers` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `specs` text COLLATE utf8mb4_unicode_ci,
  `location` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hourly_rate` decimal(12,2) NOT NULL DEFAULT '5000.00',
  `status` enum('available','in_use','maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `computers`
--

INSERT INTO `computers` (`id`, `code`, `name`, `specs`, `location`, `hourly_rate`, `status`, `created_at`, `updated_at`) VALUES
(1, 'PC-01', 'Gaming Station 01', 'Intel Core i5 · RAM 16GB · GTX 1660', 'Meja 01', 5000.00, 'in_use', '2026-12-08 13:01:39', '2026-12-08 13:11:49'),
(2, 'PC-02', 'Gaming Station 02', 'Intel Core i5 · RAM 16GB · GTX 1660', 'Meja 02', 5000.00, 'in_use', '2026-12-08 13:01:39', '2026-12-08 13:42:56'),
(3, 'PC-03', 'Gaming Station 03', 'Intel Core i5 · RAM 16GB · GTX 1660', 'Meja 03', 5000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(4, 'PC-04', 'Gaming Station 04', 'Intel Core i5 · RAM 16GB · GTX 1660', 'Meja 04', 5000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(5, 'PC-05', 'Regular Station 05', 'Intel Core i3 · RAM 8GB', 'Meja 05', 4000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(6, 'PC-06', 'Regular Station 06', 'Intel Core i3 · RAM 8GB', 'Meja 06', 4000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(7, 'PC-07', 'Regular Station 07', 'Intel Core i3 · RAM 8GB', 'Meja 07', 4000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(8, 'PC-08', 'Regular Station 08', 'Intel Core i3 · RAM 8GB', 'Meja 08', 4000.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(9, 'PC-09', 'Office Station 09', 'Intel Core i3 · RAM 8GB', 'Meja 09', 3500.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(10, 'PC-10', 'Office Station 10', 'Intel Core i3 · RAM 8GB', 'Meja 10', 3500.00, 'available', '2026-12-08 13:01:39', '2026-12-08 13:01:39');

-- --------------------------------------------------------

--
-- Table structure for table `customer_balances`
--

CREATE TABLE `customer_balances` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `internet_packages`
--

CREATE TABLE `internet_packages` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration_minutes` int UNSIGNED NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `internet_packages`
--

INSERT INTO `internet_packages` (`id`, `name`, `duration_minutes`, `price`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Paket 1 Jam', 60, 5000.00, 'active', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(2, 'Paket 2 Jam', 120, 9000.00, 'active', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(3, 'Paket 3 Jam', 180, 13000.00, 'active', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(4, 'Paket 5 Jam', 300, 20000.00, 'active', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(5, 'Paket 10 Jam', 600, 35000.00, 'active', '2026-12-08 13:01:39', '2026-12-08 13:01:39');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `computer_id` bigint UNSIGNED NOT NULL,
  `package_id` bigint UNSIGNED DEFAULT NULL,
  `booking_id` bigint UNSIGNED DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `duration_seconds` int UNSIGNED DEFAULT NULL,
  `hourly_rate` decimal(12,2) NOT NULL DEFAULT '0.00',
  `package_price` decimal(12,2) DEFAULT NULL,
  `package_duration_minutes` int UNSIGNED DEFAULT NULL,
  `billing_type` enum('hourly','package') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hourly',
  `preferred_payment_method` enum('cash','qris') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('running','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'running',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `computer_id`, `package_id`, `booking_id`, `started_at`, `ended_at`, `duration_seconds`, `hourly_rate`, `package_price`, `package_duration_minutes`, `billing_type`, `preferred_payment_method`, `total_amount`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 5, NULL, '2026-12-08 20:11:49', NULL, NULL, 5000.00, 35000.00, 600, 'package', 'cash', 0.00, 'running', '2026-12-08 13:11:49', '2026-12-08 13:11:49'),
(2, 2, 2, 2, NULL, '2026-12-08 20:42:56', NULL, NULL, 5000.00, 9000.00, 120, 'package', 'qris', 0.00, 'running', '2026-12-08 13:42:56', '2026-12-08 13:42:56');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'app_name', 'NETZONE', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(2, 'currency', 'IDR', '2026-12-08 13:01:39', '2026-12-08 13:01:39'),
(3, 'timezone', 'Asia/Jakarta', '2026-12-08 13:01:39', '2026-12-08 13:01:39');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint UNSIGNED NOT NULL,
  `invoice_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('cash','qris','transfer','balance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `status` enum('pending','paid','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `invoice_no`, `session_id`, `user_id`, `amount`, `payment_method`, `status`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 'NZ-20261208-000001', 1, 1, 0.00, 'cash', 'pending', NULL, '2026-12-08 13:11:49', '2026-12-08 13:42:05'),
(2, 'NZ-20261208-000002', 2, 2, 0.00, 'qris', 'pending', NULL, '2026-12-08 13:42:56', '2026-12-08 13:42:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','customer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone`, `password_hash`, `role`, `avatar`, `status`, `created_at`, `updated_at`) VALUES
(1, 'viana', 'walkin_4697923e462a35a9', 'walkin_4697923e462a35a9@guest.netzone.local', NULL, '$2y$10$QcwRVqHsWMk6WJFvwvaqyegzUDKm2W4YVQDbpLEIw1x49ud1aL70W', 'customer', NULL, 'active', '2026-12-08 13:11:49', '2026-12-08 13:11:49'),
(2, 'VIVI', 'walkin_276051246340d565', 'walkin_276051246340d565@guest.netzone.local', NULL, '$2y$10$J4jmjBh56YUkfb8mWX93Nu3CAzX8bNROcJWg/TH208r6zdJtSsEIm', 'customer', NULL, 'active', '2026-12-08 13:42:56', '2026-12-08 13:42:56'),
(3, 'ayyas', 'ayyas', 'aprilianimemey139@gmail.com', '081272409276', '$2y$10$RrZ.N.4iTOHh9qftb0xx/eXHv1HP9LJeZHwHtsVP6ighQYdvK1ubK', 'admin', NULL, 'active', '2026-12-08 13:51:03', '2026-12-08 13:51:03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `balance_transactions`
--
ALTER TABLE `balance_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_balance_tx_user` (`user_id`,`created_at`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking_overlap` (`computer_id`,`status`,`starts_at`,`ends_at`),
  ADD KEY `idx_booking_user` (`user_id`,`status`);

--
-- Indexes for table `computers`
--
ALTER TABLE `computers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_computers_status` (`status`);

--
-- Indexes for table `customer_balances`
--
ALTER TABLE `customer_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `internet_packages`
--
ALTER TABLE `internet_packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_packages_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sessions_computer` (`computer_id`),
  ADD KEY `fk_sessions_package` (`package_id`),
  ADD KEY `fk_sessions_booking` (`booking_id`),
  ADD KEY `idx_sessions_status` (`status`,`started_at`),
  ADD KEY `idx_sessions_user` (`user_id`,`started_at`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `fk_transactions_session` (`session_id`),
  ADD KEY `idx_transactions_paid` (`paid_at`,`status`),
  ADD KEY `idx_transactions_user` (`user_id`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role_status` (`role`,`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `balance_transactions`
--
ALTER TABLE `balance_transactions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `computers`
--
ALTER TABLE `computers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `customer_balances`
--
ALTER TABLE `customer_balances`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `internet_packages`
--
ALTER TABLE `internet_packages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `balance_transactions`
--
ALTER TABLE `balance_transactions`
  ADD CONSTRAINT `fk_balance_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_computer` FOREIGN KEY (`computer_id`) REFERENCES `computers` (`id`),
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `customer_balances`
--
ALTER TABLE `customer_balances`
  ADD CONSTRAINT `fk_balances_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sessions_computer` FOREIGN KEY (`computer_id`) REFERENCES `computers` (`id`),
  ADD CONSTRAINT `fk_sessions_package` FOREIGN KEY (`package_id`) REFERENCES `internet_packages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_session` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
