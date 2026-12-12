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
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chama_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `member_id` bigint unsigned DEFAULT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('info','warning','error') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `subject_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `request_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `context_json` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_chama_created` (`chama_id`,`created_at`),
  KEY `idx_activity_logs_category_created` (`category`,`created_at`),
  KEY `fk_activity_logs_user` (`user_id`),
  KEY `fk_activity_logs_member` (`member_id`),
  CONSTRAINT `fk_activity_logs_chama` FOREIGN KEY (`chama_id`) REFERENCES `chamas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_activity_logs_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (3,1,NULL,NULL,'finance','ledger_integrity_failed','warning','ledger',NULL,'cf2ad2c61d5dfb1943d79907',NULL,'Ledger integrity verification detected anomalies.','{\"anomaly_count\":4,\"sample\":[{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":1,\"expected\":5000,\"actual\":0},{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":2,\"expected\":5000,\"actual\":0},{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":3,\"expected\":5000,\"actual\":0},{\"type\":\"missing_loan_disbursement_ledger_entry\",\"message\":\"A disbursed loan record is missing its ledger transaction.\",\"source_id\":1}]}','2026-04-12 11:05:21'),(4,1,NULL,NULL,'finance','ledger_integrity_failed','warning','ledger',NULL,'6da176ed3aff0f0410a9cad1',NULL,'Ledger integrity verification detected anomalies.','{\"anomaly_count\":4,\"sample\":[{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":1,\"expected\":5000,\"actual\":0},{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":2,\"expected\":5000,\"actual\":0},{\"type\":\"contribution_allocation_mismatch\",\"message\":\"Contribution allocation totals do not match the recorded amount.\",\"source_type\":\"contribution\",\"source_id\":3,\"expected\":5000,\"actual\":0},{\"type\":\"missing_loan_disbursement_ledger_entry\",\"message\":\"A disbursed loan record is missing its ledger transaction.\",\"source_id\":1}]}','2026-04-12 11:05:42'),(5,2,5,14,'finance','loan_requested','info','loan',127,'0c11ca44d5f3f78387c08983','::1','Loan request submitted successfully.','{\"requested_amount\":400,\"request_idempotency_key\":\"006e355318c57e3177ffc2f2fa70cf48\"}','2026-04-12 12:13:13'),(6,2,4,14,'finance','loan_rejected','info','loan',127,'6be29fce9d194f851c0b2bd8','::1','Loan request rejected.','{\"reason\":\"please clear the outstanding loan first\"}','2026-04-12 12:13:48'),(7,2,4,4,'finance','contribution_recorded','info','contribution',104,'6b72f7599d7ac19c8ca98547','::1','Contribution recorded successfully.','{\"ledger_transaction_id\":221,\"amount\":50,\"transaction_cost\":0,\"due_covered_amount\":0,\"loan_applied_amount\":0,\"savings_applied_amount\":50,\"idempotency_key\":\"eabe26770776e8d6ee4cada8e7d15dc4\"}','2026-04-12 12:29:33'),(8,2,4,4,'finance','transaction_reversed','warning','transaction',221,'985f3470f305a53c822f3ad8',NULL,'Ledger transaction reversed.','{\"reversal_transaction_id\":224,\"source_type\":\"contribution\",\"source_id\":104,\"reason\":\"Test contribution entered for verification only.\"}','2026-04-12 12:40:02'),(9,2,4,4,'finance','reversed_bundle_deleted','warning','transaction',221,'a15ffedca76d8e416df4226c',NULL,'A reversed transaction bundle was permanently deleted.','{\"operation\":\"deleted\",\"deleted_reversal_transaction_id\":224,\"deleted_original_transaction_id\":221,\"source_type\":\"contribution\",\"source_id\":104,\"reason\":\"Removing a reversed test transaction bundle.\"}','2026-04-12 12:54:52'),(10,2,4,4,'finance','contribution_recorded','info','contribution',105,'4b7a2c920f6782423c27d23d','::1','Contribution recorded successfully.','{\"ledger_transaction_id\":225,\"amount\":140,\"transaction_cost\":0,\"due_covered_amount\":0,\"loan_applied_amount\":0,\"savings_applied_amount\":140,\"idempotency_key\":\"41e69cf624a9603ee80234aa9e307262\"}','2026-04-12 12:57:15'),(11,2,4,4,'finance','transaction_reversed','warning','transaction',225,'cadac63af84a6290260d3e3c','::1','Ledger transaction reversed.','{\"reversal_transaction_id\":226,\"source_type\":\"contribution\",\"source_id\":105,\"reason\":\"the transaction was dummy\"}','2026-04-12 12:58:10'),(12,2,4,4,'finance','reversed_bundle_deleted','warning','transaction',225,'0a74a962e98e66ea8c1ef205','::1','A reversed transaction bundle was permanently deleted.','{\"operation\":\"deleted\",\"deleted_reversal_transaction_id\":226,\"deleted_original_transaction_id\":225,\"source_type\":\"contribution\",\"source_id\":105,\"reason\":\"it is no longer usefull\"}','2026-04-12 12:58:40');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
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
