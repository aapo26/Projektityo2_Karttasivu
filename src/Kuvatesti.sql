-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Isäntä: db
-- Luontiaika: 11.12.2026 klo 08:09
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
  `Kuva_aika` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Kuva_tila` varchar(50) NOT NULL DEFAULT 'Vastaanotettu',
  `Kuva_n` decimal(10,7) NOT NULL,
  `Kuva_s` decimal(10,7) NOT NULL,
  `Kuva_w` decimal(10,7) NOT NULL,
  `Kuva_e` decimal(10,7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Karttakuvat`
--

INSERT INTO `Karttakuvat` (`Kuva_ID`, `Kuva_lisaaja`, `Kuva_polku`, `Kuva_otsikko`, `Kuva_desc`, `Kuva_aika`, `Kuva_tila`, `Kuva_n`, `Kuva_s`, `Kuva_w`, `Kuva_e`) VALUES
(35, 6, 'uploads/kuva_35.jpg', 'mr', '', '2026-12-10 10:16:35', 'Hyväksytty', -73.3825693, -73.3826121, 41.1900066, 41.1901850),
(38, 6, 'uploads/kuva_38.png', 'mr', '', '2026-12-10 12:41:53', 'Hyväksytty', 62.8820163, 62.8795907, 27.5986004, 27.6056600),
(39, 2, 'uploads/kuva_57e3a5d8ee69c6f3148ac100.jpg', 'marvin jumpscare', '', '2026-12-11 07:49:21', 'Vastaanotettu', 63.0753491, 63.0729260, 27.2585821, 27.2670134),
(40, 2, 'uploads/kuva_d35c45e0b5e4b6902a906013.jpg', 'marvin jumpscare', '', '2026-12-11 07:51:20', 'Hyväksytty', 61.0833186, 61.0808956, 24.5122790, 24.5201961),
(41, 2, 'uploads/kuva_5c038a90891b7f2f38862a84.jpg', 'marvin jumpscare 2', '', '2026-12-11 07:55:20', 'Hyväksytty', 61.0832563, 61.0808334, 24.5213342, 24.5235014);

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
  `User_tiering` int NOT NULL,
  `User_nimimerkki` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `User`
--

INSERT INTO `User` (`User_ID`, `User_etunimi`, `User_sukunimi`, `User_email`, `User_salasanahash`, `User_luotu`, `User_tiering`, `User_nimimerkki`) VALUES
(2, 'Jimi', 'Mustanen', 'jimimustonen25112@gmail.com', '$2y$10$ItFad97/QtoaALZCeuHwgORT/3b6HqpJMdWxYSwNlLq/4B8Ia4lP.', '2026-11-27 11:27:31', 2, 'Jimbobballs21'),
(3, 'Aapo', 'Ronkainen', 'aapo.ronkainen@gmail.com', '$2y$10$LHekq22bh7MI1W.2AwwsyuZdiyim/mWN1FXOOKgSiusBEX.lJ3z7m', '2026-12-01 06:58:42', 1, NULL),
(4, 'Roope', 'Toope', 'Soote@gmail.com', '$2y$10$ofpsuFdpWLpv6iDQXKpnf.zJQb7oNubWn0QPc4eWzYi0nz.45g6Te', '2026-12-01 08:07:32', 1, NULL),
(5, 'COCO', 'JAMBO', 'YAYA@gmail.com', '$2y$10$q2vs/fawa7NPtjeH1PGnk.itaSCMKas7Z8KOFvVG6tVrQKzoRFPnm', '2026-12-02 08:59:47', 1, NULL),
(6, 'aapo', 'pekka', 'aapopekka@gmail.com', '$2y$10$5obMaeoixIsS2iVU4miqTeK1JAUbHdDLpZPqvv.uzjk13x/uTVFla', '2026-12-09 12:46:23', 2, 'balli');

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
  ADD UNIQUE KEY `uniikki_nimimerkki` (`User_nimimerkki`),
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
  MODIFY `Kuva_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `User`
--
ALTER TABLE `User`
  MODIFY `User_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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

