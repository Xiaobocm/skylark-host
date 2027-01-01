<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\UpdateChecker;

final class UpdateController
{
    public function index(Request $request): void
    {
        $update = UpdateChecker::check(false);
        $changelog = '';
        $file = BASE_PATH . '/CHANGELOG.md';
        if (is_file($file)) {
            $changelog = mb_substr((string) file_get_contents($file), 0, 20000);
        }

        View::render('admin/update/index', [
            'pageTitle' => t('update.title'),
            'pageSubtitle' => t('update.sub'),
            'activeNav' => 'update',
            'breadcrumbs' => [['label' => '系统'], ['label' => t('update.title')]],
            'update' => $update,
            'changelog' => $changelog,
            'health' => $this->healthChecks(),
            'versionFile' => is_file(BASE_PATH . '/VERSION') ? trim((string) file_get_contents(BASE_PATH . '/VERSION')) : App::VERSION,
        ], 'layouts/admin');
    }

    public function check(Request $request): void
    {
        Csrf::require();
        $result = UpdateChecker::check(true);
        Audit::log('system.update_check', '检查系统更新', [
            'current' => App::VERSION,
            'latest' => $result['latest'] ?? null,
            'has_update' => $result['has_update'] ?? false,
        ]);
        if (!empty($result['ok'])) {
            if (!empty($result['has_update'])) {
                flash_message('warning', t('update.available', ['version' => (string) $result['latest']]));
            } else {
                flash_message('success', t('update.uptodate'));
            }
        } else {
            flash_message('error', t('update.error') . '：' . (string) ($result['error'] ?? ''));
        }
        Response::redirect('/admin/update');
    }

    /** @return array<int, array{label:string, ok:bool, detail:string}> */
    private function healthChecks(): array
    {
        $storage = BASE_PATH . '/storage';
        $pdoDriver = (string) \App\Core\Database::driver();
        $appKey = (string) Env::get('APP_KEY', '');
        $checks = [
            ['PHP >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION],
            ['PDO 驱动 (' . strtoupper($pdoDriver) . ')', in_array($pdoDriver, ['mysql', 'sqlite'], true), $pdoDriver],
            ['扩展 mbstring / openssl / curl', extension_loaded('mbstring') && extension_loaded('openssl') && extension_loaded('curl'), 'mbstring=' . (extension_loaded('mbstring') ? 'on' : 'off') . ', openssl=' . (extension_loaded('openssl') ? 'on' : 'off') . ', curl=' . (extension_loaded('curl') ? 'on' : 'off')],
            ['storage 目录可写', is_writable($storage), $storage],
            ['APP_KEY 已配置 (32 字节)', self::appKeyValid($appKey), $appKey === '' ? '未配置' : '已配置'],
            ['APP_DEBUG 已关闭', !Env::bool('APP_DEBUG', false), Env::bool('APP_DEBUG', false) ? '当前为开启状态，生产环境请关闭' : 'off'],
            ['HTTPS 访问', is_https(), is_https() ? 'enabled' : '当前为 HTTP，建议启用 HTTPS'],
            ['install.php 已移除', !is_file(BASE_PATH . '/public/install.php'), is_file(BASE_PATH . '/public/install.php') ? '请删除 public/install.php' : 'removed'],
            ['API 访问控制', !\App\Core\Settings::bool('api_enabled') || (trim((string) \App\Core\Settings::get('api_ip_whitelist', '')) !== '' && trim((string) \App\Core\Settings::get('api_key', '')) !== ''), \App\Core\Settings::bool('api_enabled') ? 'API 已开启，请确认已配置密钥与 IP 白名单' : 'API 已关闭'],
            ['监控任务 Token', trim((string) \App\Core\Settings::get('cron_token', '')) !== '', trim((string) \App\Core\Settings::get('cron_token', '')) !== '' ? '已配置' : '未配置，监控任务将无法执行'],
            ['storage/.htaccess 保护', is_file($storage . '/.htaccess'), is_file($storage . '/.htaccess') ? 'present' : '缺少（Nginx 请手动禁止访问 /storage）'],
        ];
        return array_map(static fn (array $row): array => [
            'label' => $row[0],
            'ok' => (bool) $row[1],
            'detail' => (string) $row[2],
        ], $checks);
    }

    private static function appKeyValid(string $key): bool
    {
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            return $decoded !== false && strlen($decoded) === 32;
        }
        return strlen($key) === 32;
    }
}
