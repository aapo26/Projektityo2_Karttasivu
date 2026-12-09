-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Isäntä: db
-- Luontiaika: 03.12.2026 klo 08:32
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
-- Tietokanta: `tilausjarjestelma`
--

-- --------------------------------------------------------

--
-- Rakenne taululle `Palvelu`
--

CREATE TABLE `Palvelu` (
  `Palvelu_ID` int NOT NULL,
  `Palvelu_nimi` varchar(100) NOT NULL,
  `Palvelu_desc` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Palvelu`
--

INSERT INTO `Palvelu` (`Palvelu_ID`, `Palvelu_nimi`, `Palvelu_desc`) VALUES
(1, 'Nurmikon leikkuu', 'Kyllä se maittaa ottaa vähän kylmempää ja katsoa kun meidän pojat leikkuuttaa nurmikkonne!'),
(2, 'Pensaiden trimmaus', 'Pensaat puhtaaksi ja sheivatuksi! Haluamasi laittaa meidän pojat töihin, voitte laittaa ostoskorin puolelta erikoispyynnön, että minkälaiseksi te haluatte!'),
(3, 'Rikkaruohojen kitkeminen', 'Rikkaruohojen kitkeminen ei ole enää ongelma! Työmiehemme hoitavat kitkemisen kuin kitkemisen!'),
(4, 'Pihapuun kaato/poisto', 'Pihapuut kaatuu, kuin ankkuri meren pohjaan!\r\nPienet ja keskikorkeat puut onnistuu.\r\nKaatuneiden puitten poisto onnistuu.'),
(5, 'Pihapuun trimmaus', 'Katajat ja pajut kulmikkaaksi tai pyöreiksi ihan miten asiakas haluaa!'),
(6, 'Lehtien puhallustyö', 'Lehtipuhaltimella lehdet pois pihaltasi!');

-- --------------------------------------------------------

--
-- Rakenne taululle `Tilaus`
--

CREATE TABLE `Tilaus` (
  `Tilaus_ID` int NOT NULL,
  `Tilaus_tilaaja` int NOT NULL,
  `Tilaus_osoite` varchar(255) NOT NULL DEFAULT '',
  `Tilaus_palvelu` int NOT NULL,
  `Tilaus_aika` datetime NOT NULL,
  `Tilaus_desc` varchar(10000) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `Tilaus_tila` varchar(50) NOT NULL DEFAULT 'Vastaanotettu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Tilaus`
--

INSERT INTO `Tilaus` (`Tilaus_ID`, `Tilaus_tilaaja`, `Tilaus_osoite`, `Tilaus_palvelu`, `Tilaus_aika`, `Tilaus_desc`, `Tilaus_tila`) VALUES
(28, 1, 'porkkanakuja 2', 3, '2026-11-26 10:16:08', 'kaikki pois', 'Hylätty'),
(29, 1, 'porkkanakuja 2', 4, '2026-11-26 10:16:08', '5 kaatunutta puuta', 'Hylätty'),
(30, 1, 'porkkanakuja 2', 5, '2026-11-26 10:16:08', '3', 'Hylätty'),
(31, 1, 'porkkanakuja 2', 6, '2026-11-26 10:16:08', '5', 'Hylätty');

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
(3, 'Aapo', 'Ronkainen', 'aapo.ronkainen@gmail.com', '$2y$10$LHekq22bh7MI1W.2AwwsyuZdiyim/mWN1FXOOKgSiusBEX.lJ3z7m', '2026-12-01 06:58:42', 4),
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
(2, 'Worker'),
(3, 'Admin'),
(4, 'Inactive');

--
-- Indexes for dumped tables
--

--
-- Indeksit taulukolle `Palvelu`
--
ALTER TABLE `Palvelu`
  ADD PRIMARY KEY (`Palvelu_ID`);

--
-- Indeksit taulukolle `Tilaus`
--
ALTER TABLE `Tilaus`
  ADD PRIMARY KEY (`Tilaus_ID`),
  ADD KEY `Tilaus_tilaaja` (`Tilaus_tilaaja`),
  ADD KEY `Tilaus_palvelu` (`Tilaus_palvelu`);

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
-- AUTO_INCREMENT for table `Palvelu`
--
ALTER TABLE `Palvelu`
  MODIFY `Palvelu_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `Tilaus`
--
ALTER TABLE `Tilaus`
  MODIFY `Tilaus_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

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
-- Rajoitteet taululle `Tilaus`
--
ALTER TABLE `Tilaus`
  ADD CONSTRAINT `Tilaus_ibfk_1` FOREIGN KEY (`Tilaus_tilaaja`) REFERENCES `User` (`User_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `Tilaus_ibfk_2` FOREIGN KEY (`Tilaus_palvelu`) REFERENCES `Palvelu` (`Palvelu_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Rajoitteet taululle `User`
--
ALTER TABLE `User`
  ADD CONSTRAINT `User_ibfk_1` FOREIGN KEY (`User_tiering`) REFERENCES `User_Tier` (`Tier_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
