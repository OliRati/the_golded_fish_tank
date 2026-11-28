-- 
-- This is the shema for The Golded Fish Tank database
-- 
CREATE DATABASE IF NOT EXISTS `thegoldedfishtank` DEFAULT CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_general_ci;

USE `thegoldedfishtank`;

DROP TABLE IF EXISTS `message`;
DROP TABLE IF EXISTS `user`;
DROP TABLE IF EXISTS `contact`;

CREATE TABLE
    `user` (
        `id_user` int NOT NULL AUTO_INCREMENT,
        `name` varchar(255) NOT NULL,
        `email` varchar(255) NOT NULL,
        `password` varchar(255) NOT NULL,
        `creation_date` DATETIME NOT NULL,
        `active` BOOLEAN NOT NULL DEFAULT false,
        PRIMARY KEY (`id_user`),
        UNIQUE (`name`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE
    `message` (
        `id_message` int NOT NULL AUTO_INCREMENT,
        `type` ENUM ('forum', 'review'),
        `id_user` int NOT NULL,
        `message_date` DATETIME NOT NULL,
        `question` varchar(512) NOT NULL,
        `response` varchar(1024) NULL,
        `validation` ENUM ('yes', 'no'),
        PRIMARY KEY (`id_message`),
        KEY `id_user` (`id_user`),
        CONSTRAINT `message_itbf` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE
    `contact` (
        `id_contact` int NOT NULL AUTO_INCREMENT,
        `contact_date` DATETIME NOT NULL,
        `name` varchar(255) NOT NULL,
        `email` varchar(255) NOT NULL,
        `phone` varchar(20) NOT NULL,
        `message` varchar(1024) NOT NULL,
        `puballowed` BOOLEAN,
        PRIMARY KEY (`id_contact`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
