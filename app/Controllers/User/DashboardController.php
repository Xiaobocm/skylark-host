<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Database;
use App\Core\Request;
use App\Models\Domain;
use App\Models\Hosting;

final class DashboardController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request, false);
        $this->hostings = Hosting::forClient((int) auth_client()['id']);
        $usageRows = [];
        $audit = [];
        $domains = [];
        if ($this->hosting !== null) {
            $usageRows = Database::all(
                'SELECT * FROM `sky_usage_snapshots` WHERE `hosting_id` = ? ORDER BY `recorded_at` DESC LIMIT 14',
                [(int) $this->hosting['id']]
            );
            $usageRows = array_reverse($usageRows);
            $audit = Database::all(
                'SELECT * FROM `sky_audit_logs` WHERE `target` = ? ORDER BY `id` DESC LIMIT 6',
                [(string) $this->hosting['username']]
            );
            $domains = Domain::forHosting((int) $this->hosting['id']);
        }
        $this->render('user/dashboard', [
            'pageTitle' => '控制台',
            'activeNav' => 'overview',
            'usageRows' => $usageRows,
            'audit' => $audit,
            'domains' => $domains,
            'announcement' => setting('panel_announcement', ''),
        ], $request);
    }
}
