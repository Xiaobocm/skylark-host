<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\View;
use App\Services\ServiceMonitor;

final class ServiceController
{
    public function index(Request $request): void
    {
        $state = ServiceMonitor::latestState();
        View::render('admin/services/index', [
            'pageTitle' => t('services.title'),
            'pageSubtitle' => t('services.sub'),
            'activeNav' => 'services',
            'breadcrumbs' => [['label' => '基础设施'], ['label' => t('services.title')]],
            'state' => $state,
            'incidents' => ServiceMonitor::incidents(20, 7),
            'publicEnabled' => ServiceMonitor::publicEnabled(),
            'statusUrl' => app_url() . '/status',
            'webhookEnabled' => Settings::bool('alert_webhook_enabled', false),
            'webhookUrl' => (string) Settings::get('alert_webhook_url', ''),
            'lastCheck' => (string) Settings::get('service_last_check_at', ''),
            'pageActions' => '<form action="' . url('/admin/services/check') . '" method="post">' . csrf_field()
                . '<button class="btn btn-primary" type="submit">' . icon('refresh', 16) . ' ' . t('services.check_now') . '</button></form>',
        ], 'layouts/admin');
    }

    public function check(Request $request): void
    {
        Csrf::require();
        $result = ServiceMonitor::run();
        Audit::log('services.check', '手动执行服务可用检测', ['ok' => $result['ok'], 'failed' => $result['failed']]);
        flash_message($result['ok'] ? 'success' : 'warning', $result['message']);
        Response::redirect('/admin/services');
    }
}
