<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Settings;
use App\Models\Server;
use Throwable;

/**
 * 服务可用性检测：面板内部服务（数据库 / 存储 / 计划任务）+ 所有启用的宝塔节点。
 * 每次检测结果写入 sky_service_checks，用于计算 24h 可用率、趋势与故障事件。
 */
final class ServiceMonitor
{
    private const RETENTION_DAYS = 14;
    private const CRON_STALE_MINUTES = 45;

    /** @return array<string, array{label:string, kind:string, server?:array}> */
    public static function definitions(): array
    {
        $list = [
            'panel.database' => ['label' => 'Database', 'kind' => 'internal'],
            'panel.storage' => ['label' => 'Storage', 'kind' => 'internal'],
            'panel.cron' => ['label' => 'Scheduler', 'kind' => 'internal'],
        ];
        try {
            foreach (Server::active() as $server) {
                $list['node.' . $server['id']] = [
                    'label' => 'Node · ' . $server['name'],
                    'kind' => 'node',
                    'server' => $server,
                ];
            }
        } catch (Throwable) {
        }
        return $list;
    }

    /** 执行一次完整检测并记录历史。 */
    public static function run(): array
    {
        $checks = self::executeChecks();
        $failed = [];
        foreach ($checks as $check) {
            try {
                Database::insert('sky_service_checks', [
                    'service' => $check['service'],
                    'label' => mb_substr($check['label'], 0, 128),
                    'ok' => $check['ok'] ? 1 : 0,
                    'latency_ms' => (int) $check['latency_ms'],
                    'message' => mb_substr($check['message'], 0, 250),
                    'checked_at' => now(),
                ]);
            } catch (Throwable) {
            }
            if (!$check['ok']) {
                $failed[] = $check;
            }
        }
        $now = now();
        try {
            Settings::set('service_last_check_at', $now);
            Database::execute(
                'DELETE FROM `sky_service_checks` WHERE `checked_at` < ?',
                [date('Y-m-d H:i:s', time() - self::RETENTION_DAYS * 86400)]
            );
        } catch (Throwable) {
        }
        self::notify($failed);
        $total = count($checks);
        $failCount = count($failed);
        $message = $failCount === 0
            ? "All {$total} services are operational"
            : "{$failCount} of {$total} services need attention";
        Audit::log('service.check', '执行服务可用检测', [
            'total' => $total,
            'failed' => $failCount,
            'services' => array_map(static fn (array $c): string => $c['service'], $failed),
        ], 'system', 'monitor');
        self::markJob($failCount === 0 ? 'success' : 'warning', $message);
        return [
            'ok' => $failCount === 0,
            'total' => $total,
            'failed' => $failCount,
            'checks' => $checks,
            'time' => $now,
            'message' => $message,
        ];
    }

    /** @return array<int, array{service:string,label:string,ok:bool,latency_ms:int,message:string}> */
    private static function executeChecks(): array
    {
        $results = [];

        // 1. Database
        $start = hrtime(true);
        try {
            Database::value('SELECT 1');
            $latency = (int) round((hrtime(true) - $start) / 1e6);
            $results[] = [
                'service' => 'panel.database',
                'label' => 'Database',
                'ok' => true,
                'latency_ms' => $latency,
                'message' => 'Connected · ' . strtoupper(Database::driver()),
            ];
        } catch (Throwable $e) {
            $results[] = [
                'service' => 'panel.database',
                'label' => 'Database',
                'ok' => false,
                'latency_ms' => 0,
                'message' => 'Database connection failed: ' . $e->getMessage(),
            ];
        }

        // 2. Storage
        $start = hrtime(true);
        $storage = BASE_PATH . '/storage';
        $dirs = [$storage, $storage . '/cache', $storage . '/logs', $storage . '/sessions'];
        $missing = [];
        foreach ($dirs as $dir) {
            if (!is_dir($dir) || !is_writable($dir)) {
                $missing[] = basename($dir);
            }
        }
        $results[] = [
            'service' => 'panel.storage',
            'label' => 'Storage',
            'ok' => $missing === [],
            'latency_ms' => (int) round((hrtime(true) - $start) / 1e6),
            'message' => $missing === [] ? 'Writable' : 'Not writable: ' . implode(', ', $missing),
        ];

        // 3. Scheduler heartbeat
        $lastRun = '';
        try {
            $lastRun = (string) Settings::get('usage_last_run_at', '');
            if ($lastRun === '') {
                $lastRun = (string) (Database::value('SELECT MAX(`last_run_at`) FROM `sky_jobs` WHERE `last_run_at` IS NOT NULL') ?? '');
            }
        } catch (Throwable) {
        }
        $stale = true;
        $cronMessage = 'Never executed yet';
        if ($lastRun !== '') {
            $ts = strtotime($lastRun);
            if ($ts !== false) {
                $minutes = (int) floor((time() - $ts) / 60);
                $stale = $minutes > self::CRON_STALE_MINUTES;
                $cronMessage = $minutes < 1 ? 'Just now' : ($minutes < 60 ? $minutes . ' min ago' : (int) floor($minutes / 60) . ' h ago');
            }
        }
        $results[] = [
            'service' => 'panel.cron',
            'label' => 'Scheduler',
            'ok' => !$stale,
            'latency_ms' => 0,
            'message' => $stale ? 'No heartbeat within ' . self::CRON_STALE_MINUTES . ' min (' . $cronMessage . ')' : 'Last run ' . $cronMessage,
        ];

        // 4. BT nodes
        try {
            $servers = Server::active();
        } catch (Throwable) {
            $servers = [];
        }
        foreach ($servers as $server) {
            $start = hrtime(true);
            try {
                $panel = Panel::make($server);
                $ping = $panel->ping();
                $ok = !empty($ping['ok']);
                $latency = (int) round((hrtime(true) - $start) / 1e6);
                $message = $ok ? 'Connected' : (string) ($ping['msg'] ?? 'Connection failed');
            } catch (Throwable $e) {
                $ok = false;
                $latency = 0;
                $message = $e->getMessage();
            }
            $label = 'Node · ' . $server['name'];
            $results[] = [
                'service' => 'node.' . $server['id'],
                'label' => $label,
                'ok' => $ok,
                'latency_ms' => $latency,
                'message' => $message,
            ];
            try {
                Server::update((int) $server['id'], [
                    'last_check_at' => now(),
                    'last_check_ok' => $ok ? 1 : 0,
                    'last_check_msg' => mb_substr($message, 0, 250),
                ]);
            } catch (Throwable) {
            }
        }

        return $results;
    }

