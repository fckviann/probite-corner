-- ============================================================================
-- Probite Corner - Restaurant Food Ordering Web Application
-- Database Schema (MySQL 8.0+ / MariaDB 10.4+ XAMPP Compatible)
-- Charset: utf8mb4 / utf8mb4_unicode_ci | Engine: InnoDB
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `probite_corner`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `probite_corner`;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `daily_queue_sequences`;
DROP TABLE IF EXISTS `product_labels`;
DROP TABLE IF EXISTS `labels`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `display_name` VARCHAR(80) NOT NULL,
    `role` ENUM('Owner', 'Staff') NOT NULL,
    `pin_hash` VARCHAR(255) NOT NULL,
    `avatar_path` VARCHAR(255) NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_users_active_role` (`is_active`, `role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `is_beverage` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_sort` (`sort_order`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `code` VARCHAR(20) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `price` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `availability` ENUM('Tersedia', 'Sold Out') NOT NULL DEFAULT 'Tersedia',
    `protein_g` DECIMAL(6,2) NULL DEFAULT NULL,
    `calories_kcal` INT UNSIGNED NULL DEFAULT NULL,
    `added_sugar_g` DECIMAL(5,2) NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_code` (`code`),
    KEY `idx_products_catalog` (`deleted_at`, `category_id`, `name`),
    KEY `idx_products_availability` (`deleted_at`, `availability`),
    KEY `idx_products_name` (`name`),
    CONSTRAINT `fk_products_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `labels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(60) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_labels_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_labels` (
    `product_id` INT UNSIGNED NOT NULL,
    `label_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`product_id`, `label_id`),
    KEY `idx_product_labels_label` (`label_id`),
    CONSTRAINT `fk_pl_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pl_label`
        FOREIGN KEY (`label_id`) REFERENCES `labels` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `daily_queue_sequences` (
    `queue_date` DATE NOT NULL,
    `last_number` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`queue_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_code` VARCHAR(32) NOT NULL,
    `order_date` DATE NOT NULL,
    `queue_number` VARCHAR(10) NOT NULL,
    `idempotency_key` VARCHAR(64) NOT NULL,
    `customer_name` VARCHAR(100) NOT NULL,
    `whatsapp` VARCHAR(20) NULL DEFAULT NULL,
    `subtotal` INT UNSIGNED NOT NULL,
    `tax_rate` DECIMAL(5,4) NOT NULL DEFAULT 0.1000,
    `tax_amount` INT UNSIGNED NOT NULL,
    `total` INT UNSIGNED NOT NULL,
    `payment_method` ENUM('Bayar di Kasir', 'Bayar di Tempat') NOT NULL,
    `payment_status` ENUM('Belum Dibayar', 'Lunas') NOT NULL DEFAULT 'Belum Dibayar',
    `order_status` ENUM('Baru', 'Diproses', 'Siap', 'Disajikan', 'Dibatalkan') NOT NULL DEFAULT 'Baru',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_code` (`order_code`),
    UNIQUE KEY `uq_orders_date_queue` (`order_date`, `queue_number`),
    UNIQUE KEY `uq_orders_idempotency` (`idempotency_key`),
    KEY `idx_orders_date_status` (`order_date`, `order_status`),
    KEY `idx_orders_date_created` (`order_date`, `created_at`),
    KEY `idx_orders_status` (`order_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `product_code_snapshot` VARCHAR(20) NOT NULL,
    `product_name_snapshot` VARCHAR(120) NOT NULL,
    `unit_price_snapshot` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `note` VARCHAR(255) NULL DEFAULT NULL,
    `line_subtotal` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_product` (`product_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
