<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\View;
use App\Models\Server;

final class IntegrationController
{
    public function index(Request $request): void
    {
        View::render('admin/integration/index', [
            'pageTitle' => '对接文档',
            'activeNav' => 'integration',
            'breadcrumbs' => [['label' => '系统'], ['label' => '对接文档']],
            'servers' => Server::all(),
            'apiKey' => (string) setting('api_key', ''),
            'apiEnabled' => setting_bool('api_enabled'),
            'endpoint' => app_url() . '/api/api.php',
            'apiLogs' => Database::all('SELECT * FROM `sky_api_logs` ORDER BY `id` DESC LIMIT 12'),
        ], 'layouts/admin');
    }
}