    /** @return array{services: array<int, array<string,mixed>>, overall: string, counts: array{up:int,down:int,unknown:int,total:int}, checked_at: string} */
    public static function latestState(): array
    {
        $defs = self::definitions();
        $latest = [];
        try {
            $rows = Database::all(
                'SELECT c.* FROM `sky_service_checks` c
                 INNER JOIN (SELECT `service`, MAX(`id`) AS `max_id` FROM `sky_service_checks` GROUP BY `service`) m
                 ON c.`id` = m.`max_id`'
            );
            foreach ($rows as $row) {
                $latest[$row['service']] = $row;
            }
        } catch (Throwable) {
        }

        $services = [];
        $counts = ['up' => 0, 'down' => 0, 'unknown' => 0, 'total' => count($defs)];
        foreach ($defs as $key => $meta) {
            $row = $latest[$key] ?? null;
            $status = $row === null ? 'unknown' : ((int) $row['ok'] === 1 ? 'up' : 'down');
            $counts[$status]++;
            $services[] = [
                'service' => $key,
                'label' => (string) ($row['label'] ?? $meta['label']),
                'kind' => $meta['kind'],
                'status' => $status,
                'ok' => $status === 'up',
                'latency_ms' => $row === null ? null : (int) $row['latency_ms'],
                'message' => $row === null ? 'Not checked yet' : (string) $row['message'],
                'checked_at' => $row === null ? '' : (string) $row['checked_at'],
                'uptime_24h' => self::uptime($key, 24),
                'series' => self::series($key, 24),
            ];
        }

        $overall = 'unknown';
        if ($counts['up'] + $counts['down'] > 0) {
            if ($counts['down'] === 0) {
                $overall = 'operational';
            } elseif ($counts['up'] === 0) {
                $overall = 'outage';
            } else {
                $overall = 'degraded';
            }
        }

        return [
            'services' => $services,
            'overall' => $overall,
            'counts' => $counts,
            'checked_at' => (string) Settings::get('service_last_check_at', ''),
        ];
    }

    /** @return array{total:int, ok:int, percent: float|null} */
    public static function uptime(string $service, int $hours = 24): array
    {
        try {
            $row = Database::first(
                'SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN `ok` = 1 THEN 1 ELSE 0 END), 0) AS ok_count
                 FROM `sky_service_checks` WHERE `service` = ? AND `checked_at` >= ?',
                [$service, date('Y-m-d H:i:s', time() - $hours * 3600)]
            );
            $total = (int) ($row['total'] ?? 0);
            $ok = (int) ($row['ok_count'] ?? 0);
            return [
                'total' => $total,
                'ok' => $ok,
                'percent' => $total > 0 ? round($ok / $total * 100, 1) : null,
            ];
        } catch (Throwable) {
            return ['total' => 0, 'ok' => 0, 'percent' => null];
        }
    }

