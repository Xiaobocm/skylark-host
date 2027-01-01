<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Crypto;
use App\Core\Database;
use App\Models\Client;
use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Server;
use Throwable;

final class HostingService
{
    public static function create(array $input): array
    {
        $server = Server::find((int) ($input['server_id'] ?? 0));
        if ($server === null || $server['status'] !== 'active') {
            throw new ServiceException('宝塔节点不存在或已停用');
        }

        $username = trim((string) ($input['username'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{2,127}$/', $username)) {
            throw new ServiceException('主机账号只能使用字母、数字、点、下划线和短横线，且需以字母或数字开头');
        }
        if (Hosting::findByUsername($username) !== null) {
            throw new ServiceException('该主机账号已存在');
        }

        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 6 || mb_strlen($password) > 128) {
            throw new ServiceException('密码长度需为 6-128 位');
        }

        $client = null;
        if (!empty($input['client_id'])) {
            $client = Client::find((int) $input['client_id']);
            if ($client === null) {
                throw new ServiceException('选择的客户不存在');
            }
        } else {
            $client = Client::findByUsername($username);
        }

        $webMb = max(1, (int) ($input['web_mb'] ?? 1024));
        $dbMb = max(1, (int) ($input['db_mb'] ?? 256));
        $trafficGb = max(1, (int) ($input['traffic_gb'] ?? 50));
        $domainLimit = max(0, (int) ($input['domain_limit'] ?? 5));
        $isCdn = (string) ($input['is_cdn'] ?? '0') === '1';
        $phpVersion = trim((string) ($input['php_version'] ?? ''));
        if ($phpVersion === '') {
            $phpVersion = (string) ($server['default_php'] ?: setting('default_php', '8.2'));
        }
        if (!self::isPhpVersion($phpVersion)) {
            throw new ServiceException('PHP 版本格式不正确');
        }
        $expiryDate = self::normalizeDate($input['expiry_date'] ?? null);
        if ($expiryDate !== null && $expiryDate < date('Y-m-d')) {
            throw new ServiceException('到期日期不能早于今天');
        }

        $requestedDomain = trim((string) ($input['primary_domain'] ?? ''));
        if ($requestedDomain === '' && self::isDomain($username)) {
            $requestedDomain = strtolower($username);
        }
        if ($requestedDomain !== '' && !self::isDomain($requestedDomain)) {
            throw new ServiceException('主域名格式不正确');
        }
        if ($requestedDomain !== '' && Domain::findByDomain($requestedDomain) !== null) {
            throw new ServiceException('该域名已被其他主机绑定');
        }

        $siteName = $requestedDomain !== '' ? strtolower($requestedDomain) : self::generateSiteName();
        if (Hosting::findBySiteName($siteName) !== null) {
            if ($requestedDomain !== '') {
                throw new ServiceException('该域名对应的站点已存在');
            }
            $siteName = self::generateSiteName();
        }

        if ($requestedDomain === '') {
            $suffix = trim((string) ($server['domain_suffix'] ?? ''));
            $requestedDomain = $suffix !== ''
                ? $siteName . '.' . ltrim($suffix, '.')
                : $siteName . '.skylark.local';
        }

        $ftpUser = self::safeAccount($username, 20);
        $dbUser = self::safeAccount($username, 20);
        $path = rtrim((string) $server['site_root'], '/') . '/' . $siteName;
        $panel = Panel::make($server);

        if (!$isCdn && !$panel->isDemo()) {
            $ftpConflict = self::findExact($panel->listFtp($ftpUser), $ftpUser);
            $dbConflict = self::findExact($panel->listDatabases($dbUser), $dbUser);
            if ($ftpConflict || $dbConflict) {
                throw new ServiceException('该主机账号对应的 FTP 或数据库已存在，请更换账号后重试');
            }
        }

        $result = $panel->addSite([
            'domain' => $requestedDomain,
            'path' => $path,
            'php_version' => $phpVersion,
            'ftp' => !$isCdn,
            'ftp_user' => $ftpUser,
            'ftp_password' => $password,
            'database' => !$isCdn,
            'db_user' => $dbUser,
            'db_password' => $password,
            'remark' => $input['remark'] ?? 'SkyLark 虚拟主机',
        ]);

        if (!$result['ok']) {
            throw new ServiceException('宝塔创建网站失败：' . ($result['msg'] ?: '未知错误'));
        }
        $created = is_array($result['data']) ? $result['data'] : [];
        $siteId = (string) ($created['siteId'] ?? $created['id'] ?? '');
        $siteStatus = $created['siteStatus'] ?? null;
        if ($siteId === '' || ($siteStatus !== null && !in_array($siteStatus, ['1', 1, true, 'true'], true))) {
            throw new ServiceException('宝塔创建网站失败：' . ($created['msg'] ?? '未返回站点 ID'));
        }

        if ($expiryDate !== null) {
            $panel->setExpiry($siteId, $expiryDate);
        }

        $ftpId = '';
        $dbId = '';
        if (!$isCdn) {
            $ftpRow = self::findExact($panel->listFtp($ftpUser), $ftpUser);
            $dbRow = self::findExact($panel->listDatabases($dbUser), $dbUser);
            $ftpId = (string) ($ftpRow['id'] ?? '');
            $dbId = (string) ($dbRow['id'] ?? '');
        }

        try {
            return Database::transaction(function () use ($client, $username, $password, $server, $input, $siteName, $siteId, $ftpId, $ftpUser, $dbId, $dbUser, $isCdn, $expiryDate, $webMb, $dbMb, $trafficGb, $domainLimit, $phpVersion, $requestedDomain, $path) {
                if ($client === null) {
                    $clientId = Client::create([
                        'username' => $username,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'name' => (string) ($input['client_name'] ?? $username),
                        'email' => (string) ($input['client_email'] ?? ''),
                        'phone' => (string) ($input['client_phone'] ?? ''),
                        'status' => 1,
                        'note' => '',
                    ]);
                } else {
                    $clientId = (int) $client['id'];
                }

                $hostingId = Hosting::create([
                    'client_id' => $clientId,
                    'server_id' => (int) $server['id'],
                    'plan_id' => !empty($input['plan_id']) ? (int) $input['plan_id'] : null,
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'password_enc' => Crypto::encrypt($password),
                    'db_password_enc' => Crypto::encrypt($password),
                    'site_name' => $siteName,
                    'bt_site_id' => $siteId,
                    'ftp_id' => $ftpId,
                    'ftp_user' => $ftpUser,
                    'db_id' => $dbId,
                    'db_name' => $isCdn ? '' : $dbUser,
                    'db_user' => $isCdn ? '' : $dbUser,
                    'status' => 'active',
                    'is_cdn' => $isCdn ? 1 : 0,
                    'expiry_date' => $expiryDate,
                    'web_mb' => $webMb,
                    'db_mb' => $dbMb,
                    'traffic_gb' => $trafficGb,
                    'domain_limit' => $domainLimit,
                    'php_version' => $phpVersion,
                    'primary_domain' => $requestedDomain,
                    'remark' => (string) ($input['remark'] ?? ''),
                    'external_ref' => (string) ($input['external_ref'] ?? ''),
                ]);

                Domain::add($hostingId, $requestedDomain, true);
                Audit::log('hosting.create', '开通主机 ' . $username . '（' . $requestedDomain . '）', [
                    'hosting_id' => $hostingId,
                    'server' => $server['name'],
                    'site' => $siteName,
                    'path' => $path,
                ], $input['_actor_type'] ?? null, $input['_actor'] ?? null, $username);

                return ['hosting_id' => $hostingId, 'client_id' => $clientId];
            });
        } catch (Throwable $e) {
            $panel->deleteSite($siteId, $siteName, true, true, true);
            throw new ServiceException('开通失败，已回滚宝塔站点：' . $e->getMessage());
        }
    }

    public static function suspend(array $hosting, string $reason = 'manual'): void
    {
        $panel = Panel::forHosting($hosting);
        if (!empty($hosting['bt_site_id'])) {
            $stop = $panel->stopSite((string) $hosting['bt_site_id'], (string) $hosting['site_name']);
            if (!$stop['ok']) {
                throw new ServiceException('宝塔暂停网站失败：' . ($stop['msg'] ?: '未知错误'));
            }
            if (!empty($hosting['ftp_id'])) {
                $ftp = $panel->setFtpStatus((string) $hosting['ftp_id'], (string) $hosting['ftp_user'], '0');
                if (!$ftp['ok']) {
                    throw new ServiceException('宝塔停用 FTP 失败：' . ($ftp['msg'] ?: '未知错误'));
                }
            }
        }
        Hosting::update((int) $hosting['id'], ['status' => 'suspended', 'suspend_reason' => $reason]);
        Audit::log('hosting.suspend', '暂停主机 ' . $hosting['username'], ['reason' => $reason], null, null, (string) $hosting['username']);
    }

    public static function unsuspend(array $hosting): void
    {
        if ($hosting['expiry_date'] !== null && $hosting['expiry_date'] < date('Y-m-d')) {
            throw new ServiceException('该主机已到期，请先续费后再解除暂停');
        }
        $panel = Panel::forHosting($hosting);
        if (!empty($hosting['bt_site_id'])) {
            $start = $panel->startSite((string) $hosting['bt_site_id'], (string) $hosting['site_name']);
            if (!$start['ok']) {
                throw new ServiceException('宝塔启动网站失败：' . ($start['msg'] ?: '未知错误'));
            }
            if (!empty($hosting['ftp_id'])) {
                $ftp = $panel->setFtpStatus((string) $hosting['ftp_id'], (string) $hosting['ftp_user'], '1');
                if (!$ftp['ok']) {
                    throw new ServiceException('宝塔启用 FTP 失败：' . ($ftp['msg'] ?: '未知错误'));
                }
            }
        }
        Hosting::update((int) $hosting['id'], ['status' => 'active', 'suspend_reason' => null]);
        Audit::log('hosting.unsuspend', '解除暂停 ' . $hosting['username'], null, null, null, (string) $hosting['username']);
    }

    public static function renew(array $hosting, ?string $newDate): void
    {
        $newDate = self::normalizeDate($newDate);
        $panel = Panel::forHosting($hosting);
        if (!empty($hosting['bt_site_id'])) {
            $result = $panel->setExpiry((string) $hosting['bt_site_id'], $newDate ?? '0000-00-00');
            if (!$result['ok']) {
                throw new ServiceException('宝塔更新到期时间失败：' . ($result['msg'] ?: '未知错误'));
            }
        }
        $data = ['expiry_date' => $newDate];
        if ($newDate !== null && $newDate >= date('Y-m-d') && $hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'expiry') {
            try {
                if (!empty($hosting['bt_site_id'])) {
                    $panel->startSite((string) $hosting['bt_site_id'], (string) $hosting['site_name']);
                    if (!empty($hosting['ftp_id'])) {
                        $panel->setFtpStatus((string) $hosting['ftp_id'], (string) $hosting['ftp_user'], '1');
                    }
                }
                $data['status'] = 'active';
                $data['suspend_reason'] = null;
            } catch (Throwable) {
            }
        }
        Hosting::update((int) $hosting['id'], $data);
        Audit::log('hosting.renew', '续费主机 ' . $hosting['username'] . ' 至 ' . ($newDate ?? '永久'), null, null, null, (string) $hosting['username']);
    }

    public static function terminate(array $hosting): void
    {
        $panel = Panel::forHosting($hosting);
        if (!empty($hosting['bt_site_id'])) {
            $panel->deleteSite(
                (string) $hosting['bt_site_id'],
                (string) $hosting['site_name'],
                !empty($hosting['ftp_id']),
                !empty($hosting['db_id']),
                true
            );
        }
        Database::delete('sky_domains', '`hosting_id` = ?', [(int) $hosting['id']]);
        Database::delete('sky_usage_snapshots', '`hosting_id` = ?', [(int) $hosting['id']]);
        Hosting::delete((int) $hosting['id']);
        Audit::log('hosting.terminate', '删除主机 ' . $hosting['username'], ['site' => $hosting['site_name']], null, null, (string) $hosting['username']);
    }

    public static function resetPassword(array $hosting, string $newPassword, bool $syncClient = false): void
    {
        if (mb_strlen($newPassword) < 6) {
            throw new ServiceException('密码长度不能少于 6 位');
        }
        if (mb_strlen($newPassword) > 128) {
            throw new ServiceException('密码长度不能超过 128 位');
        }
        $panel = Panel::forHosting($hosting);
        if (!empty($hosting['ftp_id'])) {
            $result = $panel->setFtpPassword((string) $hosting['ftp_id'], (string) $hosting['ftp_user'], $newPassword);
            if (!$result['ok']) {
                throw new ServiceException('宝塔重置 FTP 密码失败：' . ($result['msg'] ?: '未知错误'));
            }
        }
        Hosting::update((int) $hosting['id'], [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'password_enc' => Crypto::encrypt($newPassword),
        ]);
        if ($syncClient) {
            Database::update('sky_clients', [
                'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'updated_at' => now(),
            ], '`id` = ?', [(int) $hosting['client_id']]);
        }
        Audit::log('hosting.password', '重置主机密码 ' . $hosting['username'], null, null, null, (string) $hosting['username']);
    }

    public static function updateQuotas(array $hosting, array $data): void
    {
        $update = [];
        foreach (['web_mb', 'db_mb', 'traffic_gb', 'domain_limit'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $update[$field] = max(0, (int) $data[$field]);
            }
        }
        if (!empty($data['php_version']) && (string) $data['php_version'] !== (string) $hosting['php_version']) {
            $version = trim((string) $data['php_version']);
            if (!self::isPhpVersion($version)) {
                throw new ServiceException('PHP 版本格式不正确');
            }
            $panel = Panel::forHosting($hosting);
            $result = $panel->setPhpVersion((string) $hosting['site_name'], $version);
            if (!$result['ok']) {
                throw new ServiceException('切换 PHP 版本失败：' . $result['msg']);
            }
            $update['php_version'] = $version;
        }
        if (array_key_exists('expiry_date', $data)) {
            $expiry = self::normalizeDate($data['expiry_date']);
            if ((string) ($hosting['expiry_date'] ?? '') !== (string) ($expiry ?? '')) {
                if (!empty($hosting['bt_site_id'])) {
                    $panel = Panel::forHosting($hosting);
                    $result = $panel->setExpiry((string) $hosting['bt_site_id'], $expiry ?? '0000-00-00');
                    if (!$result['ok']) {
                        throw new ServiceException('宝塔更新到期时间失败：' . ($result['msg'] ?: '未知错误'));
                    }
                }
                $update['expiry_date'] = $expiry;
            }
        }
        if ($update !== []) {
            Hosting::update((int) $hosting['id'], $update);
            Audit::log('hosting.update', '修改主机配置 ' . $hosting['username'], $update, null, null, (string) $hosting['username']);
        }
    }

    public static function isPhpVersion(string $version): bool
    {
        return (bool) preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $version);
    }

