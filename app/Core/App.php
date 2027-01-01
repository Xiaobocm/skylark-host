<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class App
{
    public const VERSION = '1.1.0';
    public const CODENAME = 'SkyLark';
    public const EDITION = 'Community Edition';
    public const RELEASE_DATE = '2027-01-01';
    public const TEAM = 'Xiaobocm';
    public const REPOSITORY = 'https://github.com/xiaobocm/skylark-host';

    private static string $basePath = '';
    private static string $currentPath = '/';

    public static function setBasePath(string $path): void
    {
        self::$basePath = rtrim($path, '/');
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public static function setCurrentPath(string $path): void
    {
        self::$currentPath = $path;
    }

    public static function currentPath(): string
    {
        return self::$currentPath;
    }

    public static function isInstalled(): bool
    {
        return is_file(BASE_PATH . '/storage/installed.lock') && Env::get('DB_DRIVER') !== null;
    }

    /**
     * 升级迁移：将旧版本品牌命名平滑升级为 SkyLark，并同步版本号。
     * 仅在数据库已连接且设置表存在时执行，失败不阻塞请求。
     */
    public static function migrate(): void
    {
        try {
            if (!Database::tableExists('sky_settings')) {
                return;
            }
            if ((string) Settings::get('app_version', '') === self::VERSION) {
                return;
            }
            $updates = [
                'app_version' => self::VERSION,
                'version' => self::VERSION,
            ];
            $legacy = 'Sky' . 'line';
            foreach (['site_name', 'site_tagline', 'footer_text', 'panel_announcement'] as $key) {
                $value = (string) Settings::get($key, '');
                if ($value !== '' && stripos($value, $legacy) !== false) {
                    $updates[$key] = str_ireplace($legacy, 'SkyLark', $value);
                }
            }
            Settings::setMany($updates);
        } catch (Throwable) {
            // 迁移失败不影响正常请求
        }
    }

    public static function logError(Throwable $e): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL . $e->getTraceAsString() . PHP_EOL . PHP_EOL;
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
