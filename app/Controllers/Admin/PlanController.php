<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\Plan;
use App\Models\Server;

final class PlanController
{
    public function index(Request $request): void
    {
        $plans = Plan::all();
        $counts = [];
        foreach ($plans as $plan) {
            $counts[$plan['id']] = Plan::hostingCount((int) $plan['id']);
        }
        View::render('admin/plans/index', [
            'pageTitle' => '套餐管理',
            'activeNav' => 'plans',
            'breadcrumbs' => [['label' => '业务'], ['label' => '套餐管理']],
            'plans' => $plans,
            'counts' => $counts,
            'pageActions' => '<a class="btn btn-primary" href="' . url('/admin/plans/create') . '">' . icon('plus', 16) . ' 新建套餐</a>',
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        View::render('admin/plans/form', [
            'pageTitle' => '新建套餐',
            'activeNav' => 'plans',
            'breadcrumbs' => [['label' => '套餐管理', 'url' => '/admin/plans'], ['label' => '新建套餐']],
            'plan' => null,
            'servers' => Server::active(),
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        Csrf::require();
        $data = $this->payload($request);
        $errors = $this->validate($data);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/plans/create');
        }
        $id = Plan::create($data);
        Audit::log('plan.create', '新建套餐 ' . $data['name'], null, null, null, (string) $id);
        flash_message('success', '套餐已创建');
        Response::redirect('/admin/plans');
    }

    public function edit(Request $request, array $params): void
    {
        $plan = Plan::find((int) $params['id']);
        if ($plan === null) {
            Response::redirect('/admin/plans');
        }
        View::render('admin/plans/form', [
            'pageTitle' => '编辑套餐 · ' . $plan['name'],
            'activeNav' => 'plans',
            'breadcrumbs' => [['label' => '套餐管理', 'url' => '/admin/plans'], ['label' => $plan['name']], ['label' => '编辑']],
            'plan' => $plan,
            'servers' => Server::active(),
            'phpVersions' => explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')),
        ], 'layouts/admin');
    }

    public function update(Request $request, array $params): void
    {
        Csrf::require();
        $plan = Plan::find((int) $params['id']);
        if ($plan === null) {
            Response::redirect('/admin/plans');
        }
        $data = $this->payload($request);
        $errors = $this->validate($data);
        if ($errors !== []) {
            Validator::fail($errors, '/admin/plans/' . $plan['id'] . '/edit');
        }
        Plan::update((int) $plan['id'], $data);
        Audit::log('plan.update', '修改套餐 ' . $plan['name'], null, null, null, (string) $plan['id']);
        flash_message('success', '套餐已保存');
        Response::redirect('/admin/plans');
    }

    public function destroy(Request $request, array $params): void
    {
        Csrf::require();
        $plan = Plan::find((int) $params['id']);
        if ($plan === null) {
            Response::redirect('/admin/plans');
        }
        if (Plan::hostingCount((int) $plan['id']) > 0) {
            flash_message('error', '该套餐下仍有主机，无法删除，可将其停用');
            Response::redirect('/admin/plans');
        }
        Plan::delete((int) $plan['id']);
        Audit::log('plan.delete', '删除套餐 ' . $plan['name'], null, null, null, (string) $plan['id']);
        flash_message('success', '套餐已删除');
        Response::redirect('/admin/plans');
    }

    private function payload(Request $request): array
    {
        return [
            'name' => trim((string) $request->input('name', '')),
            'server_id' => $request->integer('server_id') ?: null,
            'web_mb' => $request->integer('web_mb', 1024),
            'db_mb' => $request->integer('db_mb', 256),
            'traffic_gb' => $request->integer('traffic_gb', 50),
            'domain_limit' => $request->integer('domain_limit', 5),
            'php_version' => trim((string) $request->input('php_version', '')),
            'price' => (float) $request->input('price', 0),
            'cycle' => in_array($request->input('cycle'), ['month', 'quarter', 'year'], true) ? (string) $request->input('cycle') : 'month',
            'description' => trim((string) $request->input('description', '')),
            'features' => trim((string) $request->input('features', '')),
            'status' => $request->boolean('status', false) ? 1 : 0,
            'sort' => $request->integer('sort', 0),
        ];
    }

    private function validate(array $data): array
    {
        $errors = Validator::validate($data, [
            'name' => 'required|max:64',
            'web_mb' => 'required|integer',
            'db_mb' => 'required|integer',
            'traffic_gb' => 'required|integer',
            'domain_limit' => 'required|integer',
            'description' => 'max:255',
            'php_version' => 'max:16',
            'features' => 'max:5000',
            'cycle' => 'in:month,quarter,year',
        ]);
        if ($data['price'] < 0) {
            $errors['price'] = '价格不能为负数';
        }
        if ($data['web_mb'] < 1 || $data['db_mb'] < 1 || $data['traffic_gb'] < 1 || $data['domain_limit'] < 0) {
            $errors['web_mb'] = '配额需为正整数（域名数量可为 0 表示不限制）';
        }
        if ($data['php_version'] !== '' && !preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $data['php_version'])) {
            $errors['php_version'] = 'PHP 版本格式不正确';
        }
        return $errors;
    }
}
