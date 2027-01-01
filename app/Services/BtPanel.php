<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Server;

final class BtPanel
{
    private string $baseUrl;
    private string $apiKey;
    private string $cookieFile;
    private bool $demo;
    private int $serverId;
    private string $serverName;

    public function __construct(array $server)
    {
        $this->serverId = (int) ($server['id'] ?? 0);
        $this->serverName = (string) ($server['name'] ?? $server['code'] ?? 'BT');
        $this->baseUrl = Server::baseUrl($server);
        $this->apiKey = (string) ($server['api_key'] ?? '');
        $this->demo = in_array((string) ($server['host'] ?? ''), ['demo.local', 'demo'], true)
            || str_starts_with((string) ($server['code'] ?? ''), 'demo');
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $this->cookieFile = $dir . '/bt_' . ($this->serverId ?: md5($this->baseUrl)) . '.cookie';
    }

    public function isDemo(): bool
    {
        return $this->demo;
    }

    public function ping(): array
    {
        if ($this->demo) {
            return ['ok' => true, 'msg' => '演示节点连接正常', 'data' => ['php' => '8.2', 'os' => 'Linux']];
        }
        $result = $this->request('/system?action=GetSystemTotal', [], 20);
        if ($result['ok']) {
            $result['msg'] = '连接成功';
        }
        return $result;
    }

    public function systemInfo(): array
    {
        return $this->request('/system?action=GetSystemTotal', [], 20);
    }

    /* ---------------------------------------------------------------- 网站 */

