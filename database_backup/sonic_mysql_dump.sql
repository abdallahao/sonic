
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cms_cms_terms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_text` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cms_cms_terms` WRITE;
/*!40000 ALTER TABLE `cms_cms_terms` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_cms_terms` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cms_contact_us` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_no` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reply_msg` text COLLATE utf8mb4_unicode_ci,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cms_contact_us` WRITE;
/*!40000 ALTER TABLE `cms_contact_us` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_contact_us` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cms_social_media_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cms_social_media_links` WRITE;
/*!40000 ALTER TABLE `cms_social_media_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_social_media_links` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_ads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vendor_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `starting_date` date NOT NULL,
  `ended_date` date NOT NULL,
  `status` tinyint(1) NOT NULL,
  `admin_status` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `core_ads_vendor_id_fk` (`vendor_id`),
  KEY `core_ads_admin_status_fk` (`admin_status`),
  CONSTRAINT `core_ads_admin_status_fk` FOREIGN KEY (`admin_status`) REFERENCES `um_admin_status_for_vendor_activities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `core_ads_vendor_id_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_ads` WRITE;
/*!40000 ALTER TABLE `core_ads` DISABLE KEYS */;
/*!40000 ALTER TABLE `core_ads` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_countries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_countries` WRITE;
/*!40000 ALTER TABLE `core_countries` DISABLE KEYS */;
/*!40000 ALTER TABLE `core_countries` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_country_provinces` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `core_country_provinces_country_id_foreign` (`country_id`),
  CONSTRAINT `core_country_provinces_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `core_countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_country_provinces` WRITE;
/*!40000 ALTER TABLE `core_country_provinces` DISABLE KEYS */;
/*!40000 ALTER TABLE `core_country_provinces` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_currencies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbol` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `core_currencies_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_currencies` WRITE;
/*!40000 ALTER TABLE `core_currencies` DISABLE KEYS */;
INSERT INTO `core_currencies` VALUES (1,'Israeli New Shekel','ILS','₪','2026-12-21 06:42:21','2026-12-21 06:42:21',NULL);
/*!40000 ALTER TABLE `core_currencies` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `typeable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `typeable_id` bigint unsigned NOT NULL,
  `feature_type` bigint unsigned NOT NULL,
  `status` tinyint(1) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `core_features_typeable_type_typeable_id_index` (`typeable_type`,`typeable_id`),
  KEY `core_features_feature_type_fk` (`feature_type`),
  CONSTRAINT `core_features_feature_type_fk` FOREIGN KEY (`feature_type`) REFERENCES `core_types_of_features` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_features` WRITE;
/*!40000 ALTER TABLE `core_features` DISABLE KEYS */;
/*!40000 ALTER TABLE `core_features` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_types_of_features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `core_types_of_features` WRITE;
/*!40000 ALTER TABLE `core_types_of_features` DISABLE KEYS */;
/*!40000 ALTER TABLE `core_types_of_features` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `session_id` bigint unsigned NOT NULL,
  `platform` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_tokens_token_hash_unique` (`token_hash`),
  KEY `device_tokens_user_id_foreign` (`user_id`),
  KEY `device_tokens_session_id_foreign` (`session_id`),
  CONSTRAINT `device_tokens_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `personal_access_tokens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `device_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `device_tokens` WRITE;
/*!40000 ALTER TABLE `device_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_tokens` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dr_driver_orders_buffering` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dr_driver_orders_buffering_order_driver_uq` (`order_id`,`driver_id`),
  KEY `dr_driver_orders_buffering_driver_id_idx` (`driver_id`),
  CONSTRAINT `dr_driver_orders_buffering_driver_id_fk` FOREIGN KEY (`driver_id`) REFERENCES `dr_drivers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dr_driver_orders_buffering_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `dr_driver_orders_buffering` WRITE;
/*!40000 ALTER TABLE `dr_driver_orders_buffering` DISABLE KEYS */;
/*!40000 ALTER TABLE `dr_driver_orders_buffering` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dr_drivers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `location` json DEFAULT NULL,
  `driving_license_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `driving_license_ended` date NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `type_id` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `deactivated` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_online` tinyint(1) NOT NULL DEFAULT '0',
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `location_updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dr_drivers_driving_license_no_unique` (`driving_license_no`),
  UNIQUE KEY `dr_drivers_user_id_unique` (`user_id`),
  KEY `dr_drivers_type_id_foreign` (`type_id`),
  KEY `dr_drivers_status_id_foreign` (`status_id`),
  KEY `drivers_available` (`is_online`,`location_updated_at`),
  CONSTRAINT `dr_drivers_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `dr_drivers_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `dr_drivers_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `dr_drivers_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `dr_drivers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `dr_drivers` WRITE;
/*!40000 ALTER TABLE `dr_drivers` DISABLE KEYS */;
/*!40000 ALTER TABLE `dr_drivers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dr_drivers_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dr_drivers_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `dr_drivers_status` WRITE;
/*!40000 ALTER TABLE `dr_drivers_status` DISABLE KEYS */;
INSERT INTO `dr_drivers_status` VALUES (1,'active','Active','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'inactive','Inactive','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'suspended','Suspended','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `dr_drivers_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dr_drivers_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dr_drivers_types_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `dr_drivers_types` WRITE;
/*!40000 ALTER TABLE `dr_drivers_types` DISABLE KEYS */;
INSERT INTO `dr_drivers_types` VALUES (1,'car','Car','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'motorcycle','Motorcycle','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'bicycle','Bicycle','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `dr_drivers_types` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `blurhash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_model_type_model_id_index` (`model_type`,`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `media` WRITE;
/*!40000 ALTER TABLE `media` DISABLE KEYS */;
/*!40000 ALTER TABLE `media` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_core_tables',1),(5,'2026_01_01_000002_create_um_users_tables',1),(6,'2026_01_01_000003_create_otp_tables',1),(7,'2026_01_01_000004_create_permission_tables',1),(8,'2026_01_01_000005_create_vendor_tables',1),(9,'2026_01_01_000006_create_driver_tables',1),(10,'2026_01_01_000007_create_category_tables',1),(11,'2026_01_01_000008_create_product_tables',1),(12,'2026_01_01_000009_create_attribute_tables',1),(13,'2026_01_01_000010_create_variation_tables',1),(14,'2026_01_01_000011_create_user_preference_tables',1),(15,'2026_01_01_000012_create_cart_tables',1),(16,'2026_01_01_000013_create_order_tables',1),(17,'2026_01_01_000014_create_delivery_tables',1),(18,'2026_01_01_000015_create_promotion_tables',1),(19,'2026_01_01_000016_create_transaction_tables',1),(20,'2026_01_01_000017_create_feedback_tables',1),(21,'2026_01_01_000018_create_content_tables',1),(22,'2026_01_01_000019_create_personal_access_tokens_table',1),(23,'2026_12_20_000001_add_pending_payment_guard',1),(24,'2026_12_20_000002_add_order_expiry_and_cancellation',1),(25,'2026_12_20_000003_add_coupon_limits',1),(26,'2026_12_20_000004_add_driver_presence_and_offer_expiry',1),(27,'2026_12_20_000005_add_normalized_mobile',1),(28,'2026_12_20_000006_create_device_tokens',1),(29,'2026_12_20_000007_add_media_blurhash',1),(30,'2026_12_21_000001_add_vendor_prefix_and_primary_branch',1),(31,'2026_12_22_000001_store_categories',1),(32,'2026_12_22_000002_vendor_staff_drafts',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint unsigned NOT NULL,
  `variation_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_cart_items_cart_variation_uq` (`cart_id`,`variation_id`),
  KEY `pm_cart_items_variation_id_idx` (`variation_id`),
  CONSTRAINT `pm_cart_items_cart_id_fk` FOREIGN KEY (`cart_id`) REFERENCES `pm_carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pm_cart_items_variation_id_fk` FOREIGN KEY (`variation_id`) REFERENCES `pm_product_variations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_cart_items` WRITE;
/*!40000 ALTER TABLE `pm_cart_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_cart_items` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `buyer_id` bigint unsigned NOT NULL,
  `vendor_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_carts_buyer_id_uq` (`buyer_id`),
  KEY `pm_carts_vendor_id_idx` (`vendor_id`),
  CONSTRAINT `pm_carts_buyer_id_fk` FOREIGN KEY (`buyer_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pm_carts_vendor_id_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_carts` WRITE;
/*!40000 ALTER TABLE `pm_carts` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_carts` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `parent_id` bigint unsigned DEFAULT NULL,
  `vendor_type` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `vendor_id` bigint unsigned DEFAULT NULL,
  `requests_public` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `pm_categories_parent_id_foreign` (`parent_id`),
  KEY `pm_categories_vendor_type_foreign` (`vendor_type`),
  KEY `pm_categories_status_id_foreign` (`status_id`),
  KEY `pm_categories_vendor_id_foreign` (`vendor_id`),
  CONSTRAINT `pm_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `pm_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pm_categories_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `pm_categories_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_categories_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`),
  CONSTRAINT `pm_categories_vendor_type_foreign` FOREIGN KEY (`vendor_type`) REFERENCES `vn_types_of_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_categories` WRITE;
/*!40000 ALTER TABLE `pm_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_categories` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_categories_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_categories_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_categories_status` WRITE;
/*!40000 ALTER TABLE `pm_categories_status` DISABLE KEYS */;
INSERT INTO `pm_categories_status` VALUES (1,'active','Active','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'inactive','Inactive','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `pm_categories_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_driver_order_state` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `time` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_driver_order_state_order_id_fk` (`order_id`),
  KEY `pm_driver_order_state_driver_id_fk` (`driver_id`),
  KEY `pm_driver_order_state_status_id_fk` (`status_id`),
  CONSTRAINT `pm_driver_order_state_driver_id_fk` FOREIGN KEY (`driver_id`) REFERENCES `dr_drivers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_driver_order_state_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_driver_order_state_status_id_fk` FOREIGN KEY (`status_id`) REFERENCES `pm_order_status` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_driver_order_state` WRITE;
/*!40000 ALTER TABLE `pm_driver_order_state` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_driver_order_state` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_order_details` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `variation_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_order_details_order_id_fk` (`order_id`),
  KEY `pm_order_details_product_id_fk` (`product_id`),
  KEY `pm_order_details_variation_id_fk` (`variation_id`),
  CONSTRAINT `pm_order_details_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_order_details_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_order_details_variation_id_fk` FOREIGN KEY (`variation_id`) REFERENCES `pm_product_variations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_order_details` WRITE;
/*!40000 ALTER TABLE `pm_order_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_order_details` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_order_state` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned DEFAULT NULL,
  `vendor_id` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_order_state_order_id_fk` (`order_id`),
  KEY `pm_order_state_driver_id_fk` (`driver_id`),
  KEY `pm_order_state_vendor_id_fk` (`vendor_id`),
  KEY `pm_order_state_status_id_fk` (`status_id`),
  KEY `pm_order_state_created_by_fk` (`created_by`),
  CONSTRAINT `pm_order_state_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `um_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pm_order_state_driver_id_fk` FOREIGN KEY (`driver_id`) REFERENCES `dr_drivers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pm_order_state_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_order_state_status_id_fk` FOREIGN KEY (`status_id`) REFERENCES `pm_order_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_order_state_vendor_id_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_order_state` WRITE;
/*!40000 ALTER TABLE `pm_order_state` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_order_state` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_order_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_order_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_order_status` WRITE;
/*!40000 ALTER TABLE `pm_order_status` DISABLE KEYS */;
INSERT INTO `pm_order_status` VALUES (1,'pending_payment','Pending Payment','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'paid','Paid','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'confirmed','Confirmed','2026-12-21 06:42:21','2026-12-21 06:42:21'),(4,'preparing','Preparing','2026-12-21 06:42:21','2026-12-21 06:42:21'),(5,'ready','Ready','2026-12-21 06:42:21','2026-12-21 06:42:21'),(6,'assigned','Assigned','2026-12-21 06:42:21','2026-12-21 06:42:21'),(7,'picked_up','Picked Up','2026-12-21 06:42:21','2026-12-21 06:42:21'),(8,'on_the_way','On The Way','2026-12-21 06:42:21','2026-12-21 06:42:21'),(9,'delivered','Delivered','2026-12-21 06:42:21','2026-12-21 06:42:21'),(10,'cancelled','Cancelled','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `pm_order_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `buyer_id` bigint unsigned NOT NULL,
  `seller_id` bigint unsigned NOT NULL,
  `driver_id` bigint unsigned DEFAULT NULL,
  `address_book_id` bigint unsigned NOT NULL,
  `location` json NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `delivery_fee` decimal(12,2) NOT NULL,
  `after_discount` decimal(12,2) NOT NULL,
  `last_status` bigint unsigned NOT NULL,
  `checkout_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotency_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_driver_reach_time` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dispatch_due_at` timestamp NULL DEFAULT NULL,
  `dispatch_attempts` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_orders_buyer_idempotency_uq` (`buyer_id`,`idempotency_key`),
  KEY `pm_orders_seller_id_fk` (`seller_id`),
  KEY `pm_orders_driver_id_fk` (`driver_id`),
  KEY `pm_orders_address_book_id_fk` (`address_book_id`),
  KEY `pm_orders_last_status_fk` (`last_status`),
  KEY `pm_orders_due` (`checkout_status`,`expires_at`),
  KEY `pm_orders_dispatch_due_at_index` (`dispatch_due_at`),
  CONSTRAINT `pm_orders_address_book_id_fk` FOREIGN KEY (`address_book_id`) REFERENCES `um_address_books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_orders_buyer_id_fk` FOREIGN KEY (`buyer_id`) REFERENCES `um_users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_orders_driver_id_fk` FOREIGN KEY (`driver_id`) REFERENCES `dr_drivers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_orders_last_status_fk` FOREIGN KEY (`last_status`) REFERENCES `pm_order_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_orders_seller_id_fk` FOREIGN KEY (`seller_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_orders` WRITE;
/*!40000 ALTER TABLE `pm_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_orders` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_reference` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency_id` bigint unsigned NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pending_order_id` bigint unsigned GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'pending') then `order_id` end)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_payments_transaction_reference_unique` (`transaction_reference`),
  UNIQUE KEY `pm_payments_one_pending` (`pending_order_id`),
  KEY `pm_payments_order_id_idx` (`order_id`),
  KEY `pm_payments_currency_id_idx` (`currency_id`),
  CONSTRAINT `pm_payments_currency_id_fk` FOREIGN KEY (`currency_id`) REFERENCES `core_currencies` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_payments_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_payments` WRITE;
/*!40000 ALTER TABLE `pm_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_payments` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_product_attribute_type_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attribute_type_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_attr_vals_type_name_uq` (`attribute_type_id`,`name`),
  CONSTRAINT `pm_attr_vals_type_fk` FOREIGN KEY (`attribute_type_id`) REFERENCES `pm_product_attribute_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_product_attribute_type_values` WRITE;
/*!40000 ALTER TABLE `pm_product_attribute_type_values` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_product_attribute_type_values` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_product_attribute_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_attr_types_name_uq` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_product_attribute_types` WRITE;
/*!40000 ALTER TABLE `pm_product_attribute_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_product_attribute_types` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_product_category_attribute_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `attribute_type_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_cat_attr_types_cat_type_uq` (`category_id`,`attribute_type_id`),
  KEY `pm_cat_attr_types_type_idx` (`attribute_type_id`),
  CONSTRAINT `pm_cat_attr_types_cat_fk` FOREIGN KEY (`category_id`) REFERENCES `pm_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pm_cat_attr_types_type_fk` FOREIGN KEY (`attribute_type_id`) REFERENCES `pm_product_attribute_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_product_category_attribute_types` WRITE;
/*!40000 ALTER TABLE `pm_product_category_attribute_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_product_category_attribute_types` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_product_variation_attributes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `variation_id` bigint unsigned NOT NULL,
  `type_id` bigint unsigned NOT NULL,
  `value_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_var_attrs_var_type_uq` (`variation_id`,`type_id`),
  KEY `pm_var_attrs_type_idx` (`type_id`),
  KEY `pm_var_attrs_value_idx` (`value_id`),
  CONSTRAINT `pm_var_attrs_type_fk` FOREIGN KEY (`type_id`) REFERENCES `pm_product_attribute_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_var_attrs_value_fk` FOREIGN KEY (`value_id`) REFERENCES `pm_product_attribute_type_values` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_var_attrs_var_fk` FOREIGN KEY (`variation_id`) REFERENCES `pm_product_variations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_product_variation_attributes` WRITE;
/*!40000 ALTER TABLE `pm_product_variation_attributes` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_product_variation_attributes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_product_variations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `price` decimal(12,2) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pm_prod_vars_product_fk` (`product_id`),
  CONSTRAINT `pm_prod_vars_product_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_product_variations` WRITE;
/*!40000 ALTER TABLE `pm_product_variations` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_product_variations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `vendor_id` bigint unsigned NOT NULL,
  `currency_id` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `admin_status` bigint unsigned NOT NULL,
  `percentage_of_rating` decimal(5,2) NOT NULL DEFAULT '0.00',
  `number_of_raters` int unsigned NOT NULL DEFAULT '0',
  `deactivated` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_products_product_code_unique` (`product_code`),
  KEY `pm_products_category_id_foreign` (`category_id`),
  KEY `pm_products_vendor_id_foreign` (`vendor_id`),
  KEY `pm_products_currency_id_foreign` (`currency_id`),
  KEY `pm_products_status_id_foreign` (`status_id`),
  KEY `pm_products_admin_status_foreign` (`admin_status`),
  CONSTRAINT `pm_products_admin_status_foreign` FOREIGN KEY (`admin_status`) REFERENCES `um_admin_status_for_vendor_activities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `pm_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_products_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `core_currencies` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_products_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `pm_products_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pm_products_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_products` WRITE;
/*!40000 ALTER TABLE `pm_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `pm_products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pm_products_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pm_products_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pm_products_status` WRITE;
/*!40000 ALTER TABLE `pm_products_status` DISABLE KEYS */;
INSERT INTO `pm_products_status` VALUES (1,'active','Active','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'inactive','Inactive','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `pm_products_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_address_books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `um_address_books_user_id_fk` (`user_id`),
  CONSTRAINT `um_address_books_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_address_books` WRITE;
/*!40000 ALTER TABLE `um_address_books` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_address_books` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_admin_status_for_vendor_activities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_admin_status_for_vendor_activities_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_admin_status_for_vendor_activities` WRITE;
/*!40000 ALTER TABLE `um_admin_status_for_vendor_activities` DISABLE KEYS */;
INSERT INTO `um_admin_status_for_vendor_activities` VALUES (1,'pending','Pending','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'approved','Approved','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'rejected','Rejected','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `um_admin_status_for_vendor_activities` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_favorites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_favorites_user_product_uq` (`user_id`,`product_id`),
  KEY `um_favorites_product_id_idx` (`product_id`),
  CONSTRAINT `um_favorites_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `um_favorites_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_favorites` WRITE;
/*!40000 ALTER TABLE `um_favorites` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_favorites` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `um_model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `um_permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_model_has_permissions` WRITE;
/*!40000 ALTER TABLE `um_model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `um_model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `um_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_model_has_roles` WRITE;
/*!40000 ALTER TABLE `um_model_has_roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_otps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `mobile_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `um_otps_user_id_foreign` (`user_id`),
  CONSTRAINT `um_otps_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_otps` WRITE;
/*!40000 ALTER TABLE `um_otps` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_otps` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_permission_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name_ar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `order_no` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `um_permission_groups_parent_id_foreign` (`parent_id`),
  CONSTRAINT `um_permission_groups_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `um_permission_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_permission_groups` WRITE;
/*!40000 ALTER TABLE `um_permission_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_permission_groups` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint unsigned DEFAULT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_permissions_name_guard_name_unique` (`name`,`guard_name`),
  KEY `um_permissions_group_id_foreign` (`group_id`),
  CONSTRAINT `um_permissions_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `um_permission_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_permissions` WRITE;
/*!40000 ALTER TABLE `um_permissions` DISABLE KEYS */;
INSERT INTO `um_permissions` VALUES (1,NULL,NULL,'admin.access','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(2,NULL,NULL,'vendor.access','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(3,NULL,NULL,'user.access','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(4,NULL,NULL,'driver.access','web','2026-12-21 06:42:22','2026-12-21 06:42:22');
/*!40000 ALTER TABLE `um_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_ratings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `rateable_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rateable_id` bigint unsigned DEFAULT NULL,
  `rating` enum('1','2','3','4','5') COLLATE utf8mb4_unicode_ci NOT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_ratings_user_order_product_uq` (`user_id`,`order_id`,`product_id`),
  KEY `um_ratings_rateable_type_rateable_id_index` (`rateable_type`,`rateable_id`),
  KEY `um_ratings_order_id_idx` (`order_id`),
  KEY `um_ratings_product_id_idx` (`product_id`),
  CONSTRAINT `um_ratings_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_ratings_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_ratings_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_ratings` WRITE;
/*!40000 ALTER TABLE `um_ratings` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_ratings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_reasons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reasonable_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reasonable_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `um_reasons_reasonable_type_reasonable_id_index` (`reasonable_type`,`reasonable_id`),
  KEY `um_reasons_order_id_idx` (`order_id`),
  CONSTRAINT `um_reasons_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_reasons` WRITE;
/*!40000 ALTER TABLE `um_reasons` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_reasons` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `um_role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `um_role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `um_permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `um_role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `um_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_role_has_permissions` WRITE;
/*!40000 ALTER TABLE `um_role_has_permissions` DISABLE KEYS */;
INSERT INTO `um_role_has_permissions` VALUES (1,2),(2,3),(3,4),(4,5);
/*!40000 ALTER TABLE `um_role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint unsigned DEFAULT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_roles_name_guard_name_unique` (`name`,`guard_name`),
  KEY `um_roles_group_id_foreign` (`group_id`),
  CONSTRAINT `um_roles_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `um_permission_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_roles` WRITE;
/*!40000 ALTER TABLE `um_roles` DISABLE KEYS */;
INSERT INTO `um_roles` VALUES (1,NULL,NULL,'VendorStaff','web','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,NULL,NULL,'Admin','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(3,NULL,NULL,'Vendor','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(4,NULL,NULL,'User','web','2026-12-21 06:42:22','2026-12-21 06:42:22'),(5,NULL,NULL,'Driver','web','2026-12-21 06:42:22','2026-12-21 06:42:22');
/*!40000 ALTER TABLE `um_roles` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_sms_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `mobile_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `um_sms_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `um_sms_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_sms_logs` WRITE;
/*!40000 ALTER TABLE `um_sms_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_sms_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_user_coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `coupon_id` bigint unsigned NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_user_coupons_order_id_uq` (`order_id`),
  KEY `um_user_coupons_user_id_idx` (`user_id`),
  KEY `um_user_coupons_coupon_id_idx` (`coupon_id`),
  KEY `coupon_per_buyer` (`coupon_id`,`user_id`),
  CONSTRAINT `um_user_coupons_coupon_id_fk` FOREIGN KEY (`coupon_id`) REFERENCES `vn_coupons` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_user_coupons_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_user_coupons_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_user_coupons` WRITE;
/*!40000 ALTER TABLE `um_user_coupons` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_user_coupons` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_user_offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `offer_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_user_offers_order_offer_product_uq` (`order_id`,`offer_id`,`product_id`),
  KEY `um_user_offers_user_id_idx` (`user_id`),
  KEY `um_user_offers_offer_id_idx` (`offer_id`),
  KEY `um_user_offers_product_id_idx` (`product_id`),
  CONSTRAINT `um_user_offers_offer_id_fk` FOREIGN KEY (`offer_id`) REFERENCES `vn_offers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_user_offers_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `pm_orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_user_offers_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `um_user_offers_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_user_offers` WRITE;
/*!40000 ALTER TABLE `um_user_offers` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_user_offers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `national_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province_id` bigint unsigned DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_id` bigint unsigned DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating_average` decimal(5,2) NOT NULL DEFAULT '0.00',
  `rating_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `mobile_normalized` varchar(21) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when ((length(`mobile_no`) = 10) and (substr(`mobile_no`,1,3) in (_utf8mb4'059',_utf8mb4'056'))) then concat(_utf8mb4'+970',substr(`mobile_no`,2)) when (substr(`mobile_no`,1,1) in (_utf8mb4'+',_utf8mb4'0')) then `mobile_no` else concat(_utf8mb4'+',`mobile_no`) end)) VIRTUAL,
  `staff_vendor_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_users_mobile_no_unique` (`mobile_no`),
  UNIQUE KEY `um_users_email_unique` (`email`),
  UNIQUE KEY `um_users_mobile_normalized_unique` (`mobile_normalized`),
  KEY `um_users_province_id_foreign` (`province_id`),
  KEY `um_users_status_id_foreign` (`status_id`),
  KEY `um_users_staff_vendor_id_foreign` (`staff_vendor_id`),
  CONSTRAINT `um_users_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `core_country_provinces` (`id`) ON DELETE SET NULL,
  CONSTRAINT `um_users_staff_vendor_id_foreign` FOREIGN KEY (`staff_vendor_id`) REFERENCES `vn_vendors` (`id`),
  CONSTRAINT `um_users_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `um_users_status` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_users` WRITE;
/*!40000 ALTER TABLE `um_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `um_users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `um_users_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `um_users_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `um_users_status` WRITE;
/*!40000 ALTER TABLE `um_users_status` DISABLE KEYS */;
INSERT INTO `um_users_status` VALUES (1,'active','Active','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'inactive','Inactive','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'suspended','Suspended','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `um_users_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vendor_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vendor_id` bigint unsigned NOT NULL,
  `author_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `kind` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stage` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'vendor',
  `payload` json NOT NULL,
  `version` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendor_drafts_author_id_foreign` (`author_id`),
  KEY `vendor_drafts_product_id_foreign` (`product_id`),
  KEY `vendor_drafts_vendor_id_stage_index` (`vendor_id`,`stage`),
  KEY `vendor_drafts_stage_id_index` (`stage`,`id`),
  CONSTRAINT `vendor_drafts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `um_users` (`id`),
  CONSTRAINT `vendor_drafts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`),
  CONSTRAINT `vendor_drafts_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vendor_drafts` WRITE;
/*!40000 ALTER TABLE `vendor_drafts` DISABLE KEYS */;
/*!40000 ALTER TABLE `vendor_drafts` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `vendor_id` bigint unsigned NOT NULL,
  `status` tinyint(1) NOT NULL,
  `admin_status` bigint unsigned NOT NULL,
  `amount` int unsigned NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `minimum_total` decimal(12,2) NOT NULL,
  `starting_date` date NOT NULL,
  `ended_date` date NOT NULL,
  `type_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `max_uses_per_user` int unsigned DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_coupons_code_unique` (`code`),
  KEY `vn_coupons_vendor_id_fk` (`vendor_id`),
  KEY `vn_coupons_admin_status_fk` (`admin_status`),
  KEY `vn_coupons_type_id_fk` (`type_id`),
  CONSTRAINT `vn_coupons_admin_status_fk` FOREIGN KEY (`admin_status`) REFERENCES `um_admin_status_for_vendor_activities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_coupons_type_id_fk` FOREIGN KEY (`type_id`) REFERENCES `vn_coupons_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_coupons_vendor_id_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_coupons` WRITE;
/*!40000 ALTER TABLE `vn_coupons` DISABLE KEYS */;
/*!40000 ALTER TABLE `vn_coupons` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_coupons_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_coupons_types_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_coupons_types` WRITE;
/*!40000 ALTER TABLE `vn_coupons_types` DISABLE KEYS */;
INSERT INTO `vn_coupons_types` VALUES (1,'percentage','Percentage','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'free_shipping','Free Shipping','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `vn_coupons_types` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `vendor_id` bigint unsigned NOT NULL,
  `status` tinyint(1) NOT NULL,
  `admin_status` bigint unsigned NOT NULL,
  `amount` int unsigned NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `minimum_total` decimal(12,2) NOT NULL,
  `starting_date` date NOT NULL,
  `ended_date` date NOT NULL,
  `type_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_offers_code_unique` (`code`),
  KEY `vn_offers_vendor_id_fk` (`vendor_id`),
  KEY `vn_offers_admin_status_fk` (`admin_status`),
  KEY `vn_offers_type_id_fk` (`type_id`),
  CONSTRAINT `vn_offers_admin_status_fk` FOREIGN KEY (`admin_status`) REFERENCES `um_admin_status_for_vendor_activities` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_offers_type_id_fk` FOREIGN KEY (`type_id`) REFERENCES `vn_coupons_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_offers_vendor_id_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vn_vendors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_offers` WRITE;
/*!40000 ALTER TABLE `vn_offers` DISABLE KEYS */;
/*!40000 ALTER TABLE `vn_offers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_offers_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `offer_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_offers_products_offer_product_uq` (`offer_id`,`product_id`),
  KEY `vn_offers_products_product_id_idx` (`product_id`),
  CONSTRAINT `vn_offers_products_offer_id_fk` FOREIGN KEY (`offer_id`) REFERENCES `vn_offers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vn_offers_products_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `pm_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_offers_products` WRITE;
/*!40000 ALTER TABLE `vn_offers_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `vn_offers_products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_types_of_vendors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_types_of_vendors_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_types_of_vendors` WRITE;
/*!40000 ALTER TABLE `vn_types_of_vendors` DISABLE KEYS */;
INSERT INTO `vn_types_of_vendors` VALUES (1,'restaurant','Restaurant',1,'2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'grocery','Grocery',1,'2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'pharmacy','Pharmacy',1,'2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `vn_types_of_vendors` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_vendors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_code_prefix` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` json NOT NULL,
  `maximum_distance` decimal(8,2) NOT NULL,
  `starting_time` time NOT NULL,
  `closing_time` time NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` bigint unsigned NOT NULL,
  `type_id` bigint unsigned NOT NULL,
  `status_id` bigint unsigned NOT NULL,
  `deactivated` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_vendors_product_code_prefix_unique` (`product_code_prefix`),
  KEY `vn_vendors_parent_id_foreign` (`parent_id`),
  KEY `vn_vendors_user_id_foreign` (`user_id`),
  KEY `vn_vendors_type_id_foreign` (`type_id`),
  KEY `vn_vendors_status_id_foreign` (`status_id`),
  CONSTRAINT `vn_vendors_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `vn_vendors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vn_vendors_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `vn_vendors_status` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_vendors_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `vn_types_of_vendors` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `vn_vendors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `um_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_vendors` WRITE;
/*!40000 ALTER TABLE `vn_vendors` DISABLE KEYS */;
/*!40000 ALTER TABLE `vn_vendors` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vn_vendors_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vn_vendors_status_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vn_vendors_status` WRITE;
/*!40000 ALTER TABLE `vn_vendors_status` DISABLE KEYS */;
INSERT INTO `vn_vendors_status` VALUES (1,'active','Active','2026-12-21 06:42:21','2026-12-21 06:42:21'),(2,'inactive','Inactive','2026-12-21 06:42:21','2026-12-21 06:42:21'),(3,'pending','Pending','2026-12-21 06:42:21','2026-12-21 06:42:21');
/*!40000 ALTER TABLE `vn_vendors_status` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

