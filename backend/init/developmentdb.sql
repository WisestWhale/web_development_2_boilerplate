-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: mysql
-- Generation Time: Apr 06, 2026 at 12:39 PM
-- Server version: 12.0.2-MariaDB-ubu2404
-- PHP Version: 8.3.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `developmentdb`
--
CREATE DATABASE IF NOT EXISTS `developmentdb` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci;
USE `developmentdb`;

-- --------------------------------------------------------

--
-- Table structure for table `breaches`
--

DROP TABLE IF EXISTS `breaches`;
CREATE TABLE IF NOT EXISTS `breaches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `breach_name` varchar(255) NOT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `breach_date` date DEFAULT NULL,
  `pwn_count` int(11) DEFAULT 0,
  `severity` int(11) DEFAULT 1,
  `data_classes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_classes`)),
  `is_verified` tinyint(1) DEFAULT 0,
  `is_critical` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `breaches`
--

INSERT INTO `breaches` (`id`, `breach_name`, `domain`, `breach_date`, `pwn_count`, `severity`, `data_classes`, `is_verified`, `is_critical`, `created_at`) VALUES
(1, 'Odido.nl', 'odido.nl', '2026-03-04', 1, 1, '[\"Email\",\"Passwords\"]', 1, 1, '2026-03-04 13:33:34');

-- --------------------------------------------------------

--
-- Table structure for table `monitors`
--

DROP TABLE IF EXISTS `monitors`;
CREATE TABLE IF NOT EXISTS `monitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_checked` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_email_unique` (`user_id`,`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `risk_scores`
--

DROP TABLE IF EXISTS `risk_scores`;
CREATE TABLE IF NOT EXISTS `risk_scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `score` int(11) DEFAULT 0,
  `risk_level` enum('LOW','MEDIUM','HIGH') DEFAULT 'LOW',
  `calculated_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `risk_scores_user_id_fk` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `risk_scores`
--

INSERT INTO `risk_scores` (`id`, `user_id`, `score`, `risk_level`, `calculated_at`) VALUES
(9, 2, 30, 'LOW', '2026-04-06 12:38:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`) VALUES
(2, 'hamzasultan610@gmail.com', '$2y$12$8nEUBuLGvr1bktH98mgmJ.KPwKcmzza0VoVHx6uUqH6t7F0yz748a', 'admin', '2026-03-04 13:31:25');

-- --------------------------------------------------------

--
-- Table structure for table `user_breaches`
--

DROP TABLE IF EXISTS `user_breaches`;
CREATE TABLE IF NOT EXISTS `user_breaches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `breach_id` int(11) NOT NULL,
  `checked_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `breach_id` (`breach_id`),
  KEY `user_breaches_user_id_fk` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `user_breaches`
--

INSERT INTO `user_breaches` (`id`, `user_id`, `email`, `breach_id`, `checked_at`) VALUES
(1, 2, 'hamzasultan610@gmail.com', 1, '2026-03-04 13:33:34');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `monitors`
--
ALTER TABLE `monitors`
  ADD CONSTRAINT `monitors_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `risk_scores`
--
ALTER TABLE `risk_scores`
  ADD CONSTRAINT `risk_scores_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_breaches`
--
ALTER TABLE `user_breaches`
  ADD CONSTRAINT `user_breaches_ibfk_2` FOREIGN KEY (`breach_id`) REFERENCES `breaches` (`id`),
  ADD CONSTRAINT `user_breaches_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
