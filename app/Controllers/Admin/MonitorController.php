<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\ServiceMonitor;
use App\Services\UsageMonitor;

final class MonitorController
{
    public function index(Request $request): void
    {
        View::render('admin/monitor/index', [
            'pageTitle' => '监控与任务',
            'activeNav' => 'monitor',
            'breadcrumbs' => [['label' => '基础设施'], ['label' => '监控与任务']],
            'jobs' => Database::all('SELECT * FROM `sky_jobs` ORDER BY `id` ASC'),
            'cronUrl' => app_url() . '/cron.php?token=' . setting('cron_token', ''),
            'legacyUrl' => app_url() . '/jk.php?my=' . setting('api_key', '') . '&gn=',
            'lastRun' => setting('usage_last_run_at', ''),
            'quotaSuspended' => Database::all(
                "SELECT h.*, s.`name` AS server_name FROM `sky_hostings` h LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
                 WHERE h.`status` = 'suspended' AND h.`suspend_reason` = 'quota' ORDER BY h.`id` DESC LIMIT 20"
            ),
        ], 'layouts/admin');
    }

    public function run(Request $request): void
    {
        Csrf::require();
        $task = (string) $request->input('task', 'all');
        if (!in_array($task, ['all', 'usage_web', 'usage_db', 'usage_traffic', 'traffic_reset', 'expiry_check', 'service_check'], true)) {
            flash_message('error', '未知任务');
            Response::redirect('/admin/monitor');
        }
        if ($task === 'service_check') {
            $serviceResult = ServiceMonitor::run();
            Audit::log('monitor.run', '手动执行服务可用检测', ['message' => $serviceResult['message']]);
            flash_message($serviceResult['ok'] ? 'success' : 'warning', $serviceResult['message']);
            Response::redirect('/admin/services');
        }
        $result = UsageMonitor::run($task);
        $message = $result['message'];
        $ok = $result['ok'];
        if ($task === 'all') {
            $serviceResult = ServiceMonitor::run();
            $message .= "\n" . $serviceResult['message'];
            $ok = $ok && $serviceResult['ok'];
        }
        Audit::log('monitor.run', '手动执行监控任务 ' . $task, ['message' => $message]);
        flash_message($ok ? 'success' : 'warning', $message);
        Response::redirect('/admin/monitor');
    }
}
