-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 05:08 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `edeban-al`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_approval_requests`
--

CREATE TABLE `ai_approval_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `tool_name` varchar(80) NOT NULL,
  `arguments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`arguments`)),
  `arguments_hash` char(64) NOT NULL,
  `summary` text NOT NULL,
  `requested_by` bigint(20) UNSIGNED NOT NULL,
  `connection_id` bigint(20) UNSIGNED DEFAULT NULL,
  `channel` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_note` varchar(500) DEFAULT NULL,
  `executed_at` timestamp NULL DEFAULT NULL,
  `result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`result`)),
  `error_message` varchar(500) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_chatbot_leads`
--

CREATE TABLE `ai_chatbot_leads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `lead_id` bigint(20) UNSIGNED NOT NULL,
  `kind` varchar(20) NOT NULL,
  `business_name` varchar(150) DEFAULT NULL,
  `need_type` varchar(150) DEFAULT NULL,
  `interested_product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `preferred_contact_time` varchar(100) DEFAULT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `consent_at` datetime NOT NULL,
  `consent_text` varchar(1000) NOT NULL,
  `summary` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chatbot_leads`
--

INSERT INTO `ai_chatbot_leads` (`id`, `session_id`, `lead_id`, `kind`, `business_name`, `need_type`, `interested_product_id`, `preferred_contact_time`, `priority`, `consent_at`, `consent_text`, `summary`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'consultation', NULL, NULL, NULL, NULL, 'medium', '2026-12-07 07:28:50', 'با ثبت این فرم موافقت می‌کنم که ایده‌بان الماس برای پیگیری درخواستم با من تماس بگیرد.', 'دستیار: در حال حاضر امکان پاسخ‌گویی خودکار وجود ندارد. می‌توانید با دکمه «ارتباط با کارشناس» درخواست خود را ثبت کنید. (کد پیگیری: AI-0A209B2883)\nکاربر: سلام\nدستیار: در حال حاضر امکان پاسخ‌گویی خودکار وجود ندارد. می‌توانید با دکمه «ارتباط با کارشناس» درخواست خود را ثبت کنید. (کد پیگیری: AI-127EC36D56)\nکاربر: سلام', '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `ai_chatbot_messages`
--

CREATE TABLE `ai_chatbot_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `role` varchar(20) NOT NULL,
  `content` text NOT NULL,
  `sources` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`sources`)),
  `flagged` tinyint(1) NOT NULL DEFAULT 0,
  `error_code` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chatbot_messages`
--

INSERT INTO `ai_chatbot_messages` (`id`, `session_id`, `role`, `content`, `sources`, `flagged`, `error_code`, `created_at`, `updated_at`) VALUES
(1, 1, 'user', 'سلام', NULL, 0, NULL, '2026-12-07 03:58:19', '2026-12-07 03:58:19'),
(2, 1, 'assistant', 'در حال حاضر امکان پاسخ‌گویی خودکار وجود ندارد. می‌توانید با دکمه «ارتباط با کارشناس» درخواست خود را ثبت کنید. (کد پیگیری: AI-127EC36D56)', NULL, 0, 'provider_missing', '2026-12-07 03:58:19', '2026-12-07 03:58:19'),
(3, 1, 'user', 'سلام', NULL, 0, NULL, '2026-12-07 03:58:41', '2026-12-07 03:58:41'),
(4, 1, 'assistant', 'در حال حاضر امکان پاسخ‌گویی خودکار وجود ندارد. می‌توانید با دکمه «ارتباط با کارشناس» درخواست خود را ثبت کنید. (کد پیگیری: AI-0A209B2883)', NULL, 0, 'provider_missing', '2026-12-07 03:58:41', '2026-12-07 03:58:41'),
(5, 1, 'system', 'درخواست شما با کد پیگیری LEAD-2026-0001 ثبت شد. کارشناسان ما به‌زودی با شما تماس می‌گیرند.', NULL, 0, NULL, '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `ai_chatbot_sessions`
--

CREATE TABLE `ai_chatbot_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `public_id` char(36) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_hash` char(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `handoff_requested_at` timestamp NULL DEFAULT NULL,
  `lead_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ticket_id` bigint(20) UNSIGNED DEFAULT NULL,
  `message_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chatbot_sessions`
--

INSERT INTO `ai_chatbot_sessions` (`id`, `public_id`, `user_id`, `customer_id`, `ip_hash`, `user_agent`, `status`, `handoff_requested_at`, `lead_id`, `ticket_id`, `message_count`, `last_message_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'bcaf4d5d-2ce5-49ef-a2d3-af5c510d77a0', 1, NULL, '12c82322781b7574fee6699b58969f08489766047ee01be773e8477318722548', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'handed_off', '2026-12-07 03:58:50', 1, NULL, 5, '2026-12-07 03:58:50', '2026-12-07 03:58:19', '2026-12-07 03:58:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ai_connections`
--

CREATE TABLE `ai_connections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `client_id` varchar(100) NOT NULL,
  `client_secret_hash` char(64) DEFAULT NULL,
  `registration_type` varchar(20) NOT NULL DEFAULT 'manual',
  `redirect_uris` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`redirect_uris`)),
  `client_metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`client_metadata`)),
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `access_level` varchar(20) NOT NULL DEFAULT 'read',
  `allowed_tools` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowed_tools`)),
  `rate_limit_per_minute` int(10) UNSIGNED DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `registered_resource` varchar(500) DEFAULT NULL,
  `allowed_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `secret_rotated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_conversations`
--

CREATE TABLE `ai_conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `model_name` varchar(150) DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_knowledge_categories`
--

CREATE TABLE `ai_knowledge_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `visibility` varchar(20) NOT NULL DEFAULT 'public',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_knowledge_chunks`
--

CREATE TABLE `ai_knowledge_chunks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `chunk_index` int(10) UNSIGNED NOT NULL,
  `content` text NOT NULL,
  `embedding` longtext DEFAULT NULL,
  `embedding_dim` smallint(5) UNSIGNED DEFAULT NULL,
  `token_estimate` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_knowledge_documents`
--

CREATE TABLE `ai_knowledge_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `type` varchar(10) NOT NULL,
  `visibility` varchar(20) NOT NULL DEFAULT 'public',
  `source_path` varchar(500) DEFAULT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) UNSIGNED DEFAULT NULL,
  `question` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `error_message` varchar(1000) DEFAULT NULL,
  `chunk_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `embedding_model` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_messages`
--

CREATE TABLE `ai_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `role` varchar(20) NOT NULL,
  `content` longtext DEFAULT NULL,
  `tool_calls` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tool_calls`)),
  `tool_call_id` varchar(100) DEFAULT NULL,
  `tool_name` varchar(80) DEFAULT NULL,
  `tool_status` varchar(30) DEFAULT NULL,
  `error_code` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_models`
--

CREATE TABLE `ai_models` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `model_id` varchar(150) NOT NULL,
  `owned_by` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_model_rates`
--

CREATE TABLE `ai_model_rates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL,
  `input_per_million` decimal(14,6) NOT NULL,
  `output_per_million` decimal(14,6) NOT NULL,
  `currency` varchar(8) NOT NULL DEFAULT 'USD',
  `effective_from` date NOT NULL,
  `source_note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_oauth_codes`
--

CREATE TABLE `ai_oauth_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` char(64) NOT NULL,
  `connection_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `redirect_uri` text NOT NULL,
  `code_challenge` varchar(128) NOT NULL,
  `code_challenge_method` varchar(10) NOT NULL DEFAULT 'S256',
  `scopes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`scopes`)),
  `resource` varchar(500) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_providers`
--

CREATE TABLE `ai_providers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `driver` varchar(30) NOT NULL DEFAULT 'openai',
  `base_url` varchar(255) DEFAULT NULL,
  `api_key` text DEFAULT NULL,
  `organization` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `last_tested_at` timestamp NULL DEFAULT NULL,
  `last_test_status` varchar(20) DEFAULT NULL,
  `last_test_message` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_settings`
--

CREATE TABLE `ai_settings` (
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_settings`
--

INSERT INTO `ai_settings` (`key`, `value`, `updated_by`, `created_at`, `updated_at`) VALUES
('assistant.enabled', 'true', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('assistant.model', 'null', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.consent_text', '\"با ثبت این فرم موافقت می‌کنم که ایده‌بان الماس برای پیگیری درخواستم با من تماس بگیرد.\"', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.daily_ip_limit', '200', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.enabled', 'true', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.extra_instructions', 'null', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.fallback_message', '\"متأسفانه اطلاعات کافی برای پاسخ دقیق به این سؤال ندارم. می‌توانید درخواست تماس کارشناس ثبت کنید.\"', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.model', 'null', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.session_message_limit', '40', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.show_prices', 'true', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.title', '\"دستیار هوشمند ایده‌بان\"', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('chatbot.welcome', '\"سلام! من دستیار هوشمند ایده‌بان الماس هستم. درباره خدمات، محصولات یا ثبت درخواست مشاوره می‌توانم کمکتان کنم.\"', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('knowledge.embedding_model', 'null', 1, '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
('mcp.last_known_url', '\"http:\\/\\/localhost\\/idehban-almas\\/public\\/mcp\"', 1, '2026-12-07 03:29:10', '2026-12-07 03:29:10');

-- --------------------------------------------------------

--
-- Table structure for table `ai_tokens`
--

CREATE TABLE `ai_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `connection_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(10) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `scopes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`scopes`)),
  `resource` varchar(500) NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_tools`
--

CREATE TABLE `ai_tools` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `requires_approval` tinyint(1) DEFAULT NULL,
  `description_override` text DEFAULT NULL,
  `version` varchar(20) DEFAULT NULL,
  `last_executed_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_tool_executions`
--

CREATE TABLE `ai_tool_executions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tool_name` varchar(80) NOT NULL,
  `tool_version` varchar(20) DEFAULT NULL,
  `channel` varchar(20) NOT NULL,
  `connection_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(30) NOT NULL,
  `arguments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`arguments`)),
  `result_summary` varchar(500) DEFAULT NULL,
  `error_code` varchar(50) DEFAULT NULL,
  `error_message` varchar(500) DEFAULT NULL,
  `duration_ms` int(10) UNSIGNED DEFAULT NULL,
  `trace_id` varchar(40) NOT NULL,
  `approval_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_logs`
--

CREATE TABLE `ai_usage_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED DEFAULT NULL,
  `model_id` bigint(20) UNSIGNED DEFAULT NULL,
  `model_name` varchar(150) DEFAULT NULL,
  `purpose` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `chatbot_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `conversation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `input_tokens` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `output_tokens` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_tokens` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `estimated_cost` decimal(16,8) DEFAULT NULL,
  `currency` varchar(8) DEFAULT NULL,
  `rate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'success',
  `error_code` varchar(50) DEFAULT NULL,
  `latency_ms` int(10) UNSIGNED DEFAULT NULL,
  `trace_id` varchar(40) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `attachable_type` varchar(255) NOT NULL,
  `attachable_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `disk` varchar(255) NOT NULL DEFAULT 'local',
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attributions`
--

CREATE TABLE `attributions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `marketer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) DEFAULT NULL,
  `source` varchar(255) NOT NULL DEFAULT 'link',
  `status` varchar(255) NOT NULL DEFAULT 'attributed',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `module` varchar(50) NOT NULL,
  `auditable_type` varchar(255) DEFAULT NULL,
  `auditable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip`, `user_agent`, `created_at`, `updated_at`) VALUES
(1, 1, 'product.updated', 'catalog', 'App\\Models\\Product', 3, '{\"image_path\":null,\"description\":\"\\u0633\\u0627\\u0645\\u0627\\u0646\\u0647 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0628\\u0631\\u0627\\u06cc \\u0631\\u0633\\u062a\\u0648\\u0631\\u0627\\u0646:\\n\\u2022 \\u0645\\u0646\\u0648\\u06cc \\u062f\\u06cc\\u062c\\u06cc\\u062a\\u0627\\u0644 \\u0628\\u0627 \\u062a\\u0635\\u0627\\u0648\\u06cc\\u0631 \\u0648 \\u0642\\u06cc\\u0645\\u062a\\n\\u2022 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0645\\u0634\\u062a\\u0631\\u06cc\\n\\u2022 \\u067e\\u0646\\u0644 \\u0645\\u062f\\u06cc\\u0631\\u06cc\\u062a \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u0647\\u0627 \\u0648 \\u0622\\u0634\\u067e\\u0632\\u062e\\u0627\\u0646\\u0647\\n\\u2022 \\u06af\\u0632\\u0627\\u0631\\u0634 \\u0641\\u0631\\u0648\\u0634 \\u0631\\u0648\\u0632\\u0627\\u0646\\u0647\\n\\u2022 QR \\u06a9\\u062f \\u0645\\u0646\\u0648 \\u0628\\u0631\\u0627\\u06cc \\u0645\\u06cc\\u0632\\u0647\\u0627\",\"updated_at\":\"2026-12-04T15:13:40.000000Z\"}', '{\"image_path\":\"storage\\/products\\/9QSZomShswXzBbnZ3uWYoipYeIs9UJ2iIYi2Lis3.jpg\",\"description\":\"\\u0633\\u0627\\u0645\\u0627\\u0646\\u0647 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0628\\u0631\\u0627\\u06cc \\u0631\\u0633\\u062a\\u0648\\u0631\\u0627\\u0646:\\r\\n\\u2022 \\u0645\\u0646\\u0648\\u06cc \\u062f\\u06cc\\u062c\\u06cc\\u062a\\u0627\\u0644 \\u0628\\u0627 \\u062a\\u0635\\u0627\\u0648\\u06cc\\u0631 \\u0648 \\u0642\\u06cc\\u0645\\u062a\\r\\n\\u2022 \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u06af\\u06cc\\u0631\\u06cc \\u0622\\u0646\\u0644\\u0627\\u06cc\\u0646 \\u0645\\u0634\\u062a\\u0631\\u06cc\\r\\n\\u2022 \\u067e\\u0646\\u0644 \\u0645\\u062f\\u06cc\\u0631\\u06cc\\u062a \\u0633\\u0641\\u0627\\u0631\\u0634\\u200c\\u0647\\u0627 \\u0648 \\u0622\\u0634\\u067e\\u0632\\u062e\\u0627\\u0646\\u0647\\r\\n\\u2022 \\u06af\\u0632\\u0627\\u0631\\u0634 \\u0641\\u0631\\u0648\\u0634 \\u0631\\u0648\\u0632\\u0627\\u0646\\u0647\\r\\n\\u2022 QR \\u06a9\\u062f \\u0645\\u0646\\u0648 \\u0628\\u0631\\u0627\\u06cc \\u0645\\u06cc\\u0632\\u0647\\u0627\",\"updated_at\":\"2026-12-04 21:48:42\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 18:18:42', '2026-12-04 18:18:42'),
(2, 1, 'user.updated', 'org', 'App\\Models\\User', 12, '{\"email\":null,\"cooperation_type\":\"marketer\",\"joined_at\":\"2026-12-04T15:13:43.000000Z\",\"updated_at\":\"2026-12-04T15:13:44.000000Z\"}', '{\"email\":\"demo@gmail.com\",\"cooperation_type\":\"full_time\",\"joined_at\":\"2026-12-04 00:00:00\",\"updated_at\":\"2026-12-05 22:08:49\",\"password\":\"[\\u062a\\u063a\\u06cc\\u06cc\\u0631 \\u06a9\\u0631\\u062f]\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-05 18:38:49', '2026-12-05 18:38:49'),
(3, 1, 'user.updated', 'org', 'App\\Models\\User', 12, '{\"cooperation_type\":\"full_time\",\"updated_at\":\"2026-12-05T18:38:49.000000Z\"}', '{\"cooperation_type\":\"part_time\",\"updated_at\":\"2026-12-05 22:12:39\",\"password\":\"[\\u062a\\u063a\\u06cc\\u06cc\\u0631 \\u06a9\\u0631\\u062f]\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 18:42:39', '2026-12-05 18:42:39'),
(4, 1, 'profile.updated', 'org', 'App\\Models\\User', 1, '{\"fullname\":\"\\u0645\\u062f\\u06cc\\u0631 \\u06a9\\u0644 \\u0633\\u0627\\u0645\\u0627\\u0646\\u0647\",\"updated_at\":\"2026-12-05T18:41:26.000000Z\"}', '{\"fullname\":\"\\u0645\\u0631\\u062a\\u0636\\u06cc \\u0628\\u0647\\u0646\\u0627\\u0645\\u06cc\",\"updated_at\":\"2026-12-05 22:13:43\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 18:43:43', '2026-12-05 18:43:43'),
(5, 1, 'profile.password_changed', 'org', 'App\\Models\\User', 1, NULL, '{\"password\":\"[\\u062a\\u063a\\u06cc\\u06cc\\u0631 \\u06a9\\u0631\\u062f]\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-05 18:44:12', '2026-12-05 18:44:12'),
(6, NULL, 'system.backup', 'system', NULL, NULL, NULL, '{\"path\":\"C:\\\\xampp8.2\\\\htdocs\\\\idehban-almas\\\\storage\\\\app\\/backups\\/backup-20261207-065607\",\"driver\":\"mysql\",\"files\":59,\"removed_old\":0}', '127.0.0.1', 'Symfony', '2026-12-07 03:26:08', '2026-12-07 03:26:08'),
(7, NULL, 'system.backup', 'system', NULL, NULL, NULL, '{\"path\":\"C:\\\\xampp8.2\\\\htdocs\\\\idehban-almas\\\\storage\\\\app\\/backups\\/backup-20261207-065802\",\"driver\":\"mysql\",\"files\":59,\"removed_old\":0}', '127.0.0.1', 'Symfony', '2026-12-07 03:28:03', '2026-12-07 03:28:03'),
(8, 1, 'ai.mcp_url.acknowledged', 'ai', NULL, NULL, '{\"url\":null}', '{\"url\":\"http:\\/\\/localhost\\/idehban-almas\\/public\\/mcp\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '2026-12-07 03:29:10', '2026-12-07 03:29:10'),
(9, 1, 'ai.settings.updated', 'ai', NULL, NULL, '{\"chatbot.enabled\":\"false\"}', '{\"chatbot.enabled\":\"true\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 03:57:44', '2026-12-07 03:57:44'),
(10, 1, 'lead.from_chatbot', 'crm', 'App\\Models\\Lead', 1, NULL, '{\"code\":\"LEAD-2026-0001\",\"kind\":\"consultation\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('idehban-almas-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b', 'i:2;', 1796615804),
('idehban-almas-cache-424f74a6a7ed4d4ed4761507ebcd209a6ef0937b:timer', 'i:1796615804;', 1796615804),
('idehban-almas-cache-a58821db1d4ca635d0c902cbaee7232b', 'i:3;', 1796615959),
('idehban-almas-cache-a58821db1d4ca635d0c902cbaee7232b:timer', 'i:1796615959;', 1796615959),
('idehban-almas-cache-bc11131d7d02fe2c1eca031527edb3d066618d09', 'i:1;', 1796411754),
('idehban-almas-cache-bc11131d7d02fe2c1eca031527edb3d066618d09:timer', 'i:1796411754;', 1796411754),
('idehban-almas-cache-idehban-ai.settings', 'a:14:{s:17:\"assistant.enabled\";b:1;s:15:\"assistant.model\";N;s:20:\"chatbot.consent_text\";s:156:\"با ثبت این فرم موافقت می‌کنم که ایده‌بان الماس برای پیگیری درخواستم با من تماس بگیرد.\";s:22:\"chatbot.daily_ip_limit\";i:200;s:15:\"chatbot.enabled\";b:1;s:26:\"chatbot.extra_instructions\";N;s:24:\"chatbot.fallback_message\";s:176:\"متأسفانه اطلاعات کافی برای پاسخ دقیق به این سؤال ندارم. می‌توانید درخواست تماس کارشناس ثبت کنید.\";s:13:\"chatbot.model\";N;s:29:\"chatbot.session_message_limit\";i:40;s:19:\"chatbot.show_prices\";b:1;s:13:\"chatbot.title\";s:43:\"دستیار هوشمند ایده‌بان\";s:15:\"chatbot.welcome\";s:199:\"سلام! من دستیار هوشمند ایده‌بان الماس هستم. درباره خدمات، محصولات یا ثبت درخواست مشاوره می‌توانم کمکتان کنم.\";s:25:\"knowledge.embedding_model\";N;s:18:\"mcp.last_known_url\";s:41:\"http://localhost/idehban-almas/public/mcp\";}', 1796616487);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campaigns`
--

