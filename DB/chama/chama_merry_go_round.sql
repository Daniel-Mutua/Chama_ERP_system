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
-- Table structure for table `merry_go_round`
--

DROP TABLE IF EXISTS `merry_go_round`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `merry_go_round` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `cycle_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payout_order` int NOT NULL,
  `payout_amount` decimal(12,2) NOT NULL,
  `transaction_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `scheduled_payout_date` date NOT NULL,
  `actual_payout_date` date DEFAULT NULL,
  `status` enum('pending','paid','skipped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_mgr_chama` (`chama_id`),
  KEY `fk_mgr_member` (`member_id`),
  CONSTRAINT `fk_mgr_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mgr_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `merry_go_round`
--

LOCK TABLES `merry_go_round` WRITE;
/*!40000 ALTER TABLE `merry_go_round` DISABLE KEYS */;
INSERT INTO `merry_go_round` VALUES (1,1,1,'Q1 2026 Rotation',1,15000.00,0.00,'2026-03-31','2026-03-31','paid','2026-04-07 08:11:23','2026-04-07 08:11:23'),(2,1,2,'Q1 2026 Rotation',2,15000.00,0.00,'2026-04-30',NULL,'pending','2026-04-07 08:11:23','2026-04-07 08:11:23'),(3,1,3,'Q1 2026 Rotation',3,15000.00,0.00,'2026-05-31',NULL,'pending','2026-04-07 08:11:23','2026-04-07 08:11:23');
/*!40000 ALTER TABLE `merry_go_round` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:20:58
