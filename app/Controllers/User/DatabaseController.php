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

final class DatabaseController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $size = (float) $this->hosting['db_used'];
        $access = 'localhost';
        $backups = [];
        $warning = '';
        try {
            if ((int) $this->hosting['is_cdn'] === 1) {
                throw new ServiceException('CDN 主机不包含数据库');
            }
            $panel = Panel::make($this->server());
            $info = $panel->databaseInfo((string) $this->hosting['db_name']);
            if ($info['ok']) {
                $size = $this->parseSize((string) ($info['data']['data_size'] ?? '0'));
            }
            $acc = $panel->getDatabaseAccess((string) $this->hosting['db_name']);
            if ($acc['ok']) {
                $access = (string) (($acc['data']['dataAccess'] ?? $acc['data']['access'] ?? 'localhost'));
            }
            $list = $panel->databaseBackups((string) $this->hosting['db_id']);
            if ($list['ok']) {
                $backups = $list['data']['data'] ?? [];
            }
        } catch (Throwable $e) {
            $warning = $e->getMessage();
        }
        $this->render('user/database', [
            'pageTitle' => '数据库',
            'activeNav' => 'database',
            'size' => $size,
            'access' => $access,
            'backups' => $backups,
            'warning' => $warning,
            'dbPassword' => Crypto::decrypt($this->hosting['db_password_enc']),
            'phpMyAdmin' => (string) setting('phpmyadmin_url', ''),
        ], $request);
    }

    public function resetPassword(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $password = (string) $request->input('new_password', '');
        if (mb_strlen($password) < 6 || mb_strlen($password) > 128) {
            flash_message('error', '数据库密码长度需为 6-128 位');
            Response::redirect('/user/database' . $this->hostingParam());
        }
        try {
            if ((int) $this->hosting['is_cdn'] === 1 || (string) $this->hosting['db_id'] === '') {
                throw new ServiceException('该主机不包含数据库');
            }
            $panel = Panel::make($this->server());
            $result = $panel->setDatabasePassword((string) $this->hosting['db_id'], (string) $this->hosting['db_name'], $password);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Hosting::update((int) $this->hosting['id'], ['db_password_enc' => Crypto::encrypt($password)]);
            Audit::log('database.password', '重置数据库密码', null, null, null, (string) $this->hosting['username']);
            flash_message('success', '数据库密码已重置');
        } catch (Throwable $e) {
            flash_message('error', '重置失败：' . $e->getMessage());
        }
        Response::redirect('/user/database' . $this->hostingParam());
    }

    public function access(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $access = $request->boolean('remote') ? '%' : 'localhost';
        try {
            if ((int) $this->hosting['is_cdn'] === 1 || (string) $this->hosting['db_name'] === '') {
                throw new ServiceException('该主机不包含数据库');
            }
            $panel = Panel::make($this->server());
            $result = $panel->setDatabaseAccess((string) $this->hosting['db_name'], $access);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('database.access', '设置远程访问为 ' . $access, null, null, null, (string) $this->hosting['username']);
            flash_message('success', $access === '%' ? '已开启远程访问，请仅在确需时使用' : '已关闭远程访问');
        } catch (Throwable $e) {
            flash_message('error', '设置失败：' . $e->getMessage());
        }
        Response::redirect('/user/database' . $this->hostingParam());
    }

    public function backup(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        try {
            if ((int) $this->hosting['is_cdn'] === 1 || (string) $this->hosting['db_id'] === '') {
                throw new ServiceException('该主机不包含数据库');
            }
            $panel = Panel::make($this->server());
            $result = $panel->createDatabaseBackup((string) $this->hosting['db_id']);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('database.backup', '创建数据库备份', null, null, null, (string) $this->hosting['username']);
            flash_message('success', '数据库备份任务已提交，请稍后刷新查看');
        } catch (Throwable $e) {
            flash_message('error', '备份失败：' . $e->getMessage());
        }
        Response::redirect('/user/database' . $this->hostingParam());
    }

    public function deleteBackup(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $backupId = (string) $request->input('backup_id', '');
        try {
            if ($backupId === '' || !ctype_digit($backupId)) {
                throw new ServiceException('备份不存在');
            }
            if ((int) $this->hosting['is_cdn'] === 1 || (string) $this->hosting['db_id'] === '') {
                throw new ServiceException('该主机不包含数据库');
            }
            $panel = Panel::make($this->server());
            // 校验备份属于当前主机的数据库，防止越权删除同节点其他客户的备份
            $list = $panel->databaseBackups((string) $this->hosting['db_id']);
            $owned = false;
            if ($list['ok']) {
                foreach (($list['data']['data'] ?? []) as $backup) {
                    if ((string) ($backup['id'] ?? '') === $backupId) {
                        $owned = true;
                        break;
                    }
                }
            }
            if (!$owned) {
                throw new ServiceException('备份不存在或不属于当前数据库');
            }
            $result = $panel->deleteDatabaseBackup($backupId);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('database.backup_delete', '删除数据库备份', ['backup_id' => $backupId], null, null, (string) $this->hosting['username']);
            flash_message('success', '备份已删除');
        } catch (Throwable $e) {
            flash_message('error', '删除失败：' . $e->getMessage());
        }
        Response::redirect('/user/database' . $this->hostingParam());
    }

    private function parseSize(string $size): float
    {
        $size = trim(strtoupper($size));
        if (preg_match('/([\d.]+)\s*(TB|GB|MB|KB|B)/', $size, $m)) {
            $value = (float) $m[1];
            return match ($m[2]) {
                'TB' => $value * 1024 * 1024,
                'GB' => $value * 1024,
                'MB' => $value,
                'KB' => $value / 1024,
                default => $value / 1048576,
            };
        }
        return 0;
    }
}
