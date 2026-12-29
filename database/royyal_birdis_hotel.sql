-- Royyal Birdis Hotel - complete database export (MySQL 8.4)
-- Create an empty database first, then import this file.
-- The administrator account is not in here: run backend/scripts/create_admin.php after the import.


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
DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_reference` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `room_id` int unsigned NOT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `number_of_guests` tinyint unsigned NOT NULL,
  `total_nights` smallint unsigned NOT NULL,
  `price_per_night` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('Pending','Confirmed','Cancelled','Completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pay at Hotel',
  `email_notification_status` enum('Not Sent','Sent','Failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Not Sent',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookings_reference` (`booking_reference`),
  KEY `ix_bookings_user` (`user_id`),
  KEY `ix_bookings_room_dates` (`room_id`,`check_in`,`check_out`),
  KEY `ix_bookings_status` (`status`),
  CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `ck_bookings_dates` CHECK ((`check_out` > `check_in`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('New','Read','Replied') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'New',
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_messages_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rooms` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `room_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_type` enum('Single Room','Double Room','Deluxe Room','VIP Suite') COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_per_night` decimal(10,2) NOT NULL,
  `guest_capacity` tinyint unsigned NOT NULL,
  `description` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `facilities` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive','Maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_number` (`room_number`),
  KEY `ix_rooms_type_status` (`room_type`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sex` enum('Male','Female') COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_picture` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('Admin','Staff','Customer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Customer',
  `status` enum('Active','Not Active') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token_expires_at` datetime DEFAULT NULL,
  `password_reset_token_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_reset_expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `ix_users_role_status` (`role`,`status`),
  KEY `ix_users_remember` (`remember_token_hash`),
  KEY `ix_users_reset` (`password_reset_token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `website_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `website_content` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_name` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_name` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_type` enum('text','textarea','image','facility') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_content_key` (`page_name`,`content_key`),
  KEY `ix_content_section` (`section_name`,`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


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

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `first_name`, `last_name`, `sex`, `username`, `password_hash`, `phone`, `email`, `profile_picture`, `role`, `status`, `must_change_password`, `remember_token_hash`, `remember_token_expires_at`, `password_reset_token_hash`, `password_reset_expires_at`, `created_at`, `updated_at`) VALUES (2,'Abdirahman','Warsame','Male','abdirahman.warsame','!','+252 61 064 8898','abdirahman.warsame@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-14 12:43:46','2026-09-14 12:43:46'),(3,'Hodan','Jama','Female','hodan.jama','!','+252 61 031 1917','hodan.jama@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-16 06:33:13','2026-09-16 06:33:13'),(4,'Mohamed','Farah','Male','mohamed.farah','!','+252 61 080 1300','mohamed.farah@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-18 07:48:17','2026-09-18 07:48:17'),(5,'Ifrah','Abdullahi','Female','ifrah.abdullahi','!','+252 61 047 8133','ifrah.abdullahi@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-20 11:38:59','2026-09-20 11:38:59'),(6,'Yusuf','Osman','Male','yusuf.osman','!','+252 61 074 4882','yusuf.osman@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-22 15:16:25','2026-09-22 15:16:25'),(7,'Sahra','Ismail','Female','sahra.ismail','!','+252 61 037 4923','sahra.ismail@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-24 15:31:27','2026-09-24 15:31:27'),(8,'Liban','Hersi','Male','liban.hersi','!','+252 61 069 5047','liban.hersi@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-26 13:16:41','2026-09-26 13:16:41'),(9,'Fardowsa','Nur','Female','fardowsa.nur','!','+252 61 079 8751','fardowsa.nur@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-28 14:46:16','2026-09-28 14:46:16'),(10,'Abdullahi','Roble','Male','abdullahi.roble','!','+252 61 073 6688','abdullahi.roble@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-09-30 11:45:07','2026-09-30 11:45:07'),(11,'Hamdi','Elmi','Female','hamdi.elmi','!','+252 61 049 2940','hamdi.elmi@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-02 06:48:00','2026-10-02 06:48:00'),(12,'Zakaria','Dahir','Male','zakaria.dahir','!','+252 61 074 2900','zakaria.dahir@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-04 12:03:29','2026-10-04 12:03:29'),(13,'Nasteho','Aden','Female','nasteho.aden','!','+252 61 048 2601','nasteho.aden@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-06 10:16:27','2026-10-06 10:16:27'),(14,'Mustafa','Guled','Male','mustafa.guled','!','+252 61 029 4727','mustafa.guled@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-08 12:50:34','2026-10-08 12:50:34'),(15,'Ayaan','Salad','Female','ayaan.salad','!','+252 61 034 9033','ayaan.salad@example.com',NULL,'Customer','Not Active',1,NULL,NULL,NULL,NULL,'2026-10-10 06:39:48','2026-10-10 06:39:48'),(16,'Khalid','Mohamud','Male','khalid.mohamud','!','+252 61 045 1278','khalid.mohamud@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-12 08:04:40','2026-10-12 08:04:40'),(17,'Deqa','Barre','Female','deqa.barre','!','+252 61 049 7128','deqa.barre@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-14 06:23:24','2026-10-14 06:23:24'),(18,'Ismail','Hassan','Male','ismail.hassan','!','+252 61 086 3847','ismail.hassan@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-16 09:44:25','2026-10-16 09:44:25'),(19,'Maryan','Sheikh','Female','maryan.sheikh','!','+252 61 070 4289','maryan.sheikh@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-18 08:14:54','2026-10-18 08:14:54'),(20,'Bashir','Ahmed','Male','bashir.ahmed','!','+252 61 037 1312','bashir.ahmed@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-20 12:18:03','2026-10-20 12:18:03'),(21,'Ubah','Abdi','Female','ubah.abdi','!','+252 61 025 5034','ubah.abdi@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-22 15:54:46','2026-10-22 15:54:46'),(22,'Abdikadir','Gedi','Male','abdikadir.gedi','!','+252 61 078 3671','abdikadir.gedi@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-24 07:43:06','2026-10-24 07:43:06'),(23,'Samira','Hussein','Female','samira.hussein','!','+252 61 069 2401','samira.hussein@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-26 06:35:22','2026-10-26 06:35:22'),(24,'Omar','Shire','Male','omar.shire','!','+252 61 078 4149','omar.shire@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-28 15:33:24','2026-10-28 15:33:24'),(25,'Najma','Yusuf','Female','najma.yusuf','!','+252 61 098 7158','najma.yusuf@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-10-30 14:24:43','2026-10-30 14:24:43'),(26,'Hassan','Diriye','Male','hassan.diriye','!','+252 61 073 8371','hassan.diriye@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-01 10:22:28','2026-11-01 10:22:28'),(27,'Asma','Ali','Female','asma.ali','!','+252 61 075 3772','asma.ali@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-03 05:23:48','2026-11-03 05:23:48'),(28,'Mahad','Isse','Male','mahad.isse','!','+252 61 026 5719','mahad.isse@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-05 12:14:34','2026-11-05 12:14:34'),(29,'Khadija','Omar','Female','khadija.omar','!','+252 61 019 5450','khadija.omar@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-07 10:13:11','2026-11-07 10:13:11'),(30,'Farhan','Adan','Male','farhan.adan','!','+252 61 095 2468','farhan.adan@example.com',NULL,'Customer','Not Active',1,NULL,NULL,NULL,NULL,'2026-11-09 13:38:57','2026-11-09 13:38:57'),(31,'Hibaq','Muse','Female','hibaq.muse','!','+252 61 026 9841','hibaq.muse@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-11 14:56:10','2026-11-11 14:56:10'),(32,'Suleiman','Kahin','Male','suleiman.kahin','!','+252 61 049 4616','suleiman.kahin@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-13 12:50:20','2026-11-13 12:50:20'),(33,'Rahma','Artan','Female','rahma.artan','!','+252 61 045 9233','rahma.artan@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-15 11:04:25','2026-11-15 11:04:25'),(34,'Ahmed','Botan','Male','ahmed.botan','!','+252 61 090 8294','ahmed.botan@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-17 15:43:16','2026-11-17 15:43:16'),(35,'Leyla','Mohamed','Female','leyla.mohamed','!','+252 61 035 9243','leyla.mohamed@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-19 05:44:58','2026-11-19 05:44:58'),(36,'Abdiaziz','Sabriye','Male','abdiaziz.sabriye','!','+252 61 066 9796','abdiaziz.sabriye@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-21 15:42:27','2026-11-21 15:42:27'),(37,'Halima','Siyad','Female','halima.siyad','!','+252 61 083 8922','halima.siyad@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-23 13:32:37','2026-11-23 13:32:37'),(38,'Jamal','Ibrahim','Male','jamal.ibrahim','!','+252 61 057 9727','jamal.ibrahim@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-25 06:21:57','2026-11-25 06:21:57'),(39,'Nimco','Haji','Female','nimco.haji','!','+252 61 098 5215','nimco.haji@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-27 09:24:57','2026-11-27 09:24:57'),(40,'Said','Aweys','Male','said.aweys','!','+252 61 051 3879','said.aweys@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-11-29 16:16:31','2026-11-29 16:16:31'),(41,'Zeynab','Awale','Female','zeynab.awale','!','+252 61 053 2173','zeynab.awale@example.com',NULL,'Customer','Active',1,NULL,NULL,NULL,NULL,'2026-12-01 07:05:25','2026-12-01 07:05:25');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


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

/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` (`id`, `room_number`, `room_name`, `room_type`, `price_per_night`, `guest_capacity`, `description`, `facilities`, `image`, `status`, `created_at`, `updated_at`) VALUES (1,'101','Sparrow Single','Single Room',25.00,1,'A quiet room for one guest with a comfortable single bed, a writing desk and everything needed for a short stay.','Free Wi-Fi, Air conditioning, Private bathroom, Desk','assets/images/room-single.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(2,'102','Swallow Single','Single Room',25.00,1,'A bright single room close to reception, a practical choice for business travellers.','Free Wi-Fi, Air conditioning, Private bathroom, TV','assets/images/room-single-2.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(3,'201','Kingfisher Double','Double Room',40.00,2,'A spacious double room with a large bed and soft lighting, made for couples or friends.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge','assets/images/room-double.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(4,'202','Bluebird Double','Double Room',40.00,2,'A calm double room with a seating corner and a large window.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Balcony','assets/images/room-double-2.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(5,'301','Heron Deluxe','Deluxe Room',60.00,3,'A deluxe room with extra space, a sofa and a refined finish for guests who like more comfort.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Sofa, Breakfast','assets/images/room-deluxe.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(6,'401','Royal Falcon Suite','VIP Suite',100.00,4,'Our best suite: a separate living area, a king-size bed and room for the whole family.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Living room, Breakfast, Room service','assets/images/room-suite.jpg','Active','2026-12-29 07:42:14','2026-12-29 07:42:14');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;

/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` (`id`, `booking_reference`, `user_id`, `room_id`, `check_in`, `check_out`, `number_of_guests`, `total_nights`, `price_per_night`, `total_price`, `status`, `payment_method`, `email_notification_status`, `created_at`, `updated_at`) VALUES (1,'RBH-261010-53BADE',2,2,'2026-10-20','2026-10-23',1,3,25.00,75.00,'Completed','Pay at Hotel','Not Sent','2026-10-10 07:18:26','2026-10-10 07:18:26'),(2,'RBH-261011-A2ECB0',3,3,'2026-10-23','2026-10-28',2,5,40.00,200.00,'Completed','Pay at Hotel','Not Sent','2026-10-11 13:10:56','2026-10-11 13:10:56'),(3,'RBH-261014-6E6B2F',4,4,'2026-10-24','2026-10-26',2,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-10-14 07:21:58','2026-10-14 07:21:58'),(4,'RBH-261019-2014E4',5,5,'2026-10-24','2026-10-26',2,2,60.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-10-19 14:20:00','2026-10-19 14:20:00'),(5,'RBH-261021-27918B',6,6,'2026-10-24','2026-10-27',3,3,100.00,300.00,'Completed','Pay at Hotel','Not Sent','2026-10-21 16:37:02','2026-10-21 16:37:02'),(6,'RBH-261015-C90055',7,1,'2026-10-25','2026-10-28',1,3,25.00,75.00,'Completed','Pay at Hotel','Not Sent','2026-10-15 12:57:10','2026-10-15 12:57:10'),(7,'RBH-261023-7D9C68',8,2,'2026-10-30','2026-11-04',1,5,25.00,125.00,'Completed','Pay at Hotel','Not Sent','2026-10-23 06:06:38','2026-10-23 06:06:38'),(8,'RBH-261025-67C934',9,4,'2026-11-01','2026-11-06',1,5,40.00,200.00,'Cancelled','Pay at Hotel','Not Sent','2026-10-25 07:01:08','2026-10-25 07:01:08'),(9,'RBH-261030-C64108',10,5,'2026-11-05','2026-11-06',2,1,60.00,60.00,'Completed','Pay at Hotel','Not Sent','2026-10-30 07:51:29','2026-10-30 07:51:29'),(10,'RBH-261102-7C6E13',11,1,'2026-11-07','2026-11-09',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-11-02 10:22:40','2026-11-02 10:22:40'),(11,'RBH-261030-01472D',12,3,'2026-11-07','2026-11-10',2,3,40.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-10-30 12:12:09','2026-10-30 12:12:09'),(12,'RBH-261102-E8D533',13,6,'2026-11-07','2026-11-10',2,3,100.00,300.00,'Completed','Pay at Hotel','Not Sent','2026-11-02 14:32:01','2026-11-02 14:32:01'),(13,'RBH-261028-D7B36F',14,3,'2026-11-14','2026-11-19',2,5,40.00,200.00,'Completed','Pay at Hotel','Not Sent','2026-10-28 05:13:33','2026-10-28 05:13:33'),(14,'RBH-261103-121481',16,2,'2026-11-15','2026-11-17',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-11-03 05:55:52','2026-11-03 05:55:52'),(15,'RBH-261113-F3C3FE',17,5,'2026-11-16','2026-11-20',2,4,60.00,240.00,'Completed','Pay at Hotel','Not Sent','2026-11-13 08:15:10','2026-11-13 08:15:10'),(16,'RBH-261113-881555',18,4,'2026-11-17','2026-11-19',1,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-11-13 12:51:45','2026-11-13 12:51:45'),(17,'RBH-261029-DC95D0',19,1,'2026-11-18','2026-11-21',1,3,25.00,75.00,'Completed','Pay at Hotel','Not Sent','2026-10-29 07:03:23','2026-10-29 07:03:23'),(18,'RBH-261115-E97399',20,6,'2026-11-21','2026-11-24',3,3,100.00,300.00,'Completed','Pay at Hotel','Not Sent','2026-11-15 09:41:17','2026-11-15 09:41:17'),(19,'RBH-261112-E6CC2E',21,2,'2026-11-23','2026-11-25',1,2,25.00,50.00,'Cancelled','Pay at Hotel','Not Sent','2026-11-12 12:48:28','2026-11-12 12:48:28'),(20,'RBH-261105-9C9889',22,5,'2026-11-24','2026-11-29',3,5,60.00,300.00,'Completed','Pay at Hotel','Not Sent','2026-11-05 06:41:19','2026-11-05 06:41:19'),(21,'RBH-261113-0ED3C0',23,4,'2026-11-25','2026-11-27',1,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-11-13 14:07:12','2026-11-13 14:07:12'),(22,'RBH-261110-DE8E13',24,1,'2026-11-27','2026-12-01',1,4,25.00,100.00,'Completed','Pay at Hotel','Not Sent','2026-11-10 09:16:57','2026-11-10 09:16:57'),(23,'RBH-261108-7392FA',25,2,'2026-11-28','2026-12-02',1,4,25.00,100.00,'Completed','Pay at Hotel','Not Sent','2026-11-08 12:27:09','2026-11-08 12:27:09'),(24,'RBH-261112-F856F8',26,3,'2026-11-30','2026-12-03',2,3,40.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-11-12 07:58:51','2026-11-12 07:58:51'),(25,'RBH-261126-40162E',27,6,'2026-12-02','2026-12-06',1,4,100.00,400.00,'Completed','Pay at Hotel','Not Sent','2026-11-26 12:30:33','2026-11-26 12:30:33'),(26,'RBH-261130-859EED',28,4,'2026-12-03','2026-12-06',2,3,40.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-11-30 16:13:50','2026-11-30 16:13:50'),(27,'RBH-261117-92471D',29,5,'2026-12-04','2026-12-07',2,3,60.00,180.00,'Completed','Pay at Hotel','Not Sent','2026-11-17 16:09:01','2026-11-17 16:09:01'),(28,'RBH-261203-BBC975',31,1,'2026-12-07','2026-12-09',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-12-03 05:24:14','2026-12-03 05:24:14'),(29,'RBH-261122-87439B',32,3,'2026-12-08','2026-12-10',2,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-11-22 07:15:57','2026-11-22 07:15:57'),(30,'RBH-261205-E68D7A',33,6,'2026-12-09','2026-12-11',3,2,100.00,200.00,'Cancelled','Pay at Hotel','Not Sent','2026-12-05 08:45:45','2026-12-05 08:45:45'),(31,'RBH-261130-F420EE',34,2,'2026-12-11','2026-12-13',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-11-30 15:01:12','2026-11-30 15:01:12'),(32,'RBH-261126-4DD298',35,4,'2026-12-11','2026-12-13',1,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-11-26 13:26:30','2026-11-26 13:26:30'),(33,'RBH-261123-91FD96',36,5,'2026-12-12','2026-12-14',3,2,60.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-11-23 10:30:23','2026-11-23 10:30:23'),(34,'RBH-261205-AC3E7B',37,1,'2026-12-15','2026-12-18',1,3,25.00,75.00,'Completed','Pay at Hotel','Not Sent','2026-12-05 07:47:08','2026-12-05 07:47:08'),(35,'RBH-261206-859FE8',38,6,'2026-12-18','2026-12-20',1,2,100.00,200.00,'Completed','Pay at Hotel','Not Sent','2026-12-06 13:07:23','2026-12-06 13:07:23'),(36,'RBH-261213-B85280',39,4,'2026-12-19','2026-12-21',1,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-12-13 13:31:04','2026-12-13 13:31:04'),(37,'RBH-261205-CCF55A',40,3,'2026-12-21','2026-12-23',2,2,40.00,80.00,'Completed','Pay at Hotel','Not Sent','2026-12-05 06:07:50','2026-12-05 06:07:50'),(38,'RBH-261212-4000E5',41,2,'2026-12-22','2026-12-24',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-12-12 16:10:44','2026-12-12 16:10:44'),(39,'RBH-261216-7B1710',34,5,'2026-12-22','2026-12-24',3,2,60.00,120.00,'Completed','Pay at Hotel','Not Sent','2026-12-16 13:33:29','2026-12-16 13:33:29'),(40,'RBH-261213-576C4B',29,1,'2026-12-25','2026-12-27',1,2,25.00,50.00,'Completed','Pay at Hotel','Not Sent','2026-12-13 06:29:59','2026-12-13 06:29:59'),(41,'RBH-261207-B27710',27,3,'2026-12-26','2026-12-29',2,3,40.00,120.00,'Cancelled','Pay at Hotel','Not Sent','2026-12-07 13:10:33','2026-12-07 13:10:33'),(42,'RBH-261223-3FC34C',39,4,'2026-12-28','2026-12-31',2,3,40.00,120.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-23 07:34:36','2026-12-23 07:34:36'),(43,'RBH-261226-5E2C83',36,6,'2026-12-28','2027-01-02',3,5,100.00,500.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-26 14:37:29','2026-12-26 14:37:29'),(44,'RBH-261221-8C5D7F',2,5,'2026-12-29','2026-12-31',1,2,60.00,120.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-21 07:27:21','2026-12-21 07:27:21'),(45,'RBH-261220-0DAAF8',37,2,'2027-01-01','2027-01-04',1,3,25.00,75.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-20 13:10:36','2026-12-20 13:10:36'),(46,'RBH-261227-4AE339',24,3,'2027-01-02','2027-01-03',1,1,40.00,40.00,'Pending','Pay at Hotel','Not Sent','2026-12-27 04:27:20','2026-12-27 04:27:20'),(47,'RBH-261227-D5B684',5,5,'2027-01-04','2027-01-05',3,1,60.00,60.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-27 14:16:19','2026-12-27 14:16:19'),(48,'RBH-261219-7F891F',12,6,'2027-01-05','2027-01-08',1,3,100.00,300.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-19 15:08:53','2026-12-19 15:08:53'),(49,'RBH-261218-E84A0C',11,3,'2027-01-06','2027-01-08',1,2,40.00,80.00,'Pending','Pay at Hotel','Not Sent','2026-12-18 12:46:03','2026-12-18 12:46:03'),(50,'RBH-261228-255428',27,1,'2027-01-07','2027-01-11',1,4,25.00,100.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 14:02:43','2026-12-28 14:02:43'),(51,'RBH-261227-14CA7D',20,4,'2027-01-09','2027-01-12',2,3,40.00,120.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-27 14:21:56','2026-12-27 14:21:56'),(52,'RBH-261227-D5C1D6',16,2,'2027-01-12','2027-01-14',1,2,25.00,50.00,'Cancelled','Pay at Hotel','Not Sent','2026-12-27 06:42:41','2026-12-27 06:42:41'),(53,'RBH-261227-DC818F',4,3,'2027-01-13','2027-01-16',2,3,40.00,120.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-27 14:10:34','2026-12-27 14:10:34'),(54,'RBH-261228-FA8669',10,5,'2027-01-14','2027-01-17',2,3,60.00,180.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 19:52:11','2026-12-28 19:52:11'),(55,'RBH-261227-0389C0',17,6,'2027-01-16','2027-01-17',3,1,100.00,100.00,'Pending','Pay at Hotel','Not Sent','2026-12-26 23:28:19','2026-12-26 23:28:19'),(56,'RBH-261227-F18E22',5,2,'2027-01-21','2027-01-24',1,3,25.00,75.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-27 01:44:28','2026-12-27 01:44:28'),(57,'RBH-261228-4835BC',3,1,'2027-01-22','2027-01-27',1,5,25.00,125.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 15:35:19','2026-12-28 15:35:19'),(58,'RBH-261228-667AAA',40,4,'2027-01-23','2027-01-24',2,1,40.00,40.00,'Pending','Pay at Hotel','Not Sent','2026-12-28 07:06:47','2026-12-28 07:06:47'),(59,'RBH-261226-202204',31,5,'2027-01-23','2027-01-25',3,2,60.00,120.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-26 18:35:21','2026-12-26 18:35:21'),(60,'RBH-261228-C94AD2',23,6,'2027-01-24','2027-01-25',3,1,100.00,100.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 17:13:03','2026-12-28 17:13:03'),(61,'RBH-261227-F88820',41,3,'2027-01-26','2027-01-28',2,2,40.00,80.00,'Pending','Pay at Hotel','Not Sent','2026-12-27 17:20:34','2026-12-27 17:20:34'),(62,'RBH-261229-1ADA1B',9,5,'2027-01-31','2027-02-01',2,1,60.00,60.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 22:10:57','2026-12-28 22:10:57'),(63,'RBH-261228-A1AD2D',14,6,'2027-01-31','2027-02-03',2,3,100.00,300.00,'Cancelled','Pay at Hotel','Not Sent','2026-12-28 15:00:32','2026-12-28 15:00:32'),(64,'RBH-261227-8F64FE',5,1,'2027-02-02','2027-02-04',1,2,25.00,50.00,'Pending','Pay at Hotel','Not Sent','2026-12-27 09:32:37','2026-12-27 09:32:37'),(65,'RBH-261229-DAF24B',35,4,'2027-02-02','2027-02-03',2,1,40.00,40.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-29 02:45:08','2026-12-29 02:45:08'),(66,'RBH-261228-C3966D',24,3,'2027-02-03','2027-02-07',1,4,40.00,160.00,'Confirmed','Pay at Hotel','Not Sent','2026-12-28 14:57:45','2026-12-28 14:57:45'),(67,'RBH-261227-664422',3,2,'2027-02-04','2027-02-06',1,2,25.00,50.00,'Pending','Pay at Hotel','Not Sent','2026-12-27 00:46:25','2026-12-27 00:46:25');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;

/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` (`id`, `full_name`, `email`, `subject`, `message`, `status`, `admin_reply`, `created_at`, `updated_at`) VALUES (1,'Hodan Jama','hodan.jama@example.com','Airport pickup','Hello, do you offer a pickup from Aden Adde airport? My flight lands at 14:30.','New',NULL,'2026-12-28 13:12:00','2026-12-28 13:12:00'),(2,'Yusuf Osman','yusuf.osman@example.com','Late check-in','We will arrive around 23:00. Is reception open at that time?','Read',NULL,'2026-12-27 08:40:00','2026-12-27 08:40:00'),(3,'Hamdi Elmi','hamdi.elmi@example.com','Breakfast for a double room','Can I add breakfast when I book the double room, and what does it cost?','New',NULL,'2026-12-28 17:05:00','2026-12-28 17:05:00'),(4,'Ismail Hassan','ismail.hassan@example.com','Invoice for my company','Please prepare an invoice with the name of my company when I check out.','Read',NULL,'2026-12-22 06:18:00','2026-12-22 06:18:00'),(5,'Samira Hussein','samira.hussein@example.com','Family room','We are two adults and two children. Which room do you recommend for us?','New',NULL,'2026-12-29 05:02:00','2026-12-29 05:02:00');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;

/*!40000 ALTER TABLE `website_content` DISABLE KEYS */;
INSERT INTO `website_content` (`id`, `page_name`, `section_name`, `content_key`, `content_value`, `content_type`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES (1,'global','brand','hotel_name','Royyal Birdis Hotel','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(2,'global','brand','logo','assets/images/logo.svg','image',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(4,'global','contact','company_email','sadamkeyow2@gmail.com','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(5,'global','contact','phone','+252619818501','text',2,'Active','2026-12-29 07:42:14','2026-12-29 08:00:47'),(6,'global','contact','address','Mogadishu, Somalia','text',3,'Active','2026-12-29 07:42:14','2026-12-29 08:00:47'),(7,'global','contact','opening_hours','Reception is open 24 hours, every day','text',4,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(8,'global','navigation','nav_home','Home','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(9,'global','navigation','nav_rooms','Rooms','text',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(10,'global','navigation','nav_contact','Contact Us','text',3,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(11,'global','navigation','nav_login','Login','text',4,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(12,'global','navigation','nav_register','Register','text',5,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(13,'global','sidebar','sidebar_search_title','Find a room','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(14,'global','sidebar','sidebar_types_title','Room types','text',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(15,'global','sidebar','sidebar_help_title','Need help?','text',3,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(16,'global','footer','footer_about','Comfortable rooms, honest prices and simple online booking. You pay at the hotel.','textarea',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(17,'global','footer','footer_copyright','Royyal Birdis Hotel. All rights reserved.','text',2,'Active','2026-12-29 07:42:14','2026-12-29 08:00:47'),(18,'home','hero','hero_title','Welcome to Royyal Birdis Hotel','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(19,'home','hero','hero_description','Choose your room, pick your dates and book in a few minutes. No online payment: you pay when you arrive.','textarea',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(20,'home','hero','hero_image','assets/images/hero.jpg','image',3,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(21,'home','hero','hero_button','Book Now','text',4,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(22,'home','intro','intro_title','Your stay, made simple','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(23,'home','intro','intro_text','Royyal Birdis Hotel offers single, double and deluxe rooms and a VIP suite. Every room has free Wi-Fi, air conditioning and a private bathroom.','textarea',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(24,'home','headings','featured_title','Featured rooms','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(25,'home','headings','facilities_title','Hotel facilities','text',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(26,'home','facilities','facility_wifi','Free Wi-Fi in every room','facility',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(27,'home','facilities','facility_reception','24-hour reception','facility',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(28,'home','facilities','facility_parking','Free guest parking','facility',3,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(29,'home','facilities','facility_breakfast','Breakfast for deluxe rooms and suites','facility',4,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(30,'home','facilities','facility_cleaning','Daily room cleaning','facility',5,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(31,'home','facilities','facility_security','Security day and night','facility',6,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(32,'rooms','headings','rooms_title','Our rooms','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(33,'rooms','headings','rooms_intro','Select your dates to see which rooms are free, then open a room to see the details and book it.','textarea',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(34,'contact','headings','contact_title','Contact us','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(35,'contact','headings','contact_intro','Do you have a question about a room or a booking? Write to us and we will answer by email.','textarea',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(36,'login','headings','login_title','Log in to your account','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(37,'login','headings','login_intro','Use your username and password to manage your bookings.','text',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(38,'register','headings','register_title','Create your account','text',1,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14'),(39,'register','headings','register_intro','Register once, then book a room whenever you like.','text',2,'Active','2026-12-29 07:42:14','2026-12-29 07:42:14');
/*!40000 ALTER TABLE `website_content` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Texts of the home page: steps and help
INSERT INTO website_content (page_name, section_name, content_key, content_value, content_type, sort_order) VALUES
('home', 'steps', 'steps_title', 'How booking works', 'text', 1),
('home', 'steps', 'step_1_title', 'Choose a room', 'text', 2),
('home', 'steps', 'step_1_text', 'Select your dates and compare the rooms that are free.', 'textarea', 3),
('home', 'steps', 'step_2_title', 'Send your booking', 'text', 4),
('home', 'steps', 'step_2_text', 'Log in, fill in the short form and see the total price before you submit.', 'textarea', 5),
('home', 'steps', 'step_3_title', 'Pay when you arrive', 'text', 6),
('home', 'steps', 'step_3_text', 'The hotel confirms your booking. You pay at reception, not online.', 'textarea', 7),
('home', 'help', 'help_title', 'Do you need help with your booking?', 'text', 1),
('home', 'help', 'help_text', 'Call reception or write to us. We are here day and night.', 'textarea', 2);
