-- ============================================================================
-- 001_prefix_and_schema_upgrade.sql
-- S1 数据库治理（2026-11-27）
--
-- 内容：表前缀 yc_ / 主键升 BIGINT UNSIGNED / 补审计与软删除字段 /
--       products.status 由 ENUM 改 VARCHAR(20) / 新增 RBAC 三表
-- 执行：php think migrate（已应用记录写入 database/migrations/applied.log）
-- 回滚：用迁移前备份还原。DDL 不支持事务，中途失败请先从备份还原再重跑
-- 前置：必须已完成备份（本机备份见 .backup/yun_cang_before_prefix.sql 或用户自助备份）
-- ============================================================================

SET NAMES utf8mb4;

-- 1. 先摘掉外键：改列类型与外键列类型不一致会直接报错
ALTER TABLE `products` DROP FOREIGN KEY `fk_products_category`;
ALTER TABLE `stock_movements` DROP FOREIGN KEY `fk_movements_product`;
ALTER TABLE `stock_movements` DROP FOREIGN KEY `fk_movements_admin`;
ALTER TABLE `operation_logs` DROP FOREIGN KEY `fk_logs_admin`;

-- 2. 六张业务表统一加 yc_ 前缀（查询侧不用改：Db::name() 与 join() 自动补前缀）
RENAME TABLE
  `admins` TO `yc_admins`,
  `categories` TO `yc_categories`,
  `products` TO `yc_products`,
  `stock_movements` TO `yc_stock_movements`,
  `settings` TO `yc_settings`,
  `operation_logs` TO `yc_operation_logs`;

-- 3. 主键与参照列统一 BIGINT UNSIGNED，补齐审计字段与软删除字段
ALTER TABLE `yc_admins`
  MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

ALTER TABLE `yc_categories`
  MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

ALTER TABLE `yc_products`
  MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  MODIFY COLUMN `category_id` BIGINT UNSIGNED NOT NULL,
  MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'draft' COMMENT 'draft/on_sale/off_sale，取值由应用层校验（ENUM 加值要改表，不可扩展）',
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

ALTER TABLE `yc_stock_movements`
  MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  MODIFY COLUMN `product_id` BIGINT UNSIGNED NOT NULL,
  MODIFY COLUMN `admin_id` BIGINT UNSIGNED NOT NULL,
  ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`,
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

ALTER TABLE `yc_operation_logs`
  MODIFY COLUMN `admin_id` BIGINT UNSIGNED NOT NULL,
  MODIFY COLUMN `target_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`,
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

ALTER TABLE `yc_settings`
  ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `setting_value`,
  ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`;

-- 4. 索引命名规范：外键索引统一叫 idx_movements_admin
-- 只补建规范命名的索引，不假设旧索引名还在：
-- 实测「删外键时 InnoDB 隐式创建的索引导致的删除行为」在不同来源的库上不一致
-- （线上库随外键一起消失，从 mysqldump 还原的库会保留成显式索引）。
-- 若旧库是从 dump 还原的，可能同时留下一个冗余的 fk_movements_admin 索引，
-- 不影响正确性；确认后可手工 ALTER TABLE yc_stock_movements DROP INDEX fk_movements_admin。
ALTER TABLE `yc_stock_movements` ADD INDEX `idx_movements_admin` (`admin_id`);

-- 5. RBAC 三表（D3：现在就建，权限校验可后置）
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
  KEY `idx_admin_role_role` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员-角色';

-- 6. 恢复外键（类型已对齐）
ALTER TABLE `yc_products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `yc_categories` (`id`);

ALTER TABLE `yc_stock_movements`
  ADD CONSTRAINT `fk_movements_product` FOREIGN KEY (`product_id`) REFERENCES `yc_products` (`id`),
  ADD CONSTRAINT `fk_movements_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`);

ALTER TABLE `yc_operation_logs`
  ADD CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`);

ALTER TABLE `yc_admin_role`
  ADD CONSTRAINT `fk_admin_role_admin` FOREIGN KEY (`admin_id`) REFERENCES `yc_admins` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_admin_role_role` FOREIGN KEY (`role_id`) REFERENCES `yc_role` (`id`) ON DELETE CASCADE;

-- 7. 种子：建超级管理员角色，并把升级前已存在的管理员纳入，避免升级后把自己锁在门外
INSERT IGNORE INTO `yc_role` (`name`, `code`, `remark`, `sort`, `status`)
  VALUES ('超级管理员', 'super', '升级迁移生成：拥有全部权限节点', 0, 'enabled');

INSERT IGNORE INTO `yc_admin_role` (`admin_id`, `role_id`)
  SELECT a.`id`, r.`id` FROM `yc_admins` a JOIN `yc_role` r ON r.`code` = 'super' WHERE a.`deleted_at` IS NULL;
