-- =====================================================================
-- InstantIPE.com.ng — Complete Database Schema
-- Generated: 2026-03-29
--
-- 11 tables  |  MySQL 5.7+ / MariaDB 10.3+
-- Run once against an empty database to set up everything.
-- All INSERTs use IGNORE so this file is safe to re-run.
-- =====================================================================

SET SQL_MODE  = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+01:00";


-- =========================================================
-- 1. users
-- =========================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `full_name`  VARCHAR(150)    NOT NULL,
  `email`      VARCHAR(255)    NOT NULL,
  `phone`      VARCHAR(20)     NOT NULL,
  `password`   VARCHAR(255)    NOT NULL,
  `role`       ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status`     ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
  `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 2. wallets
-- =========================================================
CREATE TABLE IF NOT EXISTS `wallets` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED  NOT NULL,
  `balance`          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `reserved_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status`           ENUM('active','frozen') NOT NULL DEFAULT 'active',
  `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 3. wallet_transactions
-- =========================================================
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `wallet_id`          INT UNSIGNED    NOT NULL,
  `user_id`            INT UNSIGNED    NOT NULL,
  `type`               ENUM('credit','debit','reversal') NOT NULL,
  `amount`             DECIMAL(15,2)   NOT NULL,
  `reference`          VARCHAR(100)    NOT NULL,
  `narration`          VARCHAR(255)    DEFAULT NULL,
  `status`             ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
  `provider`           VARCHAR(50)     DEFAULT NULL,
  `provider_reference` VARCHAR(255)    DEFAULT NULL,
  `opening_balance`    DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `closing_balance`    DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `raw_response`       TEXT            DEFAULT NULL,
  `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `fk_wt_wallet` (`wallet_id`),
  KEY `fk_wt_user`   (`user_id`),
  CONSTRAINT `fk_wt_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets`(`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_wt_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 4. virtual_accounts
-- =========================================================
CREATE TABLE IF NOT EXISTS `virtual_accounts` (
  `id`                 INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`            INT UNSIGNED  NOT NULL,
  `provider`           VARCHAR(50)   NOT NULL DEFAULT 'katpay',
  `account_name`       VARCHAR(150)  DEFAULT NULL,
  `account_number`     VARCHAR(30)   DEFAULT NULL,
  `bank_name`          VARCHAR(100)  DEFAULT NULL,
  `provider_reference` VARCHAR(255)  DEFAULT NULL,
  `customer_email`     VARCHAR(255)  DEFAULT NULL,
  `customer_phone`     VARCHAR(20)   DEFAULT NULL,
  `status`             ENUM('active','pending','failed') NOT NULL DEFAULT 'pending',
  `raw_response`       TEXT          DEFAULT NULL,
  `created_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_va_user` (`user_id`),
  CONSTRAINT `fk_va_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 5. submissions
-- =========================================================
CREATE TABLE IF NOT EXISTS `submissions` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED  NOT NULL,
  `job_type`     ENUM(
                   'IPE','VALIDATION',
                   'NIN_BASIC','NIN_REGULAR','NIN_STANDARD','NIN_PREMIUM','VNIN_SLIP',
                   'NIN_REGULAR_PHONE','NIN_STANDARD_PHONE','NIN_PREMIUM_PHONE'
                 ) NOT NULL,
  `reference`    VARCHAR(50)   NOT NULL,
  `full_input`   TEXT          NOT NULL,
  `copied_text`  TEXT          NOT NULL,
  `amount`       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status`       ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
  `admin_result` TEXT          DEFAULT NULL,
  `admin_note`   TEXT          DEFAULT NULL,
  `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `fk_sub_user` (`user_id`),
  CONSTRAINT `fk_sub_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 6. results
-- =========================================================
CREATE TABLE IF NOT EXISTS `results` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED  NOT NULL,
  `user_id`       INT UNSIGNED  NOT NULL,
  `result_text`   TEXT          DEFAULT NULL,
  `result_file`   VARCHAR(255)  DEFAULT NULL,
  `status`        ENUM('delivered','pending') NOT NULL DEFAULT 'delivered',
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_res_sub`  (`submission_id`),
  KEY `fk_res_user` (`user_id`),
  CONSTRAINT `fk_res_sub`  FOREIGN KEY (`submission_id`) REFERENCES `submissions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`)       REFERENCES `users`(`id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 7. katpay_webhook_logs
-- =========================================================
CREATE TABLE IF NOT EXISTS `katpay_webhook_logs` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `event_type`       VARCHAR(100)  DEFAULT NULL,
  `event_id`         VARCHAR(255)  DEFAULT NULL,
  `reference`        VARCHAR(255)  DEFAULT NULL,
  `signature`        VARCHAR(255)  DEFAULT NULL,
  `timestamp_header` VARCHAR(100)  DEFAULT NULL,
  `payload`          TEXT          DEFAULT NULL,
  `status`           ENUM('processed','ignored','failed') NOT NULL DEFAULT 'processed',
  `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 8. services
-- =========================================================
CREATE TABLE IF NOT EXISTS `services` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `service_name` VARCHAR(100)  NOT NULL,
  `service_code` VARCHAR(50)   NOT NULL,
  `description`  TEXT          DEFAULT NULL,
  `price`        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_code` (`service_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 9. settings
-- =========================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(100)  NOT NULL,
  `setting_value` VARCHAR(255)  NOT NULL DEFAULT '',
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 10. contact_messages
-- =========================================================
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150)  NOT NULL,
  `email`      VARCHAR(255)  NOT NULL,
  `subject`    VARCHAR(255)  NOT NULL,
  `message`    TEXT          NOT NULL,
  `is_read`    TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- 11. admin_logs
-- =========================================================
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `admin_id`   INT UNSIGNED  NOT NULL,
  `action`     VARCHAR(150)  NOT NULL,
  `details`    TEXT          DEFAULT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_al_admin` (`admin_id`),
  CONSTRAINT `fk_al_admin` FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- SEED DATA: Settings (service pricing)
-- =========================================================
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('IPE_PRICE',                '1500.00'),
('VALIDATION_PRICE',         '2000.00'),
('NIN_BASIC_PRICE',          '500.00'),
('NIN_REGULAR_PRICE',        '1000.00'),
('NIN_STANDARD_PRICE',       '1500.00'),
('NIN_PREMIUM_PRICE',        '2500.00'),
('VNIN_PRICE',               '1500.00'),
('NIN_REGULAR_PHONE_PRICE',  '1200.00'),
('NIN_STANDARD_PHONE_PRICE', '1800.00'),
('NIN_PREMIUM_PHONE_PRICE',  '3000.00');


-- =========================================================
-- SEED DATA: Services catalogue
-- =========================================================
INSERT IGNORE INTO `services` (`service_name`, `service_code`, `description`, `price`) VALUES
('IPE Clearance',        'IPE',                'Individual Pre-Employment clearance processing',  1500.00),
('Validation',           'VALIDATION',         'Document validation and verification',            2000.00),
('NIN Basic Slip',       'NIN_BASIC',          'Basic NIN slip retrieval',                         500.00),
('NIN Regular Slip',     'NIN_REGULAR',        'Regular NIN slip retrieval',                      1000.00),
('NIN Standard Slip',    'NIN_STANDARD',       'Standard NIN slip retrieval',                     1500.00),
('NIN Premium Slip',     'NIN_PREMIUM',        'Premium NIN slip with full details',              2500.00),
('VNIN Slip',            'VNIN_SLIP',          'Virtual NIN slip generation',                     1500.00),
('NIN Regular (Phone)',  'NIN_REGULAR_PHONE',  'Regular NIN retrieved via phone number',          1200.00),
('NIN Standard (Phone)', 'NIN_STANDARD_PHONE', 'Standard NIN retrieved via phone number',         1800.00),
('NIN Premium (Phone)',  'NIN_PREMIUM_PHONE',  'Premium NIN retrieved via phone number',          3000.00);


-- =========================================================
-- SEED DATA: Demo admin account
-- Email:    admin@instantipe.com.ng
-- Password: Admin@12345
-- =========================================================
INSERT IGNORE INTO `users` (`full_name`, `email`, `phone`, `password`, `role`, `status`) VALUES
('System Administrator', 'admin@instantipe.com.ng', '08000000000',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

INSERT IGNORE INTO `wallets` (`user_id`, `balance`) VALUES (1, 0.00);


COMMIT;
