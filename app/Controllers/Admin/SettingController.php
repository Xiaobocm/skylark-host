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
        $accent = trim((string) $request->input('default_accent', '#6750A4'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $accent)) {
            $accent = '#6750A4';
        }
        $webhookUrl = trim((string) $request->input('alert_webhook_url', ''));
        if ($webhookUrl !== '' && !preg_match('#^https?://#i', $webhookUrl)) {
            flash_message('error', '告警 Webhook 地址必须以 http:// 或 https:// 开头');
            Response::redirect('/admin/settings?tab=general');
        }
        Settings::setMany([
            'site_name' => mb_substr(trim((string) $request->input('site_name', 'SkyLark')), 0, 64) ?: 'SkyLark',
            'site_tagline' => mb_substr(trim((string) $request->input('site_tagline', '')), 0, 191),
            'footer_text' => mb_substr(trim((string) $request->input('footer_text', '')), 0, 191),
            'support_contact' => mb_substr(trim((string) $request->input('support_contact', '')), 0, 128),
            'panel_announcement' => mb_substr(trim((string) $request->input('panel_announcement', '')), 0, 2000),
            'default_theme' => $request->input('default_theme') === 'dark' ? 'dark' : 'light',
            'default_ui' => $request->input('default_ui') === 'winui' ? 'winui' : 'md3',
            'default_accent' => strtoupper($accent),
            'public_status_enabled' => $request->boolean('public_status_enabled') ? '1' : '0',
            'alert_webhook_enabled' => $request->boolean('alert_webhook_enabled') ? '1' : '0',
            'alert_webhook_url' => mb_substr($webhookUrl, 0, 255),
        ]);
        Audit::log('settings.general', '更新站点设置');
        flash_message('success', '站点设置已保存');
        Response::redirect('/admin/settings?tab=general');
    }

    public function saveApi(Request $request): void
    {
        Csrf::require();
        $apiKey = trim((string) $request->input('api_key', ''));
        $whitelistRaw = trim((string) $request->input('api_ip_whitelist', ''));
        $whitelist = [];
        foreach (array_filter(array_map('trim', preg_split('/[\s,]+/', $whitelistRaw) ?: [])) as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                flash_message('error', 'IP 白名单包含无效 IP：' . $ip);
                Response::redirect('/admin/settings?tab=api');
            }
            $whitelist[] = $ip;
        }
        $cronToken = trim((string) $request->input('cron_token', ''));
        if ($cronToken !== '' && !preg_match('/^[A-Za-z0-9_\-]{8,128}$/', $cronToken)) {
            flash_message('error', '监控 Token 需为 8-128 位字母、数字、下划线或短横线');
            Response::redirect('/admin/settings?tab=api');
        }
        Settings::setMany([
            'api_enabled' => $request->boolean('api_enabled') ? '1' : '0',
            'api_key' => mb_substr($apiKey, 0, 128),
            'api_ip_whitelist' => implode("\n", $whitelist),
            'cron_token' => $cronToken,
        ]);
        Audit::log('settings.api', '更新 API 设置');
        flash_message('success', 'API 设置已保存');
        Response::redirect('/admin/settings?tab=api');
    }

    public function saveProvisioning(Request $request): void
    {
        Csrf::require();
        $defaultPhp = trim((string) $request->input('default_php', '8.2'));
        if (!preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $defaultPhp)) {
            flash_message('error', '默认 PHP 版本格式不正确');
            Response::redirect('/admin/settings?tab=provisioning');
        }
        $versions = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('php_versions', '')))));
        $versions = array_values(array_unique(array_filter($versions, static fn ($v) => (bool) preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $v))));
        if ($versions === []) {
            $versions = ['7.4', '8.0', '8.1', '8.2', '8.3', '8.4'];
        }
        $phpmyadmin = trim((string) $request->input('phpmyadmin_url', ''));
        if ($phpmyadmin !== '' && !preg_match('#^https?://#i', $phpmyadmin)) {
            flash_message('error', 'phpMyAdmin 地址必须以 http:// 或 https:// 开头');
            Response::redirect('/admin/settings?tab=provisioning');
        }
        Settings::setMany([
            'default_php' => $defaultPhp,
            'php_versions' => implode(',', $versions),
            'expiry_notice_days' => min(365, max(1, $request->integer('expiry_notice_days', 7))),
            'phpmyadmin_url' => mb_substr($phpmyadmin, 0, 255),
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
        $token = Settings::get('cron_token', '');
        if ($token === '') {
            Settings::set('cron_token', random_str(32));
        }
        Settings::set('api_key', $key);
        Audit::log('settings.api_key', '重新生成 API 密钥');
        flash_message('success', '新的 API 密钥已生成，请同步更新财务系统配置');
        Response::redirect('/admin/settings?tab=api');
    }
}
