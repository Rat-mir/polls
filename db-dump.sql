-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: admin_polls
-- ------------------------------------------------------
-- Server version	8.0.45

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
-- Table structure for table `answer_choices`
--

DROP TABLE IF EXISTS `answer_choices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `answer_choices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `answer_id` bigint unsigned NOT NULL,
  `option_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `answer_choices_answer_id_option_id_unique` (`answer_id`,`option_id`),
  KEY `answer_choices_option_id_foreign` (`option_id`),
  CONSTRAINT `answer_choices_answer_id_foreign` FOREIGN KEY (`answer_id`) REFERENCES `answers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `answer_choices_option_id_foreign` FOREIGN KEY (`option_id`) REFERENCES `options` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `answer_choices`
--

LOCK TABLES `answer_choices` WRITE;
/*!40000 ALTER TABLE `answer_choices` DISABLE KEYS */;
/*!40000 ALTER TABLE `answer_choices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `answers`
--

DROP TABLE IF EXISTS `answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `snapshot` json NOT NULL,
  `answered` tinyint(1) NOT NULL DEFAULT '0',
  `text_value` text COLLATE utf8mb4_unicode_ci,
  `scale_value` tinyint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `answers_response_id_question_id_unique` (`response_id`,`question_id`),
  KEY `answers_question_id_scale_value_index` (`question_id`,`scale_value`),
  CONSTRAINT `answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `answers_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `answers`
--

LOCK TABLES `answers` WRITE;
/*!40000 ALTER TABLE `answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_tokens`
--

LOCK TABLES `api_tokens` WRITE;
/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `old_values` json NOT NULL,
  `new_values` json NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_entity_entity_id_index` (`entity`,`entity_id`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_normalized_title_unique` (`normalized_title`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Образование','образование','2026-12-17 06:01:23','2026-12-17 06:01:23'),(2,'IT и технологии','it и технологии','2026-12-17 06:01:23','2026-12-17 06:01:23'),(3,'Студенческая жизнь','студенческая жизнь','2026-12-17 06:01:23','2026-12-17 06:01:23'),(4,'Спорт и здоровье','спорт и здоровье','2026-12-17 06:01:23','2026-12-17 06:01:23'),(5,'Питание','питание','2026-12-17 06:01:23','2026-12-17 06:01:23'),(6,'Культура и досуг','культура и досуг','2026-12-17 06:01:23','2026-12-17 06:01:23'),(7,'Карьера и трудоустройство','карьера и трудоустройство','2026-12-17 06:01:23','2026-12-17 06:01:23');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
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

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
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

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `link_visits`
--

DROP TABLE IF EXISTS `link_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `link_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `short_link_id` bigint unsigned NOT NULL,
  `browser_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_counted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `link_visits_short_link_id_browser_hash_unique` (`short_link_id`,`browser_hash`),
  CONSTRAINT `link_visits_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `link_visits`
--

LOCK TABLES `link_visits` WRITE;
/*!40000 ALTER TABLE `link_visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `link_visits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_17_000001_create_poll_system',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `options`
--

DROP TABLE IF EXISTS `options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` tinyint unsigned NOT NULL,
  `quota` int unsigned DEFAULT NULL,
  `used` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `options_question_id_normalized_text_unique` (`question_id`,`normalized_text`),
  CONSTRAINT `options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `options`
--

LOCK TABLES `options` WRITE;
/*!40000 ALTER TABLE `options` DISABLE KEYS */;
INSERT INTO `options` VALUES (1,2,'Слишком простые','слишком простые',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(2,2,'Оптимальные','оптимальные',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(3,2,'Сложные, но выполнимые','сложные, но выполнимые',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(4,2,'Слишком сложные','слишком сложные',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(5,3,'Маршрутизация и контроллеры','маршрутизация и контроллеры',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(6,3,'Eloquent ORM','eloquent orm',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(7,3,'Миграции и сидеры','миграции и сидеры',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(8,3,'Валидация и Form Request','валидация и form request',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(9,3,'Аутентификация и авторизация','аутентификация и авторизация',5,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(10,3,'Тестирование','тестирование',6,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(11,4,'Меньше 2 часов','меньше 2 часов',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(12,4,'2–4 часа','2–4 часа',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(13,4,'5–8 часов','5–8 часов',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(14,4,'Больше 8 часов','больше 8 часов',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(15,6,'PHP','php',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(16,6,'Python','python',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(17,6,'JavaScript / TypeScript','javascript / typescript',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(18,6,'C# / .NET','c# / .net',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(19,6,'Java / Kotlin','java / kotlin',5,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(20,6,'C / C++','c / c++',6,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(21,7,'VS Code','vs code',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(22,7,'PhpStorm','phpstorm',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(23,7,'Visual Studio','visual studio',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(24,7,'IntelliJ IDEA','intellij idea',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(25,7,'Vim / Neovim','vim / neovim',5,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(26,7,'Sublime Text','sublime text',6,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(27,8,'Да, постоянно','да, постоянно',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(28,8,'Иногда','иногда',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(29,8,'Пробовал(а), но отказался(-ась)','пробовал(а), но отказался(-ась)',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(30,8,'Нет, никогда','нет, никогда',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(31,9,'Генерация кода','генерация кода',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(32,9,'Поиск ошибок','поиск ошибок',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(33,9,'Объяснение чужого кода','объяснение чужого кода',3,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(34,9,'Написание тестов','написание тестов',4,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(35,9,'Документация и комментарии','документация и комментарии',5,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(36,11,'MySQL / MariaDB','mysql / mariadb',1,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(37,11,'PostgreSQL','postgresql',2,NULL,0,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(38,11,'SQLite','sqlite',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(39,11,'MS SQL Server','ms sql server',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(40,11,'MongoDB','mongodb',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(41,12,'1','1',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(42,12,'2','2',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(43,12,'3','3',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(44,12,'4 и более','4 и более',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(45,15,'Кухни','кухни',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(46,15,'Душевые','душевые',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(47,15,'Интернет','интернет',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(48,15,'Прачечная','прачечная',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(49,15,'Учебные комнаты','учебные комнаты',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(50,15,'Охрана и пропускной режим','охрана и пропускной режим',6,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(51,17,'Каждый день','каждый день',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(52,17,'2–3 раза в неделю','2–3 раза в неделю',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(53,17,'Раз в неделю','раз в неделю',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(54,17,'Реже раза в неделю','реже раза в неделю',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(55,17,'Не занимаюсь','не занимаюсь',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(56,18,'Футбол','футбол',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(57,18,'Волейбол','волейбол',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(58,18,'Баскетбол','баскетбол',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(59,18,'Плавание','плавание',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(60,18,'Настольный теннис','настольный теннис',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(61,18,'Киберспорт','киберспорт',6,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(62,19,'Меньше 5','меньше 5',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(63,19,'5–6','5–6',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(64,19,'7–8','7–8',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(65,19,'Больше 8','больше 8',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(66,21,'Каждый учебный день','каждый учебный день',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(67,21,'Несколько раз в неделю','несколько раз в неделю',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(68,21,'Редко','редко',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(69,21,'Никогда','никогда',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(70,24,'Вегетарианские блюда','вегетарианские блюда',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(71,24,'Бизнес-ланчи','бизнес-ланчи',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(72,24,'Выпечку и десерты','выпечку и десерты',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(73,24,'Кофе «с собой»','кофе «с собой»',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(74,24,'Полезные перекусы','полезные перекусы',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(75,26,'Хакатон','хакатон',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(76,26,'Квиз','квиз',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(77,26,'Концерт «Студенческая весна»','концерт «студенческая весна»',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(78,26,'Кинопоказ','кинопоказ',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(79,26,'Турнир по настольным играм','турнир по настольным играм',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(80,26,'Экскурсия на IT-предприятие','экскурсия на it-предприятие',6,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(81,27,'Будни, после пар','будни, после пар',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(82,27,'Суббота, днём','суббота, днём',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(83,27,'Воскресенье, днём','воскресенье, днём',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(84,28,'Да','да',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(85,28,'Нет','нет',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(86,30,'Да, по специальности','да, по специальности',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(87,30,'Да, не по специальности','да, не по специальности',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(88,30,'Нет, но ищу работу','нет, но ищу работу',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(89,30,'Нет и не ищу','нет и не ищу',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(90,31,'Backend-разработка','backend-разработка',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(91,31,'Frontend-разработка','frontend-разработка',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(92,31,'Мобильная разработка','мобильная разработка',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(93,31,'Тестирование (QA)','тестирование (qa)',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(94,31,'DevOps','devops',5,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(95,31,'Анализ данных','анализ данных',6,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(96,32,'До 300 000 ₸','до 300 000 ₸',1,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(97,32,'300 000 – 500 000 ₸','300 000 – 500 000 ₸',2,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(98,32,'500 000 – 800 000 ₸','500 000 – 800 000 ₸',3,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(99,32,'Больше 800 000 ₸','больше 800 000 ₸',4,NULL,0,'2026-12-17 06:01:24','2026-12-17 06:01:24');
/*!40000 ALTER TABLE `options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `poll_forms`
--

DROP TABLE IF EXISTS `poll_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `poll_forms` (
  `token` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `browser_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_at` datetime NOT NULL,
  `definition` json NOT NULL,
  `consumed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`token`),
  KEY `poll_forms_short_link_id_browser_hash_index` (`short_link_id`,`browser_hash`),
  CONSTRAINT `poll_forms_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `poll_forms`
--

LOCK TABLES `poll_forms` WRITE;
/*!40000 ALTER TABLE `poll_forms` DISABLE KEYS */;
/*!40000 ALTER TABLE `poll_forms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `polls`
--

DROP TABLE IF EXISTS `polls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','published','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_category_id_foreign` (`category_id`),
  KEY `polls_deleted_at_created_at_index` (`deleted_at`,`created_at`),
  KEY `polls_title_index` (`title`),
  KEY `polls_status_index` (`status`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,1,'Оценка курса «Основы backend-разработки»','Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.','published',NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23',NULL),(2,2,'Языки программирования и инструменты студентов','Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.','published','2026-09-01 00:00:00',NULL,'2026-12-17 06:01:23','2026-12-17 06:01:24',NULL),(3,3,'Условия проживания в общежитии','Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.','published','2026-11-01 06:00:00','2027-01-31 18:00:00','2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(4,4,'Физическая активность студентов','Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.','published',NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(5,5,'Качество питания в столовой','Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.','closed','2026-03-01 05:00:00','2026-06-30 18:00:00','2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(6,6,'Мероприятия на весенний семестр','Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.','published','2027-02-01 04:00:00','2027-02-28 18:00:00','2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(7,7,'Планы после выпуска','Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.','draft',NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL);
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` enum('single','multiple','scale','text') COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `required` tinyint(1) NOT NULL DEFAULT '1',
  `position` int unsigned NOT NULL,
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `questions_poll_id_position_unique` (`poll_id`,`position`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'scale','Насколько в целом вы довольны курсом?',1,1,NULL,NULL,10,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(2,1,'single','Как вы оцениваете сложность практических заданий?',1,2,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(3,1,'multiple','Какие темы курса оказались для вас наиболее полезными?',1,3,1,3,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(4,1,'single','Сколько часов в неделю вы тратите на самостоятельную работу по курсу?',1,4,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(5,1,'text','Что бы вы изменили в курсе?',0,5,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(6,2,'single','Какой язык программирования вы считаете для себя основным?',1,1,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(7,2,'multiple','Какими редакторами кода и IDE вы пользуетесь?',1,2,1,4,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(8,2,'single','Пользуетесь ли вы ИИ-ассистентами при написании кода?',1,3,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(9,2,'multiple','Для каких задач вы применяете ИИ-ассистентов?',0,4,1,5,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(10,2,'scale','Насколько уверенно вы работаете с Git?',1,5,NULL,NULL,5,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(11,2,'single','Какую СУБД вы используете чаще всего?',1,6,NULL,NULL,NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23'),(12,3,'single','Сколько человек проживает в вашей комнате?',1,1,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(13,3,'scale','Оцените чистоту мест общего пользования',1,2,NULL,NULL,5,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(14,3,'scale','Оцените качество Wi-Fi в общежитии',1,3,NULL,NULL,5,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(15,3,'multiple','Что нужно улучшить в первую очередь?',1,4,1,2,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(16,3,'text','Опишите проблему, с которой вы столкнулись (если есть)',0,5,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(17,4,'single','Как часто вы занимаетесь спортом?',1,1,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(18,4,'multiple','Какие секции вы хотели бы посещать?',1,2,1,3,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(19,4,'single','Сколько часов вы обычно спите в будние дни?',1,3,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(20,4,'scale','Оцените своё самочувствие во время сессии',0,4,NULL,NULL,10,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(21,5,'single','Как часто вы обедаете в столовой университета?',1,1,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(22,5,'scale','Оцените вкус блюд',1,2,NULL,NULL,5,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(23,5,'scale','Оцените соотношение цены и качества',1,3,NULL,NULL,5,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(24,5,'multiple','Что бы вы хотели видеть в меню?',0,4,1,4,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(25,5,'text','Ваши пожелания столовой',0,5,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(26,6,'multiple','Какие мероприятия вы готовы посетить?',1,1,2,4,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(27,6,'single','Какое время проведения вам удобнее?',1,2,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(28,6,'single','Готовы ли вы помочь в организации?',1,3,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(29,6,'text','Предложите своё мероприятие',0,4,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(30,7,'single','Работаете ли вы сейчас?',1,1,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(31,7,'multiple','Какие направления вам интересны?',1,2,1,3,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(32,7,'single','Какую зарплату вы ожидаете на первой работе?',1,3,NULL,NULL,NULL,'2026-12-17 06:01:24','2026-12-17 06:01:24'),(33,7,'scale','Насколько вы готовы к техническому собеседованию?',1,4,NULL,NULL,10,'2026-12-17 06:01:24','2026-12-17 06:01:24');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `responses`
--

DROP TABLE IF EXISTS `responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `form_token` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `browser_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration` int unsigned NOT NULL,
  `suspicious` tinyint(1) NOT NULL,
  `excluded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `responses_short_link_id_browser_hash_unique` (`short_link_id`,`browser_hash`),
  UNIQUE KEY `responses_form_token_unique` (`form_token`),
  KEY `responses_poll_id_excluded_created_at_index` (`poll_id`,`excluded`,`created_at`),
  KEY `responses_poll_id_suspicious_created_at_index` (`poll_id`,`suspicious`,`created_at`),
  CONSTRAINT `responses_form_token_foreign` FOREIGN KEY (`form_token`) REFERENCES `poll_forms` (`token`) ON DELETE RESTRICT,
  CONSTRAINT `responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `responses`
--

LOCK TABLES `responses` WRITE;
/*!40000 ALTER TABLE `responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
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
  KEY `sessions_user_id_foreign` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `short_links`
--

DROP TABLE IF EXISTS `short_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `limit` int unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `visits` int unsigned NOT NULL DEFAULT '0',
  `completed` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_foreign` (`poll_id`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `short_links`
--

LOCK TABLES `short_links` WRITE;
/*!40000 ALTER TABLE `short_links` DISABLE KEYS */;
INSERT INTO `short_links` VALUES (1,1,'DEMO-0001','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:23','2026-12-17 06:01:23',NULL),(2,2,'DEMO-0002','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(3,3,'DEMO-0003','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(4,4,'DEMO-0004','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(5,5,'DEMO-0005','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(6,6,'DEMO-0006','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL),(7,7,'DEMO-0007','Демонстрационная ссылка',1,NULL,NULL,0,0,'2026-12-17 06:01:24','2026-12-17 06:01:24',NULL);
/*!40000 ALTER TABLE `short_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `login` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','analyst') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'analyst',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_login_unique` (`login`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор','admin@pollspace.local',NULL,'$2y$12$KA2KVCD7TX.YNFiQuiudzOHJph7aiXFjxcrBHfQ5sBC9.hkMv.pVa',NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23','admin','admin'),(2,'Аналитик','analyst@pollspace.local',NULL,'$2y$12$p2ocm5pbBTASNP6Xf6CeWe5DEL8hbEhmuhovbIOtCLMXP0ztl9rI.',NULL,'2026-12-17 06:01:23','2026-12-17 06:01:23','analyst','analyst');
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

-- Dump completed on 2026-12-17 16:03:29
