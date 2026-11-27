-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- 主机： 127.0.0.1:3306
-- 生成日期： 2026-11-27 12:49:32
-- 服务器版本： 8.4.7
-- PHP 版本： 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `yun_cang`
--

-- --------------------------------------------------------

--
-- 表的结构 `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `created_at`, `updated_at`) VALUES
(1, 'songxian', '$2y$10$4RQMe6nyBH61qY1dze44dO0n6N53SlO9/oPOHuZ6U5MDSmKXmp1ca', '2026-11-27 15:17:06', '2026-11-27 15:17:06');

-- --------------------------------------------------------

--
-- 表的结构 `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, '数码配件', '2026-11-27 14:45:39', '2026-11-27 14:45:39'),
(2, '电脑外设', '2026-11-27 14:45:39', '2026-11-27 14:45:39'),
(3, '影音设备', '2026-11-27 14:45:39', '2026-11-27 14:45:39'),
(4, '显示设备', '2026-11-27 14:45:39', '2026-11-27 14:45:39'),
(5, '智能家居', '2026-11-27 14:45:39', '2026-11-27 14:45:39'),
(6, '网络设备', '2026-11-27 14:45:39', '2026-11-27 14:45:39');

-- --------------------------------------------------------

--
-- 表的结构 `operation_logs`
--

DROP TABLE IF EXISTS `operation_logs`;
CREATE TABLE IF NOT EXISTS `operation_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` int UNSIGNED NOT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int UNSIGNED DEFAULT NULL,
  `detail` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_admin` (`admin_id`),
  KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `operation_logs`
--

INSERT INTO `operation_logs` (`id`, `admin_id`, `action`, `target_type`, `target_id`, `detail`, `ip`, `created_at`) VALUES
(1, 1, 'product.create', 'product', 1, '{\"name\":\"测试商品A\",\"sku\":\"00001\"}', '127.0.0.1', '2026-11-27 15:32:55'),
(2, 1, 'product.create', 'product', 2, '{\"name\":\"测试商品BBB\",\"sku\":\"ghj0001\"}', '127.0.0.1', '2026-11-27 15:33:46'),
(3, 1, 'product.update', 'product', 2, '{\"name\":\"测试商品BBB\"}', '127.0.0.1', '2026-11-27 15:42:12'),
(4, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:48:14'),
(5, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:48:35'),
(6, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:48:56'),
(7, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:49:06'),
(8, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:49:20'),
(9, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:49:36'),
(10, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:49:43'),
(11, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:49:48'),
(12, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:50:00'),
(13, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:50:39'),
(14, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:51:14'),
(15, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:51:40'),
(16, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:51:58'),
(17, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:52:06'),
(18, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:52:29'),
(19, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:54:01'),
(20, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:54:06'),
(21, 1, 'settings.save', 'settings', NULL, '{\"keys\":[\"platform_name\",\"default_warning_threshold\",\"notification_enabled\",\"default_category_id\",\"operation_log_retention_days\",\"low_stock_email_enabled\",\"low_stock_email_recipients\",\"low_stock_email_send_time\"]}', '127.0.0.1', '2026-11-27 15:54:10'),
(22, 1, 'settings.save', 'settings', NULL, '{\"keys\":[]}', '127.0.0.1', '2026-11-27 15:54:13');

-- --------------------------------------------------------

--
-- 表的结构 `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` int UNSIGNED NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_quantity` int NOT NULL DEFAULT '0',
  `warning_threshold` int NOT NULL DEFAULT '10',
  `status` enum('draft','on_sale','off_sale') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category_id`, `description`, `price`, `stock_quantity`, `warning_threshold`, `status`, `created_at`, `updated_at`) VALUES
(1, '00001', '测试商品A', 1, '测试商品测试商品测试商品测试商品测试商品', 8.00, 5, 10, 'on_sale', '2026-11-27 15:32:55', '2026-11-27 15:32:55'),
(2, 'ghj0001', '测试商品BBB', 2, '', 11.50, 20, 10, 'on_sale', '2026-11-27 15:33:46', '2026-11-27 15:33:46');

-- --------------------------------------------------------

--
-- 表的结构 `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('default_category_id', '2', '2026-11-27 15:51:58'),
('default_warning_threshold', '5', '2026-11-27 15:52:29'),
('low_stock_email_enabled', '0', '2026-11-27 14:45:39'),
('low_stock_email_recipients', '', '2026-11-27 14:45:39'),
('low_stock_email_send_time', '09:00', '2026-11-27 14:45:39'),
('notification_enabled', '0', '2026-11-27 14:45:39'),
('operation_log_retention_days', '70', '2026-11-27 15:54:09'),
('platform_name', '云仓商品库存管理平台', '2026-11-27 14:45:39');

-- --------------------------------------------------------

--
-- 表的结构 `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` int UNSIGNED NOT NULL,
  `admin_id` int UNSIGNED NOT NULL,
  `change_quantity` int NOT NULL,
  `before_quantity` int NOT NULL,
  `after_quantity` int NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_movements_product` (`product_id`),
  KEY `idx_movements_created` (`created_at`),
  KEY `fk_movements_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 限制导出的表
--

--
-- 限制表 `operation_logs`
--
ALTER TABLE `operation_logs`
  ADD CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`);

--
-- 限制表 `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- 限制表 `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_movements_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`),
  ADD CONSTRAINT `fk_movements_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
