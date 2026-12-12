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
-- Table structure for table `daraja_callback_logs`
--

DROP TABLE IF EXISTS `daraja_callback_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daraja_callback_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `daraja_transaction_id` bigint unsigned DEFAULT NULL,
  `event_source` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `processed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_daraja_callback_logs_type` (`event_type`,`created_at`),
  KEY `fk_daraja_callback_logs_transaction` (`daraja_transaction_id`),
  CONSTRAINT `fk_daraja_callback_logs_transaction` FOREIGN KEY (`daraja_transaction_id`) REFERENCES `daraja_transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daraja_callback_logs`
--

LOCK TABLES `daraja_callback_logs` WRITE;
/*!40000 ALTER TABLE `daraja_callback_logs` DISABLE KEYS */;
INSERT INTO `daraja_callback_logs` VALUES (1,NULL,'daraja','stk_callback','[]',1,'2026-04-07 13:08:18'),(2,NULL,'daraja','stk_callback','[]',1,'2026-04-07 13:08:54'),(3,NULL,'daraja','stk_callback','[]',1,'2026-04-07 13:10:24'),(4,7,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"5ed1-4ef6-8397-45e90575ca1c840\",\"CheckoutRequestID\":\"ws_CO_07042026161156257791415424\",\"ResultCode\":1037,\"ResultDesc\":\"No response from user.\"}}}',1,'2026-04-07 13:12:21'),(5,8,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"5ed1-4ef6-8397-45e90575ca1c888\",\"CheckoutRequestID\":\"ws_CO_07042026161331497748366518\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-07 13:13:50'),(6,9,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"f76c-4979-bad9-13bdf895291016645\",\"CheckoutRequestID\":\"ws_CO_07042026161421674748366518\",\"ResultCode\":0,\"ResultDesc\":\"The service request is processed successfully.\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":20},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"UD76I042LT\"},{\"Name\":\"Balance\"},{\"Name\":\"TransactionDate\",\"Value\":20260407161428},{\"Name\":\"PhoneNumber\",\"Value\":254748366518}]}}}}',1,'2026-04-07 13:14:27'),(7,10,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"2abe-4b1b-b493-abfdb7c848c62150\",\"CheckoutRequestID\":\"ws_CO_07042026175138600791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-07 14:52:00'),(8,11,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"5ed1-4ef6-8397-45e90575ca1c2150\",\"CheckoutRequestID\":\"ws_CO_07042026175221266791415424\",\"ResultCode\":1037,\"ResultDesc\":\"No response from user.\"}}}',1,'2026-04-07 14:52:45'),(9,12,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"c77b-414d-bbe5-3f551f22e19929999\",\"CheckoutRequestID\":\"ws_CO_07042026175500872791415424\",\"ResultCode\":0,\"ResultDesc\":\"The service request is processed successfully.\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":10},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"UD719BUISZ\"},{\"Name\":\"Balance\"},{\"Name\":\"TransactionDate\",\"Value\":20260407175509},{\"Name\":\"PhoneNumber\",\"Value\":254791415424}]}}}}',1,'2026-04-07 14:55:08'),(10,13,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"2abe-4b1b-b493-abfdb7c848c62426\",\"CheckoutRequestID\":\"ws_CO_07042026182237015791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-07 15:22:51'),(11,17,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"5ed1-4ef6-8397-45e90575ca1c2604\",\"CheckoutRequestID\":\"ws_CO_07042026184456293740021213\",\"ResultCode\":1037,\"ResultDesc\":\"No response from user.\"}}}',1,'2026-04-07 15:45:22'),(12,18,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"c77b-414d-bbe5-3f551f22e19930447\",\"CheckoutRequestID\":\"ws_CO_07042026184521861791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-07 15:45:33'),(13,19,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"f76c-4979-bad9-13bdf895291021660\",\"CheckoutRequestID\":\"ws_CO_07042026184810024791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-07 15:48:27'),(14,21,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"4289-403c-bdea-c088fb4066201349\",\"CheckoutRequestID\":\"ws_CO_08042026125522902791415424\",\"ResultCode\":1037,\"ResultDesc\":\"No response from user.\"}}}',1,'2026-04-08 09:55:53'),(15,24,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"2c4e-45a7-b10a-abd5231c17d34102\",\"CheckoutRequestID\":\"ws_CO_08042026171325854791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-08 14:13:40'),(16,25,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"7442-44cb-9b0a-addc1c03bce84200\",\"CheckoutRequestID\":\"ws_CO_08042026174944590791415424\",\"ResultCode\":1037,\"ResultDesc\":\"No response from user.\"}}}',1,'2026-04-08 14:50:10'),(17,26,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"32b4-47b6-b155-786c7734a9563832\",\"CheckoutRequestID\":\"ws_CO_08042026175035747791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-08 14:50:58'),(18,32,'daraja','stk_callback','{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"4fc3-48fe-ab8c-29dc87b3dc4321455\",\"CheckoutRequestID\":\"ws_CO_12042026135629788791415424\",\"ResultCode\":1032,\"ResultDesc\":\"Request Cancelled by user.\"}}}',1,'2026-04-12 10:56:40');
/*!40000 ALTER TABLE `daraja_callback_logs` ENABLE KEYS */;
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
