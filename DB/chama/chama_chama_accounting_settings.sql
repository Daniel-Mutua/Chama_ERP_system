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
-- Table structure for table `chama_accounting_settings`
--

DROP TABLE IF EXISTS `chama_accounting_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chama_accounting_settings` (
  `chama_id` bigint unsigned NOT NULL,
  `opening_balance_date` date NOT NULL,
  `opening_balance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `opening_notes` text COLLATE utf8mb4_unicode_ci,
  `policy_cutover_date` date DEFAULT '2026-04-10',
  `equity_brought_forward` decimal(14,2) DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`chama_id`),
  KEY `fk_chama_accounting_settings_created_by` (`created_by`),
  KEY `fk_chama_accounting_settings_updated_by` (`updated_by`),
  CONSTRAINT `fk_chama_accounting_settings_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chama_accounting_settings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_chama_accounting_settings_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chama_accounting_settings`
--

LOCK TABLES `chama_accounting_settings` WRITE;
/*!40000 ALTER TABLE `chama_accounting_settings` DISABLE KEYS */;
INSERT INTO `chama_accounting_settings` VALUES (1,'2026-03-01',0.00,'Auto-created accounting settings during balance-sheet hardening backfill.','2026-04-10',-16200.00,1,NULL,'2026-04-10 16:27:50','2026-04-12 11:12:47'),(2,'2026-04-01',90.88,'Opening balance supplied by admin for fresh April 2026 go-live | April 2026 monthly dues were already included in the opening member loan balances and were marked as settled at go-live.','2026-04-10',20009.38,4,NULL,'2026-04-07 10:02:15','2026-04-12 10:29:33'),(6,'2026-04-12',0.00,'Initial opening balance','2026-04-10',0.00,9,9,'2026-04-12 13:15:01','2026-04-12 13:15:01');
/*!40000 ALTER TABLE `chama_accounting_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:21:02
