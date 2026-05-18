-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: user
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Temporary table structure for view `active_residents`
--

DROP TABLE IF EXISTS `active_residents`;
/*!50001 DROP VIEW IF EXISTS `active_residents`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `active_residents` AS SELECT
 1 AS `resident_id`,
  1 AS `household_id`,
  1 AS `profile_photo`,
  1 AS `voters`,
  1 AS `gender`,
  1 AS `dob`,
  1 AS `birthplace`,
  1 AS `pwd`,
  1 AS `single_parent`,
  1 AS `first_name`,
  1 AS `middle_name`,
  1 AS `last_name`,
  1 AS `suffix`,
  1 AS `civil_status`,
  1 AS `religion`,
  1 AS `nationality`,
  1 AS `house_number`,
  1 AS `street`,
  1 AS `address`,
  1 AS `municipality`,
  1 AS `zip`,
  1 AS `barangay`,
  1 AS `purok`,
  1 AS `contact_number`,
  1 AS `email`,
  1 AS `father_name`,
  1 AS `mother_name`,
  1 AS `guardian_name`,
  1 AS `guardian_contact`,
  1 AS `created_at`,
  1 AS `updated_at`,
  1 AS `archived_at`,
  1 AS `archived_by` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `active_sessions`
--

DROP TABLE IF EXISTS `active_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(128) NOT NULL,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` datetime DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id` (`session_id`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_username` (`username`),
  KEY `idx_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `active_sessions`
--

LOCK TABLES `active_sessions` WRITE;
/*!40000 ALTER TABLE `active_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `active_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `module` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `record_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_action` (`action`),
  KEY `idx_module` (`module`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_composite` (`username`,`action`,`created_at`),
  KEY `idx_record_id` (`record_id`)
) ENGINE=InnoDB AUTO_INCREMENT=248 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (69,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:05:37',NULL),(70,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:12:14',NULL),(71,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:30:50',NULL),(72,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:57:03',NULL),(73,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:28',NULL),(74,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:29',NULL),(75,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:30',NULL),(76,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:31',NULL),(77,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:15:28',NULL),(78,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:15:29',NULL),(79,'Clark','UPDATE','Profile','Updated profile picture','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:31:26',NULL),(80,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 06:04:47',NULL),(81,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 06:04:47',NULL),(82,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(83,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(84,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(85,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(86,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:25',NULL),(87,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:25',NULL),(88,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:26',NULL),(89,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:26',NULL),(90,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(91,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(92,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(93,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(94,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:31',NULL),(95,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:31',NULL),(96,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:38',NULL),(97,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:38',NULL),(98,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:43:35',NULL),(99,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:43:38',NULL),(100,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:48:11',NULL),(101,'clark','CREATE','Resident','Added new resident: Carl Jones Lagarf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:54:22',6),(102,'clark','ARCHIVE','Resident','Archived resident: Javan Juario Juario','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:14:44',1),(103,'clark','CREATE','Resident','Added new resident: Jezrel Nobleza Nobleza','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:23:31',7),(104,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:52:07',NULL),(105,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:22:44',NULL),(106,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:04',NULL),(107,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:19',NULL),(108,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:20',NULL),(109,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:28',NULL),(110,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:34',NULL),(111,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:26:05',NULL),(112,'clark','DELETE_BACKUP','Backup & Restore','Deleted backup file: backup_2025-10-19_22-23-43.sql','::1',NULL,'2025-10-19 20:26:20',NULL),(113,'Jess','UPDATE','Resident','Updated resident: Carl Jones Lagarf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:54:00',6),(114,'Jess','UPDATE','Resident','Updated resident: Carl Jones Lagarf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:54:02',6),(115,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:27',NULL),(116,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:41',NULL),(117,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:43',NULL),(118,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:44',NULL),(119,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:48',NULL),(120,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:51',NULL),(121,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:58:54',NULL),(122,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:59:18',NULL),(123,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 05:59:21',NULL),(124,'Jess','CREATE','Resident','Added new resident: Charles Angel Amor Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:05:04',8),(125,'Jess','UPDATE','Resident','Updated resident: Charles Angel Amor Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:05:32',8),(126,'Jess','CREATE','Resident','Added new resident: Charles Angel Amor Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:06:45',9),(127,'Jess','UPDATE','Resident','Updated resident: Charles Angel Amor Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:07:13',9),(128,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:31',NULL),(129,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:35',NULL),(130,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:35',NULL),(131,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:35',NULL),(132,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:36',NULL),(133,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:36',NULL),(134,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:36',NULL),(135,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:36',NULL),(136,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:37',NULL),(137,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:37',NULL),(138,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:37',NULL),(139,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:37',NULL),(140,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:37',NULL),(141,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(142,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(143,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(144,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(145,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(146,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:38',NULL),(147,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:39',NULL),(148,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:39',NULL),(149,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:39',NULL),(150,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:41',NULL),(151,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:42',NULL),(152,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:42',NULL),(153,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:19:43',NULL),(154,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:17',NULL),(155,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:17',NULL),(156,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:17',NULL),(157,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:17',NULL),(158,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:17',NULL),(159,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(160,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(161,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(162,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(163,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(164,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:18',NULL),(165,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:19',NULL),(166,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:19',NULL),(167,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:19',NULL),(168,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:19',NULL),(169,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:19',NULL),(170,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:20',NULL),(171,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-08 06:20:20',NULL),(172,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:35',NULL),(173,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:39',NULL),(174,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:41',NULL),(175,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:42',NULL),(176,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:43',NULL),(177,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:43',NULL),(178,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:44',NULL),(179,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:24:44',NULL),(180,'Jess','CREATE','Resident','Added new resident: Christian Angel Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:27:45',10),(181,'Jess','CREATE','Resident','Added new resident: Francis Amor Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:29:44',11),(182,'Jess','CREATE','Resident','Added new resident: Francis Carl Dayono','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:30:24',12),(183,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:00',NULL),(184,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:02',NULL),(185,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:08',NULL),(186,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:09',NULL),(187,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:21',NULL),(188,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:31:43',NULL),(189,'Jess','DELETE_BACKUP','Backup & Restore','Deleted backup file: backup_2025-10-24_08-28-09.sql','::1',NULL,'2025-11-10 10:32:10',NULL),(190,'Jess','DELETE_BACKUP','Backup & Restore','Deleted backup file: backup_2025-10-19_22-26-35.sql','::1',NULL,'2025-11-10 10:32:18',NULL),(191,'Jess','DELETE_BACKUP','Backup & Restore','Deleted backup file: backup_2025-11-10_11-24-56.sql','::1',NULL,'2025-11-10 10:32:29',NULL),(192,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:34:36',NULL),(193,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 10:43:59',NULL),(194,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:56:35',NULL),(195,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:00',NULL),(196,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:00',NULL),(197,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:00',NULL),(198,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(199,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(200,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(201,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(202,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(203,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:01',NULL),(204,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(205,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(206,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(207,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(208,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(209,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(210,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:02',NULL),(211,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:15',NULL),(212,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:15',NULL),(213,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:15',NULL),(214,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:15',NULL),(215,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:15',NULL),(216,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(217,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(218,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(219,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(220,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(221,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:16',NULL),(222,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:17',NULL),(223,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:17',NULL),(224,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:57:17',NULL),(225,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:58:32',NULL),(226,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:58:35',NULL),(227,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 11:58:42',NULL),(228,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:01:22',NULL),(229,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:07',NULL),(230,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:15',NULL),(231,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:20',NULL),(232,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(233,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(234,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(235,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(236,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(237,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:21',NULL),(238,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:22',NULL),(239,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:23',NULL),(240,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:23',NULL),(241,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:26',NULL),(242,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:26',NULL),(243,'Jess','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-10 12:05:45',NULL),(244,'jess','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2025-11-27 06:43:38',NULL),(245,'dave','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2025-11-27 07:18:35',NULL),(246,'dave','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2025-11-27 11:31:58',NULL),(247,'dave','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2025-11-27 11:36:19',NULL);
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `archived_residents`
--

DROP TABLE IF EXISTS `archived_residents`;
/*!50001 DROP VIEW IF EXISTS `archived_residents`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `archived_residents` AS SELECT
 1 AS `resident_id`,
  1 AS `household_id`,
  1 AS `profile_photo`,
  1 AS `voters`,
  1 AS `gender`,
  1 AS `dob`,
  1 AS `birthplace`,
  1 AS `pwd`,
  1 AS `single_parent`,
  1 AS `first_name`,
  1 AS `middle_name`,
  1 AS `last_name`,
  1 AS `suffix`,
  1 AS `civil_status`,
  1 AS `religion`,
  1 AS `nationality`,
  1 AS `house_number`,
  1 AS `street`,
  1 AS `address`,
  1 AS `municipality`,
  1 AS `zip`,
  1 AS `barangay`,
  1 AS `purok`,
  1 AS `contact_number`,
  1 AS `email`,
  1 AS `father_name`,
  1 AS `mother_name`,
  1 AS `guardian_name`,
  1 AS `guardian_contact`,
  1 AS `created_at`,
  1 AS `updated_at`,
  1 AS `archived_at`,
  1 AS `archived_by`,
  1 AS `days_archived` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `barangay_officials`
--

DROP TABLE IF EXISTS `barangay_officials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barangay_officials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `position` varchar(50) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `term_start` date NOT NULL,
  `term_end` date NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_position` (`position`),
  KEY `idx_status` (`status`),
  KEY `idx_term` (`term_start`,`term_end`),
  KEY `idx_archived_at` (`archived_at`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barangay_officials`
--

LOCK TABLES `barangay_officials` WRITE;
/*!40000 ALTER TABLE `barangay_officials` DISABLE KEYS */;
INSERT INTO `barangay_officials` VALUES (1,'Nobleza','Barangay Captain','09987654321','test@gmail.com','abugon','2025-09-26','2026-10-20','Active','uploads/officials/6911d3c4eabcb.jpg','2025-09-25 23:26:46','2025-11-10 12:00:04',NULL,NULL),(2,'test','Barangay Tanod','09123456789','test@gmail.com','testasaasdas','2025-09-26','2027-11-26','Active',NULL,'2025-09-26 00:11:19','2025-09-26 00:11:19',NULL,NULL),(3,'Charles Angle Amor Dayonos','Barangay Captain','09606789032','','','2025-11-08','2029-12-14','Active','uploads/officials/690edf22b75cd.jpg','2025-11-08 06:10:57','2025-11-27 11:52:30',NULL,NULL),(4,'Johnlee Inting','Barangay Tanod','09169169169','johnlee@gmail.com','Pluto','1950-01-02','2069-01-02','Active','uploads/officials/692843961cbc4.png','2025-11-27 12:27:02','2025-11-27 12:27:02',NULL,NULL);
/*!40000 ALTER TABLE `barangay_officials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `barangay_settings`
--

DROP TABLE IF EXISTS `barangay_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barangay_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `barangay_name` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `region` varchar(100) NOT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email_address` varchar(100) DEFAULT NULL,
  `barangay_logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barangay_settings`
--

LOCK TABLES `barangay_settings` WRITE;
/*!40000 ALTER TABLE `barangay_settings` DISABLE KEYS */;
INSERT INTO `barangay_settings` VALUES (1,'Barangay Abugon','Sibonga','Cebu','Central Visayas (Region VII)','6329','(038) 123-4567','barangayabugon@gmail.com','','Barangay Abugon is a progressive rural barangay located in the municipality of Sibonga, Cebu. Known for its peaceful community and dedicated public service.','2025-09-25 23:41:38','2025-09-26 00:58:11');
/*!40000 ALTER TABLE `barangay_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blotter_records`
--

DROP TABLE IF EXISTS `blotter_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blotter_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `case_number` varchar(20) NOT NULL,
  `incident_type` varchar(50) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `incident_location` varchar(255) NOT NULL,
  `complainant_name` varchar(100) NOT NULL,
  `complainant_contact` varchar(15) DEFAULT NULL,
  `complainant_address` text DEFAULT NULL,
  `respondent_name` varchar(100) NOT NULL,
  `respondent_contact` varchar(15) DEFAULT NULL,
  `respondent_address` text DEFAULT NULL,
  `incident_details` text NOT NULL,
  `witness_names` text DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `status` enum('Pending','Under Investigation','Resolved','Dismissed') NOT NULL DEFAULT 'Pending',
  `reported_by` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `case_number` (`case_number`),
  UNIQUE KEY `unique_case_number` (`case_number`),
  KEY `idx_incident_type` (`incident_type`),
  KEY `idx_status` (`status`),
  KEY `idx_incident_date` (`incident_date`),
  KEY `idx_complainant` (`complainant_name`),
  KEY `idx_respondent` (`respondent_name`),
  KEY `idx_archived_at` (`archived_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blotter_records`
--

LOCK TABLES `blotter_records` WRITE;
/*!40000 ALTER TABLE `blotter_records` DISABLE KEYS */;
INSERT INTO `blotter_records` VALUES (1,'BLT-2025-5738','Physical Assault','2025-09-25','20:11:00','asdasddas','asasd','12123123','asdasas','asdasdas','adasda','asdasdasd','asdasd','asasdas','adasdasd','Resolved','clark','2025-09-26 00:12:01','2025-09-26 00:56:57',NULL,NULL),(2,'BLT-2025-0245','Theft','2025-11-06','14:14:00','Dapit Sibonga Community College','Charles Angel Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Nobleza','09676776768','Abugon, Sibonga, Cebu','ga away ragu, lingaw² ba','Naruto Uzumaki og si Sasuke Uchiha','Hon. Son Goku','Resolved','Jess','2025-11-08 06:15:37','2025-11-27 11:53:07',NULL,NULL),(3,'BLT-2025-4254','Theft','2025-11-02','14:03:00','Dapit Sibonga Community College','Charles Angel Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Nobleza','09676776768','Abugon, Sibonga, Cebu','dfsdff','sdfsdf','sdfsdf','Pending','Jess','2025-11-08 06:19:08','2025-11-08 06:19:08',NULL,NULL),(4,'BLT-2025-6831','Verbal Assault','2025-11-25','13:55:00','Cambuntan Bridge','Charles Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Amore','09676776768','Abugon, Sibonga, Cebu','kalagot kaayo ang amaw, gi dam-agan ko\'g way hinungdan.','','Punong Barangay','Pending','Jess','2025-11-27 11:56:32','2025-11-27 11:56:32',NULL,NULL),(5,'BLT-2025-0028','Verbal Assault','2025-11-25','13:55:00','Cambuntan Bridge','Charles Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Amore','09676776768','Abugon, Sibonga, Cebu','kalagot kaayo ang amaw, gi dam-agan ko\'g way hinungdan.','','Punong Barangay','Pending','Jess','2025-11-27 12:02:18','2025-11-27 12:02:18',NULL,NULL),(6,'BLT-2025-1679','Verbal Assault','2025-11-25','13:55:00','Cambuntan Bridge','Charles Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Amore','09676776768','Abugon, Sibonga, Cebu','kalagot kaayo ang amaw, gi dam-agan ko\'g way hinungdan.','','Punong Barangay','Pending','Jess','2025-11-27 12:02:22','2025-11-27 12:02:22',NULL,NULL),(7,'BLT-2025-5243','Verbal Assault','2025-11-26','20:03:00','Cambuntan Bridge','Charles Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Amore','09676776768','Abugon, Sibonga, Cebu','kweesa','','','Pending','Jess','2025-11-27 12:03:50','2025-11-27 12:03:50',NULL,NULL),(8,'BLT-2025-2851','Harassment','2025-11-27','19:07:00','Cambuntan Bridge','Charles Dayono','09606789111','Abugon, Sibonga, Cebu','Jessrel Amore','09676776768','Abugon, Sibonga, Cebu','test','test','test','Pending','Jess','2025-11-27 12:07:43','2025-11-27 12:07:43',NULL,NULL);
/*!40000 ALTER TABLE `blotter_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificate_activity_log`
--

DROP TABLE IF EXISTS `certificate_activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificate_activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `certificate_request_id` int(11) NOT NULL,
  `action` enum('created','approved','rejected','deleted','updated') NOT NULL,
  `performed_by` varchar(100) NOT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `details` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_certificate_request_id` (`certificate_request_id`),
  KEY `idx_action_date` (`action_date`),
  CONSTRAINT `fk_activity_certificate` FOREIGN KEY (`certificate_request_id`) REFERENCES `certificate_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificate_activity_log`
--

LOCK TABLES `certificate_activity_log` WRITE;
/*!40000 ALTER TABLE `certificate_activity_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `certificate_activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificate_requests`
--

DROP TABLE IF EXISTS `certificate_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificate_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_type` enum('Barangay Clearance','Certificate of Residency','Certificate of Indigency','Business Permit Clearance','Certificate of Good Moral','Certificate of Employment') NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `resident_name` varchar(255) NOT NULL,
  `purpose` text NOT NULL,
  `requested_by` varchar(100) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `processed_by` varchar(100) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `admin_remarks` text DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT 0.00,
  `or_number` varchar(50) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `resident_id` (`resident_id`),
  KEY `idx_requested_at` (`requested_at`),
  KEY `idx_processed_at` (`processed_at`),
  CONSTRAINT `certificate_requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificate_requests`
--

LOCK TABLES `certificate_requests` WRITE;
/*!40000 ALTER TABLE `certificate_requests` DISABLE KEYS */;
INSERT INTO `certificate_requests` VALUES (2,'Certificate of Residency',NULL,'Test test','asdas','dave','2025-09-26 00:13:04','approved','clark','2025-09-26 00:13:35','asasddsad',1000.00,'123455',NULL,NULL,'2025-10-19 10:42:10','2025-10-19 10:42:10'),(4,'Certificate of Employment',8,'Charles Angel Dayono','For Employment','Sam','2025-11-10 10:46:49','approved','Jess','2025-11-10 10:48:20','Sheesh! Congrats!',0.00,'5674356456',NULL,NULL,'2025-11-10 18:46:49','2025-11-10 18:48:20');
/*!40000 ALTER TABLE `certificate_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_login_attempts`
--

DROP TABLE IF EXISTS `failed_login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_username_ip` (`username`,`ip_address`),
  KEY `idx_attempt_time` (`attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_login_attempts`
--

LOCK TABLES `failed_login_attempts` WRITE;
/*!40000 ALTER TABLE `failed_login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `households`
--

DROP TABLE IF EXISTS `households`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `households` (
  `household_id` int(11) NOT NULL AUTO_INCREMENT,
  `household_head_id` int(11) DEFAULT NULL,
  `household_number` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT 'Abugon',
  `municipality` varchar(100) NOT NULL,
  `zip` varchar(10) DEFAULT NULL,
  `house_type` enum('Owned','Rented','Shared','Government Housing') DEFAULT 'Owned',
  `electricity` enum('Yes','No') DEFAULT 'Yes',
  `water_source` enum('LWUA','Deep Well','Artesian Well','Spring','Other') DEFAULT 'LWUA',
  `toilet_facility` enum('Water Sealed','Pit Latrine','None') DEFAULT 'Water Sealed',
  `garbage_disposal` enum('Collected','Burned','Buried','Thrown Away') DEFAULT 'Collected',
  `total_members` int(11) DEFAULT 0,
  `monthly_income` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`household_id`),
  UNIQUE KEY `household_number` (`household_number`),
  KEY `household_head_id` (`household_head_id`),
  KEY `idx_archived_at` (`archived_at`),
  CONSTRAINT `households_ibfk_1` FOREIGN KEY (`household_head_id`) REFERENCES `residents` (`resident_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `households`
--

LOCK TABLES `households` WRITE;
/*!40000 ALTER TABLE `households` DISABLE KEYS */;
INSERT INTO `households` VALUES (1,1,'HH-001','abugon','abugon','Abugon','sibonga','6020','Rented','Yes','Deep Well','Water Sealed','Collected',0,70.00,'active','2025-09-25 22:46:28','2025-11-27 11:52:15',NULL,NULL),(2,11,'HH-002','test','test','Abugon','sibonga','6020','Owned','Yes','Deep Well','Water Sealed','Collected',0,500.00,'active','2025-09-26 00:10:19','2025-11-27 12:22:34',NULL,NULL),(3,NULL,'HH-003','brgy abugon','asasd','Abugon','sibonga','6020','Owned','Yes','Spring','Water Sealed','Collected',0,500.00,'active','2025-09-26 00:56:20','2025-09-26 00:56:20',NULL,NULL),(4,9,'HH-005','Abugon, Sibonga, Cebu','Purok 2','Abugon','Sibonga','6020','Owned','Yes','Artesian Well','Water Sealed','Burned',0,500.00,'active','2025-11-08 06:08:45','2025-11-08 06:08:45',NULL,NULL),(6,9,'HH-007','Abugon, Sibonga, Cebu','Purok 1','Abugon','Sibonga','6020','Owned','Yes','Deep Well','Pit Latrine','Burned',0,500.00,'active','2025-11-10 10:38:31','2025-11-10 10:38:31',NULL,NULL),(7,8,'HH-008','HH-008, Main Street, Sibonga','Purok 5 ','Abugon','Sibonga','6020','Owned','Yes','Deep Well','Water Sealed','Collected',0,30.00,'active','2025-11-27 12:22:13','2025-11-27 12:22:43',NULL,NULL);
/*!40000 ALTER TABLE `households` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `attempt_time` datetime NOT NULL,
  `block_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_attempt_time` (`attempt_time`),
  KEY `idx_block_until` (`block_until`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'12324','2025-09-15 15:54:40',NULL),(2,'12324','2025-09-15 15:54:44',NULL),(3,'12324','2025-09-15 15:54:48',NULL),(4,'12324','2025-09-15 15:54:48','2025-09-15 09:59:48'),(5,'12324','2025-09-15 17:10:16',NULL),(6,'12324','2025-09-15 17:10:16',NULL),(7,'12324','2025-09-15 17:39:00',NULL),(8,'12324','2025-09-15 17:39:05',NULL),(9,'12324','2025-09-15 17:39:08',NULL),(10,'12324','2025-09-15 17:39:08','2025-09-15 11:44:08'),(11,'12324','2025-09-15 17:39:16',NULL),(12,'12324','2025-09-15 17:39:16','2025-09-15 11:44:16'),(13,'12324','2025-09-15 17:41:03',NULL),(14,'12324','2025-09-15 17:41:03','2025-09-15 11:46:03'),(15,'12324','2025-09-15 17:44:06',NULL),(16,'12324','2025-09-15 17:44:06','2025-09-15 11:49:06'),(17,'12324','2025-09-15 17:44:11',NULL),(18,'12324','2025-09-15 17:44:11','2025-09-15 11:49:11'),(19,'12324','2025-09-15 17:44:15',NULL),(20,'12324','2025-09-15 17:44:15','2025-09-15 11:49:15'),(22,'12324','2025-09-15 17:47:41',NULL),(23,'12324','2025-09-15 17:47:41','2025-09-15 11:52:41'),(24,'3243','2025-09-15 17:51:53',NULL),(25,'1234','2025-09-15 17:52:06',NULL),(26,'12324','2025-09-15 17:52:50',NULL),(27,'12324','2025-09-15 17:52:50','2025-09-15 11:57:50'),(28,'12324','2025-09-15 17:52:55',NULL),(29,'12324','2025-09-15 17:52:55','2025-09-15 11:57:55'),(30,'12324','2025-09-15 17:53:13',NULL),(31,'12324','2025-09-15 17:53:13','2025-09-15 11:58:13'),(32,'12324','2025-09-16 21:00:20',NULL),(33,'12324','2025-09-16 21:10:09',NULL),(34,'12324','2025-09-16 21:10:46',NULL),(35,'12324','2025-09-16 21:10:46','2025-09-16 15:15:46'),(36,'12324','2025-09-16 21:10:55',NULL),(37,'12324','2025-09-16 21:10:55','2025-09-16 15:15:55'),(38,'12324','2025-09-16 21:11:01',NULL),(39,'12324','2025-09-16 21:11:01','2025-09-16 15:16:01'),(40,'12324','2025-09-16 21:11:10',NULL),(41,'12324','2025-09-16 21:11:10','2025-09-16 15:16:10'),(42,'12324','2025-09-16 21:12:05',NULL),(43,'12324','2025-09-16 21:12:05','2025-09-16 15:17:05'),(44,'12324','2025-09-16 21:12:09',NULL),(45,'12324','2025-09-16 21:12:09','2025-09-16 15:17:09'),(46,'12324','2025-09-16 21:12:16',NULL),(47,'12324','2025-09-16 21:12:16','2025-09-16 15:17:16'),(48,'12324','2025-09-16 21:13:14',NULL),(49,'12324','2025-09-16 21:13:14','2025-09-16 15:18:14'),(50,'12324','2025-09-18 16:40:23',NULL),(51,'12324','2025-09-18 19:42:12',NULL),(52,'12324','2025-09-18 19:42:17',NULL),(53,'12324','2025-09-18 19:42:20',NULL),(54,'12324','2025-09-18 19:42:20','2025-09-18 13:47:20'),(55,'12324','2025-09-18 19:50:40',NULL),(56,'12324','2025-09-18 19:50:40','2025-09-18 13:55:40'),(57,'12324','2025-09-18 19:50:48',NULL),(58,'12324','2025-09-18 19:50:48','2025-09-18 13:55:48'),(62,'admin123','2025-09-21 19:22:25',NULL),(67,'admin123','2025-09-23 21:17:05',NULL),(68,'admin123','2025-09-25 14:13:04',NULL),(69,'admin','2025-09-26 07:01:21',NULL),(70,'asdasd','2025-09-26 08:25:42',NULL),(71,'asdads','2025-09-26 08:25:47',NULL),(73,'charles@gmail.com','2025-11-10 18:23:27',NULL),(76,'admin','2025-11-27 14:42:12',NULL);
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_lock`
--

DROP TABLE IF EXISTS `login_lock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_lock` (
  `id` int(11) NOT NULL DEFAULT 1,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_lock`
--

LOCK TABLES `login_lock` WRITE;
/*!40000 ALTER TABLE `login_lock` DISABLE KEYS */;
INSERT INTO `login_lock` VALUES (1,0,NULL);
/*!40000 ALTER TABLE `login_lock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `status` enum('failed','success') NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_logs`
--

LOCK TABLES `login_logs` WRITE;
/*!40000 ALTER TABLE `login_logs` DISABLE KEYS */;
INSERT INTO `login_logs` VALUES (1,'clark','admin','success','2025-09-25 22:39:02'),(2,'woodrow','admin','success','2025-09-25 22:39:34'),(3,'dave','staff','success','2025-09-25 23:01:06'),(4,'admin','admin','failed','2025-09-25 23:01:21'),(5,'clark','admin','success','2025-09-25 23:01:34'),(6,'dave','staff','success','2025-09-25 23:13:27'),(7,'clark','admin','success','2025-09-25 23:13:51'),(8,'clark','admin','success','2025-09-25 23:21:14'),(9,'dave','staff','success','2025-09-25 23:34:59'),(10,'clark','admin','success','2025-09-25 23:35:37'),(11,'dave','staff','success','2025-09-25 23:52:58'),(12,'clark','admin','success','2025-09-25 23:53:12'),(13,'clark','admin','success','2025-09-26 00:08:38'),(14,'dave','staff','success','2025-09-26 00:12:40'),(15,'clark','admin','success','2025-09-26 00:13:28'),(16,'clark','admin','success','2025-09-26 00:18:01'),(17,'Clark','admin','success','2025-09-26 00:25:32'),(18,'asdasd','admin','failed','2025-09-26 00:25:42'),(19,'asdads','admin','failed','2025-09-26 00:25:47'),(20,'Clark','admin','success','2025-09-26 00:25:55'),(21,'Clark','admin','success','2025-09-26 00:29:50'),(22,'clark','admin','success','2025-09-26 00:54:48'),(23,'Clark','admin','success','2025-09-26 00:57:50'),(24,'clark','admin','success','2025-09-26 04:07:14'),(25,'Clark','admin','success','2025-09-26 04:08:47'),(26,'Clark','admin','success','2025-09-26 04:15:24'),(27,'Clark','admin','success','2025-09-26 04:21:59'),(28,'Clark','admin','success','2025-09-26 04:22:32'),(29,'dave','staff','success','2025-09-26 04:44:50'),(30,'Clark','admin','success','2025-09-26 04:45:06'),(31,'dave','staff','success','2025-09-26 04:52:12'),(32,'clark','admin','success','2025-09-26 04:52:43'),(33,'Clark','admin','success','2025-09-26 04:55:03'),(34,'Clark','admin','success','2025-09-26 05:02:53'),(35,'dave','staff','success','2025-09-26 05:43:27'),(36,'clark','admin','success','2025-09-26 05:44:27'),(37,'dave','staff','failed','2025-09-26 06:16:58'),(38,'dave','staff','success','2025-09-26 06:17:08'),(39,'clark','admin','success','2025-09-26 06:17:33'),(40,'clark','admin','success','2025-09-26 06:51:21'),(41,'Clark','admin','success','2025-09-26 07:16:58'),(42,'clark','admin','success','2025-09-26 08:32:46'),(43,'root','admin','success','2025-09-26 08:37:58'),(44,'Clark','admin','success','2025-09-26 08:38:19'),(45,'clark','admin','success','2025-10-19 01:27:25'),(46,'dave','staff','success','2025-10-19 02:23:55'),(47,'clark','admin','success','2025-10-19 02:24:14'),(48,'clark','admin','success','2025-10-19 20:22:01'),(49,'clark','admin','success','2025-10-19 20:25:29'),(50,'Jess','admin','success','2025-11-08 05:53:00'),(51,'charles@gmail.com','admin','failed','2025-11-10 10:23:27'),(52,'Jess','staff','failed','2025-11-10 10:23:48'),(53,'Jess','admin','failed','2025-11-10 10:24:02'),(54,'Jess','admin','success','2025-11-10 10:24:31'),(55,'Jess','admin','success','2025-11-10 10:42:50'),(56,'Sam','staff','success','2025-11-10 10:45:23'),(57,'Jess','admin','success','2025-11-10 10:47:20'),(58,'Jess','admin','success','2025-11-10 11:56:31'),(59,'admin','admin','failed','2025-11-27 06:42:12'),(60,'Jess','admin','failed','2025-11-27 06:42:22'),(61,'Jess','admin','success','2025-11-27 06:43:49'),(62,'Jess','admin','success','2025-11-27 11:19:03'),(63,'Jess','admin','success','2025-11-27 11:30:22'),(64,'Jess','admin','success','2025-11-27 11:36:06'),(65,'heloise123','staff','success','2025-11-27 11:51:02'),(66,'Jess','admin','success','2025-11-27 11:53:27');
/*!40000 ALTER TABLE `login_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `residents`
--

DROP TABLE IF EXISTS `residents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `residents` (
  `resident_id` int(11) NOT NULL AUTO_INCREMENT,
  `household_id` int(11) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `voters` enum('Yes','No') NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `dob` date NOT NULL,
  `birthplace` varchar(100) NOT NULL,
  `pwd` enum('Yes','No') NOT NULL,
  `single_parent` enum('Yes','No') NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') NOT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `house_number` varchar(20) DEFAULT NULL,
  `street` varchar(100) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `zip` varchar(10) DEFAULT NULL,
  `barangay` varchar(100) NOT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_contact` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`resident_id`),
  KEY `household_id` (`household_id`),
  KEY `idx_archived_at` (`archived_at`),
  KEY `idx_status` (`archived_at`,`created_at`),
  CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`household_id`) REFERENCES `households` (`household_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `residents`
--

LOCK TABLES `residents` WRITE;
/*!40000 ALTER TABLE `residents` DISABLE KEYS */;
INSERT INTO `residents` VALUES (1,1,NULL,'Yes','Male','2025-09-26','carcar','No','No','Javan','Juario','Juario','jr','Single','catholic','Filipino','123','test','test','test','6019','Abugon','abugon','test','test@gmail.com','test','test','test','test','2025-09-25 22:36:28','2025-10-19 02:14:44','2025-10-19 10:14:44','clark'),(6,NULL,NULL,'Yes','Male','2005-10-19','sibonga','Yes','Yes','Carl','Jones','Lagarf','jr','Single','catholic','Filipino','123','test','test','Sibonga','6020','Abugon','purok2','09123456789','test@gmail.com','','test','test','test','2025-10-19 01:54:22','2025-11-08 05:54:02',NULL,NULL),(7,NULL,NULL,'Yes','Male','1994-10-19','sibonga','Yes','Yes','Jezrel','Nobleza','Nobleza','jr','Single','catholic','Filipino','123','test','test','Sibonga','6020','Abugon','purok2','09123456789','test@gmail.com','test','test','test','test','2025-10-19 02:23:31','2025-10-19 02:23:31',NULL,NULL),(8,NULL,NULL,'Yes','Female','2025-11-08','Cebu City','No','No','Charles Angeles','Amor','Dayono','','Single','Roman Catholic','Filipino','692069','Ocaña Rd.','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 2','09123123123','charlesdayono@gmail.com','Carlito B. Dayono','Daisy A. Dayono','1','09606798032','2025-11-08 06:05:04','2025-11-27 12:22:38',NULL,NULL),(9,6,NULL,'Yes','Male','2025-11-08','Cebu City','No','No','Charles Angel','Amor','Dayono','','Single','Roman Catholic','Filipino','692069','Ocaña Rd.','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 2','09123123123','charlesdayono@gmail.com','Carlito B. Dayono','Daisy A. Dayono','sad','09606798032','2025-11-08 06:06:45','2025-11-27 11:36:09',NULL,NULL),(10,NULL,NULL,'Yes','Male','2002-12-14','Cebu City','No','No','Christian','Angel','Dayono','','Single','Roman Catholic','Filipino','692069','Ocaña Rd.','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 2','09606789032','charlesdayono@gmail.com','Carlito B. Dayono','Daisy A. Dayono','','09606798032','2025-11-10 10:27:45','2025-11-10 10:27:45',NULL,NULL),(11,NULL,NULL,'Yes','Male','1999-06-08','Cebu City','No','No','Francis','Amor','Dayono','','Single','Roman Catholic','Filipino','692069','Ocaña Rd.','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 2','09606789032','francis@gmail.com','Carlito B. Dayono','Daisy A. Dayono','','09606798032','2025-11-10 10:29:44','2025-11-27 07:09:09',NULL,NULL),(12,NULL,NULL,'Yes','Male','0000-00-00','Cebu City','No','No','Francis','Carl','Dayono','','Single','Roman Catholic','Filipino','692069','Ocaña Rd.','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 2','09606789032','francis@gmail.com','Carlito B. Dayono','Daisy A. Dayono','','09606798032','2025-11-10 10:30:24','2025-11-10 10:30:24',NULL,NULL),(13,NULL,NULL,'Yes','Male','2002-12-14','Cebu City','No','Yes','New','Amore','Dayono','IV','Single','Roman Catholic','Filipino','160','Main Street','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','','09606123123','charlesdayonoo@gmail.com','carlito babatid dayono','Daisy A. Dayono','','09676766677','2025-11-27 06:50:56','2025-11-27 11:52:03',NULL,NULL),(14,NULL,NULL,'Yes','Male','2002-02-02','Cebu City','No','Yes','Woodrow','Milana','Miñoza','Jr.','Married','Roman Catholic','Filipino','69','Main Street','Abugon, Sibonga, Cebu','Sibonga','6020','Abugon','Purok 5','09177649419','woodrow@gmail.com','Woodrow Father Miñoza','Woodrow Mother Miñoza','Woodrow Guardian Miñoza','09123321123','2025-11-27 12:10:26','2025-11-27 12:10:26',NULL,NULL);
/*!40000 ALTER TABLE `residents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `session_timeout` int(11) NOT NULL DEFAULT 1800,
  `max_login_attempts` int(11) NOT NULL DEFAULT 3,
  `lockout_duration` int(11) NOT NULL DEFAULT 300,
  `password_min_length` int(11) NOT NULL DEFAULT 6,
  `require_password_uppercase` tinyint(1) NOT NULL DEFAULT 0,
  `require_password_numbers` tinyint(1) NOT NULL DEFAULT 0,
  `require_password_symbols` tinyint(1) NOT NULL DEFAULT 0,
  `backup_frequency` enum('daily','weekly','monthly','manual') NOT NULL DEFAULT 'weekly',
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,1800,3,300,6,0,1,0,'weekly',0,'2025-09-25 23:41:54','2025-09-25 23:41:54');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_notification_settings`
--

DROP TABLE IF EXISTS `user_notification_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_notification_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `sms_notifications` tinyint(1) NOT NULL DEFAULT 0,
  `browser_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `daily_reports` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_settings` (`user_id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_notification_settings`
--

LOCK TABLES `user_notification_settings` WRITE;
/*!40000 ALTER TABLE `user_notification_settings` DISABLE KEYS */;
INSERT INTO `user_notification_settings` VALUES (2,5,1,0,1,0,'2025-09-25 23:42:14','2025-09-25 23:42:14'),(3,1,1,0,1,0,'2025-09-25 23:42:14','2025-09-25 23:42:14'),(4,2,1,0,1,0,'2025-09-25 23:42:14','2025-09-25 23:42:14'),(5,4,1,0,1,0,'2025-09-25 23:42:14','2025-09-25 23:42:14');
/*!40000 ALTER TABLE `user_notification_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL,
  `q1` varchar(100) NOT NULL,
  `q2` varchar(100) NOT NULL,
  `q3` varchar(100) NOT NULL,
  `q4` varchar(100) NOT NULL,
  `q5` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `login_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'jess','$2y$10$1uvcYpMm28rBJtVVo4BFKe1TzYth7KkP./pTfx9Y4VKNHxE8YuuyK','admin','elizabeth','victor','chan','sam','cat','2025-09-15 06:38:24',0,NULL,NULL),(2,'sam','$2y$10$fV4IebDVU9xSoT1Yn.Vhn.m6LvLQQ2Yxlw2L1W4zxrLzYpqczZNyO','staff','kim','mario','no','jess','cat','2025-09-16 13:12:54',0,NULL,NULL),(4,'woodrow','$2y$10$lnTD.fQGDgsPn3lQLm9VzOEC8wC2AFdm5P/PbfbWgcjE8NOWpa47W','admin','test','test','test','test','test','2025-09-25 22:39:25',0,NULL,NULL),(5,'dave','$2y$10$8THQ78332i0BriKLe6c.qO86auQYBkMgljQFVlvEnxrmJIVJJuqAO','staff','test','test','test','test','test','2025-09-25 23:00:56',0,NULL,NULL),(7,'heloise123','$2y$10$9/i3dUmDm15JoTAphuqXVun7sb2RJbErSYhiYSttxNGaFgc.UD6ja','staff','daisy','carlito','liza soberano','memyselfandi','yourstruly','2025-11-27 11:50:42',0,NULL,NULL),(8,'charlesdayono','$2y$10$BK2O63zh1Yhlfp6vk8wVSehYAK2mlD6cBhl.xaRKo7Nhe8KDALnOy','admin','1','2','3','4','5','2025-11-27 12:23:44',0,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `log_user_changes` AFTER UPDATE ON `users` FOR EACH ROW BEGIN
    IF OLD.password != NEW.password THEN
        INSERT INTO activity_logs (username, action, module, details, ip_address)
        VALUES (NEW.username, 'PASSWORD_CHANGE', 'User Management', 'Password was changed', '127.0.0.1');
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Dumping routines for database 'user'
--

--
-- Final view structure for view `active_residents`
--

/*!50001 DROP VIEW IF EXISTS `active_residents`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `active_residents` AS select `residents`.`resident_id` AS `resident_id`,`residents`.`household_id` AS `household_id`,`residents`.`profile_photo` AS `profile_photo`,`residents`.`voters` AS `voters`,`residents`.`gender` AS `gender`,`residents`.`dob` AS `dob`,`residents`.`birthplace` AS `birthplace`,`residents`.`pwd` AS `pwd`,`residents`.`single_parent` AS `single_parent`,`residents`.`first_name` AS `first_name`,`residents`.`middle_name` AS `middle_name`,`residents`.`last_name` AS `last_name`,`residents`.`suffix` AS `suffix`,`residents`.`civil_status` AS `civil_status`,`residents`.`religion` AS `religion`,`residents`.`nationality` AS `nationality`,`residents`.`house_number` AS `house_number`,`residents`.`street` AS `street`,`residents`.`address` AS `address`,`residents`.`municipality` AS `municipality`,`residents`.`zip` AS `zip`,`residents`.`barangay` AS `barangay`,`residents`.`purok` AS `purok`,`residents`.`contact_number` AS `contact_number`,`residents`.`email` AS `email`,`residents`.`father_name` AS `father_name`,`residents`.`mother_name` AS `mother_name`,`residents`.`guardian_name` AS `guardian_name`,`residents`.`guardian_contact` AS `guardian_contact`,`residents`.`created_at` AS `created_at`,`residents`.`updated_at` AS `updated_at`,`residents`.`archived_at` AS `archived_at`,`residents`.`archived_by` AS `archived_by` from `residents` where `residents`.`archived_at` is null order by `residents`.`last_name`,`residents`.`first_name` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `archived_residents`
--

/*!50001 DROP VIEW IF EXISTS `archived_residents`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `archived_residents` AS select `residents`.`resident_id` AS `resident_id`,`residents`.`household_id` AS `household_id`,`residents`.`profile_photo` AS `profile_photo`,`residents`.`voters` AS `voters`,`residents`.`gender` AS `gender`,`residents`.`dob` AS `dob`,`residents`.`birthplace` AS `birthplace`,`residents`.`pwd` AS `pwd`,`residents`.`single_parent` AS `single_parent`,`residents`.`first_name` AS `first_name`,`residents`.`middle_name` AS `middle_name`,`residents`.`last_name` AS `last_name`,`residents`.`suffix` AS `suffix`,`residents`.`civil_status` AS `civil_status`,`residents`.`religion` AS `religion`,`residents`.`nationality` AS `nationality`,`residents`.`house_number` AS `house_number`,`residents`.`street` AS `street`,`residents`.`address` AS `address`,`residents`.`municipality` AS `municipality`,`residents`.`zip` AS `zip`,`residents`.`barangay` AS `barangay`,`residents`.`purok` AS `purok`,`residents`.`contact_number` AS `contact_number`,`residents`.`email` AS `email`,`residents`.`father_name` AS `father_name`,`residents`.`mother_name` AS `mother_name`,`residents`.`guardian_name` AS `guardian_name`,`residents`.`guardian_contact` AS `guardian_contact`,`residents`.`created_at` AS `created_at`,`residents`.`updated_at` AS `updated_at`,`residents`.`archived_at` AS `archived_at`,`residents`.`archived_by` AS `archived_by`,to_days(curdate()) - to_days(cast(`residents`.`archived_at` as date)) AS `days_archived` from `residents` where `residents`.`archived_at` is not null order by `residents`.`archived_at` desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-27 20:30:42
