<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Hosting;
use App\Models\Server;
use Throwable;

final class UsageMonitor
{
    public static function run(string $task): array
    {
        $tasks = $task === 'all' ? ['expiry_check', 'usage_web', 'usage_db', 'usage_traffic'] : [$task];
        $messages = [];
        $ok = true;
        foreach ($tasks as $item) {
            try {
                $messages[] = self::runTask($item);
            } catch (Throwable $e) {
                $ok = false;
                $messages[] = $item . '：' . $e->getMessage();
                self::markJob($item, 'failed', $e->getMessage());
            }
        }
        return ['ok' => $ok, 'message' => implode("\n", $messages)];
    }

    private static function runTask(string $task): string
    {
        return match ($task) {
            'usage_web' => self::usageWeb(),
            'usage_db' => self::usageDb(),
            'usage_traffic' => self::usageTraffic(),
            'traffic_reset' => self::trafficReset(),
            'expiry_check' => self::expiryCheck(),
            default => throw new ServiceException('未知的监控任务：' . $task),
        };
    }

    private static function usageWeb(): string
    {
        $count = 0;
        $suspended = 0;
        $failed = 0;
        foreach (self::hostings() as $hosting) {
            if ((int) $hosting['is_cdn'] === 1) {
                continue;
            }
            try {
                $server = Server::find((int) $hosting['server_id']);
                if ($server === null) {
                    continue;
                }
                $panel = Panel::make($server);
                $path = rtrim((string) $server['site_root'], '/') . '/' . $hosting['site_name'];
                $result = $panel->pathSize($path);
                if (!$result['ok']) {
                    $failed++;
                    continue;
                }
                $bytes = (float) ($result['data']['size'] ?? 0);
                $mb = round($bytes / 1048576, 2);
                Hosting::update((int) $hosting['id'], ['web_used' => $mb, 'last_synced_at' => now()]);
                self::snapshot((int) $hosting['id'], $mb, null, null);
                $count++;
                if ($mb > (float) $hosting['web_mb']) {
                    if ($hosting['status'] === 'active') {
                        self::quotaSuspend($hosting);
                        $suspended++;
                    }
                } elseif ($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'quota') {
                    self::maybeResume($hosting, ['web_used' => $mb]);
                }
            } catch (Throwable) {
                $failed++;
            }
        }
        $message = "网页空间统计完成：{$count} 台，超额暂停 {$suspended} 台" . ($failed ? "，失败 {$failed} 台" : '');
        self::markJob('usage_web', 'success', $message);
        return $message;
    }

    private static function usageDb(): string
    {
        $count = 0;
        $suspended = 0;
        $failed = 0;
        foreach (self::hostings() as $hosting) {
            if ((int) $hosting['is_cdn'] === 1 || $hosting['db_name'] === '') {
                continue;
            }
            try {
                $server = Server::find((int) $hosting['server_id']);
                if ($server === null) {
                    continue;
                }
                $panel = Panel::make($server);
                $result = $panel->databaseInfo((string) $hosting['db_name']);
                if (!$result['ok']) {
                    $failed++;
                    continue;
                }
                $mb = round(self::parseSize((string) ($result['data']['data_size'] ?? '0')), 2);
                Hosting::update((int) $hosting['id'], ['db_used' => $mb, 'last_synced_at' => now()]);
                self::snapshot((int) $hosting['id'], null, $mb, null);
                $count++;
                if ($mb > (float) $hosting['db_mb']) {
                    if ($hosting['status'] === 'active') {
                        self::quotaSuspend($hosting);
                        $suspended++;
                    }
                } elseif ($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'quota') {
                    self::maybeResume($hosting, ['db_used' => $mb]);
                }
            } catch (Throwable) {
                $failed++;
            }
        }
        $message = "数据库空间统计完成：{$count} 台，超额暂停 {$suspended} 台" . ($failed ? "，失败 {$failed} 台" : '');
        self::markJob('usage_db', 'success', $message);
        return $message;
    }

