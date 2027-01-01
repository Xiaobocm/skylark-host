-- SkyLark Host 数据库结构（SQLite，用于本地体验 / 小型部署）
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS `sky_settings` (
  `skey` TEXT PRIMARY KEY,
  `svalue` TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS `sky_admins` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` TEXT NOT NULL UNIQUE,
  `password_hash` TEXT NOT NULL,
  `name` TEXT NOT NULL DEFAULT '',
  `email` TEXT NOT NULL DEFAULT '',
  `status` INTEGER NOT NULL DEFAULT 1,
  `last_login_at` TEXT,
  `last_login_ip` TEXT,
  `created_at` TEXT NOT NULL,
  `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_clients` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` TEXT NOT NULL UNIQUE,
  `password_hash` TEXT NOT NULL,
  `name` TEXT NOT NULL DEFAULT '',
  `email` TEXT NOT NULL DEFAULT '',
  `phone` TEXT NOT NULL DEFAULT '',
  `status` INTEGER NOT NULL DEFAULT 1,
  `note` TEXT NOT NULL DEFAULT '',
  `last_login_at` TEXT,
  `last_login_ip` TEXT,
  `created_at` TEXT NOT NULL,
  `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_servers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `code` TEXT NOT NULL UNIQUE,
  `host` TEXT NOT NULL,
  `port` INTEGER NOT NULL DEFAULT 8888,
  `api_key` TEXT NOT NULL,
  `secure` INTEGER NOT NULL DEFAULT 0,
  `os_type` TEXT NOT NULL DEFAULT 'linux',
  `site_root` TEXT NOT NULL DEFAULT '/www/wwwroot',
  `default_php` TEXT NOT NULL DEFAULT '8.2',
  `ftp_host` TEXT NOT NULL DEFAULT '',
  `domain_suffix` TEXT NOT NULL DEFAULT '',
  `call_key` TEXT NOT NULL,
  `call_secret` TEXT NOT NULL DEFAULT '',
  `status` TEXT NOT NULL DEFAULT 'active',
  `remark` TEXT NOT NULL DEFAULT '',
  `last_check_at` TEXT,
  `last_check_ok` INTEGER NOT NULL DEFAULT 0,
  `last_check_msg` TEXT NOT NULL DEFAULT '',
  `created_at` TEXT NOT NULL,
  `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_plans` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `server_id` INTEGER,
  `web_mb` INTEGER NOT NULL DEFAULT 1024,
  `db_mb` INTEGER NOT NULL DEFAULT 256,
  `traffic_gb` INTEGER NOT NULL DEFAULT 50,
  `domain_limit` INTEGER NOT NULL DEFAULT 5,
  `php_version` TEXT NOT NULL DEFAULT '',
  `price` REAL NOT NULL DEFAULT 0,
  `cycle` TEXT NOT NULL DEFAULT 'month',
  `description` TEXT NOT NULL DEFAULT '',
  `features` TEXT,
  `status` INTEGER NOT NULL DEFAULT 1,
  `sort` INTEGER NOT NULL DEFAULT 0,
  `created_at` TEXT NOT NULL,
  `updated_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_hostings` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `client_id` INTEGER NOT NULL,
  `server_id` INTEGER NOT NULL,
  `plan_id` INTEGER,
  `username` TEXT NOT NULL UNIQUE,
  `password_hash` TEXT NOT NULL,
  `password_enc` TEXT,
  `db_password_enc` TEXT,
  `site_name` TEXT NOT NULL UNIQUE,
  `bt_site_id` TEXT NOT NULL DEFAULT '',
  `ftp_id` TEXT NOT NULL DEFAULT '',
  `ftp_user` TEXT NOT NULL DEFAULT '',
  `db_id` TEXT NOT NULL DEFAULT '',
  `db_name` TEXT NOT NULL DEFAULT '',
  `db_user` TEXT NOT NULL DEFAULT '',
  `status` TEXT NOT NULL DEFAULT 'active',
  `suspend_reason` TEXT,
  `is_cdn` INTEGER NOT NULL DEFAULT 0,
  `expiry_date` TEXT,
  `web_mb` INTEGER NOT NULL DEFAULT 1024,
  `db_mb` INTEGER NOT NULL DEFAULT 256,
  `traffic_gb` INTEGER NOT NULL DEFAULT 50,
  `domain_limit` INTEGER NOT NULL DEFAULT 5,
  `php_version` TEXT NOT NULL DEFAULT '8.2',
  `primary_domain` TEXT NOT NULL DEFAULT '',
  `web_used` REAL NOT NULL DEFAULT 0,
  `db_used` REAL NOT NULL DEFAULT 0,
  `traffic_used` REAL NOT NULL DEFAULT 0,
  `traffic_period` TEXT,
  `traffic_marker` TEXT,
  `remark` TEXT NOT NULL DEFAULT '',
  `external_ref` TEXT NOT NULL DEFAULT '',
  `last_synced_at` TEXT,
  `created_at` TEXT NOT NULL,
  `updated_at` TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_hosting_client ON sky_hostings (client_id);
CREATE INDEX IF NOT EXISTS idx_hosting_server ON sky_hostings (server_id);
CREATE INDEX IF NOT EXISTS idx_hosting_status ON sky_hostings (status);
CREATE INDEX IF NOT EXISTS idx_hosting_expiry ON sky_hostings (expiry_date);

CREATE TABLE IF NOT EXISTS `sky_domains` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `hosting_id` INTEGER NOT NULL,
  `domain` TEXT NOT NULL UNIQUE,
  `is_primary` INTEGER NOT NULL DEFAULT 0,
  `created_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_usage_snapshots` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `hosting_id` INTEGER NOT NULL,
  `web_mb` REAL NOT NULL DEFAULT 0,
  `db_mb` REAL NOT NULL DEFAULT 0,
  `traffic_mb` REAL NOT NULL DEFAULT 0,
  `recorded_at` TEXT NOT NULL,
  UNIQUE (`hosting_id`, `recorded_at`)
);

CREATE TABLE IF NOT EXISTS `sky_audit_logs` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `actor_type` TEXT NOT NULL DEFAULT 'system',
  `actor` TEXT NOT NULL DEFAULT '',
  `action` TEXT NOT NULL,
  `target` TEXT,
  `summary` TEXT NOT NULL DEFAULT '',
  `detail` TEXT,
  `ip` TEXT NOT NULL DEFAULT '',
  `created_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_api_logs` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `server_code` TEXT NOT NULL DEFAULT '',
  `action` TEXT NOT NULL DEFAULT '',
  `username` TEXT NOT NULL DEFAULT '',
  `request` TEXT,
  `code` INTEGER NOT NULL DEFAULT 0,
  `message` TEXT NOT NULL DEFAULT '',
  `ip` TEXT NOT NULL DEFAULT '',
  `created_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_login_attempts` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `guard` TEXT NOT NULL DEFAULT 'admin',
  `username` TEXT NOT NULL DEFAULT '',
  `ip` TEXT NOT NULL DEFAULT '',
  `success` INTEGER NOT NULL DEFAULT 0,
  `created_at` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `sky_service_checks` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `service` TEXT NOT NULL,
  `label` TEXT NOT NULL DEFAULT '',
  `ok` INTEGER NOT NULL DEFAULT 0,
  `latency_ms` INTEGER NOT NULL DEFAULT 0,
  `message` TEXT NOT NULL DEFAULT '',
  `checked_at` TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS `idx_service_time` ON `sky_service_checks` (`service`, `checked_at`);
CREATE INDEX IF NOT EXISTS `idx_service_checked` ON `sky_service_checks` (`checked_at`);

CREATE TABLE IF NOT EXISTS `sky_jobs` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL UNIQUE,
  `last_run_at` TEXT,
  `last_status` TEXT NOT NULL DEFAULT '',
  `last_message` TEXT,
  `run_count` INTEGER NOT NULL DEFAULT 0
);

INSERT OR IGNORE INTO `sky_settings` (`skey`, `svalue`) VALUES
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
('version', '1.2.0');

INSERT OR IGNORE INTO `sky_jobs` (`name`, `last_status`, `run_count`) VALUES
('usage_web', '', 0),
('usage_db', '', 0),
('usage_traffic', '', 0),
('traffic_reset', '', 0),
('expiry_check', '', 0),
('service_check', '', 0);
