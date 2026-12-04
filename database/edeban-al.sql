/*
 Navicat Premium Dump SQL

 Source Server         : localhost
 Source Server Type    : MySQL
 Source Server Version : 100432 (10.4.32-MariaDB)
 Source Host           : localhost:3306
 Source Schema         : edeban-al

 Target Server Type    : MySQL
 Target Server Version : 100432 (10.4.32-MariaDB)
 File Encoding         : 65001

 Date: 04/12/2026 22:36:39
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for attachments
-- ----------------------------
DROP TABLE IF EXISTS `attachments`;
CREATE TABLE `attachments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `attachable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachable_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `disk` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local',
  `path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `size` bigint UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` bigint UNSIGNED NULL DEFAULT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `attachments_attachable_type_attachable_id_index`(`attachable_type` ASC, `attachable_id` ASC) USING BTREE,
  INDEX `attachments_uploaded_by_foreign`(`uploaded_by` ASC) USING BTREE,
  CONSTRAINT `attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of attachments
-- ----------------------------

-- ----------------------------
-- Table structure for attributions
-- ----------------------------
DROP TABLE IF EXISTS `attributions`;
CREATE TABLE `attributions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `marketer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `source` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'link',
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'attributed',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `attributions_order_id_unique`(`order_id` ASC) USING BTREE,
  INDEX `attributions_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `attributions_marketer_id_status_index`(`marketer_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `attributions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `attributions_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `attributions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of attributions
-- ----------------------------

-- ----------------------------
-- Table structure for audit_logs
-- ----------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `action` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `auditable_id` bigint UNSIGNED NULL DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `audit_logs_user_id_foreign`(`user_id` ASC) USING BTREE,
  INDEX `audit_logs_auditable_type_auditable_id_index`(`auditable_type` ASC, `auditable_id` ASC) USING BTREE,
  INDEX `audit_logs_module_action_created_at_index`(`module` ASC, `action` ASC, `created_at` ASC) USING BTREE,
  INDEX `audit_logs_action_index`(`action` ASC) USING BTREE,
  INDEX `audit_logs_module_index`(`module` ASC) USING BTREE,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of audit_logs
-- ----------------------------
INSERT INTO `audit_logs` VALUES (1, 1, 'product.updated', 'catalog', 'App\\Models\\Product', 3, '{\"image_path\":null,\"description\":\"\\u0633\\u0627\\u0645\\u0627\\u0646\\u0647 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0628\\u0631\\u0627\\u06cc \\u0631\\u0633\\u062a\\u0648\\u0631\\u0627\\u0646:\\n\\u2022 \\u0645\\u0646\\u0648\\u06cc \\u062f\\u06cc\\u062c\\u06cc\\u062a\\u0627\\u0644 \\u0628\\u0627 \\u062a\\u0635\\u0627\\u0648\\u06cc\\u0631 \\u0648 \\u0642\\u06cc\\u0645\\u062a\\n\\u2022 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0645\\u0634\\u062a\\u0631\\u06cc\\n\\u2022 \\u067e\\u0646\\u0644 \\u0645\\u062f\\u06cc\\u0631\\u06cc\\u062a \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u0647\\u0627 \\u0648 \\u0622\\u0634\\u067e\\u0632\\u062e\\u0627\\u0646\\u0647\\n\\u2022 \\u06af\\u0632\\u0627\\u0631\\u0634 \\u0641\\u0631\\u0648\\u0634 \\u0631\\u0648\\u0632\\u0627\\u0646\\u0647\\n\\u2022 QR \\u06a9\\u062f \\u0645\\u0646\\u0648 \\u0628\\u0631\\u0627\\u06cc \\u0645\\u06cc\\u0632\\u0647\\u0627\",\"updated_at\":\"2026-12-04T15:13:40.000000Z\"}', '{\"image_path\":\"storage\\/products\\/9QSZomShswXzBbnZ3uWYoipYeIs9UJ2iIYi2Lis3.jpg\",\"description\":\"\\u0633\\u0627\\u0645\\u0627\\u0646\\u0647 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0628\\u0631\\u0627\\u06cc \\u0631\\u0633\\u062a\\u0648\\u0631\\u0627\\u0646:\\r\\n\\u2022 \\u0645\\u0646\\u0648\\u06cc \\u062f\\u06cc\\u062c\\u06cc\\u062a\\u0627\\u0644 \\u0628\\u0627 \\u062a\\u0635\\u0627\\u0648\\u06cc\\u0631 \\u0648 \\u0642\\u06cc\\u0645\\u062a\\r\\n\\u2022 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0645\\u0634\\u062a\\u0631\\u06cc\\r\\n\\u2022 \\u067e\\u0646\\u0644 \\u0645\\u062f\\u06cc\\u0631\\u06cc\\u062a \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u0647\\u0627 \\u0648 \\u0622\\u0634\\u067e\\u0632\\u062e\\u0627\\u0646\\u0647\\r\\n\\u2022 \\u06af\\u0632\\u0627\\u0631\\u0634 \\u0641\\u0631\\u0648\\u0634 \\u0631\\u0648\\u0632\\u0627\\u0646\\u0647\\r\\n\\u2022 QR \\u06a9\\u062f \\u0645\\u0646\\u0648 \\u0628\\u0631\\u0627\\u06cc \\u0645\\u06cc\\u0632\\u0647\\u0627\",\"updated_at\":\"2026-12-04 21:48:42\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 21:48:42', '2026-12-04 21:48:42');

-- ----------------------------
-- Table structure for cache
-- ----------------------------
DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache`  (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`) USING BTREE,
  INDEX `cache_expiration_index`(`expiration` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of cache
-- ----------------------------
INSERT INTO `cache` VALUES ('idehban-almas-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b', 'i:1;', 1796399922);
INSERT INTO `cache` VALUES ('idehban-almas-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b:timer', 'i:1796399922;', 1796399922);

-- ----------------------------
-- Table structure for cache_locks
-- ----------------------------
DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks`  (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`) USING BTREE,
  INDEX `cache_locks_expiration_index`(`expiration` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of cache_locks
-- ----------------------------

-- ----------------------------
-- Table structure for campaigns
-- ----------------------------
DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `campaigns_slug_unique`(`slug` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of campaigns
-- ----------------------------
INSERT INTO `campaigns` VALUES (1, 'کمپین نوروز ۱۴۰۵', 'nowruz1405', 'کمپین تخفیف نوروزی — کد معرف NOWRUZ1405 در فرم سفارش آنلاین', '2026-11-29 18:43:40', '2026-12-29 18:43:40', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for commission_rules
-- ----------------------------
DROP TABLE IF EXISTS `commission_rules`;
CREATE TABLE `commission_rules`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` tinyint UNSIGNED NOT NULL,
  `rate` decimal(6, 2) NOT NULL,
  `valid_from` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `valid_to` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `commission_rules_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `commission_rules_level_is_active_index`(`level` ASC, `is_active` ASC) USING BTREE,
  INDEX `commission_rules_is_active_index`(`is_active` ASC) USING BTREE,
  CONSTRAINT `commission_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of commission_rules
-- ----------------------------
INSERT INTO `commission_rules` VALUES (1, 'فروش مستقیم — نرخ پایه', 0, 10.00, '2026-12-04 18:43:44', NULL, 1, 'نسخه اول — تغییر نرخ فقط با رکورد جدید و تاریخ اعتبار', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `commission_rules` VALUES (2, 'چندسطحی — سطح ۱', 1, 5.00, '2026-12-04 18:43:44', NULL, 0, 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `commission_rules` VALUES (3, 'چندسطحی — سطح ۲', 2, 3.00, '2026-12-04 18:43:44', NULL, 0, 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for commissions
-- ----------------------------
DROP TABLE IF EXISTS `commissions`;
CREATE TABLE `commissions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `marketer_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `rule_id` bigint UNSIGNED NOT NULL,
  `level` tinyint UNSIGNED NOT NULL,
  `rate` decimal(6, 2) NOT NULL,
  `base_amount` bigint UNSIGNED NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `hold_until` timestamp NULL DEFAULT NULL,
  `payable_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint UNSIGNED NULL DEFAULT NULL,
  `reason` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `commissions_payment_id_level_unique`(`payment_id` ASC, `level` ASC) USING BTREE,
  UNIQUE INDEX `commissions_code_unique`(`code` ASC) USING BTREE,
  INDEX `commissions_order_id_foreign`(`order_id` ASC) USING BTREE,
  INDEX `commissions_customer_id_foreign`(`customer_id` ASC) USING BTREE,
  INDEX `commissions_rule_id_foreign`(`rule_id` ASC) USING BTREE,
  INDEX `commissions_approved_by_foreign`(`approved_by` ASC) USING BTREE,
  INDEX `commissions_marketer_id_status_index`(`marketer_id` ASC, `status` ASC) USING BTREE,
  INDEX `commissions_status_index`(`status` ASC) USING BTREE,
  CONSTRAINT `commissions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `commissions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `commissions_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `commissions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `commissions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `commissions_rule_id_foreign` FOREIGN KEY (`rule_id`) REFERENCES `commission_rules` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of commissions
-- ----------------------------

-- ----------------------------
-- Table structure for contract_items
-- ----------------------------
DROP TABLE IF EXISTS `contract_items`;
CREATE TABLE `contract_items`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `contract_items_contract_id_foreign`(`contract_id` ASC) USING BTREE,
  CONSTRAINT `contract_items_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of contract_items
-- ----------------------------

-- ----------------------------
-- Table structure for contracts
-- ----------------------------
DROP TABLE IF EXISTS `contracts`;
CREATE TABLE `contracts`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint UNSIGNED NULL DEFAULT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` bigint UNSIGNED NOT NULL,
  `payment_terms` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `start_date` date NOT NULL,
  `end_date` date NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `signed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `contracts_code_unique`(`code` ASC) USING BTREE,
  INDEX `contracts_order_id_foreign`(`order_id` ASC) USING BTREE,
  INDEX `contracts_customer_id_foreign`(`customer_id` ASC) USING BTREE,
  INDEX `contracts_created_by_foreign`(`created_by` ASC) USING BTREE,
  CONSTRAINT `contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `contracts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `contracts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of contracts
-- ----------------------------

-- ----------------------------
-- Table structure for customer_activities
-- ----------------------------
DROP TABLE IF EXISTS `customer_activities`;
CREATE TABLE `customer_activities`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `outcome` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `next_follow_up_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `customer_activities_user_id_next_follow_up_at_index`(`user_id` ASC, `next_follow_up_at` ASC) USING BTREE,
  INDEX `customer_activities_customer_id_occurred_at_index`(`customer_id` ASC, `occurred_at` ASC) USING BTREE,
  CONSTRAINT `customer_activities_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `customer_activities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of customer_activities
-- ----------------------------

-- ----------------------------
-- Table structure for customer_contacts
-- ----------------------------
DROP TABLE IF EXISTS `customer_contacts`;
CREATE TABLE `customer_contacts`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint UNSIGNED NOT NULL,
  `full_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `mobile` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `customer_contacts_customer_id_foreign`(`customer_id` ASC) USING BTREE,
  CONSTRAINT `customer_contacts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of customer_contacts
-- ----------------------------

-- ----------------------------
-- Table structure for customer_feedback
-- ----------------------------
DROP TABLE IF EXISTS `customer_feedback`;
CREATE TABLE `customer_feedback`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NULL DEFAULT NULL,
  `project_id` bigint UNSIGNED NULL DEFAULT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `customer_feedback_project_id_unique`(`project_id` ASC) USING BTREE,
  INDEX `customer_feedback_order_id_foreign`(`order_id` ASC) USING BTREE,
  INDEX `customer_feedback_customer_id_created_at_index`(`customer_id` ASC, `created_at` ASC) USING BTREE,
  CONSTRAINT `customer_feedback_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `customer_feedback_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `customer_feedback_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of customer_feedback
-- ----------------------------

-- ----------------------------
-- Table structure for customer_notes
-- ----------------------------
DROP TABLE IF EXISTS `customer_notes`;
CREATE TABLE `customer_notes`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint UNSIGNED NOT NULL,
  `author_id` bigint UNSIGNED NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `customer_notes_author_id_foreign`(`author_id` ASC) USING BTREE,
  INDEX `customer_notes_customer_id_created_at_index`(`customer_id` ASC, `created_at` ASC) USING BTREE,
  CONSTRAINT `customer_notes_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `customer_notes_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of customer_notes
-- ----------------------------

-- ----------------------------
-- Table structure for customers
-- ----------------------------
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'individual',
  `display_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `national_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `economic_code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `registration_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `mobile` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `business_field` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `city` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `socials` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `acquisition_source` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `referrer_user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `owner_user_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `converted_lead_id` bigint UNSIGNED NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `customers_code_unique`(`code` ASC) USING BTREE,
  UNIQUE INDEX `customers_mobile_unique`(`mobile` ASC) USING BTREE,
  UNIQUE INDEX `customers_user_id_unique`(`user_id` ASC) USING BTREE,
  INDEX `customers_referrer_user_id_foreign`(`referrer_user_id` ASC) USING BTREE,
  INDEX `customers_owner_user_id_status_index`(`owner_user_id` ASC, `status` ASC) USING BTREE,
  INDEX `customers_status_index`(`status` ASC) USING BTREE,
  CONSTRAINT `customers_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `customers_referrer_user_id_foreign` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of customers
-- ----------------------------

-- ----------------------------
-- Table structure for departments
-- ----------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_id` bigint UNSIGNED NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `departments_code_unique`(`code` ASC) USING BTREE,
  INDEX `departments_parent_id_foreign`(`parent_id` ASC) USING BTREE,
  INDEX `departments_manager_id_foreign`(`manager_id` ASC) USING BTREE,
  CONSTRAINT `departments_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `departments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of departments
-- ----------------------------
INSERT INTO `departments` VALUES (1, NULL, 'مدیریت', 'management', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (2, NULL, 'فروش', 'sales', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (3, NULL, 'بازاریابی', 'marketing', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (4, NULL, 'پشتیبانی', 'support', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (5, NULL, 'فنی', 'tech', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (6, NULL, 'توسعه نرم‌افزار', 'software_dev', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (7, NULL, 'محتوا', 'content', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (8, NULL, 'تبلیغات', 'ads', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (9, NULL, 'مالی', 'finance', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `departments` VALUES (10, NULL, 'کنترل کیفیت', 'qa', NULL, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for discounts
-- ----------------------------
DROP TABLE IF EXISTS `discounts`;
CREATE TABLE `discounts`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `value` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NULL DEFAULT NULL,
  `plan_id` bigint UNSIGNED NULL DEFAULT NULL,
  `starts_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `ends_at` timestamp NULL DEFAULT NULL,
  `max_uses` int UNSIGNED NULL DEFAULT NULL,
  `used_count` int UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `discounts_product_id_foreign`(`product_id` ASC) USING BTREE,
  INDEX `discounts_plan_id_foreign`(`plan_id` ASC) USING BTREE,
  INDEX `discounts_approved_by_foreign`(`approved_by` ASC) USING BTREE,
  CONSTRAINT `discounts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `discounts_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `product_plans` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `discounts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of discounts
-- ----------------------------

-- ----------------------------
-- Table structure for employee_profiles
-- ----------------------------
DROP TABLE IF EXISTS `employee_profiles`;
CREATE TABLE `employee_profiles`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `personnel_code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `position_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `employment_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `hired_at` date NULL DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `employee_profiles_user_id_unique`(`user_id` ASC) USING BTREE,
  UNIQUE INDEX `employee_profiles_personnel_code_unique`(`personnel_code` ASC) USING BTREE,
  CONSTRAINT `employee_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of employee_profiles
-- ----------------------------

-- ----------------------------
-- Table structure for failed_jobs
-- ----------------------------
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `failed_jobs_uuid_unique`(`uuid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of failed_jobs
-- ----------------------------

-- ----------------------------
-- Table structure for financial_categories
-- ----------------------------
DROP TABLE IF EXISTS `financial_categories`;
CREATE TABLE `financial_categories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'expense',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `financial_categories_parent_id_foreign`(`parent_id` ASC) USING BTREE,
  INDEX `financial_categories_type_is_active_index`(`type` ASC, `is_active` ASC) USING BTREE,
  CONSTRAINT `financial_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `financial_categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 14 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of financial_categories
-- ----------------------------
INSERT INTO `financial_categories` VALUES (1, NULL, 'وصولی فروش و قرارداد', 'income', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (2, NULL, 'هزینه پروژه', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (3, NULL, 'پرداخت پورسانت به بازاریاب', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (4, 2, 'زیرساخت و سرور', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (5, 2, 'نرم‌افزار و لایسنس', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (6, 2, 'پیمانکار', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (7, 2, 'سفر و نصب', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (8, NULL, 'هزینه عمومی (سربار)', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (9, 8, 'اجاره', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (10, 8, 'حقوق و دستمزد', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (11, 8, 'تبلیغات', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (12, 8, 'متفرقه', 'expense', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `financial_categories` VALUES (13, NULL, 'درآمد متفرقه', 'income', 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for financial_transactions
-- ----------------------------
DROP TABLE IF EXISTS `financial_transactions`;
CREATE TABLE `financial_transactions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint UNSIGNED NULL DEFAULT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `ref_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `ref_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `financial_transactions_ref_type_ref_id_unique`(`ref_type` ASC, `ref_id` ASC) USING BTREE,
  INDEX `financial_transactions_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `financial_transactions_type_occurred_at_index`(`type` ASC, `occurred_at` ASC) USING BTREE,
  INDEX `financial_transactions_category_id_index`(`category_id` ASC) USING BTREE,
  CONSTRAINT `financial_transactions_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `financial_categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `financial_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of financial_transactions
-- ----------------------------

-- ----------------------------
-- Table structure for job_assignments
-- ----------------------------
DROP TABLE IF EXISTS `job_assignments`;
CREATE TABLE `job_assignments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_description_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `supervisor_id` bigint UNSIGNED NULL DEFAULT NULL,
  `started_at` date NOT NULL,
  `ended_at` date NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `job_assignments_job_description_id_foreign`(`job_description_id` ASC) USING BTREE,
  INDEX `job_assignments_supervisor_id_foreign`(`supervisor_id` ASC) USING BTREE,
  INDEX `job_assignments_user_id_status_index`(`user_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `job_assignments_job_description_id_foreign` FOREIGN KEY (`job_description_id`) REFERENCES `job_descriptions` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `job_assignments_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `job_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of job_assignments
-- ----------------------------

-- ----------------------------
-- Table structure for job_batches
-- ----------------------------
DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches`  (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `cancelled_at` int NULL DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of job_batches
-- ----------------------------

-- ----------------------------
-- Table structure for job_descriptions
-- ----------------------------
DROP TABLE IF EXISTS `job_descriptions`;
CREATE TABLE `job_descriptions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kpi_measure` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `schedule_note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `job_descriptions_department_id_foreign`(`department_id` ASC) USING BTREE,
  INDEX `job_descriptions_role_id_foreign`(`role_id` ASC) USING BTREE,
  CONSTRAINT `job_descriptions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `job_descriptions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of job_descriptions
-- ----------------------------

-- ----------------------------
-- Table structure for jobs
-- ----------------------------
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED NULL DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `jobs_queue_index`(`queue` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of jobs
-- ----------------------------

-- ----------------------------
-- Table structure for lead_histories
-- ----------------------------
DROP TABLE IF EXISTS `lead_histories`;
CREATE TABLE `lead_histories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lead_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `from_status_id` bigint UNSIGNED NULL DEFAULT NULL,
  `to_status_id` bigint UNSIGNED NULL DEFAULT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `lead_histories_user_id_foreign`(`user_id` ASC) USING BTREE,
  INDEX `lead_histories_from_status_id_foreign`(`from_status_id` ASC) USING BTREE,
  INDEX `lead_histories_to_status_id_foreign`(`to_status_id` ASC) USING BTREE,
  INDEX `lead_histories_lead_id_occurred_at_index`(`lead_id` ASC, `occurred_at` ASC) USING BTREE,
  CONSTRAINT `lead_histories_from_status_id_foreign` FOREIGN KEY (`from_status_id`) REFERENCES `lead_statuses` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `lead_histories_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `lead_histories_to_status_id_foreign` FOREIGN KEY (`to_status_id`) REFERENCES `lead_statuses` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `lead_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of lead_histories
-- ----------------------------

-- ----------------------------
-- Table structure for lead_sources
-- ----------------------------
DROP TABLE IF EXISTS `lead_sources`;
CREATE TABLE `lead_sources`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of lead_sources
-- ----------------------------
INSERT INTO `lead_sources` VALUES (1, 'وب‌سایت', 1, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (2, 'بازاریاب/معرف', 1, 2, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (3, 'تماس سرماست', 1, 3, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (4, 'کمپین تبلیغاتی', 1, 4, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (5, 'نمایشگاه', 1, 5, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (6, 'شبکه‌های اجتماعی', 1, 6, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (7, 'توصیه مشتری', 1, 7, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_sources` VALUES (8, 'سایر', 1, 8, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for lead_statuses
-- ----------------------------
DROP TABLE IF EXISTS `lead_statuses`;
CREATE TABLE `lead_statuses`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  `is_won` tinyint(1) NOT NULL DEFAULT 0,
  `is_lost` tinyint(1) NOT NULL DEFAULT 0,
  `color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gld',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `lead_statuses_slug_unique`(`slug` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 13 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of lead_statuses
-- ----------------------------
INSERT INTO `lead_statuses` VALUES (1, 'جدید', 'new', 1, 0, 0, 'new', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (2, 'تماس اولیه', 'initial_call', 2, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (3, 'نیازسنجی', 'needs_analysis', 3, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (4, 'واجد شرایط', 'qualified', 4, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (5, 'جلسه', 'meeting', 5, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (6, 'دمو', 'demo', 6, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (7, 'پیشنهاد قیمت', 'price_proposal', 7, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (8, 'مذاکره', 'negotiation', 8, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (9, 'قرارداد', 'contract', 9, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (10, 'پرداخت', 'payment', 10, 0, 0, 'gld', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (11, 'فروش موفق', 'won', 11, 1, 0, 'ok', '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `lead_statuses` VALUES (12, 'ازدست‌رفته', 'lost', 12, 0, 1, 'dgr', '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for leads
-- ----------------------------
DROP TABLE IF EXISTS `leads`;
CREATE TABLE `leads`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `source_id` bigint UNSIGNED NULL DEFAULT NULL,
  `status_id` bigint UNSIGNED NOT NULL,
  `owner_user_id` bigint UNSIGNED NOT NULL,
  `marketer_user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `campaign_id` bigint UNSIGNED NULL DEFAULT NULL,
  `expected_product_id` bigint UNSIGNED NULL DEFAULT NULL,
  `expected_amount` bigint UNSIGNED NULL DEFAULT NULL,
  `probability` tinyint UNSIGNED NULL DEFAULT NULL,
  `loss_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `follow_up_at` timestamp NULL DEFAULT NULL,
  `converted_at` timestamp NULL DEFAULT NULL,
  `converted_customer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `leads_code_unique`(`code` ASC) USING BTREE,
  INDEX `leads_source_id_foreign`(`source_id` ASC) USING BTREE,
  INDEX `leads_status_id_foreign`(`status_id` ASC) USING BTREE,
  INDEX `leads_marketer_user_id_foreign`(`marketer_user_id` ASC) USING BTREE,
  INDEX `leads_converted_customer_id_foreign`(`converted_customer_id` ASC) USING BTREE,
  INDEX `leads_owner_user_id_status_id_index`(`owner_user_id` ASC, `status_id` ASC) USING BTREE,
  INDEX `leads_mobile_index`(`mobile` ASC) USING BTREE,
  INDEX `leads_follow_up_at_index`(`follow_up_at` ASC) USING BTREE,
  CONSTRAINT `leads_converted_customer_id_foreign` FOREIGN KEY (`converted_customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `leads_marketer_user_id_foreign` FOREIGN KEY (`marketer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `leads_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `leads_source_id_foreign` FOREIGN KEY (`source_id`) REFERENCES `lead_sources` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `leads_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `lead_statuses` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of leads
-- ----------------------------

-- ----------------------------
-- Table structure for marketers
-- ----------------------------
DROP TABLE IF EXISTS `marketers`;
CREATE TABLE `marketers`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `parent_marketer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `bank_info` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `marketers_user_id_unique`(`user_id` ASC) USING BTREE,
  UNIQUE INDEX `marketers_code_unique`(`code` ASC) USING BTREE,
  INDEX `marketers_parent_marketer_id_status_index`(`parent_marketer_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `marketers_parent_marketer_id_foreign` FOREIGN KEY (`parent_marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `marketers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of marketers
-- ----------------------------
INSERT INTO `marketers` VALUES (1, 5, NULL, 'ALM-9FNJIU', 'approved', NULL, '2026-12-04 18:43:43', '2026-12-04 18:43:43', '2026-12-04 18:43:43', '2026-12-04 18:43:43');
INSERT INTO `marketers` VALUES (2, 12, 1, 'ALM-WNHU5Y', 'approved', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `marketers` VALUES (3, 13, 1, 'ALM-Y8BLQK', 'approved', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `marketers` VALUES (4, 14, 2, 'ALM-PQR7BF', 'approved', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for migrations
-- ----------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations`  (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 18 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of migrations
-- ----------------------------
INSERT INTO `migrations` VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT INTO `migrations` VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO `migrations` VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO `migrations` VALUES (4, '2026_01_01_000001_create_roles_and_permissions', 1);
INSERT INTO `migrations` VALUES (5, '2026_01_01_000002_create_org_tables', 1);
INSERT INTO `migrations` VALUES (6, '2026_01_01_000003_create_system_tables', 1);
INSERT INTO `migrations` VALUES (7, '2026_01_01_000004_create_notifications_table', 1);
INSERT INTO `migrations` VALUES (8, '2026_01_02_000001_create_crm_tables', 1);
INSERT INTO `migrations` VALUES (9, '2026_01_03_000001_create_catalog_tables', 1);
INSERT INTO `migrations` VALUES (10, '2026_01_03_000002_create_sales_tables', 1);
INSERT INTO `migrations` VALUES (11, '2026_01_04_000001_create_mlm_tables', 1);
INSERT INTO `migrations` VALUES (12, '2026_01_05_000001_create_support_tables', 1);
INSERT INTO `migrations` VALUES (13, '2026_01_06_000001_create_project_tables', 1);
INSERT INTO `migrations` VALUES (14, '2026_01_07_000001_create_finance_tables', 1);
INSERT INTO `migrations` VALUES (15, '2026_01_08_000001_create_customer_feedback_table', 1);
INSERT INTO `migrations` VALUES (16, '2026_01_09_000001_create_site_slides_table', 1);
INSERT INTO `migrations` VALUES (17, '2026_01_10_000001_add_catalog_media_and_price_delete_permission', 2);

-- ----------------------------
-- Table structure for notifications
-- ----------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications`  (
  `id` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint UNSIGNED NOT NULL,
  `data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `notifications_notifiable_type_notifiable_id_index`(`notifiable_type` ASC, `notifiable_id` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of notifications
-- ----------------------------

-- ----------------------------
-- Table structure for order_items
-- ----------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `product_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` bigint UNSIGNED NULL DEFAULT NULL,
  `plan_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `unit_price` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT 1,
  `discount_amount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `line_total` bigint UNSIGNED NOT NULL,
  `description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `order_items_order_id_foreign`(`order_id` ASC) USING BTREE,
  INDEX `order_items_product_id_foreign`(`product_id` ASC) USING BTREE,
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of order_items
-- ----------------------------

-- ----------------------------
-- Table structure for order_status_histories
-- ----------------------------
DROP TABLE IF EXISTS `order_status_histories`;
CREATE TABLE `order_status_histories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `to_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `order_status_histories_user_id_foreign`(`user_id` ASC) USING BTREE,
  INDEX `order_status_histories_order_id_created_at_index`(`order_id` ASC, `created_at` ASC) USING BTREE,
  CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `order_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of order_status_histories
-- ----------------------------

-- ----------------------------
-- Table structure for orders
-- ----------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `registered_by` bigint UNSIGNED NULL DEFAULT NULL,
  `marketer_user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `attribution_id` bigint UNSIGNED NULL DEFAULT NULL,
  `campaign_id` bigint UNSIGNED NULL DEFAULT NULL,
  `source` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'site',
  `ref_code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'under_review',
  `total_amount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `discount_amount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `final_amount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `lost_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `canceled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `orders_code_unique`(`code` ASC) USING BTREE,
  INDEX `orders_registered_by_foreign`(`registered_by` ASC) USING BTREE,
  INDEX `orders_campaign_id_foreign`(`campaign_id` ASC) USING BTREE,
  INDEX `orders_customer_id_status_index`(`customer_id` ASC, `status` ASC) USING BTREE,
  INDEX `orders_marketer_user_id_status_index`(`marketer_user_id` ASC, `status` ASC) USING BTREE,
  INDEX `orders_ref_code_index`(`ref_code` ASC) USING BTREE,
  INDEX `orders_status_index`(`status` ASC) USING BTREE,
  CONSTRAINT `orders_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `orders_marketer_user_id_foreign` FOREIGN KEY (`marketer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `orders_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of orders
-- ----------------------------

-- ----------------------------
-- Table structure for password_reset_tokens
-- ----------------------------
DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens`  (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of password_reset_tokens
-- ----------------------------

-- ----------------------------
-- Table structure for payment_installments
-- ----------------------------
DROP TABLE IF EXISTS `payment_installments`;
CREATE TABLE `payment_installments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `contract_id` bigint UNSIGNED NOT NULL,
  `number` tinyint UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `payment_id` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `payment_installments_contract_id_number_unique`(`contract_id` ASC, `number` ASC) USING BTREE,
  CONSTRAINT `payment_installments_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of payment_installments
-- ----------------------------

-- ----------------------------
-- Table structure for payments
-- ----------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contract_id` bigint UNSIGNED NULL DEFAULT NULL,
  `order_id` bigint UNSIGNED NULL DEFAULT NULL,
  `installment_id` bigint UNSIGNED NULL DEFAULT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `method` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank_transfer',
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `confirmed_by` bigint UNSIGNED NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `reference_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `receipt_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `note` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `payments_code_unique`(`code` ASC) USING BTREE,
  INDEX `payments_contract_id_foreign`(`contract_id` ASC) USING BTREE,
  INDEX `payments_customer_id_foreign`(`customer_id` ASC) USING BTREE,
  INDEX `payments_confirmed_by_foreign`(`confirmed_by` ASC) USING BTREE,
  INDEX `payments_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `payments_status_paid_at_index`(`status` ASC, `paid_at` ASC) USING BTREE,
  INDEX `payments_order_id_status_index`(`order_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `payments_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `payments_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of payments
-- ----------------------------

-- ----------------------------
-- Table structure for permission_role
-- ----------------------------
DROP TABLE IF EXISTS `permission_role`;
CREATE TABLE `permission_role`  (
  `permission_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`permission_id`, `role_id`) USING BTREE,
  INDEX `permission_role_role_id_foreign`(`role_id` ASC) USING BTREE,
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of permission_role
-- ----------------------------
INSERT INTO `permission_role` VALUES (1, 1);
INSERT INTO `permission_role` VALUES (2, 1);
INSERT INTO `permission_role` VALUES (3, 1);
INSERT INTO `permission_role` VALUES (4, 1);
INSERT INTO `permission_role` VALUES (5, 1);
INSERT INTO `permission_role` VALUES (6, 1);
INSERT INTO `permission_role` VALUES (7, 1);
INSERT INTO `permission_role` VALUES (8, 1);
INSERT INTO `permission_role` VALUES (9, 1);
INSERT INTO `permission_role` VALUES (10, 1);
INSERT INTO `permission_role` VALUES (11, 1);
INSERT INTO `permission_role` VALUES (12, 1);
INSERT INTO `permission_role` VALUES (13, 1);
INSERT INTO `permission_role` VALUES (14, 1);
INSERT INTO `permission_role` VALUES (15, 1);
INSERT INTO `permission_role` VALUES (16, 1);
INSERT INTO `permission_role` VALUES (17, 1);
INSERT INTO `permission_role` VALUES (18, 1);
INSERT INTO `permission_role` VALUES (19, 1);
INSERT INTO `permission_role` VALUES (20, 1);
INSERT INTO `permission_role` VALUES (21, 1);
INSERT INTO `permission_role` VALUES (22, 1);
INSERT INTO `permission_role` VALUES (23, 1);
INSERT INTO `permission_role` VALUES (24, 1);
INSERT INTO `permission_role` VALUES (24, 11);
INSERT INTO `permission_role` VALUES (25, 1);
INSERT INTO `permission_role` VALUES (26, 1);
INSERT INTO `permission_role` VALUES (27, 1);
INSERT INTO `permission_role` VALUES (28, 1);
INSERT INTO `permission_role` VALUES (28, 11);
INSERT INTO `permission_role` VALUES (29, 1);
INSERT INTO `permission_role` VALUES (29, 2);
INSERT INTO `permission_role` VALUES (29, 3);
INSERT INTO `permission_role` VALUES (29, 12);
INSERT INTO `permission_role` VALUES (30, 1);
INSERT INTO `permission_role` VALUES (30, 2);
INSERT INTO `permission_role` VALUES (31, 1);
INSERT INTO `permission_role` VALUES (31, 2);
INSERT INTO `permission_role` VALUES (31, 3);
INSERT INTO `permission_role` VALUES (32, 1);
INSERT INTO `permission_role` VALUES (32, 2);
INSERT INTO `permission_role` VALUES (32, 3);
INSERT INTO `permission_role` VALUES (33, 1);
INSERT INTO `permission_role` VALUES (33, 2);
INSERT INTO `permission_role` VALUES (34, 1);
INSERT INTO `permission_role` VALUES (34, 2);
INSERT INTO `permission_role` VALUES (35, 1);
INSERT INTO `permission_role` VALUES (35, 2);
INSERT INTO `permission_role` VALUES (35, 3);
INSERT INTO `permission_role` VALUES (36, 1);
INSERT INTO `permission_role` VALUES (36, 2);
INSERT INTO `permission_role` VALUES (36, 3);
INSERT INTO `permission_role` VALUES (37, 1);
INSERT INTO `permission_role` VALUES (37, 2);
INSERT INTO `permission_role` VALUES (38, 1);
INSERT INTO `permission_role` VALUES (38, 2);
INSERT INTO `permission_role` VALUES (38, 3);
INSERT INTO `permission_role` VALUES (39, 1);
INSERT INTO `permission_role` VALUES (39, 2);
INSERT INTO `permission_role` VALUES (39, 3);
INSERT INTO `permission_role` VALUES (40, 1);
INSERT INTO `permission_role` VALUES (40, 2);
INSERT INTO `permission_role` VALUES (41, 1);
INSERT INTO `permission_role` VALUES (41, 2);
INSERT INTO `permission_role` VALUES (41, 3);
INSERT INTO `permission_role` VALUES (42, 1);
INSERT INTO `permission_role` VALUES (42, 2);
INSERT INTO `permission_role` VALUES (43, 1);
INSERT INTO `permission_role` VALUES (43, 2);
INSERT INTO `permission_role` VALUES (43, 3);
INSERT INTO `permission_role` VALUES (44, 1);
INSERT INTO `permission_role` VALUES (44, 2);
INSERT INTO `permission_role` VALUES (44, 3);
INSERT INTO `permission_role` VALUES (45, 1);
INSERT INTO `permission_role` VALUES (45, 2);
INSERT INTO `permission_role` VALUES (46, 1);
INSERT INTO `permission_role` VALUES (46, 2);
INSERT INTO `permission_role` VALUES (47, 1);
INSERT INTO `permission_role` VALUES (47, 2);
INSERT INTO `permission_role` VALUES (47, 3);
INSERT INTO `permission_role` VALUES (48, 1);
INSERT INTO `permission_role` VALUES (48, 2);
INSERT INTO `permission_role` VALUES (48, 3);
INSERT INTO `permission_role` VALUES (49, 1);
INSERT INTO `permission_role` VALUES (49, 2);
INSERT INTO `permission_role` VALUES (50, 1);
INSERT INTO `permission_role` VALUES (50, 2);
INSERT INTO `permission_role` VALUES (51, 1);
INSERT INTO `permission_role` VALUES (51, 2);
INSERT INTO `permission_role` VALUES (51, 3);
INSERT INTO `permission_role` VALUES (51, 12);
INSERT INTO `permission_role` VALUES (52, 1);
INSERT INTO `permission_role` VALUES (52, 2);
INSERT INTO `permission_role` VALUES (52, 12);
INSERT INTO `permission_role` VALUES (53, 1);
INSERT INTO `permission_role` VALUES (53, 2);
INSERT INTO `permission_role` VALUES (53, 12);
INSERT INTO `permission_role` VALUES (54, 1);
INSERT INTO `permission_role` VALUES (54, 2);
INSERT INTO `permission_role` VALUES (54, 12);
INSERT INTO `permission_role` VALUES (55, 1);
INSERT INTO `permission_role` VALUES (55, 2);
INSERT INTO `permission_role` VALUES (55, 3);
INSERT INTO `permission_role` VALUES (55, 12);
INSERT INTO `permission_role` VALUES (56, 1);
INSERT INTO `permission_role` VALUES (56, 2);
INSERT INTO `permission_role` VALUES (56, 12);
INSERT INTO `permission_role` VALUES (57, 1);
INSERT INTO `permission_role` VALUES (57, 2);
INSERT INTO `permission_role` VALUES (57, 12);
INSERT INTO `permission_role` VALUES (58, 1);
INSERT INTO `permission_role` VALUES (58, 2);
INSERT INTO `permission_role` VALUES (58, 12);
INSERT INTO `permission_role` VALUES (59, 1);
INSERT INTO `permission_role` VALUES (59, 2);
INSERT INTO `permission_role` VALUES (59, 12);
INSERT INTO `permission_role` VALUES (60, 1);
INSERT INTO `permission_role` VALUES (60, 2);
INSERT INTO `permission_role` VALUES (60, 12);
INSERT INTO `permission_role` VALUES (61, 1);
INSERT INTO `permission_role` VALUES (61, 2);
INSERT INTO `permission_role` VALUES (61, 12);
INSERT INTO `permission_role` VALUES (62, 1);
INSERT INTO `permission_role` VALUES (62, 2);
INSERT INTO `permission_role` VALUES (62, 12);
INSERT INTO `permission_role` VALUES (63, 1);
INSERT INTO `permission_role` VALUES (63, 2);
INSERT INTO `permission_role` VALUES (63, 12);
INSERT INTO `permission_role` VALUES (64, 1);
INSERT INTO `permission_role` VALUES (64, 2);
INSERT INTO `permission_role` VALUES (64, 4);
INSERT INTO `permission_role` VALUES (64, 12);
INSERT INTO `permission_role` VALUES (65, 1);
INSERT INTO `permission_role` VALUES (65, 2);
INSERT INTO `permission_role` VALUES (65, 4);
INSERT INTO `permission_role` VALUES (65, 12);
INSERT INTO `permission_role` VALUES (66, 1);
INSERT INTO `permission_role` VALUES (66, 2);
INSERT INTO `permission_role` VALUES (66, 4);
INSERT INTO `permission_role` VALUES (66, 12);
INSERT INTO `permission_role` VALUES (67, 1);
INSERT INTO `permission_role` VALUES (67, 2);
INSERT INTO `permission_role` VALUES (67, 4);
INSERT INTO `permission_role` VALUES (67, 12);
INSERT INTO `permission_role` VALUES (68, 1);
INSERT INTO `permission_role` VALUES (68, 2);
INSERT INTO `permission_role` VALUES (68, 3);
INSERT INTO `permission_role` VALUES (68, 11);
INSERT INTO `permission_role` VALUES (69, 1);
INSERT INTO `permission_role` VALUES (69, 2);
INSERT INTO `permission_role` VALUES (69, 11);
INSERT INTO `permission_role` VALUES (70, 1);
INSERT INTO `permission_role` VALUES (70, 2);
INSERT INTO `permission_role` VALUES (70, 3);
INSERT INTO `permission_role` VALUES (71, 1);
INSERT INTO `permission_role` VALUES (71, 2);
INSERT INTO `permission_role` VALUES (71, 3);
INSERT INTO `permission_role` VALUES (72, 1);
INSERT INTO `permission_role` VALUES (72, 2);
INSERT INTO `permission_role` VALUES (72, 3);
INSERT INTO `permission_role` VALUES (73, 1);
INSERT INTO `permission_role` VALUES (73, 2);
INSERT INTO `permission_role` VALUES (74, 1);
INSERT INTO `permission_role` VALUES (74, 2);
INSERT INTO `permission_role` VALUES (74, 3);
INSERT INTO `permission_role` VALUES (75, 1);
INSERT INTO `permission_role` VALUES (75, 2);
INSERT INTO `permission_role` VALUES (75, 3);
INSERT INTO `permission_role` VALUES (76, 1);
INSERT INTO `permission_role` VALUES (76, 2);
INSERT INTO `permission_role` VALUES (77, 1);
INSERT INTO `permission_role` VALUES (77, 2);
INSERT INTO `permission_role` VALUES (78, 1);
INSERT INTO `permission_role` VALUES (78, 2);
INSERT INTO `permission_role` VALUES (79, 1);
INSERT INTO `permission_role` VALUES (79, 2);
INSERT INTO `permission_role` VALUES (79, 3);
INSERT INTO `permission_role` VALUES (79, 11);
INSERT INTO `permission_role` VALUES (80, 1);
INSERT INTO `permission_role` VALUES (80, 2);
INSERT INTO `permission_role` VALUES (80, 11);
INSERT INTO `permission_role` VALUES (81, 1);
INSERT INTO `permission_role` VALUES (81, 2);
INSERT INTO `permission_role` VALUES (82, 1);
INSERT INTO `permission_role` VALUES (82, 2);
INSERT INTO `permission_role` VALUES (83, 1);
INSERT INTO `permission_role` VALUES (83, 2);
INSERT INTO `permission_role` VALUES (84, 1);
INSERT INTO `permission_role` VALUES (84, 2);
INSERT INTO `permission_role` VALUES (84, 3);
INSERT INTO `permission_role` VALUES (84, 11);
INSERT INTO `permission_role` VALUES (85, 1);
INSERT INTO `permission_role` VALUES (85, 2);
INSERT INTO `permission_role` VALUES (85, 11);
INSERT INTO `permission_role` VALUES (86, 1);
INSERT INTO `permission_role` VALUES (86, 2);
INSERT INTO `permission_role` VALUES (86, 3);
INSERT INTO `permission_role` VALUES (86, 11);
INSERT INTO `permission_role` VALUES (87, 1);
INSERT INTO `permission_role` VALUES (87, 2);
INSERT INTO `permission_role` VALUES (87, 11);
INSERT INTO `permission_role` VALUES (88, 1);
INSERT INTO `permission_role` VALUES (88, 2);
INSERT INTO `permission_role` VALUES (88, 11);
INSERT INTO `permission_role` VALUES (89, 1);
INSERT INTO `permission_role` VALUES (89, 2);
INSERT INTO `permission_role` VALUES (89, 11);
INSERT INTO `permission_role` VALUES (90, 1);
INSERT INTO `permission_role` VALUES (90, 2);
INSERT INTO `permission_role` VALUES (91, 1);
INSERT INTO `permission_role` VALUES (91, 2);
INSERT INTO `permission_role` VALUES (92, 1);
INSERT INTO `permission_role` VALUES (92, 4);
INSERT INTO `permission_role` VALUES (92, 5);
INSERT INTO `permission_role` VALUES (93, 1);
INSERT INTO `permission_role` VALUES (93, 4);
INSERT INTO `permission_role` VALUES (94, 1);
INSERT INTO `permission_role` VALUES (94, 4);
INSERT INTO `permission_role` VALUES (95, 1);
INSERT INTO `permission_role` VALUES (95, 4);
INSERT INTO `permission_role` VALUES (96, 1);
INSERT INTO `permission_role` VALUES (96, 4);
INSERT INTO `permission_role` VALUES (97, 1);
INSERT INTO `permission_role` VALUES (97, 4);
INSERT INTO `permission_role` VALUES (97, 5);
INSERT INTO `permission_role` VALUES (97, 6);
INSERT INTO `permission_role` VALUES (98, 1);
INSERT INTO `permission_role` VALUES (98, 4);
INSERT INTO `permission_role` VALUES (99, 1);
INSERT INTO `permission_role` VALUES (99, 4);
INSERT INTO `permission_role` VALUES (99, 5);
INSERT INTO `permission_role` VALUES (99, 6);
INSERT INTO `permission_role` VALUES (100, 1);
INSERT INTO `permission_role` VALUES (100, 4);
INSERT INTO `permission_role` VALUES (101, 1);
INSERT INTO `permission_role` VALUES (101, 4);
INSERT INTO `permission_role` VALUES (102, 1);
INSERT INTO `permission_role` VALUES (102, 4);
INSERT INTO `permission_role` VALUES (102, 11);
INSERT INTO `permission_role` VALUES (103, 1);
INSERT INTO `permission_role` VALUES (103, 11);
INSERT INTO `permission_role` VALUES (104, 1);
INSERT INTO `permission_role` VALUES (104, 4);
INSERT INTO `permission_role` VALUES (104, 5);
INSERT INTO `permission_role` VALUES (104, 6);
INSERT INTO `permission_role` VALUES (104, 11);
INSERT INTO `permission_role` VALUES (105, 1);
INSERT INTO `permission_role` VALUES (105, 11);
INSERT INTO `permission_role` VALUES (106, 1);
INSERT INTO `permission_role` VALUES (106, 5);
INSERT INTO `permission_role` VALUES (106, 6);
INSERT INTO `permission_role` VALUES (106, 11);
INSERT INTO `permission_role` VALUES (107, 1);
INSERT INTO `permission_role` VALUES (107, 4);
INSERT INTO `permission_role` VALUES (107, 11);
INSERT INTO `permission_role` VALUES (108, 1);
INSERT INTO `permission_role` VALUES (108, 11);
INSERT INTO `permission_role` VALUES (109, 1);
INSERT INTO `permission_role` VALUES (109, 11);
INSERT INTO `permission_role` VALUES (110, 1);
INSERT INTO `permission_role` VALUES (110, 11);
INSERT INTO `permission_role` VALUES (111, 1);
INSERT INTO `permission_role` VALUES (111, 11);
INSERT INTO `permission_role` VALUES (112, 1);
INSERT INTO `permission_role` VALUES (112, 4);
INSERT INTO `permission_role` VALUES (112, 5);
INSERT INTO `permission_role` VALUES (112, 6);
INSERT INTO `permission_role` VALUES (112, 11);
INSERT INTO `permission_role` VALUES (113, 1);
INSERT INTO `permission_role` VALUES (113, 11);
INSERT INTO `permission_role` VALUES (114, 1);
INSERT INTO `permission_role` VALUES (114, 5);
INSERT INTO `permission_role` VALUES (114, 6);
INSERT INTO `permission_role` VALUES (114, 11);
INSERT INTO `permission_role` VALUES (115, 1);
INSERT INTO `permission_role` VALUES (115, 11);
INSERT INTO `permission_role` VALUES (116, 1);
INSERT INTO `permission_role` VALUES (116, 11);
INSERT INTO `permission_role` VALUES (117, 1);
INSERT INTO `permission_role` VALUES (117, 11);
INSERT INTO `permission_role` VALUES (118, 1);
INSERT INTO `permission_role` VALUES (118, 7);
INSERT INTO `permission_role` VALUES (118, 8);
INSERT INTO `permission_role` VALUES (119, 1);
INSERT INTO `permission_role` VALUES (119, 7);
INSERT INTO `permission_role` VALUES (120, 1);
INSERT INTO `permission_role` VALUES (120, 7);
INSERT INTO `permission_role` VALUES (121, 1);
INSERT INTO `permission_role` VALUES (121, 7);
INSERT INTO `permission_role` VALUES (122, 1);
INSERT INTO `permission_role` VALUES (122, 7);
INSERT INTO `permission_role` VALUES (122, 8);
INSERT INTO `permission_role` VALUES (123, 1);
INSERT INTO `permission_role` VALUES (123, 7);
INSERT INTO `permission_role` VALUES (123, 8);
INSERT INTO `permission_role` VALUES (124, 1);
INSERT INTO `permission_role` VALUES (124, 7);
INSERT INTO `permission_role` VALUES (125, 1);
INSERT INTO `permission_role` VALUES (125, 7);
INSERT INTO `permission_role` VALUES (125, 8);
INSERT INTO `permission_role` VALUES (126, 1);
INSERT INTO `permission_role` VALUES (126, 7);
INSERT INTO `permission_role` VALUES (127, 1);
INSERT INTO `permission_role` VALUES (127, 7);
INSERT INTO `permission_role` VALUES (128, 1);
INSERT INTO `permission_role` VALUES (128, 7);
INSERT INTO `permission_role` VALUES (128, 9);
INSERT INTO `permission_role` VALUES (128, 10);
INSERT INTO `permission_role` VALUES (129, 1);
INSERT INTO `permission_role` VALUES (129, 9);
INSERT INTO `permission_role` VALUES (130, 1);
INSERT INTO `permission_role` VALUES (130, 9);
INSERT INTO `permission_role` VALUES (131, 1);
INSERT INTO `permission_role` VALUES (131, 9);
INSERT INTO `permission_role` VALUES (132, 1);
INSERT INTO `permission_role` VALUES (132, 9);
INSERT INTO `permission_role` VALUES (133, 1);
INSERT INTO `permission_role` VALUES (133, 9);
INSERT INTO `permission_role` VALUES (134, 1);
INSERT INTO `permission_role` VALUES (134, 9);
INSERT INTO `permission_role` VALUES (135, 1);
INSERT INTO `permission_role` VALUES (135, 9);
INSERT INTO `permission_role` VALUES (136, 1);
INSERT INTO `permission_role` VALUES (136, 9);
INSERT INTO `permission_role` VALUES (137, 1);
INSERT INTO `permission_role` VALUES (137, 9);
INSERT INTO `permission_role` VALUES (138, 1);
INSERT INTO `permission_role` VALUES (138, 9);
INSERT INTO `permission_role` VALUES (139, 1);
INSERT INTO `permission_role` VALUES (139, 9);
INSERT INTO `permission_role` VALUES (140, 1);
INSERT INTO `permission_role` VALUES (140, 9);
INSERT INTO `permission_role` VALUES (140, 10);
INSERT INTO `permission_role` VALUES (141, 1);
INSERT INTO `permission_role` VALUES (141, 9);
INSERT INTO `permission_role` VALUES (142, 1);
INSERT INTO `permission_role` VALUES (142, 9);
INSERT INTO `permission_role` VALUES (143, 1);
INSERT INTO `permission_role` VALUES (143, 9);
INSERT INTO `permission_role` VALUES (143, 10);
INSERT INTO `permission_role` VALUES (144, 1);
INSERT INTO `permission_role` VALUES (144, 9);
INSERT INTO `permission_role` VALUES (145, 1);
INSERT INTO `permission_role` VALUES (145, 9);
INSERT INTO `permission_role` VALUES (146, 1);
INSERT INTO `permission_role` VALUES (146, 9);
INSERT INTO `permission_role` VALUES (146, 11);
INSERT INTO `permission_role` VALUES (147, 1);
INSERT INTO `permission_role` VALUES (147, 9);
INSERT INTO `permission_role` VALUES (147, 11);
INSERT INTO `permission_role` VALUES (148, 1);
INSERT INTO `permission_role` VALUES (148, 11);
INSERT INTO `permission_role` VALUES (149, 1);
INSERT INTO `permission_role` VALUES (149, 11);
INSERT INTO `permission_role` VALUES (150, 1);
INSERT INTO `permission_role` VALUES (150, 11);
INSERT INTO `permission_role` VALUES (151, 1);
INSERT INTO `permission_role` VALUES (151, 11);
INSERT INTO `permission_role` VALUES (152, 1);
INSERT INTO `permission_role` VALUES (152, 11);
INSERT INTO `permission_role` VALUES (153, 1);
INSERT INTO `permission_role` VALUES (153, 2);
INSERT INTO `permission_role` VALUES (153, 3);
INSERT INTO `permission_role` VALUES (153, 4);
INSERT INTO `permission_role` VALUES (153, 7);
INSERT INTO `permission_role` VALUES (153, 8);
INSERT INTO `permission_role` VALUES (153, 9);
INSERT INTO `permission_role` VALUES (153, 11);
INSERT INTO `permission_role` VALUES (153, 12);
INSERT INTO `permission_role` VALUES (154, 1);
INSERT INTO `permission_role` VALUES (154, 13);
INSERT INTO `permission_role` VALUES (155, 1);
INSERT INTO `permission_role` VALUES (155, 13);
INSERT INTO `permission_role` VALUES (156, 1);
INSERT INTO `permission_role` VALUES (156, 13);
INSERT INTO `permission_role` VALUES (157, 1);
INSERT INTO `permission_role` VALUES (157, 2);
INSERT INTO `permission_role` VALUES (157, 12);

-- ----------------------------
-- Table structure for permissions
-- ----------------------------
DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `permissions_name_unique`(`name` ASC) USING BTREE,
  INDEX `permissions_module_index`(`module` ASC) USING BTREE,
  INDEX `permissions_action_index`(`action` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 158 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of permissions
-- ----------------------------
INSERT INTO `permissions` VALUES (1, 'org.user.view', 'کاربران — مشاهده', 'org', 'view', 0, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (2, 'org.user.create', 'کاربران — ایجاد', 'org', 'create', 1, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (3, 'org.user.edit', 'کاربران — ویرایش', 'org', 'edit', 2, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (4, 'org.user.delete', 'کاربران — حذف', 'org', 'delete', 3, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (5, 'org.user.assign_role', 'کاربران — تخصیص نقش', 'org', 'assign_role', 4, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (6, 'org.role.view', 'نقش‌ها — مشاهده', 'org', 'view', 5, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (7, 'org.role.create', 'نقش‌ها — ایجاد', 'org', 'create', 6, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (8, 'org.role.edit', 'نقش‌ها — ویرایش', 'org', 'edit', 7, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (9, 'org.role.delete', 'نقش‌ها — حذف', 'org', 'delete', 8, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (10, 'org.permission.view', 'مجوزها — مشاهده', 'org', 'view', 9, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (11, 'org.department.view', 'واحدهای سازمانی — مشاهده', 'org', 'view', 10, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (12, 'org.department.create', 'واحدهای سازمانی — ایجاد', 'org', 'create', 11, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (13, 'org.department.edit', 'واحدهای سازمانی — ویرایش', 'org', 'edit', 12, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (14, 'org.department.delete', 'واحدهای سازمانی — حذف', 'org', 'delete', 13, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (15, 'org.employee.view', 'کارکنان — مشاهده', 'org', 'view', 14, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (16, 'org.employee.create', 'کارکنان — ایجاد', 'org', 'create', 15, '2026-12-04 18:43:38', '2026-12-04 18:43:38');
INSERT INTO `permissions` VALUES (17, 'org.employee.edit', 'کارکنان — ویرایش', 'org', 'edit', 16, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (18, 'org.employee.delete', 'کارکنان — حذف', 'org', 'delete', 17, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (19, 'org.job_description.view', 'شرح وظایف — مشاهده', 'org', 'view', 18, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (20, 'org.job_description.create', 'شرح وظایف — ایجاد', 'org', 'create', 19, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (21, 'org.job_description.edit', 'شرح وظایف — ویرایش', 'org', 'edit', 20, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (22, 'org.job_description.delete', 'شرح وظایف — حذف', 'org', 'delete', 21, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (23, 'org.job_description.assign', 'شرح وظایف — تخصیص', 'org', 'assign', 22, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (24, 'system.setting.view', 'تنظیمات — مشاهده', 'system', 'view', 23, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (25, 'system.setting.manage', 'تنظیمات — مدیریت', 'system', 'manage', 24, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (26, 'system.slider.view', 'اسلایدر سایت — مشاهده', 'system', 'view', 25, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (27, 'system.slider.manage', 'اسلایدر سایت — مدیریت', 'system', 'manage', 26, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (28, 'system.audit.view', 'ممیزی — مشاهده', 'system', 'view', 27, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (29, 'crm.customer.view', 'مشتریان — مشاهده', 'crm', 'view', 28, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (30, 'crm.customer.view_all', 'مشتریان — مشاهده همه', 'crm', 'view_all', 29, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (31, 'crm.customer.create', 'مشتریان — ایجاد', 'crm', 'create', 30, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (32, 'crm.customer.edit', 'مشتریان — ویرایش', 'crm', 'edit', 31, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (33, 'crm.customer.delete', 'مشتریان — حذف', 'crm', 'delete', 32, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (34, 'crm.customer.transfer', 'مشتریان — انتقال مالکیت', 'crm', 'transfer', 33, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (35, 'crm.customer.export', 'مشتریان — خروجی', 'crm', 'export', 34, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (36, 'crm.lead.view', 'سرنخ‌ها — مشاهده', 'crm', 'view', 35, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (37, 'crm.lead.view_all', 'سرنخ‌ها — مشاهده همه', 'crm', 'view_all', 36, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (38, 'crm.lead.create', 'سرنخ‌ها — ایجاد', 'crm', 'create', 37, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (39, 'crm.lead.edit', 'سرنخ‌ها — ویرایش', 'crm', 'edit', 38, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (40, 'crm.lead.delete', 'سرنخ‌ها — حذف', 'crm', 'delete', 39, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (41, 'crm.lead.convert', 'سرنخ‌ها — تبدیل', 'crm', 'convert', 40, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (42, 'crm.lead.export', 'سرنخ‌ها — خروجی', 'crm', 'export', 41, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (43, 'crm.activity.view', 'فعالیت‌ها — مشاهده', 'crm', 'view', 42, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (44, 'crm.activity.create', 'فعالیت‌ها — ایجاد', 'crm', 'create', 43, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (45, 'crm.activity.edit', 'فعالیت‌ها — ویرایش', 'crm', 'edit', 44, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (46, 'crm.activity.delete', 'فعالیت‌ها — حذف', 'crm', 'delete', 45, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (47, 'crm.reminder.view', 'یادآورها — مشاهده', 'crm', 'view', 46, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (48, 'crm.reminder.create', 'یادآورها — ایجاد', 'crm', 'create', 47, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (49, 'crm.reminder.edit', 'یادآورها — ویرایش', 'crm', 'edit', 48, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (50, 'crm.reminder.delete', 'یادآورها — حذف', 'crm', 'delete', 49, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (51, 'catalog.product.view', 'محصولات — مشاهده', 'catalog', 'view', 50, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (52, 'catalog.product.create', 'محصولات — ایجاد', 'catalog', 'create', 51, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (53, 'catalog.product.edit', 'محصولات — ویرایش', 'catalog', 'edit', 52, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (54, 'catalog.product.delete', 'محصولات — حذف', 'catalog', 'delete', 53, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (55, 'catalog.price.view', 'تعرفه‌ها — مشاهده', 'catalog', 'view', 54, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (56, 'catalog.price.create', 'تعرفه‌ها — ایجاد', 'catalog', 'create', 55, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (57, 'catalog.price.edit', 'تعرفه‌ها — ویرایش', 'catalog', 'edit', 56, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (58, 'catalog.price.approve', 'تعرفه‌ها — تأیید', 'catalog', 'approve', 57, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (59, 'catalog.discount.view', 'تخفیف‌ها — مشاهده', 'catalog', 'view', 58, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (60, 'catalog.discount.create', 'تخفیف‌ها — ایجاد', 'catalog', 'create', 59, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (61, 'catalog.discount.edit', 'تخفیف‌ها — ویرایش', 'catalog', 'edit', 60, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (62, 'catalog.discount.delete', 'تخفیف‌ها — حذف', 'catalog', 'delete', 61, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (63, 'catalog.discount.approve', 'تخفیف‌ها — تأیید', 'catalog', 'approve', 62, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (64, 'catalog.campaign.view', 'کمپین‌ها — مشاهده', 'catalog', 'view', 63, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (65, 'catalog.campaign.create', 'کمپین‌ها — ایجاد', 'catalog', 'create', 64, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (66, 'catalog.campaign.edit', 'کمپین‌ها — ویرایش', 'catalog', 'edit', 65, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (67, 'catalog.campaign.delete', 'کمپین‌ها — حذف', 'catalog', 'delete', 66, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (68, 'sales.order.view', 'سفارش‌ها — مشاهده', 'sales', 'view', 67, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (69, 'sales.order.view_all', 'سفارش‌ها — مشاهده همه', 'sales', 'view_all', 68, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (70, 'sales.order.create', 'سفارش‌ها — ایجاد', 'sales', 'create', 69, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (71, 'sales.order.edit', 'سفارش‌ها — ویرایش', 'sales', 'edit', 70, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (72, 'sales.order.cancel', 'سفارش‌ها — لغو', 'sales', 'cancel', 71, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (73, 'sales.order.export', 'سفارش‌ها — خروجی', 'sales', 'export', 72, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (74, 'sales.quotation.view', 'پیش‌فاکتورها — مشاهده', 'sales', 'view', 73, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (75, 'sales.quotation.create', 'پیش‌فاکتورها — ایجاد', 'sales', 'create', 74, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (76, 'sales.quotation.edit', 'پیش‌فاکتورها — ویرایش', 'sales', 'edit', 75, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (77, 'sales.quotation.send', 'پیش‌فاکتورها — ارسال', 'sales', 'send', 76, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (78, 'sales.quotation.approve', 'پیش‌فاکتورها — تأیید', 'sales', 'approve', 77, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (79, 'sales.contract.view', 'قراردادها — مشاهده', 'sales', 'view', 78, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (80, 'sales.contract.view_all', 'قراردادها — مشاهده همه', 'sales', 'view_all', 79, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (81, 'sales.contract.create', 'قراردادها — ایجاد', 'sales', 'create', 80, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (82, 'sales.contract.edit', 'قراردادها — ویرایش', 'sales', 'edit', 81, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (83, 'sales.contract.delete', 'قراردادها — حذف', 'sales', 'delete', 82, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (84, 'sales.payment.view', 'پرداخت‌ها — مشاهده', 'sales', 'view', 83, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (85, 'sales.payment.view_all', 'پرداخت‌ها — مشاهده همه', 'sales', 'view_all', 84, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (86, 'sales.payment.create', 'پرداخت‌ها — ایجاد', 'sales', 'create', 85, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (87, 'sales.payment.confirm', 'پرداخت‌ها — تأیید', 'sales', 'confirm', 86, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (88, 'sales.payment.reject', 'پرداخت‌ها — رد', 'sales', 'reject', 87, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (89, 'sales.payment.export', 'پرداخت‌ها — خروجی', 'sales', 'export', 88, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (90, 'sales.installment.view', 'اقساط — مشاهده', 'sales', 'view', 89, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (91, 'sales.installment.manage', 'اقساط — مدیریت', 'sales', 'manage', 90, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (92, 'mlm.network.view', 'درخت شبکه — مشاهده', 'mlm', 'view', 91, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (93, 'mlm.network.manage', 'درخت شبکه — مدیریت', 'mlm', 'manage', 92, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (94, 'mlm.marketer.view', 'بازاریابان — مشاهده', 'mlm', 'view', 93, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (95, 'mlm.marketer.approve', 'بازاریابان — تأیید', 'mlm', 'approve', 94, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (96, 'mlm.marketer.deactivate', 'بازاریابان — غیرفعال‌سازی', 'mlm', 'deactivate', 95, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (97, 'mlm.referral.view', 'لینک‌های معرف — مشاهده', 'mlm', 'view', 96, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (98, 'mlm.referral.override', 'لینک‌های معرف — اصلاح انتساب', 'mlm', 'override', 97, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (99, 'mlm.visit.view', 'بازدیدها — مشاهده', 'mlm', 'view', 98, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (100, 'mlm.attribution.view', 'انتساب‌ها — مشاهده', 'mlm', 'view', 99, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (101, 'mlm.attribution.override', 'انتساب‌ها — اصلاح انتساب', 'mlm', 'override', 100, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (102, 'commission.rule.view', 'قواعد پورسانت — مشاهده', 'commission', 'view', 101, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (103, 'commission.rule.manage', 'قواعد پورسانت — مدیریت', 'commission', 'manage', 102, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (104, 'commission.calculation.view', 'محاسبات پورسانت — مشاهده', 'commission', 'view', 103, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (105, 'commission.calculation.approve', 'محاسبات پورسانت — تأیید', 'commission', 'approve', 104, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (106, 'wallet.wallet.view', 'کیف پول‌ها — مشاهده', 'wallet', 'view', 105, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (107, 'wallet.wallet.view_all', 'کیف پول‌ها — مشاهده همه', 'wallet', 'view_all', 106, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (108, 'wallet.transaction.view', 'تراکنش‌ها — مشاهده', 'wallet', 'view', 107, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (109, 'wallet.transaction.create', 'تراکنش‌ها — ایجاد', 'wallet', 'create', 108, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (110, 'wallet.adjustment.create', 'اصلاحیه‌ها — ایجاد', 'wallet', 'create', 109, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (111, 'wallet.adjustment.approve', 'اصلاحیه‌ها — تأیید', 'wallet', 'approve', 110, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (112, 'withdrawal.request.view', 'درخواست برداشت — مشاهده', 'withdrawal', 'view', 111, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (113, 'withdrawal.request.view_all', 'درخواست برداشت — مشاهده همه', 'withdrawal', 'view_all', 112, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (114, 'withdrawal.request.create', 'درخواست برداشت — ایجاد', 'withdrawal', 'create', 113, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (115, 'withdrawal.request.approve', 'درخواست برداشت — تأیید', 'withdrawal', 'approve', 114, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (116, 'withdrawal.request.reject', 'درخواست برداشت — رد', 'withdrawal', 'reject', 115, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (117, 'withdrawal.request.pay', 'درخواست برداشت — پرداخت', 'withdrawal', 'pay', 116, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (118, 'support.ticket.view', 'تیکت‌ها — مشاهده', 'support', 'view', 117, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (119, 'support.ticket.view_all', 'تیکت‌ها — مشاهده همه', 'support', 'view_all', 118, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (120, 'support.ticket.create', 'تیکت‌ها — ایجاد', 'support', 'create', 119, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (121, 'support.ticket.edit', 'تیکت‌ها — ویرایش', 'support', 'edit', 120, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (122, 'support.ticket.respond', 'تیکت‌ها — پاسخ‌گویی', 'support', 'respond', 121, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (123, 'support.ticket.assign', 'تیکت‌ها — تخصیص', 'support', 'assign', 122, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (124, 'support.ticket.close', 'تیکت‌ها — بستن', 'support', 'close', 123, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (125, 'support.sla.view', 'قواعد SLA — مشاهده', 'support', 'view', 124, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (126, 'support.sla.manage', 'قواعد SLA — مدیریت', 'support', 'manage', 125, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (127, 'support.report.view', 'گزارش پشتیبانی — مشاهده', 'support', 'view', 126, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (128, 'requirement.requirement.view', 'نیازمندی‌ها — مشاهده', 'requirement', 'view', 127, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (129, 'requirement.requirement.view_all', 'نیازمندی‌ها — مشاهده همه', 'requirement', 'view_all', 128, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (130, 'requirement.requirement.create', 'نیازمندی‌ها — ایجاد', 'requirement', 'create', 129, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (131, 'requirement.requirement.edit', 'نیازمندی‌ها — ویرایش', 'requirement', 'edit', 130, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (132, 'requirement.requirement.estimate', 'نیازمندی‌ها — تخمین', 'requirement', 'estimate', 131, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (133, 'requirement.requirement.approve', 'نیازمندی‌ها — تأیید', 'requirement', 'approve', 132, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (134, 'project.project.view', 'پروژه‌ها — مشاهده', 'project', 'view', 133, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (135, 'project.project.view_all', 'پروژه‌ها — مشاهده همه', 'project', 'view_all', 134, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (136, 'project.project.create', 'پروژه‌ها — ایجاد', 'project', 'create', 135, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (137, 'project.project.edit', 'پروژه‌ها — ویرایش', 'project', 'edit', 136, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (138, 'project.project.delete', 'پروژه‌ها — حذف', 'project', 'delete', 137, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (139, 'project.project.deliver', 'پروژه‌ها — تحویل', 'project', 'deliver', 138, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (140, 'task.task.view', 'وظایف — مشاهده', 'task', 'view', 139, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (141, 'task.task.view_all', 'وظایف — مشاهده همه', 'task', 'view_all', 140, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (142, 'task.task.create', 'وظایف — ایجاد', 'task', 'create', 141, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (143, 'task.task.edit', 'وظایف — ویرایش', 'task', 'edit', 142, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (144, 'task.task.delete', 'وظایف — حذف', 'task', 'delete', 143, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (145, 'task.task.approve', 'وظایف — تأیید', 'task', 'approve', 144, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (146, 'finance.expense.view', 'هزینه‌ها — مشاهده', 'finance', 'view', 145, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (147, 'finance.expense.create', 'هزینه‌ها — ایجاد', 'finance', 'create', 146, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (148, 'finance.expense.edit', 'هزینه‌ها — ویرایش', 'finance', 'edit', 147, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (149, 'finance.category.view', 'دسته‌های مالی — مشاهده', 'finance', 'view', 148, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (150, 'finance.category.manage', 'دسته‌های مالی — مدیریت', 'finance', 'manage', 149, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (151, 'finance.report.view', 'گزارش مالی — مشاهده', 'finance', 'view', 150, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (152, 'finance.report.export', 'گزارش مالی — خروجی', 'finance', 'export', 151, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (153, 'report.dashboard.view', 'داشبورد مدیریتی — مشاهده', 'report', 'view', 152, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (154, 'customer-portal.portal.access', 'پنل مشتری — دسترسی', 'customer-portal', 'access', 153, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (155, 'customer-portal.ticket.create', 'تیکت مشتری — ایجاد', 'customer-portal', 'create', 154, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (156, 'customer-portal.requirement.create', 'نیازمندی مشتری — ایجاد', 'customer-portal', 'create', 155, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `permissions` VALUES (157, 'catalog.price.delete', 'حذف تعرفه‌ها', 'catalog', 'delete', 156, '2026-12-04 20:32:47', '2026-12-04 20:32:47');

-- ----------------------------
-- Table structure for product_categories
-- ----------------------------
DROP TABLE IF EXISTS `product_categories`;
CREATE TABLE `product_categories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `product_categories_slug_unique`(`slug` ASC) USING BTREE,
  INDEX `product_categories_parent_id_foreign`(`parent_id` ASC) USING BTREE,
  CONSTRAINT `product_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of product_categories
-- ----------------------------
INSERT INTO `product_categories` VALUES (1, NULL, 'وب‌سایت و فروشگاه', 'web-shop', 1, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `product_categories` VALUES (2, NULL, 'نرم‌افزار اختصاصی', 'custom-software', 2, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for product_features
-- ----------------------------
DROP TABLE IF EXISTS `product_features`;
CREATE TABLE `product_features`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `product_features_product_id_foreign`(`product_id` ASC) USING BTREE,
  CONSTRAINT `product_features_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 15 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of product_features
-- ----------------------------
INSERT INTO `product_features` VALUES (1, 1, 'طراحی اختصاصی رابط کاربری', 1);
INSERT INTO `product_features` VALUES (2, 1, 'درگاه پرداخت آنلاین', 2);
INSERT INTO `product_features` VALUES (3, 1, 'مدیریت محصول و انبار', 3);
INSERT INTO `product_features` VALUES (4, 1, 'سئو پایه و بهینه‌سازی سرعت', 4);
INSERT INTO `product_features` VALUES (5, 1, 'آموزش تیم فروش', 5);
INSERT INTO `product_features` VALUES (6, 2, 'معماری اختصاصی مطابق نیاز شما', 1);
INSERT INTO `product_features` VALUES (7, 2, 'پنل مدیریت پیشرفته', 2);
INSERT INTO `product_features` VALUES (8, 2, 'API و اتصال به سامانه‌های بیرونی', 3);
INSERT INTO `product_features` VALUES (9, 2, 'امنیت و مقیاس‌پذیری سازمانی', 4);
INSERT INTO `product_features` VALUES (10, 2, 'تحویل سورس‌کد کامل', 5);
INSERT INTO `product_features` VALUES (11, 3, 'منوی دیجیتال با QR کد', 1);
INSERT INTO `product_features` VALUES (12, 3, 'سفارش‌گیری آنلاین', 2);
INSERT INTO `product_features` VALUES (13, 3, 'پنل آشپزخانه و مدیریت سفارش', 3);
INSERT INTO `product_features` VALUES (14, 3, 'گزارش فروش روزانه', 4);

-- ----------------------------
-- Table structure for product_plans
-- ----------------------------
DROP TABLE IF EXISTS `product_plans`;
CREATE TABLE `product_plans`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `product_plans_product_id_slug_unique`(`product_id` ASC, `slug` ASC) USING BTREE,
  CONSTRAINT `product_plans_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of product_plans
-- ----------------------------
INSERT INTO `product_plans` VALUES (1, 1, 'اقتصادی', 'standard', 'قالب آماده با شخصی‌سازی کامل', 1, 1);
INSERT INTO `product_plans` VALUES (2, 1, 'حرفه‌ای', 'pro', 'طراحی کاملاً اختصاصی + افزونه‌های تجاری', 1, 2);
INSERT INTO `product_plans` VALUES (3, 2, 'پایه', 'base', 'فروشگاه کامل با امکانات استاندارد', 1, 1);
INSERT INTO `product_plans` VALUES (4, 2, 'سازمانی', 'enterprise', 'امکانات پیشرفته + یکپارچه‌سازی‌ها', 1, 2);
INSERT INTO `product_plans` VALUES (5, 3, 'تک‌شعبه', 'single', 'مناسب یک شعبه', 1, 1);
INSERT INTO `product_plans` VALUES (6, 3, 'چندشعبه‌ای', 'multi', 'مدیریت مرکزی چند شعبه', 1, 2);

-- ----------------------------
-- Table structure for product_prices
-- ----------------------------
DROP TABLE IF EXISTS `product_prices`;
CREATE TABLE `product_prices`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint UNSIGNED NOT NULL,
  `plan_id` bigint UNSIGNED NULL DEFAULT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `valid_from` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `valid_to` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` bigint UNSIGNED NULL DEFAULT NULL,
  `note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `product_prices_plan_id_foreign`(`plan_id` ASC) USING BTREE,
  INDEX `product_prices_approved_by_foreign`(`approved_by` ASC) USING BTREE,
  INDEX `product_prices_product_id_plan_id_is_active_index`(`product_id` ASC, `plan_id` ASC, `is_active` ASC) USING BTREE,
  INDEX `product_prices_is_active_index`(`is_active` ASC) USING BTREE,
  CONSTRAINT `product_prices_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `product_prices_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `product_plans` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `product_prices_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 10 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of product_prices
-- ----------------------------
INSERT INTO `product_prices` VALUES (1, 1, 1, 400000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (2, 1, 2, 600000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (3, 1, NULL, 400000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (4, 2, 3, 800000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (5, 2, 4, 1200000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (6, 2, NULL, 800000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (7, 3, 5, 400000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (8, 3, 6, 600000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `product_prices` VALUES (9, 3, NULL, 400000000, '2026-12-04 18:43:40', NULL, 1, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);

-- ----------------------------
-- Table structure for products
-- ----------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint UNSIGNED NULL DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `execution_time_note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `support_terms` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `extra_services` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `sort` smallint UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `products_code_unique`(`code` ASC) USING BTREE,
  UNIQUE INDEX `products_slug_unique`(`slug` ASC) USING BTREE,
  INDEX `products_category_id_foreign`(`category_id` ASC) USING BTREE,
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of products
-- ----------------------------
INSERT INTO `products` VALUES (1, 1, 'PRD-WORDPRES', 'فروشگاه اینترنتی وردپرسی', 'wordpress-shop', NULL, 'راه‌اندازی فروشگاه اینترنتی حرفه‌ای بر پایه ووکامرس؛ مناسب شروع سریع فروش آنلاین با هزینه بهینه.', 'طراحی و راه‌اندازی کامل فروشگاه اینترنتی با وردپرس و ووکامرس شامل:\n• نصب و پیکربندی کامل فروشگاه\n• طراحی اختصاصی صفحه اصلی و صفحات محصول\n• اتصال درگاه پرداخت و تنظیمات ارسال\n• آموزش مدیریت فروشگاه به تیم شما\n• بهینه‌سازی سرعت و سئو پایه', '۳ تا ۵ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `products` VALUES (2, 2, 'PRD-CUSTOMLA', 'فروشگاه اینترنتی اختصاصی (Laravel)', 'custom-laravel-shop', NULL, 'توسعه فروشگاه اختصاصی با لاراول؛ برای کسب‌وکارهایی که نیاز به امکانات منحصربه‌فرد و مقیاس‌پذیری دارند.', 'توسعه فروشگاه اختصاصی با فریم‌ورک لاراول:\n• تحلیل نیازها و طراحی معماری\n• پنل مدیریت اختصاصی\n• هرگونه منطق کسب‌وکار خاص شما\n• API و اتصال به سامانه‌های دیگر\n• مقیاس‌پذیری و امنیت بالا\n• تحویل سورس‌کد کامل', '۸ تا ۱۲ هفته کاری', '۶ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 2, '2026-12-04 18:43:40', '2026-12-04 18:43:40', NULL);
INSERT INTO `products` VALUES (3, 2, 'PRD-RESTAURA', 'سامانه سفارش‌گیری آنلاین رستوران', 'restaurant-ordering', 'storage/products/9QSZomShswXzBbnZ3uWYoipYeIs9UJ2iIYi2Lis3.jpg', 'سامانه سفارش‌گیری آنلاین اختصاصی برای رستوران‌ها و کافه‌ها با منوی دیجیتال و پنل مدیریت سفارش.', 'سامانه سفارش‌گیری آنلاین برای رستوران:\r\n• منوی دیجیتال با تصاویر و قیمت\r\n• سفارش‌گیری آنلاین مشتری\r\n• پنل مدیریت سفارش‌ها و آشپزخانه\r\n• گزارش فروش روزانه\r\n• QR کد منو برای میزها', '۴ تا ۶ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 3, '2026-12-04 18:43:40', '2026-12-04 21:48:42', NULL);

-- ----------------------------
-- Table structure for project_costs
-- ----------------------------
DROP TABLE IF EXISTS `project_costs`;
CREATE TABLE `project_costs`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` bigint UNSIGNED NULL DEFAULT NULL,
  `contract_id` bigint UNSIGNED NULL DEFAULT NULL,
  `order_id` bigint UNSIGNED NULL DEFAULT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `spent_at` date NOT NULL,
  `cost_type` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct',
  `billable_to_customer` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `project_costs_order_id_foreign`(`order_id` ASC) USING BTREE,
  INDEX `project_costs_category_id_foreign`(`category_id` ASC) USING BTREE,
  INDEX `project_costs_approved_by_foreign`(`approved_by` ASC) USING BTREE,
  INDEX `project_costs_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `project_costs_project_id_cost_type_index`(`project_id` ASC, `cost_type` ASC) USING BTREE,
  INDEX `project_costs_contract_id_index`(`contract_id` ASC) USING BTREE,
  INDEX `project_costs_cost_type_approved_by_index`(`cost_type` ASC, `approved_by` ASC) USING BTREE,
  CONSTRAINT `project_costs_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `project_costs_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `financial_categories` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `project_costs_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `project_costs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `project_costs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `project_costs_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of project_costs
-- ----------------------------

-- ----------------------------
-- Table structure for project_members
-- ----------------------------
DROP TABLE IF EXISTS `project_members`;
CREATE TABLE `project_members`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `role_in_project` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `project_members_project_id_user_id_unique`(`project_id` ASC, `user_id` ASC) USING BTREE,
  INDEX `project_members_user_id_foreign`(`user_id` ASC) USING BTREE,
  CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of project_members
-- ----------------------------

-- ----------------------------
-- Table structure for projects
-- ----------------------------
DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `contract_id` bigint UNSIGNED NULL DEFAULT NULL,
  `manager_id` bigint UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `due_date` date NULL DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planning',
  `progress_percent` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `customer_approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `projects_code_unique`(`code` ASC) USING BTREE,
  INDEX `projects_contract_id_foreign`(`contract_id` ASC) USING BTREE,
  INDEX `projects_manager_id_foreign`(`manager_id` ASC) USING BTREE,
  INDEX `projects_status_index`(`status` ASC) USING BTREE,
  INDEX `projects_customer_id_status_index`(`customer_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `projects_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `projects_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `projects_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of projects
-- ----------------------------

-- ----------------------------
-- Table structure for quotations
-- ----------------------------
DROP TABLE IF EXISTS `quotations`;
CREATE TABLE `quotations`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `version` smallint UNSIGNED NOT NULL DEFAULT 1,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `valid_until` timestamp NULL DEFAULT NULL,
  `subtotal` bigint UNSIGNED NOT NULL,
  `discount_amount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `total` bigint UNSIGNED NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `note` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `quotations_code_unique`(`code` ASC) USING BTREE,
  INDEX `quotations_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `quotations_order_id_version_index`(`order_id` ASC, `version` ASC) USING BTREE,
  CONSTRAINT `quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `quotations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of quotations
-- ----------------------------

-- ----------------------------
-- Table structure for referral_visits
-- ----------------------------
DROP TABLE IF EXISTS `referral_visits`;
CREATE TABLE `referral_visits`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `marketer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_hash` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `user_agent` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `visited_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `referral_visits_marketer_id_foreign`(`marketer_id` ASC) USING BTREE,
  INDEX `referral_visits_code_index`(`code` ASC) USING BTREE,
  CONSTRAINT `referral_visits_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of referral_visits
-- ----------------------------

-- ----------------------------
-- Table structure for reminders
-- ----------------------------
DROP TABLE IF EXISTS `reminders`;
CREATE TABLE `reminders`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `remindable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `remindable_id` bigint UNSIGNED NULL DEFAULT NULL,
  `due_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `done_at` timestamp NULL DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `reminders_user_id_foreign`(`user_id` ASC) USING BTREE,
  INDEX `reminders_remindable_type_remindable_id_index`(`remindable_type` ASC, `remindable_id` ASC) USING BTREE,
  INDEX `reminders_due_at_index`(`due_at` ASC) USING BTREE,
  CONSTRAINT `reminders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of reminders
-- ----------------------------

-- ----------------------------
-- Table structure for requirement_histories
-- ----------------------------
DROP TABLE IF EXISTS `requirement_histories`;
CREATE TABLE `requirement_histories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `requirement_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `to_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `requirement_histories_requirement_id_foreign`(`requirement_id` ASC) USING BTREE,
  INDEX `requirement_histories_user_id_foreign`(`user_id` ASC) USING BTREE,
  CONSTRAINT `requirement_histories_requirement_id_foreign` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `requirement_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of requirement_histories
-- ----------------------------

-- ----------------------------
-- Table structure for requirements
-- ----------------------------
DROP TABLE IF EXISTS `requirements`;
CREATE TABLE `requirements`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `project_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `expected_at` date NULL DEFAULT NULL,
  `reviewer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `estimate_hours` decimal(8, 2) NULL DEFAULT NULL,
  `estimate_amount` bigint NULL DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `rejection_reason` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `requirements_code_unique`(`code` ASC) USING BTREE,
  INDEX `requirements_reviewer_id_foreign`(`reviewer_id` ASC) USING BTREE,
  INDEX `requirements_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `requirements_status_index`(`status` ASC) USING BTREE,
  INDEX `requirements_customer_id_status_index`(`customer_id` ASC, `status` ASC) USING BTREE,
  INDEX `requirements_project_id_index`(`project_id` ASC) USING BTREE,
  CONSTRAINT `requirements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `requirements_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `requirements_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of requirements
-- ----------------------------

-- ----------------------------
-- Table structure for role_user
-- ----------------------------
DROP TABLE IF EXISTS `role_user`;
CREATE TABLE `role_user`  (
  `user_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`, `role_id`) USING BTREE,
  INDEX `role_user_role_id_foreign`(`role_id` ASC) USING BTREE,
  CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of role_user
-- ----------------------------
INSERT INTO `role_user` VALUES (1, 1);
INSERT INTO `role_user` VALUES (2, 2);
INSERT INTO `role_user` VALUES (3, 3);
INSERT INTO `role_user` VALUES (4, 4);
INSERT INTO `role_user` VALUES (5, 5);
INSERT INTO `role_user` VALUES (6, 7);
INSERT INTO `role_user` VALUES (7, 8);
INSERT INTO `role_user` VALUES (8, 9);
INSERT INTO `role_user` VALUES (9, 11);
INSERT INTO `role_user` VALUES (10, 12);
INSERT INTO `role_user` VALUES (11, 13);
INSERT INTO `role_user` VALUES (12, 5);
INSERT INTO `role_user` VALUES (13, 5);
INSERT INTO `role_user` VALUES (14, 5);

-- ----------------------------
-- Table structure for roles
-- ----------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `roles_name_unique`(`name` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 14 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of roles
-- ----------------------------
INSERT INTO `roles` VALUES (1, 'super-admin', 'مدیر کل', 'دسترسی کامل به تمام بخش‌های سامانه', 1, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `roles` VALUES (2, 'sales-manager', 'مدیر فروش', 'مدیریت کامل CRM و فروش', 1, '2026-12-04 18:43:39', '2026-12-04 18:43:39');
INSERT INTO `roles` VALUES (3, 'sales-agent', 'کارشناس فروش', 'CRM محدود به پرونده‌های خود', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (4, 'marketing-manager', 'مدیر بازاریابی', 'مدیریت شبکه بازاریابی، لینک‌ها و کمپین‌ها', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (5, 'marketer', 'بازاریاب', 'پنل بازاریاب — داده خود و زیرمجموعه', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (6, 'sales-representative', 'نماینده فروش', 'مانند بازاریاب؛ بدون زیرمجموعه چندسطحی', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (7, 'support-manager', 'مدیر پشتیبانی', 'مدیریت کل تیکت‌ها و SLA', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (8, 'support-agent', 'کارشناس پشتیبانی', 'پاسخ‌گویی به تیکت‌های تخصیصی', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (9, 'tech-manager', 'مدیر فنی', 'مدیریت پروژه‌ها، نیازمندی‌ها و وظایف', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (10, 'developer', 'توسعه‌دهنده', 'وظایف تخصیصی و گزارش کار', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (11, 'finance-manager', 'مدیر مالی', 'مدیریت پرداخت‌ها، هزینه‌ها، پورسانت و کیف پول', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (12, 'content-manager', 'مدیر محتوا', 'مدیریت محصولات و محتوای عمومی', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `roles` VALUES (13, 'customer', 'مشتری', 'پنل مشتری — فقط داده خود', 1, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for sessions
-- ----------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions`  (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `sessions_user_id_index`(`user_id` ASC) USING BTREE,
  INDEX `sessions_last_activity_index`(`last_activity` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of sessions
-- ----------------------------
INSERT INTO `sessions` VALUES ('4JvuJWjCdPafn0bFV75l26k4ex7c0a2J97qTFdLl', NULL, '::1', 'curl/8.22.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiWk85V0FBOHZLQWY0NzlFYzU3eHl5ZUliQTRYc1BiRFRoa2xJb0dOYSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo1MToiaHR0cDovL2xvY2FsaG9zdC9pZGVoYmFuLWFsbWFzL3B1YmxpYy9hZG1pbi9uZXR3b3JrIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTE6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4vbmV0d29yayI7czo1OiJyb3V0ZSI7czoxOToiYWRtaW4ubmV0d29yay5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796403924);
INSERT INTO `sessions` VALUES ('8xQiyDBCB4z6H2bscWwSubggMcGAYXwEXBYtnNot', NULL, '::1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoib25ERGdrZGs3emcyNG5IWUE3RnZFaGRoUE84VzZzN1l0Z2lqTUVTRyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDY6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJvZHVjdHMiO3M6NToicm91dGUiO3M6MjE6InB1YmxpYy5wcm9kdWN0cy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796406513);
INSERT INTO `sessions` VALUES ('902HuInp0AkqoWgHVDLxF1AtUrDzGxlrTBfvkE4q', NULL, '::1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiV3dNTjJuS1dadnpDcmEwTk5vb0RISVl0RmV5RkRwVUxvWU9ZdGJ1OCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJpY2luZyI7czo1OiJyb3V0ZSI7czoxNDoicHVibGljLnByaWNpbmciO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796404904);
INSERT INTO `sessions` VALUES ('CNNs9QZdLRZ6IxDXFqHwd7L3E7gco5pTZYysDpoU', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiOVo3QnhNb2dPZHQ0UmRtcThxYVV3TXNFWU5TaDBIYlBNbHNPcWlBdiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NjY6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJvZHVjdHMvcmVzdGF1cmFudC1vcmRlcmluZyI7czo1OiJyb3V0ZSI7czoyMDoicHVibGljLnByb2R1Y3RzLnNob3ciO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJhZDkxMWViMDQ4NjE0YzhlYzYwNjFlODc3NTExZTc5OTBiOGE5MDA2ZmQyYTk2NTM0NTlkMTdjMDMwM2JmNWVhIjt9', 1796408343);
INSERT INTO `sessions` VALUES ('faU1ZBhT08Cda6K8KVopKzHZy9onwLUZWMUkpSqA', NULL, '::1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZjBGMmhQdDRObW9sV0VWU2pUZ3RNSmNac2NHWlliQ053aHh2OVVobiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJpY2luZyI7czo1OiJyb3V0ZSI7czoxNDoicHVibGljLnByaWNpbmciO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796406514);
INSERT INTO `sessions` VALUES ('FEz8uiky2K3IwYA9UdTZjGonkuepWUoAC4yczBJ4', NULL, '::1', 'curl/8.22.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVGphM3Zzd0dkVTJJbE5QekNvUU9Na1hMdWRDVEs4Q28zTktsSk1ORSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo1MToiaHR0cDovL2xvY2FsaG9zdC9pZGVoYmFuLWFsbWFzL3B1YmxpYy9hZG1pbi9uZXR3b3JrIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTE6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4vbmV0d29yayI7czo1OiJyb3V0ZSI7czoxOToiYWRtaW4ubmV0d29yay5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796405022);
INSERT INTO `sessions` VALUES ('JKXAgG2YPEIQr6YdltDJa5G8fsa8aIU4SfIgSLIJ', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVVF2cUxrREFRYk01T05mczN5dU5RWVVVRWhnOE5sNXhFRXk3OTlZSSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796410645);
INSERT INTO `sessions` VALUES ('LL3IsMMF3WnddpLjxPmhAwX70W0k4aXvFFCLSy9d', NULL, '::1', 'curl/8.22.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiUG9VUWFqSHY4ek5jUTFzZUFZbFM0WVZhaTQ4WjhJMFBWQWh0QTBpZyI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo1MToiaHR0cDovL2xvY2FsaG9zdC9pZGVoYmFuLWFsbWFzL3B1YmxpYy9hZG1pbi9uZXR3b3JrIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTE6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4vbmV0d29yayI7czo1OiJyb3V0ZSI7czoxOToiYWRtaW4ubmV0d29yay5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796404903);
INSERT INTO `sessions` VALUES ('RaX3NHazPRB8rzwvgp1BFSYnPDlhesdVEYzHSLf4', NULL, '192.168.45.42', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Mobile Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiS0FNREpuTEtOekp1bnRUSnV1ZEppRzZ3TWx2UTJmdWtKUk5QYXpISCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Njg6Imh0dHA6Ly8xOTIuMTY4LjQ1LjEzMy9pZGVoYmFuLWFsbWFzL3B1YmxpYy9vcmRlci9yZXN0YXVyYW50LW9yZGVyaW5nIjtzOjU6InJvdXRlIjtzOjE3OiJwdWJsaWMub3JkZXIuc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796411129);
INSERT INTO `sessions` VALUES ('TkPf3T5NihwOS4OAmHu0JSXR7sUVAdBzE2x8jUGz', NULL, '::1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVFpDYmJoNXllQ0lOYlM5NDNXUW5IamNtRUFvT1lJaE9TQWlnUHpkaSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJpY2luZyI7czo1OiJyb3V0ZSI7czoxNDoicHVibGljLnByaWNpbmciO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1796405023);
INSERT INTO `sessions` VALUES ('wBHK4DuxIOx95itwmSe38tP4hp1lZvCuDTQKNYwo', NULL, '::1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibHFRek95Q0xrTU9CUlZsZjhKWWlsQzdxakptTEtHQ3RTRmROc0dQSSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDY6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvcHJvZHVjdHMiO3M6NToicm91dGUiO3M6MjE6InB1YmxpYy5wcm9kdWN0cy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1796404904);

-- ----------------------------
-- Table structure for site_slides
-- ----------------------------
DROP TABLE IF EXISTS `site_slides`;
CREATE TABLE `site_slides`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL COMMENT 'عنوان/برچسب اسلاید (alt تصویر و فهرست پنل)',
  `image_path` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'مسیر تصویر اسلاید',
  `sort` int UNSIGNED NOT NULL DEFAULT 0 COMMENT 'ترتیب نمایش — کوچک‌تر جلوتر',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of site_slides
-- ----------------------------
INSERT INTO `site_slides` VALUES (1, 'ایده‌بان الماس', '/images/site/hero-composite.jpg', 1, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `site_slides` VALUES (2, 'ایده‌بان الماس', '/images/site/hero-bg.jpg', 2, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `site_slides` VALUES (3, 'توسعه نرم‌افزار اختصاصی', '/images/site/product-laravel.jpg', 3, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `site_slides` VALUES (4, 'رشد و همکاری', '/images/site/cooperation-network.jpg', 4, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for sla_rules
-- ----------------------------
DROP TABLE IF EXISTS `sla_rules`;
CREATE TABLE `sla_rules`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint UNSIGNED NULL DEFAULT NULL,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `first_response_minutes` int UNSIGNED NOT NULL,
  `resolve_minutes` int UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `sla_rules_category_id_foreign`(`category_id` ASC) USING BTREE,
  CONSTRAINT `sla_rules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `ticket_categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of sla_rules
-- ----------------------------
INSERT INTO `sla_rules` VALUES (1, 'بحرانی — پاسخ ۶۰ دقیقه، حل ۴ ساعت', NULL, 'critical', 60, 240, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `sla_rules` VALUES (2, 'زیاد — پاسخ ۲ ساعت، حل ۸ ساعت', NULL, 'high', 120, 480, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `sla_rules` VALUES (3, 'متوسط — پاسخ ۴ ساعت، حل ۲۴ ساعت', NULL, 'medium', 240, 1440, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `sla_rules` VALUES (4, 'کم — پاسخ ۸ ساعت، حل ۴۸ ساعت', NULL, 'low', 480, 2880, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for system_settings
-- ----------------------------
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `group` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `updated_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `system_settings_key_unique`(`key` ASC) USING BTREE,
  INDEX `system_settings_updated_by_foreign`(`updated_by` ASC) USING BTREE,
  INDEX `system_settings_group_index`(`group` ASC) USING BTREE,
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 13 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of system_settings
-- ----------------------------
INSERT INTO `system_settings` VALUES (1, 'site_name', 'ایده‌بان الماس', 'general', 'string', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (2, 'site_tagline', 'سامانه جامع مدیریت کسب‌وکار', 'general', 'string', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (3, 'site_phone', '', 'general', 'string', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (4, 'site_email', '', 'general', 'string', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (5, 'mlm_multi_level_enabled', '0', 'mlm', 'bool', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (6, 'attribution_window_days', '30', 'mlm', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (7, 'commission_hold_days', '14', 'mlm', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (8, 'direct_commission_tiers', '[{\"min\":1,\"max\":4,\"rate\":10},{\"min\":5,\"max\":10,\"rate\":15},{\"min\":11,\"max\":null,\"rate\":25}]', 'mlm', 'string', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (9, 'withdrawal_min_amount', '10000000', 'mlm', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (10, 'withdrawal_max_amount', '0', 'mlm', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (11, 'login_max_attempts', '5', 'security', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');
INSERT INTO `system_settings` VALUES (12, 'password_min_length', '8', 'security', 'int', NULL, '2026-12-04 18:43:40', '2026-12-04 18:43:40');

-- ----------------------------
-- Table structure for task_comments
-- ----------------------------
DROP TABLE IF EXISTS `task_comments`;
CREATE TABLE `task_comments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `task_comments_task_id_foreign`(`task_id` ASC) USING BTREE,
  INDEX `task_comments_user_id_foreign`(`user_id` ASC) USING BTREE,
  CONSTRAINT `task_comments_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `task_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of task_comments
-- ----------------------------

-- ----------------------------
-- Table structure for tasks
-- ----------------------------
DROP TABLE IF EXISTS `tasks`;
CREATE TABLE `tasks`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` bigint UNSIGNED NULL DEFAULT NULL,
  `requirement_id` bigint UNSIGNED NULL DEFAULT NULL,
  `parent_task_id` bigint UNSIGNED NULL DEFAULT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `assignee_id` bigint UNSIGNED NULL DEFAULT NULL,
  `creator_id` bigint UNSIGNED NOT NULL,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'todo',
  `due_date` date NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `progress` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `estimate_hours` decimal(8, 2) NULL DEFAULT NULL,
  `blocked_reason` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `needs_approval` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `tasks_requirement_id_foreign`(`requirement_id` ASC) USING BTREE,
  INDEX `tasks_parent_task_id_foreign`(`parent_task_id` ASC) USING BTREE,
  INDEX `tasks_creator_id_foreign`(`creator_id` ASC) USING BTREE,
  INDEX `tasks_approved_by_foreign`(`approved_by` ASC) USING BTREE,
  INDEX `tasks_project_id_status_index`(`project_id` ASC, `status` ASC) USING BTREE,
  INDEX `tasks_assignee_id_status_index`(`assignee_id` ASC, `status` ASC) USING BTREE,
  CONSTRAINT `tasks_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `tasks_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `tasks_creator_id_foreign` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `tasks_parent_task_id_foreign` FOREIGN KEY (`parent_task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `tasks_requirement_id_foreign` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of tasks
-- ----------------------------

-- ----------------------------
-- Table structure for ticket_assignments
-- ----------------------------
DROP TABLE IF EXISTS `ticket_assignments`;
CREATE TABLE `ticket_assignments`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint UNSIGNED NOT NULL,
  `assignee_id` bigint UNSIGNED NOT NULL,
  `assigned_by` bigint UNSIGNED NULL DEFAULT NULL,
  `note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `ticket_assignments_ticket_id_foreign`(`ticket_id` ASC) USING BTREE,
  INDEX `ticket_assignments_assignee_id_foreign`(`assignee_id` ASC) USING BTREE,
  INDEX `ticket_assignments_assigned_by_foreign`(`assigned_by` ASC) USING BTREE,
  CONSTRAINT `ticket_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ticket_assignments_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ticket_assignments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of ticket_assignments
-- ----------------------------

-- ----------------------------
-- Table structure for ticket_categories
-- ----------------------------
DROP TABLE IF EXISTS `ticket_categories`;
CREATE TABLE `ticket_categories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_id` bigint UNSIGNED NULL DEFAULT NULL,
  `default_priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `sla_rule_id` bigint UNSIGNED NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `ticket_categories_department_id_foreign`(`department_id` ASC) USING BTREE,
  INDEX `ticket_categories_sla_rule_id_index`(`sla_rule_id` ASC) USING BTREE,
  CONSTRAINT `ticket_categories_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of ticket_categories
-- ----------------------------
INSERT INTO `ticket_categories` VALUES (1, 'خرید و حسابداری', NULL, 'medium', 3, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `ticket_categories` VALUES (2, 'خطای فنی سامانه', NULL, 'high', 2, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `ticket_categories` VALUES (3, 'سایت پایین آمده', NULL, 'critical', 1, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');
INSERT INTO `ticket_categories` VALUES (4, 'درخواست آموزش', NULL, 'low', NULL, 1, '2026-12-04 18:43:44', '2026-12-04 18:43:44');

-- ----------------------------
-- Table structure for ticket_messages
-- ----------------------------
DROP TABLE IF EXISTS `ticket_messages`;
CREATE TABLE `ticket_messages`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint UNSIGNED NOT NULL,
  `sender_id` bigint UNSIGNED NOT NULL,
  `sender_role` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `ticket_messages_ticket_id_foreign`(`ticket_id` ASC) USING BTREE,
  INDEX `ticket_messages_sender_id_foreign`(`sender_id` ASC) USING BTREE,
  CONSTRAINT `ticket_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ticket_messages_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of ticket_messages
-- ----------------------------

-- ----------------------------
-- Table structure for ticket_status_histories
-- ----------------------------
DROP TABLE IF EXISTS `ticket_status_histories`;
CREATE TABLE `ticket_status_histories`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `to_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NULL DEFAULT NULL,
  `note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `ticket_status_histories_ticket_id_foreign`(`ticket_id` ASC) USING BTREE,
  INDEX `ticket_status_histories_user_id_foreign`(`user_id` ASC) USING BTREE,
  CONSTRAINT `ticket_status_histories_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `ticket_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of ticket_status_histories
-- ----------------------------

-- ----------------------------
-- Table structure for tickets
-- ----------------------------
DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NULL DEFAULT NULL,
  `opener_id` bigint UNSIGNED NOT NULL,
  `channel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'panel',
  `category_id` bigint UNSIGNED NOT NULL,
  `priority` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `subject` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sla_first_response_due` timestamp NULL DEFAULT NULL,
  `sla_resolve_due` timestamp NULL DEFAULT NULL,
  `first_response_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `sla_warned_at` timestamp NULL DEFAULT NULL,
  `sla_response_breached_at` timestamp NULL DEFAULT NULL,
  `sla_resolve_breached_at` timestamp NULL DEFAULT NULL,
  `satisfaction_rating` tinyint UNSIGNED NULL DEFAULT NULL,
  `satisfaction_note` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `assignee_id` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `tickets_code_unique`(`code` ASC) USING BTREE,
  INDEX `tickets_customer_id_foreign`(`customer_id` ASC) USING BTREE,
  INDEX `tickets_opener_id_foreign`(`opener_id` ASC) USING BTREE,
  INDEX `tickets_category_id_foreign`(`category_id` ASC) USING BTREE,
  INDEX `tickets_status_index`(`status` ASC) USING BTREE,
  INDEX `tickets_assignee_id_status_index`(`assignee_id` ASC, `status` ASC) USING BTREE,
  INDEX `tickets_sla_first_response_due_index`(`sla_first_response_due` ASC) USING BTREE,
  INDEX `tickets_sla_resolve_due_index`(`sla_resolve_due` ASC) USING BTREE,
  CONSTRAINT `tickets_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `tickets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `ticket_categories` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `tickets_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `tickets_opener_id_foreign` FOREIGN KEY (`opener_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of tickets
-- ----------------------------

-- ----------------------------
-- Table structure for users
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `fullname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `city` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `cooperation_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `department_id` bigint UNSIGNED NULL DEFAULT NULL,
  `manager_id` bigint UNSIGNED NULL DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `users_mobile_unique`(`mobile` ASC) USING BTREE,
  UNIQUE INDEX `users_email_unique`(`email` ASC) USING BTREE,
  INDEX `users_department_id_foreign`(`department_id` ASC) USING BTREE,
  INDEX `users_manager_id_foreign`(`manager_id` ASC) USING BTREE,
  INDEX `users_status_index`(`status` ASC) USING BTREE,
  CONSTRAINT `users_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `users_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 15 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of users
-- ----------------------------
INSERT INTO `users` VALUES (1, 'مدیر کل سامانه', '09120000000', 'admin@idehban-almas.local', '$2y$10$Sj4pGJZ8ab3oU6kknXkhCeJXiV2PBdOqoZ2JNLYhXxQVe5EPyLXl.', NULL, NULL, 'تهران', 'active', 'full_time', NULL, NULL, NULL, '2026-12-04 18:43:40', '2026-12-04 19:27:42', '2026-12-04 18:43:41', '2026-12-04 19:27:42', NULL);
INSERT INTO `users` VALUES (2, 'مدیر فروش نمونه', '09120000001', NULL, '$2y$12$ai9neTZUNjhbwe8WyICebOPelZuGjwjV2Gt2KmiyREaJNaOUXVu1.', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:41', NULL, '2026-12-04 18:43:41', '2026-12-04 18:43:41', NULL);
INSERT INTO `users` VALUES (3, 'کارشناس فروش نمونه', '09120000002', NULL, '$2y$12$.1T2aXzIeXSKJtC6cD3tJuuNV/S1meEqlmjHocPdd2MNIiQab2gme', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:41', NULL, '2026-12-04 18:43:41', '2026-12-04 18:43:41', NULL);
INSERT INTO `users` VALUES (4, 'مدیر بازاریابی نمونه', '09120000003', NULL, '$2y$12$A/eYglsiuwHVM3lcSir4LO1ANKm2Q77qqKxShXgM2UeLZnz9I8WvO', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:41', NULL, '2026-12-04 18:43:41', '2026-12-04 18:43:41', NULL);
INSERT INTO `users` VALUES (5, 'بازاریاب نمونه', '09120000004', NULL, '$2y$12$4xqGmo.zclwWQGKWTW3FDuK6Z1Il7vAJdg8sIHaG/LeQxSZd3kHQm', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:41', NULL, '2026-12-04 18:43:42', '2026-12-04 18:43:42', NULL);
INSERT INTO `users` VALUES (6, 'مدیر پشتیبانی نمونه', '09120000005', NULL, '$2y$12$iXA3.RrKy1ahSnKj9TuzxeaP2h81mZzxyzyp43RBLEMTccTBE.l9S', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:42', NULL, '2026-12-04 18:43:42', '2026-12-04 18:43:42', NULL);
INSERT INTO `users` VALUES (7, 'کارشناس پشتیبانی نمونه', '09120000006', NULL, '$2y$12$EZ/EsMLPYfhGdnC3BAFYJ.fdDVQh0b0X0rV1xIk/.ncvDaVI2DBbW', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:42', NULL, '2026-12-04 18:43:42', '2026-12-04 18:43:42', NULL);
INSERT INTO `users` VALUES (8, 'مدیر فنی نمونه', '09120000007', NULL, '$2y$12$tTCUq3Gyh0qkN5m.Gu6o6e1.2i3SNA2wqtQq793NNYdHohGbmlqi2', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:42', NULL, '2026-12-04 18:43:43', '2026-12-04 18:43:43', NULL);
INSERT INTO `users` VALUES (9, 'مدیر مالی نمونه', '09120000008', NULL, '$2y$12$9nJ8pKL99E57ZNGzN2yrueS4CLT8YISQ4Z/3rKKFl5/XMg0i77Cw6', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:43', NULL, '2026-12-04 18:43:43', '2026-12-04 18:43:43', NULL);
INSERT INTO `users` VALUES (10, 'مدیر محتوا نمونه', '09120000009', NULL, '$2y$12$0SG0WG96xFdyPu7/WhHIAe5tokj7g9SJ5gYxj3QpSFKOmRRxIwc3q', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:43', NULL, '2026-12-04 18:43:43', '2026-12-04 18:43:43', NULL);
INSERT INTO `users` VALUES (11, 'مشتری نمونه', '09120000010', NULL, '$2y$12$5k1Xif5tRtraYg0Jm9xaVek4Sb8t4QgnLPUFOBta.hg6o59nH7Wq.', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 18:43:43', NULL, '2026-12-04 18:43:43', '2026-12-04 18:43:43', NULL);
INSERT INTO `users` VALUES (12, 'بازاریاب دمو 011', '09120000011', NULL, '$2y$12$z.J2gcn59h3xHtk4fgztnOSjYc0y1UPR61gR.Z656PhoPOt1xbfpO', NULL, NULL, NULL, 'active', 'marketer', NULL, NULL, NULL, '2026-12-04 18:43:43', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', NULL);
INSERT INTO `users` VALUES (13, 'بازاریاب دمو 012', '09120000012', NULL, '$2y$12$REuxwC84eZGN.ePNOmAhPurZarj2GSL13phTs82zy2yl6D3CsF9IK', NULL, NULL, NULL, 'active', 'marketer', NULL, NULL, NULL, '2026-12-04 18:43:44', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', NULL);
INSERT INTO `users` VALUES (14, 'بازاریاب دمو 013', '09120000013', NULL, '$2y$12$MQJGrNU8byRpfj1VFVWp9.TICqmKDpcMX3fTwRGUAHNGtFlLb/CVO', NULL, NULL, NULL, 'active', 'marketer', NULL, NULL, NULL, '2026-12-04 18:43:44', NULL, '2026-12-04 18:43:44', '2026-12-04 18:43:44', NULL);

-- ----------------------------
-- Table structure for wallet_transactions
-- ----------------------------
DROP TABLE IF EXISTS `wallet_transactions`;
CREATE TABLE `wallet_transactions`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `wallet_id` bigint UNSIGNED NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `balance_after` bigint UNSIGNED NOT NULL,
  `reference_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `reference_id` bigint UNSIGNED NULL DEFAULT NULL,
  `description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `wallet_transactions_code_unique`(`code` ASC) USING BTREE,
  INDEX `wallet_transactions_created_by_foreign`(`created_by` ASC) USING BTREE,
  INDEX `wallet_transactions_wallet_id_created_at_index`(`wallet_id` ASC, `created_at` ASC) USING BTREE,
  CONSTRAINT `wallet_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `wallet_transactions_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of wallet_transactions
-- ----------------------------

-- ----------------------------
-- Table structure for wallets
-- ----------------------------
DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `balance` bigint UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `wallets_user_id_unique`(`user_id` ASC) USING BTREE,
  CONSTRAINT `wallets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of wallets
-- ----------------------------

-- ----------------------------
-- Table structure for withdrawal_requests
-- ----------------------------
DROP TABLE IF EXISTS `withdrawal_requests`;
CREATE TABLE `withdrawal_requests`  (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `wallet_id` bigint UNSIGNED NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `bank_info` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `bank_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `reason` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `withdrawal_requests_code_unique`(`code` ASC) USING BTREE,
  INDEX `withdrawal_requests_wallet_id_foreign`(`wallet_id` ASC) USING BTREE,
  INDEX `withdrawal_requests_reviewed_by_foreign`(`reviewed_by` ASC) USING BTREE,
  INDEX `withdrawal_requests_user_id_status_index`(`user_id` ASC, `status` ASC) USING BTREE,
  INDEX `withdrawal_requests_status_index`(`status` ASC) USING BTREE,
  CONSTRAINT `withdrawal_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `withdrawal_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `withdrawal_requests_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of withdrawal_requests
-- ----------------------------

SET FOREIGN_KEY_CHECKS = 1;