    public static function isDomain(string $domain): bool
    {
        return (bool) preg_match('/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/i', $domain);
    }

    public static function normalizeDate(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '' || $value === '0' || $value === '0000-00-00') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ServiceException('到期日期格式不正确');
        }
        return $value;
    }

    private static function generateSiteName(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $name = 's' . substr(bin2hex(random_bytes(5)), 0, 9);
            if (Hosting::findBySiteName($name) === null) {
                return $name;
            }
        }
        throw new ServiceException('生成站点名称失败，请重试');
    }

    private static function safeAccount(string $username, int $maxLength): string
    {
        $base = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $username));
        $base = trim($base, '_');
        if ($base === '') {
            $base = 'host';
        }
        if (ctype_digit($base[0])) {
            $base = 'h' . $base;
        }
        $suffix = substr(md5($username), 0, 4);
        $base = substr($base, 0, max(4, $maxLength - 5)) . '_' . $suffix;
        return $base;
    }

    private static function findExact(array $result, string $name): ?array
    {
        $data = $result['data'] ?? null;
        if (!is_array($data)) {
            return null;
        }
        $items = $data['data'] ?? $data['FILES'] ?? (array_is_list($data) ? $data : []);
        foreach ($items as $item) {
            if (is_array($item) && (string) ($item['name'] ?? '') === $name) {
                return $item;
            }
        }
        return null;
    }
}
