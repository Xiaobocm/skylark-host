<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\ServiceMonitor;

final class StatusController
{
    public function index(Request $request): void
    {
        if (!ServiceMonitor::publicEnabled()) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => '404'], 'layouts/blank');
            return;
        }
        $summary = ServiceMonitor::publicSummary();
        if ((string) $request->query('format', '') === 'json') {
            Response::json(['code' => 200, 'msg' => 'OK', 'data' => $summary]);
        }
        View::render('status/index', [
            'pageTitle' => t('status.title'),
            'summary' => $summary,
            'bodyClass' => 'status-page',
        ], 'layouts/blank');
    }
}
