<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Database;
use App\Core\Env;
use App\Core\Session;
use App\Core\View;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(BASE_PATH . '/.env');

date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'Asia/Shanghai'));
mb_internal_encoding('UTF-8');

$debug = Env::bool('APP_DEBUG', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php.log');

require BASE_PATH . '/app/helpers.php';

// 计算应用所在子目录，兼容站点根目录 / public 目录两种部署方式
$publicDir = str_replace('\\', '/', (string) realpath(BASE_PATH . '/public'));
$docRoot = str_replace('\\', '/', (string) realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')));
if ($docRoot !== '' && str_starts_with($publicDir, $docRoot)) {
    App::setBasePath(rtrim(substr($publicDir, strlen($docRoot)), '/'));
} else {
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($scriptName), '/');
    App::setBasePath($dir === '.' || $dir === '/' ? '' : $dir);
}

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $e): void {
        App::logError($e);
        if (Env::bool('APP_DEBUG', false)) {
            View::errorPage(500, '系统错误', $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }
        View::errorPage(500, '系统开小差了', '服务器处理请求时发生错误，请稍后重试。');
    });
}

if (App::isInstalled()) {
    Database::connect([
        'driver' => Env::get('DB_DRIVER', 'mysql'),
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', 3306),
        'database' => Env::get('DB_DATABASE', ''),
        'username' => Env::get('DB_USERNAME', ''),
        'password' => Env::get('DB_PASSWORD', ''),
    ]);
    App::migrate();
}

if (PHP_SAPI !== 'cli') {
    // 基础安全响应头（Apache 下 .htaccess 也会设置，Nginx / 内置服务器依赖这里）
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-Permitted-Cross-Domain-Policies: none');
    }
    Session::start();
    \App\Core\Lang::locale();
}
