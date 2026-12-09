-- TableNow database schema (โครงสร้างตารางอย่างเดียว ไม่มีข้อมูล)
-- ใช้กับ MariaDB / MySQL ใน XAMPP
-- วิธีใช้: phpMyAdmin > Import > เลือกไฟล์นี้ หรือ  mysql -u root < database/tablenow_db.sql

CREATE DATABASE IF NOT EXISTS `tablenow_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `tablenow_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- บัญชีผู้ใช้ (ทั้งลูกค้าและเจ้าของร้าน) รหัสผ่านเก็บเป็นแฮชจาก password_hash()
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) NOT NULL,
  PRIMARY KEY (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `email_2` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ข้อมูลร้านอาหาร เจ้าของร้านอ้างอิงจาก users.username
DROP TABLE IF EXISTS `restaurants`;
CREATE TABLE `restaurants` (
  `restaurants_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `branchname` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `opentime` time DEFAULT NULL,
  `closetime` time DEFAULT NULL,
  `booking_duration` int(11) DEFAULT 0 COMMENT 'ระยะเวลาทาน (นาที), 0 = ไม่จำกัด',
  `open_days` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `main_image` varchar(255) DEFAULT 'default.jpg',
  `reservation_duration_mins` int(11) NOT NULL DEFAULT 120,
  PRIMARY KEY (`restaurants_id`),
  KEY `fk_restaurants_username` (`username`),
  CONSTRAINT `fk_restaurants_username` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- รูปภาพแกลเลอรีของร้าน (ไฟล์จริงอยู่ในโฟลเดอร์ uploads/)
DROP TABLE IF EXISTS `restaurant_images`;
CREATE TABLE `restaurant_images` (
  `restaurants_images_id` int(11) NOT NULL AUTO_INCREMENT,
  `restaurants_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_cover` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`restaurants_images_id`),
  KEY `fk_restaurant_images_restaurant` (`restaurants_id`),
  CONSTRAINT `fk_restaurant_images_restaurant` FOREIGN KEY (`restaurants_id`) REFERENCES `restaurants` (`restaurants_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ผังร้านแบบตาราง grid แต่ละร้านมีได้หลายเวอร์ชัน (draft / published / archived)
DROP TABLE IF EXISTS `restaurant_layouts`;
CREATE TABLE `restaurant_layouts` (
  `layout_id` int(11) NOT NULL AUTO_INCREMENT,
  `restaurants_id` int(11) NOT NULL,
  `grid_rows` int(11) NOT NULL DEFAULT 20,
  `grid_cols` int(11) NOT NULL DEFAULT 20,
  `boundary_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`boundary_json`)),
  `version` int(11) NOT NULL DEFAULT 1,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`layout_id`),
  KEY `restaurants_id` (`restaurants_id`),
  CONSTRAINT `restaurant_layouts_ibfk_1` FOREIGN KEY (`restaurants_id`) REFERENCES `restaurants` (`restaurants_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- โต๊ะและสิ่งของที่วางบนผังร้าน ตำแหน่งช่องเก็บเป็น JSON ใน cells_json
DROP TABLE IF EXISTS `layout_items`;
CREATE TABLE `layout_items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `layout_id` int(11) NOT NULL,
  `type` enum('table','object') NOT NULL,
  `label` varchar(50) NOT NULL,
  `capacity` int(11) DEFAULT NULL,
  `object_kind` varchar(50) DEFAULT NULL,
  `cells_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cells_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`item_id`),
  KEY `layout_id` (`layout_id`),
  CONSTRAINT `layout_items_ibfk_1` FOREIGN KEY (`layout_id`) REFERENCES `restaurant_layouts` (`layout_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- การจองโต๊ะของลูกค้า ผูกกับโต๊ะใน layout_items
DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
  `reservations_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `restaurants_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `booking_end_time` time NOT NULL,
  `status` enum('booked','confirmed','cancelled') NOT NULL DEFAULT 'booked',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `customer_name` varchar(200) DEFAULT NULL,
  `customer_email` varchar(120) DEFAULT NULL,
  `customer_phone` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`reservations_id`),
  KEY `fk_res_user` (`username`),
  KEY `fk_res_restaurant` (`restaurants_id`),
  KEY `fk_res_item` (`item_id`),
  CONSTRAINT `fk_res_item` FOREIGN KEY (`item_id`) REFERENCES `layout_items` (`item_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_res_restaurant` FOREIGN KEY (`restaurants_id`) REFERENCES `restaurants` (`restaurants_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ตารางโต๊ะแบบเดิม (ใช้ในหน้า manage_tables.php)
DROP TABLE IF EXISTS `tables`;
CREATE TABLE `tables` (
  `tables_id` int(11) NOT NULL AUTO_INCREMENT,
  `restaurants_id` int(11) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `seats` int(11) NOT NULL,
  `x_axis` int(11) NOT NULL,
  `y_axis` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tables_id`),
  KEY `restaurants_id` (`restaurants_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