    public function addSite(array $options): array
    {
        $domain = (string) $options['domain'];
        $extra = array_values(array_filter((array) ($options['domains'] ?? []), static fn ($d) => $d !== '' && $d !== $domain));
        $webname = json_encode([
            'domain' => $domain,
            'domainlist' => $extra,
            'count' => count($extra),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $params = [
            'webname' => $webname,
            'path' => (string) $options['path'],
            'type_id' => 0,
            'type' => 'PHP',
            'version' => (string) ($options['php_version'] ?? '8.2'),
            'port' => '80',
            'ps' => (string) ($options['remark'] ?? 'SkyLark 虚拟主机'),
            'ftp' => !empty($options['ftp']) ? 'true' : 'false',
            'ftp_username' => (string) ($options['ftp_user'] ?? ''),
            'ftp_password' => (string) ($options['ftp_password'] ?? ''),
            'sql' => !empty($options['database']) ? 'true' : 'false',
            'codeing' => 'utf8',
            'datauser' => (string) ($options['db_user'] ?? ''),
            'datapassword' => (string) ($options['db_password'] ?? ''),
        ];

        return $this->request('/site?action=AddSite', $params, 120);
    }

    public function deleteSite(string $siteId, string $siteName, bool $ftp = true, bool $database = true, bool $path = true): array
    {
        return $this->request('/site?action=DeleteSite', [
            'id' => $siteId,
            'webname' => $siteName,
            'ftp' => $ftp ? '1' : '0',
            'database' => $database ? '1' : '0',
            'path' => $path ? '1' : '0',
        ], 120);
    }

    public function stopSite(string $siteId, string $siteName): array
    {
        return $this->request('/site?action=SiteStop', ['id' => $siteId, 'name' => $siteName]);
    }

    public function startSite(string $siteId, string $siteName): array
    {
        return $this->request('/site?action=SiteStart', ['id' => $siteId, 'name' => $siteName]);
    }

    public function setExpiry(string $siteId, string $date): array
    {
        return $this->request('/site?action=SetEdate', ['id' => $siteId, 'edate' => $date]);
    }

    public function listSites(string $search = '', int $page = 1, int $limit = 100): array
    {
        return $this->request('/data?action=getData', [
            'table' => 'sites',
            'limit' => $limit,
            'p' => $page,
            'search' => $search,
            'type' => '-1',
        ]);
    }

    public function siteDomains(string $siteId): array
    {
        return $this->request('/site?action=GetSiteDomains', ['id' => $siteId]);
    }

    public function addDomain(string $siteId, string $siteName, string $domain): array
    {
        return $this->request('/site?action=AddDomain', [
            'id' => $siteId,
            'webname' => $siteName,
            'domain' => $domain,
        ]);
    }

    public function deleteDomain(string $siteId, string $siteName, string $domain, string $port = '80'): array
    {
        return $this->request('/site?action=DelDomain', [
            'id' => $siteId,
            'webname' => $siteName,
            'domain' => $domain,
            'port' => $port,
        ]);
    }

    public function phpVersions(): array
    {
        return $this->request('/site?action=GetPHPVersion', ['s_type' => '1']);
    }

    public function sitePhpVersion(string $siteName): array
    {
        return $this->request('/site?action=GetSitePHPVersion', ['siteName' => $siteName]);
    }

    public function setPhpVersion(string $siteName, string $version): array
    {
        return $this->request('/site?action=SetPHPVersion', ['siteName' => $siteName, 'version' => $version], 90);
    }

    public function getRunPath(string $siteId, string $sitePath): array
    {
        return $this->request('/site?action=GetDirUserINI', ['id' => $siteId, 'path' => $sitePath]);
    }

    public function setRunPath(string $siteId, string $runPath): array
    {
        return $this->request('/site?action=SetSiteRunPath', ['id' => $siteId, 'runPath' => $runPath]);
    }

    public function getIndex(string $siteId): array
    {
        return $this->request('/site?action=GetIndex', ['id' => $siteId]);
    }

    public function setIndex(string $siteId, string $index): array
    {
        return $this->request('/site?action=SetIndex', ['id' => $siteId, 'index' => $index]);
    }

    public function rewriteList(string $siteName): array
    {
        return $this->request('/site?action=GetRewriteList', ['siteName' => $siteName]);
    }

    public function getRewrite(string $siteName): array
    {
        return $this->request('/site?action=GetSiteRewrite', ['siteName' => $siteName]);
    }

    public function setRewrite(string $siteName, string $data): array
    {
        return $this->request('/site?action=SetSiteRewrite', ['siteName' => $siteName, 'data' => $data]);
    }

    public function siteLogs(string $siteName): array
    {
        return $this->request('/site?action=GetSiteLogs', ['siteName' => $siteName], 90);
    }

    /* ---------------------------------------------------------------- SSL */

    public function getSsl(string $siteName): array
    {
        return $this->request('/site?action=GetSSL', ['siteName' => $siteName]);
    }

    public function setSsl(string $siteName, string $key, string $csr): array
    {
        return $this->request('/site?action=SetSSL', [
            'type' => 1,
            'siteName' => $siteName,
            'key' => $key,
            'csr' => $csr,
        ], 90);
    }

    public function closeSsl(string $siteName): array
    {
        return $this->request('/site?action=CloseSSLConf', ['siteName' => $siteName]);
    }

    public function applyLet(int $siteId, array $domains, string $siteName): array
    {
        $params = [
            'domains' => $domains,
            'auth_type' => 'http',
            'auth_to' => $siteId,
            'auto_wildcard' => 0,
            'id' => $siteId,
        ];
        if ($siteName !== '') {
            $params['siteName'] = $siteName;
        }
        $result = $this->request('/acme?action=apply_cert_api', $params, 180);
        if ($result['ok'] && !empty($result['data']['private_key']) && !empty($result['data']['cert'])) {
            return $this->setSsl($siteName, (string) $result['data']['private_key'], (string) $result['data']['cert'] . "\n" . (string) ($result['data']['root'] ?? ''));
        }
        return $result;
    }

    public function httpToHttps(string $siteName, bool $enable): array
    {
        return $this->request($enable ? '/site?action=HttpToHttps' : '/site?action=CloseToHttps', ['siteName' => $siteName]);
    }

    /* ---------------------------------------------------------------- FTP */

    public function listFtp(string $search = '', int $limit = 200): array
    {
        return $this->request('/data?action=getData', [
            'table' => 'ftps',
            'limit' => $limit,
            'p' => 1,
            'search' => $search,
        ]);
    }

    public function addFtp(string $username, string $password, string $path, string $ps = ''): array
    {
        return $this->request('/ftp?action=AddFtp', [
            'ftp_username' => $username,
            'ftp_password' => $password,
            'path' => $path,
            'ps' => $ps !== '' ? $ps : 'SkyLark',
        ]);
    }

    public function deleteFtp(string $id, string $username): array
    {
        return $this->request('/ftp?action=DeleteFtp', ['id' => $id, 'username' => $username]);
    }

    public function setFtpStatus(string $id, string $username, string $status): array
    {
        return $this->request('/ftp?action=SetStatus', ['id' => $id, 'username' => $username, 'status' => $status]);
    }

    public function setFtpPassword(string $id, string $ftpUsername, string $newPassword): array
    {
        return $this->request('/ftp?action=SetUserPassword', [
            'id' => $id,
            'ftp_username' => $ftpUsername,
            'new_password' => $newPassword,
        ], 90);
    }

    /* ---------------------------------------------------------------- 数据库 */

    public function listDatabases(string $search = '', int $limit = 200): array
    {
        return $this->request('/data?action=getData', [
            'table' => 'databases',
            'limit' => $limit,
            'p' => 1,
            'search' => $search,
        ]);
    }

    public function databaseInfo(string $name): array
    {
        return $this->request('/database?action=GetInfo', ['db_name' => $name]);
    }

    public function addDatabase(string $name, string $user, string $password, string $access = 'localhost'): array
    {
        return $this->request('/database?action=AddDatabase', [
            'name' => $name,
            'db_user' => $user,
            'password' => $password,
            'dataAccess' => $access,
            'type' => 'MySQL',
        ]);
    }

    public function deleteDatabase(string $id, string $name): array
    {
        return $this->request('/database?action=DeleteDatabase', ['id' => $id, 'name' => $name]);
    }

    public function setDatabasePassword(string $id, string $name, string $newPassword): array
    {
        return $this->request('/database?action=ResDatabasePassword', [
            'id' => $id,
            'name' => $name,
            'password' => $newPassword,
        ]);
    }

    public function getDatabaseAccess(string $name): array
    {
        return $this->request('/database?action=GetDatabaseAccess', ['name' => $name]);
    }

    public function setDatabaseAccess(string $name, string $access): array
    {
        return $this->request('/database?action=SetDatabaseAccess', [
            'name' => $name,
            'dataAccess' => $access,
            'access' => $access,
        ]);
    }

    public function databaseBackups(string $databaseId): array
    {
        return $this->request('/data?action=getData', [
            'table' => 'backup',
            'search' => $databaseId,
            'type' => '1',
            'limit' => 200,
            'p' => 1,
        ]);
    }

    public function createDatabaseBackup(string $databaseId): array
    {
        return $this->request('/database?action=ToBackup', ['id' => $databaseId], 180);
    }

    public function deleteDatabaseBackup(string $backupId): array
    {
        return $this->request('/database?action=DelBackup', ['id' => $backupId]);
    }

    /* ---------------------------------------------------------------- 文件 */

    public function getDir(string $path, int $page = 1, int $limit = 200, string $search = ''): array
    {
        return $this->request('/files?action=GetDir', [
            'p' => $page,
            'showRow' => $limit,
            'path' => $path,
            'is_operating' => 'true',
            'search' => $search,
        ]);
    }

    public function pathSize(string $path): array
    {
        return $this->request('/files?action=get_path_size', ['path' => $path], 90);
    }

    public function getFileBody(string $path): array
    {
        return $this->request('/files?action=GetFileBody', ['path' => $path]);
    }

    public function saveFileBody(string $path, string $content): array
    {
        return $this->request('/files?action=SaveFileBody', [
            'data' => $content,
            'encoding' => 'utf-8',
            'path' => $path,
        ]);
    }

    public function createFile(string $path): array
    {
        return $this->request('/files?action=CreateFile', ['path' => $path]);
    }

    public function createDir(string $path): array
    {
        return $this->request('/files?action=CreateDir', ['path' => $path]);
    }

    public function deleteFile(string $path): array
    {
        return $this->request('/files?action=DeleteFile', ['path' => $path]);
    }

    public function deleteDir(string $path): array
    {
        return $this->request('/files?action=DeleteDir', ['path' => $path]);
    }

    public function batchDelete(string $path, array $names): array
    {
        return $this->request('/files?action=SetBatchData', [
            'data' => json_encode(array_values($names), JSON_UNESCAPED_UNICODE),
            'type' => '4',
            'path' => $path,
        ]);
    }

    public function rename(string $source, string $destination): array
    {
        return $this->request('/files?action=MvFile', ['sfile' => $source, 'dfile' => $destination]);
    }

    public function copy(string $source, string $destination): array
    {
        return $this->request('/files?action=CopyFile', ['sfile' => $source, 'dfile' => $destination]);
    }

    public function zip(string $files, string $zipFile, string $path, string $type = 'zip'): array
    {
        return $this->request('/files?action=Zip', [
            'sfile' => $files,
            'dfile' => $zipFile,
            'z_type' => $type,
            'path' => $path,
        ], 180);
    }

    public function unzip(string $file, string $target, string $coding = 'utf-8', string $password = ''): array
    {
        return $this->request('/files?action=UnZip', [
            'sfile' => $file,
            'dfile' => $target,
            'coding' => $coding,
            'password' => $password,
            'type' => 'zip',
        ], 180);
    }

    public function upload(string $path, array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'msg' => '文件上传失败（错误码 ' . ($file['error'] ?? '?') . '）', 'data' => null];
        }
        $name = basename((string) $file['name']);
        $path = rtrim($path, '/') . '/' . $name;
        $result = $this->request('/files?action=UploadFile&path=' . rawurlencode($path) . '&codeing=utf-8', [
            'zunfile' => new \CURLFile((string) $file['tmp_name'], (string) ($file['type'] ?? 'application/octet-stream'), $name),
        ], 180);
        if (!$result['ok']) {
            $fallback = $this->request('/files?action=upload&path=' . rawurlencode($path), [
                'file' => new \CURLFile((string) $file['tmp_name'], (string) ($file['type'] ?? 'application/octet-stream'), $name),
            ], 180);
            if ($fallback['ok']) {
                return $fallback;
            }
        }
        return $result;
    }

