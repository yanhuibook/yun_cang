-- ============================================================================
-- 002_rbac_role_rule.sql
-- S2 / P8 RBAC 接线（2026-11-27）
--
-- 背景：S1 建的 RBAC 三表（yc_role / yc_rule / yc_admin_role）缺「角色 → 节点」
--       关联，导致交接文档描述的判定链
--       admin_id → yc_admin_role → yc_role → yc_rule
--       在 role → rule 这一环断开：非超管角色无处授权。
--       本迁移补 1 张关联表（纯新增，不改动任何已有表与数据）。
-- 执行：php think migrate
-- 回滚：DROP TABLE yc_role_rule;（或从迁移前备份还原，见 .backup/yun_cang_before_role_rule.sql）
-- 前置：已备份
-- ============================================================================

SET NAMES utf8mb4;

-- 关联表用物理删除（软删除对多对多无意义），只保留 created_at，与 yc_admin_role 一致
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
