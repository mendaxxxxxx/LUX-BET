-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 14, 2025 at 02:50 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `luxbet_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bonuses`
--

CREATE TABLE `bonuses` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('fixed','percentage') NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `wagering_requirement` int(11) NOT NULL DEFAULT 30,
  `code` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bonuses`
--

INSERT INTO `bonuses` (`id`, `name`, `type`, `value`, `wagering_requirement`, `code`, `is_active`, `created_at`) VALUES
(1, 'Welcome Bonus', 'fixed', 50.00, 35, 'WELCOME50', 1, '2025-09-14 04:27:00'),
(2, 'First Deposit Match', 'percentage', 100.00, 40, '', 1, '2025-09-14 04:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `url` varchar(2048) NOT NULL,
  `thumbnail` varchar(2048) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `requires_backend` tinyint(1) NOT NULL DEFAULT 0,
  `health_status` enum('Untested','Working','Error') NOT NULL DEFAULT 'Untested',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`id`, `name`, `url`, `thumbnail`, `is_active`, `requires_backend`, `health_status`, `created_at`) VALUES
(1, 'Big Bass Bonanza', '/Games/BigBassBonanza/index.html', '/public/ico/BigBassBonanza.png', 1, 1, 'Untested', '2025-09-14 04:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `payment_gateways`
--

CREATE TABLE `payment_gateways` (
  `id` varchar(50) NOT NULL,
  `details` varchar(255) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_gateways`
--

INSERT INTO `payment_gateways` (`id`, `details`, `is_enabled`) VALUES
('osko', 'BSB: 000-000 ACC: 123456789', 1),
('payID', 'casino@payid.com.au', 1);

-- --------------------------------------------------------

--
-- Table structure for table `referral_commissions`
--

CREATE TABLE `referral_commissions` (
  `id` int(11) NOT NULL,
  `referrer_id` int(11) NOT NULL,
  `referee_id` int(11) NOT NULL,
  `deposit_transaction_id` int(11) NOT NULL,
  `commission_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_settings`
--

CREATE TABLE `referral_settings` (
  `id` int(11) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `signup_bonus_amount` decimal(10,2) NOT NULL DEFAULT 5.00,
  `deposit_commission_rate` decimal(5,2) NOT NULL DEFAULT 5.00,
  `loyalty_points_per_referral` int(11) NOT NULL DEFAULT 50
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `referral_settings`
--

INSERT INTO `referral_settings` (`id`, `is_enabled`, `signup_bonus_amount`, `deposit_commission_rate`, `loyalty_points_per_referral`) VALUES
(1, 1, 5.00, 5.00, 50);

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('deposit','withdrawal','referral_commission','vip_reward') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','denied','paid') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('player','admin') NOT NULL DEFAULT 'player',
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bonus_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `wagering_requirement` decimal(10,2) NOT NULL DEFAULT 0.00,
  `wager_progress` decimal(10,2) NOT NULL DEFAULT 0.00,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `payment_detail` varchar(255) NOT NULL,
  `referral_code` varchar(10) DEFAULT NULL,
  `referred_by_id` int(11) DEFAULT NULL,
  `loyalty_points` int(11) NOT NULL DEFAULT 0,
  `vip_level_id` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `balance`, `bonus_balance`, `wagering_requirement`, `wager_progress`, `first_name`, `last_name`, `email`, `phone`, `payment_detail`, `referral_code`, `referred_by_id`, `loyalty_points`, `vip_level_id`, `created_at`) VALUES
(1, 'admin', '$2y$10$R.gP3O.MLG4c/aD54UqURO0wE6xKLqP9u0f3gI4/m.z2a.g5W.s9K', 'admin', '10000.00', '0.00', '0.00', '0.00', 'Admin', 'User', 'admin@lux-bet.com', '0400000000', 'admin@payid.com', 'LUXADMIN', NULL, 10000, 4, '2025-09-14 04:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `user_claimed_bonuses`
--

CREATE TABLE `user_claimed_bonuses` (
  `user_id` int(11) NOT NULL,
  `bonus_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vip_levels`
--

CREATE TABLE `vip_levels` (
  `id` int(11) NOT NULL,
  `level_name` varchar(100) NOT NULL,
  `points_required` int(11) NOT NULL,
  `reward_bonus_amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vip_levels`
--

INSERT INTO `vip_levels` (`id`, `level_name`, `points_required`, `reward_bonus_amount`) VALUES
(1, 'Bronze', 0, 0.00),
(2, 'Silver', 1000, 10.00),
(3, 'Gold', 5000, 50.00),
(4, 'Platinum', 20000, 250.00);

--
-- Indexes for dumped tables
--

ALTER TABLE `bonuses` ADD PRIMARY KEY (`id`);
ALTER TABLE `games` ADD PRIMARY KEY (`id`);
ALTER TABLE `payment_gateways` ADD PRIMARY KEY (`id`);
ALTER TABLE `referral_commissions` ADD PRIMARY KEY (`id`), ADD KEY `referrer_id` (`referrer_id`), ADD KEY `referee_id` (`referee_id`), ADD KEY `deposit_transaction_id` (`deposit_transaction_id`);
ALTER TABLE `referral_settings` ADD PRIMARY KEY (`id`);
ALTER TABLE `transactions` ADD PRIMARY KEY (`id`), ADD KEY `user_id` (`user_id`);
ALTER TABLE `users` ADD PRIMARY KEY (`id`), ADD UNIQUE KEY `username` (`username`), ADD UNIQUE KEY `email` (`email`), ADD UNIQUE KEY `referral_code` (`referral_code`), ADD KEY `referred_by_id` (`referred_by_id`), ADD KEY `vip_level_id` (`vip_level_id`);
ALTER TABLE `user_claimed_bonuses` ADD PRIMARY KEY (`user_id`,`bonus_id`), ADD KEY `bonus_id` (`bonus_id`);
ALTER TABLE `vip_levels` ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `bonuses` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
ALTER TABLE `games` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
ALTER TABLE `referral_commissions` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `referral_settings` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
ALTER TABLE `transactions` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `users` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
ALTER TABLE `vip_levels` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

ALTER TABLE `referral_commissions`
  ADD CONSTRAINT `referral_commissions_ibfk_1` FOREIGN KEY (`referrer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referral_commissions_ibfk_2` FOREIGN KEY (`referee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referral_commissions_ibfk_3` FOREIGN KEY (`deposit_transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`referred_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`vip_level_id`) REFERENCES `vip_levels` (`id`);
ALTER TABLE `user_claimed_bonuses`
  ADD CONSTRAINT `user_claimed_bonuses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_claimed_bonuses_ibfk_2` FOREIGN KEY (`bonus_id`) REFERENCES `bonuses` (`id`) ON DELETE CASCADE;
COMMIT;

