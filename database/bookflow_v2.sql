-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: mediatheque_db
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Table structure for table `book_categories`
--

DROP TABLE IF EXISTS `book_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `book_categories` (
  `book_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`book_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `book_categories_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  CONSTRAINT `book_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `book_categories`
--

LOCK TABLES `book_categories` WRITE;
/*!40000 ALTER TABLE `book_categories` DISABLE KEYS */;
INSERT INTO `book_categories` VALUES (1,1),(2,1),(19,2),(20,2),(3,3),(13,3),(15,3),(16,4),(17,4),(18,4),(4,5),(13,5),(14,5),(5,6),(6,6),(7,6),(8,6),(9,6),(10,7),(11,7),(12,7),(6,8),(7,8),(8,8),(9,8),(4,9);
/*!40000 ALTER TABLE `book_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `books` (
  `book_id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(150) NOT NULL,
  `isbn` varchar(20) NOT NULL,
  `publication_year` smallint DEFAULT NULL,
  `copies` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`book_id`),
  UNIQUE KEY `isbn` (`isbn`),
  CONSTRAINT `books_chk_1` CHECK ((`copies` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
INSERT INTO `books` VALUES (1,'Clean Code','Robert C. Martin','9780132350884',2008,5),(2,'The Pragmatic Programmer','David Thomas','9780135957059',2019,4),(3,'Atomic Habits','James Clear','9780735211292',2018,6),(4,'Rich Dad Poor Dad','Robert Kiyosaki','9781612680194',2017,3),(5,'The Alchemist','Paulo Coelho','9780061122415',1988,5),(6,'1984','George Orwell','9780451524935',1949,4),(7,'Animal Farm','George Orwell','9780451526342',1945,3),(8,'The Great Gatsby','F. Scott Fitzgerald','9780743273565',1925,4),(9,'To Kill a Mockingbird','Harper Lee','9780060935467',1960,5),(10,'The Hobbit','J.R.R. Tolkien','9780547928227',1937,6),(11,'Harry Potter and the Philosopher\'s Stone','J.K. Rowling','9780747532699',1997,7),(12,'The Lord of the Rings','J.R.R. Tolkien','9780618640157',1954,3),(13,'Think and Grow Rich','Napoleon Hill','9781585424337',1937,4),(14,'The Psychology of Money','Morgan Housel','9780857197689',2020,5),(15,'Deep Work','Cal Newport','9781455586691',2016,3),(16,'Start with Why','Simon Sinek','9781591846444',2009,4),(17,'The Lean Startup','Eric Ries','9780307887894',2011,5),(18,'Zero to One','Peter Thiel','9780804139298',2014,3),(19,'Introduction to Algorithms','Thomas H. Cormen','9780262046305',2022,2),(20,'The Art of Computer Programming','Donald Knuth','9780201896831',1997,2);
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Programming','Books about programming practices and software development'),(2,'Computer Science','Books about algorithms and computer science concepts'),(3,'Personal Development','Books about personal growth, habits and productivity'),(4,'Business','Books about business, entrepreneurship and management'),(5,'Finance','Books about money, investing and financial knowledge'),(6,'Fiction','Books containing fictional stories and novels'),(7,'Fantasy','Fictional books involving imaginary worlds and magical elements'),(8,'Classic Literature','Important literary works from different periods'),(9,'Education','Books about learning, teaching and educational subjects');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `loan_id` int NOT NULL AUTO_INCREMENT,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `member_id` int NOT NULL,
  `book_id` int NOT NULL,
  PRIMARY KEY (`loan_id`),
  KEY `member_id` (`member_id`),
  KEY `book_id` (`book_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE RESTRICT,
  CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE RESTRICT,
  CONSTRAINT `loans_chk_1` CHECK ((`due_date` >= `borrow_date`)),
  CONSTRAINT `loans_chk_2` CHECK (((`return_date` is null) or (`return_date` >= `borrow_date`)))
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loans`
--

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
INSERT INTO `loans` VALUES (1,'2026-11-01','2026-11-15','2026-11-12',1,1),(2,'2026-11-03','2026-11-17','2026-11-16',2,2),(3,'2026-11-05','2026-11-19','2026-11-18',3,3),(4,'2026-11-08','2026-11-22','2026-11-20',4,4),(5,'2026-11-01','2026-11-15','2026-11-20',5,5),(6,'2026-11-04','2026-11-18','2026-11-25',6,6),(7,'2026-11-10','2026-11-24','2026-11-28',7,7),(8,'2026-12-15','2026-12-30',NULL,1,1),(9,'2026-12-10','2026-12-24',NULL,8,8),(10,'2026-12-12','2026-12-26',NULL,9,9),(11,'2026-12-14','2026-12-28',NULL,10,10),(12,'2026-11-01','2026-11-15',NULL,1,11),(13,'2026-11-10','2026-11-24',NULL,2,12),(14,'2026-11-15','2026-11-29',NULL,3,13),(15,'2026-11-20','2026-12-04',NULL,4,14);
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `member_id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `join_date` date NOT NULL DEFAULT (curdate()),
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,'Mohamed','Bouhadi','medbouhadi@gmail.com','0745893125','2026-12-15','active'),(2,'Amine','Bouabana','amine45@gmail.com','0784632198','2026-12-15','active'),(3,'Adam','Bouhadi','adambhd45@gmail.com','0614789433','2026-12-15','active'),(4,'Zakaria','Bensaid','zaki47@gmail.com','0612347878','2026-12-15','active'),(5,'Mohamed','Lmsiyah','msiyah@gmail.com','0700893125','2026-12-15','active'),(6,'Omar','Bouhadi','omarbouhadi@gmail.com','0745773125','2026-12-15','active'),(7,'Hind','Ait Said','hind456@gmail.com','0678943512','2026-12-15','active'),(8,'Imrane','Benmiloud','imraneox@gmail.com','0747493125','2026-12-15','active'),(9,'Aya','Brahimi','aya1212@gmail.com','0745872225','2026-12-15','active'),(10,'Ali','Tarik','aliali14@gmail.com','0745003125','2026-12-15','active'),(11,'Jamal','Akbar','jamalakbar@gmail.com','0541236987','2026-12-16','active'),(13,'Aissa','Malek','malek12@gmail.com','0612345678','2026-12-16','active');
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `user_role` enum('librarian','manager') NOT NULL DEFAULT 'librarian',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'0xm3d','$2y$12$iUjhBSoWedzhc8pn6NoFIOqM40wL6tDDBDhH91nExsUjnG6FDl8ka','manager','2026-12-21 19:48:12'),(2,'zakibensaid','$2y$12$DZ0eV4kLLB7jdBIIbfFVF.JRIkKHvj81l.seNCH7OJmgUlKyOzkrS','librarian','2026-12-21 19:57:07');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'mediatheque_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-21 20:22:04