    /* ---------------------------------------------------------------- 底层请求 */

    private function request(string $path, array $data = [], int $timeout = 60): array
    {
        if ($this->demo) {
            return $this->demoResponse($path, $data);
        }

        $now = time();
        $data['request_token'] = md5($now . md5($this->apiKey));
        $data['request_time'] = $now;

        $url = $this->baseUrl . $path;
        $isMultipart = false;
        foreach ($data as $value) {
            if ($value instanceof \CURLFile) {
                $isMultipart = true;
                break;
            }
        }

        $attempt = 0;
        $lastError = '';
        $verifyTls = \App\Core\Env::bool('BT_SSL_VERIFY', false);
        while ($attempt < 2) {
            $attempt++;
            $ch = curl_init();
            $curlOptions = [
                CURLOPT_URL => $url,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $isMultipart ? $data : http_build_query($data),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_COOKIEJAR => $this->cookieFile,
                CURLOPT_COOKIEFILE => $this->cookieFile,
                CURLOPT_SSL_VERIFYPEER => $verifyTls,
                CURLOPT_SSL_VERIFYHOST => $verifyTls ? 2 : 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_USERAGENT => 'SkyLarkHost/' . \App\Core\App::VERSION,
            ];
            if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
                $curlOptions[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
                $curlOptions[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }
            curl_setopt_array($ch, $curlOptions);
            $raw = curl_exec($ch);
            $error = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw === false || $error !== '') {
                $lastError = $error !== '' ? $error : '网络请求失败';
                if ($attempt < 2) {
                    usleep(350000);
                    continue;
                }
                $this->logFailure($path, $lastError);
                return ['ok' => false, 'msg' => '连接宝塔面板失败：' . $lastError, 'data' => null];
            }

            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                $plain = trim(strip_tags((string) $raw));
                $message = $plain === '' ? ('面板返回异常（HTTP ' . $httpCode . '）') : mb_substr($plain, 0, 180);
                if ($httpCode >= 400) {
                    $message = '面板返回 HTTP ' . $httpCode . '：' . $message;
                }
                $this->logFailure($path, $message);
                return ['ok' => false, 'msg' => $message, 'data' => null];
            }

            $status = $decoded['status'] ?? null;
            $ok = $status === null || in_array($status, [true, 1, '1', 'true'], true);
            $msg = (string) ($decoded['msg'] ?? $decoded['message'] ?? '');
            if (!$ok) {
                $this->logFailure($path, $msg !== '' ? $msg : '面板返回失败');
            }
            return ['ok' => $ok, 'msg' => $msg, 'data' => $decoded];
        }

