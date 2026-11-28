<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class App
{
    public const VERSION = '1.0.0';
    public const CODENAME = 'Skyline';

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
