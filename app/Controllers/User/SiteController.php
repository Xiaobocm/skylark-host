<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Models\Hosting;
use App\Models\Server;
use App\Services\Panel;
use App\Services\ServiceException;
use Throwable;

final class SiteController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $panel = Panel::make($this->server());
        $phpVersions = $this->phpVersions();
        $currentPhp = $this->hosting['php_version'];
        $indexFiles = '';
        $runPath = '/';
        $rewriteList = [];
        $currentRewrite = '';
        $warning = '';

        try {
            $php = $panel->sitePhpVersion((string) $this->hosting['site_name']);
            if ($php['ok'] && !empty($php['data']['version'])) {
                $currentPhp = (string) $php['data']['version'];
            }
            $index = $panel->getIndex((string) $this->hosting['bt_site_id']);
            if ($index['ok']) {
                $raw = $index['data']['index'] ?? '';
                $indexFiles = is_array($raw) ? implode(',', $raw) : (string) $raw;
            }
            $run = $panel->getRunPath((string) $this->hosting['bt_site_id'], $this->sitePath());
            if ($run['ok']) {
                $runPath = (string) ($run['data']['runPath']['runPath'] ?? '/');
            }
            $list = $panel->rewriteList((string) $this->hosting['site_name']);
            if ($list['ok']) {
                $rewriteList = $list['data']['rewrite'] ?? $list['data']['data'] ?? [];
            }
            $current = $panel->getRewrite((string) $this->hosting['site_name']);
            if ($current['ok']) {
                $currentRewrite = (string) ($current['data']['rewrite'] ?? $current['data']['data'] ?? '');
            }
        } catch (Throwable $e) {
            $warning = '部分设置读取失败：' . $e->getMessage();
        }

        $this->render('user/site', [
            'pageTitle' => '网站设置',
            'activeNav' => 'site',
            'domains' => \App\Models\Domain::forHosting((int) $this->hosting['id']),
            'phpVersions' => $phpVersions,
            'currentPhp' => $currentPhp,
            'indexFiles' => $indexFiles,
            'runPath' => $runPath,
            'rewriteList' => $rewriteList,
            'currentRewrite' => $currentRewrite,
            'sitePath' => $this->sitePath(),
            'warning' => $warning,
        ], $request);
    }

    public function updatePhp(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $version = trim((string) $request->input('php_version', ''));
        if ($version === '') {
            flash_message('error', '请选择 PHP 版本');
            Response::redirect('/user/site' . $this->hostingParam());
        }
        if (!$this->isAllowedPhpVersion($version)) {
            flash_message('error', '不支持的 PHP 版本');
            Response::redirect('/user/site' . $this->hostingParam());
        }
        try {
            $panel = Panel::make($this->server());
            $result = $panel->setPhpVersion((string) $this->hosting['site_name'], $version);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Hosting::update((int) $this->hosting['id'], ['php_version' => $version]);
            Audit::log('site.php', '切换 PHP 版本至 ' . $version, null, null, null, (string) $this->hosting['username']);
            flash_message('success', 'PHP 版本已切换为 ' . $version);
        } catch (Throwable $e) {
            flash_message('error', '切换失败：' . $e->getMessage());
        }
        Response::redirect('/user/site' . $this->hostingParam());
    }

    public function updateIndex(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $index = trim((string) $request->input('index', 'index.php,index.html'));
        if ($index === '' || mb_strlen($index) > 191 || !preg_match('/^[A-Za-z0-9_,.\- ]+$/', $index)) {
            flash_message('error', '默认文档格式不正确（逗号分隔的静态文件名）');
            Response::redirect('/user/site' . $this->hostingParam());
        }
        try {
            $panel = Panel::make($this->server());
            $result = $panel->setIndex((string) $this->hosting['bt_site_id'], $index);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('site.index', '修改默认文档为 ' . $index, null, null, null, (string) $this->hosting['username']);
            flash_message('success', '默认文档已更新');
        } catch (Throwable $e) {
            flash_message('error', '更新失败：' . $e->getMessage());
        }
        Response::redirect('/user/site' . $this->hostingParam());
    }

    public function updateRunPath(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $runPath = trim((string) $request->input('run_path', '/'));
        if ($runPath === '' || !str_starts_with($runPath, '/')) {
            $runPath = '/' . ltrim($runPath, '/');
        }
        if (str_contains($runPath, '..') || mb_strlen($runPath) > 191 || !preg_match('#^/[A-Za-z0-9_./\-]*$#', $runPath)) {
            flash_message('error', '运行目录格式不正确');
            Response::redirect('/user/site' . $this->hostingParam());
        }
        try {
            $panel = Panel::make($this->server());
            $result = $panel->setRunPath((string) $this->hosting['bt_site_id'], $runPath);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('site.runpath', '设置运行目录为 ' . $runPath, null, null, null, (string) $this->hosting['username']);
            flash_message('success', '运行目录已设置');
        } catch (Throwable $e) {
            flash_message('error', '设置失败：' . $e->getMessage());
        }
        Response::redirect('/user/site' . $this->hostingParam());
    }

    public function updateRewrite(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $data = (string) $request->input('rewrite', '');
        if (strlen($data) > 65535) {
            flash_message('error', '伪静态规则内容过长');
            Response::redirect('/user/site' . $this->hostingParam());
        }
        try {
            $panel = Panel::make($this->server());
            $result = $panel->setRewrite((string) $this->hosting['site_name'], $data);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('site.rewrite', '修改伪静态规则', null, null, null, (string) $this->hosting['username']);
            flash_message('success', '伪静态规则已保存');
        } catch (Throwable $e) {
            flash_message('error', '保存失败：' . $e->getMessage());
        }
        Response::redirect('/user/site' . $this->hostingParam());
    }

    private function isAllowedPhpVersion(string $version): bool
    {
        if (!preg_match('/^[0-9]{1,2}\.[0-9]{1,2}$/', $version)) {
            return false;
        }
        return in_array($version, $this->phpVersions(), true);
    }

    private function phpVersions(): array
    {
        $configured = array_values(array_filter(array_map('trim', explode(',', (string) setting('php_versions', '7.4,8.0,8.1,8.2,8.3')))));
        try {
            $panel = Panel::make($this->server());
            $result = $panel->phpVersions();
            if ($result['ok']) {
                $list = $result['data']['versions'] ?? $result['data']['data'] ?? [];
                if (is_array($list) && $list !== []) {
                    $normalized = [];
                    foreach ($list as $item) {
                        $normalized[] = is_array($item) ? (string) ($item['version'] ?? '') : (string) $item;
                    }
                    $normalized = array_values(array_filter($normalized));
                    if ($normalized !== []) {
                        return $normalized;
                    }
                }
            }
        } catch (Throwable) {
        }
        return $configured;
    }
}
