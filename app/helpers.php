<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Icons;
use App\Core\Settings;

function t(string $key, array $replace = []): string
{
    return \App\Core\Lang::trans($key, $replace);
}

function lang_locale(): string
{
    return \App\Core\Lang::locale();
}

function lang_switch_url(string $locale): string
{
    $query = array_merge($_GET, ['lang' => $locale]);
    return url(\App\Core\App::currentPath()) . '?' . http_build_query($query);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, int $size = 18, string $class = ''): string
{
    return Icons::svg($name, $size, $class);
}

function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $base = App::basePath();
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    if (str_starts_with($path, '?')) {
        return ($base === '' ? '' : $base) . '/' . $path;
    }
    return ($base === '' ? '' : $base) . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $full = BASE_PATH . '/public/' . ltrim($path, '/');
    $version = is_file($full) ? (string) filemtime($full) : App::VERSION;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

function setting_bool(string $key, bool $default = false): bool
{
    return Settings::bool($key, $default);
}

function auth_admin(): ?array
{
    return Auth::admin();
}

function auth_client(): ?array
{
    return Auth::client();
}

function csrf_field(): string
{
    return Csrf::field();
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function form_error(string $key): string
{
    return (string) ($_SESSION['_errors'][$key] ?? '');
}

function has_error(string $key): bool
{
    return !empty($_SESSION['_errors'][$key]);
}

function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    // 仅在显式信任反向代理时才读取转发头，避免客户端伪造 IP 绕过限流 / 白名单
    if (Env::bool('TRUST_PROXY', false)) {
        $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        foreach (explode(',', $forwarded) as $candidate) {
            $candidate = trim($candidate);
            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                return $candidate;
            }
        }
    }
    return $remote;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function random_str(int $length = 32): string
{
    return substr(bin2hex(random_bytes((int) ceil($length / 2))), 0, $length);
}

function format_mb(float|int|null $mb, int $precision = 1): string
{
    $mb = (float) ($mb ?? 0);
    if ($mb < 1) {
        return round($mb * 1024) . ' KB';
    }
    if ($mb < 1024) {
        return rtrim(rtrim(number_format($mb, $precision, '.', ''), '0'), '.') . ' MB';
    }
    return rtrim(rtrim(number_format($mb / 1024, 2, '.', ''), '0'), '.') . ' GB';
}

function format_bytes(float|int|null $bytes): string
{
    $bytes = (float) ($bytes ?? 0);
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes) . ' B';
}

function percent(float|int|null $used, float|int|null $max): float
{
    $max = (float) $max;
    if ($max <= 0) {
        return 0.0;
    }
    return min(100, max(0, ((float) $used / $max) * 100));
}

function days_left(?string $date): ?int
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return null;
    }
    $expiry = strtotime($date . ' 23:59:59');
    if ($expiry === false) {
        return null;
    }
    return (int) floor(($expiry - time()) / 86400);
}

function expiry_text(?string $date): string
{
    $days = days_left($date);
    if ($days === null) {
        return '永久有效';
    }
    if ($days < 0) {
        return '已过期 ' . abs($days) . ' 天';
    }
    if ($days === 0) {
        return '今天到期';
    }
    return $days . ' 天后到期';
}

function status_text(string $status): string
{
    return [
        'active' => '运行中',
        'suspended' => '已暂停',
        'expired' => '已到期',
        'pending' => '开通中',
        'terminated' => '已删除',
        'disabled' => '已停用',
        'healthy' => '正常',
    ][$status] ?? $status;
}

function status_class(string $status): string
{
    return [
        'active' => 'success',
        'suspended' => 'warning',
        'expired' => 'danger',
        'pending' => 'info',
        'terminated' => 'neutral',
        'disabled' => 'neutral',
        'healthy' => 'success',
    ][$status] ?? 'neutral';
}

function status_dot(string $status): string
{
    return '<span class="status-dot status-' . e(status_class($status)) . '">' . e(status_text($status)) . '</span>';
}

function active_nav(string $prefix): string
{
    $path = App::currentPath();
    return str_starts_with($path, $prefix) ? 'is-active' : '';
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'S';
    }
    return mb_strtoupper(mb_substr($name, 0, 1));
}

function mask_secret(?string $value, int $visible = 6): string
{
    $value = (string) $value;
    if (strlen($value) <= $visible) {
        return $value;
    }
    return substr($value, 0, $visible) . str_repeat('•', max(4, min(12, strlen($value) - $visible)));
}

function query_url(array $overrides = []): string
{
    $query = array_merge($_GET, $overrides);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }
    $path = App::currentPath();
    return url($path) . ($query ? '?' . http_build_query($query) : '');
}

function pager(array $pagination): string
{
    $page = (int) $pagination['page'];
    $last = (int) $pagination['last_page'];
    if ($last <= 1) {
        return '';
    }
    $start = max(1, $page - 2);
    $end = min($last, $page + 2);
    $html = '<nav class="pagination">';
    $html .= '<a class="page-btn ' . ($page <= 1 ? 'is-disabled' : '') . '" href="' . e(query_url(['page' => max(1, $page - 1)])) . '">' . icon('chevron-left', 15) . '</a>';
    if ($start > 1) {
        $html .= '<a class="page-btn" href="' . e(query_url(['page' => 1])) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= '<a class="page-btn ' . ($i === $page ? 'is-active' : '') . '" href="' . e(query_url(['page' => $i])) . '">' . $i . '</a>';
    }
    if ($end < $last) {
        if ($end < $last - 1) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
        $html .= '<a class="page-btn" href="' . e(query_url(['page' => $last])) . '">' . $last . '</a>';
    }
    $html .= '<a class="page-btn ' . ($page >= $last ? 'is-disabled' : '') . '" href="' . e(query_url(['page' => min($last, $page + 1)])) . '">' . icon('chevron-right', 15) . '</a>';
    $html .= '</nav>';
    return $html;
}

function paginate(int $total, int $page, int $perPage = 20): array
{
    $last = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $last);
    return [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'last_page' => $last,
        'offset' => ($page - 1) * $perPage,
    ];
}

function json_data(mixed $value): string
{
    return e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function truncate(string $value, int $length = 60): string
{
    return mb_strlen($value) > $length ? mb_substr($value, 0, $length) . '…' : $value;
}

function redirect_to(string $path): never
{
    \App\Core\Response::redirect($path);
}

function flash_message(string $type, string $message): void
{
    \App\Core\Session::flash($type, $message);
}

function is_https(): bool
{
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443')) {
        return true;
    }
    return Env::bool('TRUST_PROXY', false)
        && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function app_url(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
    }
    return (is_https() ? 'https://' : 'http://') . $host . App::basePath();
}
