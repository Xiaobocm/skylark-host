<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $adminCache = null;
    private static ?array $clientCache = null;
    private static bool $adminLoaded = false;
    private static bool $clientLoaded = false;

    public static function admin(): ?array
    {
        if (self::$adminLoaded) {
            return self::$adminCache;
        }
        self::$adminLoaded = true;
        $id = (int) ($_SESSION['admin_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        self::$adminCache = Database::first('SELECT * FROM `sky_admins` WHERE `id` = ? AND `status` = 1', [$id]);
        return self::$adminCache;
    }

    public static function client(): ?array
    {
        if (self::$clientLoaded) {
            return self::$clientCache;
        }
        self::$clientLoaded = true;
        $id = (int) ($_SESSION['client_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        self::$clientCache = Database::first('SELECT * FROM `sky_clients` WHERE `id` = ? AND `status` = 1', [$id]);
        return self::$clientCache;
    }

    public static function attemptAdmin(string $username, string $password): bool|string
    {
        $admin = Database::first('SELECT * FROM `sky_admins` WHERE `username` = ? LIMIT 1', [$username]);
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            self::recordAttempt('admin', $username, false);
            return '账号或密码不正确';
        }
        if ((int) $admin['status'] !== 1) {
            self::recordAttempt('admin', $username, false);
            return '该管理员账号已被停用';
        }
        self::recordAttempt('admin', $username, true);
        Session::regenerate();
        $_SESSION['admin_id'] = (int) $admin['id'];
        unset($_SESSION['client_id']);
        Database::update('sky_admins', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => client_ip(),
        ], '`id` = ?', [$admin['id']]);
        self::$adminLoaded = false;
        self::$adminCache = null;
        return true;
    }

    public static function attemptClient(string $username, string $password): bool|string
    {
        $client = Database::first('SELECT * FROM `sky_clients` WHERE `username` = ? LIMIT 1', [$username]);
        if (!$client || !password_verify($password, $client['password_hash'])) {
            self::recordAttempt('client', $username, false);
            return '账号或密码不正确';
        }
        if ((int) $client['status'] !== 1) {
            self::recordAttempt('client', $username, false);
            return '该账号已被停用，请联系服务商';
        }
        self::recordAttempt('client', $username, true);
        Session::regenerate();
        $_SESSION['client_id'] = (int) $client['id'];
        unset($_SESSION['admin_id']);
        Database::update('sky_clients', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => client_ip(),
        ], '`id` = ?', [$client['id']]);
        self::$clientLoaded = false;
        self::$clientCache = null;
        return true;
    }

    public static function loginClient(array $client): void
    {
        Session::regenerate();
        $_SESSION['client_id'] = (int) $client['id'];
        unset($_SESSION['admin_id']);
        self::$clientLoaded = false;
        self::$clientCache = null;
    }

    public static function logoutAdmin(): void
    {
        unset($_SESSION['admin_id']);
        self::$adminLoaded = false;
        self::$adminCache = null;
    }

    public static function logoutClient(): void
    {
        unset($_SESSION['client_id']);
        self::$clientLoaded = false;
        self::$clientCache = null;
    }

    public static function requireAdmin(): void
    {
        if (self::admin() === null) {
            if (str_starts_with((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                Response::json(['code' => 401, 'msg' => '请先登录'], 401);
            }
            Session::set('_intended_admin', $_SERVER['REQUEST_URI'] ?? '/admin');
            Response::redirect('/login?role=admin');
        }
    }

    public static function requireClient(): void
    {
        if (self::client() === null) {
            Session::set('_intended_client', $_SERVER['REQUEST_URI'] ?? '/user');
            Response::redirect('/login?role=client');
        }
    }

    public static function tooManyAttempts(string $guard, string $username): bool
    {
        $since = date('Y-m-d H:i:s', time() - 900);
        $ip = client_ip();
        $count = Database::value(
            "SELECT COUNT(*) FROM `sky_login_attempts` WHERE `guard` = ? AND `username` = ? AND `ip` = ? AND `success` = 0 AND `created_at` >= ?",
            [$guard, $username, $ip, $since]
        );
        if ((int) $count >= 8) {
            return true;
        }
        // 同一 IP 对同一入口（admin / client）的总失败次数上限，防止更换用户名暴力枚举
        $ipCount = Database::value(
            "SELECT COUNT(*) FROM `sky_login_attempts` WHERE `guard` = ? AND `ip` = ? AND `success` = 0 AND `created_at` >= ?",
            [$guard, $ip, $since]
        );
        return (int) $ipCount >= 30;
    }

    private static function recordAttempt(string $guard, string $username, bool $success): void
    {
        try {
            Database::insert('sky_login_attempts', [
                'guard' => $guard,
                'username' => mb_substr($username, 0, 128),
                'ip' => client_ip(),
                'success' => $success ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
