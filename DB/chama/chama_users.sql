-- MySQL dump 10.13  Distrib 8.0.36, for Win64 (x86_64)
--
-- Host: localhost    Database: chama
-- ------------------------------------------------------
-- Server version	8.0.37

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Grace','Wanjiru','admin@chama.test','0712345678','$2y$10$5mlxIWGVw.jR9jGUtF2lEuM9zzVFkGA6m0wPwJwkBxKFPhMOz5p2i','active','2026-04-07 11:11:23','2026-04-07 11:11:23','2026-04-07 08:11:23','2026-04-07 08:11:23'),(2,'Peter','Mwangi','treasurer@chama.test','0722000001','$2y$10$Mfa57W3w60J11dqpqrVIF.qDtJMaaj9I/BM95qQc.A6uKrd01xwQi','active','2026-04-07 11:11:23','2026-04-07 11:11:23','2026-04-07 08:11:23','2026-04-07 08:11:23'),(3,'Faith','Akinyi','member@chama.test','0722000002','$2y$10$o4LegpFz1kNOx/Dhr0Ii1.tERSk9PNhy5yI0eW4HPhfqC3ayd.sU.','active','2026-04-07 11:11:23','2026-04-07 11:11:23','2026-04-07 08:11:23','2026-04-07 08:11:23'),(4,'JAMES','KARIUKI','jimmysystems8@gmail.com','0791415424','$argon2id$v=19$m=65536,t=4,p=1$dEJ3MExtdy9vY04yODludw$RzDZqM5Zjtjn5zlL9F58L85XNJeNih6CcVi+tLPmjFk','active','2026-04-12 16:17:17','2026-04-07 11:11:56','2026-04-07 08:11:56','2026-04-12 13:17:17'),(5,'BRIAN','LANGII','brian.langii.chama2@import.invalid','254740021213','$argon2id$v=19$m=65536,t=4,p=1$VU9WSm92U09ENC5IY2ZqMQ$/ad4kK7Bhf7Rtuy+0wnl+RFfrDwnDHJ+WhrVtAPQQYo','active','2026-04-12 13:59:37','2026-04-07 18:27:41','2026-04-07 15:27:41','2026-04-12 10:59:37'),(6,'DANIEL','MUTUA','daniel.mutua.chama2@import.invalid','254758010300','$2y$10$7UUGx/6szTIRntS7mEifWu/q4mAZwISFWqzbhWKOslWSdK9YCLP8.','active','2026-04-10 19:04:51','2026-04-07 18:27:41','2026-04-07 15:27:41','2026-04-10 16:04:51'),(7,'KIBET','BRIAN','kibet.brian.chama2@import.invalid','254703780537','$2y$10$yiJ2wPcmot6Odl3tPMu3ZeF8GwcN/y.nz801MNUIYS1P91AwwXlj6','active','2026-04-08 14:51:46','2026-04-07 18:27:41','2026-04-07 15:27:41','2026-04-08 11:51:46'),(9,'jimmy','Sir','jameskariuki274007@gmail.com','0742227147','$argon2id$v=19$m=65536,t=4,p=1$d3dpbWh4VXZUdzFheE42SQ$DytJJ3iUcJrLfupnFyNFnIAdVEYiuH9HWjVbLVIjoqo','active','2026-04-12 16:14:28','2026-04-12 16:01:29','2026-04-12 13:01:29','2026-04-12 13:14:28');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:21:00
