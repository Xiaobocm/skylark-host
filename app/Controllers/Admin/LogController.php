<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\View;

final class LogController
{
    public function index(Request $request): void
    {
        $tab = $request->query('tab', 'audit') === 'api' ? 'api' : 'audit';
        $query = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $table = $tab === 'api' ? 'sky_api_logs' : 'sky_audit_logs';

        $where = '1';
        $params = [];
        if ($query !== '') {
            if ($tab === 'api') {
                $where = '(action LIKE ? OR username LIKE ? OR server_code LIKE ? OR message LIKE ?)';
            } else {
                $where = '(summary LIKE ? OR actor LIKE ? OR action LIKE ? OR target LIKE ?)';
            }
            $like = '%' . $query . '%';
            $params = [$like, $like, $like, $like];
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM `{$table}` WHERE {$where}", $params);
        $pagination = paginate($total, $page, 20);
        $rows = Database::all(
            "SELECT * FROM `{$table}` WHERE {$where} ORDER BY `id` DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}",
            $params
        );

        View::render('admin/logs/index', [
            'pageTitle' => '操作日志',
            'activeNav' => 'logs',
            'breadcrumbs' => [['label' => '系统'], ['label' => '操作日志']],
            'tab' => $tab,
            'query' => $query,
            'rows' => $rows,
            'pagination' => $pagination,
        ], 'layouts/admin');
    }
}