INSERT INTO `campaigns` (`id`, `title`, `slug`, `description`, `starts_at`, `ends_at`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'کمپین نوروز ۱۴۰۵', 'nowruz1405', 'کمپین تخفیف نوروزی — کد معرف NOWRUZ1405 در فرم سفارش آنلاین', '2026-11-29 15:13:40', '2026-12-29 15:13:40', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40');

-- --------------------------------------------------------

--
-- Table structure for table `commissions`
--

CREATE TABLE `commissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `marketer_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `rule_id` bigint(20) UNSIGNED NOT NULL,
  `level` tinyint(3) UNSIGNED NOT NULL,
  `rate` decimal(6,2) NOT NULL,
  `base_amount` bigint(20) UNSIGNED NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `hold_until` timestamp NULL DEFAULT NULL,
  `payable_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` varchar(300) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commission_rules`
--

CREATE TABLE `commission_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `level` tinyint(3) UNSIGNED NOT NULL,
  `rate` decimal(6,2) NOT NULL,
  `valid_from` timestamp NOT NULL DEFAULT current_timestamp(),
  `valid_to` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `note` varchar(300) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `commission_rules`
--

INSERT INTO `commission_rules` (`id`, `title`, `level`, `rate`, `valid_from`, `valid_to`, `is_active`, `note`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'فروش مستقیم — نرخ پایه', 0, 10.00, '2026-12-04 15:13:44', NULL, 1, 'نسخه اول — تغییر نرخ فقط با رکورد جدید و تاریخ اعتبار', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(2, 'چندسطحی — سطح ۱', 1, 5.00, '2026-12-04 15:13:44', NULL, 0, 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, 'چندسطحی — سطح ۲', 2, 3.00, '2026-12-04 15:13:44', NULL, 0, 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `contracts`
--

CREATE TABLE `contracts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `total_amount` bigint(20) UNSIGNED NOT NULL,
  `payment_terms` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `signed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contract_items`
--

CREATE TABLE `contract_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contract_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'individual',
  `display_name` varchar(255) NOT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `economic_code` varchar(30) DEFAULT NULL,
  `registration_number` varchar(30) DEFAULT NULL,
  `mobile` varchar(15) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `business_field` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `socials` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`socials`)),
  `acquisition_source` varchar(255) DEFAULT NULL,
  `referrer_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `owner_user_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `converted_lead_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_activities`
--

CREATE TABLE `customer_activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text DEFAULT NULL,
  `outcome` varchar(255) DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `next_follow_up_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_contacts`
--

CREATE TABLE `customer_contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_feedback`
--

CREATE TABLE `customer_feedback` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `project_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_notes`
--

CREATE TABLE `customer_notes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `author_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `code` varchar(30) NOT NULL,
  `manager_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `parent_id`, `title`, `code`, `manager_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'مدیریت', 'management', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(2, NULL, 'فروش', 'sales', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(3, NULL, 'بازاریابی', 'marketing', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(4, NULL, 'پشتیبانی', 'support', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(5, NULL, 'فنی', 'tech', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(6, NULL, 'توسعه نرم‌افزار', 'software_dev', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(7, NULL, 'محتوا', 'content', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(8, NULL, 'تبلیغات', 'ads', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(9, NULL, 'مالی', 'finance', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(10, NULL, 'کنترل کیفیت', 'qa', NULL, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40');

-- --------------------------------------------------------

--
-- Table structure for table `discounts`
--

CREATE TABLE `discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'percent',
  `value` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `starts_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ends_at` timestamp NULL DEFAULT NULL,
  `max_uses` int(10) UNSIGNED DEFAULT NULL,
  `used_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_profiles`
--

CREATE TABLE `employee_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `personnel_code` varchar(30) DEFAULT NULL,
  `position_title` varchar(255) DEFAULT NULL,
  `employment_type` varchar(255) DEFAULT NULL,
  `hired_at` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_profiles`
--

INSERT INTO `employee_profiles` (`id`, `user_id`, `personnel_code`, `position_title`, `employment_type`, `hired_at`, `description`, `created_at`, `updated_at`) VALUES
(1, 12, '20202020', NULL, 'full_time', NULL, NULL, '2026-12-05 18:38:49', '2026-12-05 18:38:49');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financial_categories`
--

CREATE TABLE `financial_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(120) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'expense',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `financial_categories`
--

INSERT INTO `financial_categories` (`id`, `parent_id`, `title`, `type`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'وصولی فروش و قرارداد', 'income', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(2, NULL, 'هزینه پروژه', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, NULL, 'پرداخت پورسانت به بازاریاب', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(4, 2, 'زیرساخت و سرور', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(5, 2, 'نرم‌افزار و لایسنس', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(6, 2, 'پیمانکار', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(7, 2, 'سفر و نصب', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(8, NULL, 'هزینه عمومی (سربار)', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(9, 8, 'اجاره', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(10, 8, 'حقوق و دستمزد', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(11, 8, 'تبلیغات', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(12, 8, 'متفرقه', 'expense', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(13, NULL, 'درآمد متفرقه', 'income', 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `financial_transactions`
--

CREATE TABLE `financial_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(10) NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ref_type` varchar(40) DEFAULT NULL,
  `ref_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_assignments`
--

CREATE TABLE `job_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `job_description_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `supervisor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `started_at` date NOT NULL,
  `ended_at` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_descriptions`
--

CREATE TABLE `job_descriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `kpi_measure` varchar(255) DEFAULT NULL,
  `schedule_note` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status_id` bigint(20) UNSIGNED NOT NULL,
  `owner_user_id` bigint(20) UNSIGNED NOT NULL,
  `marketer_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expected_product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expected_amount` bigint(20) UNSIGNED DEFAULT NULL,
  `probability` tinyint(3) UNSIGNED DEFAULT NULL,
  `loss_reason` varchar(255) DEFAULT NULL,
  `follow_up_at` timestamp NULL DEFAULT NULL,
  `converted_at` timestamp NULL DEFAULT NULL,
  `converted_customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `code`, `full_name`, `mobile`, `phone`, `email`, `description`, `source_id`, `status_id`, `owner_user_id`, `marketer_user_id`, `campaign_id`, `expected_product_id`, `expected_amount`, `probability`, `loss_reason`, `follow_up_at`, `converted_at`, `converted_customer_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'LEAD-2026-0001', 'مرتضی بهنامی', '09120000000', NULL, 'admin@idehban-almas.local', 'درخواست مشاوره از چت‌بات سایت: ', 9, 1, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-08 03:58:50', NULL, NULL, '2026-12-07 03:58:50', '2026-12-07 03:58:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lead_histories`
--

CREATE TABLE `lead_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `lead_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_status_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_status_id` bigint(20) UNSIGNED DEFAULT NULL,
  `body` text DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lead_histories`
--

INSERT INTO `lead_histories` (`id`, `lead_id`, `user_id`, `from_status_id`, `to_status_id`, `body`, `occurred_at`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, 1, 'ثبت سرنخ از چت‌بات سایت (درخواست مشاوره) با رضایت کاربر', '2026-12-07 03:58:50', '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `lead_sources`
--

CREATE TABLE `lead_sources` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lead_sources`
--

INSERT INTO `lead_sources` (`id`, `title`, `is_active`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'وب‌سایت', 1, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(2, 'بازاریاب/معرف', 1, 2, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(3, 'تماس سرماست', 1, 3, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(4, 'کمپین تبلیغاتی', 1, 4, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(5, 'نمایشگاه', 1, 5, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(6, 'شبکه‌های اجتماعی', 1, 6, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(7, 'توصیه مشتری', 1, 7, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(8, 'سایر', 1, 8, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(9, 'چت‌بات سایت', 1, 98, '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `lead_statuses`
--

CREATE TABLE `lead_statuses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_won` tinyint(1) NOT NULL DEFAULT 0,
  `is_lost` tinyint(1) NOT NULL DEFAULT 0,
  `color` varchar(20) NOT NULL DEFAULT 'gld',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lead_statuses`
--

INSERT INTO `lead_statuses` (`id`, `title`, `slug`, `sort`, `is_won`, `is_lost`, `color`, `created_at`, `updated_at`) VALUES
(1, 'جدید', 'new', 1, 0, 0, 'new', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(2, 'تماس اولیه', 'initial_call', 2, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(3, 'نیازسنجی', 'needs_analysis', 3, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(4, 'واجد شرایط', 'qualified', 4, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(5, 'جلسه', 'meeting', 5, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(6, 'دمو', 'demo', 6, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(7, 'پیشنهاد قیمت', 'price_proposal', 7, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(8, 'مذاکره', 'negotiation', 8, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(9, 'قرارداد', 'contract', 9, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(10, 'پرداخت', 'payment', 10, 0, 0, 'gld', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(11, 'فروش موفق', 'won', 11, 1, 0, 'ok', '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(12, 'ازدست‌رفته', 'lost', 12, 0, 1, 'dgr', '2026-12-04 15:13:40', '2026-12-04 15:13:40');

-- --------------------------------------------------------

--
-- Table structure for table `marketers`
--

CREATE TABLE `marketers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `parent_marketer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(20) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `bank_info` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `marketers`
--

INSERT INTO `marketers` (`id`, `user_id`, `parent_marketer_id`, `code`, `status`, `bank_info`, `approved_at`, `joined_at`, `created_at`, `updated_at`) VALUES
(1, 5, NULL, 'ALM-9FNJIU', 'approved', NULL, '2026-12-04 15:13:43', '2026-12-04 15:13:43', '2026-12-04 15:13:43', '2026-12-04 15:13:43'),
(2, 12, 1, 'ALM-WNHU5Y', 'approved', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, 13, 1, 'ALM-Y8BLQK', 'approved', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(4, 14, 2, 'ALM-PQR7BF', 'approved', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_01_01_000001_create_roles_and_permissions', 1),
(5, '2026_01_01_000002_create_org_tables', 1),
(6, '2026_01_01_000003_create_system_tables', 1),
(7, '2026_01_01_000004_create_notifications_table', 1),
(8, '2026_01_02_000001_create_crm_tables', 1),
(9, '2026_01_03_000001_create_catalog_tables', 1),
(10, '2026_01_03_000002_create_sales_tables', 1),
(11, '2026_01_04_000001_create_mlm_tables', 1),
(12, '2026_01_05_000001_create_support_tables', 1),
(13, '2026_01_06_000001_create_project_tables', 1),
(14, '2026_01_07_000001_create_finance_tables', 1),
(15, '2026_01_08_000001_create_customer_feedback_table', 1),
(16, '2026_01_09_000001_create_site_slides_table', 1),
(17, '2026_01_10_000001_add_catalog_media_and_price_delete_permission', 2),
(18, '2026_12_05_000001_create_ai_core_tables', 3),
(19, '2026_12_05_000002_create_ai_mcp_tables', 3),
(20, '2026_12_05_000003_create_ai_conversation_tables', 3),
(21, '2026_12_05_000004_create_ai_knowledge_tables', 3),
(22, '2026_12_05_000005_register_ai_permissions', 3),
(23, '2026_12_06_000001_remove_implicit_on_update_from_timestamps', 3);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('2a950214-f283-4f70-bf45-58021ac95e9d', 'App\\Notifications\\AiNotification', 'App\\Models\\User', 2, '{\"title\":\"\\u062f\\u0631\\u062e\\u0648\\u0627\\u0633\\u062a \\u062c\\u062f\\u06cc\\u062f \\u0627\\u0632 \\u0686\\u062a\\u200c\\u0628\\u0627\\u062a: \\u062f\\u0631\\u062e\\u0648\\u0627\\u0633\\u062a \\u0645\\u0634\\u0627\\u0648\\u0631\\u0647\",\"body\":\"\\u0645\\u0631\\u062a\\u0636\\u06cc \\u0628\\u0647\\u0646\\u0627\\u0645\\u06cc \\u2014 LEAD-2026-0001\",\"url\":\"http:\\/\\/localhost\\/idehban-almas\\/public\\/admin\\/leads\\/1\",\"type\":\"info\"}', NULL, '2026-12-07 03:58:50', '2026-12-07 03:58:50');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `registered_by` bigint(20) UNSIGNED DEFAULT NULL,
  `marketer_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attribution_id` bigint(20) UNSIGNED DEFAULT NULL,
  `campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(255) NOT NULL DEFAULT 'site',
  `ref_code` varchar(30) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'under_review',
  `total_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `discount_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `final_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `note` text DEFAULT NULL,
  `lost_reason` varchar(255) DEFAULT NULL,
  `canceled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_title` varchar(255) DEFAULT NULL,
  `unit_price` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `discount_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `line_total` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_status_histories`
--

CREATE TABLE `order_status_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(300) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `contract_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `installment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `method` varchar(255) NOT NULL DEFAULT 'bank_transfer',
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `confirmed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_installments`
--

CREATE TABLE `payment_installments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contract_id` bigint(20) UNSIGNED NOT NULL,
  `number` tinyint(3) UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'unpaid',
  `payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `title`, `module`, `action`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'org.user.view', 'کاربران — مشاهده', 'org', 'view', 0, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(2, 'org.user.create', 'کاربران — ایجاد', 'org', 'create', 1, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(3, 'org.user.edit', 'کاربران — ویرایش', 'org', 'edit', 2, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(4, 'org.user.delete', 'کاربران — حذف', 'org', 'delete', 3, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(5, 'org.user.assign_role', 'کاربران — تخصیص نقش', 'org', 'assign_role', 4, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(6, 'org.role.view', 'نقش‌ها — مشاهده', 'org', 'view', 5, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(7, 'org.role.create', 'نقش‌ها — ایجاد', 'org', 'create', 6, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(8, 'org.role.edit', 'نقش‌ها — ویرایش', 'org', 'edit', 7, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(9, 'org.role.delete', 'نقش‌ها — حذف', 'org', 'delete', 8, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(10, 'org.permission.view', 'مجوزها — مشاهده', 'org', 'view', 9, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(11, 'org.department.view', 'واحدهای سازمانی — مشاهده', 'org', 'view', 10, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(12, 'org.department.create', 'واحدهای سازمانی — ایجاد', 'org', 'create', 11, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(13, 'org.department.edit', 'واحدهای سازمانی — ویرایش', 'org', 'edit', 12, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(14, 'org.department.delete', 'واحدهای سازمانی — حذف', 'org', 'delete', 13, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(15, 'org.employee.view', 'کارکنان — مشاهده', 'org', 'view', 14, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(16, 'org.employee.create', 'کارکنان — ایجاد', 'org', 'create', 15, '2026-12-04 15:13:38', '2026-12-04 15:13:38'),
(17, 'org.employee.edit', 'کارکنان — ویرایش', 'org', 'edit', 16, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(18, 'org.employee.delete', 'کارکنان — حذف', 'org', 'delete', 17, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(19, 'org.job_description.view', 'شرح وظایف — مشاهده', 'org', 'view', 18, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(20, 'org.job_description.create', 'شرح وظایف — ایجاد', 'org', 'create', 19, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(21, 'org.job_description.edit', 'شرح وظایف — ویرایش', 'org', 'edit', 20, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(22, 'org.job_description.delete', 'شرح وظایف — حذف', 'org', 'delete', 21, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(23, 'org.job_description.assign', 'شرح وظایف — تخصیص', 'org', 'assign', 22, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(24, 'system.setting.view', 'تنظیمات — مشاهده', 'system', 'view', 23, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(25, 'system.setting.manage', 'تنظیمات — مدیریت', 'system', 'manage', 24, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(26, 'system.slider.view', 'اسلایدر سایت — مشاهده', 'system', 'view', 25, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(27, 'system.slider.manage', 'اسلایدر سایت — مدیریت', 'system', 'manage', 26, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(28, 'system.audit.view', 'ممیزی — مشاهده', 'system', 'view', 27, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(29, 'crm.customer.view', 'مشتریان — مشاهده', 'crm', 'view', 28, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(30, 'crm.customer.view_all', 'مشتریان — مشاهده همه', 'crm', 'view_all', 29, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(31, 'crm.customer.create', 'مشتریان — ایجاد', 'crm', 'create', 30, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(32, 'crm.customer.edit', 'مشتریان — ویرایش', 'crm', 'edit', 31, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(33, 'crm.customer.delete', 'مشتریان — حذف', 'crm', 'delete', 32, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(34, 'crm.customer.transfer', 'مشتریان — انتقال مالکیت', 'crm', 'transfer', 33, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(35, 'crm.customer.export', 'مشتریان — خروجی', 'crm', 'export', 34, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(36, 'crm.lead.view', 'سرنخ‌ها — مشاهده', 'crm', 'view', 35, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(37, 'crm.lead.view_all', 'سرنخ‌ها — مشاهده همه', 'crm', 'view_all', 36, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(38, 'crm.lead.create', 'سرنخ‌ها — ایجاد', 'crm', 'create', 37, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(39, 'crm.lead.edit', 'سرنخ‌ها — ویرایش', 'crm', 'edit', 38, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(40, 'crm.lead.delete', 'سرنخ‌ها — حذف', 'crm', 'delete', 39, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(41, 'crm.lead.convert', 'سرنخ‌ها — تبدیل', 'crm', 'convert', 40, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(42, 'crm.lead.export', 'سرنخ‌ها — خروجی', 'crm', 'export', 41, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(43, 'crm.activity.view', 'فعالیت‌ها — مشاهده', 'crm', 'view', 42, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(44, 'crm.activity.create', 'فعالیت‌ها — ایجاد', 'crm', 'create', 43, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(45, 'crm.activity.edit', 'فعالیت‌ها — ویرایش', 'crm', 'edit', 44, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(46, 'crm.activity.delete', 'فعالیت‌ها — حذف', 'crm', 'delete', 45, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(47, 'crm.reminder.view', 'یادآورها — مشاهده', 'crm', 'view', 46, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(48, 'crm.reminder.create', 'یادآورها — ایجاد', 'crm', 'create', 47, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(49, 'crm.reminder.edit', 'یادآورها — ویرایش', 'crm', 'edit', 48, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(50, 'crm.reminder.delete', 'یادآورها — حذف', 'crm', 'delete', 49, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(51, 'catalog.product.view', 'محصولات — مشاهده', 'catalog', 'view', 50, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(52, 'catalog.product.create', 'محصولات — ایجاد', 'catalog', 'create', 51, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(53, 'catalog.product.edit', 'محصولات — ویرایش', 'catalog', 'edit', 52, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(54, 'catalog.product.delete', 'محصولات — حذف', 'catalog', 'delete', 53, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(55, 'catalog.price.view', 'تعرفه‌ها — مشاهده', 'catalog', 'view', 54, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(56, 'catalog.price.create', 'تعرفه‌ها — ایجاد', 'catalog', 'create', 55, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(57, 'catalog.price.edit', 'تعرفه‌ها — ویرایش', 'catalog', 'edit', 56, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(58, 'catalog.price.approve', 'تعرفه‌ها — تأیید', 'catalog', 'approve', 57, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(59, 'catalog.discount.view', 'تخفیف‌ها — مشاهده', 'catalog', 'view', 58, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(60, 'catalog.discount.create', 'تخفیف‌ها — ایجاد', 'catalog', 'create', 59, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(61, 'catalog.discount.edit', 'تخفیف‌ها — ویرایش', 'catalog', 'edit', 60, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(62, 'catalog.discount.delete', 'تخفیف‌ها — حذف', 'catalog', 'delete', 61, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(63, 'catalog.discount.approve', 'تخفیف‌ها — تأیید', 'catalog', 'approve', 62, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(64, 'catalog.campaign.view', 'کمپین‌ها — مشاهده', 'catalog', 'view', 63, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(65, 'catalog.campaign.create', 'کمپین‌ها — ایجاد', 'catalog', 'create', 64, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(66, 'catalog.campaign.edit', 'کمپین‌ها — ویرایش', 'catalog', 'edit', 65, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(67, 'catalog.campaign.delete', 'کمپین‌ها — حذف', 'catalog', 'delete', 66, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(68, 'sales.order.view', 'سفارش‌ها — مشاهده', 'sales', 'view', 67, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(69, 'sales.order.view_all', 'سفارش‌ها — مشاهده همه', 'sales', 'view_all', 68, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(70, 'sales.order.create', 'سفارش‌ها — ایجاد', 'sales', 'create', 69, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(71, 'sales.order.edit', 'سفارش‌ها — ویرایش', 'sales', 'edit', 70, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(72, 'sales.order.cancel', 'سفارش‌ها — لغو', 'sales', 'cancel', 71, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(73, 'sales.order.export', 'سفارش‌ها — خروجی', 'sales', 'export', 72, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(74, 'sales.quotation.view', 'پیش‌فاکتورها — مشاهده', 'sales', 'view', 73, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(75, 'sales.quotation.create', 'پیش‌فاکتورها — ایجاد', 'sales', 'create', 74, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(76, 'sales.quotation.edit', 'پیش‌فاکتورها — ویرایش', 'sales', 'edit', 75, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(77, 'sales.quotation.send', 'پیش‌فاکتورها — ارسال', 'sales', 'send', 76, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(78, 'sales.quotation.approve', 'پیش‌فاکتورها — تأیید', 'sales', 'approve', 77, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(79, 'sales.contract.view', 'قراردادها — مشاهده', 'sales', 'view', 78, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(80, 'sales.contract.view_all', 'قراردادها — مشاهده همه', 'sales', 'view_all', 79, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(81, 'sales.contract.create', 'قراردادها — ایجاد', 'sales', 'create', 80, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(82, 'sales.contract.edit', 'قراردادها — ویرایش', 'sales', 'edit', 81, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(83, 'sales.contract.delete', 'قراردادها — حذف', 'sales', 'delete', 82, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(84, 'sales.payment.view', 'پرداخت‌ها — مشاهده', 'sales', 'view', 83, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(85, 'sales.payment.view_all', 'پرداخت‌ها — مشاهده همه', 'sales', 'view_all', 84, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(86, 'sales.payment.create', 'پرداخت‌ها — ایجاد', 'sales', 'create', 85, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(87, 'sales.payment.confirm', 'پرداخت‌ها — تأیید', 'sales', 'confirm', 86, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(88, 'sales.payment.reject', 'پرداخت‌ها — رد', 'sales', 'reject', 87, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(89, 'sales.payment.export', 'پرداخت‌ها — خروجی', 'sales', 'export', 88, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(90, 'sales.installment.view', 'اقساط — مشاهده', 'sales', 'view', 89, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(91, 'sales.installment.manage', 'اقساط — مدیریت', 'sales', 'manage', 90, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(92, 'mlm.network.view', 'درخت شبکه — مشاهده', 'mlm', 'view', 91, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(93, 'mlm.network.manage', 'درخت شبکه — مدیریت', 'mlm', 'manage', 92, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(94, 'mlm.marketer.view', 'بازاریابان — مشاهده', 'mlm', 'view', 93, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(95, 'mlm.marketer.approve', 'بازاریابان — تأیید', 'mlm', 'approve', 94, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(96, 'mlm.marketer.deactivate', 'بازاریابان — غیرفعال‌سازی', 'mlm', 'deactivate', 95, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(97, 'mlm.referral.view', 'لینک‌های معرف — مشاهده', 'mlm', 'view', 96, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(98, 'mlm.referral.override', 'لینک‌های معرف — اصلاح انتساب', 'mlm', 'override', 97, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(99, 'mlm.visit.view', 'بازدیدها — مشاهده', 'mlm', 'view', 98, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(100, 'mlm.attribution.view', 'انتساب‌ها — مشاهده', 'mlm', 'view', 99, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(101, 'mlm.attribution.override', 'انتساب‌ها — اصلاح انتساب', 'mlm', 'override', 100, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(102, 'commission.rule.view', 'قواعد پورسانت — مشاهده', 'commission', 'view', 101, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(103, 'commission.rule.manage', 'قواعد پورسانت — مدیریت', 'commission', 'manage', 102, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(104, 'commission.calculation.view', 'محاسبات پورسانت — مشاهده', 'commission', 'view', 103, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(105, 'commission.calculation.approve', 'محاسبات پورسانت — تأیید', 'commission', 'approve', 104, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(106, 'wallet.wallet.view', 'کیف پول‌ها — مشاهده', 'wallet', 'view', 105, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(107, 'wallet.wallet.view_all', 'کیف پول‌ها — مشاهده همه', 'wallet', 'view_all', 106, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(108, 'wallet.transaction.view', 'تراکنش‌ها — مشاهده', 'wallet', 'view', 107, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(109, 'wallet.transaction.create', 'تراکنش‌ها — ایجاد', 'wallet', 'create', 108, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(110, 'wallet.adjustment.create', 'اصلاحیه‌ها — ایجاد', 'wallet', 'create', 109, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(111, 'wallet.adjustment.approve', 'اصلاحیه‌ها — تأیید', 'wallet', 'approve', 110, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(112, 'withdrawal.request.view', 'درخواست برداشت — مشاهده', 'withdrawal', 'view', 111, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(113, 'withdrawal.request.view_all', 'درخواست برداشت — مشاهده همه', 'withdrawal', 'view_all', 112, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(114, 'withdrawal.request.create', 'درخواست برداشت — ایجاد', 'withdrawal', 'create', 113, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(115, 'withdrawal.request.approve', 'درخواست برداشت — تأیید', 'withdrawal', 'approve', 114, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(116, 'withdrawal.request.reject', 'درخواست برداشت — رد', 'withdrawal', 'reject', 115, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(117, 'withdrawal.request.pay', 'درخواست برداشت — پرداخت', 'withdrawal', 'pay', 116, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(118, 'support.ticket.view', 'تیکت‌ها — مشاهده', 'support', 'view', 117, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(119, 'support.ticket.view_all', 'تیکت‌ها — مشاهده همه', 'support', 'view_all', 118, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(120, 'support.ticket.create', 'تیکت‌ها — ایجاد', 'support', 'create', 119, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(121, 'support.ticket.edit', 'تیکت‌ها — ویرایش', 'support', 'edit', 120, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(122, 'support.ticket.respond', 'تیکت‌ها — پاسخ‌گویی', 'support', 'respond', 121, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(123, 'support.ticket.assign', 'تیکت‌ها — تخصیص', 'support', 'assign', 122, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(124, 'support.ticket.close', 'تیکت‌ها — بستن', 'support', 'close', 123, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(125, 'support.sla.view', 'قواعد SLA — مشاهده', 'support', 'view', 124, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(126, 'support.sla.manage', 'قواعد SLA — مدیریت', 'support', 'manage', 125, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(127, 'support.report.view', 'گزارش پشتیبانی — مشاهده', 'support', 'view', 126, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(128, 'requirement.requirement.view', 'نیازمندی‌ها — مشاهده', 'requirement', 'view', 127, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(129, 'requirement.requirement.view_all', 'نیازمندی‌ها — مشاهده همه', 'requirement', 'view_all', 128, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(130, 'requirement.requirement.create', 'نیازمندی‌ها — ایجاد', 'requirement', 'create', 129, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(131, 'requirement.requirement.edit', 'نیازمندی‌ها — ویرایش', 'requirement', 'edit', 130, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(132, 'requirement.requirement.estimate', 'نیازمندی‌ها — تخمین', 'requirement', 'estimate', 131, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(133, 'requirement.requirement.approve', 'نیازمندی‌ها — تأیید', 'requirement', 'approve', 132, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(134, 'project.project.view', 'پروژه‌ها — مشاهده', 'project', 'view', 133, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(135, 'project.project.view_all', 'پروژه‌ها — مشاهده همه', 'project', 'view_all', 134, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(136, 'project.project.create', 'پروژه‌ها — ایجاد', 'project', 'create', 135, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(137, 'project.project.edit', 'پروژه‌ها — ویرایش', 'project', 'edit', 136, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(138, 'project.project.delete', 'پروژه‌ها — حذف', 'project', 'delete', 137, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(139, 'project.project.deliver', 'پروژه‌ها — تحویل', 'project', 'deliver', 138, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(140, 'task.task.view', 'وظایف — مشاهده', 'task', 'view', 139, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(141, 'task.task.view_all', 'وظایف — مشاهده همه', 'task', 'view_all', 140, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(142, 'task.task.create', 'وظایف — ایجاد', 'task', 'create', 141, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(143, 'task.task.edit', 'وظایف — ویرایش', 'task', 'edit', 142, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(144, 'task.task.delete', 'وظایف — حذف', 'task', 'delete', 143, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(145, 'task.task.approve', 'وظایف — تأیید', 'task', 'approve', 144, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(146, 'finance.expense.view', 'هزینه‌ها — مشاهده', 'finance', 'view', 145, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(147, 'finance.expense.create', 'هزینه‌ها — ایجاد', 'finance', 'create', 146, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(148, 'finance.expense.edit', 'هزینه‌ها — ویرایش', 'finance', 'edit', 147, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(149, 'finance.category.view', 'دسته‌های مالی — مشاهده', 'finance', 'view', 148, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(150, 'finance.category.manage', 'دسته‌های مالی — مدیریت', 'finance', 'manage', 149, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(151, 'finance.report.view', 'گزارش مالی — مشاهده', 'finance', 'view', 150, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(152, 'finance.report.export', 'گزارش مالی — خروجی', 'finance', 'export', 151, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(153, 'report.dashboard.view', 'داشبورد مدیریتی — مشاهده', 'report', 'view', 152, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(154, 'customer-portal.portal.access', 'پنل مشتری — دسترسی', 'customer-portal', 'access', 153, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(155, 'customer-portal.ticket.create', 'تیکت مشتری — ایجاد', 'customer-portal', 'create', 154, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(156, 'customer-portal.requirement.create', 'نیازمندی مشتری — ایجاد', 'customer-portal', 'create', 155, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(157, 'catalog.price.delete', 'حذف تعرفه‌ها', 'catalog', 'delete', 156, '2026-12-04 17:02:47', '2026-12-04 17:02:47'),
(158, 'ai.dashboard.view', 'داشبورد هوش مصنوعی — مشاهده', 'ai', 'view', 157, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(159, 'ai.provider.view', 'Provider و مدل‌ها — مشاهده', 'ai', 'view', 158, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(160, 'ai.provider.manage', 'Provider و مدل‌ها — مدیریت', 'ai', 'manage', 159, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(161, 'ai.connection.view', 'اتصال‌ها (ChatGPT/MCP) — مشاهده', 'ai', 'view', 160, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(162, 'ai.connection.manage', 'اتصال‌ها (ChatGPT/MCP) — مدیریت', 'ai', 'manage', 161, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(163, 'ai.tool.view', 'ابزارهای MCP — مشاهده', 'ai', 'view', 162, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(164, 'ai.tool.manage', 'ابزارهای MCP — مدیریت', 'ai', 'manage', 163, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(165, 'ai.approval.view', 'تأیید عملیات حساس AI — مشاهده', 'ai', 'view', 164, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(166, 'ai.approval.approve', 'تأیید عملیات حساس AI — تأیید', 'ai', 'approve', 165, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(167, 'ai.conversation.view', 'مکالمات AI — مشاهده', 'ai', 'view', 166, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(168, 'ai.conversation.delete', 'مکالمات AI — حذف', 'ai', 'delete', 167, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(169, 'ai.usage.view', 'مصرف و هزینه AI — مشاهده', 'ai', 'view', 168, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(170, 'ai.usage.manage', 'مصرف و هزینه AI — مدیریت', 'ai', 'manage', 169, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(171, 'ai.knowledge.view', 'پایگاه دانش — مشاهده', 'ai', 'view', 170, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(172, 'ai.knowledge.manage', 'پایگاه دانش — مدیریت', 'ai', 'manage', 171, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(173, 'ai.chatbot.manage', 'چت‌بات مشتریان — مدیریت', 'ai', 'manage', 172, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(174, 'ai.mcp.access', 'اتصال ChatGPT به حساب کاربری — دسترسی', 'ai', 'access', 173, '2026-12-07 03:26:15', '2026-12-07 03:26:15'),
(175, 'ai.assistant.access', 'دستیار مدیریتی — دسترسی', 'ai', 'access', 174, '2026-12-07 03:26:15', '2026-12-07 03:26:15');

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_role`
--

INSERT INTO `permission_role` (`permission_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(12, 1),
(13, 1),
(14, 1),
(15, 1),
(16, 1),
(17, 1),
(18, 1),
(19, 1),
(20, 1),
(21, 1),
(22, 1),
(23, 1),
(24, 1),
(24, 11),
(25, 1),
(26, 1),
(27, 1),
(28, 1),
(28, 11),
(29, 1),
(29, 2),
(29, 3),
(29, 12),
(30, 1),
(30, 2),
(31, 1),
(31, 2),
(31, 3),
(32, 1),
(32, 2),
(32, 3),
(33, 1),
(33, 2),
(34, 1),
(34, 2),
(35, 1),
(35, 2),
(35, 3),
(36, 1),
(36, 2),
(36, 3),
(37, 1),
(37, 2),
(38, 1),
(38, 2),
(38, 3),
(39, 1),
(39, 2),
(39, 3),
(40, 1),
(40, 2),
(41, 1),
(41, 2),
(41, 3),
(42, 1),
(42, 2),
(43, 1),
(43, 2),
(43, 3),
(44, 1),
(44, 2),
(44, 3),
(45, 1),
(45, 2),
(46, 1),
(46, 2),
(47, 1),
(47, 2),
(47, 3),
(48, 1),
(48, 2),
(48, 3),
(49, 1),
(49, 2),
(50, 1),
(50, 2),
(51, 1),
(51, 2),
(51, 3),
(51, 12),
(52, 1),
(52, 2),
(52, 12),
(53, 1),
(53, 2),
(53, 12),
(54, 1),
(54, 2),
(54, 12),
(55, 1),
(55, 2),
(55, 3),
(55, 12),
(56, 1),
(56, 2),
(56, 12),
(57, 1),
(57, 2),
(57, 12),
(58, 1),
(58, 2),
(58, 12),
(59, 1),
(59, 2),
(59, 12),
(60, 1),
(60, 2),
(60, 12),
(61, 1),
(61, 2),
(61, 12),
(62, 1),
(62, 2),
(62, 12),
(63, 1),
(63, 2),
(63, 12),
(64, 1),
(64, 2),
(64, 4),
(64, 12),
(65, 1),
(65, 2),
(65, 4),
(65, 12),
(66, 1),
(66, 2),
(66, 4),
(66, 12),
(67, 1),
(67, 2),
(67, 4),
(67, 12),
(68, 1),
(68, 2),
(68, 3),
(68, 11),
(69, 1),
(69, 2),
(69, 11),
(70, 1),
(70, 2),
(70, 3),
(71, 1),
(71, 2),
(71, 3),
(72, 1),
(72, 2),
(72, 3),
(73, 1),
(73, 2),
(74, 1),
(74, 2),
(74, 3),
(75, 1),
(75, 2),
(75, 3),
(76, 1),
(76, 2),
(77, 1),
(77, 2),
(78, 1),
(78, 2),
(79, 1),
(79, 2),
(79, 3),
(79, 11),
(80, 1),
(80, 2),
(80, 11),
(81, 1),
(81, 2),
(82, 1),
(82, 2),
(83, 1),
(83, 2),
(84, 1),
(84, 2),
(84, 3),
(84, 11),
(85, 1),
(85, 2),
(85, 11),
(86, 1),
(86, 2),
(86, 3),
(86, 11),
(87, 1),
(87, 2),
(87, 11),
(88, 1),
(88, 2),
(88, 11),
(89, 1),
(89, 2),
(89, 11),
(90, 1),
(90, 2),
(91, 1),
(91, 2),
(92, 1),
(92, 4),
(92, 5),
(93, 1),
(93, 4),
(94, 1),
(94, 4),
(95, 1),
(95, 4),
(96, 1),
(96, 4),
(97, 1),
(97, 4),
(97, 5),
(97, 6),
(98, 1),
(98, 4),
(99, 1),
(99, 4),
(99, 5),
(99, 6),
(100, 1),
(100, 4),
(101, 1),
(101, 4),
(102, 1),
(102, 4),
(102, 11),
(103, 1),
(103, 11),
(104, 1),
(104, 4),
(104, 5),
(104, 6),
(104, 11),
(105, 1),
(105, 11),
(106, 1),
(106, 5),
(106, 6),
(106, 11),
(107, 1),
(107, 4),
(107, 11),
(108, 1),
(108, 11),
(109, 1),
(109, 11),
(110, 1),
(110, 11),
(111, 1),
(111, 11),
(112, 1),
(112, 4),
(112, 5),
(112, 6),
(112, 11),
(113, 1),
(113, 11),
(114, 1),
(114, 5),
(114, 6),
(114, 11),
(115, 1),
(115, 11),
(116, 1),
(116, 11),
(117, 1),
(117, 11),
(118, 1),
(118, 7),
(118, 8),
(119, 1),
(119, 7),
(120, 1),
(120, 7),
(121, 1),
(121, 7),
(122, 1),
(122, 7),
(122, 8),
(123, 1),
(123, 7),
(123, 8),
(124, 1),
(124, 7),
(125, 1),
(125, 7),
(125, 8),
(126, 1),
(126, 7),
(127, 1),
(127, 7),
(128, 1),
(128, 7),
(128, 9),
(128, 10),
(129, 1),
(129, 9),
(130, 1),
(130, 9),
(131, 1),
(131, 9),
(132, 1),
(132, 9),
(133, 1),
(133, 9),
(134, 1),
(134, 9),
(135, 1),
(135, 9),
(136, 1),
(136, 9),
(137, 1),
(137, 9),
(138, 1),
(138, 9),
(139, 1),
(139, 9),
(140, 1),
(140, 9),
(140, 10),
(141, 1),
(141, 9),
(142, 1),
(142, 9),
(143, 1),
(143, 9),
(143, 10),
(144, 1),
(144, 9),
(145, 1),
(145, 9),
(146, 1),
(146, 9),
(146, 11),
(147, 1),
(147, 9),
(147, 11),
(148, 1),
(148, 11),
(149, 1),
(149, 11),
(150, 1),
(150, 11),
(151, 1),
(151, 11),
(152, 1),
(152, 11),
(153, 1),
(153, 2),
(153, 3),
(153, 4),
(153, 7),
(153, 8),
(153, 9),
(153, 11),
(153, 12),
(154, 1),
(154, 13),
(155, 1),
(155, 13),
(156, 1),
(156, 13),
(157, 1),
(157, 2),
(157, 12);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `execution_time_note` varchar(255) DEFAULT NULL,
  `support_terms` varchar(255) DEFAULT NULL,
  `extra_services` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra_services`)),
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `code`, `name`, `slug`, `image_path`, `summary`, `description`, `execution_time_note`, `support_terms`, `extra_services`, `is_published`, `sort`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'PRD-WORDPRES', 'فروشگاه اینترنتی وردپرسی', 'wordpress-shop', NULL, 'راه‌اندازی فروشگاه اینترنتی حرفه‌ای بر پایه ووکامرس؛ مناسب شروع سریع فروش آنلاین با هزینه بهینه.', 'طراحی و راه‌اندازی کامل فروشگاه اینترنتی با وردپرس و ووکامرس شامل:\n• نصب و پیکربندی کامل فروشگاه\n• طراحی اختصاصی صفحه اصلی و صفحات محصول\n• اتصال درگاه پرداخت و تنظیمات ارسال\n• آموزش مدیریت فروشگاه به تیم شما\n• بهینه‌سازی سرعت و سئو پایه', '۳ تا ۵ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(2, 2, 'PRD-CUSTOMLA', 'فروشگاه اینترنتی اختصاصی (Laravel)', 'custom-laravel-shop', NULL, 'توسعه فروشگاه اختصاصی با لاراول؛ برای کسب‌وکارهایی که نیاز به امکانات منحصربه‌فرد و مقیاس‌پذیری دارند.', 'توسعه فروشگاه اختصاصی با فریم‌ورک لاراول:\n• تحلیل نیازها و طراحی معماری\n• پنل مدیریت اختصاصی\n• هرگونه منطق کسب‌وکار خاص شما\n• API و اتصال به سامانه‌های دیگر\n• مقیاس‌پذیری و امنیت بالا\n• تحویل سورس‌کد کامل', '۸ تا ۱۲ هفته کاری', '۶ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 2, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(3, 2, 'PRD-RESTAURA', 'سامانه سفارش‌گیری آنلاین رستوران', 'restaurant-ordering', 'storage/products/9QSZomShswXzBbnZ3uWYoipYeIs9UJ2iIYi2Lis3.jpg', 'سامانه سفارش‌گیری آنلاین اختصاصی برای رستوران‌ها و کافه‌ها با منوی دیجیتال و پنل مدیریت سفارش.', 'سامانه سفارش‌گیری آنلاین برای رستوران:\r\n• منوی دیجیتال با تصاویر و قیمت\r\n• سفارش‌گیری آنلاین مشتری\r\n• پنل مدیریت سفارش‌ها و آشپزخانه\r\n• گزارش فروش روزانه\r\n• QR کد منو برای میزها', '۴ تا ۶ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 3, '2026-12-04 15:13:40', '2026-12-04 18:18:42', NULL),
(4, 3, 'PRD-DVO-CICD', 'راه‌اندازی CI/CD و استقرار خودکار', 'devops-cicd', '/images/site/collage-devops.jpg', 'خودکارسازی کامل ساخت، تست و استقرار نرم‌افزار با GitLab CI یا GitHub Actions؛ انتشار سریع‌تر با خطای کمتر.', 'طراحی و پیاده‌سازی Pipeline استقرار پیوسته برای تیم توسعه شما:\n• بررسی فرایند فعلی توسعه و انتشار\n• طراحی Pipeline شامل Build، تست خودکار، تحلیل کیفیت کد و انتشار\n• مدیریت امن Secretها و متغیرهای محیطی\n• استقرار بدون قطعی (Zero-Downtime) و امکان بازگشت سریع (Rollback)\n• جداسازی محیط‌های Development / Staging / Production\n• مستندسازی و آموزش تیم توسعه\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۴ هفته کاری', '۱ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 11, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(5, 3, 'PRD-DVO-K8S', 'کانتینرسازی و استقرار Kubernetes', 'devops-kubernetes', '/images/site/collage-devops.jpg', 'انتقال سرویس‌ها به Docker و راه‌اندازی کلاستر Kubernetes پایدار و مقیاس‌پذیر روی سرورهای شما یا ابر.', 'کانتینرسازی برنامه‌ها و راه‌اندازی بستر اجرای مقیاس‌پذیر:\n• نوشتن Dockerfile بهینه و امن برای هر سرویس\n• Docker Compose برای استقرار تک‌سرور\n• راه‌اندازی کلاستر Kubernetes (k8s/k3s) با Ingress و گواهی SSL خودکار\n• Helm Chart، مقیاس‌پذیری خودکار (HPA) و ذخیره‌سازی پایدار\n• رجیستری خصوصی ایمیج و اسکن آسیب‌پذیری ایمیج‌ها\n• اتصال به CI/CD و مانیتورینگ\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۳ تا ۸ هفته کاری', '۲ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 12, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(6, 3, 'PRD-DVO-MON', 'مانیتورینگ، لاگ متمرکز و هشداردهی', 'devops-monitoring', '/images/site/collage-devops.jpg', 'پایش لحظه‌ای سرورها و سرویس‌ها با Prometheus و Grafana، لاگ متمرکز و هشدار فوری پیش از آنکه مشتری متوجه مشکل شود.', 'راه‌اندازی سامانه پایش و هشدار برای زیرساخت و نرم‌افزار:\n• Prometheus و Grafana با داشبوردهای سرور، دیتابیس و وب‌سرور\n• لاگ متمرکز با Loki یا ELK و جست‌وجوی سریع خطاها\n• هشدار از طریق ایمیل، پیامک یا پیام‌رسان\n• پایش در دسترس بودن سایت و تاریخ انقضای گواهی SSL\n• تعریف شاخص‌های سطح خدمت (SLO) برای سرویس‌های حیاتی\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۴ هفته کاری', '۱ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 13, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(7, 3, 'PRD-DVO-VDR', 'مجازی‌سازی، پشتیبان‌گیری و بازیابی از فاجعه', 'virtualization-backup-dr', '/images/site/collage-devops.jpg', 'راه‌اندازی بستر مجازی‌سازی Proxmox یا VMware و سیاست پشتیبان‌گیری ۳-۲-۱ با آزمون واقعی بازیابی.', 'زیرساخت مجازی‌سازی و حفاظت از داده:\n• نصب و پیکربندی Proxmox VE یا VMware ESXi\n• انتقال سرورهای فیزیکی به ماشین مجازی (P2V)\n• پشتیبان‌گیری خودکار طبق قاعده ۳-۲-۱ (از جمله نسخه خارج از سایت)\n• رمزنگاری نسخه‌های پشتیبان و جلوگیری از تغییر توسط باج‌افزار\n• طرح بازیابی از فاجعه (DR) و آزمون دوره‌ای بازیابی\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۶ هفته کاری', '۱ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 14, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(8, 3, 'PRD-DVO-SRE', 'پشتیبانی و نگهداری ماهانه زیرساخت (DevOps / SRE)', 'devops-managed-support', '/images/site/collage-devops.jpg', 'تیم دواپس شما به‌صورت قراردادی: نگهداری، به‌روزرسانی، پایش و رفع حوادث سرورها با زمان پاسخ تضمین‌شده.', 'قرارداد ماهانه نگهداری زیرساخت:\n• پایش مستمر و رسیدگی به هشدارها\n• به‌روزرسانی امنیتی سیستم‌عامل و سرویس‌ها\n• کنترل و آزمون پشتیبان‌ها\n• رفع حوادث با زمان پاسخ تضمین‌شده طبق پلن\n• گزارش ماهانه وضعیت، ظرفیت و پیشنهادهای بهبود\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', 'شروع خدمات ظرف ۵ روز کاری', 'قرارداد ماهانه — حداقل ۳ ماه', NULL, 1, 15, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(9, 4, 'PRD-SEC-WEB', 'تست نفوذ وب‌اپلیکیشن و API', 'pentest-web-api', '/images/site/collage-security.jpg', 'شناسایی آسیب‌پذیری‌های سایت، پنل و API شما پیش از مهاجمان؛ بر پایه OWASP با گزارش فنی، مدیریتی و راهکار رفع.', 'آزمون نفوذ دستی و خودکار بر پایه استانداردهای OWASP Top 10، OWASP API Security Top 10 و OWASP ASVS:\n• تعیین دامنه و عقد قرارداد محرمانگی (NDA) و مجوز کتبی آزمون پیش از شروع\n• آزمون احراز هویت، کنترل دسترسی، تزریق، منطق کسب‌وکار و پیکربندی\n• گزارش فنی با شدت هر یافته (CVSS)، مستندات اثبات و راهکار رفع\n• گزارش مدیریتی خلاصه برای تصمیم‌گیران\n• یک نوبت آزمون مجدد رایگان پس از رفع آسیب‌پذیری‌ها\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۴ هفته کاری', 'یک نوبت آزمون مجدد رایگان تا ۶۰ روز پس از تحویل گزارش', NULL, 1, 16, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(10, 4, 'PRD-SEC-NET', 'تست نفوذ شبکه و زیرساخت', 'pentest-network', '/images/site/collage-security.jpg', 'ارزیابی امنیت شبکه از دید مهاجم بیرونی و نفوذگر داخلی؛ شامل سرورها، تجهیزات، Active Directory و سرویس‌های در معرض اینترنت.', 'آزمون نفوذ زیرساخت بر پایه PTES و NIST SP 800-115:\n• کشف دارایی‌ها و سرویس‌های در معرض اینترنت\n• آزمون نفوذ خارجی روی IPهای عمومی، VPN و ایمیل\n• آزمون نفوذ داخلی: حرکت جانبی، ارتقای دسترسی و امنیت Active Directory\n• ارزیابی پیکربندی فایروال و تقسیم‌بندی شبکه\n• گزارش فنی و مدیریتی با اولویت‌بندی رفع\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۵ هفته کاری', 'یک نوبت آزمون مجدد رایگان تا ۶۰ روز پس از تحویل گزارش', NULL, 1, 17, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(11, 4, 'PRD-SEC-MOB', 'تست نفوذ اپلیکیشن موبایل', 'pentest-mobile', '/images/site/collage-security.jpg', 'ارزیابی امنیت اپلیکیشن Android و iOS بر پایه OWASP MASVS؛ از ذخیره‌سازی داده تا ارتباط با سرور.', 'آزمون امنیت اپلیکیشن موبایل بر پایه OWASP MASVS و MASTG:\n• تحلیل ایستا و پویای اپلیکیشن\n• بررسی ذخیره‌سازی امن داده و کلیدها روی دستگاه\n• آزمون ارتباطات شبکه و SSL Pinning\n• آزمون API سمت سرور مرتبط با اپلیکیشن\n• مقاومت در برابر مهندسی معکوس و دست‌کاری\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۳ هفته کاری', 'یک نوبت آزمون مجدد رایگان تا ۶۰ روز پس از تحویل گزارش', NULL, 1, 18, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(12, 4, 'PRD-SEC-HRD', 'ارزیابی آسیب‌پذیری و مقاوم‌سازی سرور', 'security-hardening', '/images/site/collage-security.jpg', 'اسکن آسیب‌پذیری و مقاوم‌سازی سرورهای لینوکس و ویندوز، وب‌سرور و دیتابیس بر پایه CIS Benchmarks.', 'کاهش سطح حمله سرورها:\n• اسکن آسیب‌پذیری و بررسی وصله‌های امنیتی\n• مقاوم‌سازی سیستم‌عامل بر پایه CIS Benchmarks\n• ایمن‌سازی وب‌سرور، دیتابیس، SSH و RDP\n• تنظیم فایروال میزبان، لاگ امنیتی و احراز هویت قوی\n• گزارش قبل و بعد از مقاوم‌سازی\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۱ تا ۳ هفته کاری', '۱ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 19, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(13, 4, 'PRD-SEC-IR', 'پاسخ به حوادث امنیتی و پاک‌سازی بدافزار', 'security-incident-response', '/images/site/collage-security.jpg', 'وب‌سایت یا سرور شما هک شده است؟ مهار حادثه، پاک‌سازی، بازیابی و یافتن ریشه نفوذ برای جلوگیری از تکرار.', 'پاسخ سریع به حوادث امنیتی:\n• مهار حادثه و جلوگیری از گسترش آن\n• حفظ شواهد و تحلیل ریشه نفوذ\n• پاک‌سازی بدافزار، درِ پشتی و حساب‌های مخرب\n• بازیابی سرویس از نسخه پشتیبان سالم\n• گزارش حادثه و اقدامات پیشگیرانه\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', 'شروع اقدام ظرف ۴ ساعت کاری', '۱ ماه پایش پس از پاک‌سازی', NULL, 1, 20, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(14, 4, 'PRD-SEC-ISO', 'مشاوره و استقرار سیستم مدیریت امنیت اطلاعات (ISO/IEC 27001)', 'security-isms-iso27001', '/images/site/collage-security.jpg', 'استقرار ISMS از ارزیابی شکاف تا آمادگی ممیزی صدور گواهی ISO/IEC 27001.', 'همراهی کامل در استقرار ISMS:\n• ارزیابی شکاف نسبت به ISO/IEC 27001:2022\n• شناسایی دارایی‌ها و ارزیابی ریسک\n• تدوین خط‌مشی‌ها، رویه‌ها و بیانیه کاربست‌پذیری (SoA)\n• آموزش کارکنان و ممیزی داخلی\n• آمادگی برای ممیزی نهاد صدور گواهی\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۳ تا ۶ ماه', 'همراهی تا پایان ممیزی صدور گواهی', NULL, 1, 21, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(15, 4, 'PRD-SEC-AWR', 'آموزش آگاهی امنیتی کارکنان و مانور فیشینگ', 'security-awareness-training', '/images/site/collage-security.jpg', 'بیشتر نفوذها از یک ایمیل فریبنده شروع می‌شوند؛ کارکنان خود را با آموزش کاربردی و مانور فیشینگ شبیه‌سازی‌شده آماده کنید.', 'برنامه آگاهی‌رسانی امنیتی:\n• کارگاه حضوری یا آنلاین با مثال‌های واقعی\n• رمز عبور امن، احراز هویت دومرحله‌ای و مهندسی اجتماعی\n• مانور فیشینگ شبیه‌سازی‌شده و سنجش نتایج\n• گزارش سطح آگاهی و پیشنهادهای بهبود\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۱ تا ۲ هفته کاری', 'ارائه محتوای آموزشی برای استفاده داخلی', NULL, 1, 22, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(16, 5, 'PRD-NET-PSV', 'اجرای شبکه پسیو (کابل‌کشی ساخت‌یافته)', 'network-passive', '/images/site/collage-network.jpg', 'طراحی و اجرای استاندارد کابل‌کشی شبکه با Cat6، Cat6A و فیبر نوری؛ همراه با لیبل‌گذاری، تست هر نقطه و نقشه نهایی. قیمت به ازای هر نقطه.', 'اجرای زیرساخت فیزیکی شبکه طبق استاندارد TIA/EIA-568:\n• بازدید، طراحی و برآورد متریال\n• داکت‌کشی، کابل‌کشی و نصب کیستون و فیس‌پلیت\n• نصب رک، پچ‌پنل و مدیریت کابل\n• لیبل‌گذاری استاندارد و تست هر نقطه\n• تحویل نقشه اجراشده (As-Built) و گزارش تست\n\nقیمت هر نقطه شامل اجرت و متریال استاندارد تا ۳۰ متر کابل است؛ متراژ بیشتر و برند خاص جداگانه محاسبه می‌شود.\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', 'بسته به تعداد نقاط؛ معمولاً هر ۵۰ نقطه حدود ۱ هفته', '۱۲ ماه ضمانت اجرا', NULL, 1, 23, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(17, 5, 'PRD-NET-ACT', 'اجرای شبکه اکتیو (سوئیچ، روتر، VLAN و VPN)', 'network-active', '/images/site/collage-network.jpg', 'نصب و پیکربندی تجهیزات فعال شبکه؛ از دفتر کوچک تا شبکه سازمانی با تقسیم‌بندی VLAN، VPN و افزونگی.', 'پیکربندی تجهیزات فعال شبکه (Cisco، MikroTik، HPE/Aruba و …):\n• طراحی منطقی شبکه و آدرس‌دهی\n• پیکربندی سوئیچ، روتر و VLAN\n• VPN بین شعب (Site-to-Site) و دسترسی راه دور\n• QoS، افزونگی لینک و مسیر\n• مستندسازی پیکربندی و تحویل رمزها\n\nقیمت بدون تجهیزات است؛ مشاوره خرید تجهیزات متناسب با بودجه رایگان است.\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۱ تا ۴ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 24, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(18, 5, 'PRD-NET-FW', 'راه‌اندازی فایروال و امنیت لبه شبکه', 'network-firewall', '/images/site/collage-network.jpg', 'پیکربندی فایروال FortiGate، Sophos، pfSense یا MikroTik با سیاست‌های امنیتی، IPS، فیلترینگ وب و VPN امن.', 'حفاظت از لبه شبکه:\n• طراحی و پیاده‌سازی سیاست‌های دسترسی با حداقل مجوز\n• IPS، آنتی‌ویروس دروازه و فیلترینگ وب\n• VPN امن برای کارکنان دورکار و شعب\n• گزارش‌گیری و لاگ امنیتی\n• راه‌اندازی High Availability (در پلن HA)\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۱ تا ۲ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 25, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(19, 5, 'PRD-NET-WIFI', 'شبکه بی‌سیم سازمانی (Wi-Fi)', 'network-wifi', '/images/site/collage-network.jpg', 'پوشش بی‌سیم پایدار و امن با Site Survey، جانمایی اکسس‌پوینت، شبکه مهمان جدا و احراز هویت سازمانی.', 'طراحی و اجرای Wi-Fi سازمانی:\n• بازدید و بررسی پوشش (Site Survey)\n• جانمایی و نصب اکسس‌پوینت‌ها\n• کنترلر مرکزی و Roaming بی‌وقفه\n• شبکه مهمان جدا با Captive Portal\n• امنیت WPA3 و احراز هویت سازمانی (RADIUS)\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۱ تا ۳ هفته کاری', '۳ ماه پشتیبانی رایگان پس از تحویل', NULL, 1, 26, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(20, 5, 'PRD-NET-SRV', 'طراحی و تجهیز اتاق سرور', 'network-server-room', '/images/site/collage-network.jpg', 'اتاق سرور استاندارد با رک، برق اضطراری (UPS)، سرمایش، ارت و پایش محیطی.', 'طراحی و اجرای اتاق سرور:\n• طراحی جانمایی رک‌ها و مسیر کابل\n• برق اضطراری (UPS)، تابلو برق و سیستم ارت\n• سرمایش و جریان هوای مناسب\n• پایش دما، رطوبت و نشتی آب با هشدار\n• کنترل دسترسی فیزیکی\n\nقیمت بدون تجهیزات است.\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', '۲ تا ۶ هفته کاری', '۶ ماه ضمانت اجرا', NULL, 1, 27, '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(21, 5, 'PRD-NET-MNT', 'پشتیبانی و نگهداری ماهانه شبکه و IT', 'network-maintenance', '/images/site/collage-network.jpg', 'قرارداد ماهانه پشتیبانی شبکه، سرور و کاربران با بازدید دوره‌ای و زمان پاسخ مشخص.', 'پشتیبانی ماهانه شبکه و IT:\n• بازدید دوره‌ای حضوری و پشتیبانی راه دور\n• نگهداری سوئیچ، فایروال، سرور و Wi-Fi\n• پشتیبانی کاربران و سیستم‌ها\n• کنترل پشتیبان‌ها و به‌روزرسانی‌ها\n• گزارش ماهانه و پیشنهاد بهبود\n\nقیمت‌ها به تومان و بدون مالیات بر ارزش افزوده است. هزینه خرید تجهیزات، لایسنس و سرویس‌های ابری جداگانه محاسبه می‌شود. قیمت نهایی پس از بررسی دامنه کار و در پیش‌فاکتور اعلام می‌شود.', 'شروع خدمات ظرف ۳ روز کاری', 'قرارداد ماهانه — حداقل ۳ ماه', NULL, 1, 28, '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`id`, `parent_id`, `title`, `slug`, `sort`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'وب‌سایت و فروشگاه', 'web-shop', 1, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(2, NULL, 'نرم‌افزار اختصاصی', 'custom-software', 2, 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(3, NULL, 'دواپس و زیرساخت ابری', 'devops-cloud', 3, 1, '2026-12-07 03:33:04', '2026-12-07 03:33:04'),
(4, NULL, 'امنیت سایبری و تست نفوذ', 'cybersecurity', 4, 1, '2026-12-07 03:33:04', '2026-12-07 03:33:04'),
(5, NULL, 'شبکه و زیرساخت (پسیو و اکتیو)', 'network-infrastructure', 5, 1, '2026-12-07 03:33:04', '2026-12-07 03:33:04');

-- --------------------------------------------------------

--
-- Table structure for table `product_features`
--

CREATE TABLE `product_features` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_features`
--

INSERT INTO `product_features` (`id`, `product_id`, `title`, `sort`) VALUES
(1, 1, 'طراحی اختصاصی رابط کاربری', 1),
(2, 1, 'درگاه پرداخت آنلاین', 2),
(3, 1, 'مدیریت محصول و انبار', 3),
(4, 1, 'سئو پایه و بهینه‌سازی سرعت', 4),
(5, 1, 'آموزش تیم فروش', 5),
(6, 2, 'معماری اختصاصی مطابق نیاز شما', 1),
(7, 2, 'پنل مدیریت پیشرفته', 2),
(8, 2, 'API و اتصال به سامانه‌های بیرونی', 3),
(9, 2, 'امنیت و مقیاس‌پذیری سازمانی', 4),
(10, 2, 'تحویل سورس‌کد کامل', 5),
(11, 3, 'منوی دیجیتال با QR کد', 1),
(12, 3, 'سفارش‌گیری آنلاین', 2),
(13, 3, 'پنل آشپزخانه و مدیریت سفارش', 3),
(14, 3, 'گزارش فروش روزانه', 4),
(15, 4, 'GitLab CI / GitHub Actions / Jenkins', 1),
(16, 4, 'تست و بررسی کیفیت خودکار کد', 2),
(17, 4, 'استقرار بدون قطعی و Rollback', 3),
(18, 4, 'مدیریت امن Secretها', 4),
(19, 4, 'مستندات و آموزش تیم توسعه', 5),
(20, 5, 'Docker و Docker Compose', 1),
(21, 5, 'Kubernetes / k3s با Ingress و SSL خودکار', 2),
(22, 5, 'Helm و مقیاس‌پذیری خودکار', 3),
(23, 5, 'رجیستری خصوصی و اسکن امنیتی ایمیج', 4),
(24, 5, 'مستندات بهره‌برداری (Runbook)', 5),
(25, 6, 'Prometheus + Grafana', 1),
(26, 6, 'لاگ متمرکز (Loki / ELK)', 2),
(27, 6, 'هشدار ایمیل، پیامک و پیام‌رسان', 3),
(28, 6, 'پایش Uptime و انقضای SSL', 4),
(29, 6, 'داشبوردهای اختصاصی کسب‌وکار', 5),
(30, 7, 'Proxmox VE / VMware ESXi', 1),
(31, 7, 'پشتیبان‌گیری خودکار ۳-۲-۱', 2),
(32, 7, 'پشتیبان رمزنگاری‌شده و مقاوم در برابر باج‌افزار', 3),
(33, 7, 'طرح DR و آزمون بازیابی', 4),
(34, 7, 'انتقال سرورهای فیزیکی به مجازی', 5),
(35, 8, 'پایش مستمر و رسیدگی به هشدارها', 1),
(36, 8, 'به‌روزرسانی امنیتی منظم', 2),
(37, 8, 'کنترل و آزمون پشتیبان‌ها', 3),
(38, 8, 'زمان پاسخ تضمین‌شده (SLA)', 4),
(39, 8, 'گزارش ماهانه وضعیت', 5),
(40, 9, 'استانداردهای OWASP Top 10، API Top 10 و ASVS', 1),
(41, 9, 'آزمون دستی و خودکار', 2),
(42, 9, 'گزارش فنی با CVSS و راهکار رفع', 3),
(43, 9, 'گزارش مدیریتی', 4),
(44, 9, 'آزمون مجدد رایگان پس از رفع', 5),
(45, 10, 'آزمون خارجی و داخلی', 1),
(46, 10, 'ارزیابی امنیت Active Directory', 2),
(47, 10, 'بررسی پیکربندی فایروال و VLAN', 3),
(48, 10, 'بر پایه PTES و NIST SP 800-115', 4),
(49, 10, 'گزارش با اولویت‌بندی رفع', 5),
(50, 11, 'OWASP MASVS / MASTG', 1),
(51, 11, 'تحلیل ایستا و پویا', 2),
(52, 11, 'آزمون API سمت سرور اپلیکیشن', 3),
(53, 11, 'بررسی ذخیره‌سازی امن و SSL Pinning', 4),
(54, 11, 'گزارش با راهکار رفع', 5),
(55, 12, 'اسکن آسیب‌پذیری', 1),
(56, 12, 'مقاوم‌سازی بر پایه CIS Benchmarks', 2),
(57, 12, 'ایمن‌سازی وب‌سرور، دیتابیس و دسترسی راه دور', 3),
(58, 12, 'لاگ و ممیزی امنیتی', 4),
(59, 12, 'گزارش قبل و بعد', 5),
(60, 13, 'شروع اقدام سریع', 1),
(61, 13, 'مهار و پاک‌سازی', 2),
(62, 13, 'تحلیل ریشه نفوذ', 3),
(63, 13, 'بازیابی سرویس', 4),
(64, 13, 'گزارش حادثه و پیشگیری', 5),
(65, 14, 'ارزیابی شکاف ISO/IEC 27001:2022', 1),
(66, 14, 'ارزیابی و درمان ریسک', 2),
(67, 14, 'خط‌مشی‌ها، رویه‌ها و SoA', 3),
(68, 14, 'ممیزی داخلی', 4),
(69, 14, 'آمادگی ممیزی صدور گواهی', 5),
(70, 15, 'کارگاه کاربردی حضوری/آنلاین', 1),
(71, 15, 'مهندسی اجتماعی و فیشینگ', 2),
(72, 15, 'مانور فیشینگ شبیه‌سازی‌شده', 3),
(73, 15, 'گزارش سنجش آگاهی', 4),
(74, 16, 'طراحی و اجرا طبق TIA/EIA-568', 1),
(75, 16, 'Cat6 / Cat6A / فیبر نوری', 2),
(76, 16, 'نصب رک، پچ‌پنل و مدیریت کابل', 3),
(77, 16, 'لیبل‌گذاری و تست هر نقطه', 4),
(78, 16, 'تحویل نقشه As-Built', 5),
(79, 17, 'طراحی منطقی و آدرس‌دهی', 1),
(80, 17, 'سوئیچ، روتر و VLAN', 2),
(81, 17, 'VPN بین شعب و دسترسی راه دور', 3),
(82, 17, 'QoS و افزونگی', 4),
(83, 17, 'مستندات کامل پیکربندی', 5),
(84, 18, 'FortiGate / Sophos / pfSense / MikroTik', 1),
(85, 18, 'سیاست‌های دسترسی با حداقل مجوز', 2),
(86, 18, 'IPS و فیلترینگ وب', 3),
(87, 18, 'VPN امن دورکاری و شعب', 4),
(88, 18, 'گزارش و لاگ امنیتی', 5),
(89, 19, 'Site Survey و جانمایی', 1),
(90, 19, 'کنترلر مرکزی و Roaming', 2),
(91, 19, 'شبکه مهمان جدا', 3),
(92, 19, 'WPA3 و RADIUS', 4),
(93, 19, 'گزارش پوشش پس از اجرا', 5),
(94, 20, 'طراحی جانمایی رک و کابل', 1),
(95, 20, 'UPS، تابلو برق و ارت', 2),
(96, 20, 'سرمایش و جریان هوا', 3),
(97, 20, 'پایش محیطی با هشدار', 4),
(98, 20, 'کنترل دسترسی فیزیکی', 5),
(99, 21, 'بازدید دوره‌ای حضوری', 1),
(100, 21, 'پشتیبانی راه دور', 2),
(101, 21, 'نگهداری تجهیزات شبکه و سرور', 3),
(102, 21, 'پشتیبانی کاربران', 4),
(103, 21, 'گزارش ماهانه', 5);

-- --------------------------------------------------------

--
-- Table structure for table `product_plans`
--

CREATE TABLE `product_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_plans`
--

INSERT INTO `product_plans` (`id`, `product_id`, `title`, `slug`, `description`, `is_active`, `sort`) VALUES
(1, 1, 'اقتصادی', 'standard', 'قالب آماده با شخصی‌سازی کامل', 1, 1),
(2, 1, 'حرفه‌ای', 'pro', 'طراحی کاملاً اختصاصی + افزونه‌های تجاری', 1, 2),
(3, 2, 'پایه', 'base', 'فروشگاه کامل با امکانات استاندارد', 1, 1),
(4, 2, 'سازمانی', 'enterprise', 'امکانات پیشرفته + یکپارچه‌سازی‌ها', 1, 2),
(5, 3, 'تک‌شعبه', 'single', 'مناسب یک شعبه', 1, 1),
(6, 3, 'چندشعبه‌ای', 'multi', 'مدیریت مرکزی چند شعبه', 1, 2),
(7, 4, 'پایه', 'base', 'یک پروژه/مخزن، محیط Staging و Production', 1, 1),
(8, 4, 'حرفه‌ای', 'pro', 'تا ۵ سرویس، چند محیط، کش و موازی‌سازی Pipeline، استقرار Blue/Green', 1, 2),
(9, 5, 'Docker تک‌سرور', 'docker', 'کانتینرسازی تا ۵ سرویس و استقرار با Docker Compose', 1, 1),
(10, 5, 'کلاستر Kubernetes', 'k8s', 'کلاستر ۳ نودی، Ingress، SSL، Helm و مانیتورینگ پایه', 1, 2),
(11, 5, 'کلاستر HA سازمانی', 'k8s-ha', 'Control Plane چندگانه، ذخیره‌سازی توزیع‌شده، پشتیبان‌گیری کلاستر و DR', 1, 3),
(12, 6, 'پایه', 'base', 'تا ۱۰ سرور/سرویس، داشبوردهای استاندارد و هشدار', 1, 1),
(13, 6, 'سازمانی', 'enterprise', 'لاگ متمرکز، داشبوردهای کسب‌وکار، SLO و نگهداشت بلندمدت داده', 1, 2),
(14, 7, 'پایه', 'base', 'یک هاست مجازی‌سازی + پشتیبان‌گیری خودکار', 1, 1),
(15, 7, 'سازمانی', 'enterprise', 'کلاستر HA، ذخیره‌سازی مشترک و سایت پشتیبان DR', 1, 2),
(16, 8, 'برنزی (ماهانه)', 'bronze', 'تا ۵ سرور، ساعات اداری، پاسخ حداکثر ۸ ساعت کاری', 1, 1),
(17, 8, 'نقره‌ای (ماهانه)', 'silver', 'تا ۱۵ سرور، پاسخ حداکثر ۴ ساعت، گزارش ماهانه', 1, 2),
(18, 8, 'طلایی (ماهانه)', 'gold', 'تا ۴۰ سرور، ۲۴/۷، پاسخ ۱ ساعته برای حوادث بحرانی', 1, 3),
(19, 9, 'جعبه سیاه', 'black-box', 'بدون دسترسی اولیه؛ تا ۲۰ صفحه/Endpoint', 1, 1),
(20, 9, 'جعبه خاکستری', 'gray-box', 'با حساب کاربری در نقش‌های مختلف؛ تا ۶۰ Endpoint', 1, 2),
(21, 9, 'جامع', 'comprehensive', 'جعبه سفید + بازبینی امنیتی کد + OWASP ASVS سطح ۲', 1, 3),
(22, 10, 'خارجی', 'external', 'تا ۱۶ IP عمومی و سرویس‌های در معرض اینترنت', 1, 1),
(23, 10, 'داخلی و خارجی', 'internal-external', 'تا ۱۰۰ دارایی + Active Directory', 1, 2),
(24, 11, 'یک پلتفرم', 'single', 'Android یا iOS', 1, 1),
(25, 11, 'هر دو پلتفرم', 'both', 'Android و iOS', 1, 2),
(26, 12, 'تا ۳ سرور', 'up-to-3', 'لینوکس یا ویندوز', 1, 1),
(27, 12, 'تا ۱۰ سرور', 'up-to-10', 'لینوکس و ویندوز + سرویس‌های اصلی', 1, 2),
(28, 13, 'پاک‌سازی وب‌سایت', 'website', 'یک وب‌سایت/سرور میزبانی', 1, 1),
(29, 13, 'حادثه سازمانی', 'enterprise', 'شبکه و چند سرور، از جمله ارزیابی باج‌افزار (۳ روز کاری اول)', 1, 2),
(30, 14, 'ارزیابی شکاف', 'gap', 'گزارش وضعیت فعلی و نقشه راه', 1, 1),
(31, 14, 'استقرار کامل', 'full', 'از ارزیابی ریسک تا آمادگی ممیزی صدور گواهی', 1, 2),
(32, 15, 'کارگاه آموزشی', 'workshop', 'تا ۳۰ نفر، ۴ ساعت', 1, 1),
(33, 15, 'کارگاه + مانور فیشینگ', 'workshop-phishing', 'تا ۳۰ نفر + یک مانور و گزارش', 1, 2),
(34, 16, 'Cat6 UTP', 'cat6', 'هر نقطه شبکه — کابل، داکت، کیستون، پچ‌پنل، لیبل و تست', 1, 1),
(35, 16, 'Cat6A SFTP', 'cat6a', 'هر نقطه شبکه شیلددار برای 10Gbps', 1, 2),
(36, 16, 'فیبر نوری', 'fiber', 'هر لینک فیبر تا ۱۰۰ متر، فیوژن و تست OTDR', 1, 3),
(37, 17, 'دفتر کوچک', 'small', 'تا ۲۵ کاربر', 1, 1),
(38, 17, 'سازمان متوسط', 'medium', 'تا ۱۰۰ کاربر، VLAN و VPN', 1, 2),
(39, 17, 'سازمانی', 'enterprise', 'چند ساختمان/شعبه، افزونگی کامل و مسیریابی پویا', 1, 3),
(40, 18, 'تک‌دستگاه', 'single', 'یک فایروال و سیاست‌های کامل', 1, 1),
(41, 18, 'High Availability', 'ha', 'دو دستگاه در حالت HA', 1, 2),
(42, 19, 'تا ۵ اکسس‌پوینت', 'up-to-5', 'دفتر یا فروشگاه', 1, 1),
(43, 19, 'تا ۲۰ اکسس‌پوینت', 'up-to-20', 'همراه کنترلر و RADIUS', 1, 2),
(44, 20, 'طراحی و نظارت', 'design', 'طراحی کامل، برآورد تجهیزات و نظارت بر اجرا', 1, 1),
(45, 20, 'اجرای کامل', 'full', 'طراحی و اجرای کامل (بدون تجهیزات)', 1, 2),
(46, 21, 'پایه (ماهانه)', 'base', 'تا ۲۰ کاربر، ۲ بازدید در ماه', 1, 1),
(47, 21, 'ویژه (ماهانه)', 'special', 'تا ۷۵ کاربر، ۴ بازدید، پاسخ حداکثر ۴ ساعت', 1, 2),
(48, 21, 'سازمانی (ماهانه)', 'enterprise', 'تا ۲۰۰ کاربر، کارشناس مقیم پاره‌وقت، پاسخ ۲ ساعته', 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `product_prices`
--

CREATE TABLE `product_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `valid_from` timestamp NOT NULL DEFAULT current_timestamp(),
  `valid_to` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_prices`
--

INSERT INTO `product_prices` (`id`, `product_id`, `plan_id`, `amount`, `valid_from`, `valid_to`, `is_active`, `approved_by`, `note`, `created_at`, `updated_at`, `image_path`) VALUES
(1, 1, 1, 400000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(2, 1, 2, 600000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(3, 1, NULL, 400000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(4, 2, 3, 800000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(5, 2, 4, 1200000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(6, 2, NULL, 800000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(7, 3, 5, 400000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(8, 3, 6, 600000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(9, 3, NULL, 400000000, '2026-12-04 15:13:40', NULL, 1, NULL, NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40', NULL),
(10, 4, 7, 350000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(11, 4, 8, 750000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(12, 4, NULL, 350000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(13, 5, 9, 400000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(14, 5, 10, 1200000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(15, 5, 11, 2200000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(16, 5, NULL, 400000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(17, 6, 12, 300000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(18, 6, 13, 700000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(19, 6, NULL, 300000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(20, 7, 14, 350000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(21, 7, 15, 1200000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(22, 7, NULL, 350000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(23, 8, 16, 150000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(24, 8, 17, 300000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(25, 8, 18, 550000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(26, 8, NULL, 150000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(27, 9, 19, 450000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(28, 9, 20, 850000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(29, 9, 21, 1500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(30, 9, NULL, 450000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(31, 10, 22, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(32, 10, 23, 1200000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(33, 10, NULL, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(34, 11, 24, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(35, 11, 25, 900000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(36, 11, NULL, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(37, 12, 26, 250000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(38, 12, 27, 600000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(39, 12, NULL, 250000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(40, 13, 28, 150000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(41, 13, 29, 600000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(42, 13, NULL, 150000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(43, 14, 30, 400000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(44, 14, 31, 2500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(45, 14, NULL, 400000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(46, 15, 32, 180000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(47, 15, 33, 350000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(48, 15, NULL, 180000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(49, 16, 34, 25000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — به ازای هر نقطه/لینک', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(50, 16, 35, 40000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — به ازای هر نقطه/لینک', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(51, 16, 36, 90000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — به ازای هر نقطه/لینک', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(52, 16, NULL, 25000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — به ازای هر نقطه/لینک', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(53, 17, 37, 250000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(54, 17, 38, 600000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(55, 17, 39, 1500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(56, 17, NULL, 250000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(57, 18, 40, 220000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(58, 18, 41, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(59, 18, NULL, 220000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(60, 19, 42, 180000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(61, 19, 43, 500000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(62, 19, NULL, 180000000, '2026-12-07 03:33:04', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:04', '2026-12-07 03:33:04', NULL),
(63, 20, 44, 300000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(64, 20, 45, 900000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(65, 20, NULL, 300000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(66, 21, 46, 100000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(67, 21, 47, 200000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(68, 21, 48, 400000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL),
(69, 21, NULL, 100000000, '2026-12-07 03:33:05', NULL, 1, NULL, 'نرخ پیشنهادی اولیه (آذر ۱۴۰۵) — بازبینی مدیریت — ماهانه', '2026-12-07 03:33:05', '2026-12-07 03:33:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `title` varchar(150) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `contract_id` bigint(20) UNSIGNED DEFAULT NULL,
  `manager_id` bigint(20) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'planning',
  `progress_percent` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `description` text DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `customer_approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_costs`
--

CREATE TABLE `project_costs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED DEFAULT NULL,
  `contract_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `spent_at` date NOT NULL,
  `cost_type` varchar(10) NOT NULL DEFAULT 'direct',
  `billable_to_customer` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_members`
--

CREATE TABLE `project_members` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_in_project` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `version` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `valid_until` timestamp NULL DEFAULT NULL,
  `subtotal` bigint(20) UNSIGNED NOT NULL,
  `discount_amount` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `total` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `note` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_visits`
--

CREATE TABLE `referral_visits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `marketer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `code` varchar(30) NOT NULL,
  `ip_hash` varchar(64) DEFAULT NULL,
  `user_agent` varchar(300) DEFAULT NULL,
  `visited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reminders`
--

CREATE TABLE `reminders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text DEFAULT NULL,
  `remindable_type` varchar(255) DEFAULT NULL,
  `remindable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `due_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `done_at` timestamp NULL DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `requirements`
--

CREATE TABLE `requirements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `project_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `expected_at` date DEFAULT NULL,
  `reviewer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `estimate_hours` decimal(8,2) DEFAULT NULL,
  `estimate_amount` bigint(20) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'submitted',
  `rejection_reason` varchar(300) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `requirement_histories`
--

CREATE TABLE `requirement_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `requirement_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `title`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 'super-admin', 'مدیر کل', 'دسترسی کامل به تمام بخش‌های سامانه', 1, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(2, 'sales-manager', 'مدیر فروش', 'مدیریت کامل CRM و فروش', 1, '2026-12-04 15:13:39', '2026-12-04 15:13:39'),
(3, 'sales-agent', 'کارشناس فروش', 'CRM محدود به پرونده‌های خود', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(4, 'marketing-manager', 'مدیر بازاریابی', 'مدیریت شبکه بازاریابی، لینک‌ها و کمپین‌ها', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(5, 'marketer', 'بازاریاب', 'پنل بازاریاب — داده خود و زیرمجموعه', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(6, 'sales-representative', 'نماینده فروش', 'مانند بازاریاب؛ بدون زیرمجموعه چندسطحی', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(7, 'support-manager', 'مدیر پشتیبانی', 'مدیریت کل تیکت‌ها و SLA', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(8, 'support-agent', 'کارشناس پشتیبانی', 'پاسخ‌گویی به تیکت‌های تخصیصی', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(9, 'tech-manager', 'مدیر فنی', 'مدیریت پروژه‌ها، نیازمندی‌ها و وظایف', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(10, 'developer', 'توسعه‌دهنده', 'وظایف تخصیصی و گزارش کار', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(11, 'finance-manager', 'مدیر مالی', 'مدیریت پرداخت‌ها، هزینه‌ها، پورسانت و کیف پول', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(12, 'content-manager', 'مدیر محتوا', 'مدیریت محصولات و محتوای عمومی', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(13, 'customer', 'مشتری', 'پنل مشتری — فقط داده خود', 1, '2026-12-04 15:13:40', '2026-12-04 15:13:40');

-- --------------------------------------------------------

--
-- Table structure for table `role_user`
--

CREATE TABLE `role_user` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_user`
--

INSERT INTO `role_user` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4),
(5, 5),
(6, 7),
(7, 8),
(8, 9),
(9, 11),
(10, 12),
(11, 13),
(12, 5),
(13, 5),
(14, 5);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('1wpRFSjYtExjVooxATZ5srAUTqVzhTHKADAYkdvb', NULL, '127.0.0.1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibmRSNXRrMVhmeXU0NGdZdVJsbzVWWnBiZE4ybUhtbTJxUFBqaVBUViI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796613786),
('4AujR4XI68Fc0uDA6RwjQBBK0zGrTjjwCV1WgkPE', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieUQwM3Z1VkJ2S2FUNVNlengwWm9aNmFOS1l1bVpLTEpvM3BjNzQyaCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796614038),
('6KV4aaIFfRoNQlRmPTUN3hCVv9x3EvnRO0JtD2J3', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiUnhvU2s1M1ZUQk01UXhmTWRscmx2NFQ3QzMycWx3MVlWYVl3M2J2RyI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjU3OiJodHRwOi8vbG9jYWxob3N0L2lkZWhiYW4tYWxtYXMvcHVibGljL2FkbWluL3VzZXJzLzEyL2VkaXQiO3M6NToicm91dGUiO3M6MTY6ImFkbWluLnVzZXJzLmVkaXQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJhZDkxMWViMDQ4NjE0YzhlYzYwNjFlODc3NTExZTc5OTBiOGE5MDA2ZmQyYTk2NTM0NTlkMTdjMDMwM2JmNWVhIjt9', 1796495082),
('AJXUDuRnn5lAjOfGR7rl5pFBrL7odEXBy1GkHqmz', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiMFl4MEV0T0xtMW9ObHFjMURVTkxqVTlYWFlTVDdCNllEOHMwM2paYyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czozOiJ1cmwiO2E6MDp7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjZlNTdjY2RkZTEzNjg4N2EzYzdiMmFiYTdkMTcyOGFhNTBiNWFhNDJhZWZkOWUyOTJiZTczNjhhNzY2OGY4Y2QiO30=', 1796615154),
('bap5FoApEOlMStNwXwRMvWsy12WAWAVUaZt1PYuS', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieFZjbDNRUHd1RVU2dkpJV0wyV3E3U01ZOXpwbzJvVThHYXI3aDhlSCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796614054),
('eCiaToyjV688eM4qFXpmcKGo2wyoct0ATR8YMPpL', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYXJyWlVaYlpUa2RIR2MzVDdwZDhPMWZqbWRUeVhTdDNtMkd5WHlJZyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796613989),
('FOYhXCgbSH62euPoJfp5mgucEEw7lYv86ev0y4LP', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiZzNIQ1hUZEtUb1hlNEo5WXZkZ1dKbXhYTWZvSjFSbjJYTTRRRWhyUyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDM6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4iO3M6NToicm91dGUiO3M6MTU6ImFkbWluLmRhc2hib2FyZCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MzoidXJsIjthOjA6e31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJhZDkxMWViMDQ4NjE0YzhlYzYwNjFlODc3NTExZTc5OTBiOGE5MDA2ZmQyYTk2NTM0NTlkMTdjMDMwM2JmNWVhIjt9', 1796494496),
('gfIsQb3wtBBZlK9K2Hur1r1xeKZaj4hQVCSmmuf7', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiS2w1M1pnSUZVN1FGYjdKdjFNWHlZaTlZSVdTQlJVdVlLTzYwMzJYUCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTc6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4vdXNlcnMvMTIvZWRpdCI7czo1OiJyb3V0ZSI7czoxNjoiYWRtaW4udXNlcnMuZWRpdCI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImFkOTExZWIwNDg2MTRjOGVjNjA2MWU4Nzc1MTFlNzk5MGI4YTkwMDZmZDJhOTY1MzQ1OWQxN2MwMzAzYmY1ZWEiO30=', 1796494129),
('iFtu1np0cKUoB4iq4UwkLtttZBYJCe9sSoXtzZCJ', NULL, '127.0.0.1', 'curl/8.22.0', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiaVdER0I5c2EyYmdNQk9pVFFsczd3SVlJMHNOVjQ0bFNaYTNUdmRhRCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796613728),
('lGkVQaMETAihjjxJd0YPdk8sKyxEz0OTW8tDZnxS', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVEN0WW9zUnNydGRVT01LQWlyN1JYSEtHcWttQ1hxY2tzMWZKaGNKRSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDM6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMvYWRtaW4iO3M6NToicm91dGUiO3M6MTU6ImFkbWluLmRhc2hib2FyZCI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjZlNTdjY2RkZTEzNjg4N2EzYzdiMmFiYTdkMTcyOGFhNTBiNWFhNDJhZWZkOWUyOTJiZTczNjhhNzY2OGY4Y2QiO30=', 1796496281),
('ljTsenlnJl2E2Mr4i2k4ZuZuZOLpge5Q7xw1cs1y', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiY3paSXFkVkVjb2tXQXpCQjlueFhnVVhBSnllOHhMcWJpcXh1dFphRiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MzoiaHR0cDovL2xvY2FsaG9zdC9pZGVoYmFuLWFsbWFzL3B1YmxpYy9hZG1pbiI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQzOiJodHRwOi8vbG9jYWxob3N0L2lkZWhiYW4tYWxtYXMvcHVibGljL2xvZ2luIjtzOjU6InJvdXRlIjtzOjU6ImxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796496061),
('mg2bDEhKQGyQRNXaYxjOGxx0lcawj9TEU0Ua6UkO', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiUm9kYmJ0WUgyRENtbTlGUnNMdkJ1eExQMFNQWW9sRXFpMnR0MTAyayI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly9sb2NhbGhvc3QvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czozOiJ1cmwiO2E6MDp7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjZlNTdjY2RkZTEzNjg4N2EzYzdiMmFiYTdkMTcyOGFhNTBiNWFhNDJhZWZkOWUyOTJiZTczNjhhNzY2OGY4Y2QiO30=', 1796616442),
('tA8Uksg3b9OYjf66SRBfL3QC7NMkYFfaocgocTdG', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoib1dSeFJDM1A1dnEzZmlwckVlYnZzdjU2UmxNdHc5MEp1b285V0VVSCI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQ5OiJodHRwOi8vbG9jYWxob3N0L2lkZWhiYW4tYWxtYXMvcHVibGljL2FkbWluL3VzZXJzIjtzOjU6InJvdXRlIjtzOjE3OiJhZG1pbi51c2Vycy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImFkOTExZWIwNDg2MTRjOGVjNjA2MWU4Nzc1MTFlNzk5MGI4YTkwMDZmZDJhOTY1MzQ1OWQxN2MwMzAzYmY1ZWEiO30=', 1796495930),
('u8bYjNL82kHzyfzOKlgilGWeN9jVrUqMURSgQjU1', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVDBjdkNWU0hjRzlMY0VZSFJHTUs4Qlh6NVpUellYbmJFaGF1UXpESyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796614095),
('upE8UPb3egL21Gom4TcmMIsdD9jzXpalQH1O3G39', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTXdzSnkyTkdmWTB6UnFUSGJEYXNYRHEzelBzZUx3SHZiQ1h6RW1xWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjEvaWRlaGJhbi1hbG1hcy9wdWJsaWMiO3M6NToicm91dGUiO3M6MTE6InB1YmxpYy5ob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796614027);

-- --------------------------------------------------------

--
-- Table structure for table `site_slides`
--

CREATE TABLE `site_slides` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(120) DEFAULT NULL COMMENT 'عنوان/برچسب اسلاید (alt تصویر و فهرست پنل)',
  `image_path` varchar(300) NOT NULL COMMENT 'مسیر تصویر اسلاید',
  `sort` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'ترتیب نمایش — کوچک‌تر جلوتر',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_slides`
--

INSERT INTO `site_slides` (`id`, `title`, `image_path`, `sort`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ایده‌بان الماس', '/images/site/hero-composite.jpg', 1, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(2, 'ایده‌بان الماس', '/images/site/hero-bg.jpg', 2, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, 'توسعه نرم‌افزار اختصاصی', '/images/site/product-laravel.jpg', 3, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(4, 'رشد و همکاری', '/images/site/cooperation-network.jpg', 4, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `sla_rules`
--

CREATE TABLE `sla_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(100) NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `priority` varchar(20) DEFAULT NULL,
  `first_response_minutes` int(10) UNSIGNED NOT NULL,
  `resolve_minutes` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sla_rules`
--

INSERT INTO `sla_rules` (`id`, `title`, `category_id`, `priority`, `first_response_minutes`, `resolve_minutes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'بحرانی — پاسخ ۶۰ دقیقه، حل ۴ ساعت', NULL, 'critical', 60, 240, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(2, 'زیاد — پاسخ ۲ ساعت، حل ۸ ساعت', NULL, 'high', 120, 480, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, 'متوسط — پاسخ ۴ ساعت، حل ۲۴ ساعت', NULL, 'medium', 240, 1440, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(4, 'کم — پاسخ ۸ ساعت، حل ۴۸ ساعت', NULL, 'low', 480, 2880, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `group` varchar(50) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `key`, `value`, `group`, `type`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'ایده‌بان الماس', 'general', 'string', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(2, 'site_tagline', 'سامانه جامع مدیریت کسب‌وکار', 'general', 'string', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(3, 'site_phone', '', 'general', 'string', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(4, 'site_email', '', 'general', 'string', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(5, 'mlm_multi_level_enabled', '0', 'mlm', 'bool', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(6, 'attribution_window_days', '30', 'mlm', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(7, 'commission_hold_days', '14', 'mlm', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(8, 'direct_commission_tiers', '[{\"min\":1,\"max\":4,\"rate\":10},{\"min\":5,\"max\":10,\"rate\":15},{\"min\":11,\"max\":null,\"rate\":25}]', 'mlm', 'string', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(9, 'withdrawal_min_amount', '10000000', 'mlm', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(10, 'withdrawal_max_amount', '0', 'mlm', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(11, 'login_max_attempts', '5', 'security', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40'),
(12, 'password_min_length', '8', 'security', 'int', NULL, '2026-12-04 15:13:40', '2026-12-04 15:13:40');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED DEFAULT NULL,
  `requirement_id` bigint(20) UNSIGNED DEFAULT NULL,
  `parent_task_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `assignee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creator_id` bigint(20) UNSIGNED NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `status` varchar(20) NOT NULL DEFAULT 'todo',
  `due_date` date DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `progress` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `estimate_hours` decimal(8,2) DEFAULT NULL,
  `blocked_reason` varchar(300) DEFAULT NULL,
  `needs_approval` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_comments`
--

CREATE TABLE `task_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `task_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `opener_id` bigint(20) UNSIGNED NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'panel',
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `status` varchar(30) NOT NULL DEFAULT 'new',
  `subject` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `sla_first_response_due` timestamp NULL DEFAULT NULL,
  `sla_resolve_due` timestamp NULL DEFAULT NULL,
  `first_response_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `sla_warned_at` timestamp NULL DEFAULT NULL,
  `sla_response_breached_at` timestamp NULL DEFAULT NULL,
  `sla_resolve_breached_at` timestamp NULL DEFAULT NULL,
  `satisfaction_rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `satisfaction_note` varchar(300) DEFAULT NULL,
  `assignee_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_assignments`
--

CREATE TABLE `ticket_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `assignee_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_categories`
--

CREATE TABLE `ticket_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(80) NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `default_priority` varchar(20) NOT NULL DEFAULT 'medium',
  `sla_rule_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_categories`
--

INSERT INTO `ticket_categories` (`id`, `title`, `department_id`, `default_priority`, `sla_rule_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'خرید و حسابداری', NULL, 'medium', 3, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(2, 'خطای فنی سامانه', NULL, 'high', 2, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(3, 'سایت پایین آمده', NULL, 'critical', 1, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44'),
(4, 'درخواست آموزش', NULL, 'low', NULL, 1, '2026-12-04 15:13:44', '2026-12-04 15:13:44');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_messages`
--

CREATE TABLE `ticket_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `sender_role` varchar(20) NOT NULL,
  `body` text NOT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_status_histories`
--

CREATE TABLE `ticket_status_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `cooperation_type` varchar(255) NOT NULL DEFAULT 'none',
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `manager_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `mobile`, `email`, `password`, `avatar_path`, `address`, `city`, `status`, `cooperation_type`, `department_id`, `manager_id`, `description`, `joined_at`, `last_login_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'مرتضی بهنامی', '09120000000', 'admin@idehban-almas.local', '$2y$12$6spF0A4v5UmbbZVrNHM72uf7ZUlwZhNE5e8/7P2EgAIt5puIkAeOm', NULL, NULL, 'تهران', 'active', 'full_time', NULL, NULL, NULL, '2026-12-04 15:13:40', '2026-12-07 03:56:02', '2026-12-04 15:13:41', '2026-12-07 03:56:02', NULL),
(2, 'مدیر فروش نمونه', '09120000001', NULL, '$2y$12$ai9neTZUNjhbwe8WyICebOPelZuGjwjV2Gt2KmiyREaJNaOUXVu1.', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:41', NULL, '2026-12-04 15:13:41', '2026-12-04 15:13:41', NULL),
(3, 'کارشناس فروش نمونه', '09120000002', NULL, '$2y$12$.1T2aXzIeXSKJtC6cD3tJuuNV/S1meEqlmjHocPdd2MNIiQab2gme', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:41', NULL, '2026-12-04 15:13:41', '2026-12-04 15:13:41', NULL),
(4, 'مدیر بازاریابی نمونه', '09120000003', NULL, '$2y$12$A/eYglsiuwHVM3lcSir4LO1ANKm2Q77qqKxShXgM2UeLZnz9I8WvO', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:41', NULL, '2026-12-04 15:13:41', '2026-12-04 15:13:41', NULL),
(5, 'بازاریاب نمونه', '09120000004', NULL, '$2y$12$4xqGmo.zclwWQGKWTW3FDuK6Z1Il7vAJdg8sIHaG/LeQxSZd3kHQm', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:41', NULL, '2026-12-04 15:13:42', '2026-12-04 15:13:42', NULL),
(6, 'مدیر پشتیبانی نمونه', '09120000005', NULL, '$2y$12$iXA3.RrKy1ahSnKj9TuzxeaP2h81mZzxyzyp43RBLEMTccTBE.l9S', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:42', NULL, '2026-12-04 15:13:42', '2026-12-04 15:13:42', NULL),
(7, 'کارشناس پشتیبانی نمونه', '09120000006', NULL, '$2y$12$EZ/EsMLPYfhGdnC3BAFYJ.fdDVQh0b0X0rV1xIk/.ncvDaVI2DBbW', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:42', NULL, '2026-12-04 15:13:42', '2026-12-04 15:13:42', NULL),
(8, 'مدیر فنی نمونه', '09120000007', NULL, '$2y$12$tTCUq3Gyh0qkN5m.Gu6o6e1.2i3SNA2wqtQq793NNYdHohGbmlqi2', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:42', NULL, '2026-12-04 15:13:43', '2026-12-04 15:13:43', NULL),
(9, 'مدیر مالی نمونه', '09120000008', NULL, '$2y$12$9nJ8pKL99E57ZNGzN2yrueS4CLT8YISQ4Z/3rKKFl5/XMg0i77Cw6', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:43', NULL, '2026-12-04 15:13:43', '2026-12-04 15:13:43', NULL),
(10, 'مدیر محتوا نمونه', '09120000009', NULL, '$2y$12$0SG0WG96xFdyPu7/WhHIAe5tokj7g9SJ5gYxj3QpSFKOmRRxIwc3q', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:43', NULL, '2026-12-04 15:13:43', '2026-12-04 15:13:43', NULL),
(11, 'مشتری نمونه', '09120000010', NULL, '$2y$12$5k1Xif5tRtraYg0Jm9xaVek4Sb8t4QgnLPUFOBta.hg6o59nH7Wq.', NULL, NULL, NULL, 'active', 'none', NULL, NULL, NULL, '2026-12-04 15:13:43', NULL, '2026-12-04 15:13:43', '2026-12-04 15:13:43', NULL),
(12, 'بازاریاب دمو 011', '09120000011', 'demo@gmail.com', '$2y$12$XYgTnii8dZxTvO7cGNtPnenCHhvL0I0MMuTOaGpUEe.fP7/PDYQJu', NULL, NULL, NULL, 'active', 'part_time', NULL, NULL, NULL, '2026-12-03 20:30:00', NULL, '2026-12-04 15:13:44', '2026-12-05 18:42:39', NULL),
(13, 'بازاریاب دمو 012', '09120000012', NULL, '$2y$12$REuxwC84eZGN.ePNOmAhPurZarj2GSL13phTs82zy2yl6D3CsF9IK', NULL, NULL, NULL, 'active', 'marketer', NULL, NULL, NULL, '2026-12-04 15:13:44', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44', NULL),
(14, 'بازاریاب دمو 013', '09120000013', NULL, '$2y$12$MQJGrNU8byRpfj1VFVWp9.TICqmKDpcMX3fTwRGUAHNGtFlLb/CVO', NULL, NULL, NULL, 'active', 'marketer', NULL, NULL, NULL, '2026-12-04 15:13:44', NULL, '2026-12-04 15:13:44', '2026-12-04 15:13:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `balance` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `wallet_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL,
  `direction` varchar(255) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `balance_after` bigint(20) UNSIGNED NOT NULL,
  `reference_type` varchar(60) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(300) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `withdrawal_requests`
--

CREATE TABLE `withdrawal_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `wallet_id` bigint(20) UNSIGNED NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `bank_info` varchar(300) DEFAULT NULL,
  `bank_reference` varchar(100) DEFAULT NULL,
  `reason` varchar(300) DEFAULT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_approval_requests`
--
ALTER TABLE `ai_approval_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_approval_requests_code_unique` (`code`),
  ADD KEY `ai_approval_requests_requested_by_foreign` (`requested_by`),
  ADD KEY `ai_approval_requests_connection_id_foreign` (`connection_id`),
  ADD KEY `ai_approval_requests_decided_by_foreign` (`decided_by`),
  ADD KEY `ai_approval_requests_status_created_at_index` (`status`,`created_at`),
  ADD KEY `ai_approval_requests_tool_name_index` (`tool_name`),
  ADD KEY `ai_approval_requests_arguments_hash_index` (`arguments_hash`);

--
-- Indexes for table `ai_chatbot_leads`
--
ALTER TABLE `ai_chatbot_leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_chatbot_leads_session_id_foreign` (`session_id`),
  ADD KEY `ai_chatbot_leads_lead_id_foreign` (`lead_id`),
  ADD KEY `ai_chatbot_leads_interested_product_id_foreign` (`interested_product_id`);

--
-- Indexes for table `ai_chatbot_messages`
--
ALTER TABLE `ai_chatbot_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_chatbot_messages_session_id_foreign` (`session_id`);

--
-- Indexes for table `ai_chatbot_sessions`
--
ALTER TABLE `ai_chatbot_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_chatbot_sessions_public_id_unique` (`public_id`),
  ADD KEY `ai_chatbot_sessions_user_id_foreign` (`user_id`),
  ADD KEY `ai_chatbot_sessions_customer_id_foreign` (`customer_id`),
  ADD KEY `ai_chatbot_sessions_lead_id_foreign` (`lead_id`),
  ADD KEY `ai_chatbot_sessions_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ai_chatbot_sessions_last_message_at_index` (`last_message_at`);

--
-- Indexes for table `ai_connections`
--
ALTER TABLE `ai_connections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_connections_client_id_unique` (`client_id`),
  ADD KEY `ai_connections_allowed_user_id_foreign` (`allowed_user_id`),
  ADD KEY `ai_connections_created_by_foreign` (`created_by`);

--
-- Indexes for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_conversations_user_id_foreign` (`user_id`),
  ADD KEY `ai_conversations_last_message_at_index` (`last_message_at`);

--
-- Indexes for table `ai_knowledge_categories`
--
ALTER TABLE `ai_knowledge_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_knowledge_categories_slug_unique` (`slug`);

--
-- Indexes for table `ai_knowledge_chunks`
--
ALTER TABLE `ai_knowledge_chunks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_knowledge_chunks_document_id_chunk_index_index` (`document_id`,`chunk_index`);

--
-- Indexes for table `ai_knowledge_documents`
--
ALTER TABLE `ai_knowledge_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_knowledge_documents_category_id_foreign` (`category_id`),
  ADD KEY `ai_knowledge_documents_created_by_foreign` (`created_by`),
  ADD KEY `ai_knowledge_documents_updated_by_foreign` (`updated_by`),
  ADD KEY `ai_knowledge_documents_is_active_visibility_status_index` (`is_active`,`visibility`,`status`);

--
-- Indexes for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_messages_conversation_id_foreign` (`conversation_id`);

--
-- Indexes for table `ai_models`
--
ALTER TABLE `ai_models`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_models_provider_id_model_id_unique` (`provider_id`,`model_id`);

--
-- Indexes for table `ai_model_rates`
--
ALTER TABLE `ai_model_rates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_model_rates_created_by_foreign` (`created_by`),
  ADD KEY `ai_model_rates_model_id_effective_from_index` (`model_id`,`effective_from`);

--
-- Indexes for table `ai_oauth_codes`
--
ALTER TABLE `ai_oauth_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_oauth_codes_code_hash_unique` (`code_hash`),
  ADD KEY `ai_oauth_codes_connection_id_foreign` (`connection_id`),
  ADD KEY `ai_oauth_codes_user_id_foreign` (`user_id`);

--
-- Indexes for table `ai_providers`
--
ALTER TABLE `ai_providers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_providers_created_by_foreign` (`created_by`);

--
-- Indexes for table `ai_settings`
--
ALTER TABLE `ai_settings`
  ADD PRIMARY KEY (`key`),
  ADD KEY `ai_settings_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `ai_tokens`
--
ALTER TABLE `ai_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_tokens_token_hash_unique` (`token_hash`),
  ADD KEY `ai_tokens_user_id_foreign` (`user_id`),
  ADD KEY `ai_tokens_parent_id_foreign` (`parent_id`),
  ADD KEY `ai_tokens_connection_id_type_revoked_at_index` (`connection_id`,`type`,`revoked_at`);

--
-- Indexes for table `ai_tools`
--
ALTER TABLE `ai_tools`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_tools_name_unique` (`name`),
  ADD KEY `ai_tools_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `ai_tool_executions`
--
ALTER TABLE `ai_tool_executions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_tool_executions_connection_id_foreign` (`connection_id`),
  ADD KEY `ai_tool_executions_user_id_foreign` (`user_id`),
  ADD KEY `ai_tool_executions_approval_request_id_foreign` (`approval_request_id`),
  ADD KEY `ai_tool_executions_status_created_at_index` (`status`,`created_at`),
  ADD KEY `ai_tool_executions_tool_name_index` (`tool_name`),
  ADD KEY `ai_tool_executions_trace_id_index` (`trace_id`),
  ADD KEY `ai_tool_executions_created_at_index` (`created_at`);

--
-- Indexes for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_usage_logs_provider_id_foreign` (`provider_id`),
  ADD KEY `ai_usage_logs_model_id_foreign` (`model_id`),
  ADD KEY `ai_usage_logs_user_id_foreign` (`user_id`),
  ADD KEY `ai_usage_logs_rate_id_foreign` (`rate_id`),
  ADD KEY `ai_usage_logs_purpose_created_at_index` (`purpose`,`created_at`),
  ADD KEY `ai_usage_logs_chatbot_session_id_index` (`chatbot_session_id`),
  ADD KEY `ai_usage_logs_conversation_id_index` (`conversation_id`),
  ADD KEY `ai_usage_logs_trace_id_index` (`trace_id`),
  ADD KEY `ai_usage_logs_created_at_index` (`created_at`);

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attachments_attachable_type_attachable_id_index` (`attachable_type`,`attachable_id`),
  ADD KEY `attachments_uploaded_by_foreign` (`uploaded_by`);

--
-- Indexes for table `attributions`
--
ALTER TABLE `attributions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attributions_order_id_unique` (`order_id`),
  ADD KEY `attributions_created_by_foreign` (`created_by`),
  ADD KEY `attributions_marketer_id_status_index` (`marketer_id`,`status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  ADD KEY `audit_logs_module_action_created_at_index` (`module`,`action`,`created_at`),
  ADD KEY `audit_logs_action_index` (`action`),
  ADD KEY `audit_logs_module_index` (`module`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `campaigns_slug_unique` (`slug`);

--
-- Indexes for table `commissions`
--
ALTER TABLE `commissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `commissions_payment_id_level_unique` (`payment_id`,`level`),
  ADD UNIQUE KEY `commissions_code_unique` (`code`),
  ADD KEY `commissions_order_id_foreign` (`order_id`),
  ADD KEY `commissions_customer_id_foreign` (`customer_id`),
  ADD KEY `commissions_rule_id_foreign` (`rule_id`),
  ADD KEY `commissions_approved_by_foreign` (`approved_by`),
  ADD KEY `commissions_marketer_id_status_index` (`marketer_id`,`status`),
  ADD KEY `commissions_status_index` (`status`);

--
-- Indexes for table `commission_rules`
--
ALTER TABLE `commission_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `commission_rules_created_by_foreign` (`created_by`),
  ADD KEY `commission_rules_level_is_active_index` (`level`,`is_active`),
  ADD KEY `commission_rules_is_active_index` (`is_active`);

--
-- Indexes for table `contracts`
--
ALTER TABLE `contracts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `contracts_code_unique` (`code`),
  ADD KEY `contracts_order_id_foreign` (`order_id`),
  ADD KEY `contracts_customer_id_foreign` (`customer_id`),
  ADD KEY `contracts_created_by_foreign` (`created_by`);

--
-- Indexes for table `contract_items`
--
ALTER TABLE `contract_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contract_items_contract_id_foreign` (`contract_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customers_code_unique` (`code`),
  ADD UNIQUE KEY `customers_mobile_unique` (`mobile`),
  ADD UNIQUE KEY `customers_user_id_unique` (`user_id`),
  ADD KEY `customers_referrer_user_id_foreign` (`referrer_user_id`),
  ADD KEY `customers_owner_user_id_status_index` (`owner_user_id`,`status`),
  ADD KEY `customers_status_index` (`status`);

--
-- Indexes for table `customer_activities`
--
ALTER TABLE `customer_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_activities_user_id_next_follow_up_at_index` (`user_id`,`next_follow_up_at`),
  ADD KEY `customer_activities_customer_id_occurred_at_index` (`customer_id`,`occurred_at`);

--
-- Indexes for table `customer_contacts`
--
ALTER TABLE `customer_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_contacts_customer_id_foreign` (`customer_id`);

--
-- Indexes for table `customer_feedback`
--
ALTER TABLE `customer_feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_feedback_project_id_unique` (`project_id`),
  ADD KEY `customer_feedback_order_id_foreign` (`order_id`),
  ADD KEY `customer_feedback_customer_id_created_at_index` (`customer_id`,`created_at`);

--
-- Indexes for table `customer_notes`
--
ALTER TABLE `customer_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_notes_author_id_foreign` (`author_id`),
  ADD KEY `customer_notes_customer_id_created_at_index` (`customer_id`,`created_at`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `departments_code_unique` (`code`),
  ADD KEY `departments_parent_id_foreign` (`parent_id`),
  ADD KEY `departments_manager_id_foreign` (`manager_id`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `discounts_product_id_foreign` (`product_id`),
  ADD KEY `discounts_plan_id_foreign` (`plan_id`),
  ADD KEY `discounts_approved_by_foreign` (`approved_by`);

--
-- Indexes for table `employee_profiles`
--
ALTER TABLE `employee_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_profiles_user_id_unique` (`user_id`),
  ADD UNIQUE KEY `employee_profiles_personnel_code_unique` (`personnel_code`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `financial_categories`
--
ALTER TABLE `financial_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `financial_categories_parent_id_foreign` (`parent_id`),
  ADD KEY `financial_categories_type_is_active_index` (`type`,`is_active`);

--
-- Indexes for table `financial_transactions`
--
ALTER TABLE `financial_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `financial_transactions_ref_type_ref_id_unique` (`ref_type`,`ref_id`),
  ADD KEY `financial_transactions_created_by_foreign` (`created_by`),
  ADD KEY `financial_transactions_type_occurred_at_index` (`type`,`occurred_at`),
  ADD KEY `financial_transactions_category_id_index` (`category_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_assignments`
--
ALTER TABLE `job_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_assignments_job_description_id_foreign` (`job_description_id`),
  ADD KEY `job_assignments_supervisor_id_foreign` (`supervisor_id`),
  ADD KEY `job_assignments_user_id_status_index` (`user_id`,`status`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `job_descriptions`
--
ALTER TABLE `job_descriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_descriptions_department_id_foreign` (`department_id`),
  ADD KEY `job_descriptions_role_id_foreign` (`role_id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `leads_code_unique` (`code`),
  ADD KEY `leads_source_id_foreign` (`source_id`),
  ADD KEY `leads_status_id_foreign` (`status_id`),
  ADD KEY `leads_marketer_user_id_foreign` (`marketer_user_id`),
  ADD KEY `leads_converted_customer_id_foreign` (`converted_customer_id`),
  ADD KEY `leads_owner_user_id_status_id_index` (`owner_user_id`,`status_id`),
  ADD KEY `leads_mobile_index` (`mobile`),
  ADD KEY `leads_follow_up_at_index` (`follow_up_at`);

--
-- Indexes for table `lead_histories`
--
ALTER TABLE `lead_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lead_histories_user_id_foreign` (`user_id`),
  ADD KEY `lead_histories_from_status_id_foreign` (`from_status_id`),
  ADD KEY `lead_histories_to_status_id_foreign` (`to_status_id`),
  ADD KEY `lead_histories_lead_id_occurred_at_index` (`lead_id`,`occurred_at`);

--
-- Indexes for table `lead_sources`
--
ALTER TABLE `lead_sources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lead_statuses`
--
ALTER TABLE `lead_statuses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `lead_statuses_slug_unique` (`slug`);

--
-- Indexes for table `marketers`
--
ALTER TABLE `marketers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `marketers_user_id_unique` (`user_id`),
  ADD UNIQUE KEY `marketers_code_unique` (`code`),
  ADD KEY `marketers_parent_marketer_id_status_index` (`parent_marketer_id`,`status`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_code_unique` (`code`),
  ADD KEY `orders_registered_by_foreign` (`registered_by`),
  ADD KEY `orders_campaign_id_foreign` (`campaign_id`),
  ADD KEY `orders_customer_id_status_index` (`customer_id`,`status`),
  ADD KEY `orders_marketer_user_id_status_index` (`marketer_user_id`,`status`),
  ADD KEY `orders_ref_code_index` (`ref_code`),
  ADD KEY `orders_status_index` (`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_product_id_foreign` (`product_id`);

--
-- Indexes for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_status_histories_user_id_foreign` (`user_id`),
  ADD KEY `order_status_histories_order_id_created_at_index` (`order_id`,`created_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_code_unique` (`code`),
  ADD KEY `payments_contract_id_foreign` (`contract_id`),
  ADD KEY `payments_customer_id_foreign` (`customer_id`),
  ADD KEY `payments_confirmed_by_foreign` (`confirmed_by`),
  ADD KEY `payments_created_by_foreign` (`created_by`),
  ADD KEY `payments_status_paid_at_index` (`status`,`paid_at`),
  ADD KEY `payments_order_id_status_index` (`order_id`,`status`);

--
-- Indexes for table `payment_installments`
--
ALTER TABLE `payment_installments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_installments_contract_id_number_unique` (`contract_id`,`number`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_unique` (`name`),
  ADD KEY `permissions_module_index` (`module`),
  ADD KEY `permissions_action_index` (`action`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `permission_role_role_id_foreign` (`role_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_code_unique` (`code`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD KEY `products_category_id_foreign` (`category_id`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_categories_slug_unique` (`slug`),
  ADD KEY `product_categories_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `product_features`
--
ALTER TABLE `product_features`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_features_product_id_foreign` (`product_id`);

--
-- Indexes for table `product_plans`
--
ALTER TABLE `product_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_plans_product_id_slug_unique` (`product_id`,`slug`);

--
-- Indexes for table `product_prices`
--
ALTER TABLE `product_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_prices_plan_id_foreign` (`plan_id`),
  ADD KEY `product_prices_approved_by_foreign` (`approved_by`),
  ADD KEY `product_prices_product_id_plan_id_is_active_index` (`product_id`,`plan_id`,`is_active`),
  ADD KEY `product_prices_is_active_index` (`is_active`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `projects_code_unique` (`code`),
  ADD KEY `projects_contract_id_foreign` (`contract_id`),
  ADD KEY `projects_manager_id_foreign` (`manager_id`),
  ADD KEY `projects_status_index` (`status`),
  ADD KEY `projects_customer_id_status_index` (`customer_id`,`status`);

--
-- Indexes for table `project_costs`
--
ALTER TABLE `project_costs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_costs_order_id_foreign` (`order_id`),
  ADD KEY `project_costs_category_id_foreign` (`category_id`),
  ADD KEY `project_costs_approved_by_foreign` (`approved_by`),
  ADD KEY `project_costs_created_by_foreign` (`created_by`),
  ADD KEY `project_costs_project_id_cost_type_index` (`project_id`,`cost_type`),
  ADD KEY `project_costs_contract_id_index` (`contract_id`),
  ADD KEY `project_costs_cost_type_approved_by_index` (`cost_type`,`approved_by`);

--
-- Indexes for table `project_members`
--
ALTER TABLE `project_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `project_members_project_id_user_id_unique` (`project_id`,`user_id`),
  ADD KEY `project_members_user_id_foreign` (`user_id`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `quotations_code_unique` (`code`),
  ADD KEY `quotations_created_by_foreign` (`created_by`),
  ADD KEY `quotations_order_id_version_index` (`order_id`,`version`);

--
-- Indexes for table `referral_visits`
--
ALTER TABLE `referral_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `referral_visits_marketer_id_foreign` (`marketer_id`),
  ADD KEY `referral_visits_code_index` (`code`);

--
-- Indexes for table `reminders`
--
ALTER TABLE `reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reminders_user_id_foreign` (`user_id`),
  ADD KEY `reminders_remindable_type_remindable_id_index` (`remindable_type`,`remindable_id`),
  ADD KEY `reminders_due_at_index` (`due_at`);

--
-- Indexes for table `requirements`
--
ALTER TABLE `requirements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `requirements_code_unique` (`code`),
  ADD KEY `requirements_reviewer_id_foreign` (`reviewer_id`),
  ADD KEY `requirements_created_by_foreign` (`created_by`),
  ADD KEY `requirements_status_index` (`status`),
  ADD KEY `requirements_customer_id_status_index` (`customer_id`,`status`),
  ADD KEY `requirements_project_id_index` (`project_id`);

--
-- Indexes for table `requirement_histories`
--
ALTER TABLE `requirement_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requirement_histories_requirement_id_foreign` (`requirement_id`),
  ADD KEY `requirement_histories_user_id_foreign` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_unique` (`name`);

--
-- Indexes for table `role_user`
--
ALTER TABLE `role_user`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_user_role_id_foreign` (`role_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `site_slides`
--
ALTER TABLE `site_slides`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sla_rules`
--
ALTER TABLE `sla_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sla_rules_category_id_foreign` (`category_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `system_settings_key_unique` (`key`),
  ADD KEY `system_settings_updated_by_foreign` (`updated_by`),
  ADD KEY `system_settings_group_index` (`group`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tasks_requirement_id_foreign` (`requirement_id`),
  ADD KEY `tasks_parent_task_id_foreign` (`parent_task_id`),
  ADD KEY `tasks_creator_id_foreign` (`creator_id`),
  ADD KEY `tasks_approved_by_foreign` (`approved_by`),
  ADD KEY `tasks_project_id_status_index` (`project_id`,`status`),
  ADD KEY `tasks_assignee_id_status_index` (`assignee_id`,`status`);

--
-- Indexes for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_comments_task_id_foreign` (`task_id`),
  ADD KEY `task_comments_user_id_foreign` (`user_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tickets_code_unique` (`code`),
  ADD KEY `tickets_customer_id_foreign` (`customer_id`),
  ADD KEY `tickets_opener_id_foreign` (`opener_id`),
  ADD KEY `tickets_category_id_foreign` (`category_id`),
  ADD KEY `tickets_status_index` (`status`),
  ADD KEY `tickets_assignee_id_status_index` (`assignee_id`,`status`),
  ADD KEY `tickets_sla_first_response_due_index` (`sla_first_response_due`),
  ADD KEY `tickets_sla_resolve_due_index` (`sla_resolve_due`);

--
-- Indexes for table `ticket_assignments`
--
ALTER TABLE `ticket_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_assignments_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ticket_assignments_assignee_id_foreign` (`assignee_id`),
  ADD KEY `ticket_assignments_assigned_by_foreign` (`assigned_by`);

--
-- Indexes for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_categories_department_id_foreign` (`department_id`),
  ADD KEY `ticket_categories_sla_rule_id_index` (`sla_rule_id`);

--
-- Indexes for table `ticket_messages`
--
ALTER TABLE `ticket_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_messages_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ticket_messages_sender_id_foreign` (`sender_id`);

--
-- Indexes for table `ticket_status_histories`
--
ALTER TABLE `ticket_status_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_status_histories_ticket_id_foreign` (`ticket_id`),
  ADD KEY `ticket_status_histories_user_id_foreign` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_mobile_unique` (`mobile`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_department_id_foreign` (`department_id`),
  ADD KEY `users_manager_id_foreign` (`manager_id`),
  ADD KEY `users_status_index` (`status`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wallets_user_id_unique` (`user_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wallet_transactions_code_unique` (`code`),
  ADD KEY `wallet_transactions_created_by_foreign` (`created_by`),
  ADD KEY `wallet_transactions_wallet_id_created_at_index` (`wallet_id`,`created_at`);

--
-- Indexes for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `withdrawal_requests_code_unique` (`code`),
  ADD KEY `withdrawal_requests_wallet_id_foreign` (`wallet_id`),
  ADD KEY `withdrawal_requests_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `withdrawal_requests_user_id_status_index` (`user_id`,`status`),
  ADD KEY `withdrawal_requests_status_index` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_approval_requests`
--
ALTER TABLE `ai_approval_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_chatbot_leads`
--
ALTER TABLE `ai_chatbot_leads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_chatbot_messages`
--
ALTER TABLE `ai_chatbot_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ai_chatbot_sessions`
--
ALTER TABLE `ai_chatbot_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_connections`
--
ALTER TABLE `ai_connections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_knowledge_categories`
--
ALTER TABLE `ai_knowledge_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_knowledge_chunks`
--
ALTER TABLE `ai_knowledge_chunks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_knowledge_documents`
--
ALTER TABLE `ai_knowledge_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_messages`
--
ALTER TABLE `ai_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_models`
--
ALTER TABLE `ai_models`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_model_rates`
--
ALTER TABLE `ai_model_rates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_oauth_codes`
--
ALTER TABLE `ai_oauth_codes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_providers`
--
ALTER TABLE `ai_providers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_tokens`
--
ALTER TABLE `ai_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_tools`
--
ALTER TABLE `ai_tools`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_tool_executions`
--
ALTER TABLE `ai_tool_executions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attributions`
--
ALTER TABLE `attributions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `commissions`
--
ALTER TABLE `commissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `commission_rules`
--
ALTER TABLE `commission_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `contracts`
--
ALTER TABLE `contracts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contract_items`
--
ALTER TABLE `contract_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_activities`
--
ALTER TABLE `customer_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_contacts`
--
ALTER TABLE `customer_contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_feedback`
--
ALTER TABLE `customer_feedback`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_notes`
--
ALTER TABLE `customer_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_profiles`
--
ALTER TABLE `employee_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `financial_categories`
--
ALTER TABLE `financial_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `financial_transactions`
--
ALTER TABLE `financial_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_assignments`
--
ALTER TABLE `job_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_descriptions`
--
ALTER TABLE `job_descriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lead_histories`
--
ALTER TABLE `lead_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lead_sources`
--
ALTER TABLE `lead_sources`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `lead_statuses`
--
ALTER TABLE `lead_statuses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `marketers`
--
ALTER TABLE `marketers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_installments`
--
ALTER TABLE `payment_installments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=176;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `product_features`
--
ALTER TABLE `product_features`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `product_plans`
--
ALTER TABLE `product_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `product_prices`
--
ALTER TABLE `product_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_costs`
--
ALTER TABLE `project_costs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_members`
--
ALTER TABLE `project_members`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referral_visits`
--
ALTER TABLE `referral_visits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reminders`
--
ALTER TABLE `reminders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requirements`
--
ALTER TABLE `requirements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `requirement_histories`
--
ALTER TABLE `requirement_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `site_slides`
--
ALTER TABLE `site_slides`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sla_rules`
--
ALTER TABLE `sla_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_comments`
--
ALTER TABLE `task_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ticket_assignments`
--
ALTER TABLE `ticket_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ticket_messages`
--
ALTER TABLE `ticket_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ticket_status_histories`
--
ALTER TABLE `ticket_status_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_approval_requests`
--
ALTER TABLE `ai_approval_requests`
  ADD CONSTRAINT `ai_approval_requests_connection_id_foreign` FOREIGN KEY (`connection_id`) REFERENCES `ai_connections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_approval_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_approval_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_chatbot_leads`
--
ALTER TABLE `ai_chatbot_leads`
  ADD CONSTRAINT `ai_chatbot_leads_interested_product_id_foreign` FOREIGN KEY (`interested_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_chatbot_leads_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_chatbot_leads_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `ai_chatbot_sessions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_chatbot_messages`
--
ALTER TABLE `ai_chatbot_messages`
  ADD CONSTRAINT `ai_chatbot_messages_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `ai_chatbot_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_chatbot_sessions`
--
ALTER TABLE `ai_chatbot_sessions`
  ADD CONSTRAINT `ai_chatbot_sessions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_chatbot_sessions_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_chatbot_sessions_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_chatbot_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_connections`
--
ALTER TABLE `ai_connections`
  ADD CONSTRAINT `ai_connections_allowed_user_id_foreign` FOREIGN KEY (`allowed_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_connections_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  ADD CONSTRAINT `ai_conversations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_knowledge_chunks`
--
ALTER TABLE `ai_knowledge_chunks`
  ADD CONSTRAINT `ai_knowledge_chunks_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `ai_knowledge_documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_knowledge_documents`
--
ALTER TABLE `ai_knowledge_documents`
  ADD CONSTRAINT `ai_knowledge_documents_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `ai_knowledge_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_knowledge_documents_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_knowledge_documents_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD CONSTRAINT `ai_messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_models`
--
ALTER TABLE `ai_models`
  ADD CONSTRAINT `ai_models_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `ai_providers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_model_rates`
--
ALTER TABLE `ai_model_rates`
  ADD CONSTRAINT `ai_model_rates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_model_rates_model_id_foreign` FOREIGN KEY (`model_id`) REFERENCES `ai_models` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_oauth_codes`
--
ALTER TABLE `ai_oauth_codes`
  ADD CONSTRAINT `ai_oauth_codes_connection_id_foreign` FOREIGN KEY (`connection_id`) REFERENCES `ai_connections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_oauth_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_providers`
--
ALTER TABLE `ai_providers`
  ADD CONSTRAINT `ai_providers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_settings`
--
ALTER TABLE `ai_settings`
  ADD CONSTRAINT `ai_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_tokens`
--
ALTER TABLE `ai_tokens`
  ADD CONSTRAINT `ai_tokens_connection_id_foreign` FOREIGN KEY (`connection_id`) REFERENCES `ai_connections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_tokens_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `ai_tokens` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_tools`
--
ALTER TABLE `ai_tools`
  ADD CONSTRAINT `ai_tools_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_tool_executions`
--
ALTER TABLE `ai_tool_executions`
  ADD CONSTRAINT `ai_tool_executions_approval_request_id_foreign` FOREIGN KEY (`approval_request_id`) REFERENCES `ai_approval_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_tool_executions_connection_id_foreign` FOREIGN KEY (`connection_id`) REFERENCES `ai_connections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_tool_executions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  ADD CONSTRAINT `ai_usage_logs_model_id_foreign` FOREIGN KEY (`model_id`) REFERENCES `ai_models` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_usage_logs_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `ai_providers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_usage_logs_rate_id_foreign` FOREIGN KEY (`rate_id`) REFERENCES `ai_model_rates` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_usage_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attributions`
--
ALTER TABLE `attributions`
  ADD CONSTRAINT `attributions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attributions_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attributions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `commissions`
--
ALTER TABLE `commissions`
  ADD CONSTRAINT `commissions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `commissions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `commissions_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`),
  ADD CONSTRAINT `commissions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commissions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commissions_rule_id_foreign` FOREIGN KEY (`rule_id`) REFERENCES `commission_rules` (`id`);

--
-- Constraints for table `commission_rules`
--
ALTER TABLE `commission_rules`
  ADD CONSTRAINT `commission_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `contracts`
--
ALTER TABLE `contracts`
  ADD CONSTRAINT `contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contracts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `contracts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `contract_items`
--
ALTER TABLE `contract_items`
  ADD CONSTRAINT `contract_items_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `customers_referrer_user_id_foreign` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_activities`
--
ALTER TABLE `customer_activities`
  ADD CONSTRAINT `customer_activities_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_activities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `customer_contacts`
--
ALTER TABLE `customer_contacts`
  ADD CONSTRAINT `customer_contacts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_feedback`
--
ALTER TABLE `customer_feedback`
  ADD CONSTRAINT `customer_feedback_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `customer_feedback_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_feedback_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_notes`
--
ALTER TABLE `customer_notes`
  ADD CONSTRAINT `customer_notes_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `customer_notes_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `departments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `discounts`
--
ALTER TABLE `discounts`
  ADD CONSTRAINT `discounts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `discounts_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `product_plans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `discounts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employee_profiles`
--
ALTER TABLE `employee_profiles`
  ADD CONSTRAINT `employee_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `financial_categories`
--
ALTER TABLE `financial_categories`
  ADD CONSTRAINT `financial_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `financial_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `financial_transactions`
--
ALTER TABLE `financial_transactions`
  ADD CONSTRAINT `financial_transactions_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `financial_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `financial_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_assignments`
--
ALTER TABLE `job_assignments`
  ADD CONSTRAINT `job_assignments_job_description_id_foreign` FOREIGN KEY (`job_description_id`) REFERENCES `job_descriptions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_assignments_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `job_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_descriptions`
--
ALTER TABLE `job_descriptions`
  ADD CONSTRAINT `job_descriptions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_descriptions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leads`
--
ALTER TABLE `leads`
  ADD CONSTRAINT `leads_converted_customer_id_foreign` FOREIGN KEY (`converted_customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `leads_marketer_user_id_foreign` FOREIGN KEY (`marketer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `leads_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leads_source_id_foreign` FOREIGN KEY (`source_id`) REFERENCES `lead_sources` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `leads_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `lead_statuses` (`id`);

--
-- Constraints for table `lead_histories`
--
ALTER TABLE `lead_histories`
  ADD CONSTRAINT `lead_histories_from_status_id_foreign` FOREIGN KEY (`from_status_id`) REFERENCES `lead_statuses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lead_histories_lead_id_foreign` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lead_histories_to_status_id_foreign` FOREIGN KEY (`to_status_id`) REFERENCES `lead_statuses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lead_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `marketers`
--
ALTER TABLE `marketers`
  ADD CONSTRAINT `marketers_parent_marketer_id_foreign` FOREIGN KEY (`parent_marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `marketers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `orders_marketer_user_id_foreign` FOREIGN KEY (`marketer_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `order_status_histories`
--
ALTER TABLE `order_status_histories`
  ADD CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_installments`
--
ALTER TABLE `payment_installments`
  ADD CONSTRAINT `payment_installments_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD CONSTRAINT `product_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_features`
--
ALTER TABLE `product_features`
  ADD CONSTRAINT `product_features_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_plans`
--
ALTER TABLE `product_plans`
  ADD CONSTRAINT `product_plans_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_prices`
--
ALTER TABLE `product_prices`
  ADD CONSTRAINT `product_prices_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_prices_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `product_plans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_prices_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `projects_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `project_costs`
--
ALTER TABLE `project_costs`
  ADD CONSTRAINT `project_costs_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `project_costs_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `financial_categories` (`id`),
  ADD CONSTRAINT `project_costs_contract_id_foreign` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `project_costs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `project_costs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `project_costs_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `project_members`
--
ALTER TABLE `project_members`
  ADD CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `quotations`
--
ALTER TABLE `quotations`
  ADD CONSTRAINT `quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referral_visits`
--
ALTER TABLE `referral_visits`
  ADD CONSTRAINT `referral_visits_marketer_id_foreign` FOREIGN KEY (`marketer_id`) REFERENCES `marketers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reminders`
--
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requirements`
--
ALTER TABLE `requirements`
  ADD CONSTRAINT `requirements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `requirements_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `requirements_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `requirement_histories`
--
ALTER TABLE `requirement_histories`
  ADD CONSTRAINT `requirement_histories_requirement_id_foreign` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requirement_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `role_user`
--
ALTER TABLE `role_user`
  ADD CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sla_rules`
--
ALTER TABLE `sla_rules`
  ADD CONSTRAINT `sla_rules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `ticket_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_creator_id_foreign` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `tasks_parent_task_id_foreign` FOREIGN KEY (`parent_task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_requirement_id_foreign` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD CONSTRAINT `task_comments_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `ticket_categories` (`id`),
  ADD CONSTRAINT `tickets_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `tickets_opener_id_foreign` FOREIGN KEY (`opener_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `ticket_assignments`
--
ALTER TABLE `ticket_assignments`
  ADD CONSTRAINT `ticket_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ticket_assignments_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `ticket_assignments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD CONSTRAINT `ticket_categories_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_messages`
--
ALTER TABLE `ticket_messages`
  ADD CONSTRAINT `ticket_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `ticket_messages_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_status_histories`
--
ALTER TABLE `ticket_status_histories`
  ADD CONSTRAINT `ticket_status_histories_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `wallets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `wallet_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `wallet_transactions_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD CONSTRAINT `withdrawal_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `withdrawal_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `withdrawal_requests_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
