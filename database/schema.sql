-- Sports League Platform - database schema
-- Target: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
--
-- Usage:
--   mysql -u root -p -e "CREATE DATABASE sports_league_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
--   mysql -u root -p sports_league_platform < database/schema.sql
--   mysql -u root -p sports_league_platform < database/seed.sql   (optional demo data)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `deductions`;
DROP TABLE IF EXISTS `bank_details`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `link_reports`;
DROP TABLE IF EXISTS `links`;
DROP TABLE IF EXISTS `campaigns`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Accounts (administrators and publishers)
-- ---------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','publisher') NOT NULL DEFAULT 'publisher',
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `social_url` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('PENDING','APPROVED','REJECTED','BANNED','DISABLED','DELETED') NOT NULL DEFAULT 'PENDING',
  `remarks` VARCHAR(255) NOT NULL DEFAULT '',
  `reset_token_hash` CHAR(64) DEFAULT NULL,
  `reset_expires_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `last_ip` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Campaign library managed by administrators
-- ---------------------------------------------------------------------------
CREATE TABLE `campaigns` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `destination_url` VARCHAR(500) NOT NULL,
  `image_url` VARCHAR(500) NOT NULL DEFAULT '',
  `category` VARCHAR(60) NOT NULL DEFAULT 'General',
  `status` ENUM('ACTIVE','PAUSED','ARCHIVED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_campaigns_slug` (`slug`),
  KEY `idx_campaigns_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Personal tracking links (one stable link per publisher and campaign)
-- ---------------------------------------------------------------------------
CREATE TABLE `links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `campaign_id` INT UNSIGNED NOT NULL,
  `link_key` CHAR(12) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_links_key` (`link_key`),
  UNIQUE KEY `uq_links_user_campaign` (`user_id`, `campaign_id`),
  KEY `idx_links_campaign` (`campaign_id`),
  CONSTRAINT `fk_links_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_links_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Daily engagement and earnings per publisher / campaign / device
-- ---------------------------------------------------------------------------
CREATE TABLE `link_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `campaign_id` INT UNSIGNED NOT NULL,
  `report_date` DATE NOT NULL,
  `device` ENUM('Desktop','Mobile','Tablet','Other') NOT NULL DEFAULT 'Other',
  `pageviews` INT UNSIGNED NOT NULL DEFAULT 0,
  `valid_sessions` INT UNSIGNED NOT NULL DEFAULT 0,
  `avg_session_seconds` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `bounce_rate` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
  `earnings` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reports_scope` (`user_id`, `campaign_id`, `report_date`, `device`),
  KEY `idx_reports_date` (`report_date`),
  KEY `idx_reports_campaign` (`campaign_id`),
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reports_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Payout ledger
-- ---------------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `txn_date` DATE NOT NULL,
  `txn_mode` VARCHAR(50) NOT NULL DEFAULT '',
  `txn_reference` VARCHAR(100) NOT NULL DEFAULT '',
  `txn_status` ENUM('PENDING','APPROVED','PAID','REJECTED') NOT NULL DEFAULT 'PENDING',
  `notes` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_user_date` (`user_id`, `txn_date`),
  KEY `idx_payments_status` (`txn_status`),
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Payout details and verification documents per publisher
-- ---------------------------------------------------------------------------
CREATE TABLE `bank_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `beneficiary_name` VARCHAR(150) NOT NULL DEFAULT '',
  `bank_name` VARCHAR(150) NOT NULL DEFAULT '',
  `account_number` VARCHAR(50) NOT NULL DEFAULT '',
  `ifsc_code` VARCHAR(20) NOT NULL DEFAULT '',
  `pan_number` VARCHAR(20) NOT NULL DEFAULT '',
  `bank_address` VARCHAR(255) NOT NULL DEFAULT '',
  `paytm_number` VARCHAR(30) NOT NULL DEFAULT '',
  `upi_id` VARCHAR(100) NOT NULL DEFAULT '',
  `pan_card_file` VARCHAR(255) DEFAULT NULL,
  `cheque_file` VARCHAR(255) DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bank_user` (`user_id`),
  CONSTRAINT `fk_bank_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Per-publisher deduction percentage applied when earnings are recorded
-- ---------------------------------------------------------------------------
CREATE TABLE `deductions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `deduction_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_deductions_user` (`user_id`),
  CONSTRAINT `fk_deductions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Publisher <-> administrator conversations
-- ---------------------------------------------------------------------------
CREATE TABLE `messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `sender` ENUM('publisher','admin') NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_user` (`user_id`, `id`),
  CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Public contact form submissions
-- ---------------------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Key/value platform settings
-- ---------------------------------------------------------------------------
CREATE TABLE `settings` (
  `name` VARCHAR(60) NOT NULL,
  `value` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`name`, `value`) VALUES
  ('earning_rate_per_1000', '4.00');
