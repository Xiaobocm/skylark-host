<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Settings;
use App\Models\Hosting;
use App\Models\Server;
use App\Services\HostingService;
use App\Services\ServiceException;
use App\Services\UsageMonitor;
use Throwable;

final class LegacyApiController
{
    private array $params = [];
    private string $action = '';
    private string $serverCode = '';
    private ?array $server = null;

    public function handle(): void
    {
        $this->params = $_POST;
        $this->action = (string) ($_GET['gn'] ?? $this->params['gn'] ?? '');

        if (!Settings::bool('api_enabled')) {
            $this->finish(100, 'API 接口已关闭，请在系统设置 → API 设置中开启');
        }

        $ipWhitelist = trim((string) Settings::get('api_ip_whitelist', ''));
        if ($ipWhitelist !== '') {
            $allowed = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $ipWhitelist) ?: [])));
            if ($allowed !== [] && !in_array(client_ip(), $allowed, true)) {
                $this->finish(100, '当前服务器 IP 不在 API 白名单中：' . client_ip());
            }
        }

        $globalKey = (string) Settings::get('api_key', '');
        $providedKey = (string) ($this->params['mn_key'] ?? '');
        if ($globalKey === '' || $providedKey === '' || !hash_equals($globalKey, $providedKey)) {
            $this->finish(100, 'API 密钥不匹配，请核对财务系统与面板中的密钥配置');
        }

        $version = (int) ($this->params['mn_vs'] ?? 16);
        if (isset($this->params['mn_vs']) && $version < 15) {
            $this->finish(300, '当前财务模块版本过低，请升级对接插件（最低支持 mn_vs=15）');
        }

        $this->serverCode = trim((string) ($this->params['mn_bh'] ?? ''));
        if ($this->serverCode === '') {
            $this->finish(100, '缺少服务器编号 mn_bh');
        }
        $this->server = Server::findByCode($this->serverCode);
        if ($this->server === null || $this->server['status'] !== 'active') {
            $this->finish(100, '该宝塔节点不存在或已被停用');
        }

        $callKey = (string) ($this->params['mn_keye'] ?? '');
        if ($callKey === '' || !hash_equals((string) $this->server['call_key'], $callKey)) {
            $this->finish(100, '节点对接密钥不匹配，请在服务器配置中核对调用密钥');
        }

        $username = trim((string) ($this->params['username'] ?? ''));
        if ($username === '') {
            $this->finish(100, '缺少主机账号 username');
        }
        foreach (['username', 'password', 'setdate'] as $field) {
            if (isset($this->params[$field]) && is_string($this->params[$field]) && $this->params[$field] !== '' && !mb_check_encoding($this->params[$field], 'UTF-8')) {
                $converted = @iconv('GBK', 'UTF-8', $this->params[$field]);
                $this->params[$field] = $converted !== false ? $converted : mb_scrub($this->params[$field]);
            }
        }

        try {
            match ($this->action) {
                'cfif' => $this->finish(200, '连接验证成功！'),
                'kt' => $this->createHosting($username),
                'zt' => $this->suspendHosting($username),
                'jc' => $this->unsuspendHosting($username),
                'xf' => $this->renewHosting($username),
                'tz' => $this->terminateHosting($username),
                'czmm' => $this->resetPassword($username),
                'zjmode' => $this->modifyHosting($username),
                'info' => $this->hostingInfo($username),
                default => $this->finish(100, '功能不存在，请核对对接文档'),
            };
        } catch (ServiceException $e) {
            $this->finish(100, $e->getMessage());
        } catch (Throwable $e) {
            \App\Core\App::logError($e);
            $this->finish(100, '服务器内部错误，请稍后重试');
        }
    }

    private function createHosting(string $username): void
    {
        if (Hosting::findByUsername($username) !== null) {
            $this->finish(100, '该主机已经存在，请勿重复开通');
        }
        $password = (string) ($this->params['password'] ?? '');
        if (mb_strlen($password) < 6) {
            $this->finish(100, '主机密码长度不能少于 6 位');
        }
        $isCdn = (string) ($this->params['type'] ?? '2') === '1';
        $result = HostingService::create([
            'server_id' => (int) $this->server['id'],
            'username' => $username,
            'password' => $password,
            'web_mb' => (int) ($this->params['webdx'] ?? 1024),
            'db_mb' => (int) ($this->params['sqldx'] ?? 256),
            'traffic_gb' => (int) ($this->params['sizemax'] ?? 50),
            'domain_limit' => (int) ($this->params['ymbds'] ?? 5),
            'is_cdn' => $isCdn ? '1' : '0',
            'expiry_date' => (string) ($this->params['dqtime'] ?? '0'),
            'primary_domain' => '',
            'remark' => 'API 开通 · ' . $this->server['name'],
            '_actor_type' => 'api',
            '_actor' => 'server:' . $this->serverCode,
        ]);
        $this->finish(200, '主机开通成功！', ['hosting_id' => $result['hosting_id']]);
    }

    private function suspendHosting(string $username): void
    {
        $hosting = $this->requireHosting($username);
        HostingService::suspend($hosting, 'api');
        $this->finish(200, '主机暂停成功！');
    }

    private function unsuspendHosting(string $username): void
    {
        $hosting = $this->requireHosting($username);
        HostingService::unsuspend($hosting);
        $this->finish(200, '主机暂停解除成功！');
    }

    private function renewHosting(string $username): void
    {
        $hosting = $this->requireHosting($username);
        HostingService::renew($hosting, $this->params['setdate'] ?? '0');
        $this->finish(200, '主机续费成功！');
    }

    private function terminateHosting(string $username): void
    {
        $hosting = $this->requireHosting($username);
        HostingService::terminate($hosting);
        $this->finish(200, '主机删除成功！');
    }

    private function resetPassword(string $username): void
    {
        $hosting = $this->requireHosting($username);
        $password = (string) ($this->params['password'] ?? '');
        HostingService::resetPassword($hosting, $password, true);
        $this->finish(200, '主机 FTP 及控制面板登录密码重置成功！');
    }

    private function modifyHosting(string $username): void
    {
        $hosting = $this->requireHosting($username);
        $data = [];
        if (isset($this->params['websize'])) {
            $data['web_mb'] = (int) $this->params['websize'];
        }
        if (isset($this->params['sqlsize'])) {
            $data['db_mb'] = (int) $this->params['sqlsize'];
        }
        if (isset($this->params['ll'])) {
            $data['traffic_gb'] = (int) $this->params['ll'];
        }
        if (isset($this->params['php'])) {
            $data['php_version'] = (string) $this->params['php'];
        }
        HostingService::updateQuotas($hosting, $data);
        $this->finish(200, '主机配置修改成功');
    }

    private function hostingInfo(string $username): void
    {
        $hosting = $this->requireHosting($username);
        $this->finish(200, '获取成功', [
            'data' => [
                'status' => $hosting['status'],
                'expiry_date' => $hosting['expiry_date'],
                'web_mb' => (int) $hosting['web_mb'],
                'web_used' => (float) $hosting['web_used'],
                'db_mb' => (int) $hosting['db_mb'],
                'db_used' => (float) $hosting['db_used'],
                'traffic_gb' => (int) $hosting['traffic_gb'],
                'traffic_used' => (float) $hosting['traffic_used'],
                'domain_limit' => (int) $hosting['domain_limit'],
                'php_version' => $hosting['php_version'],
                'primary_domain' => $hosting['primary_domain'],
            ],
        ]);
    }

    private function requireHosting(string $username): array
    {
        $hosting = Hosting::findByUsername($username);
        if ($hosting === null) {
            $this->finish(100, '主机不存在：' . $username);
        }
        if ((int) $hosting['server_id'] !== (int) $this->server['id']) {
            $this->finish(100, '该主机不属于当前节点');
        }
        return $hosting;
    }

    private function finish(int $code, string $message, array $extra = []): never
    {
        $safeRequest = $this->params;
        foreach (['mn_key', 'mn_keye', 'password', 'setdate'] as $key) {
            if (isset($safeRequest[$key])) {
                $safeRequest[$key] = '***';
            }
        }
        try {
            Database::insert('sky_api_logs', [
                'server_code' => $this->serverCode,
                'action' => $this->action,
                'username' => mb_substr((string) ($this->params['username'] ?? ''), 0, 128),
                'request' => json_encode($safeRequest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'code' => $code,
                'message' => mb_substr($message, 0, 250),
                'ip' => client_ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
        }
        \App\Core\Response::json(array_merge(['code' => $code, 'msg' => $message], $extra));
    }
}
