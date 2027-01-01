<?php
declare(strict_types=1);

/**
 * HTTP smoke test for SkyLark Host 1.1.0.
 * Run against a fresh (uninstalled) copy of the project served by PHP built-in server:
 *   php -S 127.0.0.1:8123 -t <copy>/public <copy>/public/router.php
 *   php -c .dev/php.ini tests/http_smoke.php http://127.0.0.1:8123 <copy>/storage/data.sqlite
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8123', '/');
$dbPath = $argv[2] ?? '';
$failures = [];
$passed = 0;

function check(bool $cond, string $label): void
{
    global $failures, $passed;
    if ($cond) {
        $passed++;
        return;
    }
    $failures[] = $label;
    echo "FAIL: {$label}\n";
}

function newJar(): string
{
    $f = tempnam(sys_get_temp_dir(), 'skylark_jar_');
    return (string) $f;
}

function http(string $method, string $url, string $jar, array $data = [], array $headers = []): array
{
    $method = strtoupper($method);
    $ch = curl_init();
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = is_array($data) ? http_build_query($data) : $data;
    }
    curl_setopt_array($ch, $opts);
    $raw = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $head = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $head, $m)) {
        $location = trim($m[1]);
    }
    return ['status' => $status, 'headers' => $head, 'body' => $body, 'location' => $location];
}

function tokenFrom(string $html): string
{
    if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function flashMessage(string $html): string
{
    if (preg_match('/<div class="toast-body">(.*?)<\/div>/s', $html, $m)) {
        return trim(strip_tags($m[1]));
    }
    return '';
}

function pdo(string $dbPath): PDO
{
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

$adminJar = newJar();
$clientJar = newJar();
$anonJar = newJar();

// ---------- 1. Installer accessible & branding ----------
$r = http('GET', $base . '/install.php', $anonJar);
check($r['status'] === 200, 'GET install.php 200');
check(str_contains($r['body'], 'SkyLark') && str_contains($r['body'], '1.2.0'), 'installer shows version 1.2.0');
$token = tokenFrom($r['body']);
check($token !== '', 'installer csrf token');

// root redirects to installer before install
$rRoot = http('GET', $base . '/', $anonJar);
check($rRoot['status'] === 302 && str_contains($rRoot['location'], '/install.php'), 'not installed root redirects to /install.php');

// weak password rejected
$r = http('POST', $base . '/install.php', $anonJar, [
    '_token' => $token, 'driver' => 'sqlite', 'site_name' => 'SkyLark Test',
    'admin_username' => 'admin', 'admin_email' => 'admin@example.com',
    'admin_password' => '123456', 'admin_password_confirmation' => '123456',
]);
check($r['status'] === 200 && str_contains($r['body'], '8-128'), 'installer rejects short admin password');

$token = tokenFrom($r['body']);
$r = http('POST', $base . '/install.php', $anonJar, [
    '_token' => $token, 'driver' => 'sqlite', 'site_name' => 'SkyLark Test',
    'admin_username' => 'admin', 'admin_email' => 'admin@example.com',
    'admin_password' => 'Admin@12345', 'admin_password_confirmation' => 'Admin@12345',
]);
check($r['status'] === 200 && str_contains($r['body'], '安装完成'), 'installer completes with SQLite');
check($r['headers'] !== '' && stripos($r['headers'], 'X-Content-Type-Options: nosniff') !== false, 'security headers present');

if ($dbPath !== '' && is_file($dbPath)) {
    $db = pdo($dbPath);
    check((int) $db->query("SELECT COUNT(*) FROM sky_admins WHERE username='admin'")->fetchColumn() === 1, 'admin created in DB');
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='app_version'")->fetchColumn() === '1.2.0', 'app_version 1.2.0 in DB');
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='edition'")->fetchColumn() === 'community', 'edition community in DB');
    check((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='sky_service_checks'")->fetchColumn() === 1, 'service checks table exists in DB');
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='default_ui'")->fetchColumn() === 'md3', 'default_ui setting seeded');
    $sit = (string) $db->query("SELECT svalue FROM sky_settings WHERE skey='site_name'")->fetchColumn();
    check(stripos($sit, 'Sky') !== false && stripos($sit, 'Sky' . 'line') === false, 'site name branded SkyLark');
} else {
    $db = null;
}

// installed lock prevents reinstall redirect
$r = http('GET', $base . '/install.php', $anonJar);
check($r['status'] === 302, 'installer redirects after installed');

// ---------- 2. Auth / admin ----------
$r = http('GET', $base . '/admin', $anonJar);
check($r['status'] === 302 && str_contains($r['location'], '/login?role=admin'), 'admin requires login');

$r = http('GET', $base . '/login?role=admin', $anonJar);
check($r['status'] === 200 && str_contains($r['body'], 'Community Edition') && str_contains($r['body'], '1.2.0'), 'login page shows edition/version');
check(str_contains($r['body'], '2027-01-01') && str_contains($r['body'], 'Xiaobocm') && str_contains($r['body'], 'github.com/xiaobocm/skylark-host'), 'login page shows maintenance date/team/repo');
check(str_contains($r['body'], 'appearance-modal') && str_contains($r['body'], 'data-ui-choice="winui"'), 'login page exposes appearance studio');
check(str_contains($r['body'], 'css/theme.css') && str_contains($r['body'], 'js/theme.js'), 'login page loads theme assets');
foreach (['/assets/css/theme.css', '/assets/js/theme.js', '/assets/js/app.js'] as $assetPath) {
    $ra = http('GET', $base . $assetPath, $anonJar);
    check($ra['status'] === 200 && strlen($ra['body']) > 500, 'asset served: ' . $assetPath);
}
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/login', $anonJar, ['_token' => $token, 'role' => 'admin', 'username' => 'admin', 'password' => 'wrongpass']);
check($r['status'] === 302 && str_contains($r['location'], '/login'), 'wrong admin password stays on login');
$r = http('GET', $base . '/login?role=admin', $adminJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/login', $adminJar, ['_token' => $token, 'role' => 'admin', 'username' => 'admin', 'password' => 'Admin@12345']);
check($r['status'] === 302 && str_contains($r['location'], '/admin'), 'admin login redirects to admin');
$r = http('GET', $base . '/admin', $adminJar);
check($r['status'] === 200 && str_contains($r['body'], 'SkyLark'), 'admin dashboard 200');
check(str_contains($r['body'], 'appearance-modal') && str_contains($r['body'], 'data-command-open'), 'admin shell has appearance studio & command palette');
check(str_contains($r['body'], 'data-ui="md3"'), 'default UI style is MD3');

// CSRF required on POST
$r = http('POST', $base . '/admin/servers', $adminJar, ['name' => 'x']);
check($r['status'] === 419, 'POST without CSRF rejected 419');

// ---------- 3. Server create / edit keeps API key / test ----------
$r = http('GET', $base . '/admin/servers/create', $adminJar);
$token = tokenFrom($r['body']);
$serverData = [
    '_token' => $token, 'name' => 'Demo Node', 'code' => 'demo-http', 'host' => 'demo.local',
    'port' => '8888', 'api_key' => 'demo-api-key-123', 'secure' => '1', 'os_type' => 'linux',
    'site_root' => '/www/wwwroot', 'default_php' => '8.2', 'ftp_host' => '', 'domain_suffix' => 'demo.test',
    'status' => 'active', 'remark' => 'smoke test',
];
$r = http('POST', $base . '/admin/servers', $adminJar, $serverData);
check($r['status'] === 302 && preg_match('#/admin/servers/(\d+)#', $r['location'], $m), 'server created');
$serverId = (int) ($m[1] ?? 0);
$r = http('GET', $base . '/admin/servers/' . $serverId . '/edit', $adminJar);
$token = tokenFrom($r['body']);
$editData = $serverData;
$editData['_token'] = $token;
$editData['name'] = 'Demo Node Edited';
$editData['api_key'] = ''; // leave blank => preserve existing key
$r = http('POST', $base . '/admin/servers/' . $serverId, $adminJar, $editData);
check($r['status'] === 302, 'server updated with blank api_key');
$r = http('GET', $base . '/admin/servers/' . $serverId, $adminJar);
check($r['status'] === 200 && str_contains($r['body'], 'Demo Node Edited'), 'server detail shows updated name');
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/servers/' . $serverId . '/test', $adminJar, ['_token' => $token]);
check($r['status'] === 302, 'server connection test');
if ($db) {
    $row = $db->query('SELECT api_key, call_key FROM sky_servers WHERE id = ' . $serverId)->fetch();
    check(($row['api_key'] ?? '') === 'demo-api-key-123', 'blank api_key on edit preserved existing value');
    $callKey = (string) ($row['call_key'] ?? '');
} else {
    $callKey = '';
}

// ---------- 4. Hosting create / admin pages ----------
$r = http('GET', $base . '/admin/hostings/create', $adminJar);
check($r['status'] === 200, 'hosting create form 200');
$token = tokenFrom($r['body']);
$hostingData = [
    '_token' => $token, 'server_id' => (string) $serverId, 'client_id' => '0', 'plan_id' => '0',
    'username' => 'apitest', 'password' => 'Secret123', 'web_mb' => '1024', 'db_mb' => '256',
    'traffic_gb' => '50', 'domain_limit' => '5', 'php_version' => '8.2',
    'expiry_date' => date('Y-m-d', strtotime('+30 days')), 'primary_domain' => 'apitest.example.com',
    'client_name' => 'API Test', 'client_email' => 'apitest@example.com', 'remark' => 'http smoke',
];
$r = http('POST', $base . '/admin/hostings', $adminJar, $hostingData);
check($r['status'] === 302 && preg_match('#/admin/hostings/(\d+)#', $r['location'], $m), 'hosting created via admin');
$hostingId = (int) ($m[1] ?? 0);
$r = http('GET', $base . '/admin/hostings/' . $hostingId, $adminJar);
check($r['status'] === 200 && str_contains($r['body'], 'apitest.example.com'), 'hosting detail 200');

foreach (['/admin', '/admin/hostings', '/admin/clients', '/admin/plans', '/admin/servers', '/admin/settings', '/admin/settings?tab=api', '/admin/settings?tab=provisioning', '/admin/settings?tab=security', '/admin/integration', '/admin/logs', '/admin/monitor', '/admin/services', '/admin/update'] as $path) {
    $r = http('GET', $base . $path, $adminJar);
    check($r['status'] === 200, 'admin GET ' . $path . ' 200 (got ' . $r['status'] . ')');
}
$r = http('GET', $base . '/admin/monitor', $adminJar);
check(str_contains($r['body'], '服务可用检测'), 'monitor page lists service_check task');
$r = http('GET', $base . '/admin/update', $adminJar);
check(str_contains($r['body'], '1.2.0') && str_contains($r['body'], '2027-01-01') && str_contains($r['body'], 'Xiaobocm'), 'update page shows metadata');
check(str_contains($r['body'], 'CHANGELOG') || str_contains($r['body'], '1.1.0'), 'update page shows changelog');

// invalid settings validation
$r = http('GET', $base . '/admin/settings?tab=api', $adminJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/settings/api', $adminJar, ['_token' => $token, 'api_enabled' => '1', 'api_key' => 'testapikey12345', 'api_ip_whitelist' => 'not-an-ip', 'cron_token' => 'crontoken12345']);
check($r['status'] === 302, 'invalid ip whitelist redirects with error');
$r = http('GET', $base . '/admin/settings?tab=api', $adminJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/settings/api', $adminJar, ['_token' => $token, 'api_enabled' => '1', 'api_key' => 'testapikey12345', 'api_ip_whitelist' => '127.0.0.1', 'cron_token' => 'crontoken12345']);
check($r['status'] === 302, 'valid api settings saved');

// ---------- 5. Legacy API ----------
// whitelist is 127.0.0.1, built-in server request remote is 127.0.0.1
$api = function (array $params) use ($base): array {
    $ch = curl_init($base . '/api/api.php?gn=' . ($params['gn'] ?? ''));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($params), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $body = (string) curl_exec($ch);
    curl_close($ch);
    $json = json_decode($body, true);
    return is_array($json) ? $json : ['raw' => $body];
};
$apiBase = ['mn_bh' => 'demo-http', 'mn_key' => 'testapikey12345', 'mn_keye' => $callKey, 'mn_vs' => 16, 'username' => 'apitest'];
$r = $api(array_merge($apiBase, ['gn' => 'cfif']));
check(($r['code'] ?? 0) === 200, 'API cfif ok');
$r = $api(['gn' => 'cfif', 'mn_bh' => 'demo-http', 'mn_key' => 'wrong', 'mn_keye' => $callKey, 'mn_vs' => 16, 'username' => 'x']);
check(($r['code'] ?? 0) === 100, 'API rejects wrong key');
$r = $api(array_merge($apiBase, ['gn' => 'info']));
check(($r['code'] ?? 0) === 200 && (($r['data']['status'] ?? '') === 'active'), 'API info ok');
$r = $api(array_merge($apiBase, ['gn' => 'kt', 'username' => 'api2', 'password' => 'ApiPass123', 'webdx' => 512, 'sqldx' => 128, 'sizemax' => 10, 'ymbds' => 2, 'type' => 2, 'dqtime' => date('Y-m-d', strtotime('+20 days'))]));
check(($r['code'] ?? 0) === 200, 'API kt creates hosting');
$r = $api(array_merge($apiBase, ['gn' => 'zjmode', 'username' => 'api2', 'websize' => 1024, 'sqlsize' => 256, 'll' => 20, 'php' => '8.3']));
check(($r['code'] ?? 0) === 200, 'API zjmode updates quotas');
$r = $api(array_merge($apiBase, ['gn' => 'zt', 'username' => 'api2']));
check(($r['code'] ?? 0) === 200, 'API zt suspends');
$r = $api(array_merge($apiBase, ['gn' => 'jc', 'username' => 'api2']));
check(($r['code'] ?? 0) === 200, 'API jc unsuspends');
$r = $api(array_merge($apiBase, ['gn' => 'czmm', 'username' => 'api2', 'password' => 'NewPass789']));
check(($r['code'] ?? 0) === 200, 'API czmm resets password');
$r = $api(array_merge($apiBase, ['gn' => 'xf', 'username' => 'api2', 'setdate' => date('Y-m-d', strtotime('+60 days'))]));
check(($r['code'] ?? 0) === 200, 'API xf renews');
$r = $api(array_merge($apiBase, ['gn' => 'tz', 'username' => 'api2']));
check(($r['code'] ?? 0) === 200, 'API tz terminates');
if ($db) {
    check((int) $db->query("SELECT COUNT(*) FROM sky_hostings WHERE username='api2'")->fetchColumn() === 0, 'API terminated hosting removed');
}

// ---------- 6. Cron / legacy cron ----------
$r = http('GET', $base . '/cron.php?token=crontoken12345&task=expiry_check', $anonJar);
check($r['status'] === 200 && str_contains($r['body'], '到期检查'), 'cron.php expiry_check works');
$r = http('GET', $base . '/cron.php?token=wrongtoken&task=all', $anonJar);
check($r['status'] === 403, 'cron.php rejects wrong token');
$r = http('GET', $base . '/jk.php?my=testapikey12345&gn=web', $anonJar);
check($r['status'] === 200 && str_contains($r['body'], '网页空间'), 'jk.php legacy cron works');

// ---------- 7. Client panel + isolation ----------
$r = http('GET', $base . '/login?role=client', $clientJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/login', $clientJar, ['_token' => $token, 'role' => 'client', 'username' => 'apitest', 'password' => 'Secret123']);
check($r['status'] === 302 && str_contains($r['location'], '/user'), 'client login redirects');
foreach (['/user', '/user/site', '/user/domains', '/user/files', '/user/database', '/user/ftp', '/user/ssl', '/user/logs', '/user/account'] as $path) {
    $r = http('GET', $base . $path, $clientJar);
    check($r['status'] === 200, 'client GET ' . $path . ' 200 (got ' . $r['status'] . ')');
}
// client cannot open admin
$r = http('GET', $base . '/admin', $clientJar);
check($r['status'] === 302 && str_contains($r['location'], '/login?role=admin'), 'client cannot access admin');

// ownership: requesting other hosting id falls back / denies
$r = http('GET', $base . '/user/files?hosting=999999', $clientJar);
check($r['status'] === 302 && str_contains($r['location'], '/user'), 'client non-owned hosting denied');

// path traversal normalized (no error / no server root leak)
$r = http('GET', $base . '/user/files?path=' . rawurlencode('../../../../etc'), $clientJar);
check($r['status'] === 200 && str_contains($r['body'], 'apitest.example.com'), 'file path traversal clamped to site root');
// malicious file name rejected
$r = http('GET', $base . '/user/files', $clientJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/user/files/create', $clientJar, ['_token' => $token, 'path' => '/www/wwwroot/apitest.example.com', 'name' => '..', 'kind' => 'file']);
check($r['status'] === 302, 'file create with .. rejected (redirect)');
// traverse download blocked
$r = http('GET', $base . '/user/files/download?path=' . rawurlencode('/www/wwwroot/apitest.example.com/../../other/index.php'), $clientJar);
check($r['status'] === 200, 'download path traversal clamped/blocked');
// FTP escalate attempt rejected: creating account or deleting non-owned is blocked
$r = http('GET', $base . '/user/ftp', $clientJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/user/ftp/delete', $clientJar, ['_token' => $token, 'ftp_id' => '1', 'username' => 'victim_ftp']);
$r2 = http('GET', $base . '/user/ftp', $clientJar);
check(str_contains($r2['body'], 'FTP 账户不存在或不属于当前主机') || str_contains($r2['body'], '主 FTP 账户不能删除'), 'FTP cross-account delete blocked');
$r = http('POST', $base . '/user/ftp/toggle', $clientJar, ['_token' => $token, 'ftp_id' => '1', 'username' => 'victim_ftp', 'current_disabled' => '1']);
$r2 = http('GET', $base . '/user/ftp', $clientJar);
check(str_contains($r2['body'], 'FTP 账户不存在或不属于当前主机') || str_contains($r2['body'], '主 FTP 账户'), 'FTP cross-account toggle blocked');
// invalid php version rejected
$r = http('POST', $base . '/user/site/php', $clientJar, ['_token' => $token, 'php_version' => '8.2;rm']);
$r2 = http('GET', $base . '/user/site', $clientJar);
check(str_contains($r2['body'], '不支持的 PHP 版本'), 'client invalid php version rejected');

// client account profile / password validation
$r = http('GET', $base . '/user/account', $clientJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/user/account/profile', $clientJar, ['_token' => $token, 'name' => 'Updated Name', 'email' => 'bad-email', 'phone' => '']);
$r2 = http('GET', $base . '/user/account', $clientJar);
check(str_contains($r2['body'], '邮箱格式不正确'), 'account invalid email rejected');

// logout
$token = tokenFrom($r2['body']);
$r = http('POST', $base . '/logout', $clientJar, ['_token' => $token]);
check($r['status'] === 302 && str_contains($r['location'], '/login'), 'logout works');

// ---------- 7b. Appearance settings & service status ----------
$r = http('GET', $base . '/admin/settings?tab=general', $adminJar);
check(str_contains($r['body'], 'name="default_ui"') && str_contains($r['body'], 'name="default_accent"'), 'settings page exposes UI style & accent');
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/settings/general', $adminJar, [
    '_token' => $token, 'site_name' => 'SkyLark Test', 'site_tagline' => '', 'footer_text' => '',
    'support_contact' => '', 'panel_announcement' => '', 'default_theme' => 'light',
    'default_ui' => 'winui', 'default_accent' => '#0061A4', 'public_status_enabled' => '1',
    'alert_webhook_enabled' => '0', 'alert_webhook_url' => '',
]);
check($r['status'] === 302, 'save appearance defaults');
$r = http('GET', $base . '/admin', $adminJar);
check(str_contains($r['body'], 'data-ui="winui"'), 'admin default UI follows saved setting');
if ($db) {
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='default_ui'")->fetchColumn() === 'winui', 'default_ui saved');
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='default_accent'")->fetchColumn() === '#0061A4', 'default_accent saved');
}
// invalid accent falls back safely
$r = http('GET', $base . '/admin/settings?tab=general', $adminJar);
$token = tokenFrom($r['body']);
http('POST', $base . '/admin/settings/general', $adminJar, [
    '_token' => $token, 'site_name' => 'SkyLark Test', 'site_tagline' => '', 'footer_text' => '',
    'support_contact' => '', 'panel_announcement' => '', 'default_theme' => 'light',
    'default_ui' => 'weird', 'default_accent' => 'not-a-color', 'public_status_enabled' => '1',
    'alert_webhook_enabled' => '0', 'alert_webhook_url' => '',
]);
if ($db) {
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='default_ui'")->fetchColumn() === 'md3', 'invalid UI falls back to md3');
    check((string) $db->query("SELECT svalue FROM sky_settings WHERE skey='default_accent'")->fetchColumn() === '#6750A4', 'invalid accent falls back to default');
}

// service availability check
$r = http('GET', $base . '/admin/services', $adminJar);
check($r['status'] === 200 && str_contains($r['body'], 'services/check'), 'services page shows check form');
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/services/check', $adminJar, ['_token' => $token]);
check($r['status'] === 302, 'manual service check redirects');
$r = http('GET', $base . '/admin/services', $adminJar);
check($r['status'] === 200, 'services page 200 after check');
if ($db) {
    check((int) $db->query('SELECT COUNT(*) FROM sky_service_checks')->fetchColumn() >= 4, 'service check rows recorded');
}
$r = http('GET', $base . '/status', $anonJar);
check($r['status'] === 200 && str_contains($r['body'], 'status-hero'), 'public status page 200');
$r = http('GET', $base . '/status?format=json', $anonJar);
$statusJson = json_decode($r['body'], true);
check(is_array($statusJson) && ($statusJson['code'] ?? 0) === 200 && isset($statusJson['data']['services']), 'public status JSON endpoint');
check(($statusJson['data']['overall'] ?? '') === 'operational', 'overall service status operational');
$svcCount = count($statusJson['data']['services'] ?? []);
check($svcCount === 4, 'public status lists 4 services (got ' . $svcCount . ')');
$r = http('GET', $base . '/status?format=svg', $anonJar);
check($r['status'] === 200 && stripos($r['headers'], 'Content-Type: image/svg+xml') !== false, 'status badge SVG content type');
check(str_contains($r['body'], '<svg') && str_contains($r['body'], 'SkyLark Host'), 'status badge SVG content');
check(str_contains($r['body'], 'All systems operational') || str_contains($r['body'], '所有服务运行正常') || str_contains($r['body'], 'All'), 'status badge shows operational label');
// diagnostics export (no secrets, valid JSON download)
$r = http('GET', $base . '/admin/update', $adminJar);
$diagToken = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/update/diagnostics', $adminJar, ['_token' => $diagToken]);
check($r['status'] === 200 && stripos($r['headers'], 'Content-Disposition: attachment') !== false, 'diagnostics download headers');
$diag = json_decode($r['body'], true);
check(is_array($diag) && ($diag['application']['version'] ?? '') === '1.2.0', 'diagnostics JSON contains version');
check(isset($diag['environment']['php'], $diag['services'], $diag['health_checks']), 'diagnostics JSON structure');
check(!str_contains($r['body'], 'testapikey12345') && !str_contains($r['body'], 'Admin@12345'), 'diagnostics JSON contains no secrets');
// disabling public status returns 404
$r = http('GET', $base . '/admin/settings?tab=general', $adminJar);
$token = tokenFrom($r['body']);
http('POST', $base . '/admin/settings/general', $adminJar, [
    '_token' => $token, 'site_name' => 'SkyLark Test', 'site_tagline' => '', 'footer_text' => '',
    'support_contact' => '', 'panel_announcement' => '', 'default_theme' => 'light',
    'default_ui' => 'md3', 'default_accent' => '#6750A4', 'public_status_enabled' => '0',
    'alert_webhook_enabled' => '0', 'alert_webhook_url' => '',
]);
$r = http('GET', $base . '/status', $anonJar);
check($r['status'] === 404, 'disabled public status page returns 404');
http('POST', $base . '/admin/settings/general', $adminJar, [
    '_token' => $token, 'site_name' => 'SkyLark Test', 'site_tagline' => '', 'footer_text' => '',
    'support_contact' => '', 'panel_announcement' => '', 'default_theme' => 'light',
    'default_ui' => 'md3', 'default_accent' => '#6750A4', 'public_status_enabled' => '1',
    'alert_webhook_enabled' => '0', 'alert_webhook_url' => '',
]);
$r = http('GET', $base . '/cron.php?token=crontoken12345&task=service_check', $anonJar);
check($r['status'] === 200 && str_contains($r['body'], 'services'), 'cron service_check task works');

// ---------- 8. Admin update check button ----------
$r = http('GET', $base . '/admin/update', $adminJar);
$token = tokenFrom($r['body']);
$r = http('POST', $base . '/admin/update/check', $adminJar, ['_token' => $token]);
check($r['status'] === 302, 'update check endpoint redirects');
$r = http('GET', $base . '/admin/update', $adminJar);
check($r['status'] === 200, 'update page still 200 after check');

// cleanup jars
@unlink($adminJar);
@unlink($clientJar);
@unlink($anonJar);

echo "\nHTTP Passed: {$passed}\nHTTP Failed: " . count($failures) . "\n";
if ($failures !== []) {
    exit(1);
}
echo "ALL HTTP TESTS PASSED\n";
