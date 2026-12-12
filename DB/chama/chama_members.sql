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
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `full_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `national_id` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_role` enum('admin','treasurer','member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `group_role` enum('chairperson','treasurer','secretary','member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `status` enum('invited','active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `joined_at` date DEFAULT NULL,
  `invited_by` bigint unsigned DEFAULT NULL,
  `invitation_token` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invitation_expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_members_chama_email` (`chama_id`,`email`),
  UNIQUE KEY `uq_members_chama_phone` (`chama_id`,`phone`),
  KEY `fk_members_user` (`user_id`),
  KEY `fk_members_invited_by` (`invited_by`),
  CONSTRAINT `fk_members_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,1,1,'Grace Wanjiru','admin@chama.test','0712345678','29876543','admin','chairperson','active','2026-01-01',1,NULL,NULL,'2026-04-07 08:11:23','2026-04-07 08:11:23'),(2,1,2,'Peter Mwangi','treasurer@chama.test','0722000001','31004567','treasurer','treasurer','active','2026-01-05',1,NULL,NULL,'2026-04-07 08:11:23','2026-04-07 08:11:23'),(3,1,3,'Faith Akinyi','member@chama.test','0722000002','32225678','member','member','active','2026-01-08',1,NULL,NULL,'2026-04-07 08:11:23','2026-04-07 08:11:23'),(4,2,4,'JAMES KARIUKI','jimmysystems8@gmail.com','0791415424',NULL,'admin','treasurer','active','2026-04-07',4,NULL,NULL,'2026-04-07 08:12:48','2026-04-07 15:28:31'),(13,2,7,'KIBET BRIAN','kibet.brian.chama2@import.invalid','0703780537',NULL,'member','chairperson','active','2026-04-07',4,NULL,NULL,'2026-04-07 09:15:44','2026-04-07 15:27:41'),(14,2,5,'BRIAN LANGII','brian.langii.chama2@import.invalid','0740021213',NULL,'member','member','active','2026-04-07',4,NULL,NULL,'2026-04-07 09:15:44','2026-04-07 15:27:41'),(15,2,6,'DANIEL MUTUA','daniel.mutua.chama2@import.invalid','0758010300',NULL,'member','secretary','active','2026-04-07',4,NULL,NULL,'2026-04-07 09:15:44','2026-04-08 14:47:43'),(19,6,9,'jimmy Sir','jameskariuki274007@gmail.com','0742227147',NULL,'admin','chairperson','active','2026-04-12',9,NULL,NULL,'2026-04-12 13:15:01','2026-04-12 13:15:01');
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:21:01
