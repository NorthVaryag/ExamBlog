-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: blog
-- ------------------------------------------------------
-- Server version	12.2.2-MariaDB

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
-- Table structure for table `article_category`
--

DROP TABLE IF EXISTS `article_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_category` (
  `article_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`article_id`,`category_id`),
  KEY `idx_article_category_category` (`category_id`),
  CONSTRAINT `fk_article_category_article` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_article_category_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `article_category`
--

LOCK TABLES `article_category` WRITE;
/*!40000 ALTER TABLE `article_category` DISABLE KEYS */;
INSERT INTO `article_category` VALUES (1,1),(2,1),(5,1),(6,1),(7,1),(10,1),(13,1),(8,2),(9,2),(11,2),(12,2),(3,3),(4,3),(6,3);
/*!40000 ALTER TABLE `article_category` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `article_tag`
--

DROP TABLE IF EXISTS `article_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_tag` (
  `article_id` bigint(20) unsigned NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`article_id`,`tag_id`),
  KEY `idx_article_tag_tag` (`tag_id`),
  CONSTRAINT `fk_article_tag_article` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_article_tag_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `article_tag`
--

LOCK TABLES `article_tag` WRITE;
/*!40000 ALTER TABLE `article_tag` DISABLE KEYS */;
INSERT INTO `article_tag` VALUES (1,1),(2,1),(3,1),(4,1),(6,1),(7,1),(8,1),(9,1),(11,1),(1,2),(2,2),(3,2),(9,2),(10,2),(5,3),(4,4),(2,5),(6,5),(7,5),(11,5);
/*!40000 ALTER TABLE `article_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `articles`
--

DROP TABLE IF EXISTS `articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `author_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `cover_path` varchar(512) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_articles_slug` (`slug`),
  KEY `idx_articles_status_published` (`status`,`published_at`),
  KEY `idx_articles_author` (`author_id`),
  CONSTRAINT `fk_articles_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `articles`
--

LOCK TABLES `articles` WRITE;
/*!40000 ALTER TABLE `articles` DISABLE KEYS */;
INSERT INTO `articles` VALUES (1,1,'Знакомство с PDO','znakomstvo-s-pdo','PDO даёт единый интерфейс доступа к базам данных и подготовленные выражения.','PDO даёт единый интерфейс доступа к базам данных и подготовленные выражения.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-03 09:00:00','2026-10-03 09:00:00','2026-10-03 09:00:00'),(2,1,'Подготовленные выражения и SQL-инъекции','podgotovlennye-vyrazheniya','Почему нельзя склеивать SQL из пользовательского ввода и как это исправить.','Почему нельзя склеивать SQL из пользовательского ввода и как это исправить.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-05 09:00:00','2026-10-05 09:00:00','2026-10-05 09:00:00'),(3,1,'Паттерн DataMapper на практике','datamapper-na-praktike','Отделяем сущности от SQL: мапперы, гидрация и транзакции.','Отделяем сущности от SQL: мапперы, гидрация и транзакции.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-07 09:00:00','2026-10-07 09:00:00','2026-10-07 09:00:00'),(4,1,'Dependency Injection без магии','di-bez-magii','Контейнер лишь автоматизирует создание объектов — архитектура важнее.','Контейнер лишь автоматизирует создание объектов — архитектура важнее.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-09 09:00:00','2026-10-09 09:00:00','2026-10-09 09:00:00'),(5,1,'Twig: наследование шаблонов','twig-nasledovanie-shablonov','Layout, блоки и partials: как держать вёрстку в порядке.','Layout, блоки и partials: как держать вёрстку в порядке.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-11 09:00:00','2026-10-11 09:00:00','2026-10-11 09:00:00'),(6,1,'CSRF-токены в админке','csrf-tokeny-v-adminke','Как защитить формы от подделки межсайтовых запросов.','Как защитить формы от подделки межсайтовых запросов.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-13 09:00:00','2026-10-13 09:00:00','2026-10-13 09:00:00'),(7,1,'Загрузка изображений безопасно','zagruzka-izobrazheniy','Проверка MIME-типа, лимиты размера и случайные имена файлов.','Проверка MIME-типа, лимиты размера и случайные имена файлов.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-15 09:00:00','2026-10-15 09:00:00','2026-10-15 09:00:00'),(8,1,'Чистые URL и slug','chistye-url-i-slug','Транслитерация заголовков и уникальность адресов.','Транслитерация заголовков и уникальность адресов.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-17 09:00:00','2026-10-17 09:00:00','2026-10-17 09:00:00'),(9,1,'Пагинация без боли','paginatsiya-bez-boli','LIMIT и OFFSET, подсчёт страниц и корректные 404.','LIMIT и OFFSET, подсчёт страниц и корректные 404.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-19 09:00:00','2026-10-19 09:00:00','2026-10-19 09:00:00'),(10,1,'Индексы в MySQL','indeksy-v-mysql','Какие индексы нужны ленте статей и поиску.','Какие индексы нужны ленте статей и поиску.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-21 09:00:00','2026-10-21 09:00:00','2026-10-21 09:00:00'),(11,1,'Заметка о сессиях','zametka-o-sessiyakh','Регенерация идентификатора и безопасные параметры cookie.','Регенерация идентификатора и безопасные параметры cookie.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'published','2026-10-23 09:00:00','2026-10-23 09:00:00','2026-10-23 09:00:00'),(12,1,'Планы на следующую версию','plany-na-versiyu','Черновик: комментарии, избранное и мультиязычность.','Черновик: комментарии, избранное и мультиязычность.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'draft',NULL,'2026-10-25 09:00:00','2026-10-25 09:00:00'),(13,1,'Старый обзор инструментов','staryy-obzor-instrumentov','Устаревший материал, перенесён в архив.','Устаревший материал, перенесён в архив.\r\n\r\nЭтот материал входит в демонстрационный набор данных. Он нужен, чтобы проверить ленту, пагинацию, страницы категорий и тегов, а также поиск.\r\n\r\nТекст статьи состоит из нескольких абзацев. Абзацы разделяются пустой строкой, а переносы внутри абзаца сохраняются.\r\nВторая строка того же абзаца.\r\n\r\nЗамените демонстрационные записи своими через админ-панель или удалите их.',NULL,'archived','2026-10-27 09:00:00','2026-10-27 09:00:00','2026-10-27 09:00:00');
/*!40000 ALTER TABLE `articles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(512) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Технологии','tekhnologii','Статьи о разработке, инструментах и инфраструктуре.','Технологии','Статьи о разработке и инструментах','2026-11-28 16:26:20','2026-11-28 16:26:20'),(2,'Заметки','zametki','Короткие наблюдения и практические советы.',NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20'),(3,'Архитектура','arkhitektura','Паттерны проектирования, слои приложения и подходы к структуре кода.','Архитектура приложений','Паттерны и структура кода','2026-11-28 16:26:20','2026-11-28 16:26:20');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(512) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tags_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
INSERT INTO `tags` VALUES (1,'PHP','php','Всё про язык PHP.',NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20'),(2,'MySQL','mysql',NULL,NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20'),(3,'Twig','twig','Шаблонизатор Twig.',NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20'),(4,'DI','di','Внедрение зависимостей.',NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20'),(5,'Безопасность','bezopasnost',NULL,NULL,NULL,'2026-11-28 16:26:20','2026-11-28 16:26:20');
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор','admin@example.com','$2b$12$TndXAvFqXrim6JiMe6vwzOMSnzI0ES5Ox2TuhGWikEI2/hHPqCeVu','2026-11-28 16:03:44','2026-11-28 16:03:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'blog'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-11 19:16:31
