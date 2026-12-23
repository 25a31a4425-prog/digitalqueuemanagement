-- Royal Palace - Digital Queue Management System Database
-- Import this file into phpMyAdmin or run via MySQL CLI

CREATE DATABASE IF NOT EXISTS `royal_palace_queue`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `royal_palace_queue`;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL DEFAULT 'Royal Palace Admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `queue_tokens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `token_number` VARCHAR(10) NOT NULL UNIQUE,
    `customer_name` VARCHAR(120) NOT NULL,
    `mobile_number` VARCHAR(25) DEFAULT '',
    `service_type` VARCHAR(80) NOT NULL DEFAULT 'Restaurant',
    `timing` VARCHAR(20) NOT NULL,
    `status` ENUM('Serving', 'Waiting', 'Completed') NOT NULL DEFAULT 'Waiting',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `served_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `queue_settings` (
    `setting_key` VARCHAR(50) PRIMARY KEY,
    `setting_value` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notification_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `token_number` VARCHAR(10) NOT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `mobile_number` VARCHAR(25) NOT NULL,
    `channel` ENUM('click_to_chat', 'cloud_api') NOT NULL DEFAULT 'click_to_chat',
    `delivery_status` VARCHAR(40) NOT NULL DEFAULT 'opened',
    `message_text` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin account is auto-created by config/db.php on first load (username: admin, password: royal123)
-- Or create manually with PHP: password_hash('royal123', PASSWORD_DEFAULT)

-- Sample queue records matching Royal Palace specification
INSERT IGNORE INTO `queue_tokens` (`token_number`, `customer_name`, `mobile_number`, `service_type`, `timing`, `status`) VALUES
('A001', 'Aarav', '+919876500001', 'Restaurant', '09:30 AM', 'Completed'),
('A002', 'Meera', '+919876500002', 'Room Service', '09:40 AM', 'Completed'),
('A003', 'Karthik', '+919876500003', 'Banquet', '09:50 AM', 'Completed'),
('A004', 'Divya', '+919876500004', 'Reception Check-In', '10:00 AM', 'Completed'),
('A005', 'Surya', '+919876500005', 'Restaurant', '10:15 AM', 'Completed'),
('A006', 'Ananya', '+919876500006', 'Spa & Wellness', '10:25 AM', 'Completed'),
('A007', 'Rohan', '+919876500007', 'Restaurant', '10:40 AM', 'Completed'),
('A008', 'Priya', '+919876500008', 'Room Service', '10:50 AM', 'Completed'),
('A009', 'Vikram', '+919876500009', 'Banquet', '11:00 AM', 'Completed'),
('A010', 'Sneha', '+919876500010', 'Reception Check-In', '11:10 AM', 'Completed'),
('A011', 'Nikhil', '+919876500011', 'Restaurant', '11:20 AM', 'Completed'),
('A012', 'Likitha', '+919876543210', 'Restaurant', '11:30 AM', 'Serving'),
('A013', 'Usha', '+919876543211', 'Room Service', '11:35 AM', 'Waiting'),
('A014', 'Maggi', '+919876543212', 'Banquet', '11:40 AM', 'Waiting'),
('A015', 'Jyostna', '+919876543213', 'Restaurant', '11:45 AM', 'Waiting');

INSERT IGNORE INTO `queue_settings` (`setting_key`, `setting_value`) VALUES
('next_token_number', '16'),
('baseline_served_offset', '34'),
('baseline_waiting_offset', '20');
