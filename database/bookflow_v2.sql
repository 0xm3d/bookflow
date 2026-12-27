-- Bookflow V2 database
-- MySQL 8.4+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `book_categories`;
DROP TABLE IF EXISTS `loans`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `categories`;

CREATE TABLE `books` (
    `book_id` int NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `author` varchar(150) NOT NULL,
    `isbn` varchar(20) NOT NULL,
    `publication_year` smallint DEFAULT NULL,
    `copies` int NOT NULL DEFAULT 1,
    PRIMARY KEY (`book_id`),
    UNIQUE KEY `isbn` (`isbn`),
    CONSTRAINT `books_chk_1` CHECK (`copies` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `categories` (
    `category_id` int NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL,
    `description` text,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `users` (
    `user_id` int NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL,
    `email` varchar(50) NOT NULL,
    `password_hash` varchar(255) NOT NULL,
    `user_role` enum('librarian','manager') NOT NULL DEFAULT 'librarian',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `username` (`username`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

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
    CONSTRAINT `loans_ibfk_1`
        FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`)
        ON DELETE RESTRICT,
    CONSTRAINT `loans_ibfk_2`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`)
        ON DELETE RESTRICT,
    CONSTRAINT `loans_chk_1` CHECK (`due_date` >= `borrow_date`),
    CONSTRAINT `loans_chk_2`
        CHECK (`return_date` IS NULL OR `return_date` >= `borrow_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `book_categories` (
    `book_id` int NOT NULL,
    `category_id` int NOT NULL,
    PRIMARY KEY (`book_id`, `category_id`),
    KEY `category_id` (`category_id`),
    CONSTRAINT `book_categories_ibfk_1`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`)
        ON DELETE CASCADE,
    CONSTRAINT `book_categories_ibfk_2`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Sample books
INSERT INTO `books` VALUES
(1,'Clean Code','Robert C. Martin','9780132350884',2008,5),
(2,'The Pragmatic Programmer','David Thomas','9780135957059',2019,4),
(3,'Atomic Habits','James Clear','9780735211292',2018,6),
(4,'Rich Dad Poor Dad','Robert Kiyosaki','9781612680194',2017,3),
(5,'The Alchemist','Paulo Coelho','9780061122415',1988,5),
(6,'1984','George Orwell','9780451524935',1949,4),
(7,'Animal Farm','George Orwell','9780451526342',1945,3),
(8,'The Great Gatsby','F. Scott Fitzgerald','9780743273565',1925,4),
(9,'To Kill a Mockingbird','Harper Lee','9780060935467',1960,5),
(10,'The Hobbit','J.R.R. Tolkien','9780547928227',1937,6),
(11,'Harry Potter and the Philosopher\'s Stone','J.K. Rowling','9780747532699',1997,7),
(12,'The Lord of the Rings','J.R.R. Tolkien','9780618640157',1954,3),
(13,'Think and Grow Rich','Napoleon Hill','9781585424337',1937,4),
(14,'The Psychology of Money','Morgan Housel','9780857197689',2020,5),
(15,'Deep Work','Cal Newport','9781455586691',2016,3),
(16,'Start with Why','Simon Sinek','9781591846444',2009,4),
(17,'The Lean Startup','Eric Ries','9780307887894',2011,5),
(18,'Zero to One','Peter Thiel','9780804139298',2014,3),
(19,'Introduction to Algorithms','Thomas H. Cormen','9780262046305',2022,2),
(20,'The Art of Computer Programming','Donald Knuth','9780201896831',1997,2);

-- Sample categories
INSERT INTO `categories` VALUES
(1,'Programming','Books about programming practices and software development'),
(2,'Computer Science','Books about algorithms and computer science concepts'),
(3,'Personal Development','Books about personal growth, habits and productivity'),
(4,'Business','Books about business, entrepreneurship and management'),
(5,'Finance','Books about money, investing and financial knowledge'),
(6,'Fiction','Books containing fictional stories and novels'),
(7,'Fantasy','Fictional books involving imaginary worlds and magical elements'),
(8,'Classic Literature','Important literary works from different periods'),
(9,'Education','Books about learning, teaching and educational subjects');

-- Anonymized sample members
INSERT INTO `members` VALUES
(1,'Member','One','member1@example.test',NULL,'2026-12-15','active'),
(2,'Member','Two','member2@example.test',NULL,'2026-12-15','active'),
(3,'Member','Three','member3@example.test',NULL,'2026-12-15','active'),
(4,'Member','Four','member4@example.test',NULL,'2026-12-15','active'),
(5,'Member','Five','member5@example.test',NULL,'2026-12-15','active'),
(6,'Member','Six','member6@example.test',NULL,'2026-12-15','active'),
(7,'Member','Seven','member7@example.test',NULL,'2026-12-15','active'),
(8,'Member','Eight','member8@example.test',NULL,'2026-12-15','active'),
(9,'Member','Nine','member9@example.test',NULL,'2026-12-15','active'),
(10,'Member','Ten','member10@example.test',NULL,'2026-12-15','active'),
(11,'Member','Eleven','member11@example.test',NULL,'2026-12-16','active'),
(13,'Member','Thirteen','member13@example.test',NULL,'2026-12-16','active');

-- Sample loans
INSERT INTO `loans` VALUES
(1,'2026-11-01','2026-11-15','2026-11-12',1,1),
(2,'2026-11-03','2026-11-17','2026-11-16',2,2),
(3,'2026-11-05','2026-11-19','2026-11-18',3,3),
(4,'2026-11-08','2026-11-22','2026-11-20',4,4),
(5,'2026-11-01','2026-11-15','2026-11-20',5,5),
(6,'2026-11-04','2026-11-18','2026-11-25',6,6),
(7,'2026-11-10','2026-11-24','2026-11-28',7,7),
(8,'2026-12-15','2026-12-30',NULL,1,1),
(9,'2026-12-10','2026-12-24',NULL,8,8),
(10,'2026-12-12','2026-12-26',NULL,9,9),
(11,'2026-12-14','2026-12-28',NULL,10,10),
(12,'2026-11-01','2026-11-15',NULL,1,11),
(13,'2026-11-10','2026-11-24',NULL,2,12),
(14,'2026-11-15','2026-11-29',NULL,3,13),
(15,'2026-11-20','2026-12-04',NULL,4,14);

-- Book/category relationships
INSERT INTO `book_categories` VALUES
(1,1),(2,1),(19,2),(20,2),(3,3),(13,3),(15,3),
(16,4),(17,4),(18,4),(4,5),(13,5),(14,5),
(5,6),(6,6),(7,6),(8,6),(9,6),
(10,7),(11,7),(12,7),
(6,8),(7,8),(8,8),(9,8),(4,9);

SET FOREIGN_KEY_CHECKS = 1;