<?php
declare(strict_types=1);

/**
 * SkyLark Host 1.1.0 — offline test suite (SQLite in-memory/temp + demo BT node).
 * Usage: php -c .dev/php.ini tests/run.php   (or php tests/run.php when extensions are enabled)
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\App;
use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Env;
use App\Core\Settings;
use App\Core\Validator;
use App\Models\Plan;
use App\Models\Server;
use App\Services\HostingService;
use App\Services\ServiceException;
use App\Services\ServiceMonitor;
use App\Services\UpdateChecker;
use App\Services\UsageMonitor;

$failures = [];
$passed = 0;

function check(bool $condition, string $label): void
{
    global $failures, $passed;
    if ($condition) {
        $passed++;
        return;
    }
    $failures[] = $label;
    echo "FAIL: {$label}\n";
}

function expectThrows(callable $fn, string $label): void
{
    try {
        $fn();
        check(false, $label . ' (no exception)');
    } catch (Throwable) {
        check(true, $label);
    }
}

// ---------- 隔离环境：临时 SQLite 数据库 ----------
$tmpDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'skylark_test_' . getmypid() . '.sqlite';
@unlink($tmpDb);
Env::set([
    'APP_KEY' => 'base64:' . base64_encode(str_repeat('k', 32)),
    'APP_DEBUG' => 'false',
]);
Database::connect(['driver' => 'sqlite', 'database' => $tmpDb]);
Settings::flush();

$schema = (string) file_get_contents(dirname(__DIR__) . '/database/schema.sqlite.sql');
foreach (preg_split('/;[\r\n]+/', $schema) as $statement) {
    $statement = trim($statement);
    $statement = preg_replace('/^--[^\r\n]*[\r\n]+/m', '', $statement);
    $statement = trim((string) $statement);
    if ($statement === '' || str_starts_with(strtoupper($statement), 'PRAGMA')) {
        continue;
    }
    Database::run($statement);
}

$tables = ['sky_settings', 'sky_admins', 'sky_clients', 'sky_servers', 'sky_plans', 'sky_hostings', 'sky_domains', 'sky_usage_snapshots', 'sky_audit_logs', 'sky_api_logs', 'sky_login_attempts', 'sky_jobs', 'sky_service_checks'];
foreach ($tables as $table) {
    check(Database::tableExists($table), 'table exists: ' . $table);
}

// ---------- 元信息 / 品牌 ----------
check(App::VERSION === '1.2.0', 'version is 1.2.0');
check(App::EDITION === 'Community Edition', 'edition metadata');
check(App::RELEASE_DATE === '2027-01-01', 'release date metadata');
check(App::TEAM === 'Xiaobocm', 'team metadata');
check(str_contains(App::REPOSITORY, 'github.com/xiaobocm/skylark-host'), 'repository metadata');
check(Settings::get('app_version') === '1.2.0', 'schema app_version seeded');
check(stripos((string) Settings::get('site_name'), 'SkyLark') !== false, 'default site_name uses SkyLark');
check(Settings::get('default_ui') === 'md3', 'default UI setting seeded');
check(Settings::get('default_accent') === '#6750A4', 'default accent setting seeded');
check(Settings::get('public_status_enabled') === '1', 'public status setting seeded');
$legacyBrand = 'Sky' . 'line';
$legacyHits = [];
$rootDir = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS),
    static function (SplFileInfo $file) use ($rootDir): bool {
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($rootDir) + 1));
        foreach (['.git/', '.dev/', 'storage/shots/', 'tests/', 'storage/logs/', 'storage/cache/', 'storage/sessions/'] as $skip) {
            if (str_starts_with($rel, $skip)) {
                return false;
            }
        }
        return $file->isDir() || in_array(strtolower($file->getExtension()), ['php', 'md', 'sql', 'js', 'css', 'html', 'svg', 'txt', 'example', 'htaccess'], true) || in_array($file->getFilename(), ['VERSION', '.htaccess', '.env.example', '.env.mysql.example'], true);
    }
));
foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $content = (string) file_get_contents($file->getPathname());
    if (stripos($content, $legacyBrand) !== false) {
        $legacyHits[] = substr($file->getPathname(), strlen($rootDir) + 1);
    }
}
check($legacyHits === [], 'no legacy brand left in project files' . ($legacyHits ? ': ' . implode(', ', $legacyHits) : ''));

// ---------- 迁移 ----------
Settings::setMany(['site_name' => 'Sky' . 'line 云主机', 'app_version' => '1.0.0', 'version' => '1.0.0']);
App::migrate();
check(str_contains((string) Settings::get('site_name'), 'SkyLark'), 'migration renames legacy brand');
check(Settings::get('app_version') === '1.2.0', 'migration updates app_version');
check(Database::tableExists('sky_service_checks'), 'migration keeps service check table');

// ---------- Crypto ----------
$enc = Crypto::encrypt('secret-password-123');
check(is_string($enc) && str_starts_with($enc, 'v1:'), 'crypto produces v1 payload');
check(Crypto::decrypt($enc) === 'secret-password-123', 'crypto roundtrip');
check(Crypto::decrypt('v1:invalid') === '', 'crypto rejects tampered payload');

// ---------- Validator ----------
$errors = Validator::validate(
    ['username' => 'a', 'port' => '99999', 'email' => 'bad', 'php_version' => '8.2'],
    ['username' => 'required|min:3', 'email' => 'email', 'php_version' => 'regex:/^[0-9]{1,2}\.[0-9]{1,2}$/']
);
check(isset($errors['username']), 'validator min');
check(isset($errors['email']), 'validator email');
check(!isset($errors['php_version']), 'validator regex ok');
check((bool) preg_match('/^[a-z0-9][a-z0-9._-]{2,127}$/', 'testuser'), 'username pattern sanity');

// ---------- 认证与限流 ----------
Database::insert('sky_admins', [
    'username' => 'admin', 'password_hash' => password_hash('Admin@12345', PASSWORD_DEFAULT),
    'name' => 'Admin', 'email' => 'a@example.com', 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
]);
Database::insert('sky_clients', [
    'username' => 'client1', 'password_hash' => password_hash('Client@123', PASSWORD_DEFAULT),
    'name' => 'C1', 'email' => '', 'phone' => '', 'status' => 1, 'note' => '', 'created_at' => now(), 'updated_at' => now(),
]);
$ok = Auth::attemptAdmin('admin', 'Admin@12345');
check($ok === true && (int) ($_SESSION['admin_id'] ?? 0) > 0, 'admin login works');
Auth::logoutAdmin();
check(Auth::attemptAdmin('admin', 'wrong-pass') !== true, 'admin wrong password rejected');
for ($i = 0; $i < 8; $i++) {
    Auth::attemptAdmin('ghost', 'wrong-pass');
}
check(Auth::tooManyAttempts('admin', 'ghost'), 'login rate limit per username+ip');
for ($i = 0; $i < 31; $i++) {
    Auth::attemptClient('user' . $i, 'wrong-pass');
}
check(Auth::tooManyAttempts('client', 'another-user'), 'login rate limit per ip guard');

// ---------- 模型 / 计划 ----------
$planId = Plan::create([
    'name' => 'Starter', 'server_id' => null, 'web_mb' => 1024, 'db_mb' => 256, 'traffic_gb' => 50,
    'domain_limit' => 5, 'php_version' => '8.2', 'price' => 9.9, 'cycle' => 'month',
    'description' => 'demo', 'features' => '', 'status' => 1, 'sort' => 0,
]);
check(Plan::find($planId)['name'] === 'Starter', 'plan created');
Plan::update($planId, ['name' => 'Starter Plus']);
check(Plan::find($planId)['name'] === 'Starter Plus', 'plan updated');

// ---------- 演示节点 + 主机全生命周期 ----------
$serverId = Server::create([
    'name' => 'Demo Node', 'code' => 'demo-01', 'host' => 'demo.local', 'port' => 8888,
    'api_key' => 'demo-key', 'secure' => 0, 'os_type' => 'linux', 'site_root' => '/www/wwwroot',
    'default_php' => '8.2', 'ftp_host' => '', 'domain_suffix' => 'demo.test',
    'call_key' => md5('secret'), 'call_secret' => 'secret', 'status' => 'active', 'remark' => '',
    'last_check_ok' => 0, 'last_check_msg' => '',
]);
$server = Server::find($serverId);
check(Server::baseUrl($server) === 'http://demo.local:8888', 'server base url');

$created = HostingService::create([
    'server_id' => $serverId,
    'username' => 'testuser',
    'password' => 'Secret123',
    'web_mb' => 512,
    'db_mb' => 128,
    'traffic_gb' => 10,
    'domain_limit' => 3,
    'php_version' => '8.2',
    'expiry_date' => date('Y-m-d', strtotime('+30 days')),
    'primary_domain' => 'test.example.com',
    'client_name' => 'Test User',
    'client_email' => 'test@example.com',
]);
$hosting = Database::first('SELECT * FROM `sky_hostings` WHERE `id` = ?', [$created['hosting_id']]);
check($hosting !== null && $hosting['status'] === 'active', 'hosting created active');
check($hosting['site_name'] === 'test.example.com', 'site name uses primary domain');
check($hosting['primary_domain'] === 'test.example.com', 'primary domain stored');
check(Crypto::decrypt($hosting['password_enc']) === 'Secret123', 'hosting password encrypted/decryptable');
check(Database::value('SELECT COUNT(*) FROM `sky_domains` WHERE `hosting_id` = ?', [$created['hosting_id']]) == 1, 'domain row created');
check(Database::value('SELECT COUNT(*) FROM `sky_audit_logs` WHERE action = ?', ['hosting.create']) >= 1, 'audit log created');
check(Database::value('SELECT COUNT(*) FROM `sky_clients` WHERE id = ?', [$created['client_id']]) == 1, 'client auto created');

expectThrows(fn () => HostingService::create([
    'server_id' => $serverId, 'username' => 'testuser', 'password' => 'Secret123', 'primary_domain' => 'test2.example.com',
]), 'duplicate hosting username rejected');
expectThrows(fn () => HostingService::create([
    'server_id' => $serverId, 'username' => 'bad user', 'password' => 'Secret123',
]), 'invalid username rejected');
expectThrows(fn () => HostingService::create([
    'server_id' => $serverId, 'username' => 'shortpw', 'password' => '123',
]), 'short password rejected');
expectThrows(fn () => HostingService::create([
    'server_id' => $serverId, 'username' => 'badphp', 'password' => 'Secret123', 'php_version' => '8.2; rm -rf /',
]), 'invalid php version rejected');

HostingService::suspend($hosting, 'manual');
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'manual', 'hosting suspended');
HostingService::unsuspend($hosting);
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'active', 'hosting unsuspended');

HostingService::updateQuotas($hosting, ['web_mb' => 2048, 'php_version' => '8.3', 'expiry_date' => date('Y-m-d', strtotime('+60 days'))]);
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check((int) $hosting['web_mb'] === 2048 && $hosting['php_version'] === '8.3', 'quotas and php updated');
expectThrows(fn () => HostingService::updateQuotas($hosting, ['php_version' => 'bad;version']), 'invalid php version rejected on update');

HostingService::resetPassword($hosting, 'NewPass456', true);
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check(Crypto::decrypt($hosting['password_enc']) === 'NewPass456', 'password reset stored encrypted');
$clientRow = Database::first('SELECT * FROM `sky_clients` WHERE `id` = ?', [$hosting['client_id']]);
check(password_verify('NewPass456', $clientRow['password_hash']), 'sync client password on reset');

// ---------- 监控任务 ----------
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
\App\Models\Hosting::update((int) $hosting['id'], ['web_mb' => 1]);
$result = UsageMonitor::run('usage_web');
check(!empty($result['ok']), 'usage_web runs');
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'quota', 'quota overflow auto suspends');
\App\Models\Hosting::update((int) $hosting['id'], ['web_mb' => 100000]);
HostingService::updateQuotas(\App\Models\Hosting::find((int) $hosting['id']), ['web_mb' => 100000]);
$result = UsageMonitor::run('usage_web');
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'active', 'quota recovery auto resumes');
check(Database::value('SELECT COUNT(*) FROM `sky_usage_snapshots` WHERE hosting_id = ?', [$hosting['id']]) >= 1, 'usage snapshot written');

Database::update('sky_hostings', ['expiry_date' => date('Y-m-d', strtotime('-1 day')), 'status' => 'active'], '`id` = ?', [$hosting['id']]);
UsageMonitor::run('expiry_check');
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'expiry', 'expired hosting suspended');
HostingService::renew($hosting, date('Y-m-d', strtotime('+10 days')));
$hosting = \App\Models\Hosting::find((int) $hosting['id']);
check($hosting['status'] === 'active', 'renew auto resumes expired hosting');
$result = UsageMonitor::run('usage_traffic');
check(!empty($result['ok']), 'usage_traffic runs');
$result = UsageMonitor::run('traffic_reset');
check(!empty($result['ok']), 'traffic_reset runs');

// ---------- 服务可用检测 ----------
Settings::set('usage_last_run_at', now());
$svc = ServiceMonitor::run();
check(!empty($svc['ok']), 'service check succeeds for internal services + demo node');
check(($svc['total'] ?? 0) === 4 && ($svc['failed'] ?? -1) === 0, 'service check covers 3 internal + 1 node');
$state = ServiceMonitor::latestState();
check($state['overall'] === 'operational', 'latest service state operational');
check($state['counts']['up'] === 4 && $state['counts']['down'] === 0, 'service counts correct');
$dbSvc = null;
foreach ($state['services'] as $item) {
    if ($item['service'] === 'panel.database') {
        $dbSvc = $item;
    }
}
check($dbSvc !== null && $dbSvc['uptime_24h']['percent'] === 100.0, 'service uptime percent computed');
check($dbSvc !== null && count($dbSvc['series']) === 24, 'service 24h series has 24 buckets');
$pub = ServiceMonitor::publicSummary();
check(($pub['overall'] ?? '') === 'operational', 'public status summary operational');
check(!array_key_exists('message', $pub['services'][0]), 'public summary hides raw messages');
check(ServiceMonitor::publicEnabled() === true, 'public status enabled by default');
Database::insert('sky_service_checks', [
    'service' => 'panel.storage', 'label' => 'Storage', 'ok' => 0, 'latency_ms' => 0,
    'message' => 'simulated failure', 'checked_at' => now(),
]);
$degraded = ServiceMonitor::latestState();
check($degraded['overall'] === 'degraded' && $degraded['counts']['down'] === 1, 'service degradation detected');
check(count(ServiceMonitor::incidents(20, 7)) >= 1, 'service incidents recorded');
check(ServiceMonitor::uptime('panel.storage', 24)['total'] >= 2, 'uptime aggregates checks');
ServiceMonitor::run();
check(ServiceMonitor::latestState()['overall'] === 'operational', 'service check recovers state');

// ---------- 更新检查解析 ----------
check(UpdateChecker::parseVersion("1.2.3\n") === '1.2.3', 'parse version plain');
check(UpdateChecker::parseVersion('v2.0.10') === '2.0.10', 'parse version v-prefix');
check(UpdateChecker::parseVersion('no version') === null, 'parse invalid version null');
$cachedJson = json_encode(['ok' => true, 'checked_at' => now(), 'latest' => '1.2.0', 'has_update' => true]);
Settings::set('update_last_check', (string) $cachedJson);
$cached = UpdateChecker::cached();
check($cached !== null && $cached['latest'] === '1.2.0' && $cached['cached'] === true, 'update cache read');

// ---------- 删除主机 ----------
HostingService::terminate($hosting);
check(\App\Models\Hosting::find((int) $hosting['id']) === null, 'hosting terminated');
check(Database::value('SELECT COUNT(*) FROM `sky_domains` WHERE `hosting_id` = ?', [$hosting['id']]) == 0, 'domains cleaned up');

// ---------- 测试收尾 ----------
@unlink($tmpDb);
@unlink($tmpDb . '-wal');
@unlink($tmpDb . '-shm');

echo "\nPassed: {$passed}\nFailed: " . count($failures) . "\n";
if ($failures !== []) {
    exit(1);
}
echo "ALL TESTS PASSED\n";
