-- Karigar Production Schema & Initial Service Catalog
-- Compatible with InfinityFree MySQL / MariaDB phpMyAdmin imports
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('customer','provider','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `is_active` tinyint unsigned DEFAULT '1',
  `profile_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `experience` tinyint unsigned NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_areas` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `availability` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verification_document` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provider_profiles_user` (`user_id`),
  KEY `idx_provider_city_status` (`city`,`verification_status`),
  CONSTRAINT `fk_provider_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_category_name` (`category_id`,`name`),
  CONSTRAINT `fk_services_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provider_services_pair` (`provider_id`,`service_id`),
  KEY `idx_provider_services_service` (`service_id`),
  CONSTRAINT `fk_provider_services_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_provider_services_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `preferred_date` date DEFAULT NULL,
  `service_method` enum('on_site','remote','pickup') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'on_site',
  `status` enum('open','pending_booking','booked','closed','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_job_requests_match` (`service_id`,`city`,`area`,`status`),
  KEY `idx_job_requests_customer_status` (`customer_id`,`status`),
  KEY `idx_job_requests_expires` (`expires_at`),
  CONSTRAINT `fk_job_requests_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_job_requests_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `job_request_id` bigint unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_job_photos_request` (`job_request_id`),
  CONSTRAINT `fk_job_photos_request` FOREIGN KEY (`job_request_id`) REFERENCES `job_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `job_request_id` bigint unsigned NOT NULL,
  `provider_id` bigint unsigned NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `estimated_time` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `availability` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `expires_at` datetime NOT NULL,
  `status` enum('pending','selected','accepted','declined','closed','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quotations_request_provider` (`job_request_id`,`provider_id`),
  KEY `idx_quotations_provider_status` (`provider_id`,`status`),
  KEY `idx_quotations_request_status` (`job_request_id`,`status`),
  CONSTRAINT `fk_quotations_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_quotations_request` FOREIGN KEY (`job_request_id`) REFERENCES `job_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `job_request_id` bigint unsigned NOT NULL,
  `quotation_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `provider_id` bigint unsigned NOT NULL,
  `status` enum('pending','accepted','declined','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookings_quotation` (`quotation_id`),
  KEY `idx_bookings_request_status` (`job_request_id`,`status`),
  KEY `idx_bookings_customer_status` (`customer_id`,`status`),
  KEY `idx_bookings_provider_status` (`provider_id`,`status`),
  CONSTRAINT `fk_bookings_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_request` FOREIGN KEY (`job_request_id`) REFERENCES `job_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_booking_created` (`booking_id`,`created_at`),
  KEY `idx_messages_sender` (`sender_id`),
  CONSTRAINT `fk_messages_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `provider_id` bigint unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_booking` (`booking_id`),
  KEY `fk_reviews_customer` (`customer_id`),
  KEY `idx_reviews_provider_rating` (`provider_id`,`rating`),
  CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_reviews_rating` CHECK ((`rating` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `submitted_by` bigint unsigned NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `evidence_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','under_review','resolved','dismissed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `resolution_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_complaints_booking_status` (`booking_id`,`status`),
  KEY `idx_complaints_submitter_status` (`submitted_by`,`status`),
  KEY `idx_complaints_status` (`status`),
  CONSTRAINT `fk_complaints_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (1,'Plumbing','Pipe repairs, leak detection, bathroom fittings, and water tank maintenance.','2026-12-17 14:03:25',NULL);
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (2,'Electrical','Wiring, breaker panels, lighting, UPS/inverter, and fault troubleshooting.','2026-12-17 14:03:25',NULL);
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (3,'AC & HVAC','Split/inverter AC installation, gas refilling, and seasonal servicing.','2026-12-17 14:03:25',NULL);
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (4,'Carpentry','Custom woodwork, door/lock repairs, and furniture assembly.','2026-12-17 14:03:25',NULL);
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (5,'Painting & Renovation','Interior/exterior painting, dampness treatment, and wall finishing.','2026-12-17 14:03:25',NULL);
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES (6,'Appliance Repair','Home appliance diagnostics and repair for refrigerators, washing machines, and geysers.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (1,1,'Leak & Pipe Repair','Diagnose and fix leaking taps, joints, and concealed pipes.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (2,1,'Bathroom & Kitchen Fittings','Install sinks, mixers, showers, and sanitary fixtures.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (3,1,'Water Motor & Tank Service','Install or repair domestic water pumps and clean overhead tanks.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (4,2,'Wiring & Short-Circuit Repair','Trace electrical faults, replace damaged wiring, and fix breakers.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (5,2,'Fan & Lighting Installation','Mount ceiling fans, LED panels, and outdoor fixtures.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (6,2,'UPS & Inverter Setup','Install and configure home backup UPS and battery systems.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (7,3,'AC General Servicing','Deep coil cleaning, drain flushing, and airflow check.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (8,3,'AC Installation & Uninstallation','Mount indoor/outdoor units with copper piping and vacuum testing.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (9,3,'Gas Refill & Compressor Repair','Leak testing and refrigerant recharge for split and inverter ACs.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (10,4,'Door & Lock Repair','Align doors, replace hinges, and install deadbolts or handles.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (11,4,'Furniture Assembly & Repair','Assemble flat-pack furniture and reinforce wooden frames.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (12,5,'Interior Room Painting','Surface preparation, putty, primer, and two-coat emulsion finish.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (13,5,'Dampness & Seepage Treatment','Waterproof exterior/interior walls and repair flaking plaster.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (14,6,'Washing Machine Repair','Drum, motor, inlet valve, and PCB troubleshooting.','2026-12-17 14:03:25',NULL);
INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `created_at`, `updated_at`) VALUES (15,6,'Refrigerator & Deep Freezer Repair','Thermostat, relay, and cooling system servicing.','2026-12-17 14:03:25',NULL);

SET FOREIGN_KEY_CHECKS = 1;

