<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\View;

final class SettingController
{
    public function index(Request $request): void
    {
        $tab = (string) $request->query('tab', 'general');
        if (!in_array($tab, ['general', 'api', 'provisioning', 'security'], true)) {
            $tab = 'general';
        }
        View::render('admin/settings/index', [
            'pageTitle' => '系统设置',
            'activeNav' => 'settings',
            'breadcrumbs' => [['label' => '系统'], ['label' => '系统设置']],
            'tab' => $tab,
            'settings' => Settings::all(),
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
        ], 'layouts/admin');
    }

    public function saveGeneral(Request $request): void
    {
        Csrf::require();
        Settings::setMany([
            'site_name' => trim((string) $request->input('site_name', 'SkyLark')),
            'site_tagline' => trim((string) $request->input('site_tagline', '')),
            'footer_text' => trim((string) $request->input('footer_text', '')),
            'support_contact' => trim((string) $request->input('support_contact', '')),
            'panel_announcement' => trim((string) $request->input('panel_announcement', '')),
            'default_theme' => $request->input('default_theme') === 'dark' ? 'dark' : 'light',
        ]);
        Audit::log('settings.general', '更新站点设置');
        flash_message('success', '站点设置已保存');
        Response::redirect('/admin/settings?tab=general');
    }

    public function saveApi(Request $request): void
    {
        Csrf::require();
        Settings::setMany([
            'api_enabled' => $request->boolean('api_enabled') ? '1' : '0',
            'api_key' => trim((string) $request->input('api_key', '')),
            'api_ip_whitelist' => trim((string) $request->input('api_ip_whitelist', '')),
            'cron_token' => trim((string) $request->input('cron_token', '')),
        ]);
        Audit::log('settings.api', '更新 API 设置');
        flash_message('success', 'API 设置已保存');
        Response::redirect('/admin/settings?tab=api');
    }

    public function saveProvisioning(Request $request): void
    {
        Csrf::require();
        Settings::setMany([
            'default_php' => trim((string) $request->input('default_php', '8.2')),
            'php_versions' => trim((string) $request->input('php_versions', '7.4,8.0,8.1,8.2,8.3')),
            'expiry_notice_days' => max(1, $request->integer('expiry_notice_days', 7)),
            'phpmyadmin_url' => trim((string) $request->input('phpmyadmin_url', '')),
        ]);
        Audit::log('settings.provisioning', '更新开通设置');
        flash_message('success', '开通设置已保存');
        Response::redirect('/admin/settings?tab=provisioning');
    }

    public function saveSecurity(Request $request): void
    {
        Csrf::require();
        Settings::setMany([
            'login_captcha' => $request->boolean('login_captcha') ? '1' : '0',
        ]);
        Audit::log('settings.security', '更新安全设置');
        flash_message('success', '安全设置已保存');
        Response::redirect('/admin/settings?tab=security');
    }

    public function generateApiKey(Request $request): void
    {
        Csrf::require();
        $key = 'sky_' . random_str(40);
        Settings::set('api_key', $key);
        Audit::log('settings.api_key', '重新生成 API 密钥');
        flash_message('success', '新的 API 密钥已生成，请同步更新财务系统配置');
        Response::redirect('/admin/settings?tab=api');
    }
}
