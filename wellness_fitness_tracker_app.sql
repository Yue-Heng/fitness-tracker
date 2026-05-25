-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 25, 2026 at 05:42 AM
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
-- Database: `wellness_fitness_tracker_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcement`
--

CREATE TABLE `announcement` (
  `Annonce_ID` int(11) NOT NULL,
  `Staff_ID` int(11) NOT NULL,
  `Class_ID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `Content` text NOT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcement`
--

INSERT INTO `announcement` (`Annonce_ID`, `Staff_ID`, `Class_ID`, `Title`, `Content`, `Date`) VALUES
(8, 5, 109, 'Class Continued', 'Class will be resumed', '2026-04-21 03:28:09');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attn_ID` int(11) NOT NULL,
  `Stud_ID` int(11) NOT NULL,
  `Class_ID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `Status` enum('Present','Absent','Excused') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attn_ID`, `Stud_ID`, `Class_ID`, `Date`, `Status`) VALUES
(51, 4, 108, '2026-04-17', 'Present'),
(52, 3, 108, '2026-04-17', 'Present'),
(53, 1, 109, '2026-04-21', 'Present'),
(54, 6, 109, '2026-04-21', 'Absent'),
(57, 4, 113, '2026-04-24', 'Present'),
(58, 3, 113, '2026-04-24', 'Present'),
(59, 4, 115, '2026-04-28', 'Present'),
(60, 3, 115, '2026-04-28', 'Present'),
(61, 1, 119, '2026-05-01', 'Present'),
(62, 6, 119, '2026-05-01', 'Absent');

-- --------------------------------------------------------

--
-- Table structure for table `billing`
--

CREATE TABLE `billing` (
  `Bill_ID` int(11) NOT NULL,
  `Stud_ID` int(11) NOT NULL,
  `Parent_ID` int(11) NOT NULL,
  `Amount_Due` decimal(10,2) NOT NULL,
  `Month_Year` varchar(20) NOT NULL,
  `Due_Date` date NOT NULL,
  `Status` enum('Unpaid','Partial','Paid') DEFAULT 'Unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing`
--

INSERT INTO `billing` (`Bill_ID`, `Stud_ID`, `Parent_ID`, `Amount_Due`, `Month_Year`, `Due_Date`, `Status`) VALUES
(1, 1, 1, 60.00, 'May 2026', '2026-04-30', 'Paid'),
(2, 3, 1, 60.00, 'May 2026', '2026-04-30', 'Paid'),
(3, 4, 1, 60.00, 'May 2026', '2026-04-30', 'Paid'),
(4, 6, 1, 60.00, 'May 2026', '2026-04-30', 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `class`
--

CREATE TABLE `class` (
  `Class_ID` int(11) NOT NULL,
  `Class_Name` varchar(255) NOT NULL,
  `Class_Details` text NOT NULL,
  `Staff_ID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `Status` enum('Ongoing','Canceled','Completed') NOT NULL,
  `Level` enum('Beginner','Advanced') NOT NULL DEFAULT 'Beginner',
  `Capacity` int(11) NOT NULL DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class`
--

INSERT INTO `class` (`Class_ID`, `Class_Name`, `Class_Details`, `Staff_ID`, `Date`, `start_time`, `end_time`, `Status`, `Level`, `Capacity`) VALUES
(96, 'Wushu', '', 0, '2026-04-02', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(97, 'Wushu', '', 0, '2026-04-03', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(98, 'Wushu', '', 0, '2026-04-03', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(99, 'Wushu', '', 0, '2026-04-07', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(100, 'Wushu', '', 0, '2026-04-07', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(101, 'Wushu', '', 0, '2026-04-09', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(102, 'Wushu', '', 0, '2026-04-10', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(103, 'Wushu', '', 0, '2026-04-10', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(104, 'Wushu', '', 0, '2026-04-14', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(105, 'Wushu', '', 0, '2026-04-14', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(106, 'Wushu', '', 0, '2026-04-16', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(107, 'Wushu', '', 0, '2026-04-17', '20:00:00', '22:00:00', 'Canceled', 'Beginner', 20),
(108, 'Wushu', '', 0, '2026-04-17', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(109, 'Wushu', '', 0, '2026-04-21', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(110, 'Wushu', '', 0, '2026-04-21', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(111, 'Wushu', '', 0, '2026-04-23', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(112, 'Wushu', '', 0, '2026-04-24', '20:00:00', '22:00:00', 'Canceled', 'Beginner', 0),
(113, 'Wushu', '', 0, '2026-04-24', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(114, 'Wushu', '', 0, '2026-04-28', '20:00:00', '22:00:00', 'Completed', 'Beginner', 20),
(115, 'Wushu', '', 0, '2026-04-28', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(116, 'Wushu', '', 0, '2026-04-30', '20:00:00', '22:00:00', 'Completed', 'Advanced', 20),
(117, 'Wushu', '', 0, '2026-04-24', '20:00:00', '22:00:00', 'Canceled', 'Beginner', 20),
(118, 'Wushu', '', 0, '2026-04-29', '20:00:00', '22:00:00', 'Completed', 'Advanced', 30),
(119, 'Wushu', '', 0, '2026-05-01', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(120, 'Wushu', '', 0, '2026-05-01', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(121, 'Wushu', '', 0, '2026-05-05', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(122, 'Wushu', '', 0, '2026-05-05', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(123, 'Wushu', '', 0, '2026-05-07', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(124, 'Wushu', '', 0, '2026-05-08', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(125, 'Wushu', '', 0, '2026-05-08', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(126, 'Wushu', '', 0, '2026-05-12', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(127, 'Wushu', '', 0, '2026-05-12', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(128, 'Wushu', '', 0, '2026-05-14', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(129, 'Wushu', '', 0, '2026-05-15', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(130, 'Wushu', '', 0, '2026-05-15', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(131, 'Wushu', '', 0, '2026-05-19', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(132, 'Wushu', '', 0, '2026-05-19', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(133, 'Wushu', '', 0, '2026-05-21', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(134, 'Wushu', '', 0, '2026-05-22', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(135, 'Wushu', '', 0, '2026-05-22', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(136, 'Wushu', '', 0, '2026-05-26', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(137, 'Wushu', '', 0, '2026-05-26', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(138, 'Wushu', '', 0, '2026-05-28', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20),
(139, 'Wushu', '', 0, '2026-05-29', '20:00:00', '22:00:00', 'Ongoing', 'Beginner', 20),
(140, 'Wushu', '', 0, '2026-05-29', '20:00:00', '22:00:00', 'Ongoing', 'Advanced', 20);

-- --------------------------------------------------------

--
-- Table structure for table `class_coaches`
--

CREATE TABLE `class_coaches` (
  `id` int(11) NOT NULL,
  `Class_ID` int(11) NOT NULL,
  `Staff_ID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_coaches`
--

INSERT INTO `class_coaches` (`id`, `Class_ID`, `Staff_ID`) VALUES
(114, 96, 3),
(115, 96, 5),
(116, 97, 4),
(117, 97, 5),
(118, 98, 5),
(119, 99, 5),
(120, 100, 4),
(121, 100, 2),
(122, 101, 3),
(123, 102, 5),
(124, 103, 5),
(125, 104, 4),
(126, 105, 3),
(127, 106, 3),
(130, 108, 3),
(131, 108, 5),
(134, 110, 3),
(135, 111, 2),
(137, 113, 3),
(138, 113, 2),
(141, 115, 3),
(142, 115, 2),
(143, 116, 3),
(144, 116, 2),
(147, 112, 2),
(148, 107, 2),
(149, 107, 4),
(150, 109, 2),
(151, 109, 5),
(154, 118, 2),
(155, 118, 4),
(158, 117, 3),
(159, 114, 2),
(160, 114, 5),
(161, 119, 4),
(162, 119, 3),
(163, 120, 4),
(164, 120, 3),
(165, 121, 5),
(166, 122, 2),
(167, 123, 4),
(168, 123, 2),
(169, 124, 5),
(170, 125, 4),
(171, 126, 5),
(172, 126, 4),
(173, 127, 2),
(174, 128, 2),
(175, 128, 5),
(176, 129, 2),
(177, 129, 5),
(178, 130, 5),
(179, 130, 4),
(180, 131, 5),
(181, 132, 3),
(182, 133, 5),
(183, 134, 5),
(184, 134, 2),
(185, 135, 2),
(186, 136, 4),
(187, 136, 5),
(188, 137, 5),
(189, 138, 2),
(190, 139, 5),
(191, 140, 4);

-- --------------------------------------------------------

--
-- Table structure for table `class_enrollment`
--

CREATE TABLE `class_enrollment` (
  `Enrollment_ID` int(11) NOT NULL,
  `Stud_ID` int(11) DEFAULT NULL,
  `Class_ID` int(11) DEFAULT NULL,
  `Enrollment_Date` date DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_enrollment`
--

INSERT INTO `class_enrollment` (`Enrollment_ID`, `Stud_ID`, `Class_ID`, `Enrollment_Date`) VALUES
(344, 3, 96, '2026-04-21'),
(345, 4, 96, '2026-04-21'),
(347, 1, 97, '2026-04-21'),
(348, 6, 97, '2026-04-21'),
(350, 3, 98, '2026-04-21'),
(351, 4, 98, '2026-04-21'),
(353, 1, 99, '2026-04-21'),
(354, 6, 99, '2026-04-21'),
(356, 3, 100, '2026-04-21'),
(357, 4, 100, '2026-04-21'),
(359, 3, 101, '2026-04-21'),
(360, 4, 101, '2026-04-21'),
(362, 1, 102, '2026-04-21'),
(363, 6, 102, '2026-04-21'),
(365, 3, 103, '2026-04-21'),
(366, 4, 103, '2026-04-21'),
(368, 1, 104, '2026-04-21'),
(369, 6, 104, '2026-04-21'),
(371, 3, 105, '2026-04-21'),
(372, 4, 105, '2026-04-21'),
(374, 3, 106, '2026-04-21'),
(375, 4, 106, '2026-04-21'),
(377, 1, 107, '2026-04-21'),
(378, 6, 107, '2026-04-21'),
(380, 3, 108, '2026-04-21'),
(381, 4, 108, '2026-04-21'),
(383, 1, 109, '2026-04-21'),
(384, 6, 109, '2026-04-21'),
(386, 3, 110, '2026-04-21'),
(387, 4, 110, '2026-04-21'),
(389, 3, 111, '2026-04-21'),
(390, 4, 111, '2026-04-21'),
(392, 1, 112, '2026-04-21'),
(393, 6, 112, '2026-04-21'),
(395, 3, 113, '2026-04-21'),
(396, 4, 113, '2026-04-21'),
(398, 1, 114, '2026-04-21'),
(399, 6, 114, '2026-04-21'),
(401, 3, 115, '2026-04-21'),
(402, 4, 115, '2026-04-21'),
(404, 3, 116, '2026-04-21'),
(405, 4, 116, '2026-04-21'),
(407, 1, 117, '2026-04-21'),
(408, 6, 117, '2026-04-21'),
(409, 1, 119, '2026-04-29'),
(410, 6, 119, '2026-04-29'),
(412, 3, 120, '2026-04-29'),
(413, 4, 120, '2026-04-29'),
(415, 1, 121, '2026-04-29'),
(416, 6, 121, '2026-04-29'),
(418, 3, 122, '2026-04-29'),
(419, 4, 122, '2026-04-29'),
(421, 3, 123, '2026-04-29'),
(422, 4, 123, '2026-04-29'),
(424, 1, 124, '2026-04-29'),
(425, 6, 124, '2026-04-29'),
(427, 3, 125, '2026-04-29'),
(428, 4, 125, '2026-04-29'),
(430, 1, 126, '2026-04-29'),
(431, 6, 126, '2026-04-29'),
(433, 3, 127, '2026-04-29'),
(434, 4, 127, '2026-04-29'),
(436, 3, 128, '2026-04-29'),
(437, 4, 128, '2026-04-29'),
(439, 1, 129, '2026-04-29'),
(440, 6, 129, '2026-04-29'),
(442, 3, 130, '2026-04-29'),
(443, 4, 130, '2026-04-29'),
(445, 1, 131, '2026-04-29'),
(446, 6, 131, '2026-04-29'),
(448, 3, 132, '2026-04-29'),
(449, 4, 132, '2026-04-29'),
(451, 3, 133, '2026-04-29'),
(452, 4, 133, '2026-04-29'),
(454, 1, 134, '2026-04-29'),
(455, 6, 134, '2026-04-29'),
(457, 3, 135, '2026-04-29'),
(458, 4, 135, '2026-04-29'),
(460, 1, 136, '2026-04-29'),
(461, 6, 136, '2026-04-29'),
(463, 3, 137, '2026-04-29'),
(464, 4, 137, '2026-04-29'),
(466, 3, 138, '2026-04-29'),
(467, 4, 138, '2026-04-29'),
(469, 1, 139, '2026-04-29'),
(470, 6, 139, '2026-04-29'),
(472, 3, 140, '2026-04-29'),
(473, 4, 140, '2026-04-29');

-- --------------------------------------------------------

--
-- Table structure for table `parent`
--

CREATE TABLE `parent` (
  `Parent_ID` int(11) NOT NULL,
  `Full_Name` varchar(255) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Gender` enum('Male','Female') NOT NULL,
  `Role` varchar(50) NOT NULL,
  `Phone_Number` varchar(15) NOT NULL,
  `Email` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent`
--

INSERT INTO `parent` (`Parent_ID`, `Full_Name`, `Username`, `Password`, `Gender`, `Role`, `Phone_Number`, `Email`) VALUES
(1, 'test', 'abc', '$2y$10$TjTA0BsovOfpoolasHOKe.Z3JBdeMQEBfbuY2nvzPbjCbWRzWNOAi', 'Male', 'parent', '0123654789', 'abc@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `Payment_ID` int(11) NOT NULL,
  `Stud_ID` varchar(255) NOT NULL,
  `Month_Year` varchar(20) DEFAULT NULL,
  `Parent_ID` int(11) NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Method` varchar(50) DEFAULT NULL,
  `Receipt_Image` varchar(255) DEFAULT NULL,
  `Date` datetime DEFAULT current_timestamp(),
  `Status` enum('Pending','Paid','Rejected') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`Payment_ID`, `Stud_ID`, `Month_Year`, `Parent_ID`, `Amount`, `Method`, `Receipt_Image`, `Date`, `Status`) VALUES
(5, '1,3,4,6', 'May 2026', 1, 240.00, 'TNG eWallet', NULL, '2026-05-01 10:56:10', 'Paid'),
(6, '1,3,4,6', 'May 2026', 1, 240.00, 'Online Transfer', NULL, '2026-04-23 09:56:16', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `progress`
--

CREATE TABLE `progress` (
  `Prog_ID` int(11) NOT NULL,
  `Stud_ID` int(11) NOT NULL,
  `Staff_ID` int(11) NOT NULL,
  `Remarks` text NOT NULL,
  `Date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `Report_ID` int(11) NOT NULL,
  `Month_Year` varchar(50) DEFAULT NULL,
  `Total_Revenue` decimal(10,2) DEFAULT NULL,
  `Total_Transactions` int(11) DEFAULT NULL,
  `Generated_At` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`Report_ID`, `Month_Year`, `Total_Revenue`, `Total_Transactions`, `Generated_At`) VALUES
(1, 'March 2026', 0.00, 0, '2026-04-23 09:10:29'),
(2, 'March 2026', 0.00, 0, '2026-04-23 09:10:32'),
(3, 'March 2026', 0.00, 0, '2026-04-23 09:10:37'),
(4, 'March 2026', 0.00, 0, '2026-04-23 09:14:01');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `Staff_ID` int(11) NOT NULL,
  `Full_name` varchar(255) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Gender` enum('Male','Female') NOT NULL,
  `Phone_Number` varchar(15) NOT NULL,
  `Role` enum('Admin','Coach') NOT NULL DEFAULT 'Coach'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`Staff_ID`, `Full_name`, `Username`, `Password`, `Gender`, `Phone_Number`, `Role`) VALUES
(1, 'lee yue heng', 'lee', '$2y$10$XUOOo13qBr6S3K9qU5sM/.Ly3DPaeLItDfinXfPYUhoeT0RXcC1WC', 'Male', '0123456789', 'Admin'),
(2, 'Coach A', 'CA', '$2y$10$HzCpFb6592RrtR/ct6/9Iu4cdEuuRoFE.zcbP70w82bsqV13aKeOq', 'Female', '0123456775', 'Coach'),
(3, 'Coach B', 'cb', '$2y$10$Og8xnr9MuB4fTEDS6gw58.l1IDt4JsS9uYQeBipnTQCaeSpiVnra2', 'Female', '0112365897', 'Coach'),
(4, 'Coach C', 'CC', '$2y$10$XHETlJnfUnCyWM8B5PyGReuPfKHITZEu9zheCXl4W8HFCTS4o8WCS', 'Male', '0123454562', 'Coach'),
(5, 'Coach D', 'CD', '$2y$10$/X1k1hk724SAgXUDFngeaO11TVRo5N4KOJGxwJUBT1WQGGdPF5XpK', 'Male', '0112555897', 'Coach');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `Stud_ID` int(11) NOT NULL,
  `Parent_ID` int(11) NOT NULL,
  `Name` varchar(255) NOT NULL,
  `Age` int(2) NOT NULL,
  `Gender` enum('Male','Female') NOT NULL,
  `School` varchar(255) NOT NULL,
  `DOB` date NOT NULL,
  `HStatus` varchar(255) DEFAULT NULL,
  `Emergency_Name` varchar(255) DEFAULT NULL,
  `Emergency_Phone` varchar(20) DEFAULT NULL,
  `Relationship` varchar(50) DEFAULT NULL,
  `Level` enum('Beginner','Advanced') NOT NULL DEFAULT 'Beginner',
  `Monthly_Status` enum('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  `Monthly_Fee` decimal(10,2) DEFAULT 60.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`Stud_ID`, `Parent_ID`, `Name`, `Age`, `Gender`, `School`, `DOB`, `HStatus`, `Emergency_Name`, `Emergency_Phone`, `Relationship`, `Level`, `Monthly_Status`, `Monthly_Fee`) VALUES
(1, 1, 'Ahmad Razak', 15, 'Male', 'sjkc abc', '2011-04-14', '', NULL, NULL, NULL, 'Beginner', 'Paid', 60.00),
(3, 1, 'John Doe', 16, 'Male', 'SMJK Yok Bin', '0000-00-00', '', 'John Smith', '0165472495', 'Father', 'Advanced', 'Paid', 60.00),
(4, 1, 'Jane Smith', 10, 'Female', 'sjkc efg', '2016-07-29', 'Asthma', 'John Smith', '0165472495', 'Father', 'Advanced', 'Paid', 60.00),
(6, 1, 'testing', 11, 'Male', 'SJKC XYZ', '2014-06-16', 'peanut allergies', 'Mother', '0154678932', 'Father', 'Beginner', 'Paid', 60.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcement`
--
ALTER TABLE `announcement`
  ADD PRIMARY KEY (`Annonce_ID`),
  ADD KEY `Staff_ID` (`Staff_ID`),
  ADD KEY `Class_ID` (`Class_ID`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attn_ID`),
  ADD UNIQUE KEY `unique_daily_attendance` (`Stud_ID`,`Class_ID`,`Date`),
  ADD KEY `Stud_ID` (`Stud_ID`),
  ADD KEY `Class_ID` (`Class_ID`);

--
-- Indexes for table `billing`
--
ALTER TABLE `billing`
  ADD PRIMARY KEY (`Bill_ID`),
  ADD KEY `Stud_ID` (`Stud_ID`),
  ADD KEY `Parent_ID` (`Parent_ID`);

--
-- Indexes for table `class`
--
ALTER TABLE `class`
  ADD PRIMARY KEY (`Class_ID`),
  ADD KEY `Staff_ID` (`Staff_ID`);

--
-- Indexes for table `class_coaches`
--
ALTER TABLE `class_coaches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Class_ID` (`Class_ID`),
  ADD KEY `Staff_ID` (`Staff_ID`);

--
-- Indexes for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  ADD PRIMARY KEY (`Enrollment_ID`),
  ADD UNIQUE KEY `unique_booking` (`Stud_ID`,`Class_ID`),
  ADD KEY `Class_ID` (`Class_ID`);

--
-- Indexes for table `parent`
--
ALTER TABLE `parent`
  ADD PRIMARY KEY (`Parent_ID`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`Payment_ID`),
  ADD KEY `Stud_ID` (`Stud_ID`),
  ADD KEY `fk_payment_parent` (`Parent_ID`);

--
-- Indexes for table `progress`
--
ALTER TABLE `progress`
  ADD PRIMARY KEY (`Prog_ID`),
  ADD KEY `Stud_ID` (`Stud_ID`),
  ADD KEY `Staff_ID` (`Staff_ID`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`Report_ID`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`Staff_ID`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`Stud_ID`),
  ADD KEY `User_ID` (`Parent_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcement`
--
ALTER TABLE `announcement`
  MODIFY `Annonce_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attn_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `Bill_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `class`
--
ALTER TABLE `class`
  MODIFY `Class_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT for table `class_coaches`
--
ALTER TABLE `class_coaches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=192;

--
-- AUTO_INCREMENT for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  MODIFY `Enrollment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=474;

--
-- AUTO_INCREMENT for table `parent`
--
ALTER TABLE `parent`
  MODIFY `Parent_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `Payment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `progress`
--
ALTER TABLE `progress`
  MODIFY `Prog_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `Report_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `Staff_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `Stud_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `billing`
--
ALTER TABLE `billing`
  ADD CONSTRAINT `billing_ibfk_1` FOREIGN KEY (`Stud_ID`) REFERENCES `student` (`Stud_ID`),
  ADD CONSTRAINT `billing_ibfk_2` FOREIGN KEY (`Parent_ID`) REFERENCES `parent` (`Parent_ID`);

--
-- Constraints for table `class_coaches`
--
ALTER TABLE `class_coaches`
  ADD CONSTRAINT `class_coaches_ibfk_1` FOREIGN KEY (`Class_ID`) REFERENCES `class` (`Class_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_coaches_ibfk_2` FOREIGN KEY (`Staff_ID`) REFERENCES `staff` (`Staff_ID`) ON DELETE CASCADE;

--
-- Constraints for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  ADD CONSTRAINT `class_enrollment_ibfk_1` FOREIGN KEY (`Stud_ID`) REFERENCES `student` (`Stud_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_enrollment_ibfk_2` FOREIGN KEY (`Class_ID`) REFERENCES `class` (`Class_ID`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_parent` FOREIGN KEY (`Parent_ID`) REFERENCES `parent` (`Parent_ID`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
