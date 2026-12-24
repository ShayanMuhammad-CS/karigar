-- Karigar Production Schema & Initial Service Catalog (16 Tables)
-- Synchronized with all 8 CodeIgniter 4 migrations including Tagging & Search Enhancements
-- Compatible with MySQL 8.0+ / MariaDB (InfinityFree phpMyAdmin imports)
-- Contains ZERO demo users, passwords, sessions, bookings, messages, or complaints.
--
-- WARNING: Use this script for FRESH installations only.
-- To upgrade an existing 13-table database without data loss, follow the upgrade
-- section in documentation/infinityfree/DEPLOYMENT_INFINITYFREE.md.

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
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_category_name` (`category_id`,`name`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  CONSTRAINT `fk_services_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `starting_price` decimal(10,2) DEFAULT NULL,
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

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('general','skill','service','specialty') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `suggested_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `usage_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tags_slug` (`slug`),
  KEY `idx_tags_status_usage` (`status`,`usage_count`),
  KEY `idx_tags_type_status` (`type`,`status`),
  KEY `fk_tags_suggested_by` (`suggested_by`),
  KEY `fk_tags_approved_by` (`approved_by`),
  CONSTRAINT `fk_tags_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tags_suggested_by` FOREIGN KEY (`suggested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provider_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provider_tags_pair` (`provider_id`,`tag_id`),
  KEY `idx_provider_tags_tag` (`tag_id`),
  CONSTRAINT `fk_provider_tags_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_provider_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_tags_pair` (`service_id`,`tag_id`),
  KEY `idx_service_tags_tag` (`tag_id`),
  CONSTRAINT `fk_service_tags_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_service_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- ---------------------------------------------------------------------------
-- Initial Catalog Seed Data (6 Categories, 15 Services with SEO Slugs)
-- ---------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
  (1,'Plumbing','Pipe repairs, leak detection, bathroom fittings, and water tank maintenance.','2026-12-17 14:03:25',NULL),
  (2,'Electrical','Wiring, breaker panels, lighting, UPS/inverter, and fault troubleshooting.','2026-12-17 14:03:25',NULL),
  (3,'AC & HVAC','Split/inverter AC installation, gas refilling, and seasonal servicing.','2026-12-17 14:03:25',NULL),
  (4,'Carpentry','Custom woodwork, door/lock repairs, and furniture assembly.','2026-12-17 14:03:25',NULL),
  (5,'Painting & Renovation','Interior/exterior painting, dampness treatment, and wall finishing.','2026-12-17 14:03:25',NULL),
  (6,'Appliance Repair','Home appliance diagnostics and repair for refrigerators, washing machines, and geysers.','2026-12-17 14:03:25',NULL);

