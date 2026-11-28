<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Services\Panel;
use App\Services\ServiceException;
use Throwable;

final class SslController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $cert = '';
        $key = '';
        $notAfter = '';
        $warning = '';
        try {
            $panel = Panel::make($this->server());
            $result = $panel->getSsl((string) $this->hosting['site_name']);
            if ($result['ok']) {
                $cert = (string) ($result['data']['cert'] ?? '');
                $key = (string) ($result['data']['key'] ?? '');
                $notAfter = (string) ($result['data']['notAfter'] ?? '');
            }
        } catch (Throwable $e) {
            $warning = $e->getMessage();
        }
        $this->render('user/ssl', [
            'pageTitle' => 'SSL 证书',
            'activeNav' => 'ssl',
            'domains' => \App\Models\Domain::forHosting((int) $this->hosting['id']),
            'cert' => $cert,
            'hasCert' => trim($cert) !== '',
            'notAfter' => $notAfter,
            'warning' => $warning,
        ], $request);
    }

    public function apply(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        try {
            $domains = \App\Models\Domain::forHosting((int) $this->hosting['id']);
            $names = array_values(array_map(static fn ($d) => (string) $d['domain'], $domains));
            if ($names === []) {
                throw new ServiceException('请先绑定域名后再申请证书');
            }
            $panel = Panel::make($this->server());
            $result = $panel->applyLet((int) $this->hosting['bt_site_id'], $names, (string) $this->hosting['site_name']);
            if (!$result['ok']) {
                throw new ServiceException($result['msg'] ?: '证书申请失败，请确认域名已正确解析');
            }
            Audit::log('ssl.apply', '申请 Let\'s Encrypt 证书', ['domains' => $names], null, null, (string) $this->hosting['username']);
            flash_message('success', '证书申请成功，已自动部署并开启 SSL');
        } catch (Throwable $e) {
            flash_message('error', '申请失败：' . $e->getMessage());
        }
        Response::redirect('/user/ssl' . $this->hostingParam());
    }

    public function forceHttps(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        try {
            $panel = Panel::make($this->server());
            $result = $panel->httpToHttps((string) $this->hosting['site_name'], $request->boolean('enable'));
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('ssl.https', $request->boolean('enable') ? '开启强制 HTTPS' : '关闭强制 HTTPS', null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'HTTPS 跳转设置已更新');
        } catch (Throwable $e) {
            flash_message('error', '设置失败：' . $e->getMessage());
        }
        Response::redirect('/user/ssl' . $this->hostingParam());
    }

    public function close(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        try {
            $panel = Panel::make($this->server());
            $result = $panel->closeSsl((string) $this->hosting['site_name']);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('ssl.close', '关闭 SSL', null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'SSL 已关闭');
        } catch (Throwable $e) {
            flash_message('error', '关闭失败：' . $e->getMessage());
        }
        Response::redirect('/user/ssl' . $this->hostingParam());
    }
}
