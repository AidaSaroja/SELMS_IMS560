-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 16, 2026 at 06:44 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gearexchange`
--
CREATE DATABASE IF NOT EXISTS `gearexchange` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `gearexchange`;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

DROP TABLE IF EXISTS `category`;
CREATE TABLE `category` (
  `category_ID` int NOT NULL,
  `categoryname` varchar(40) NOT NULL,
  `categorydescription` text NOT NULL,
  `dateadded` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_ID`, `categoryname`, `categorydescription`, `dateadded`) VALUES
(2, 'Frisbee', 'Frisbee equipment is available for borrowing for recreational play or sports activities. This includes flying discs used for casual games, practice, or organized frisbee matches.', '2026-02-02 16:20:04'),
(5, 'Badminton', 'Badminton equipment is available for borrowing for training or matches. This includes badminton rackets, shuttlecocks, and related playing equipment.', '2026-02-02 16:23:19'),
(8, 'Basketball', 'Basketball equipment is available for borrowing for training or matches. This includes basketballs and related playing equipment.', '2026-02-02 16:26:45'),
(10, 'Football', 'Football equipment is available for borrowing for training or matches. This includes footballs, cones, goal nets, and related playing equipment.', '2026-02-15 00:44:49'),
(11, 'Volleyball', 'Volleyball equipment is available for borrowing for training or matches. This includes volleyballs, nets, and related playing equipment.', '2026-02-15 00:45:17'),
(12, 'Table Tennis', 'Table tennis equipment is available for borrowing for training or matches. This includes table tennis bats, balls, nets, and related playing equipment.', '2026-02-15 00:45:44'),
(13, 'Tennis', 'Tennis equipment is available for borrowing for training or matches. This includes tennis rackets, balls, and related playing equipment.', '2026-02-15 00:45:59'),
(14, 'Futsal', 'Futsal equipment is available for borrowing for training or matches. This includes futsal balls, goal nets, and related playing equipment.', '2026-02-15 00:48:39');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

