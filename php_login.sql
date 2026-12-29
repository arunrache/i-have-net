-- ============================================================
-- SQL Database & Table Schema for PHP Login System
-- File: php_login.sql
-- ============================================================

-- 1. สร้างฐานข้อมูล (ถ้ายังไม่มี)
CREATE DATABASE IF NOT EXISTS `ihavenet_db` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `ihavenet_db`;

-- 2. สร้างตารางตารางผู้ใช้ (users)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('admin', 'member') NOT NULL DEFAULT 'member',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ข้อมูลตัวอย่างสำหรับทดสอบ (รหัสผ่านคือ: 123456)
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `role`) VALUES
(1, 'admin', 'admin@example.com', '$2y$10$428S4S4Dbd1NlS7R4l9C3.1lKph7rWjA6rLw81bshCqL8R2h1.N6i', 'ผู้ดูแลระบบ', '0801234567', 'admin'),
(2, 'member1', 'member1@example.com', '$2y$10$428S4S4Dbd1NlS7R4l9C3.1lKph7rWjA6rLw81bshCqL8R2h1.N6i', 'สมชาย ใจดี', '0899999999', 'member');