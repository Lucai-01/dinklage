-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: dinklage_db
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `user_email` varchar(100) NOT NULL,
  `action` varchar(255) NOT NULL,
  `category` enum('Login','Booking','Edit','Delete','Security') NOT NULL,
  `result` enum('SUCCESS','FAILED') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,'2026-12-07 23:12:08','victorcairel@gmail.com','Created new account','Login','SUCCESS'),(2,'2026-12-07 23:12:28','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(3,'2026-12-07 23:12:43','victorcairel@gmail.com','Logged out','Login','SUCCESS'),(4,'2026-12-08 13:26:46','unknown','Failed Log in for victorcairel@gmail.om','Login','FAILED'),(5,'2026-12-08 13:28:17','unknown','Failed Log in for victorianocairel@gmail.com','Login','FAILED'),(6,'2026-12-08 13:29:12','unknown','Failed Log in for victorcairel@gmail.om','Login','FAILED'),(7,'2026-12-08 13:30:53','unknown','Failed Log in for victorcairel@gmail.om','Login','FAILED'),(8,'2026-12-08 13:31:12','unknown','Failed Log in for victorcairel@gmail.om','Login','FAILED'),(9,'2026-12-08 13:34:18','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(10,'2026-12-08 22:32:23','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(11,'2026-12-08 22:32:40','victorcairel@gmail.com','Logged out','Login','SUCCESS'),(12,'2026-12-08 22:32:59','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(13,'2026-12-08 22:33:12','victorcairel@gmail.com','Created database backup: dinklage_backup_2026-12-08_14-33-12_3f107ca6.sql','Security','SUCCESS'),(14,'2026-12-08 22:33:53','victorcairel@gmail.com','Downloaded backup file: dinklage_backup_2026-12-08_14-33-12_3f107ca6.sql','Security','SUCCESS'),(15,'2026-12-08 22:43:45','victorcairel@gmail.com','Logged out','Login','SUCCESS'),(16,'2026-12-08 22:44:53','PlayerPlayer@gmail.com','Created new account','Login','SUCCESS'),(17,'2026-12-08 22:45:07','PlayerPlayer@gmail.com','Logged in','Login','SUCCESS'),(18,'2026-12-08 22:45:13','PlayerPlayer@gmail.com','Logged out','Login','SUCCESS'),(19,'2026-12-08 22:45:30','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(20,'2026-12-09 01:13:58','victorcairel@gmail.com','Logged out','Login','SUCCESS'),(21,'2026-12-09 16:17:06','victorcairel@gmail.com','Logged in','Login','SUCCESS'),(22,'2026-12-09 16:30:37','victorcairel@gmail.com','Logged out','Login','SUCCESS'),(23,'2026-12-09 16:31:13','PlayerPlayer@gmail.com','Logged in','Login','SUCCESS'),(24,'2026-12-09 16:31:25','PlayerPlayer@gmail.com','Logged out','Login','SUCCESS'),(25,'2026-12-09 16:47:38','victorcairel@gmail.com','Failed Log in for victorcairel@gmail.com','Login','FAILED'),(26,'2026-12-09 16:48:04','victorcairel@gmail.com','Logged in','Login','SUCCESS');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courts`
--

DROP TABLE IF EXISTS `courts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `courts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `court_name` varchar(100) NOT NULL,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT '250.00',
  `status` enum('Available','Maintenance') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courts`
--

LOCK TABLES `courts` WRITE;
/*!40000 ALTER TABLE `courts` DISABLE KEYS */;
INSERT INTO `courts` VALUES (1,'Court 1 - Indoor',250.00,'Available'),(2,'Court 2 - Indoor',250.00,'Available'),(3,'Court 3 - Indoor',250.00,'Available');
/*!40000 ALTER TABLE `courts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `intrusion_alerts`
--

DROP TABLE IF EXISTS `intrusion_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `intrusion_alerts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `target_email` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_count` int NOT NULL,
  `description` varchar(255) NOT NULL,
  `status` enum('Active','Resolved') NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `intrusion_alerts`
--

LOCK TABLES `intrusion_alerts` WRITE;
/*!40000 ALTER TABLE `intrusion_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `intrusion_alerts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `court_id` int NOT NULL,
  `booking_date` date NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `contact_encrypted` text NOT NULL,
  `notes_encrypted` text,
  `status` enum('Confirmed','Cancelled') NOT NULL DEFAULT 'Confirmed',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `court_id` (`court_id`),
  CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservations`
--

LOCK TABLES `reservations` WRITE;
/*!40000 ALTER TABLE `reservations` DISABLE KEYS */;
/*!40000 ALTER TABLE `reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_type` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_type` (`role_type`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Admin'),(3,'Player'),(2,'Staff');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int NOT NULL,
  `failed_attempts` int DEFAULT '0',
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Victor Cairel','victorcairel@gmail.com','$2y$10$SeQgrBi2hS3UnjBrK.tFH.Ny4OGkljIAoJd7WIeZi4ZHn4prI5v0O',1,0,NULL,'2026-12-07 23:12:08'),(2,'PlayerPlayer','PlayerPlayer@gmail.com','$2y$10$XHhnFwkuHCrlqBQbxY7jvuutuyb0KarIo/Zu38NCStiliZXr6EUaG',3,0,NULL,'2026-12-08 22:44:53');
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

-- Dump completed on 2026-12-09 17:09:47
