<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Settings;
use App\Services\ServiceMonitor;
use App\Services\UsageMonitor;

final class CronController
{
    public function run(): void
    {
        $token = (string) ($_GET['token'] ?? $_GET['my'] ?? '');
        $expected = (string) Settings::get('cron_token', '');
        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            http_response_code(403);
            echo 'cron token error';
            return;
        }
        $task = (string) ($_GET['task'] ?? 'all');
        if (!in_array($task, ['all', 'usage_web', 'usage_db', 'usage_traffic', 'traffic_reset', 'expiry_check', 'service_check'], true)) {
            http_response_code(400);
            echo 'unknown task';
            return;
        }
        header('Content-Type: text/plain; charset=utf-8');
        if ($task === 'service_check') {
            echo ServiceMonitor::run()['message'];
            return;
        }
        $result = UsageMonitor::run($task);
        $message = $result['message'];
        if ($task === 'all') {
            $message .= "\n" . ServiceMonitor::run()['message'];
        }
        echo $message;
    }

    public function legacy(): void
    {
        $key = (string) ($_GET['my'] ?? '');
        $expected = (string) Settings::get('api_key', '');
        if ($expected === '' || $key === '' || !hash_equals($expected, $key)) {
            echo '密钥错误';
            return;
        }
        $gn = (string) ($_GET['gn'] ?? '');
        $map = [
            'web' => 'usage_web',
            'sql' => 'usage_db',
            'fh' => 'usage_traffic',
            'fhq' => 'traffic_reset',
            'expiry' => 'expiry_check',
            'status' => 'service_check',
            'all' => 'all',
        ];
        if ($gn === 'ywjkdel') {
            echo '未使用主机清理功能已由新的资源监控策略替代，不再执行删除操作';
            return;
        }
        if (!isset($map[$gn])) {
            echo '该功能不存在！';
            return;
        }
        header('Content-Type: text/plain; charset=utf-8');
        if ($map[$gn] === 'service_check') {
            echo ServiceMonitor::run()['message'];
            return;
        }
        $result = UsageMonitor::run($map[$gn]);
        $message = $result['message'];
        if ($map[$gn] === 'all') {
            $message .= "\n" . ServiceMonitor::run()['message'];
        }
        echo $message;
    }
}
