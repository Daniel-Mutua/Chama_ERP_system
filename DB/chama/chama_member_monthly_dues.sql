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
-- Table structure for table `member_monthly_dues`
--

DROP TABLE IF EXISTS `member_monthly_dues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_monthly_dues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `due_month` date NOT NULL,
  `due_amount` decimal(12,2) NOT NULL DEFAULT '140.00',
  `covered_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','partial','paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_monthly_dues_unique` (`chama_id`,`member_id`,`due_month`),
  KEY `idx_member_monthly_dues_status` (`chama_id`,`due_month`,`status`),
  KEY `fk_member_monthly_dues_member` (`member_id`),
  CONSTRAINT `fk_member_monthly_dues_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_monthly_dues_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19885 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `member_monthly_dues`
--

LOCK TABLES `member_monthly_dues` WRITE;
/*!40000 ALTER TABLE `member_monthly_dues` DISABLE KEYS */;
INSERT INTO `member_monthly_dues` VALUES (1,2,14,'2026-04-01',140.00,140.00,'paid','2026-04-07 10:02:15','2026-04-12 12:58:40'),(2,2,15,'2026-04-01',140.00,140.00,'paid','2026-04-07 10:02:15','2026-04-12 12:58:40'),(3,2,4,'2026-04-01',140.00,140.00,'paid','2026-04-07 10:02:15','2026-04-12 12:58:40'),(4,2,13,'2026-04-01',140.00,140.00,'paid','2026-04-07 10:02:15','2026-04-12 12:58:40'),(19853,6,19,'2026-04-01',100.00,0.00,'pending','2026-04-12 13:15:01','2026-04-12 13:15:01');
/*!40000 ALTER TABLE `member_monthly_dues` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:21:03
