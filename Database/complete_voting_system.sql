-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 15, 2025 at 03:34 AM
-- Server version: 10.11.14-MariaDB
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gtvot3_voting_system`
--
CREATE DATABASE IF NOT EXISTS `gtvot3_voting_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gtvot3_voting_system`;

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `position_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `name`, `description`, `position_id`, `image`) VALUES
(39, 'Kendrick Lamar', 'The poet of hip-hop — raw truth, deep stories, unmatched lyricism.', 7, 'uploads/68ff39a4527bc.jpeg'),
(40, 'J Cole', 'The conscious storyteller — real life, real bars, real soul.', 7, 'uploads/68ff3973a6f5b.jpeg'),
(41, 'Drake', 'The hitmaker — blending rap and emotion with effortless style.', 7, 'uploads/68ff396164f8e.jpeg'),
(42, 'SZA', 'Soulful and fearless — emotion in every note', 9, 'uploads/68ff39eb382d1.jpeg'),
(43, 'The weekend', 'Dark, dreamy, and magnetic — where R&B meets mystery', 9, 'uploads/68ff3987f3cfd.jpeg'),
(44, 'Chris Brown', 'The ultimate performer — smooth vocals, unmatched energy', 9, 'uploads/68ff39de32218.jpeg'),
(45, 'Snoop Dogg', 'Laid-back flow, smooth delivery, and timeless cool — the definition of West Coast legend', 8, 'uploads/68ff39d0769fa.jpeg'),
(46, 'Lil Wayne', 'Wordplay genius and mixtape king — turning punchlines into poetry', 8, 'uploads/68ff3991b6938.jpeg'),
(47, 'Eminem', 'Lyrical beast with unmatched speed, emotion, and storytelling power', 8, 'uploads/68ff39b2402a6.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `elections`
--

CREATE TABLE `elections` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `elections`
--

INSERT INTO `elections` (`id`, `title`, `description`, `start_date`, `end_date`, `is_active`) VALUES
(1, 'GT Elections', 'Your vote is your Power', '2025-10-22 00:00:00', '2025-10-24 00:00:00', 0),
(3, 'Run the Mic', 'Only the real ones run the mic', '2025-10-24 00:00:00', '2025-10-25 00:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `election_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `title`, `description`, `display_order`, `is_active`, `created_at`, `election_id`) VALUES
(1, 'SRC President', 'Vote for me', 1, 0, '2025-10-20 01:24:21', 1),
(2, 'Vice President', '', 2, 0, '2025-10-20 01:24:21', 1),
(3, 'Sports Director', 'Director of Sports and Recreation - oversees all sports activities and athletic programs', 3, 0, '2025-10-20 01:24:21', 1),
(4, 'Academic Affairs Director', 'Director of Academic Affairs - handles academic-related student concerns and initiatives', 4, 0, '2025-10-20 01:24:21', 1),
(7, 'Hip hop 🔥', 'The voice of the streets — rhythm, rhyme, and real talk.', 1, 1, '2025-10-24 01:51:17', 3),
(8, 'Rap🎙️', 'Bars that hit. Flows that speak truth', 2, 1, '2025-10-24 01:52:10', 3),
(9, 'R&B🎤', 'Smooth vibes, deep feels, pure soul', 3, 1, '2025-10-24 01:53:25', 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'voter',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `google_id` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `profile_picture` text DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `created_at`, `google_id`, `email`, `full_name`, `profile_picture`, `last_login`) VALUES
(18, 'Ephraim', '$2y$10$fi1tktGLcuaVj0ViWwq3XOoBvzkscm8mvMhstV3WGI1.LuKiNivea', '2025-10-21 23:38:03', NULL, NULL, NULL, NULL, NULL),
(21, 'Paedae', '$2y$10$OZxSUNiHMbqGjShQdgTs0e7PQQgasJmvpZ4BR2QSZrWNUOZwQHIcu', '2025-10-24 02:49:52', NULL, NULL, NULL, NULL, NULL),
(22, 'gg', '$2y$10$r8o7fmapm9rZqU1.zDiLzenjMs4j4vpCHWFbzJnBTG/5TRC2k75T6', '2025-10-24 03:53:01', NULL, NULL, NULL, NULL, NULL),
(23, 'realklevinworld', '$2y$10$0zlvuDkbR5msKXKTIuRHvu0YjxwCf3l1N283Hc/F8n/4BMSzO0Gfq', '2025-10-24 06:14:18', NULL, NULL, NULL, NULL, NULL),
(24, 'elvis', '$2y$10$Wu8tivdg/EgDCB3.XYRKg.94SvaDyv7WIoC2OTQgGwmXehJ88fLA6', '2025-10-24 08:05:02', NULL, NULL, NULL, NULL, NULL),
(25, 'Andy', '$2y$10$e00Tzc.Nhi.khuZoC2SJYeXTCdl2HofQZjwc.ONL.VDcEwpV2pBU2', '2025-10-24 08:20:27', NULL, NULL, NULL, NULL, NULL),
(26, 'Dee', '$2y$10$0sNhADgpGncWvoV6ke2tvejmArn1rzq7zzLJ9Em6JdJ7HobjDog/a', '2025-10-24 09:02:38', NULL, NULL, NULL, NULL, NULL),
(27, 'Ysl', '$2y$10$XKL0x6cNHmWGeFFNI9833OglQsct48xb8wT1iQv7elrvOLZNb8vvG', '2025-10-24 09:04:51', NULL, NULL, NULL, NULL, NULL),
(28, 'yeboah_ofo', '$2y$10$nlD2/ZvsWHc5JsvIHDzniOKTUCwplUzaFfqQAnPwuTxWg.r04ubOS', '2025-10-24 09:11:37', NULL, NULL, NULL, NULL, NULL),
(29, 'Josephine Agboh', '$2y$10$ep6PQYK/BWP0QN5krj9fy.rCny33XFMb/xnGmYB20T2VVL6JvkH8G', '2025-10-24 09:11:48', NULL, NULL, NULL, NULL, NULL),
(30, 'Anna', '$2y$10$mc78XTSPFnqHlV8htHjl.uMMLi8QobD6F9swJUtc.xhm8tOoJFZRG', '2025-10-24 09:16:21', NULL, NULL, NULL, NULL, NULL),
(31, 'Chrissy', '$2y$10$3GbWa4vn2f0bOKUNy5VOPO7KlfR0Z/h84P4M22NNazlsTm0A5814S', '2025-10-24 09:28:39', NULL, NULL, NULL, NULL, NULL),
(32, 'Pearl', '$2y$10$/M47OeXY0PKXhk8jzSyIEu5g5jEJeZy6bkE7WuNZIMXU.yNid379O', '2025-10-24 09:42:11', NULL, NULL, NULL, NULL, NULL),
(33, 'Ayisibea', '$2y$10$BZ.0SAXKDZ3TEYE8ora4JuRmTaUAqSXs4e8N7M6OjlfuqKof1yWyy', '2025-10-24 09:50:34', NULL, NULL, NULL, NULL, NULL),
(34, 'Chantel', '$2y$10$MYYVfqR8mXvNgSEzPQiY.eM3jecuECP4NN2lSblbwnQQaojHZloee', '2025-10-24 09:54:26', NULL, NULL, NULL, NULL, NULL),
(35, 'bigkush', '$2y$10$2P1cB42QCTIs3uAtIQaab.HhyGshvqU4ouDqXJr6nswoL/DRkyVou', '2025-10-24 09:57:59', NULL, NULL, NULL, NULL, NULL),
(36, 'jerodade7', '$2y$10$GARRNYeeVWtkfOr0NJLhGudwx6l3PZYdYC95CecjvRMqbTiB45.62', '2025-10-24 10:21:07', NULL, NULL, NULL, NULL, NULL),
(37, 'Fidel', '$2y$10$IjsI3vVygMQhU1U1QaV6Je2FFSF5V3RIUsov.wAdxWsARzYAYyVPq', '2025-10-24 10:34:59', NULL, NULL, NULL, NULL, NULL),
(38, 'Afua1', '$2y$10$Be0BMR3NFobH0TQzhzEoP.N60Jqmfvk/GDotzQDU.Otr.X3PmY4se', '2025-10-24 10:44:19', NULL, NULL, NULL, NULL, NULL),
(39, 'Greatest konate', '$2y$10$PekYHG2nXLazz1wCAmGBsOTLMyYIgniGm2MTd5EWKMQnXgP0NXWCG', '2025-10-24 10:48:49', NULL, NULL, NULL, NULL, NULL),
(40, 'Eandoh83', '$2y$10$9h4TRP60y00R/hsft.V2iucyDXJd8VDrh3Mzr7YNFLpUAWXMbO3AS', '2025-10-24 11:07:49', NULL, NULL, NULL, NULL, NULL),
(41, 'Kobbs', '$2y$10$RutpBeAy8oEZvztA8jD/E.WidmLmaSP8YX3cFM5v.mXQHG4DXXg4W', '2025-10-24 11:16:54', NULL, NULL, NULL, NULL, NULL),
(42, 'Avital', '$2y$10$ThrwbapER1tB2HT8ab4zb.5Sx8KwioRnDRCbDVqhGFNdpFMjoCDQe', '2025-10-24 11:20:08', NULL, NULL, NULL, NULL, NULL),
(43, 'Nana', '$2y$10$7itZo8yUcfRV2eKW86IBUOyvjvxk4Hed.tNSlox4rMi5RWbNU1hF2', '2025-10-24 11:24:15', NULL, NULL, NULL, NULL, NULL),
(44, 'tipus_ss', '$2y$10$lvF7OX1jTPjveFzVJdFcYu3QKE67xdbp4FHlVjtN/PJzpu8PZ5UXS', '2025-10-24 11:25:52', NULL, NULL, NULL, NULL, NULL),
(45, 'Ylil', '$2y$10$no8R3axJvTWZHt/4Euq6iuFLvu/2/i8hq0HZja4SEJ3HcdpX7pdKC', '2025-10-24 11:33:46', NULL, NULL, NULL, NULL, NULL),
(46, 'ed.wy4', '$2y$10$W3SrEbYIU8GtGXKAR58J1.yUN4OaRfZVEWzftaZ3BhBCbNapmSGaa', '2025-10-24 11:45:58', NULL, NULL, NULL, NULL, NULL),
(47, 'Caleb.0g', '$2y$10$X0UUjhbCfZxgczu5YqFl..nrLdHfb1TdK.mVf5skQIk95pYT/kebq', '2025-10-24 12:29:29', NULL, NULL, NULL, NULL, NULL),
(48, 'Marvin233', '$2y$10$ygPuXjNEG1oRC/rexHioFun43VZkMQtLm6beCbbyIayrj1qGNk6yi', '2025-10-24 12:33:49', NULL, NULL, NULL, NULL, NULL),
(49, 'Marvin.00', '$2y$10$8aCpXufnehZ6.ETlUAR90eYg.GCab.mVPujYeBByaz/CQJ6kM8cVS', '2025-10-24 12:42:15', NULL, NULL, NULL, NULL, NULL),
(50, 'oopswehere', '$2y$10$HeuW1/t87NlKyquPFSoZ9e/Engm.Fw9rLEdd/dGExrylTOpiucmZW', '2025-10-24 12:43:07', NULL, NULL, NULL, NULL, NULL),
(51, 'Miss Raji', '$2y$10$eDhjZm8CF54v29UoBOJyPuObIRa27EqzH0tlq5hqbKVgcnyMDpMmy', '2025-10-24 12:45:09', NULL, NULL, NULL, NULL, NULL),
(52, 'StunNer', '$2y$10$8eIGCUQvLKik5pBUZbsXSO1AW1mw/xoCSHqJDqrTnlrSI6/0Kxyb6', '2025-10-24 13:06:14', NULL, NULL, NULL, NULL, NULL),
(53, 'Perry', '$2y$10$iA47ci9HAKtSgscE2xoDFep12zCvK8hPhMs14s01Q0VYnyImVVjgW', '2025-10-24 13:15:42', NULL, NULL, NULL, NULL, NULL),
(54, 'Amish', '$2y$10$aF7QPxr9rFlTLms7cIFuru1CrVvOO4/YqlpR1/1Z8bCahGpnE4I9a', '2025-10-24 13:22:11', NULL, NULL, NULL, NULL, NULL),
(56, 'cyrilkofie0@gmail.com', '$2y$10$6czA6lZmbBle2HUp6wWJausANMbt2bRoHWh1k3BcUKt7XR4/p0WVG', '2025-10-24 13:39:50', NULL, NULL, NULL, NULL, NULL),
(57, 'Nana Serwaa', '$2y$10$OxXhS78.QpcMV3USzTWlNelyryhI8rI92MaFJIqXbJGKrq.CpVGhS', '2025-10-24 13:40:17', NULL, NULL, NULL, NULL, NULL),
(58, 'Xoxo', '$2y$10$QmOO807l/BZaKxOnN.N8uevJuLfya16wahU0R3OnXZZHJsUs4BzsC', '2025-10-24 13:41:56', NULL, NULL, NULL, NULL, NULL),
(59, 'Roberta', '$2y$10$2aUWL50PxfbnBZ8zALeZgewHK5d.9s63N2i.JHiy0ridb.Gz2B7D2', '2025-10-24 13:56:55', NULL, NULL, NULL, NULL, NULL),
(60, 'Kwesi', '$2y$10$NdpUlexqhTtnUz.OMVxxmurLA7kcobot9w1qhZ2IL8InaujhVspxS', '2025-10-24 13:57:30', NULL, NULL, NULL, NULL, NULL),
(61, 'Grace', '$2y$10$WNfktrUryhh325L2Tux4veTI4J.VgNh1V2uL9/H0W3CyB4e.fDyxq', '2025-10-24 14:03:38', NULL, NULL, NULL, NULL, NULL),
(62, 'Mumuni815', '$2y$10$chwLfTB9rkK6y3xFNFQ5LO/yn1OwcZ5zKM6f.bxpDutz7S611FpaS', '2025-10-24 14:10:07', NULL, NULL, NULL, NULL, NULL),
(63, 'sosa', '$2y$10$ATppgC4hXVdiVhWY4pjbPOQvO7765BhDz0oWE9GvyW0CuaFuJ5X0.', '2025-10-24 14:36:10', NULL, NULL, NULL, NULL, NULL),
(64, 'ytrtyt', '$2y$10$I82mC3SBxn6h2Ql2QBLOsOMZ.VkrwTabwyd01vRLYXMDRfrESU2h.', '2025-10-24 18:26:40', NULL, NULL, NULL, NULL, NULL),
(65, 'Daisy', '$2y$10$G6jlfi6auhADThs5.uTjL.2PPeKz27sgbJqh6AflD9dstgx.Jue0W', '2025-10-24 19:40:04', NULL, NULL, NULL, NULL, NULL),
(66, 'aseda', '$2y$10$mnbnovd2uxCOt/t0S68s5eGWJ7cTWbroo0pgZAt9P3sDw9NPxDtQG', '2025-10-24 19:46:14', NULL, NULL, NULL, NULL, NULL),
(68, 'aba.o', '$2y$10$B5Oi8Qci0CaDh768J6Bx5OiMVV76HTXROrgcXFRSP.RZkiUbFKx72', '2025-10-24 22:12:37', NULL, NULL, NULL, NULL, NULL),
(69, 'Brozay', '$2y$10$AqicrXlrBQmD13WF12hEHeyVUcGsq7xqNby93RwAzsWhP/nCBJJAi', '2025-10-25 07:59:21', NULL, NULL, NULL, NULL, NULL),
(70, 'Ama', '$2y$10$iRQ7dA3rOzh4/CDyblRYpeesK.W3oL.y9J6mXscRzW5iqHIMy2ln2', '2025-10-25 13:52:09', NULL, NULL, NULL, NULL, NULL),
(71, 'Ewura Adjoa', '$2y$10$5tTd0CP1nZRyC3ml7zLale7tQyK4ixJHeBXIAHzl5s1MDMd.Qje3y', '2025-10-25 19:52:04', NULL, NULL, NULL, NULL, NULL),
(72, 'lady', '$2y$10$03yNrus.8MuTXnQ1F1EMX.nCm29EUuZbsNUXOUBk/gCPRFYsVDjka', '2025-10-25 20:20:12', NULL, NULL, NULL, NULL, NULL),
(73, 'Spencer', '$2y$10$EHq3LvpYIohOVD1o9Slqd.qihafgiOMlVCoTZ3bTMeiH1HcapQUM2', '2025-10-25 22:53:12', NULL, NULL, NULL, NULL, NULL),
(74, 'Mirinda', '$2y$10$3pN2c3XFsHx286f83BQmc.7IRy/Wv.mlBjx5piopk7j8CmqnTy2Oe', '2025-10-25 23:05:41', NULL, NULL, NULL, NULL, NULL),
(75, 'Kk', '$2y$10$2/oYi/3ToXA.gtV58hRAEOg2upGFCQyOe97hmUXfsMuNg96SZ3qvK', '2025-10-26 13:56:05', NULL, NULL, NULL, NULL, NULL),
(78, 'Cici', '$2y$10$FDr6XV/Bu03jPlxkhgCmUeaj6oORdTHwhjup6ZIObnb402.0AHL/6', '2025-10-29 15:58:02', NULL, NULL, NULL, NULL, NULL),
(80, 'Calvin', '$2y$10$44Hejv5EtYZY1g3teA4WTOaJ9NJmImptx1WMjOPpS1ckUzCD2.cfG', '2025-10-29 23:26:29', NULL, NULL, NULL, NULL, NULL),
(81, 'Sessy', '$2y$10$mClWvSGzDqrDsONbXoTyQeA/ZmV50B1mYquCLhmf6pMW98.RlNk2O', '2025-11-02 19:33:34', NULL, NULL, NULL, NULL, NULL),
(82, 'Kb', '$2y$10$4VtdMothNmMgdFgPsHOAtuWGqz3IeJWMLYBjruKH3CGOsOvFNq6Eu', '2025-11-04 13:13:46', NULL, NULL, NULL, NULL, NULL),
(83, 'thetrillionaire', '$2y$10$kIG0irpKFWd/C1/UBXmrvuJumSgn0SDcZzIxqJLZEyNQJv7EQCOpm', '2025-11-05 13:29:29', NULL, NULL, NULL, NULL, NULL),
(84, 'Quarshie', '$2y$10$s/GGvYcl4cj5LyIOX6CF.eZ9vN0c3VHgviACwzXXcAkGhU2/ER/X6', '2025-11-13 17:28:30', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `position_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`id`, `user_id`, `candidate_id`, `position_id`) VALUES
(41, 21, 41, 7),
(42, 21, 46, 8),
(43, 21, 44, 9),
(44, 18, 40, 7),
(45, 18, 46, 8),
(46, 18, 43, 9),
(47, 23, 40, 7),
(48, 23, 45, 8),
(49, 23, 44, 9),
(50, 24, 41, 7),
(51, 24, 46, 8),
(52, 24, 44, 9),
(53, 25, 39, 7),
(54, 25, 45, 8),
(55, 25, 42, 9),
(56, 26, 39, 7),
(57, 26, 47, 8),
(58, 26, 44, 9),
(59, 27, 39, 7),
(60, 27, 45, 8),
(61, 27, 43, 9),
(62, 28, 41, 7),
(63, 28, 47, 8),
(64, 28, 43, 9),
(65, 31, 41, 7),
(66, 31, 46, 8),
(67, 31, 43, 9),
(68, 29, 41, 7),
(69, 29, 46, 8),
(70, 29, 42, 9),
(71, 32, 41, 7),
(72, 32, 45, 8),
(73, 32, 43, 9),
(74, 33, 39, 7),
(75, 33, 47, 8),
(76, 33, 43, 9),
(77, 34, 41, 7),
(78, 34, 45, 8),
(79, 34, 44, 9),
(80, 35, 39, 7),
(81, 35, 47, 8),
(82, 35, 42, 9),
(83, 36, 41, 7),
(84, 36, 47, 8),
(85, 36, 44, 9),
(86, 37, 41, 7),
(87, 37, 47, 8),
(88, 37, 44, 9),
(89, 38, 41, 7),
(90, 38, 47, 8),
(91, 38, 42, 9),
(92, 39, 41, 7),
(93, 39, 47, 8),
(94, 39, 44, 9),
(95, 40, 41, 7),
(96, 40, 47, 8),
(97, 40, 44, 9),
(98, 41, 39, 7),
(99, 41, 47, 8),
(100, 41, 43, 9),
(101, 43, 40, 7),
(102, 43, 47, 8),
(103, 43, 44, 9),
(104, 44, 40, 7),
(105, 44, 45, 8),
(106, 44, 42, 9),
(107, 45, 39, 7),
(108, 45, 47, 8),
(109, 45, 42, 9),
(110, 46, 41, 7),
(111, 46, 47, 8),
(112, 46, 43, 9),
(113, 47, 41, 7),
(114, 47, 46, 8),
(115, 47, 44, 9),
(116, 48, 41, 7),
(117, 48, 47, 8),
(118, 48, 43, 9),
(119, 49, 39, 7),
(120, 49, 47, 8),
(121, 49, 43, 9),
(122, 50, 41, 7),
(123, 50, 46, 8),
(124, 50, 42, 9),
(125, 51, 39, 7),
(126, 51, 47, 8),
(127, 51, 43, 9),
(128, 52, 41, 7),
(129, 52, 47, 8),
(130, 52, 43, 9),
(131, 53, 41, 7),
(132, 53, 47, 8),
(133, 53, 44, 9),
(134, 54, 41, 7),
(135, 54, 47, 8),
(136, 54, 44, 9),
(137, 56, 39, 7),
(138, 56, 47, 8),
(139, 56, 43, 9),
(140, 57, 41, 7),
(141, 57, 45, 8),
(142, 57, 44, 9),
(143, 59, 41, 7),
(144, 59, 46, 8),
(145, 59, 42, 9),
(146, 60, 41, 7),
(147, 60, 47, 8),
(148, 60, 42, 9),
(149, 61, 39, 7),
(150, 61, 47, 8),
(151, 61, 44, 9),
(152, 62, 41, 7),
(153, 62, 46, 8),
(154, 62, 43, 9),
(155, 63, 40, 7),
(156, 63, 46, 8),
(157, 63, 43, 9),
(158, 64, 39, 7),
(159, 64, 47, 8),
(160, 64, 44, 9),
(161, 65, 44, 9),
(162, 66, 40, 7),
(163, 66, 46, 8),
(164, 66, 44, 9),
(165, 68, 39, 7),
(166, 68, 46, 8),
(167, 68, 42, 9),
(168, 69, 39, 7),
(169, 69, 47, 8),
(170, 69, 44, 9),
(171, 70, 41, 7),
(172, 70, 46, 8),
(173, 70, 44, 9),
(174, 71, 41, 7),
(175, 71, 47, 8),
(176, 71, 44, 9),
(177, 72, 39, 7),
(178, 72, 46, 8),
(179, 72, 43, 9),
(180, 73, 40, 7),
(181, 73, 45, 8),
(182, 73, 43, 9),
(183, 75, 41, 7),
(184, 75, 46, 8),
(185, 75, 43, 9),
(186, 78, 41, 7),
(187, 78, 44, 9),
(188, 78, 47, 8),
(189, 80, 40, 7),
(190, 80, 47, 8),
(191, 80, 43, 9),
(192, 81, 39, 7),
(193, 81, 45, 8),
(194, 81, 43, 9),
(195, 82, 41, 7),
(196, 82, 46, 8),
(197, 82, 44, 9),
(198, 83, 40, 7),
(199, 83, 47, 8),
(200, 83, 44, 9),
(201, 84, 45, 8);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `candidates_ibfk_1` (`position_id`);

--
-- Indexes for table `elections`
--
ALTER TABLE `elections`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `google_id` (`google_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_google_id` (`google_id`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_position` (`user_id`,`position_id`),
  ADD KEY `candidate_id` (`candidate_id`),
  ADD KEY `votes_ibfk_3` (`position_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `elections`
--
ALTER TABLE `elections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=202;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `candidates`
--
ALTER TABLE `candidates`
  ADD CONSTRAINT `candidates_ibfk_1` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `votes_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`),
  ADD CONSTRAINT `votes_ibfk_3` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- --------------------------------------------------------
-- Migration: Add faculty and year columns to users table
-- Run this if upgrading from an existing installation
-- --------------------------------------------------------
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `faculty` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `year` VARCHAR(20) DEFAULT NULL;
