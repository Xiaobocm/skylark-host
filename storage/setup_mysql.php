<?php
// MySQL 全链路验证：建库 → 模拟安装 → 全部表存在性检查
require __DIR__ . '/../app/bootstrap.php';

$pdo = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
echo 'server: ', $pdo->query('SELECT VERSION()')->fetchColumn(), PHP_EOL;

$pdo->exec('DROP DATABASE IF EXISTS skyline_host');
$pdo->exec('CREATE DATABASE skyline_host DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
echo 'database created', PHP_EOL;

\App\Core\Database::connect([
    'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307,
    'database' => 'skyline_host', 'username' => 'root', 'password' => '',
]);

$sql = file_get_contents(BASE_PATH . '/database/schema.mysql.sql');
$lines = [];
foreach (explode("\n", $sql) as $line) {
    if (!str_starts_with(ltrim($line), '--')) $lines[] = $line;
}
$n = 0;
foreach (array_filter(array_map('trim', explode(';', implode("\n", $lines)))) as $statement) {
    if ($statement !== '') { \App\Core\Database::run($statement); $n++; }
}
echo "schema statements executed: $n", PHP_EOL;

$tables = ['sky_settings','sky_admins','sky_clients','sky_servers','sky_plans','sky_hostings','sky_domains','sky_usage_snapshots','sky_audit_logs','sky_api_logs','sky_login_attempts','sky_jobs'];
foreach ($tables as $t) {
    $ok = \App\Core\Database::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='skyline_host' AND table_name='$t'");
    echo str_pad($t, 24), $ok ? 'OK' : 'MISSING!', PHP_EOL;
}
// 验证种子数据
echo 'settings rows: ', \App\Core\Database::value('SELECT COUNT(*) FROM sky_settings'), PHP_EOL;
echo 'jobs rows: ', \App\Core\Database::value('SELECT COUNT(*) FROM sky_jobs'), PHP_EOL;
echo 'INSERT ON DUPLICATE test: ';
\App\Core\Database::run("INSERT INTO `sky_settings` (`skey`,`svalue`) VALUES ('site_name','霄鸾测试') ON DUPLICATE KEY UPDATE `svalue`=VALUES(`svalue`)");
echo \App\Core\Database::value("SELECT svalue FROM sky_settings WHERE skey='site_name'"), PHP_EOL;
echo 'utf8 valid: ', mb_check_encoding(\App\Core\Database::value("SELECT svalue FROM sky_settings WHERE skey='site_name'"), 'UTF-8') ? 'yes' : 'NO', PHP_EOL;
