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

final class FileController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request);
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->query('path', $base), $base);
        $search = trim((string) $request->query('q', ''));
        $items = [];
        $error = '';
        try {
            $panel = Panel::make($this->server());
            $result = $panel->getDir($path, 1, 500, $search);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            $items = $this->items($result);
        } catch (Throwable $e) {
            $error = '读取目录失败：' . $e->getMessage();
        }
        usort($items, static function (array $a, array $b): int {
            if ($a['is_dir'] !== $b['is_dir']) {
                return $a['is_dir'] ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        $this->render('user/files', [
            'pageTitle' => '文件管理',
            'activeNav' => 'files',
            'path' => $path,
            'basePath' => $base,
            'items' => $items,
            'breadcrumbs' => $this->breadcrumbs($base, $path),
            'parentPath' => $path !== $base ? dirname($path) : null,
            'search' => $search,
            'error' => $error,
        ], $request);
    }

    public function edit(Request $request): void
    {
        $this->boot($request);
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->query('path', ''), $base);
        $content = '';
        $error = '';
        try {
            if (!is_file_path($path)) {
                throw new ServiceException('只能编辑文件');
            }
            $panel = Panel::make($this->server());
            $result = $panel->getFileBody($path);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            $content = (string) ($result['data']['data'] ?? '');
            if (strlen($content) > 2 * 1024 * 1024) {
                throw new ServiceException('文件超过 2MB，请使用 FTP 或下载后编辑');
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        $this->render('user/file-edit', [
            'pageTitle' => '编辑文件',
            'activeNav' => 'files',
            'filePath' => $path,
            'fileName' => basename($path),
            'content' => $content,
            'error' => $error,
            'parentPath' => dirname($path),
        ], $request);
    }

    public function save(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', ''), $base);
        $content = (string) $request->input('content', '');
        try {
            if (!is_file_path($path)) {
                throw new ServiceException('只能保存到文件');
            }
            if (strlen($content) > 2 * 1024 * 1024) {
                throw new ServiceException('文件超过 2MB，请使用 FTP 上传');
            }
            $panel = Panel::make($this->server());
            $result = $panel->saveFileBody($path, $content);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.save', '保存文件 ' . basename($path), ['path' => $path], null, null, (string) $this->hosting['username']);
            flash_message('success', '文件已保存');
        } catch (Throwable $e) {
            flash_message('error', '保存失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode(dirname($path)) . '&hosting=' . $this->hosting['id']);
    }

    public function download(Request $request): void
    {
        $this->boot($request);
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->query('path', ''), $base);
        try {
            $panel = Panel::make($this->server());
            $result = $panel->getFileBody($path);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Response::download(basename($path), (string) ($result['data']['data'] ?? ''));
        } catch (Throwable $e) {
            flash_message('error', '下载失败：' . $e->getMessage());
            Response::redirect('/user/files?path=' . rawurlencode(dirname($path)) . '&hosting=' . $this->hosting['id']);
        }
    }

    public function create(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        $name = trim((string) $request->input('name', ''));
        $kind = $request->input('kind') === 'dir' ? 'dir' : 'file';
        try {
            $this->assertSafeName($name);
            $full = rtrim($path, '/') . '/' . $name;
            $panel = Panel::make($this->server());
            $result = $kind === 'dir' ? $panel->createDir($full) : $panel->createFile($full);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.create', '新建' . ($kind === 'dir' ? '目录' : '文件') . ' ' . $name, ['path' => $full], null, null, (string) $this->hosting['username']);
            flash_message('success', ($kind === 'dir' ? '目录' : '文件') . '已创建');
        } catch (Throwable $e) {
            flash_message('error', '创建失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    public function delete(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        $name = trim((string) $request->input('name', ''));
        $kind = $request->input('kind') === 'dir' ? 'dir' : 'file';
        try {
            $this->assertSafeName($name);
            $full = rtrim($path, '/') . '/' . $name;
            if ($full === $base) {
                throw new ServiceException('不能删除站点根目录');
            }
            $panel = Panel::make($this->server());
            $result = $kind === 'dir' ? $panel->deleteDir($full) : $panel->deleteFile($full);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.delete', '删除 ' . $name, ['path' => $full], null, null, (string) $this->hosting['username']);
            flash_message('success', '删除成功');
        } catch (Throwable $e) {
            flash_message('error', '删除失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    public function rename(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        $oldName = trim((string) $request->input('old_name', ''));
        $newName = trim((string) $request->input('new_name', ''));
        try {
            $this->assertSafeName($oldName);
            $this->assertSafeName($newName);
            $panel = Panel::make($this->server());
            $result = $panel->rename(rtrim($path, '/') . '/' . $oldName, rtrim($path, '/') . '/' . $newName);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.rename', '重命名 ' . $oldName . ' → ' . $newName, ['path' => $path], null, null, (string) $this->hosting['username']);
            flash_message('success', '重命名成功');
        } catch (Throwable $e) {
            flash_message('error', '重命名失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    public function upload(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        try {
            $file = $request->file('file');
            if ($file === null) {
                throw new ServiceException('请选择文件');
            }
            if (($file['size'] ?? 0) > 200 * 1024 * 1024) {
                throw new ServiceException('单个文件不能超过 200MB');
            }
            $originalName = (string) ($file['name'] ?? '');
            if (!mb_check_encoding($originalName, 'UTF-8')) {
                $originalName = mb_scrub($originalName);
            }
            $safeName = basename(str_replace('\\', '/', $originalName));
            $this->assertSafeName($safeName);
            $file['name'] = $safeName;
            $panel = Panel::make($this->server());
            $result = $panel->upload($path, $file);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.upload', '上传文件 ' . $file['name'], ['path' => $path], null, null, (string) $this->hosting['username']);
            flash_message('success', '文件上传成功');
        } catch (Throwable $e) {
            flash_message('error', '上传失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    public function unzip(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        $name = trim((string) $request->input('name', ''));
        try {
            $this->assertSafeName($name);
            if (!str_ends_with(strtolower($name), '.zip')) {
                throw new ServiceException('仅支持解压 zip 文件');
            }
            $panel = Panel::make($this->server());
            $result = $panel->unzip(rtrim($path, '/') . '/' . $name, $path);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.unzip', '解压 ' . $name, ['path' => $path], null, null, (string) $this->hosting['username']);
            flash_message('success', '解压完成');
        } catch (Throwable $e) {
            flash_message('error', '解压失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    public function compress(Request $request): void
    {
        $this->boot($request);
        Csrf::require();
        $base = $this->normalizedBase();
        $path = $this->normalizePath((string) $request->input('path', $base), $base);
        $name = trim((string) $request->input('name', ''));
        try {
            $this->assertSafeName($name);
            $panel = Panel::make($this->server());
            $zipName = $name . '.zip';
            if (str_contains($zipName, '..')) {
                throw new ServiceException('名称不合法');
            }
            $result = $panel->zip($name, $zipName, $path);
            if (!$result['ok']) {
                throw new ServiceException($result['msg']);
            }
            Audit::log('file.zip', '压缩 ' . $name, ['path' => $path], null, null, (string) $this->hosting['username']);
            flash_message('success', '已压缩为 ' . $zipName);
        } catch (Throwable $e) {
            flash_message('error', '压缩失败：' . $e->getMessage());
        }
        Response::redirect('/user/files?path=' . rawurlencode($path) . '&hosting=' . $this->hosting['id']);
    }

    private function assertSafeName(string $name): void
    {
        if ($name === '' || $name === '.' || $name === '..' || mb_strlen($name) > 255
            || str_contains($name, '/') || str_contains($name, '\\') || str_contains($name, "\0")
            || preg_match('/[\x00-\x1F\x7F]/', $name)) {
            throw new ServiceException('名称不合法');
        }
    }

    private function normalizedBase(): string
    {
        return $this->normalizePath($this->sitePath(), '');
    }

    private function normalizePath(string $path, string $base): string
    {
        $path = str_replace('\\', '/', trim($path));
        $drive = '';
        if (preg_match('#^([A-Za-z]):/#', $path, $m)) {
            $drive = $m[1] . ':';
            $path = substr($path, 2);
        }
        $path = '/' . ltrim($path, '/');
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }
        $normalized = $drive . '/' . implode('/', $parts);
        if ($base === '') {
            return $normalized;
        }
        $normalizedBase = $this->normalizePath($base, '');
        if ($normalized !== $normalizedBase && !str_starts_with($normalized, rtrim($normalizedBase, '/') . '/')) {
            return $normalizedBase;
        }
        return $normalized;
    }

    private function items(array $result): array
    {
        $data = $result['data'] ?? [];
        $files = $data['FILES'] ?? $data['files'] ?? [];
        $items = [];
        foreach ($files as $file) {
            if (!is_array($file)) {
                continue;
            }
            $type = (string) ($file['type'] ?? '');
            $items[] = [
                'name' => (string) ($file['name'] ?? ''),
                'is_dir' => $type === 'dir' || !empty($file['is_dir']),
                'size' => (int) ($file['size'] ?? 0),
                'mtime' => (int) ($file['mtime'] ?? 0),
                'chmod' => (string) ($file['chmod'] ?? ''),
                'user' => (string) ($file['user'] ?? ''),
                'group' => (string) ($file['group'] ?? ''),
            ];
        }
        return $items;
    }

    private function breadcrumbs(string $base, string $path): array
    {
        $crumbs = [['name' => '根目录', 'path' => $base]];
        if ($path === $base) {
            return $crumbs;
        }
        $relative = ltrim(substr($path, strlen($base)), '/');
        $current = $base;
        foreach (explode('/', $relative) as $part) {
            $current .= '/' . $part;
            $crumbs[] = ['name' => $part, 'path' => $current];
        }
        return $crumbs;
    }
}

if (!function_exists(__NAMESPACE__ . '\\is_file_path')) {
    function is_file_path(string $path): bool
    {
        $name = basename($path);
        return !str_contains($name, '.') ? false : (bool) preg_match('/\.[a-zA-Z0-9]{1,10}$/', $name);
    }
}
