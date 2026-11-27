-- 云仓商品与库存管理平台 MySQL 8.4 结构（S1 治理后：表前缀 yc_、BIGINT 主键、软删除、VARCHAR 状态、RBAC）
-- 手动导入：mysql -u root -p yun_cang < database/schema.sql
-- 已有库的结构升级走 database/migrations/（php think migrate），不要重复导入本文件
--
-- 表设计规约（改结构时必须遵守）：
--   1. 表名一律带 yc_ 前缀，config/database.php 的 prefix 必须为 yc_
--   2. 主键 BIGINT UNSIGNED AUTO_INCREMENT，外键列类型必须与被引用主键一致
--   3. 必备字段 created_at、updated_at、deleted_at（软删除，NULL 表示未删）
--   4. 状态字段用 VARCHAR(20) + 应用层校验，不用 ENUM（ENUM 加值要改表）
--   5. 索引命名 uk_表_字段 / idx_表_字段 / fk_表_引用表

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `yc_admins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yc_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(64) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yc_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(64) NOT NULL,
  `name` VARCHAR(128) NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `warning_threshold` INT NOT NULL DEFAULT 10,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft' COMMENT 'draft/on_sale/off_sale，取值由应用层校验（ENUM 加值要改表，不可扩展）',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_status` (`status`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `yc_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yc_stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `change_quantity` INT NOT NULL,
  `before_quantity` INT NOT NULL,
  `after_quantity` INT NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_movements_product` (`product_id`),
  KEY `idx_movements_admin` (`admin_id`),
  KEY `idx_movements_created` (`created_at`),
  CONSTRAINT `fk_movements_product` FOREIGN KEY (`product_id`) REFERENCES `yc_products` (`id`),
  CONSTRAINT `fk_movements_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yc_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yc_operation_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `action` VARCHAR(64) NOT NULL,
  `target_type` VARCHAR(64) NOT NULL,
  `target_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `detail` TEXT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_logs_admin` (`admin_id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RBAC 三表
CREATE TABLE IF NOT EXISTS `yc_role` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(64) NOT NULL COMMENT '角色名称',
  `code` VARCHAR(64) NOT NULL COMMENT '角色标识，权限判断用',
  `remark` VARCHAR(255) NULL DEFAULT NULL,
  `sort` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'enabled' COMMENT 'enabled/disabled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色';

CREATE TABLE IF NOT EXISTS `yc_rule` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '父节点，0 为根',
  `title` VARCHAR(64) NOT NULL COMMENT '节点标题',
  `node` VARCHAR(255) NOT NULL COMMENT '权限节点，如 product/index',
  `type` VARCHAR(20) NOT NULL DEFAULT 'menu' COMMENT 'menu/action',
  `sort` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'enabled' COMMENT 'enabled/disabled',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rule_node` (`node`),
  KEY `idx_rule_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='权限节点';

-- 关联表用物理删除（软删除对多对多无意义），故只保留 created_at
CREATE TABLE IF NOT EXISTS `yc_admin_role` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_role_pair` (`admin_id`, `role_id`),
  KEY `idx_admin_role_role` (`role_id`),
  CONSTRAINT `fk_admin_role_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admin_role_role` FOREIGN KEY (`role_id`) REFERENCES `yc_role` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员-角色';

-- 角色-权限节点（S2 / P8 通过 migrations/002 补上：没有它，非超管角色无处授权）
CREATE TABLE IF NOT EXISTS `yc_role_rule` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `rule_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_rule_pair` (`role_id`, `rule_id`),
  KEY `idx_role_rule_rule` (`rule_id`),
  CONSTRAINT `fk_role_rule_role` FOREIGN KEY (`role_id`) REFERENCES `yc_role` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_rule_rule` FOREIGN KEY (`rule_id`) REFERENCES `yc_rule` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色-权限节点';

-- 分类种子数据（六项）
INSERT IGNORE INTO `yc_categories` (`name`) VALUES
  ('数码配件'),
  ('电脑外设'),
  ('影音设备'),
  ('显示设备'),
  ('智能家居'),
  ('网络设备');

-- 系统设置默认值（default_category_id 指向 数码配件）
INSERT INTO `yc_settings` (`setting_key`, `setting_value`) VALUES
  ('platform_name', '云仓商品库存管理平台'),
  ('default_warning_threshold', '10'),
  ('notification_enabled', '0'),
  ('default_category_id', (SELECT `id` FROM `yc_categories` WHERE `name` = '数码配件' LIMIT 1)),
  ('operation_log_retention_days', '90'),
  ('low_stock_email_enabled', '0'),
  ('low_stock_email_recipients', ''),
  ('low_stock_email_send_time', '09:00')
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

-- 超级管理员角色（管理员与角色的绑定在 admin:bootstrap / 后续 S2 中完成）
INSERT IGNORE INTO `yc_role` (`name`, `code`, `remark`, `sort`, `status`)
  VALUES ('超级管理员', 'super', '拥有全部权限节点', 0, 'enabled');
