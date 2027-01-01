<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Crypto;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\Client;
use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Plan;
use App\Models\Server;
use App\Services\HostingService;
use App\Services\Panel;
use App\Services\ServiceException;
use Throwable;

final class HostingController
{
    public function index(Request $request): void
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'server_id' => (string) $request->query('server_id', ''),
            'expiring' => (string) $request->query('expiring', ''),
        ];
        $result = Hosting::paginate($filters, (int) $request->query('page', 1), 15);
        View::render('admin/hostings/index', [
            'pageTitle' => '主机管理',
            'activeNav' => 'hostings',
            'breadcrumbs' => [['label' => '业务'], ['label' => '主机管理']],
            'hostings' => $result['rows'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'servers' => Server::all(),
            'pageActions' => '<a class="btn btn-primary" href="' . url('/admin/hostings/create') . '">' . icon('plus', 16) . ' 开通主机</a>',
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        $plans = Plan::active();
        $selectedPlan = null;
        if ($request->query('plan')) {
            $selectedPlan = Plan::find((int) $request->query('plan'));
        }
        View::render('admin/hostings/form', [
            'pageTitle' => '开通主机',
            'activeNav' => 'hostings',
            'breadcrumbs' => [['label' => '主机管理', 'url' => '/admin/hostings'], ['label' => '开通主机']],
            'servers' => Server::active(),
            'plans' => $plans,
            'clients' => Database::all('SELECT `id`, `username`, `name` FROM `sky_clients` WHERE `status` = 1 ORDER BY `id` DESC LIMIT 300'),
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
            'selectedPlan' => $selectedPlan,
            'selectedClientId' => $request->integer('client_id'),
            'defaultPhp' => setting('default_php', '8.2'),
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        Csrf::require();
        $data = [
            'server_id' => $request->integer('server_id'),
            'client_id' => $request->integer('client_id'),
            'plan_id' => $request->integer('plan_id'),
            'username' => trim((string) $request->input('username', '')),
            'password' => (string) $request->input('password', ''),
            'web_mb' => $request->integer('web_mb', 1024),
            'db_mb' => $request->integer('db_mb', 256),
            'traffic_gb' => $request->integer('traffic_gb', 50),
            'domain_limit' => $request->integer('domain_limit', 5),
            'php_version' => trim((string) $request->input('php_version', '')),
            'expiry_date' => trim((string) $request->input('expiry_date', '')),
            'primary_domain' => trim((string) $request->input('primary_domain', '')),
            'client_name' => trim((string) $request->input('client_name', '')),
            'client_email' => trim((string) $request->input('client_email', '')),
            'remark' => trim((string) $request->input('remark', '')),
            'is_cdn' => $request->boolean('is_cdn') ? '1' : '0',
        ];
        if ($data['plan_id'] > 0) {
            $plan = Plan::find($data['plan_id']);
            if ($plan !== null) {
                $data['server_id'] = $data['server_id'] ?: (int) $plan['server_id'];
                $data['php_version'] = $data['php_version'] ?: (string) $plan['php_version'];
            }
        }
        $errors = Validator::validate($data, [
            'server_id' => 'required|integer',
            'username' => 'required|regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]{2,127}$/',
            'password' => 'required|min:6|max:64',
            'web_mb' => 'required|integer',
            'db_mb' => 'required|integer',
            'traffic_gb' => 'required|integer',
            'domain_limit' => 'required|integer',
            'client_email' => 'max:128|email',
            'remark' => 'max:255',
            'php_version' => 'max:16',
        ]);
        if ($data['primary_domain'] !== '' && !HostingService::isDomain($data['primary_domain'])) {
            $errors['primary_domain'] = '域名格式不正确';
        }
        if ($data['primary_domain'] !== '' && mb_strlen($data['primary_domain']) > 191) {
            $errors['primary_domain'] = '域名长度不能超过 191 个字符';
        }
        if ($data['php_version'] !== '' && !HostingService::isPhpVersion($data['php_version'])) {
            $errors['php_version'] = 'PHP 版本格式不正确';
        }
        if ($data['expiry_date'] !== '') {
            try {
                HostingService::normalizeDate($data['expiry_date']);
            } catch (Throwable) {
                $errors['expiry_date'] = '到期日期格式不正确（YYYY-MM-DD）';
            }
        }
        if ($data['client_id'] > 0 && Client::find($data['client_id']) === null) {
            $errors['client_id'] = '选择的客户不存在';
        }
        if ($data['web_mb'] < 1 || $data['db_mb'] < 1 || $data['traffic_gb'] < 1 || $data['domain_limit'] < 0) {
            $errors['web_mb'] = '配额需为正整数（域名数量可为 0 表示不限制）';
        }
        if ($errors !== []) {
            Validator::fail($errors, '/admin/hostings/create');
        }
        try {
            $result = HostingService::create($data + ['_actor_type' => 'admin', '_actor' => auth_admin()['username'] ?? 'admin']);
            flash_message('success', '主机开通成功，站点已创建并同步到宝塔面板');
            Response::redirect('/admin/hostings/' . $result['hosting_id']);
        } catch (ServiceException $e) {
            $_SESSION['_old'] = $this->safeOldInput();
            flash_message('error', $e->getMessage());
            Response::redirect('/admin/hostings/create');
        } catch (Throwable $e) {
            \App\Core\App::logError($e);
            $_SESSION['_old'] = $this->safeOldInput();
            flash_message('error', '开通失败：' . $e->getMessage());
            Response::redirect('/admin/hostings/create');
        }
    }

    private function safeOldInput(): array
    {
        $old = $_POST;
        unset($old['password'], $old['_token']);
        return $old;
    }

    public function show(Request $request, array $params): void
    {
        $hosting = Hosting::findDetail((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        $usageRows = Database::all(
            'SELECT * FROM `sky_usage_snapshots` WHERE `hosting_id` = ? ORDER BY `recorded_at` DESC LIMIT 14',
            [(int) $hosting['id']]
        );
        $usageRows = array_reverse($usageRows);
        $audit = Database::all(
            'SELECT * FROM `sky_audit_logs` WHERE `target` = ? ORDER BY `id` DESC LIMIT 10',
            [(string) $hosting['username']]
        );
        View::render('admin/hostings/show', [
            'pageTitle' => '主机 · ' . $hosting['username'],
            'activeNav' => 'hostings',
            'breadcrumbs' => [['label' => '主机管理', 'url' => '/admin/hostings'], ['label' => $hosting['username']]],
            'hosting' => $hosting,
            'domains' => Domain::forHosting((int) $hosting['id']),
            'usageRows' => $usageRows,
            'audit' => $audit,
            'password' => Crypto::decrypt($hosting['password_enc']),
            'dbPassword' => Crypto::decrypt($hosting['db_password_enc']),
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
            'serverUrl' => $hosting['server_host'] ? Server::baseUrl([
                'host' => $hosting['server_host'], 'port' => $hosting['server_port'], 'secure' => $hosting['server_secure'],
            ]) : '',
            'pageActions' => '<a class="btn btn-ghost" href="' . url('/admin/hostings') . '">' . icon('chevron-left', 16) . ' 返回列表</a>',
        ], 'layouts/admin');
    }

    public function suspend(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        try {
            HostingService::suspend($hosting, 'manual');
            flash_message('success', '主机已暂停，网站与 FTP 均已停用');
        } catch (Throwable $e) {
            flash_message('error', '暂停失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function unsuspend(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        try {
            HostingService::unsuspend($hosting);
            flash_message('success', '主机已恢复运行');
        } catch (Throwable $e) {
            flash_message('error', '恢复失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function renew(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        try {
            HostingService::renew($hosting, $request->input('new_expiry') ?: null);
            flash_message('success', '到期时间已更新');
        } catch (Throwable $e) {
            flash_message('error', '续费失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function update(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        $data = [
            'web_mb' => $request->integer('web_mb', (int) $hosting['web_mb']),
            'db_mb' => $request->integer('db_mb', (int) $hosting['db_mb']),
            'traffic_gb' => $request->integer('traffic_gb', (int) $hosting['traffic_gb']),
            'domain_limit' => $request->integer('domain_limit', (int) $hosting['domain_limit']),
            'php_version' => trim((string) $request->input('php_version', '')),
        ];
        if ($request->input('expiry_date') !== null) {
            $data['expiry_date'] = trim((string) $request->input('expiry_date', ''));
        }
        if (min($data['web_mb'], $data['db_mb'], $data['traffic_gb']) < 0 || $data['domain_limit'] < 0) {
            flash_message('error', '配额不能为负数');
            Response::redirect('/admin/hostings/' . $hosting['id']);
        }
        try {
            HostingService::updateQuotas($hosting, $data);
            if ($request->input('remark') !== null) {
                $remark = mb_substr(trim((string) $request->input('remark')), 0, 255);
                Hosting::update((int) $hosting['id'], ['remark' => $remark]);
            }
            flash_message('success', '主机配置已更新');
        } catch (Throwable $e) {
            flash_message('error', '更新失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function resetPassword(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        $password = (string) $request->input('new_password', '');
        try {
            HostingService::resetPassword($hosting, $password, $request->boolean('sync_client'));
            flash_message('success', '密码已重置并同步到 FTP');
        } catch (Throwable $e) {
            flash_message('error', '重置失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function sync(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        try {
            $panel = Panel::forHosting($hosting);
            $result = $panel->siteDomains((string) $hosting['bt_site_id']);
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
            $existing = Domain::forHosting((int) $hosting['id']);
            $existingNames = array_column($existing, 'domain');
            foreach (array_diff($names, $existingNames) as $name) {
                if (Domain::findByDomain($name) === null && mb_strlen($name) <= 191) {
                    Domain::add((int) $hosting['id'], $name, false);
                }
            }
            foreach (array_diff($existingNames, $names) as $name) {
                if ((int) ($existing[array_search($name, $existingNames, true)]['is_primary'] ?? 0) === 0) {
                    Domain::remove((int) $hosting['id'], $name);
                }
            }
            Hosting::update((int) $hosting['id'], ['last_synced_at' => now()]);
            flash_message('success', '已从宝塔同步域名，共 ' . count($names) . ' 个');
        } catch (Throwable $e) {
            flash_message('error', '同步失败：' . $e->getMessage());
        }
        Response::redirect('/admin/hostings/' . $hosting['id']);
    }

    public function destroy(Request $request, array $params): void
    {
        Csrf::require();
        $hosting = Hosting::find((int) $params['id']);
        if ($hosting === null) {
            Response::redirect('/admin/hostings');
        }
        try {
            HostingService::terminate($hosting);
            flash_message('success', '主机已删除，宝塔站点、FTP 与数据库已一并清理');
            Response::redirect('/admin/hostings');
        } catch (Throwable $e) {
            flash_message('error', '删除失败：' . $e->getMessage());
            Response::redirect('/admin/hostings/' . $hosting['id']);
        }
    }
}
