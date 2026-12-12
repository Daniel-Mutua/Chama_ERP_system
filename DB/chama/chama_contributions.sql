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
-- Table structure for table `contributions`
--

DROP TABLE IF EXISTS `contributions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contributions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `due_covered_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `loan_applied_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `savings_applied_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `contribution_date` date NOT NULL,
  `schedule_type` enum('weekly','monthly','adhoc') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `payment_method` enum('cash','mpesa','bank','cheque') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mpesa',
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_reversed` tinyint(1) NOT NULL DEFAULT '0',
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` bigint unsigned DEFAULT NULL,
  `reversal_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reversal_transaction_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `recorded_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contributions_chama_idempotency` (`chama_id`,`idempotency_key`),
  KEY `idx_contributions_chama_date` (`chama_id`,`contribution_date`),
  KEY `fk_contributions_member` (`member_id`),
  KEY `fk_contributions_recorded_by` (`recorded_by`),
  KEY `fk_contributions_reversed_by` (`reversed_by`),
  KEY `fk_contributions_reversal_transaction` (`reversal_transaction_id`),
  CONSTRAINT `fk_contributions_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contributions_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contributions_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_contributions_reversal_transaction` FOREIGN KEY (`reversal_transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contributions_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contributions`
--

LOCK TABLES `contributions` WRITE;
/*!40000 ALTER TABLE `contributions` DISABLE KEYS */;
INSERT INTO `contributions` VALUES (1,1,1,5000.00,0.00,0.00,0.00,5000.00,'2026-03-01','monthly','2026-03-01','2026-03-31','mpesa','MPESA-1001',NULL,0,NULL,NULL,NULL,NULL,'March contribution',2,'2026-04-07 08:11:23','2026-04-12 11:12:47'),(2,1,2,5000.00,0.00,0.00,0.00,5000.00,'2026-03-02','monthly','2026-03-01','2026-03-31','bank','BANK-1002',NULL,0,NULL,NULL,NULL,NULL,'March contribution',2,'2026-04-07 08:11:23','2026-04-12 11:12:47'),(3,1,3,5000.00,0.00,0.00,0.00,5000.00,'2026-03-03','monthly','2026-03-01','2026-03-31','cash','CASH-1003',NULL,0,NULL,NULL,NULL,NULL,'March contribution',2,'2026-04-07 08:11:23','2026-04-12 11:12:47'),(101,2,4,100.00,0.00,0.00,100.00,0.00,'2026-04-09','adhoc',NULL,NULL,'mpesa','UD91905DPW',NULL,0,NULL,NULL,NULL,NULL,NULL,4,'2026-04-09 12:19:08','2026-04-09 12:19:08'),(102,2,4,1500.00,0.00,0.00,1468.50,31.50,'2026-04-10','adhoc',NULL,NULL,'mpesa','UDAQ40E4S5',NULL,0,NULL,NULL,NULL,NULL,NULL,4,'2026-04-10 07:58:12','2026-04-10 07:58:12');
/*!40000 ALTER TABLE `contributions` ENABLE KEYS */;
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
