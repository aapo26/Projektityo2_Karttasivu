SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `Kuva` (
  `Kuva_ID` int NOT NULL AUTO_INCREMENT,
  `Kuva_lisaaja` int NOT NULL,
  `Kuva_otsikko` varchar(100) NOT NULL,
  `Kuva_desc` varchar(1000) NOT NULL DEFAULT '',
  `Kuva_tiedosto` varchar(100) NOT NULL,
  `Kuva_lat` decimal(9,6) NOT NULL,
  `Kuva_lng` decimal(9,6) NOT NULL,
  `Kuva_tila` varchar(20) NOT NULL DEFAULT 'pending',
  `Kuva_luotu` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Kuva_kasitelty` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`Kuva_ID`),
  KEY `Kuva_lisaaja` (`Kuva_lisaaja`),
  CONSTRAINT `Kuva_ibfk_1` FOREIGN KEY (`Kuva_lisaaja`) REFERENCES `User` (`User_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