DROP TABLE IF EXISTS `equipment`;
CREATE TABLE `equipment` (
  `equipment_ID` int NOT NULL,
  `category_ID` int NOT NULL,
  `equipmentname` varchar(40) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `addquantity` int NOT NULL,
  `totalquantity` int NOT NULL,
  `availablequantity` int NOT NULL,
  `qualitystatus` varchar(50) NOT NULL,
  `location` varchar(100) NOT NULL,
  `dateupdate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`equipment_ID`, `category_ID`, `equipmentname`, `brand`, `addquantity`, `totalquantity`, `availablequantity`, `qualitystatus`, `location`, `dateupdate`) VALUES
(4, 5, 'Racket', 'Yonex', 5, 25, 25, 'Excellent', 'Sport Room', '2026-02-06 05:17:00'),
(5, 2, 'Disc', 'Innova', 3, 9, 9, 'Good', 'Sport Room', '2026-02-06 15:53:33'),
(6, 10, 'Football', 'Adidas', 15, 35, 35, 'Good', 'Sport Room', '2026-02-15 00:51:50'),
(7, 11, 'Volleyball', 'Mikasa', 12, 30, 30, 'Excellent', 'Sport Room', '2026-02-15 00:53:48'),
(8, 8, 'Basketball', 'Molten', 18, 43, 43, 'Good', 'Sport Room', '2026-02-15 00:54:33'),
(10, 13, 'Tennis Racket', 'Wilson', 9, 23, 23, 'Good', 'Sport Room', '2026-02-15 00:55:42'),
(12, 12, 'Bat', 'Carlton', 8, 26, 26, 'Fair', 'Sport Room', '2026-02-15 17:11:45');

-- --------------------------------------------------------

--
-- Table structure for table `equipmentborrow`
--

DROP TABLE IF EXISTS `equipmentborrow`;
CREATE TABLE `equipmentborrow` (
  `borrow_ID` int NOT NULL,
  `user_ID` int NOT NULL,
  `equipment_ID` int NOT NULL,
  `borrowdate` date NOT NULL,
  `quantityborrow` int NOT NULL,
  `statusborrow` varchar(20) NOT NULL,
  `approvedby` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `equipmentborrow`
--

INSERT INTO `equipmentborrow` (`borrow_ID`, `user_ID`, `equipment_ID`, `borrowdate`, `quantityborrow`, `statusborrow`, `approvedby`) VALUES
(1, 1, 5, '2026-02-15', 2, 'approved', 'Asyraf'),
(2, 1, 4, '2026-02-16', 4, 'approved', 'Asyraf'),
(3, 1, 6, '2026-02-20', 2, 'rejected', 'Asyraf'),
(5, 1, 10, '2026-03-08', 2, 'pending', 'waiting'),
(6, 1, 4, '2026-02-20', 2, 'pending', 'waiting');

-- --------------------------------------------------------

--
-- Table structure for table `equipmentreturn`
--

DROP TABLE IF EXISTS `equipmentreturn`;
CREATE TABLE `equipmentreturn` (
  `return_ID` int NOT NULL,
  `equipment_ID` int NOT NULL,
  `user_ID` int NOT NULL,
  `returndate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `quantityreturn` int NOT NULL,
  `equipmentstatus` varchar(20) NOT NULL,
  `approvedby` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `equipmentreturn`
--

INSERT INTO `equipmentreturn` (`return_ID`, `equipment_ID`, `user_ID`, `returndate`, `quantityreturn`, `equipmentstatus`, `approvedby`) VALUES
(2, 5, 1, '2026-02-17 00:00:00', 2, 'good', 'Asyraf');

-- --------------------------------------------------------

--
-- Table structure for table `phinxlog`
--

DROP TABLE IF EXISTS `phinxlog`;
CREATE TABLE `phinxlog` (
  `version` bigint NOT NULL,
  `migration_name` varchar(100) DEFAULT NULL,
  `start_time` timestamp NULL DEFAULT NULL,
  `end_time` timestamp NULL DEFAULT NULL,
  `breakpoint` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `user_ID` int NOT NULL,
  `name` varchar(40) NOT NULL,
  `matrixnumber` varchar(15) NOT NULL,
  `email` varchar(20) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `faculty` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_ID`, `name`, `matrixnumber`, `email`, `phone`, `faculty`, `role`, `username`, `password`) VALUES
(1, 'Aida Saroja', '2024789089', 'aidasaroja@gmail.com', '0143122556', 'uitmpuncakperdana', 'student', 'AidaSaroja', '$2y$10$11cALDqgBYNquWpGUjVR1uy5J.bWwYuNbrpCosjRkoskuXOqqRgP2'),
(2, 'Abdul Rahman Bin Jalil', 'A213768', 'aj@gmail.com', '0129873911', 'facultyofinfoscience', 'staff', 'AJ', '$2y$10$trZHYsC2IkDwKXbho5aYz.UCi1UOo/p5mrtRmrPEO82iIiVsto6FS'),
(3, 'Asyraf Wahi', 'A29173', 'asyraf@gmail.com', '0182974978', 'facultyofinfoscience', 'staff', 'Asyraf', '$2y$10$ucZ97cWIpw/C9lKkryFJZuOoSqc.WqFtzmZrWij8gvuNw3tGolp.m'),
(4, 'Haziq', '87187139', 'haziq@gmail.com', '110837913', 'facultyofinfoscience', 'student', 'Haziq', '$2y$10$2NUSIAyt4RAHvUjwhVyK0u9bF4ptJEHnhI3yKm8Gaw8LxsKrtF64u'),
(6, 'Norlisa Binti Ahmad', 'A137913', 'lisa@gmail.com', '0178927384', 'facultyofinfoscience', 'staff', 'Lisa', '$2y$10$jtrhxNf7cwtZjaxdq1bOVucym4T/DXQU7/KaSZKEVqk9il.z8mp8S');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_ID`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipment_ID`);

--
-- Indexes for table `equipmentborrow`
--
ALTER TABLE `equipmentborrow`
  ADD PRIMARY KEY (`borrow_ID`);

--
-- Indexes for table `equipmentreturn`
--
ALTER TABLE `equipmentreturn`
  ADD PRIMARY KEY (`return_ID`);

--
-- Indexes for table `phinxlog`
--
ALTER TABLE `phinxlog`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `category_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `equipment_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `equipmentborrow`
--
ALTER TABLE `equipmentborrow`
  MODIFY `borrow_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `equipmentreturn`
--
ALTER TABLE `equipmentreturn`
  MODIFY `return_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
