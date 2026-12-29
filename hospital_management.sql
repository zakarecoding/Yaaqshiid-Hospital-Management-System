-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 29, 2026 at 07:04 PM
-- Server version: 10.11.20-MariaDB
-- PHP Version: 8.3.38

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hospital_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `appointment_date` datetime NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Completed','Cancelled') DEFAULT 'Pending',
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `reason`, `status`, `description`) VALUES
(4, 5, 6, '2026-12-29 23:43:00', NULL, 'Completed', 'i am waiting a doctor'),
(7, 8, 4, '2026-12-29 12:35:00', NULL, 'Approved', 'waxaa sugayaa dhaqtarka');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`, `description`, `created_at`) VALUES
(1, 'Pediatrics', 'Treatment of heart diseases', '2026-12-26 03:07:45'),
(2, 'Cardiology', 'Treatment of heart diseases', '2026-12-26 03:36:03'),
(3, 'Pediatrics', 'Healthcare for children', '2026-12-26 03:36:03'),
(4, 'Dentistry', 'Treatment of teeth and oral diseases', '2026-12-26 03:36:03'),
(5, 'Neurology', 'Treatment of brain and nerve disorders', '2026-12-26 03:36:03'),
(6, 'Emergency', 'Urgent medical care', '2026-12-26 03:36:03'),
(7, 'Surgery', 'Surgical operations', '2026-12-26 03:36:03'),
(8, 'Dermatology', 'Treatment of skin diseases', '2026-12-26 03:36:03'),
(9, 'Gynecology', 'Healthcare for women', '2026-12-26 03:36:03');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(11) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `gender` enum('Male','Female') NOT NULL DEFAULT 'Male',
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `first_name`, `last_name`, `specialization`, `phone`, `email`, `department_id`, `created_at`, `gender`, `address`) VALUES
(4, 'Dr Mohamed', 'muudeey', 'dhaqtarka madaxa', '6713137r4', 'mohamed85@gmail.com', NULL, '2026-12-26 14:22:50', 'Male', 'warta nabada'),
(5, 'Dr yoonis', 'jimcle hadafow', 'dhaqtarka maqaarka', '585495395', 'yoonisjimcale34@gmail.com', NULL, '2026-12-26 14:25:27', 'Male', 'hodan muqdisho banaadir somalia'),
(6, 'Toxobeey', 'Nur', 'dhaqtarka neerfaha', '796756753', 'toxobeeynur43@gmail.com', NULL, '2026-12-26 14:54:56', 'Male', 'yaaqshiid mugdisho Somalia');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `patient_status` enum('Active','Archived') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `first_name`, `last_name`, `sex`, `date_of_birth`, `phone`, `address`, `patient_status`, `created_at`) VALUES
(3, 'sahro', 'zakaria', 'Female', '1996-11-10', '613434535', 'hodan', 'Active', '2026-12-25 04:30:13'),
(5, 'cusmaan', 'tooxoow', 'Male', '1998-12-29', '6584838693', 'karaan', 'Active', '2026-12-26 14:13:41'),
(7, 'madeey', 'cade', 'Male', '1998-11-12', '58448348', 'madeey134@gmail.com', 'Active', '2026-12-26 16:30:54'),
(8, 'prof: Zakaria', 'Ahmed', 'Male', '1999-11-12', '612425653', 'yaaqshiid', 'Active', '2026-12-26 18:29:01'),
(10, 'khaalid', 'Taakoow', 'Male', '1995-12-11', '6736545643', 'warshiiq', 'Active', '2026-12-27 17:30:35');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('Paid','Unpaid') DEFAULT 'Unpaid',
  `payment_date` timestamp NULL DEFAULT current_timestamp(),
  `status` enum('Paid','Pending','Unpaid') DEFAULT 'Pending',
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `patient_id`, `appointment_id`, `amount`, `payment_method`, `payment_status`, `payment_date`, `status`, `description`) VALUES
(1, 3, NULL, 500.00, 'Bank Transfer', 'Unpaid', '2026-12-26 17:19:00', 'Paid', 'lacagtii waa soodiray'),
(3, 5, NULL, 200.00, 'Bank Transfer', 'Unpaid', '2026-12-27 00:03:00', 'Paid', ''),
(4, 7, NULL, 450.00, 'Bank Transfer', 'Unpaid', '2026-12-27 01:32:00', 'Pending', 'lcacagtii waa kuu soodiray'),
(6, 10, NULL, 1000.00, 'Card', 'Unpaid', '2026-12-28 02:36:00', 'Paid', 'waa soodiray lacagta'),
(7, 3, NULL, 5434.00, 'Cash', 'Unpaid', '2026-12-28 03:50:00', 'Paid', 'waa soodiray lacagta');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `user_type` enum('Admin','Staff') DEFAULT 'Staff',
  `user_status` enum('Active','Not Active') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `address` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `sex`, `username`, `password`, `phone`, `email`, `profile_picture`, `user_type`, `user_status`, `created_at`, `address`) VALUES
(1, 'zakaria', 'ahmed Nur', 'Male', 'zakaria', '$2y$10$vcScude2pdcDHJCTQDbx0uq0CXOTZu1O9D6tT1YQQPkk7gaVkYk7y', '66377647', 'zakariecoding1998@gmail.com', 'uploads/9c491846fce447ec32e1c2d2eab659de.jpg', 'Admin', 'Active', '2026-12-25 02:51:56', ''),
(5, 'maryan', 'nur', 'Female', 'maryan', '$2y$10$MJWvwYLwZLHAbAQPWNXoqeZDocfp7HQ2Zpv2nOYAlADsj2tJZndOy', '77857858856', 'maryannur43@gmail.com', 'uploads/eaa7664810e86cc819306948f80f620b.jpg', 'Staff', 'Active', '2026-12-25 03:23:32', ''),
(6, 'Mohameed', 'hadafow', 'Male', 'mohamed', '$2y$10$suFWE3hRGPdlaH26.KYH/eEdDMMoWHRBbk1MSFmce0hxU9j2gcov.', '875858576', 'moha114@gmail.com', 'uploads/ad542bfa68439c3866a6de67df07fbaf.jpg', 'Staff', 'Active', '2026-12-25 03:28:11', ''),
(10, 'khadijo', 'hadaafow', 'Male', 'khadiijo', '$2y$10$aJDoa4kco08FXH4hWu70buHHCroUGZ7QimBm6NgBs0SifcJpGqSHG', '5456343', 'khadijo43@gmail.com', 'uploads/11350ce1811f9eceef6a2434e9cf1b4f.jpg', 'Staff', 'Active', '2026-12-29 11:11:44', 'karaan');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
