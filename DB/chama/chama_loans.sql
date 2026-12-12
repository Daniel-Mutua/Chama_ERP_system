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
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `source_type` enum('admin_direct','member_request') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin_direct',
  `requested_amount` decimal(12,2) DEFAULT NULL,
  `requested_due_date` date DEFAULT NULL,
  `request_note` text COLLATE utf8mb4_unicode_ci,
  `request_idempotency_key` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decision_note` text COLLATE utf8mb4_unicode_ci,
  `requested_by_user_id` bigint unsigned DEFAULT NULL,
  `principal_amount` decimal(12,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `total_payable` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount_approved` decimal(12,2) DEFAULT NULL,
  `transaction_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` enum('cash','mpesa','bank','cheque') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_no` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disbursement_idempotency_key` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reversal_transaction_id` bigint unsigned DEFAULT NULL,
  `reversal_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_opening_balance` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','approved','rejected','disbursed','closed','reversed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loans_chama_request_idempotency` (`chama_id`,`request_idempotency_key`),
  UNIQUE KEY `uq_loans_chama_disbursement_idempotency` (`chama_id`,`disbursement_idempotency_key`),
  KEY `idx_loans_chama_status` (`chama_id`,`status`),
  KEY `fk_loans_member` (`member_id`),
  KEY `fk_loans_approved_by` (`approved_by`),
  KEY `idx_loans_source_status` (`chama_id`,`source_type`,`status`),
  KEY `fk_loans_requested_by` (`requested_by_user_id`),
  KEY `idx_loans_chama_opening` (`chama_id`,`is_opening_balance`),
  KEY `fk_loans_reversal_transaction` (`reversal_transaction_id`),
  CONSTRAINT `fk_loans_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_loans_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_loans_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_loans_requested_by` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_loans_reversal_transaction` FOREIGN KEY (`reversal_transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loans`
--

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
INSERT INTO `loans` VALUES (1,1,3,'admin_direct',NULL,NULL,NULL,NULL,NULL,NULL,15000.00,12.50,16875.00,15000.00,0.00,NULL,NULL,NULL,NULL,NULL,0,'approved','2026-06-30','2026-04-07 11:11:23','2026-04-07 11:11:23',1,'School fees support','2026-04-07 08:11:23','2026-04-07 08:11:23'),(113,2,14,'admin_direct',NULL,NULL,NULL,NULL,NULL,NULL,12690.00,0.00,12690.00,12690.00,0.00,NULL,NULL,NULL,NULL,NULL,1,'disbursed',NULL,'2026-04-01 12:00:00','2026-04-01 12:00:00',4,'Opening carried-forward loan balance | Opening loan balance carried forward','2026-04-07 10:02:15','2026-04-10 12:48:45'),(114,2,13,'admin_direct',NULL,NULL,NULL,NULL,NULL,NULL,2890.00,0.00,2890.00,2890.00,0.00,NULL,NULL,NULL,NULL,NULL,1,'disbursed',NULL,'2026-04-01 12:00:00','2026-04-01 12:00:00',4,'Opening carried-forward loan balance | Opening loan balance carried forward','2026-04-07 10:02:15','2026-04-10 12:48:45'),(115,2,15,'admin_direct',NULL,NULL,NULL,NULL,NULL,NULL,2770.00,0.00,2770.00,2770.00,0.00,NULL,NULL,NULL,NULL,NULL,1,'disbursed',NULL,'2026-04-01 12:00:00','2026-04-01 12:00:00',4,'Opening carried-forward loan balance | Opening loan balance carried forward','2026-04-07 10:02:15','2026-04-10 12:48:45'),(116,2,4,'admin_direct',NULL,NULL,NULL,NULL,NULL,NULL,1568.50,0.00,1568.50,1568.50,0.00,NULL,NULL,NULL,NULL,NULL,1,'closed',NULL,'2026-04-01 12:00:00','2026-04-01 12:00:00',4,'Opening carried-forward loan balance | Opening loan balance carried forward','2026-04-07 10:02:15','2026-04-10 12:48:45'),(124,2,15,'admin_direct',NULL,NULL,NULL,NULL,NULL,4,300.00,10.00,330.00,300.00,7.00,'mpesa','UDAQ40EQLO',NULL,NULL,NULL,0,'disbursed','2026-05-10','2026-04-10 12:00:00','2026-04-10 12:00:00',4,'Disbursed loan to Daniel Mutua','2026-04-10 11:02:11','2026-04-10 11:02:11');
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:21:05