    private static function usageTraffic(): string
    {
        $count = 0;
        $suspended = 0;
        $failed = 0;
        $period = date('Y-m');
        foreach (self::hostings() as $hosting) {
            try {
                $server = Server::find((int) $hosting['server_id']);
                if ($server === null) {
                    continue;
                }
                $panel = Panel::make($server);
                $result = $panel->siteLogs((string) $hosting['site_name']);
                if (!$result['ok']) {
                    $failed++;
                    continue;
                }
                $log = (string) ($result['data']['msg'] ?? '');
                $lines = array_values(array_filter(array_map('trim', explode("\n", $log))));
                $marker = (string) ($hosting['traffic_marker'] ?? '');
                $storedPeriod = (string) ($hosting['traffic_period'] ?? '');
                $startIndex = 0;
                if ($storedPeriod !== $period) {
                    // 新的流量周期：从当前日志重新统计，避免沿用上月 marker
                    $marker = '';
                } elseif ($marker !== '') {
                    $found = array_search($marker, $lines, true);
                    $startIndex = $found === false ? 0 : $found + 1;
                }
                $bytes = 0;
                for ($i = $startIndex, $n = count($lines); $i < $n; $i++) {
                    if (preg_match('/"\s+(\d{3})\s+(\d+)(?:\s|$)/', $lines[$i], $m)) {
                        $bytes += (int) $m[2];
                    }
                }
                $addMb = $bytes / 1048576;
                $used = (float) $hosting['traffic_used'];
                if ($storedPeriod !== $period) {
                    $used = 0;
                }
                $used = round($used + $addMb, 4);
                $newMarker = $lines === [] ? $marker : end($lines);
                Hosting::update((int) $hosting['id'], [
                    'traffic_used' => $used,
                    'traffic_period' => $period,
                    'traffic_marker' => $newMarker,
                    'last_synced_at' => now(),
                ]);
                self::snapshot((int) $hosting['id'], null, null, $used);
                $count++;
                if ($used > (float) $hosting['traffic_gb'] * 1024) {
                    if ($hosting['status'] === 'active') {
                        self::quotaSuspend($hosting);
                        $suspended++;
                    }
                } elseif ($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'quota') {
                    self::maybeResume($hosting, ['traffic_used' => $used, 'traffic_period' => $period]);
                }
            } catch (Throwable) {
                $failed++;
            }
        }
        $message = "流量统计完成：{$count} 台，超额暂停 {$suspended} 台" . ($failed ? "，失败 {$failed} 台" : '');
        self::markJob('usage_traffic', 'success', $message);
        return $message;
    }

    private static function trafficReset(): string
    {
        $count = Database::execute(
            'UPDATE `sky_hostings` SET `traffic_used` = 0, `traffic_period` = ?, `traffic_marker` = NULL WHERE `status` <> ?',
            [date('Y-m'), 'terminated']
        );
        foreach (self::hostings() as $hosting) {
            if ($hosting['status'] === 'suspended' && $hosting['suspend_reason'] === 'quota') {
                self::maybeResume($hosting, []);
            }
        }
        $message = "本月流量已清零，共重置 {$count} 台主机";
        self::markJob('traffic_reset', 'success', $message);
        return $message;
    }

    private static function expiryCheck(): string
    {
        $count = 0;
        foreach (self::hostings() as $hosting) {
            if ($hosting['expiry_date'] === null || $hosting['expiry_date'] === '') {
                continue;
            }
            if ($hosting['expiry_date'] >= date('Y-m-d')) {
                continue;
            }
            if ($hosting['status'] === 'active') {
                self::quotaSuspend($hosting, 'expiry');
                $count++;
            } elseif ($hosting['status'] === 'suspended' && $hosting['suspend_reason'] !== 'expiry') {
                Hosting::update((int) $hosting['id'], ['suspend_reason' => 'expiry']);
            }
        }
        $message = "到期检查完成：新暂停 {$count} 台已到期主机";
        self::markJob('expiry_check', 'success', $message);
        return $message;
    }

    private static function hostings(): array
    {
        return Database::all("SELECT * FROM `sky_hostings` WHERE `status` IN ('active', 'suspended')");
    }

