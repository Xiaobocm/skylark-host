<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\View;
use App\Models\Hosting;
use App\Models\Server;

final class DashboardController
{
    public function index(Request $request): void
    {
        $counts = Hosting::counts();
        $clientCount = (int) Database::value('SELECT COUNT(*) FROM `sky_clients`');
        $servers = Server::withStats();
        $activeServers = count(array_filter($servers, static fn ($s) => $s['status'] === 'active'));

        $today = date('Y-m-d');
        $expiring = Hosting::expiringSoon((int) setting('expiry_notice_days', 7), 6);

        $recentHostings = Database::all(
            "SELECT h.*, s.`name` AS server_name, c.`username` AS client_username
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             LEFT JOIN `sky_clients` c ON c.`id` = h.`client_id`
             WHERE h.`status` <> 'terminated'
             ORDER BY h.`id` DESC LIMIT 6"
        );

        $recentLogs = Database::all('SELECT * FROM `sky_audit_logs` ORDER BY `id` DESC LIMIT 8');

        $usage = Database::first(
            'SELECT COALESCE(SUM(`web_used`),0) AS web_used, COALESCE(SUM(`db_used`),0) AS db_used,
                    COALESCE(SUM(`traffic_used`),0) AS traffic_used,
                    COALESCE(SUM(`web_mb`),0) AS web_total, COALESCE(SUM(`db_mb`),0) AS db_total,
                    COALESCE(SUM(`traffic_gb`),0) AS traffic_total
             FROM `sky_hostings` WHERE `status` <> ?',
            ['terminated']
        );

        $topUsage = Database::all(
            "SELECT h.*, s.`name` AS server_name,
                    CASE WHEN h.`web_mb` > 0 THEN h.`web_used` / h.`web_mb` ELSE 0 END AS web_ratio
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             WHERE h.`status` <> 'terminated'
             ORDER BY web_ratio DESC LIMIT 5"
        );

        $start = date('Y-m-01', strtotime('-11 months'));
        $monthlyRows = Database::all(
            'SELECT substr(`created_at`, 1, 7) AS ym, COUNT(*) AS total
             FROM `sky_hostings` WHERE `created_at` >= ? GROUP BY substr(`created_at`, 1, 7)',
            [$start . ' 00:00:00']
        );
        $monthlyMap = [];
        foreach ($monthlyRows as $row) {
            $monthlyMap[$row['ym']] = (int) $row['total'];
        }
        $chartLabels = [];
        $chartValues = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime('-' . $i . ' months'));
            $chartLabels[] = date('n月', strtotime($month . '-01'));
            $chartValues[] = $monthlyMap[$month] ?? 0;
        }

        $apiCalls24h = (int) Database::value(
            'SELECT COUNT(*) FROM `sky_api_logs` WHERE `created_at` >= ?',
            [date('Y-m-d H:i:s', time() - 86400)]
        );
        $apiCalls7d = Database::all(
            "SELECT substr(`created_at`, 1, 10) AS day, COUNT(*) AS total
             FROM `sky_api_logs` WHERE `created_at` >= ? GROUP BY substr(`created_at`, 1, 10)",
            [date('Y-m-d', strtotime('-6 days')) . ' 00:00:00']
        );

        $jobs = Database::all('SELECT * FROM `sky_jobs` ORDER BY `id` ASC');

        View::render('admin/dashboard', [
            'pageTitle' => '仪表盘',
            'activeNav' => 'dashboard',
            'breadcrumbs' => [['label' => '概览'], ['label' => '仪表盘']],
            'counts' => $counts,
            'clientCount' => $clientCount,
            'servers' => $servers,
            'activeServers' => $activeServers,
            'expiring' => $expiring,
            'recentHostings' => $recentHostings,
            'recentLogs' => $recentLogs,
            'usage' => $usage,
            'topUsage' => $topUsage,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'apiCalls24h' => $apiCalls24h,
            'jobs' => $jobs,
            'today' => $today,
        ], 'layouts/admin');
    }
}