        return ['ok' => false, 'msg' => '连接宝塔面板失败：' . $lastError, 'data' => null];
    }

    private function logFailure(string $path, string $message): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] server=' . $this->serverName . ' path=' . $path . ' error=' . $message . PHP_EOL;
        @file_put_contents(BASE_PATH . '/storage/logs/bt.log', $line, FILE_APPEND | LOCK_EX);
    }

    /* ---------------------------------------------------------------- 演示节点 */

    private array $demoFiles = [];

    private function demoStore(): array
    {
        $file = BASE_PATH . '/storage/cache/demo_files.json';
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    private function demoPersist(array $store): void
    {
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/demo_files.json', json_encode($store, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function demoFileBody(string $filePath): string
    {
        if ($filePath === '') {
            $filePath = '/www/wwwroot/demo';
        }
        $filePath = str_replace(chr(92), '/', $filePath);
        $hash = md5($filePath);
        $store = $this->demoStore();
        if (isset($store[$hash])) {
            return (string) $store[$hash];
        }
        $lines = [
            '<?php',
            '// SkyLark 演示文件',
            '// 路径：' . $filePath,
            '// 首次读取时间：' . date('Y-m-d H:i:s'),
            '',
            "echo 'Hello, SkyLark Host!';",
            '',
        ];
        $body = implode("\n", $lines);
        $store[$hash] = $body;
        $this->demoPersist($store);
        return $body;
    }

    private function demoResponse(string $path, array $data): array
    {
        $ok = static fn (array $extra = []): array => ['ok' => true, 'msg' => '', 'data' => array_merge(['status' => true], $extra)];

        if (str_contains($path, 'GetSystemTotal')) {
            return $ok([
                'cpuNum' => 8, 'memTotal' => 16 * 1024 * 1024 * 1024, 'memFree' => 9 * 1024 * 1024 * 1024,
                'diskTotal' => 500 * 1024 * 1024 * 1024, 'diskFree' => 328 * 1024 * 1024 * 1024,
                'system' => 'CentOS 7.9', 'version' => '8.2.0',
            ]);
        }
        if (str_contains($path, 'AddSite')) {
            return $ok(['siteId' => random_int(100, 999), 'siteStatus' => '1']);
        }
        if (str_contains($path, 'GetSiteDomains')) {
            $site = (string) ($data['id'] ?? '');
            return $ok([
                'domains' => [
                    ['name' => 'demo-' . $site . '.skylark.test', 'port' => 80, 'id' => 1],
                    ['name' => 'www.demo-' . $site . '.skylark.test', 'port' => 80, 'id' => 2],
                ],
                'binding' => [],
            ]);
        }
        if (str_contains($path, 'GetPHPVersion')) {
            return $ok(['versions' => ['7.4', '8.0', '8.1', '8.2', '8.3', '8.4'], 'data' => ['7.4', '8.0', '8.1', '8.2', '8.3', '8.4']]);
        }
        if (str_contains($path, 'GetSitePHPVersion')) {
            return $ok(['version' => '8.2']);
        }
        if (str_contains($path, 'GetRewriteList')) {
            return $ok(['rewrite' => ['thinkphp', 'laravel5', 'wordpress', 'dedecms', 'ecshop', 'typecho']]);
        }
        if (str_contains($path, 'GetSSL')) {
            return $ok(['cert' => '', 'key' => '', 'csr' => '', 'status' => true]);
        }
        if (str_contains($path, 'GetSiteLogs')) {
            $lines = [];
            for ($i = 9; $i >= 0; $i--) {
                $time = date('d/M/Y:H:i:s', time() - $i * 3600);
                $lines[] = '203.0.113.' . random_int(2, 250) . ' - - [' . $time . ' +0800] "GET /index.php HTTP/1.1" 200 ' . random_int(1200, 9800) . ' "-" "Mozilla/5.0"';
            }
            return $ok(['msg' => implode("\n", $lines)]);
        }
        if (str_contains($path, 'GetInfo')) {
            return $ok(['data_size' => '168.42 MB', 'name' => $data['db_name'] ?? 'demo_db']);
        }
        if (str_contains($path, 'GetDatabaseAccess')) {
            return $ok(['dataAccess' => 'localhost', 'access' => 'localhost']);
        }
        if (str_contains($path, 'get_path_size')) {
            return $ok(['size' => random_int(120000000, 680000000)]);
        }
        if (str_contains($path, 'GetDir')) {
            $dir = rtrim((string) ($data['path'] ?? '/www/wwwroot/demo'), '/');
            $isRoot = substr_count($dir, '/') <= 3;
            $files = [
                ['name' => 'www', 'type' => 'dir', 'size' => 0, 'mtime' => time() - 86400 * 6, 'chmod' => '755', 'user' => 'www', 'group' => 'www'],
                ['name' => 'logs', 'type' => 'dir', 'size' => 0, 'mtime' => time() - 86400 * 2, 'chmod' => '755', 'user' => 'www', 'group' => 'www'],
                ['name' => '.htaccess', 'type' => 'file', 'size' => 1024, 'mtime' => time() - 86400 * 12, 'chmod' => '644', 'user' => 'www', 'group' => 'www'],
                ['name' => 'index.php', 'type' => 'file', 'size' => 4096, 'mtime' => time() - 86400 * 3, 'chmod' => '644', 'user' => 'www', 'group' => 'www'],
                ['name' => 'readme.md', 'type' => 'file', 'size' => 2048, 'mtime' => time() - 86400 * 20, 'chmod' => '644', 'user' => 'www', 'group' => 'www'],
            ];
            if (!$isRoot) {
                $files = [
                    ['name' => 'wp-admin', 'type' => 'dir', 'size' => 0, 'mtime' => time() - 86400 * 8, 'chmod' => '755', 'user' => 'www', 'group' => 'www'],
                    ['name' => 'wp-content', 'type' => 'dir', 'size' => 0, 'mtime' => time() - 86400 * 4, 'chmod' => '755', 'user' => 'www', 'group' => 'www'],
                    ['name' => 'wp-includes', 'type' => 'dir', 'size' => 0, 'mtime' => time() - 86400 * 9, 'chmod' => '755', 'user' => 'www', 'group' => 'www'],
                    ['name' => 'wp-config.php', 'type' => 'file', 'size' => 3200, 'mtime' => time() - 86400 * 15, 'chmod' => '644', 'user' => 'www', 'group' => 'www'],
                    ['name' => 'index.php', 'type' => 'file', 'size' => 405, 'mtime' => time() - 86400 * 30, 'chmod' => '644', 'user' => 'www', 'group' => 'www'],
                ];
            }
            return $ok(['FILES' => $files, 'PATH' => $dir, 'PAGE' => '1']);
        }
        if (str_contains($path, 'GetFileBody')) {
            return $ok(['data' => $this->demoFileBody((string) ($data['path'] ?? ''))]);
        }
        if (str_contains($path, 'SaveFileBody')) {
            $this->demoSaveFile((string) ($data['path'] ?? ''), (string) ($data['data'] ?? ''));
            return $ok(['msg' => '文件已保存（演示节点）']);
        }
        if (str_contains($path, 'getData')) {
            return $ok(['data' => [], 'page' => '1']);
        }
        return $ok();
    }

    private function demoSaveFile(string $filePath, string $content): void
    {
        $filePath = str_replace(chr(92), '/', $filePath);
        $store = $this->demoStore();
        $store[md5($filePath)] = $content;
        $this->demoPersist($store);
    }
}
