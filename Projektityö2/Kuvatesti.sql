-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Isäntä: db
-- Luontiaika: 09.12.2026 klo 09:08
-- Palvelimen versio: 8.0.46
-- PHP-versio 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Tietokanta: `Kuvatesti`
--

-- --------------------------------------------------------

--
-- Rakenne taululle `Karttakuvat`
--

CREATE TABLE `Karttakuvat` (
  `Kuva_ID` int NOT NULL,
  `Kuva_lisaaja` int DEFAULT NULL,
  `Kuva_polku` varchar(255) NOT NULL,
  `Kuva_otsikko` varchar(100) NOT NULL,
  `Kuva_desc` varchar(1000) DEFAULT '',
  `Lat` decimal(10,8) NOT NULL,
  `Lng` decimal(11,8) NOT NULL,
  `Kuva_aika` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Kuva_tila` varchar(50) NOT NULL DEFAULT 'Vastaanotettu',
  `Leveys` decimal(5,2) NOT NULL DEFAULT '15.00',
  `Korkeus` decimal(5,2) NOT NULL DEFAULT '20.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Karttakuvat`
--

INSERT INTO `Karttakuvat` (`Kuva_ID`, `Kuva_lisaaja`, `Kuva_polku`, `Kuva_otsikko`, `Kuva_desc`, `Lat`, `Lng`, `Kuva_aika`, `Kuva_tila`, `Leveys`, `Korkeus`) VALUES
(5, NULL, 'uploads/kuva_6b17d587ab4ef5.52916065.jpg', 'marvin jumpscare', 'jumpscariest marvin', 0.20000000, 0.50000000, '2026-12-08 10:01:43', 'Peruutettu', 99.50, 99.80),
(6, NULL, 'uploads/kuva_6b17d5b162f136.66014610.jpg', 'marvin jumpscare', 'Yaba', 45.33000000, 26.00000000, '2026-12-08 10:02:25', 'Hyväksytty', 16.24, 21.30),
(7, NULL, 'uploads/kuva_6b18f59732c692.43391936.jpg', 'marvin jumpscare 2', 'daba', 37.39000000, 43.53000000, '2026-12-09 06:30:47', 'Hyväksytty', 13.05, 54.15);

-- --------------------------------------------------------

--
-- Rakenne taululle `User`
--

CREATE TABLE `User` (
  `User_ID` int NOT NULL,
  `User_etunimi` varchar(100) NOT NULL,
  `User_sukunimi` varchar(100) NOT NULL,
  `User_email` varchar(100) NOT NULL,
  `User_salasanahash` varchar(10000) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `User_luotu` timestamp NOT NULL,
  `User_tiering` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `User`
--

INSERT INTO `User` (`User_ID`, `User_etunimi`, `User_sukunimi`, `User_email`, `User_salasanahash`, `User_luotu`, `User_tiering`) VALUES
(1, 'Jimi', 'Mustonen', 'jimimustonen2511@gmail.com', 'MusJim2511', '2026-11-24 00:00:00', 1),
(2, 'Jimi', 'Mustanen', 'jimimustonen25112@gmail.com', '$2y$10$ItFad97/QtoaALZCeuHwgORT/3b6HqpJMdWxYSwNlLq/4B8Ia4lP.', '2026-11-27 11:27:31', 1),
(3, 'Aapo', 'Ronkainen', 'aapo.ronkainen@gmail.com', '$2y$10$LHekq22bh7MI1W.2AwwsyuZdiyim/mWN1FXOOKgSiusBEX.lJ3z7m', '2026-12-01 06:58:42', 1),
(4, 'Roope', 'Toope', 'Soote@gmail.com', '$2y$10$ofpsuFdpWLpv6iDQXKpnf.zJQb7oNubWn0QPc4eWzYi0nz.45g6Te', '2026-12-01 08:07:32', 1),
(5, 'COCO', 'JAMBO', 'YAYA@gmail.com', '$2y$10$q2vs/fawa7NPtjeH1PGnk.itaSCMKas7Z8KOFvVG6tVrQKzoRFPnm', '2026-12-02 08:59:47', 1);

-- --------------------------------------------------------

--
-- Rakenne taululle `User_Tier`
--

CREATE TABLE `User_Tier` (
  `Tier_ID` int NOT NULL,
  `Tier_nimi` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `User_Tier`
--

INSERT INTO `User_Tier` (`Tier_ID`, `Tier_nimi`) VALUES
(1, 'User'),
(2, 'Admin'),
(3, 'Inactive');

--
-- Indexes for dumped tables
--

--
-- Indeksit taulukolle `Karttakuvat`
--
ALTER TABLE `Karttakuvat`
  ADD PRIMARY KEY (`Kuva_ID`),
  ADD KEY `Kuva_lisaaja` (`Kuva_lisaaja`);

--
-- Indeksit taulukolle `User`
--
ALTER TABLE `User`
  ADD PRIMARY KEY (`User_ID`),
  ADD KEY `User_tiering` (`User_tiering`);

--
-- Indeksit taulukolle `User_Tier`
--
ALTER TABLE `User_Tier`
  ADD PRIMARY KEY (`Tier_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Karttakuvat`
--
ALTER TABLE `Karttakuvat`
  MODIFY `Kuva_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `User`
--
ALTER TABLE `User`
  MODIFY `User_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `User_Tier`
--
ALTER TABLE `User_Tier`
  MODIFY `Tier_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Rajoitteet vedostauluille
--

--
-- Rajoitteet taululle `User`
--
ALTER TABLE `User`
  ADD CONSTRAINT `User_ibfk_1` FOREIGN KEY (`User_tiering`) REFERENCES `User_Tier` (`Tier_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
