-- SkyLark Host 数据库结构（MySQL 5.7+ / 8.0）
-- 所有表使用 sky_ 前缀，字符集 utf8mb4

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `sky_settings` (
  `skey` varchar(64) NOT NULL,
  `svalue` mediumtext NOT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_admins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(64) NOT NULL DEFAULT '',
  `email` varchar(128) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_clients` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(128) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(64) NOT NULL DEFAULT '',
  `email` varchar(128) NOT NULL DEFAULT '',
  `phone` varchar(32) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT 1,
  `note` varchar(255) NOT NULL DEFAULT '',
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_client_username` (`username`),
  KEY `idx_client_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_servers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `code` varchar(32) NOT NULL,
  `host` varchar(191) NOT NULL,
  `port` smallint unsigned NOT NULL DEFAULT 8888,
  `api_key` varchar(191) NOT NULL,
  `secure` tinyint NOT NULL DEFAULT 0,
  `os_type` varchar(16) NOT NULL DEFAULT 'linux',
  `site_root` varchar(191) NOT NULL DEFAULT '/www/wwwroot',
  `default_php` varchar(16) NOT NULL DEFAULT '8.2',
  `ftp_host` varchar(191) NOT NULL DEFAULT '',
  `domain_suffix` varchar(191) NOT NULL DEFAULT '',
  `call_key` varchar(64) NOT NULL,
  `call_secret` varchar(64) NOT NULL DEFAULT '',
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `remark` varchar(255) NOT NULL DEFAULT '',
  `last_check_at` datetime DEFAULT NULL,
  `last_check_ok` tinyint NOT NULL DEFAULT 0,
  `last_check_msg` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_server_code` (`code`),
  KEY `idx_server_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_plans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `server_id` int unsigned DEFAULT NULL,
  `web_mb` int NOT NULL DEFAULT 1024,
  `db_mb` int NOT NULL DEFAULT 256,
  `traffic_gb` int NOT NULL DEFAULT 50,
  `domain_limit` int NOT NULL DEFAULT 5,
  `php_version` varchar(16) NOT NULL DEFAULT '',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cycle` varchar(16) NOT NULL DEFAULT 'month',
  `description` varchar(255) NOT NULL DEFAULT '',
  `features` text,
  `status` tinyint NOT NULL DEFAULT 1,
  `sort` int NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_plan_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_hostings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `client_id` int unsigned NOT NULL,
  `server_id` int unsigned NOT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `username` varchar(128) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `password_enc` text,
  `db_password_enc` text,
  `site_name` varchar(64) NOT NULL,
  `bt_site_id` varchar(64) NOT NULL DEFAULT '',
  `ftp_id` varchar(64) NOT NULL DEFAULT '',
  `ftp_user` varchar(64) NOT NULL DEFAULT '',
  `db_id` varchar(64) NOT NULL DEFAULT '',
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `db_user` varchar(64) NOT NULL DEFAULT '',
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `suspend_reason` varchar(16) DEFAULT NULL,
  `is_cdn` tinyint NOT NULL DEFAULT 0,
  `expiry_date` date DEFAULT NULL,
  `web_mb` int NOT NULL DEFAULT 1024,
  `db_mb` int NOT NULL DEFAULT 256,
  `traffic_gb` int NOT NULL DEFAULT 50,
  `domain_limit` int NOT NULL DEFAULT 5,
  `php_version` varchar(16) NOT NULL DEFAULT '8.2',
  `primary_domain` varchar(191) NOT NULL DEFAULT '',
  `web_used` decimal(12,2) NOT NULL DEFAULT 0,
  `db_used` decimal(12,2) NOT NULL DEFAULT 0,
  `traffic_used` decimal(12,2) NOT NULL DEFAULT 0,
  `traffic_period` varchar(7) DEFAULT NULL,
  `traffic_marker` text,
  `remark` varchar(255) NOT NULL DEFAULT '',
  `external_ref` varchar(64) NOT NULL DEFAULT '',
  `last_synced_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_hosting_username` (`username`),
  UNIQUE KEY `uk_hosting_site` (`site_name`),
  KEY `idx_hosting_client` (`client_id`),
  KEY `idx_hosting_server` (`server_id`),
  KEY `idx_hosting_status` (`status`),
  KEY `idx_hosting_expiry` (`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_domains` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `hosting_id` int unsigned NOT NULL,
  `domain` varchar(191) NOT NULL,
  `is_primary` tinyint NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_domain` (`domain`),
  KEY `idx_domain_hosting` (`hosting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_usage_snapshots` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `hosting_id` int unsigned NOT NULL,
  `web_mb` decimal(12,2) NOT NULL DEFAULT 0,
  `db_mb` decimal(12,2) NOT NULL DEFAULT 0,
  `traffic_mb` decimal(12,2) NOT NULL DEFAULT 0,
  `recorded_at` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usage_day` (`hosting_id`, `recorded_at`),
  KEY `idx_usage_date` (`recorded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_audit_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `actor_type` varchar(16) NOT NULL DEFAULT 'system',
  `actor` varchar(64) NOT NULL DEFAULT '',
  `action` varchar(64) NOT NULL,
  `target` varchar(128) DEFAULT NULL,
  `summary` varchar(255) NOT NULL DEFAULT '',
  `detail` text,
  `ip` varchar(64) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created` (`created_at`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_api_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `server_code` varchar(32) NOT NULL DEFAULT '',
  `action` varchar(32) NOT NULL DEFAULT '',
  `username` varchar(128) NOT NULL DEFAULT '',
  `request` text,
  `code` int NOT NULL DEFAULT 0,
  `message` varchar(255) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_api_created` (`created_at`),
  KEY `idx_api_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_login_attempts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `guard` varchar(16) NOT NULL DEFAULT 'admin',
  `username` varchar(128) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `success` tinyint NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_lookup` (`guard`, `username`, `ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_service_checks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `service` varchar(64) NOT NULL,
  `label` varchar(128) NOT NULL DEFAULT '',
  `ok` tinyint NOT NULL DEFAULT 0,
  `latency_ms` int NOT NULL DEFAULT 0,
  `message` varchar(255) NOT NULL DEFAULT '',
  `checked_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_service_time` (`service`, `checked_at`),
  KEY `idx_service_checked` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `last_run_at` datetime DEFAULT NULL,
  `last_status` varchar(16) NOT NULL DEFAULT '',
  `last_message` text,
  `run_count` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_job_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sky_settings` (`skey`, `svalue`) VALUES
('site_name', '霄鸾 SkyLark 云主机'),
('site_tagline', '基于宝塔面板的现代化虚拟主机管理平台 · 社区版永久免费'),
('footer_text', 'SkyLark Host · 让每一台服务器都值得被认真托管'),
('site_url', ''),
('support_contact', ''),
('panel_announcement', ''),
('api_enabled', '0'),
('api_key', ''),
('api_ip_whitelist', ''),
('cron_token', ''),
('expiry_notice_days', '7'),
('default_php', '8.2'),
('php_versions', '7.4,8.0,8.1,8.2,8.3,8.4'),
('login_captcha', '0'),
('default_theme', 'light'),
('provisioning_domain_suffix', ''),
('usage_last_run_at', ''),
('default_ui', 'md3'),
('default_accent', '#6750A4'),
('public_status_enabled', '1'),
('alert_webhook_enabled', '0'),
('alert_webhook_url', ''),
('service_last_check_at', ''),
('service_last_alert_sig', ''),
('edition', 'community'),
('app_version', '1.2.0'),
('version', '1.2.0')
ON DUPLICATE KEY UPDATE `svalue` = VALUES(`svalue`);

INSERT INTO `sky_jobs` (`name`, `last_status`, `run_count`) VALUES
('usage_web', '', 0),
('usage_db', '', 0),
('usage_traffic', '', 0),
('traffic_reset', '', 0),
('expiry_check', '', 0),
('service_check', '', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
