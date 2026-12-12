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
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_uid` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chama_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned DEFAULT NULL,
  `source_type` enum('contribution','loan_disbursement','loan_repayment','expense','merry_go_round_payout','adjustment','reversal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `entry_type` enum('credit','debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `opening_balance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `closing_balance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `previous_transaction_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reversal_of_transaction_id` bigint unsigned DEFAULT NULL,
  `is_reversal` tinyint(1) NOT NULL DEFAULT '0',
  `balance_after` decimal(14,2) NOT NULL DEFAULT '0.00',
  `cumulative_transaction_cost` decimal(14,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_code` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transactions_transaction_uid` (`transaction_uid`),
  UNIQUE KEY `uq_transactions_source_record` (`source_type`,`source_id`),
  KEY `idx_transactions_chama_date` (`chama_id`,`transaction_date`),
  KEY `fk_transactions_member` (`member_id`),
  KEY `fk_transactions_created_by` (`created_by`),
  KEY `fk_transactions_reversal_of` (`reversal_of_transaction_id`),
  CONSTRAINT `fk_transactions_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transactions_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_transactions_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_transactions_reversal_of` FOREIGN KEY (`reversal_of_transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=227 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,'LEGACY-TXN-1',1,1,'contribution',1,'credit',5000.00,0.00,5000.00,0.00,5000.00,NULL,'41bbe60944b56aacf023e2b8c68a517d7f62232b7ecf801bc53a1e43e17ff89a',NULL,0,5000.00,0.00,'Monthly contribution by Grace Wanjiru',NULL,'2026-03-01 10:00:00',2,'2026-04-07 08:11:23'),(2,'LEGACY-TXN-2',1,2,'contribution',2,'credit',5000.00,0.00,5000.00,5000.00,10000.00,'41bbe60944b56aacf023e2b8c68a517d7f62232b7ecf801bc53a1e43e17ff89a','21ada5e260ab2fe3119736ac17764a9f24769fb6d50481b35bd9b973dac1d4b4',NULL,0,10000.00,0.00,'Monthly contribution by Peter Mwangi',NULL,'2026-03-02 10:00:00',2,'2026-04-07 08:11:23'),(3,'LEGACY-TXN-3',1,3,'contribution',3,'credit',5000.00,0.00,5000.00,10000.00,15000.00,'21ada5e260ab2fe3119736ac17764a9f24769fb6d50481b35bd9b973dac1d4b4','ffe1ba63cb2eea0601a06d32d9a2aab735d2777816438c5b9ef0d6485b5f060b',NULL,0,15000.00,0.00,'Monthly contribution by Faith Akinyi',NULL,'2026-03-03 10:00:00',2,'2026-04-07 08:11:23'),(4,'LEGACY-TXN-4',1,3,'loan_repayment',1,'credit',3000.00,0.00,3000.00,13800.00,16800.00,'fcb33b0dd08c85ea73cb7710a31618c70768f35915d6f64aed3ffe369d3adc77','c7a0b42b94f015fbbf4bd7eca3491e7d56fbb2b788c4bcad9770846595bf46a7',NULL,0,16800.00,0.00,'Loan repayment by Faith Akinyi',NULL,'2026-03-25 14:15:00',2,'2026-04-07 08:11:23'),(5,'LEGACY-TXN-5',1,NULL,'expense',1,'debit',1200.00,0.00,-1200.00,15000.00,13800.00,'ffe1ba63cb2eea0601a06d32d9a2aab735d2777816438c5b9ef0d6485b5f060b','fcb33b0dd08c85ea73cb7710a31618c70768f35915d6f64aed3ffe369d3adc77',NULL,0,13800.00,0.00,'Stationery expense',NULL,'2026-03-15 09:30:00',1,'2026-04-07 08:11:23'),(6,'LEGACY-TXN-6',1,1,'merry_go_round_payout',1,'debit',15000.00,0.00,-15000.00,16800.00,1800.00,'c7a0b42b94f015fbbf4bd7eca3491e7d56fbb2b788c4bcad9770846595bf46a7','8294b0dd9cc039f35734f1d1b4a7658ad8ef80d3880a37da9f3e82ce6d1f8803',NULL,0,1800.00,0.00,'Merry-go-round payout to Grace Wanjiru',NULL,'2026-03-31 17:00:00',1,'2026-04-07 08:11:23'),(216,'LEGACY-TXN-216',2,4,'contribution',101,'credit',100.00,0.00,100.00,90.88,190.88,NULL,'8e31817571fa9c67c2725785434f2bca6acae6aa82c44045cba3398a0039d9ef',NULL,0,190.88,0.00,'Contribution from JAMES KARIUKI','UD91905DPW','2026-04-09 09:00:00',4,'2026-04-09 12:19:08'),(217,'LEGACY-TXN-217',2,4,'contribution',102,'credit',1500.00,0.00,1500.00,190.88,1690.88,'8e31817571fa9c67c2725785434f2bca6acae6aa82c44045cba3398a0039d9ef','b8924f2423b31ba11bd1337d721307a95ec6de427bafaebd8f299cdc94242eb7',NULL,0,1690.88,0.00,'Contribution from JAMES KARIUKI','UDAQ40E4S5','2026-04-10 09:00:00',4,'2026-04-10 07:58:12'),(218,'LEGACY-TXN-218',2,15,'loan_disbursement',124,'debit',300.00,7.00,-307.00,1690.88,1383.88,'b8924f2423b31ba11bd1337d721307a95ec6de427bafaebd8f299cdc94242eb7','135faae88e9318d36bc646022415468488c2eec6422e54a5434f871bafcbc0b2',NULL,0,1383.88,7.00,'Loan disbursement to DANIEL MUTUA','UDAQ40EQLO','2026-04-10 12:00:00',4,'2026-04-10 11:02:11'),(220,'LEGACY-LOAN-1',1,3,'loan_disbursement',1,'debit',15000.00,0.00,-15000.00,1800.00,-13200.00,'8294b0dd9cc039f35734f1d1b4a7658ad8ef80d3880a37da9f3e82ce6d1f8803','53bc3ef8caf2c4609e530e5b37833841f9447a3de398228795741bd70b9bfde1',NULL,0,-13200.00,0.00,'Backfilled loan disbursement entry for Faith Akinyi',NULL,'2026-04-07 11:11:23',1,'2026-04-12 11:12:47');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-12 16:20:59
