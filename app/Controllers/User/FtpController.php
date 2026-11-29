<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Crypto;
use App\Core\Request;
use App\Core\Response;
use App\Models\Hosting;
use App\Services\Panel;
use App\Services\ServiceException;
use Throwable;

final class FtpController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $accounts = [];
        $warning = '';
        try {
            $panel = Panel::make($this->server());
            $result = $panel->listFtp('', 500);
            if ($result['ok']) {
                $rows = $result['data']['data'] ?? [];
                foreach ($rows as $row) {
                    $path = (string) ($row['path'] ?? '');
                    if ($path === '' || str_contains($path, (string) $this->hosting['site_name'])) {
                        $accounts[] = [
                            'id' => (string) ($row['id'] ?? ''),
                            'name' => (string) ($row['name'] ?? $row['username'] ?? ''),
                            'path' => $path,
                            'status' => in_array((string) ($row['status'] ?? '1'), ['1', 'true', 'True'], true),
                            'primary' => (string) ($row['name'] ?? '') === $this->hosting['ftp_user'],
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            $warning = $e->getMessage();
        }
        $hasPrimary = false;
        foreach ($accounts as $account) {
            if ($account['primary']) {
                $hasPrimary = true;
            }
        }
        if (!$hasPrimary) {
            array_unshift($accounts, [
                'id' => (string) $this->hosting['ftp_id'],
                'name' => (string) $this->hosting['ftp_user'],
                'path' => $this->sitePath(),
                'status' => $this->hosting['status'] === 'active',
                'primary' => true,
            ]);
        }
        $this->render('user/ftp', [
            'pageTitle' => 'FTP 账户',
            'activeNav' => 'ftp',
            'accounts' => $accounts,
            'warning' => $warning,
            'ftpPassword' => Crypto::decrypt($this->hosting['password_enc']),
            'ftpHost' => $this->hosting['ftp_host'] ?: $this->hosting['server_host'],
            'sitePath' => $this->sitePath(),
        ], $request);
    }

    public function create(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $name = strtolower(trim((string) $request->input('username', '')));
        $password = (string) $request->input('password', '');
        try {
            if (!preg_match('/^[a-z][a-z0-9_]{2,19}$/', $name)) {
                throw new ServiceException('FTP 用户名需为 3-20 位字母、数字或下划线，并以字母开头');
            }
            if (mb_strlen($password) < 6) {
                throw new ServiceException('FTP 密码长度不能少于 6 位');
            }
            $panel = Panel::make($this->server());
            $result = $panel->addFtp($name, $password, $this->sitePath(), 'SkyLark 子账户');
            if (!$result['ok']) {
                throw new ServiceException($result['msg'] ?: '添加 FTP 账户失败');
            }
            Audit::log('ftp.create', '新增 FTP 账户 ' . $name, null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'FTP 账户已创建');
        } catch (Throwable $e) {
            flash_message('error', '创建失败：' . $e->getMessage());
        }
        Response::redirect('/user/ftp' . $this->hostingParam());
    }

    public function delete(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $id = (string) $request->input('ftp_id', '');
        $name = (string) $request->input('username', '');
        try {
            if ($name === $this->hosting['ftp_user']) {
                throw new ServiceException('主 FTP 账户不能删除');
            }
            $panel = Panel::make($this->server());
            $result = $panel->deleteFtp($id, $name);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('ftp.delete', '删除 FTP 账户 ' . $name, null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'FTP 账户已删除');
        } catch (Throwable $e) {
            flash_message('error', '删除失败：' . $e->getMessage());
        }
        Response::redirect('/user/ftp' . $this->hostingParam());
    }

    public function password(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $id = (string) $request->input('ftp_id', '');
        $name = (string) $request->input('username', '');
        $password = (string) $request->input('new_password', '');
        try {
            if (mb_strlen($password) < 6) {
                throw new ServiceException('密码长度不能少于 6 位');
            }
            $panel = Panel::make($this->server());
            $result = $panel->setFtpPassword($id, $name, $password);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            if ($name === $this->hosting['ftp_user']) {
                Hosting::update((int) $this->hosting['id'], ['password_enc' => Crypto::encrypt($password)]);
            }
            Audit::log('ftp.password', '重置 FTP 密码 ' . $name, null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'FTP 密码已重置');
        } catch (Throwable $e) {
            flash_message('error', '重置失败：' . $e->getMessage());
        }
        Response::redirect('/user/ftp' . $this->hostingParam());
    }

    public function toggle(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $id = (string) $request->input('ftp_id', '');
        $name = (string) $request->input('username', '');
        $enable = !$request->boolean('current_disabled');
        try {
            $panel = Panel::make($this->server());
            $result = $panel->setFtpStatus($id, $name, $enable ? '1' : '0');
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('ftp.toggle', ($enable ? '启用' : '停用') . ' FTP 账户 ' . $name, null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'FTP 账户状态已更新');
        } catch (Throwable $e) {
            flash_message('error', '操作失败：' . $e->getMessage());
        }
        Response::redirect('/user/ftp' . $this->hostingParam());
    }
}