INSERT INTO `services` (`id`, `category_id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
  (1,1,'Leak & Pipe Repair','leak-and-pipe-repair','Diagnose and fix leaking taps, joints, and concealed pipes.','2026-12-17 14:03:25',NULL),
  (2,1,'Bathroom & Kitchen Fittings','bathroom-and-kitchen-fittings','Install sinks, mixers, showers, and sanitary fixtures.','2026-12-17 14:03:25',NULL),
  (3,1,'Water Motor & Tank Service','water-motor-and-tank-service','Install or repair domestic water pumps and clean overhead tanks.','2026-12-17 14:03:25',NULL),
  (4,2,'Wiring & Short-Circuit Repair','wiring-and-short-circuit-repair','Trace electrical faults, replace damaged wiring, and fix breakers.','2026-12-17 14:03:25',NULL),
  (5,2,'Fan & Lighting Installation','fan-and-lighting-installation','Mount ceiling fans, LED panels, and outdoor fixtures.','2026-12-17 14:03:25',NULL),
  (6,2,'UPS & Inverter Setup','ups-and-inverter-setup','Install and configure home backup UPS and battery systems.','2026-12-17 14:03:25',NULL),
  (7,3,'AC General Servicing','ac-general-servicing','Deep coil cleaning, drain flushing, and airflow check.','2026-12-17 14:03:25',NULL),
  (8,3,'AC Installation & Uninstallation','ac-installation-and-uninstallation','Mount indoor/outdoor units with copper piping and vacuum testing.','2026-12-17 14:03:25',NULL),
  (9,3,'Gas Refill & Compressor Repair','gas-refill-and-compressor-repair','Leak testing and refrigerant recharge for split and inverter ACs.','2026-12-17 14:03:25',NULL),
  (10,4,'Door & Lock Repair','door-and-lock-repair','Align doors, replace hinges, and install deadbolts or handles.','2026-12-17 14:03:25',NULL),
  (11,4,'Furniture Assembly & Repair','furniture-assembly-and-repair','Assemble flat-pack furniture and reinforce wooden frames.','2026-12-17 14:03:25',NULL),
  (12,5,'Interior Room Painting','interior-room-painting','Surface preparation, putty, primer, and two-coat emulsion finish.','2026-12-17 14:03:25',NULL),
  (13,5,'Dampness & Seepage Treatment','dampness-and-seepage-treatment','Waterproof exterior/interior walls and repair flaking plaster.','2026-12-17 14:03:25',NULL),
  (14,6,'Washing Machine Repair','washing-machine-repair','Drum, motor, inlet valve, and PCB troubleshooting.','2026-12-17 14:03:25',NULL),
  (15,6,'Refrigerator & Deep Freezer Repair','refrigerator-and-deep-freezer-repair','Thermostat, relay, and cooling system servicing.','2026-12-17 14:03:25',NULL);

-- ---------------------------------------------------------------------------
-- Initial Approved Tags (24 Tags from TagsSeeder; excludes demo pending tag)
-- usage_count reflects initial service_tags attachments below.
-- ---------------------------------------------------------------------------
INSERT INTO `tags` (`id`, `name`, `slug`, `type`, `description`, `status`, `suggested_by`, `approved_by`, `approved_at`, `usage_count`, `created_at`, `updated_at`) VALUES
  (1,'Emergency Repair','emergency-repair','specialty','Fast response for urgent household or commercial repairs.','approved',NULL,NULL,'2026-12-24 00:00:00',6,'2026-12-24 00:00:00',NULL),
  (2,'Same-Day Service','same-day-service','specialty','Available for bookings completed within the same day.','approved',NULL,NULL,'2026-12-24 00:00:00',4,'2026-12-24 00:00:00',NULL),
  (3,'Licensed & Certified','licensed-and-certified','specialty','Verified trade skills and certified workmanship.','approved',NULL,NULL,'2026-12-24 00:00:00',3,'2026-12-24 00:00:00',NULL),
  (4,'Residential','residential','general','Services tailored for houses, apartments, and villas.','approved',NULL,NULL,'2026-12-24 00:00:00',10,'2026-12-24 00:00:00',NULL),
  (5,'Commercial','commercial','general','Services suitable for offices, shops, and commercial sites.','approved',NULL,NULL,'2026-12-24 00:00:00',5,'2026-12-24 00:00:00',NULL),
  (6,'Leak Detection','leak-detection','skill','Locating concealed water leaks without unnecessary wall damage.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (7,'Pipe Fitting','pipe-fitting','skill','UPVC, PPR, and GI water line installation and repairs.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL),
  (8,'Sanitary Installation','sanitary-installation','skill','Fitting basins, mixers, commodes, and shower panels.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (9,'Water Pump Repair','water-pump-repair','skill','Motor rewinding, seal replacement, and pressure pump setup.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (10,'House Wiring','house-wiring','skill','New construction and renovation electrical wiring.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL),
  (11,'DB Panel Setup','db-panel-setup','skill','Circuit breaker distribution board setup and balancing.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL),
  (12,'UPS & Battery','ups-and-battery','service','Backup power inverters, solar-ready UPS, and battery setup.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (13,'LED & Lighting','led-and-lighting','service','Ceiling fans, LED panels, chandeliers, and outdoor lighting.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (14,'Inverter AC','inverter-ac','specialty','Specialized servicing and diagnostics for DC inverter ACs.','approved',NULL,NULL,'2026-12-24 00:00:00',3,'2026-12-24 00:00:00',NULL),
  (15,'Gas Charging','gas-charging','skill','R410a/R32 refrigerant leak test and vacuum recharge.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (16,'AC Ducting & Piping','ac-ducting-and-piping','skill','Copper piping, drain line routing, and outdoor mounting.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (17,'Furniture Polish','furniture-polish','skill','Refinishing, lacquering, and restoring wooden furniture.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (18,'Locksmith','locksmith','skill','Door alignment, hinges, smart locks, and deadbolt fitting.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (19,'Waterproofing','waterproofing','service','Seepage barriers, roof coating, and damp wall treatment.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (20,'Interior Painting','interior-painting','service','Putty, primer, emulsion, and textured wall finishes.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL),
  (21,'PCB Diagnostics','pcb-diagnostics','skill','Electronic control board troubleshooting for appliances.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL),
  (22,'Freezer Cooling','freezer-cooling','service','Thermostat, relay, and cooling coil repair for refrigerators.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (23,'Eco-Friendly','eco-friendly','specialty','Low-VOC materials and energy-efficient installations.','approved',NULL,NULL,'2026-12-24 00:00:00',1,'2026-12-24 00:00:00',NULL),
  (24,'Free Inspection','free-inspection','specialty','Initial site visit and quote assessment included.','approved',NULL,NULL,'2026-12-24 00:00:00',2,'2026-12-24 00:00:00',NULL);

-- ---------------------------------------------------------------------------
-- Initial Service-to-Tag Mappings (55 Links)
-- ---------------------------------------------------------------------------
INSERT INTO `service_tags` (`service_id`, `tag_id`, `created_at`) VALUES
  -- 1: Leak & Pipe Repair
  (1,6,'2026-12-24 00:00:00'),(1,7,'2026-12-24 00:00:00'),(1,1,'2026-12-24 00:00:00'),(1,4,'2026-12-24 00:00:00'),
  -- 2: Bathroom & Kitchen Fittings
  (2,8,'2026-12-24 00:00:00'),(2,7,'2026-12-24 00:00:00'),(2,4,'2026-12-24 00:00:00'),(2,5,'2026-12-24 00:00:00'),
  -- 3: Water Motor & Tank Service
  (3,9,'2026-12-24 00:00:00'),(3,1,'2026-12-24 00:00:00'),(3,4,'2026-12-24 00:00:00'),
  -- 4: Wiring & Short-Circuit Repair
  (4,10,'2026-12-24 00:00:00'),(4,11,'2026-12-24 00:00:00'),(4,1,'2026-12-24 00:00:00'),(4,3,'2026-12-24 00:00:00'),(4,5,'2026-12-24 00:00:00'),
  -- 5: Fan & Lighting Installation
  (5,13,'2026-12-24 00:00:00'),(5,10,'2026-12-24 00:00:00'),(5,4,'2026-12-24 00:00:00'),(5,2,'2026-12-24 00:00:00'),
  -- 6: UPS & Inverter Setup
  (6,12,'2026-12-24 00:00:00'),(6,11,'2026-12-24 00:00:00'),(6,3,'2026-12-24 00:00:00'),(6,4,'2026-12-24 00:00:00'),
  -- 7: AC General Servicing
  (7,14,'2026-12-24 00:00:00'),(7,2,'2026-12-24 00:00:00'),(7,4,'2026-12-24 00:00:00'),(7,5,'2026-12-24 00:00:00'),
  -- 8: AC Installation & Uninstallation
  (8,14,'2026-12-24 00:00:00'),(8,16,'2026-12-24 00:00:00'),(8,3,'2026-12-24 00:00:00'),(8,4,'2026-12-24 00:00:00'),
  -- 9: Gas Refill & Compressor Repair
  (9,15,'2026-12-24 00:00:00'),(9,14,'2026-12-24 00:00:00'),(9,1,'2026-12-24 00:00:00'),(9,24,'2026-12-24 00:00:00'),
  -- 10: Door & Lock Repair
  (10,18,'2026-12-24 00:00:00'),(10,2,'2026-12-24 00:00:00'),(10,4,'2026-12-24 00:00:00'),
  -- 11: Furniture Assembly & Repair
  (11,17,'2026-12-24 00:00:00'),(11,4,'2026-12-24 00:00:00'),(11,5,'2026-12-24 00:00:00'),
  -- 12: Interior Room Painting
  (12,20,'2026-12-24 00:00:00'),(12,23,'2026-12-24 00:00:00'),(12,4,'2026-12-24 00:00:00'),(12,5,'2026-12-24 00:00:00'),
  -- 13: Dampness & Seepage Treatment
  (13,19,'2026-12-24 00:00:00'),(13,20,'2026-12-24 00:00:00'),(13,24,'2026-12-24 00:00:00'),
  -- 14: Washing Machine Repair
  (14,21,'2026-12-24 00:00:00'),(14,1,'2026-12-24 00:00:00'),(14,2,'2026-12-24 00:00:00'),
  -- 15: Refrigerator & Deep Freezer Repair
  (15,22,'2026-12-24 00:00:00'),(15,21,'2026-12-24 00:00:00'),(15,1,'2026-12-24 00:00:00');

SET FOREIGN_KEY_CHECKS = 1;
