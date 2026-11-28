<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Database;
use App\Core\Request;
use App\Services\Panel;
use Throwable;

final class LogController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $tab = $request->query('tab', 'access') === 'actions' ? 'actions' : 'access';
        $lines = [];
        $error = '';
        if ($tab === 'access') {
            try {
                $panel = Panel::make($this->server());
                $result = $panel->siteLogs((string) $this->hosting['site_name']);
                if ($result['ok']) {
                    $raw = (string) ($result['data']['msg'] ?? '');
                    $lines = array_slice(array_reverse(array_filter(array_map('trim', explode("\n", $raw)))), 0, 200);
                } else {
                    $error = $result['msg'];
                }
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        } else {
            $lines = Database::all(
                "SELECT `action`, `summary`, `ip`, `created_at` FROM `sky_audit_logs`
                 WHERE `actor_type` = 'client' AND `actor` = ? OR `target` = ?
                 ORDER BY `id` DESC LIMIT 100",
                [auth_client()['username'], $this->hosting['username']]
            );
        }
        $this->render('user/logs', [
            'pageTitle' => '访问日志',
            'activeNav' => 'logs',
            'tab' => $tab,
            'lines' => $lines,
            'error' => $error,
        ], $request);
    }
}
