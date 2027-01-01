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
use App\Models\Client;
use App\Models\Hosting;

final class ClientController
{
    public function index(Request $request): void
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $result = Client::paginate($query, $status, (int) $request->query('page', 1), 15);
        View::render('admin/clients/index', [
            'pageTitle' => '客户管理',
            'activeNav' => 'clients',
            'breadcrumbs' => [['label' => '业务'], ['label' => '客户管理']],
            'clients' => $result['rows'],
            'pagination' => $result['pagination'],
            'query' => $query,
            'status' => $status,
            'pageActions' => '<a class="btn btn-primary" href="' . url('/admin/clients/create') . '">' . icon('plus', 16) . ' 新建客户</a>',
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        View::render('admin/clients/form', [
            'pageTitle' => '新建客户',
            'activeNav' => 'clients',
            'breadcrumbs' => [['label' => '客户管理', 'url' => '/admin/clients'], ['label' => '新建客户']],
            'client' => null,
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        Csrf::require();
        $data = $this->payload($request);
        $errors = $this->validate($data, null);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/clients/create');
        }
        if (Client::findByUsername($data['username']) !== null) {
            Validator::fail(['username' => '该登录账号已存在'], '/admin/clients/create');
        }
        if (Hosting::findByUsername($data['username']) !== null) {
            Validator::fail(['username' => '该账号已被主机占用'], '/admin/clients/create');
        }
        $password = (string) $request->input('password', '');
        $id = Client::create([
            'username' => $data['username'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'status' => $data['status'],
            'note' => $data['note'],
        ]);
        Audit::log('client.create', '新建客户 ' . $data['username'], null, null, null, $data['username']);
        flash_message('success', '客户已创建');
        Response::redirect('/admin/clients/' . $id);
    }

    public function show(Request $request, array $params): void
    {
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        $hostings = Hosting::forClient((int) $client['id']);
        View::render('admin/clients/show', [
            'pageTitle' => '客户 · ' . $client['username'],
            'activeNav' => 'clients',
            'breadcrumbs' => [['label' => '客户管理', 'url' => '/admin/clients'], ['label' => $client['username']]],
            'client' => $client,
            'hostings' => $hostings,
            'pageActions' => '<a class="btn btn-ghost" href="' . url('/admin/clients/' . $client['id'] . '/edit') . '">' . icon('edit', 16) . ' 编辑</a>',
        ], 'layouts/admin');
    }

    public function edit(Request $request, array $params): void
    {
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        View::render('admin/clients/form', [
            'pageTitle' => '编辑客户 · ' . $client['username'],
            'activeNav' => 'clients',
            'breadcrumbs' => [['label' => '客户管理', 'url' => '/admin/clients'], ['label' => $client['username'], 'url' => '/admin/clients/' . $client['id']], ['label' => '编辑']],
            'client' => $client,
        ], 'layouts/admin');
    }

    public function update(Request $request, array $params): void
    {
        Csrf::require();
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        $data = $this->payload($request);
        $errors = $this->validate($data, $client);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/clients/' . $client['id'] . '/edit');
        }
        $existing = Client::findByUsername($data['username']);
        if ($existing !== null && (int) $existing['id'] !== (int) $client['id']) {
            Validator::fail(['username' => '该登录账号已存在'], '/admin/clients/' . $client['id'] . '/edit');
        }
        if ($data['username'] !== $client['username'] && Hosting::findByUsername($data['username']) !== null) {
            Validator::fail(['username' => '该账号已被主机占用，不能改为该账号'], '/admin/clients/' . $client['id'] . '/edit');
        }
        $update = [
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'status' => $data['status'],
            'note' => $data['note'],
        ];
        $password = (string) $request->input('password', '');
        if ($password !== '') {
            if (mb_strlen($password) < 6 || mb_strlen($password) > 64) {
                Validator::fail(['password' => '登录密码长度需为 6-64 位'], '/admin/clients/' . $client['id'] . '/edit');
            }
            $update['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        Client::update((int) $client['id'], $update);
        Audit::log('client.update', '修改客户 ' . $client['username'], null, null, null, $client['username']);
        flash_message('success', '客户资料已更新');
        Response::redirect('/admin/clients/' . $client['id']);
    }

    public function toggle(Request $request, array $params): void
    {
        Csrf::require();
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        $status = (int) $client['status'] === 1 ? 0 : 1;
        Client::update((int) $client['id'], ['status' => $status]);
        Audit::log('client.toggle', ($status ? '启用' : '停用') . '客户 ' . $client['username'], null, null, null, $client['username']);
        flash_message('success', $status ? '客户已启用' : '客户已停用，其下主机不受影响');
        Response::redirect('/admin/clients/' . $client['id']);
    }

    public function resetPassword(Request $request, array $params): void
    {
        Csrf::require();
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        $password = (string) $request->input('new_password', '');
        if (mb_strlen($password) < 6 || mb_strlen($password) > 64) {
            flash_message('error', '密码长度需为 6-64 位');
            Response::redirect('/admin/clients/' . $client['id']);
        }
        Client::update((int) $client['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        Audit::log('client.password', '重置客户密码 ' . $client['username'], null, null, null, $client['username']);
        flash_message('success', '客户登录密码已重置');
        Response::redirect('/admin/clients/' . $client['id']);
    }

    public function destroy(Request $request, array $params): void
    {
        Csrf::require();
        $client = Client::find((int) $params['id']);
        if ($client === null) {
            Response::redirect('/admin/clients');
        }
        if (Client::hostingCount((int) $client['id']) > 0) {
            flash_message('error', '该客户名下仍有主机，请先删除或转移主机');
            Response::redirect('/admin/clients/' . $client['id']);
        }
        Client::delete((int) $client['id']);
        Audit::log('client.delete', '删除客户 ' . $client['username'], null, null, null, $client['username']);
        flash_message('success', '客户已删除');
        Response::redirect('/admin/clients');
    }

    private function payload(Request $request): array
    {
        return [
            'username' => trim((string) $request->input('username', '')),
            'name' => trim((string) $request->input('name', '')),
            'email' => trim((string) $request->input('email', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'status' => $request->boolean('status', false) ? 1 : 0,
            'note' => trim((string) $request->input('note', '')),
        ];
    }

    private function validate(array $data, ?array $existing): array
    {
        $rules = [
            'username' => 'required|max:128|regex:/^[a-zA-Z0-9][a-zA-Z0-9._-]{2,127}$/',
            'name' => 'max:64',
            'email' => 'max:128',
            'phone' => 'max:32',
            'note' => 'max:255',
        ];
        if ($data['email'] !== '') {
            $rules['email'] = 'max:128|email';
        }
        $errors = Validator::validate($data, $rules);
        $password = (string) ($_POST['password'] ?? '');
        if ($existing === null && mb_strlen($password) < 6) {
            $errors['password'] = '登录密码长度不能少于 6 位';
        }
        if ($password !== '' && (mb_strlen($password) < 6 || mb_strlen($password) > 64)) {
            $errors['password'] = '登录密码长度需为 6-64 位';
        }
        return $errors;
    }
}
