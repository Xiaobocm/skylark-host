<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Models\Domain;
use App\Services\HostingService;
use App\Services\Panel;
use App\Services\ServiceException;
use Throwable;

final class DomainController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $domains = Domain::forHosting((int) $this->hosting['id']);
        $this->render('user/domains', [
            'pageTitle' => '域名管理',
            'activeNav' => 'domains',
            'domains' => $domains,
            'domainLimit' => (int) $this->hosting['domain_limit'],
        ], $request);
    }

    public function add(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $domain = strtolower(trim((string) $request->input('domain', '')));
        $domain = (string) preg_replace('#^https?://#i', '', $domain);
        $domain = rtrim($domain, '/');
        try {
            if (!HostingService::isDomain($domain) || mb_strlen($domain) > 191) {
                throw new ServiceException('请输入正确的域名，例如 example.com');
            }
            $limit = (int) $this->hosting['domain_limit'];
            $count = Domain::countForHosting((int) $this->hosting['id']);
            if ($limit > 0 && $count >= $limit) {
                throw new ServiceException('域名绑定数已达上限（' . $limit . ' 个）');
            }
            if (Domain::findByDomain($domain) !== null) {
                throw new ServiceException('该域名已被其他主机绑定');
            }
            $panel = Panel::make($this->server());
            $result = $panel->addDomain((string) $this->hosting['bt_site_id'], (string) $this->hosting['site_name'], $domain);
            if (!$result['ok']) {
                throw new ServiceException($result['msg'] ?: '宝塔添加域名失败');
            }
            Domain::add((int) $this->hosting['id'], $domain, false);
            Audit::log('domain.add', '绑定域名 ' . $domain, null, null, null, (string) $this->hosting['username']);
            flash_message('success', '域名 ' . $domain . ' 已绑定，请确保 DNS 已解析到本节点');
        } catch (Throwable $e) {
            flash_message('error', '绑定失败：' . $e->getMessage());
        }
        Response::redirect('/user/domains' . $this->hostingParam());
    }

    public function remove(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $domain = strtolower(trim((string) $request->input('domain', '')));
        $domains = Domain::forHosting((int) $this->hosting['id']);
        $target = null;
        foreach ($domains as $item) {
            if ($item['domain'] === $domain) {
                $target = $item;
                break;
            }
        }
        try {
            if ($target === null) {
                throw new ServiceException('域名不存在');
            }
            if ((int) $target['is_primary'] === 1) {
                throw new ServiceException('主域名不能删除');
            }
            $panel = Panel::make($this->server());
            $result = $panel->deleteDomain((string) $this->hosting['bt_site_id'], (string) $this->hosting['site_name'], $domain);
            if (!$result['ok']) {
                throw new ServiceException($result['msg'] ?: '宝塔删除域名失败');
            }
            Domain::remove((int) $this->hosting['id'], $domain);
            Audit::log('domain.remove', '解绑域名 ' . $domain, null, null, null, (string) $this->hosting['username']);
            flash_message('success', '域名已解绑');
        } catch (Throwable $e) {
            flash_message('error', '解绑失败：' . $e->getMessage());
        }
        Response::redirect('/user/domains' . $this->hostingParam());
    }

    public function sync(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        try {
            $panel = Panel::make($this->server());
            $result = $panel->siteDomains((string) $this->hosting['bt_site_id']);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            $data = $result['data'] ?? [];
            $list = $data['domains'] ?? $data['data'] ?? [];
            $names = [];
            foreach ($list as $item) {
                $name = is_array($item) ? (string) ($item['name'] ?? '') : (string) $item;
                if ($name !== '') {
                    $names[] = strtolower($name);
                }
            }
            $existing = Domain::forHosting((int) $this->hosting['id']);
            $existingNames = array_column($existing, 'domain');
            foreach (array_diff($names, $existingNames) as $name) {
                if (Domain::findByDomain($name) === null && mb_strlen($name) <= 191) {
                    Domain::add((int) $this->hosting['id'], $name, false);
                }
            }
            flash_message('success', '域名已同步，共 ' . count($names) . ' 个');
        } catch (Throwable $e) {
            flash_message('error', '同步失败：' . $e->getMessage());
        }
        Response::redirect('/user/domains' . $this->hostingParam());
    }
}
