-- SmartHire / PIDEV schema reset (based on user-provided dump)
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

DROP TABLE IF EXISTS `reunion`;
DROP TABLE IF EXISTS `recrutement`;
DROP TABLE IF EXISTS `offre`;
DROP TABLE IF EXISTS `candidat_workflow`;
DROP TABLE IF EXISTS `candidat`;

CREATE TABLE `candidat` (
  `idCandidat` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `CIN` int NOT NULL,
  `tel` int NOT NULL,
  `email` varchar(255) NOT NULL,
  `adresse` varchar(255) NOT NULL,
  `CV` varchar(255) NOT NULL,
  `ai_analyse` text,
  `ai_score` int NOT NULL DEFAULT '0',
  `statut` varchar(60) NOT NULL DEFAULT 'Nouveau',
  PRIMARY KEY (`idCandidat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `candidat_workflow` (
  `idCandidat` int NOT NULL,
  `phase` varchar(60) NOT NULL,
  `generatedOffer` varchar(255) DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `offerResponse` varchar(60) DEFAULT NULL,
  `offerResponseToken` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`idCandidat`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `offre` (
  `idOffre` int NOT NULL AUTO_INCREMENT,
  `nomOffre` varchar(255) NOT NULL,
  `type` enum('JUNIOR','SENIOR') NOT NULL,
  `competences` varchar(255) NOT NULL,
  `salaire` int NOT NULL,
  PRIMARY KEY (`idOffre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `recrutement` (
  `idRec` int NOT NULL AUTO_INCREMENT,
  `idOffre` int NOT NULL,
  `idCandidat` int NOT NULL,
  PRIMARY KEY (`idRec`),
  KEY `idx_recrutement_offre` (`idOffre`),
  KEY `idx_recrutement_candidat` (`idCandidat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `reunion` (
  `idReunion` int NOT NULL AUTO_INCREMENT,
  `idRH` int NOT NULL,
  `idCandidat` int NOT NULL,
  `date` datetime NOT NULL,
  `link` varchar(255) NOT NULL,
  PRIMARY KEY (`idReunion`),
  KEY `idx_reunion_candidat` (`idCandidat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `recrutement`
  ADD CONSTRAINT `fk_recrutement_candidat` FOREIGN KEY (`idCandidat`) REFERENCES `candidat` (`idCandidat`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_recrutement_offre` FOREIGN KEY (`idOffre`) REFERENCES `offre` (`idOffre`) ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `reunion`
  ADD CONSTRAINT `fk_reunion_candidat` FOREIGN KEY (`idCandidat`) REFERENCES `candidat` (`idCandidat`) ON DELETE RESTRICT ON UPDATE RESTRICT;

COMMIT;
