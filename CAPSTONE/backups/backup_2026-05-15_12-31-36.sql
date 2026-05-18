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
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (69,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:05:37',NULL),(70,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:12:14',NULL),(71,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:30:50',NULL),(72,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 00:57:03',NULL),(73,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:28',NULL),(74,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:29',NULL),(75,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:30',NULL),(76,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 04:54:31',NULL),(77,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:15:28',NULL),(78,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:15:29',NULL),(79,'Clark','UPDATE','Profile','Updated profile picture','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 05:31:26',NULL),(80,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 06:04:47',NULL),(81,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 06:04:47',NULL),(82,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(83,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(84,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(85,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:24',NULL),(86,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:25',NULL),(87,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:25',NULL),(88,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:26',NULL),(89,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:26',NULL),(90,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(91,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(92,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(93,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:47:32',NULL),(94,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:31',NULL),(95,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:31',NULL),(96,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:38',NULL),(97,'Clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36','2025-09-26 07:48:38',NULL),(98,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:43:35',NULL),(99,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:43:38',NULL),(100,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:48:11',NULL),(101,'clark','CREATE','Resident','Added new resident: Carl Jones Lagarf','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 01:54:22',6),(102,'clark','ARCHIVE','Resident','Archived resident: Javan Juario Juario','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:14:44',1),(103,'clark','CREATE','Resident','Added new resident: Jezrel Nobleza Nobleza','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:23:31',7),(104,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 02:52:07',NULL),(105,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:22:44',NULL),(106,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:04',NULL),(107,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:19',NULL),(108,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:20',NULL),(109,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:28',NULL),(110,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:23:34',NULL),(111,'clark','VIEW','Activity Logs','Accessed activity logs dashboard','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36','2025-10-19 20:26:05',NULL),(112,'clark','DELETE_BACKUP','Backup & Restore','Deleted backup file: backup_2025-10-19_22-23-43.sql','::1',NULL,'2025-10-19 20:26:20',NULL),(113,'san','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2026-05-12 14:58:49',NULL),(114,'linaban','PASSWORD_CHANGE','User Management','Password was changed','127.0.0.1',NULL,'2026-05-13 19:05:15',NULL);
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `archived`
--

DROP TABLE IF EXISTS `archived`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `archived` (
  `archived` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `archived`
--

LOCK TABLES `archived` WRITE;
/*!40000 ALTER TABLE `archived` DISABLE KEYS */;
/*!40000 ALTER TABLE `archived` ENABLE KEYS */;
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
-- Table structure for table `barangay_ids`
--

DROP TABLE IF EXISTS `barangay_ids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barangay_ids` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `resident_id` int(11) NOT NULL,
  `id_number` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `birthdate` date NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `status` varchar(20) DEFAULT 'Active',
  `is_archived` tinyint(4) DEFAULT 0,
  `barangay` varchar(100) DEFAULT 'Abugon',
  `notes` text DEFAULT NULL,
  `previous_id` int(11) DEFAULT NULL,
  `qr_code` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_number` (`id_number`),
  KEY `resident_id` (`resident_id`),
  CONSTRAINT `barangay_ids_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barangay_ids`
--

LOCK TABLES `barangay_ids` WRITE;
/*!40000 ALTER TABLE `barangay_ids` DISABLE KEYS */;
INSERT INTO `barangay_ids` VALUES (1,7,'BRGY-2026-962046','Jezrel Nobleza Nobleza jr','test, Abugon, Sibonga 6020','1994-10-19',NULL,'2026-03-25','2027-03-25','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-962046%7CNAME%3AJezrel+Nobleza+Nobleza+jr%7CISSUED%3A2026-03-25%7CEXPIRES%3A2027-03-25&choe=UTF-8','2026-03-25 06:08:07','2026-04-09 05:49:06'),(2,9,'BRGY-2026-371093','dienscel  pepito  linaban','mandilikit argao cebu, Abugon, Sibonga 6020','2005-08-31',NULL,'2026-04-09','2027-04-09','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-371093%7CNAME%3Adienscel++pepito++linaban%7CISSUED%3A2026-04-09%7CEXPIRES%3A2027-04-09&choe=UTF-8','2026-04-08 23:51:43','2026-05-14 22:29:12'),(3,10,'BRGY-2026-461935','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-11','2027-05-11','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-461935%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-11%7CEXPIRES%3A2027-05-11&choe=UTF-8','2026-05-10 21:19:30','2026-05-11 03:29:37'),(4,10,'BRGY-2026-213791','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-11','2027-05-11','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-213791%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-11%7CEXPIRES%3A2027-05-11&choe=UTF-8','2026-05-10 21:34:45','2026-05-11 03:34:53'),(5,11,'BRGY-2026-257014','dienscel  pepito  linaban','mandilikit argao cebu, Abugon, Sibonga 6020','2005-08-31',NULL,'2026-05-13','2027-05-13','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-257014%7CNAME%3Adienscel++pepito++linaban%7CISSUED%3A2026-05-13%7CEXPIRES%3A2027-05-13&choe=UTF-8','2026-05-13 09:55:18','2026-05-13 23:20:32'),(6,11,'BRGY-2026-761266','dienscel  pepito  linaban','mandilikit argao cebu, Abugon, Sibonga 6020','2005-08-31',NULL,'2026-05-14','2027-05-14','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-761266%7CNAME%3Adienscel++pepito++linaban%7CISSUED%3A2026-05-14%7CEXPIRES%3A2027-05-14&choe=UTF-8','2026-05-13 17:22:40','2026-05-13 23:23:54'),(7,10,'BRGY-2026-453087','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-14','2027-05-14','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-453087%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-14%7CEXPIRES%3A2027-05-14&choe=UTF-8','2026-05-13 17:23:57','2026-05-14 17:59:46'),(8,11,'BRGY-2026-709643','dienscel  pepito  linaban','mandilikit argao cebu, Abugon, Sibonga 6020','2005-08-31',NULL,'2026-05-15','2027-05-15','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-709643%7CNAME%3Adienscel++pepito++linaban%7CISSUED%3A2026-05-15%7CEXPIRES%3A2027-05-15&choe=UTF-8','2026-05-14 16:03:11','2026-05-14 22:18:04'),(9,10,'BRGY-2026-455405','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-15','2027-05-15','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-455405%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-15%7CEXPIRES%3A2027-05-15&choe=UTF-8','2026-05-14 16:17:15','2026-05-14 22:17:57'),(10,10,'BRGY-2026-587619','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-15','2027-05-15','Active',0,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-587619%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-15%7CEXPIRES%3A2027-05-15&choe=UTF-8','2026-05-14 16:18:17','2026-05-14 22:30:32'),(11,10,'BRGY-2026-800446','test test test','test, Abugon, Sibonga 6020','3434-03-04',NULL,'2026-05-15','2027-05-15','Archived',1,'Abugon','',NULL,'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=BARANGAY_ID%3ABRGY-2026-800446%7CNAME%3Atest+test+test%7CISSUED%3A2026-05-15%7CEXPIRES%3A2027-05-15&choe=UTF-8','2026-05-14 16:19:02','2026-05-14 22:29:06');
/*!40000 ALTER TABLE `barangay_ids` ENABLE KEYS */;
UNLOCK TABLES;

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
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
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
INSERT INTO `barangay_officials` VALUES (2,'test','Barangay Tanod','09123456789','test@gmail.com','testasaasdas','2025-09-26','2027-11-26','Active',NULL,'2025-09-26 00:11:19','2026-01-14 14:47:52',NULL,NULL,1),(3,'joshua cuizon','Barangay Captain','09056649281','cuizonjoshua@gmail.com','sibonga','2025-03-31','2026-05-21','Active',NULL,'2026-01-14 14:26:08','2026-01-14 14:26:08',NULL,NULL,0),(4,'claiden montoya','SK Chairman','09056649281','claidenmontoya@gmail.com','carcar','2024-04-01','2026-03-01','Active',NULL,'2026-01-14 14:27:27','2026-01-14 14:27:27',NULL,NULL,0);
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
INSERT INTO `barangay_settings` VALUES (1,'Barangay Sabang','Sibonga','Cebu','Central Visayas (Region VII)','6329','(038) 123-4567','barangaysabang@gmail.com','','Barangay Sabang is a progressive rural barangay located in the municipality of Sibonga, Cebu. Known for its peaceful community and dedicated public service.','2025-09-25 23:41:38','2026-01-14 14:46:20');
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blotter_records`
--

LOCK TABLES `blotter_records` WRITE;
/*!40000 ALTER TABLE `blotter_records` DISABLE KEYS */;
INSERT INTO `blotter_records` VALUES (1,'BLT-2025-5738','Physical Assault','2025-09-25','20:11:00','asdasddas','asasd','12123123','asdasas','asdasdas','adasda','asdasdasd','asdasd','asasdas','adasdasd','Resolved','clark','2025-09-26 00:12:01','2026-05-13 04:52:57','2026-05-13 12:52:57','linaban'),(2,'BLT-2026-6080','Physical Assault','2026-05-13','14:32:00','TEST','TEST','42344421','TEST','TEST','534523433','TEST','TEST','','SDA','Pending','linaban','2026-05-13 05:22:25','2026-05-13 15:46:23',NULL,NULL),(3,'BLT-2026-2447','Other','2026-05-13','14:32:00','TEST','REFW','WW','ASA','CSS','','CSCS','CSASSC','CSS','ZCSZ','Under Investigation','linaban','2026-05-13 07:04:19','2026-05-13 07:04:19',NULL,NULL),(4,'BLT-2026-2977','Physical Assault','2026-05-13','23:51:00','TESTSTDF','FGDFGFDG','FDGFDG','GFDGDFG','GFFDGDF','FDGDFG','FDGFDG','DFGFDGDF','GFDGDFG','FDGFDGDFG','Resolved','linaban','2026-05-13 15:51:27','2026-05-13 15:51:39',NULL,NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificate_requests`
--

LOCK TABLES `certificate_requests` WRITE;
/*!40000 ALTER TABLE `certificate_requests` DISABLE KEYS */;
INSERT INTO `certificate_requests` VALUES (2,'Certificate of Residency',NULL,'Test test','asdas','dave','2025-09-26 00:13:04','approved','clark','2025-09-26 00:13:35','asasddsad',1000.00,'123455',NULL,NULL,'2025-10-19 10:42:10','2025-10-19 10:42:10'),(4,'Barangay Clearance',8,'joshua qwewqe','dsda','johncel','2026-01-22 13:11:08','approved','joshua','2026-01-22 13:11:37','',100.00,'43444',NULL,NULL,'2026-01-22 21:11:08','2026-01-22 21:11:37'),(5,'Certificate of Indigency',9,'dienscel  linaban','to claim money\r\n','staff','2026-04-09 06:09:27','rejected','linaban','2026-05-14 04:09:38','',50.00,NULL,'2026-05-14 22:13:05','linaban','2026-04-09 14:09:27','2026-05-14 22:13:05'),(6,'Certificate of Good Moral',NULL,'reygie cabillon','good student','staff','2026-04-09 06:10:08','pending',NULL,NULL,NULL,10.00,NULL,'2026-04-09 15:58:17','linaban','2026-04-09 14:10:08','2026-04-09 15:58:17'),(7,'Certificate of Employment',NULL,'jade bryle ','hunt job ','staff','2026-04-09 06:11:38','approved','linaban','2026-04-09 07:39:21','123',50.00,'123',NULL,NULL,'2026-04-09 14:11:38','2026-05-14 22:15:37');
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
  `family_name` varchar(100) DEFAULT NULL,
  `family_origin` varchar(200) DEFAULT NULL,
  `registration_date` date DEFAULT curdate(),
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `households`
--

LOCK TABLES `households` WRITE;
/*!40000 ALTER TABLE `households` DISABLE KEYS */;
INSERT INTO `households` VALUES (1,1,'HH-001',NULL,NULL,'2026-05-13','abugon','abugon','Abugon','sibonga','6020','Owned','Yes','Deep Well','Water Sealed','Collected',0,20.00,'active','2025-09-25 22:46:28','2026-01-16 12:38:29','2026-01-16 20:38:29','joshua'),(2,NULL,'HH-002',NULL,NULL,'2026-05-13','test','test','Abugon','sibonga','6020','Owned','Yes','Deep Well','Water Sealed','Collected',0,500.00,'active','2025-09-26 00:10:19','2026-05-12 17:42:47','2026-05-13 01:42:47','linaban'),(3,NULL,'HH-003',NULL,NULL,'2026-05-13','brgy abugon','asasd','Abugon','sibonga','6020','Owned','Yes','Spring','Water Sealed','Collected',0,500.00,'active','2025-09-26 00:56:20','2026-03-26 11:31:28','2026-03-26 19:31:28','linaban'),(4,9,'12',NULL,NULL,'2026-05-13','2411q','333','Bahay','Sibonga','222','Owned','Yes','LWUA','Water Sealed','Burned',0,2222.00,'active','2026-05-12 17:43:36','2026-05-12 18:07:39','2026-05-13 02:07:39','linaban'),(6,9,'120','DELA','','2026-05-13','test','3','Bahay','Sibonga','6020','Rented','No','LWUA','Water Sealed','Thrown Away',0,0.15,'active','2026-05-12 18:09:01','2026-05-13 15:34:33','2026-05-13 23:34:33','linaban'),(7,10,'','MOB','SIBONGA','2026-05-13','DSADSAD','DSFDSFSD','Bahay','Sibonga','6020','Owned','Yes','LWUA','Water Sealed','Buried',0,32324.00,'active','2026-05-13 14:59:55','2026-05-13 14:59:55',NULL,NULL),(8,6,'222','DELA','ADW','2026-05-13','22','22','Bahay','Sibonga','222','Owned','Yes','Spring','Water Sealed','Burned',0,222.00,'active','2026-05-13 19:30:37','2026-05-14 19:43:47','2026-05-15 03:43:47','linaban');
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
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'12324','2025-09-15 15:54:40',NULL),(2,'12324','2025-09-15 15:54:44',NULL),(3,'12324','2025-09-15 15:54:48',NULL),(4,'12324','2025-09-15 15:54:48','2025-09-15 09:59:48'),(5,'12324','2025-09-15 17:10:16',NULL),(6,'12324','2025-09-15 17:10:16',NULL),(7,'12324','2025-09-15 17:39:00',NULL),(8,'12324','2025-09-15 17:39:05',NULL),(9,'12324','2025-09-15 17:39:08',NULL),(10,'12324','2025-09-15 17:39:08','2025-09-15 11:44:08'),(11,'12324','2025-09-15 17:39:16',NULL),(12,'12324','2025-09-15 17:39:16','2025-09-15 11:44:16'),(13,'12324','2025-09-15 17:41:03',NULL),(14,'12324','2025-09-15 17:41:03','2025-09-15 11:46:03'),(15,'12324','2025-09-15 17:44:06',NULL),(16,'12324','2025-09-15 17:44:06','2025-09-15 11:49:06'),(17,'12324','2025-09-15 17:44:11',NULL),(18,'12324','2025-09-15 17:44:11','2025-09-15 11:49:11'),(19,'12324','2025-09-15 17:44:15',NULL),(20,'12324','2025-09-15 17:44:15','2025-09-15 11:49:15'),(22,'12324','2025-09-15 17:47:41',NULL),(23,'12324','2025-09-15 17:47:41','2025-09-15 11:52:41'),(24,'3243','2025-09-15 17:51:53',NULL),(25,'1234','2025-09-15 17:52:06',NULL),(26,'12324','2025-09-15 17:52:50',NULL),(27,'12324','2025-09-15 17:52:50','2025-09-15 11:57:50'),(28,'12324','2025-09-15 17:52:55',NULL),(29,'12324','2025-09-15 17:52:55','2025-09-15 11:57:55'),(30,'12324','2025-09-15 17:53:13',NULL),(31,'12324','2025-09-15 17:53:13','2025-09-15 11:58:13'),(32,'12324','2025-09-16 21:00:20',NULL),(33,'12324','2025-09-16 21:10:09',NULL),(34,'12324','2025-09-16 21:10:46',NULL),(35,'12324','2025-09-16 21:10:46','2025-09-16 15:15:46'),(36,'12324','2025-09-16 21:10:55',NULL),(37,'12324','2025-09-16 21:10:55','2025-09-16 15:15:55'),(38,'12324','2025-09-16 21:11:01',NULL),(39,'12324','2025-09-16 21:11:01','2025-09-16 15:16:01'),(40,'12324','2025-09-16 21:11:10',NULL),(41,'12324','2025-09-16 21:11:10','2025-09-16 15:16:10'),(42,'12324','2025-09-16 21:12:05',NULL),(43,'12324','2025-09-16 21:12:05','2025-09-16 15:17:05'),(44,'12324','2025-09-16 21:12:09',NULL),(45,'12324','2025-09-16 21:12:09','2025-09-16 15:17:09'),(46,'12324','2025-09-16 21:12:16',NULL),(47,'12324','2025-09-16 21:12:16','2025-09-16 15:17:16'),(48,'12324','2025-09-16 21:13:14',NULL),(49,'12324','2025-09-16 21:13:14','2025-09-16 15:18:14'),(50,'12324','2025-09-18 16:40:23',NULL),(51,'12324','2025-09-18 19:42:12',NULL),(52,'12324','2025-09-18 19:42:17',NULL),(53,'12324','2025-09-18 19:42:20',NULL),(54,'12324','2025-09-18 19:42:20','2025-09-18 13:47:20'),(55,'12324','2025-09-18 19:50:40',NULL),(56,'12324','2025-09-18 19:50:40','2025-09-18 13:55:40'),(57,'12324','2025-09-18 19:50:48',NULL),(58,'12324','2025-09-18 19:50:48','2025-09-18 13:55:48'),(62,'admin123','2025-09-21 19:22:25',NULL),(67,'admin123','2025-09-23 21:17:05',NULL),(68,'admin123','2025-09-25 14:13:04',NULL),(69,'admin','2025-09-26 07:01:21',NULL),(70,'asdasd','2025-09-26 08:25:42',NULL),(71,'asdads','2025-09-26 08:25:47',NULL),(80,'jay','2026-03-25 21:01:57',NULL),(83,'dienscel','2026-03-25 21:03:43',NULL),(84,'jade','2026-04-10 15:11:55',NULL),(85,'san','2026-05-12 17:56:59',NULL),(86,'san','2026-05-12 21:32:47',NULL),(87,'1W1','2026-05-12 22:45:16',NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=191 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_logs`
--

LOCK TABLES `login_logs` WRITE;
/*!40000 ALTER TABLE `login_logs` DISABLE KEYS */;
INSERT INTO `login_logs` VALUES (1,'clark','admin','success','2025-09-25 22:39:02'),(2,'woodrow','admin','success','2025-09-25 22:39:34'),(3,'dave','staff','success','2025-09-25 23:01:06'),(4,'admin','admin','failed','2025-09-25 23:01:21'),(5,'clark','admin','success','2025-09-25 23:01:34'),(6,'dave','staff','success','2025-09-25 23:13:27'),(7,'clark','admin','success','2025-09-25 23:13:51'),(8,'clark','admin','success','2025-09-25 23:21:14'),(9,'dave','staff','success','2025-09-25 23:34:59'),(10,'clark','admin','success','2025-09-25 23:35:37'),(11,'dave','staff','success','2025-09-25 23:52:58'),(12,'clark','admin','success','2025-09-25 23:53:12'),(13,'clark','admin','success','2025-09-26 00:08:38'),(14,'dave','staff','success','2025-09-26 00:12:40'),(15,'clark','admin','success','2025-09-26 00:13:28'),(16,'clark','admin','success','2025-09-26 00:18:01'),(17,'Clark','admin','success','2025-09-26 00:25:32'),(18,'asdasd','admin','failed','2025-09-26 00:25:42'),(19,'asdads','admin','failed','2025-09-26 00:25:47'),(20,'Clark','admin','success','2025-09-26 00:25:55'),(21,'Clark','admin','success','2025-09-26 00:29:50'),(22,'clark','admin','success','2025-09-26 00:54:48'),(23,'Clark','admin','success','2025-09-26 00:57:50'),(24,'clark','admin','success','2025-09-26 04:07:14'),(25,'Clark','admin','success','2025-09-26 04:08:47'),(26,'Clark','admin','success','2025-09-26 04:15:24'),(27,'Clark','admin','success','2025-09-26 04:21:59'),(28,'Clark','admin','success','2025-09-26 04:22:32'),(29,'dave','staff','success','2025-09-26 04:44:50'),(30,'Clark','admin','success','2025-09-26 04:45:06'),(31,'dave','staff','success','2025-09-26 04:52:12'),(32,'clark','admin','success','2025-09-26 04:52:43'),(33,'Clark','admin','success','2025-09-26 04:55:03'),(34,'Clark','admin','success','2025-09-26 05:02:53'),(35,'dave','staff','success','2025-09-26 05:43:27'),(36,'clark','admin','success','2025-09-26 05:44:27'),(37,'dave','staff','failed','2025-09-26 06:16:58'),(38,'dave','staff','success','2025-09-26 06:17:08'),(39,'clark','admin','success','2025-09-26 06:17:33'),(40,'clark','admin','success','2025-09-26 06:51:21'),(41,'Clark','admin','success','2025-09-26 07:16:58'),(42,'clark','admin','success','2025-09-26 08:32:46'),(43,'root','admin','success','2025-09-26 08:37:58'),(44,'Clark','admin','success','2025-09-26 08:38:19'),(45,'clark','admin','success','2025-10-19 01:27:25'),(46,'dave','staff','success','2025-10-19 02:23:55'),(47,'clark','admin','success','2025-10-19 02:24:14'),(48,'clark','admin','success','2025-10-19 20:22:01'),(49,'clark','admin','success','2025-10-19 20:25:29'),(50,'jess','admin','success','2026-01-14 12:58:47'),(51,'joshua','admin','success','2026-01-14 13:00:22'),(52,'joshua','admin','success','2026-01-14 13:48:28'),(53,'joshua','admin','success','2026-01-14 14:05:53'),(54,'staff','staff','success','2026-01-14 14:44:56'),(55,'joshua','admin','success','2026-01-14 14:46:51'),(56,'joshua','admin','success','2026-01-15 11:52:43'),(57,'joshua','admin','success','2026-01-15 12:00:10'),(58,'joshua','admin','success','2026-01-15 13:10:12'),(59,'joshua','admin','success','2026-01-16 12:37:36'),(60,'joshua','admin','success','2026-01-16 13:20:30'),(61,'staff','admin','failed','2026-01-16 13:32:30'),(62,'joshua','admin','success','2026-01-16 13:33:13'),(63,'staff','staff','success','2026-01-16 13:42:07'),(64,'joshua','admin','success','2026-01-17 01:00:49'),(65,'joshua','admin','success','2026-01-17 01:40:29'),(66,'staff','staff','success','2026-01-17 01:48:12'),(67,'joshua','admin','success','2026-01-18 12:43:56'),(68,'staff','admin','failed','2026-01-18 12:45:02'),(69,'staff','staff','success','2026-01-18 12:45:12'),(70,'joshua','admin','success','2026-01-21 01:07:18'),(71,'joshua','admin','success','2026-01-21 02:19:25'),(72,'joshua','admin','success','2026-01-21 02:21:02'),(73,'joshua','admin','success','2026-01-21 02:49:07'),(74,'joshua','admin','success','2026-01-21 07:22:28'),(75,'joshua','admin','success','2026-01-21 07:26:39'),(76,'staff','staff','success','2026-01-21 07:26:53'),(77,'joshua','admin','success','2026-01-21 07:40:36'),(78,'joshua','admin','success','2026-01-21 07:44:29'),(79,'joshua','admin','success','2026-01-21 07:50:51'),(80,'staff','staff','success','2026-01-21 07:51:07'),(81,'joshua','admin','success','2026-01-21 07:53:02'),(82,'joshua','admin','success','2026-01-21 07:58:47'),(83,'joshua','admin','success','2026-01-21 13:27:08'),(84,'joshua','admin','success','2026-01-21 13:44:28'),(85,'jay','admin','failed','2026-01-21 13:45:23'),(86,'jay','staff','failed','2026-01-21 13:45:36'),(87,'joshua','admin','success','2026-01-21 13:47:45'),(88,'jay','staff','success','2026-01-21 13:50:39'),(89,'joshua','admin','success','2026-01-21 13:51:02'),(90,'joshua','admin','success','2026-01-21 14:05:08'),(91,'joshua','admin','success','2026-01-22 00:58:51'),(92,'joshua','admin','success','2026-01-22 12:47:39'),(93,'johncel','admin','failed','2026-01-22 13:06:06'),(94,'joshua','admin','success','2026-01-22 13:06:26'),(95,'johncel','staff','success','2026-01-22 13:10:06'),(96,'joshua','admin','success','2026-01-22 13:11:21'),(97,'johncel','staff','success','2026-01-22 13:11:49'),(98,'joshua','admin','success','2026-01-22 13:52:16'),(99,'joshua','admin','success','2026-01-23 12:34:12'),(100,'linaban','admin','failed','2026-03-25 13:01:32'),(101,'linaban','staff','failed','2026-03-25 13:01:47'),(102,'jay','staff','failed','2026-03-25 13:01:57'),(103,'linaban','admin','failed','2026-03-25 13:02:35'),(104,'linaban','staff','success','2026-03-25 13:02:44'),(105,'dienscel','admin','failed','2026-03-25 13:03:43'),(106,'joshua','admin','success','2026-03-25 13:05:24'),(107,'linaban','admin','success','2026-03-25 13:19:50'),(108,'linaban','admin','success','2026-03-26 11:30:02'),(109,'linaban','admin','success','2026-03-26 11:38:03'),(110,'linaban','admin','success','2026-03-26 11:39:58'),(111,'linaban','admin','success','2026-03-26 11:46:58'),(112,'linaban','admin','success','2026-03-26 12:01:47'),(113,'linaban','admin','success','2026-03-27 13:18:27'),(114,'linaban','admin','success','2026-04-09 05:28:57'),(115,'linaban','admin','success','2026-04-09 05:33:29'),(116,'jade','staff','success','2026-04-09 05:37:17'),(117,'linaban','admin','success','2026-04-09 05:37:56'),(118,'staff','staff','success','2026-04-09 06:06:02'),(119,'linaban','admin','success','2026-04-09 06:24:47'),(120,'staff','staff','success','2026-04-09 08:26:01'),(121,'linaban','admin','success','2026-04-09 10:20:47'),(122,'linaban','admin','success','2026-04-09 10:36:56'),(123,'san','staff','success','2026-04-10 03:44:52'),(124,'mandex','staff','success','2026-04-10 03:52:15'),(125,'jade','staff','failed','2026-04-10 07:11:55'),(126,'linaban','admin','success','2026-04-10 07:12:08'),(127,'linaban','admin','success','2026-04-13 10:59:49'),(128,'linaban','admin','success','2026-04-22 13:19:32'),(129,'linaban','admin','success','2026-04-29 14:39:12'),(130,'staff','staff','success','2026-04-30 10:59:01'),(131,'linaban','admin','success','2026-05-09 14:16:42'),(132,'staff','staff','success','2026-05-09 15:05:07'),(133,'linaban','admin','success','2026-05-11 03:14:45'),(134,'linaban','admin','success','2026-05-11 10:50:15'),(135,'san','staff','failed','2026-05-12 09:56:59'),(136,'linaban','admin','success','2026-05-12 10:06:34'),(137,'linaban','admin','success','2026-05-12 10:12:59'),(138,'linaban','admin','success','2026-05-12 10:16:41'),(139,'san','staff','failed','2026-05-12 13:32:47'),(140,'staff','staff','success','2026-05-12 13:32:56'),(141,'linaban','admin','success','2026-05-12 13:44:29'),(142,'linaban','admin','success','2026-05-12 14:29:37'),(143,'1W1','admin','failed','2026-05-12 14:45:16'),(144,'linaban','admin','success','2026-05-12 15:05:21'),(145,'linaban','admin','success','2026-05-12 15:20:57'),(146,'staff','staff','success','2026-05-12 19:12:34'),(147,'linaban','admin','success','2026-05-12 19:13:59'),(148,'linaban','admin','success','2026-05-12 19:20:15'),(149,'linaban','admin','success','2026-05-12 20:30:35'),(150,'staff','staff','success','2026-05-12 21:03:10'),(151,'linaban','admin','success','2026-05-13 02:13:40'),(152,'linaban','admin','success','2026-05-13 03:21:09'),(153,'linaban','admin','success','2026-05-13 09:52:46'),(154,'linaban','admin','success','2026-05-13 12:56:56'),(155,'linaban','admin','failed','2026-05-13 13:35:17'),(156,'linaban','admin','success','2026-05-13 13:35:30'),(157,'linaban','admin','success','2026-05-13 14:26:30'),(158,'linaban','admin','success','2026-05-13 18:56:09'),(159,'linaban','admin','success','2026-05-13 21:44:20'),(160,'staff','staff','success','2026-05-14 01:10:03'),(161,'staff','staff','success','2026-05-14 01:10:37'),(162,'linaban','admin','success','2026-05-14 01:16:09'),(163,'staff','staff','success','2026-05-14 05:39:03'),(164,'linaban','admin','success','2026-05-14 05:42:43'),(165,'staff','staff','success','2026-05-14 05:54:30'),(166,'linaban','admin','success','2026-05-14 06:03:44'),(167,'linaban','admin','success','2026-05-14 06:07:12'),(168,'staff','staff','success','2026-05-14 06:09:25'),(169,'linaban','admin','success','2026-05-14 06:17:55'),(170,'staff','staff','success','2026-05-14 06:32:17'),(171,'linaban','admin','success','2026-05-14 07:45:29'),(172,'linaban','admin','failed','2026-05-14 10:10:29'),(173,'linaban','admin','success','2026-05-14 10:10:39'),(174,'linaban','admin','success','2026-05-14 13:04:46'),(175,'staff','staff','success','2026-05-14 15:14:50'),(176,'linaban','admin','success','2026-05-14 15:16:51'),(177,'linaban','admin','success','2026-05-14 20:59:31'),(178,'linaban','admin','success','2026-05-14 21:30:36'),(179,'linaban','admin','success','2026-05-15 01:17:26'),(180,'staff','staff','failed','2026-05-15 02:46:38'),(181,'staff','staff','success','2026-05-15 02:46:46'),(182,'linaban','admin','success','2026-05-15 02:57:39'),(183,'staff','staff','success','2026-05-15 02:59:32'),(184,'linaban','admin','success','2026-05-15 03:01:09'),(185,'staff','staff','success','2026-05-15 03:02:46'),(186,'linaban','admin','success','2026-05-15 03:09:14'),(187,'staff','staff','success','2026-05-15 03:10:04'),(188,'linaban','admin','success','2026-05-15 04:56:27'),(189,'linaban','admin','success','2026-05-15 05:33:52'),(190,'linaban','admin','success','2026-05-15 10:25:56');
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
  `relationship_to_head` varchar(50) DEFAULT NULL,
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
  `income` decimal(12,2) DEFAULT NULL,
  `resident_id_number` varchar(50) DEFAULT NULL,
  `is_senior` enum('Yes','No') DEFAULT 'No',
  `is_voter` enum('Yes','No') DEFAULT 'No',
  `voter_status` varchar(50) DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `educational_attainment` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`resident_id`),
  UNIQUE KEY `resident_id_number` (`resident_id_number`),
  KEY `household_id` (`household_id`),
  KEY `idx_archived_at` (`archived_at`),
  KEY `idx_status` (`archived_at`,`created_at`),
  CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`household_id`) REFERENCES `households` (`household_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `residents`
--

LOCK TABLES `residents` WRITE;
/*!40000 ALTER TABLE `residents` DISABLE KEYS */;
INSERT INTO `residents` VALUES (1,NULL,NULL,NULL,'Yes','Male','2025-09-26','carcar','No','No','Javan','Juario','Juario','jr','Single','catholic','Filipino','123','test','test','test','6019','Abugon','abugon','test','test@gmail.com','test','test','test','test','2025-09-25 22:36:28','2026-01-16 12:38:29','2025-10-19 10:14:44','clark',NULL,NULL,'No','No',NULL,NULL,NULL),(6,NULL,NULL,NULL,'Yes','Male','2005-10-19','sibonga','Yes','Yes','Carl','Jones','Lagarf','jr','Single','catholic','Filipino','123','test','test','Sibonga','6020','Abugon','purok2','09123456789','test@gmail.com','','test','test','test','2025-10-19 01:54:22','2026-05-14 19:43:47','2026-01-16 20:38:19','joshua',NULL,NULL,'No','No',NULL,NULL,NULL),(7,NULL,NULL,NULL,'Yes','Male','1994-10-19','sibonga','Yes','Yes','Jezrel','Nobleza','Nobleza','jr','Single','catholic','Filipino','123','test','test','Sibonga','6020','Abugon','purok2','09123456789','test@gmail.com','test','test','test','test','2025-10-19 02:23:31','2026-03-26 11:30:50','2026-03-26 19:30:50','linaban',NULL,NULL,'No','No',NULL,NULL,NULL),(8,NULL,NULL,NULL,'Yes','Male','2003-02-03','sibonga','Yes','No','joshua','gonzales ','qwewqe','','Single','catholic','Filipino','23213','ewqe','qewqe','wqe','6020','Abugon','2','09056649281','cuizonjoshua@gmail.com','ewqeqw','wqewqe','wqewqe','qwewqe','2026-01-16 13:31:32','2026-03-26 11:30:48','2026-03-26 19:30:48','linaban',0.00,NULL,'No','No',NULL,NULL,NULL),(9,NULL,NULL,NULL,'Yes','Male','2005-08-31','sibonga cebu','No','No','dienscel ','pepito ','linaban','','Single','catholic','Filipino','123','','mandilikit argao cebu','Sibonga','6020','Abugon','3','09106876483','linabandienscel@gmail.com','damiano cambarijan linaban','susan pepito linaban ','','09478548617','2026-04-09 05:51:35','2026-05-13 15:34:33','2026-05-13 00:37:07','linaban',0.00,NULL,'No','No',NULL,NULL,NULL),(10,7,'Head',NULL,'Yes','Male','3434-03-04','sibonga cebu','Yes','Yes','test','test','test','','Single','catholic','Filipino','2e4','2test','test','Sibonga','6020','Abugon','test','09106876483','linabandienscel@gmail.com','test','test','test','test','2026-05-11 03:19:14','2026-05-13 14:59:55',NULL,NULL,0.00,NULL,'No','No',NULL,NULL,NULL),(11,NULL,NULL,NULL,'Yes','Male','2005-08-31','sibonga cebu','No','No','dienscel ','pepito ','linaban','','Single','catholic','Filipino','123','2test','mandilikit argao cebu','Sibonga','6020','Abugon','sagbot','09106876483','linabandienscel@gmail.com','damiano cambarijan linaban','susan pepito linaban ','test','test','2026-05-12 20:33:24','2026-05-12 20:33:24',NULL,NULL,0.00,NULL,'No','No',NULL,NULL,NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (8,'staff','$2y$10$obr4Gzko93pF8ektWx9CG.C55MS3t1ddsYcEle3hC4zOEvQ9PiNei','staff','sadsad','dsgfsdb','sfdsfdsf','sfsdfdsf','fdsfdsfds','2026-01-14 12:59:50',0,NULL,'uploads/profiles/user_8_1778771768.jpg'),(15,'linaban','$2y$10$Luqeg17MYNF5BoeBYSgpIenpiG8Y9tHOhId9x9PYYNvPmt2AAXqvW','admin','test','test','test','test','test','2026-03-25 13:07:09',0,NULL,'uploads/profiles/user_15_1778699142.jpg'),(17,'jade','$2y$10$9lq9H6w4Zlp8xjDvF4HKVOeM32rZ1T3sfxLuqBFuyD.s1pz9UkzHu','admin','test','test','test','test','test','2026-04-09 05:42:08',0,NULL,NULL),(18,'reygie','$2y$10$ebJwcOEq98EH5n.tY3UW2uRlrtVuyM4Rc7qpNJHCTnvJAfPIWsDnS','admin','test','test','test','test','test','2026-04-09 05:42:45',0,NULL,NULL),(19,'san','$2y$10$MG.U6rtW99eAc2tUQD7mluSR4zUB9SZToE9K2/vDMqivFwX7nxX9C','staff','test','test','test','test','test','2026-04-10 03:44:37',2,NULL,NULL),(20,'mandex','$2y$10$FRFz7Ou.rzqcBHSGgcWJP.vYmU4I2kBqNfUTWOXPoQClXmNncG4Ki','staff','test','test','test','test','test','2026-04-10 03:52:01',0,NULL,NULL),(21,'qwertyou','$2y$10$dhKhhdvbM9YAUvUmu6.l..h1aRQ0wMEOZZtg4JDGwsV9kA6hvGL4q','admin','test','test','test','test','test','2026-04-29 14:40:35',0,NULL,NULL),(22,'love','$2y$10$2eVtfypW75aeM24zH636j.P.QefUO8C.86EfZjKNs0GRw11NVR0pu','staff','jb','karen','test','test','pulis,avatar','2026-05-12 09:57:34',0,NULL,NULL),(23,'AFe','$2y$10$kh.A7JTqskNUv0vaX/cq4uMkYG7TB/xxLOu283m60Pt6sQYF8Rwnu','staff','FAWA','ACWW','AWWA','ADWDWA','ADWAW','2026-05-12 14:47:09',0,NULL,NULL);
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

-- Dump completed on 2026-05-15 18:31:36