    private static function quotaSuspend(array $hosting, string $reason = 'quota'): void
    {
        try {
            $panel = Panel::forHosting($hosting);
            if (!empty($hosting['bt_site_id'])) {
                $panel->stopSite((string) $hosting['bt_site_id'], (string) $hosting['site_name']);
                if (!empty($hosting['ftp_id'])) {
                    $panel->setFtpStatus((string) $hosting['ftp_id'], (string) $hosting['ftp_user'], '0');
                }
            }
        } catch (Throwable) {
        }
        Hosting::update((int) $hosting['id'], ['status' => 'suspended', 'suspend_reason' => $reason]);
        \App\Core\Audit::log('hosting.quota_suspend', '资源超限暂停 ' . $hosting['username'], ['reason' => $reason], 'system', 'monitor', (string) $hosting['username']);
    }

    private static function maybeResume(array $hosting, array $fresh): void
    {
        $merged = array_merge($hosting, $fresh);
        if ($merged['expiry_date'] !== null && $merged['expiry_date'] < date('Y-m-d')) {
            return;
        }
        if ((float) $merged['web_used'] > (float) $merged['web_mb']) {
            return;
        }
        if ((float) $merged['db_used'] > (float) $merged['db_mb']) {
            return;
        }
        if ((float) $merged['traffic_used'] > (float) $merged['traffic_gb'] * 1024) {
            return;
        }
        try {
            $panel = Panel::forHosting($merged);
            if (!empty($merged['bt_site_id'])) {
                $panel->startSite((string) $merged['bt_site_id'], (string) $merged['site_name']);
                if (!empty($merged['ftp_id'])) {
                    $panel->setFtpStatus((string) $merged['ftp_id'], (string) $merged['ftp_user'], '1');
                }
            }
            Hosting::update((int) $merged['id'], ['status' => 'active', 'suspend_reason' => null]);
            \App\Core\Audit::log('hosting.quota_resume', '资源恢复正常，自动恢复 ' . $merged['username'], null, 'system', 'monitor', (string) $merged['username']);
        } catch (Throwable) {
        }
    }

    private static function snapshot(int $hostingId, ?float $web, ?float $db, ?float $traffic): void
    {
        $today = date('Y-m-d');
        $existing = Database::first('SELECT * FROM `sky_usage_snapshots` WHERE `hosting_id` = ? AND `recorded_at` = ?', [$hostingId, $today]);
        if ($existing) {
            Database::update('sky_usage_snapshots', [
                'web_mb' => $web ?? $existing['web_mb'],
                'db_mb' => $db ?? $existing['db_mb'],
                'traffic_mb' => $traffic ?? $existing['traffic_mb'],
            ], '`id` = ?', [$existing['id']]);
        } else {
            Database::insert('sky_usage_snapshots', [
                'hosting_id' => $hostingId,
                'web_mb' => $web ?? 0,
                'db_mb' => $db ?? 0,
                'traffic_mb' => $traffic ?? 0,
                'recorded_at' => $today,
            ]);
        }
    }

    private static function parseSize(string $size): float
    {
        $size = trim(strtoupper($size));
        if (preg_match('/([\d.]+)\s*(TB|GB|MB|KB|B)/', $size, $m)) {
            $value = (float) $m[1];
            return match ($m[2]) {
                'TB' => $value * 1024 * 1024,
                'GB' => $value * 1024,
                'MB' => $value,
                'KB' => $value / 1024,
                default => $value / 1048576,
            };
        }
        return (float) $size / 1048576;
    }

    private static function markJob(string $name, string $status, string $message): void
    {
        $job = Database::first('SELECT * FROM `sky_jobs` WHERE `name` = ?', [$name]);
        if ($job) {
            Database::update('sky_jobs', [
                'last_run_at' => now(),
                'last_status' => $status,
                'last_message' => mb_substr($message, 0, 2000),
                'run_count' => (int) $job['run_count'] + 1,
            ], '`id` = ?', [$job['id']]);
        } else {
            Database::insert('sky_jobs', [
                'name' => $name,
                'last_run_at' => now(),
                'last_status' => $status,
                'last_message' => mb_substr($message, 0, 2000),
                'run_count' => 1,
            ]);
        }
        if ($name === 'usage_web' || $name === 'usage_db' || $name === 'usage_traffic') {
            \App\Core\Settings::set('usage_last_run_at', now());
        }
    }
}