    /**
     * 最近 N 小时按小时聚合的可用状态（用于状态条）。
     * @return array<int, array{label:string, state:string}>
     */
    public static function series(string $service, int $hours = 24): array
    {
        $buckets = [];
        $startTs = strtotime(date('Y-m-d H:00:00', time() - ($hours - 1) * 3600));
        for ($i = 0; $i < $hours; $i++) {
            $ts = $startTs + $i * 3600;
            $buckets[date('Y-m-d H', $ts)] = ['label' => date('H:00', $ts), 'state' => 'none'];
        }
        try {
            $rows = Database::all(
                'SELECT `ok`, `checked_at` FROM `sky_service_checks` WHERE `service` = ? AND `checked_at` >= ? ORDER BY `id` ASC',
                [$service, date('Y-m-d H:i:s', $startTs)]
            );
            foreach ($rows as $row) {
                $key = date('Y-m-d H', strtotime((string) $row['checked_at']));
                if (!isset($buckets[$key])) {
                    continue;
                }
                if ((int) $row['ok'] === 0) {
                    $buckets[$key]['state'] = 'down';
                } elseif ($buckets[$key]['state'] !== 'down') {
                    $buckets[$key]['state'] = 'up';
                }
            }
        } catch (Throwable) {
        }
        return array_values($buckets);
    }

    /** @return array<int, array<string,mixed>> */
    public static function incidents(int $limit = 20, int $days = 7): array
    {
        $limit = max(1, min(100, $limit));
        try {
            return Database::all(
                'SELECT * FROM `sky_service_checks` WHERE `ok` = 0 AND `checked_at` >= ? ORDER BY `id` DESC LIMIT ' . $limit,
                [date('Y-m-d H:i:s', time() - $days * 86400)]
            );
        } catch (Throwable) {
            return [];
        }
    }

    /** 供公开状态页 / JSON 使用，隐藏敏感错误详情。 */
    public static function publicSummary(): array
    {
        $state = self::latestState();
        $services = [];
        foreach ($state['services'] as $svc) {
            $services[] = [
                'service' => $svc['service'],
                'label' => $svc['label'],
                'kind' => $svc['kind'],
                'status' => $svc['status'],
                'latency_ms' => $svc['latency_ms'],
                'uptime_24h' => $svc['uptime_24h']['percent'],
                'series' => $svc['series'],
                'last_checked' => $svc['checked_at'],
            ];
        }
        return [
            'overall' => $state['overall'],
            'counts' => $state['counts'],
            'services' => $services,
            'checked_at' => $state['checked_at'],
            'site_name' => (string) Settings::get('site_name', 'SkyLark Host'),
            'version' => \App\Core\App::VERSION,
        ];
    }

    public static function publicEnabled(): bool
    {
        return Settings::bool('public_status_enabled', true);
    }

    private static function markJob(string $status, string $message): void
    {
        try {
            $job = Database::first('SELECT * FROM `sky_jobs` WHERE `name` = ?', ['service_check']);
            if ($job) {
                Database::update('sky_jobs', [
                    'last_run_at' => now(),
                    'last_status' => $status,
                    'last_message' => mb_substr($message, 0, 2000),
                    'run_count' => (int) $job['run_count'] + 1,
                ], '`id` = ?', [$job['id']]);
            } else {
                Database::insert('sky_jobs', [
                    'name' => 'service_check',
                    'last_run_at' => now(),
                    'last_status' => $status,
                    'last_message' => mb_substr($message, 0, 2000),
                    'run_count' => 1,
                ]);
            }
        } catch (Throwable) {
        }
    }

    /** 服务异常时向 Webhook 推送（仅在异常集合发生变化时触发，避免重复刷屏）。 */
    private static function notify(array $failed): void
    {
        try {
            if (!Settings::bool('alert_webhook_enabled', false)) {
                return;
            }
            $url = trim((string) Settings::get('alert_webhook_url', ''));
            if ($url === '' || !preg_match('#^https?://#i', $url) || !function_exists('curl_init')) {
                return;
            }
            $signature = implode(',', array_map(static fn (array $c): string => (string) $c['service'], $failed));
            $parts = $signature === '' ? [] : explode(',', $signature);
            sort($parts);
            $signature = implode(',', $parts);
            $previous = (string) Settings::get('service_last_alert_sig', '');
            if ($signature === $previous) {
                return;
            }
            Settings::set('service_last_alert_sig', $signature);
            $siteName = (string) Settings::get('site_name', 'SkyLark Host');
            $recovered = $failed === [];
            $event = $recovered ? 'service.recovered' : 'service.alert';
            $text = $recovered
                ? '[' . $siteName . '] All monitored services are operational again.'
                : '[' . $siteName . '] ' . count($failed) . ' service(s) need attention: '
                    . implode('; ', array_map(static fn (array $c): string => $c['label'] . ' - ' . $c['message'], $failed));
            $payload = json_encode([
                'event' => $event,
                'site' => $siteName,
                'time' => now(),
                'text' => $text,
                'failed' => array_map(static fn (array $c): array => [
                    'service' => $c['service'],
                    'label' => $c['label'],
                    'message' => $c['message'],
                ], $failed),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: SkyLarkHost/' . \App\Core\App::VERSION],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (Throwable) {
        }
    }
}
