-- Royyal Birdis Hotel - complete database export (MySQL 8.4)
-- Create an empty database first, then import this file.
-- It has one account for each role: Admin, Staff and Customer. The usernames and passwords are in README.md.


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
  `requested_check_out` date DEFAULT NULL,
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

/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('New','Read','Replied') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'New',
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_messages_status` (`status`),
  KEY `ix_messages_user` (`user_id`),
  CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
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
  `image_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_3` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_4` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive','Maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_number` (`room_number`),
  KEY `ix_rooms_type_status` (`room_type`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` (`id`, `room_number`, `room_name`, `room_type`, `price_per_night`, `guest_capacity`, `description`, `facilities`, `image`, `image_2`, `image_3`, `image_4`, `video`, `status`, `created_at`, `updated_at`) VALUES (1,'101','Sparrow Single','Single Room',25.00,1,'A quiet room for one guest with a comfortable single bed, a writing desk and everything needed for a short stay.','Free Wi-Fi, Air conditioning, Private bathroom, Desk','assets/images/room-single.jpg','assets/images/room-single-photo2.jpg','assets/images/room-single-photo3.jpg','assets/images/room-single-photo4.jpg','assets/videos/room-single.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(2,'102','Swallow Single','Single Room',25.00,1,'A bright single room close to reception, a practical choice for business travellers.','Free Wi-Fi, Air conditioning, Private bathroom, TV','assets/images/room-single-2.jpg','assets/images/room-single-2-photo2.jpg','assets/images/room-single-2-photo3.jpg','assets/images/room-single-2-photo4.jpg','assets/videos/room-single-2.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(3,'201','Kingfisher Double','Double Room',40.00,2,'A spacious double room with a large bed and soft lighting, made for couples or friends.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge','assets/images/room-double.jpg','assets/images/room-double-photo2.jpg','assets/images/room-double-photo3.jpg','assets/images/room-double-photo4.jpg','assets/videos/room-double.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(4,'202','Bluebird Double','Double Room',40.00,2,'A calm double room with a seating corner and a large window.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Balcony','assets/images/room-double-2.jpg','assets/images/room-double-2-photo2.jpg','assets/images/room-double-2-photo3.jpg','assets/images/room-double-2-photo4.jpg','assets/videos/room-double-2.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(5,'301','Heron Deluxe','Deluxe Room',60.00,3,'A deluxe room with extra space, a sofa and a refined finish for guests who like more comfort.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Sofa, Breakfast','assets/images/room-deluxe.jpg','assets/images/room-deluxe-photo2.jpg','assets/images/room-deluxe-photo3.jpg','assets/images/room-deluxe-photo4.jpg','assets/videos/room-deluxe.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(6,'401','Royal Falcon Suite','VIP Suite',100.00,4,'Our best suite: a separate living area, a king-size bed and room for the whole family.','Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Living room, Breakfast, Room service','assets/images/room-suite.jpg','assets/images/room-suite-photo2.jpg','assets/images/room-suite-photo3.jpg','assets/images/room-suite-photo4.jpg','assets/videos/room-suite.mp4','Active','2026-12-29 10:33:13','2026-12-29 10:33:13');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `first_name`, `last_name`, `sex`, `username`, `password_hash`, `phone`, `email`, `profile_picture`, `role`, `status`, `must_change_password`, `remember_token_hash`, `remember_token_expires_at`, `password_reset_token_hash`, `password_reset_expires_at`, `created_at`, `updated_at`) VALUES (1,'Hotel','Administrator','Male','hoteladmin','$2y$10$BMwvjWVRzKVBgqyMky2cjeo7V./Ij87TrfRDukw0oh/9plR1JWMMa','+252619818501','hoteladmin@example.com',NULL,'Admin','Active',0,NULL,NULL,NULL,NULL,'2026-12-29 10:33:13','2026-12-29 10:33:13'),(2,'Hotel','Staff','Male','hotelstaff','$2y$10$prW2Mru7YoRPOetabxt9xOwcw2djtolQzYCAnbb8mB8KP0Dw4CBIW','+252619818501','hotelstaff@example.com',NULL,'Staff','Active',0,NULL,NULL,NULL,NULL,'2026-12-29 10:33:13','2026-12-29 10:33:13'),(3,'Hotel','Customer','Male','hotelcustomer','$2y$10$MsVEfNTGY6b/S78d3/3SZevxCHhUX4rOHinF0o7eJRSSv0BSk.JO6','+252619818501','hotelcustomer@example.com',NULL,'Customer','Active',0,NULL,NULL,NULL,NULL,'2026-12-29 10:33:13','2026-12-29 10:33:13');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `website_content` DISABLE KEYS */;
INSERT INTO `website_content` (`id`, `page_name`, `section_name`, `content_key`, `content_value`, `content_type`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES (1,'global','brand','hotel_name','Royyal Birdis Hotel','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(2,'global','brand','logo','assets/images/logo.svg','image',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(3,'global','contact','company_email','sadamkeyow2@gmail.com','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(4,'global','contact','phone','+252619818501','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(5,'global','contact','address','Mogadishu, Somalia','text',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(6,'global','contact','opening_hours','Reception is open 24 hours, every day','text',4,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(7,'global','navigation','nav_home','Home','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(8,'global','navigation','nav_rooms','Rooms','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(9,'global','navigation','nav_contact','Contact Us','text',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(10,'global','navigation','nav_login','Login','text',4,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(11,'global','navigation','nav_register','Register','text',5,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(12,'global','sidebar','sidebar_search_title','Find a room','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(13,'global','sidebar','sidebar_types_title','Room types','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(14,'global','sidebar','sidebar_help_title','Need help?','text',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(15,'global','footer','footer_about','Comfortable rooms, honest prices and simple online booking. You pay at the hotel.','textarea',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(16,'global','footer','footer_copyright','Royyal Birdis Hotel. All rights reserved.','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(17,'home','hero','hero_title','Welcome to Royyal Birdis Hotel','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(18,'home','hero','hero_description','Choose your room, pick your dates and book in a few minutes. No online payment: you pay when you arrive.','textarea',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(19,'home','hero','hero_image','assets/images/hero.jpg','image',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(20,'home','hero','hero_button','Book Now','text',4,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(21,'home','intro','intro_title','Your stay, made simple','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(22,'home','intro','intro_text','Royyal Birdis Hotel offers single, double and deluxe rooms and a VIP suite. Every room has free Wi-Fi, air conditioning and a private bathroom.','textarea',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(23,'home','headings','featured_title','Featured rooms','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(24,'home','headings','facilities_title','Hotel facilities','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(25,'home','facilities','facility_wifi','Free Wi-Fi in every room','facility',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(26,'home','facilities','facility_reception','24-hour reception','facility',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(27,'home','facilities','facility_parking','Free guest parking','facility',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(28,'home','facilities','facility_breakfast','Breakfast for deluxe rooms and suites','facility',4,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(29,'home','facilities','facility_cleaning','Daily room cleaning','facility',5,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(30,'home','facilities','facility_security','Security day and night','facility',6,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(31,'home','steps','steps_title','How booking works','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(32,'home','steps','step_1_title','Choose a room','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(33,'home','steps','step_1_text','Select your dates and compare the rooms that are free.','textarea',3,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(34,'home','steps','step_2_title','Send your booking','text',4,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(35,'home','steps','step_2_text','Log in, fill in the short form and see the total price before you submit.','textarea',5,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(36,'home','steps','step_3_title','Pay when you arrive','text',6,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(37,'home','steps','step_3_text','The hotel confirms your booking. You pay at reception, not online.','textarea',7,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(38,'home','help','help_title','Do you need help with your booking?','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(39,'home','help','help_text','Call reception or write to us. We are here day and night.','textarea',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(40,'rooms','headings','rooms_title','Our rooms','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(41,'rooms','headings','rooms_intro','Select your dates to see which rooms are free, then open a room to see the details and book it.','textarea',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(42,'contact','headings','contact_title','Contact us','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(43,'contact','headings','contact_intro','Do you have a question about a room or a booking? Write to us and we will answer by email.','textarea',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(44,'login','headings','login_title','Log in to your account','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(45,'login','headings','login_intro','Use your username and password to manage your bookings.','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(46,'register','headings','register_title','Create your account','text',1,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13'),(47,'register','headings','register_intro','Register once, then book a room whenever you like.','text',2,'Active','2026-12-29 10:33:13','2026-12-29 10:33:13');
/*!40000 ALTER TABLE `website_content` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

