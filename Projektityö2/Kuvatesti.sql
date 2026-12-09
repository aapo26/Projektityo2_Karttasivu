-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Isäntä: db
-- Luontiaika: 08.12.2026 klo 08:15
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
  `Kuva_lisaaja` int NOT NULL,
  `Kuva_polku` varchar(255) NOT NULL,
  `Kuva_otsikko` varchar(100) NOT NULL,
  `Kuva_desc` varchar(1000) DEFAULT '',
  `Lat` decimal(10,8) NOT NULL,
  `Lng` decimal(11,8) NOT NULL,
  `Kuva_aika` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Kuva_tila` varchar(50) NOT NULL DEFAULT 'Vastaanotettu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Karttakuvat`
--
ALTER TABLE `Karttakuvat`
  MODIFY `Kuva_ID` int NOT NULL AUTO_INCREMENT;

--
-- Rajoitteet vedostauluille
--

--
-- Rajoitteet taululle `Karttakuvat`
--
ALTER TABLE `Karttakuvat`
  ADD CONSTRAINT `Karttakuvat_ibfk_1` FOREIGN KEY (`Kuva_lisaaja`) REFERENCES `User` (`User_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
