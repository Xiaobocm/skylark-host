<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\Server;
use App\Services\Panel;

final class ServerController
{
    public function index(Request $request): void
    {
        $servers = Server::withStats();
        View::render('admin/servers/index', [
            'pageTitle' => '宝塔节点',
            'activeNav' => 'servers',
            'breadcrumbs' => [['label' => '基础设施'], ['label' => '宝塔节点']],
            'servers' => $servers,
            'pageActions' => '<a class="btn btn-primary" href="' . url('/admin/servers/create') . '">' . icon('plus', 16) . ' 添加节点</a>',
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        View::render('admin/servers/form', [
            'pageTitle' => '添加宝塔节点',
            'activeNav' => 'servers',
            'breadcrumbs' => [['label' => '宝塔节点', 'url' => '/admin/servers'], ['label' => '添加节点']],
            'server' => null,
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        Csrf::require();
        $data = $this->payload($request, null);
        $errors = $this->validate($data, null);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/servers/create');
        }
        if (Server::findByCode($data['code']) !== null) {
            Validator::fail(['code' => '该节点代号已被使用'], '/admin/servers/create');
        }
        $secret = random_str(32);
        $data['call_secret'] = $secret;
        $data['call_key'] = md5($secret);
        $data['last_check_ok'] = 0;
        $id = Server::create($data);
        Audit::log('server.create', '添加宝塔节点 ' . $data['name'], ['id' => $id], null, null, $data['code']);
        flash_message('success', '宝塔节点已添加，请点击「测试连接」验证配置');
        Response::redirect('/admin/servers/' . $id);
    }

    public function show(Request $request, array $params): void
    {
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        $hostings = Database::all(
            "SELECT h.*, c.`username` AS client_username
             FROM `sky_hostings` h LEFT JOIN `sky_clients` c ON c.`id` = h.`client_id`
             WHERE h.`server_id` = ? AND h.`status` <> 'terminated'
             ORDER BY h.`id` DESC LIMIT 12",
            [(int) $server['id']]
        );
        View::render('admin/servers/show', [
            'pageTitle' => $server['name'],
            'activeNav' => 'servers',
            'breadcrumbs' => [['label' => '宝塔节点', 'url' => '/admin/servers'], ['label' => $server['name']]],
            'server' => $server,
            'hostings' => $hostings,
            'hostingCount' => Server::hostingCount((int) $server['id']),
            'pageActions' => '<a class="btn btn-ghost" href="' . url('/admin/servers/' . $server['id'] . '/edit') . '">' . icon('edit', 16) . ' 编辑</a>',
        ], 'layouts/admin');
    }

    public function edit(Request $request, array $params): void
    {
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        View::render('admin/servers/form', [
            'pageTitle' => '编辑节点 · ' . $server['name'],
            'activeNav' => 'servers',
            'breadcrumbs' => [['label' => '宝塔节点', 'url' => '/admin/servers'], ['label' => $server['name'], 'url' => '/admin/servers/' . $server['id']], ['label' => '编辑']],
            'server' => $server,
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
        ], 'layouts/admin');
    }

    public function update(Request $request, array $params): void
    {
        Csrf::require();
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        $data = $this->payload($request, $server);
        $errors = $this->validate($data, $server);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/servers/' . $server['id'] . '/edit');
        }
        $existing = Server::findByCode($data['code']);
        if ($existing !== null && (int) $existing['id'] !== (int) $server['id']) {
            Validator::fail(['code' => '该节点代号已被使用'], '/admin/servers/' . $server['id'] . '/edit');
        }
        // 编辑时 API 密钥留空表示保持原值；调用密钥只能通过「重置密钥」生成
        if ($data['api_key'] === '') {
            unset($data['api_key']);
        }
        unset($data['call_key']);
        Server::update((int) $server['id'], $data);
        Audit::log('server.update', '修改宝塔节点 ' . $server['name'], null, null, null, $server['code']);
        flash_message('success', '节点配置已保存');
        Response::redirect('/admin/servers/' . $server['id']);
    }

    public function test(Request $request, array $params): void
    {
        Csrf::require();
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        $panel = Panel::make($server);
        $result = $panel->ping();
        Server::update((int) $server['id'], [
            'last_check_at' => now(),
            'last_check_ok' => $result['ok'] ? 1 : 0,
            'last_check_msg' => mb_substr($result['msg'] ?? '', 0, 250),
        ]);
        Audit::log('server.test', '测试节点连接 ' . $server['name'], ['ok' => $result['ok'], 'msg' => $result['msg'] ?? ''], null, null, $server['code']);
        flash_message($result['ok'] ? 'success' : 'error', $result['ok'] ? '节点连接正常：' . $result['msg'] : '连接失败：' . $result['msg']);
        Response::redirect('/admin/servers/' . $server['id']);
    }

    public function regenerateKey(Request $request, array $params): void
    {
        Csrf::require();
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        $secret = random_str(32);
        Server::update((int) $server['id'], ['call_secret' => $secret, 'call_key' => md5($secret)]);
        Audit::log('server.key', '重置节点对接密钥 ' . $server['name'], null, null, null, $server['code']);
        flash_message('success', '对接密钥已重置，请同步更新财务系统中的服务器配置');
        Response::redirect('/admin/servers/' . $server['id']);
    }

    public function destroy(Request $request, array $params): void
    {
        Csrf::require();
        $server = Server::find((int) $params['id']);
        if ($server === null) {
            Response::redirect('/admin/servers');
        }
        if (Server::hostingCount((int) $server['id']) > 0) {
            flash_message('error', '该节点下仍有主机，请先迁移或删除主机后再删除节点');
            Response::redirect('/admin/servers/' . $server['id']);
        }
        Server::delete((int) $server['id']);
        Audit::log('server.delete', '删除宝塔节点 ' . $server['name'], null, null, null, $server['code']);
        flash_message('success', '节点已删除');
        Response::redirect('/admin/servers');
    }

    private function payload(Request $request, ?array $existing): array
    {
        $host = trim((string) $request->input('host', ''));
        $host = (string) preg_replace('#^https?://#i', '', $host);
        $host = rtrim(strtok($host, '/') ?: $host, '/');
        $osType = $request->input('os_type') === 'windows' ? 'windows' : 'linux';
        $siteRoot = trim((string) $request->input('site_root', ''));
        if ($siteRoot === '') {
            $siteRoot = $osType === 'windows' ? 'D:/wwwroot' : '/www/wwwroot';
        }
        return [
            'name' => trim((string) $request->input('name', '')),
            'code' => strtolower(trim((string) $request->input('code', ''))),
            'host' => $host,
            'port' => (int) $request->input('port', 8888),
            'api_key' => trim((string) $request->input('api_key', '')),
            'secure' => $request->boolean('secure') ? 1 : 0,
            'os_type' => $osType,
            'site_root' => rtrim($siteRoot, '/'),
            'default_php' => trim((string) $request->input('default_php', '8.2')),
            'ftp_host' => trim((string) $request->input('ftp_host', '')),
            'domain_suffix' => trim((string) $request->input('domain_suffix', '')),
            'status' => $request->input('status') === 'disabled' ? 'disabled' : 'active',
            'remark' => trim((string) $request->input('remark', '')),
        ];
    }

    private function validate(array $data, ?array $existing): array
    {
        $rules = [
            'name' => 'required|max:64',
            'code' => 'required|regex:/^[a-z0-9][a-z0-9_-]{1,31}$/',
            'host' => 'required|max:191',
            'port' => 'required|integer',
            'site_root' => 'required|max:191',
            'default_php' => 'required|max:16',
            'domain_suffix' => 'max:191',
        ];
        if ($existing === null || $data['api_key'] !== '') {
            $rules['api_key'] = 'required|max:191';
        }
        $errors = Validator::validate($data, $rules);
        if ($data['port'] < 1 || $data['port'] > 65535) {
            $errors['port'] = '端口需在 1-65535 之间';
        }
        if ($data['host'] !== '' && !preg_match('/^[A-Za-z0-9._\-:\[\]]+$/', $data['host'])) {
            $errors['host'] = '面板地址格式不正确（请填写 IP 或域名，不要包含协议、路径或空格）';
        }
        if ($data['default_php'] !== '' && !preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $data['default_php'])) {
            $errors['default_php'] = '默认 PHP 版本格式不正确';
        }
        if (str_contains($data['site_root'], '..')) {
            $errors['site_root'] = '网站根目录格式不正确';
        }
        return $errors;
    }
}
