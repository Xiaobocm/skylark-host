<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Settings;
use App\Core\App;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

if (\App\Core\App::isInstalled()) {
    header('Location: ' . url('/'));
    exit;
}

$step = (int) ($_GET['step'] ?? 1);
$errors = [];
$checks = [];

function req(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function run_checks(): array
{
    $items = [
        ['PHP 版本 >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION],
        ['PDO 扩展', extension_loaded('pdo'), ''],
        ['PDO MySQL / SQLite 驱动', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'), ''],
        ['mbstring 扩展', extension_loaded('mbstring'), ''],
        ['openssl 扩展', extension_loaded('openssl'), ''],
        ['curl 扩展', extension_loaded('curl'), ''],
        ['storage 目录可写', is_writable(BASE_PATH . '/storage'), BASE_PATH . '/storage'],
        ['项目根目录可写（写入 .env）', is_writable(BASE_PATH), BASE_PATH],
        ['public/.htaccess 存在', is_file(BASE_PATH . '/public/.htaccess'), ''],
    ];
    return array_map(static fn ($i) => ['label' => $i[0], 'ok' => $i[1], 'value' => $i[2]], $items);
}

$success = null;
$installed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify() || $errors[] = '表单令牌已失效，请刷新页面重试。';

    $driver = ($_POST['driver'] ?? '') === 'sqlite' ? 'sqlite' : 'mysql';
    $adminUsername = trim((string) ($_POST['admin_username'] ?? ''));
    $adminPassword = (string) ($_POST['admin_password'] ?? '');
    $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
    if ($driver === 'mysql') {
        foreach (['db_host' => '数据库地址', 'db_port' => '数据库端口', 'db_database' => '数据库名', 'db_username' => '数据库用户名'] as $key => $label) {
            if (trim((string) ($_POST[$key] ?? '')) === '') {
                $errors[] = $label . '不能为空';
            }
        }
        $port = (int) ($_POST['db_port'] ?? 0);
        if ($port < 1 || $port > 65535) {
            $errors[] = '数据库端口需在 1-65535 之间';
        }
        $host = trim((string) ($_POST['db_host'] ?? ''));
        if ($host !== '' && !preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
            $errors[] = '数据库地址格式不正确';
        }
    }
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{1,63}$/', $adminUsername)) {
        $errors[] = '管理员账号需为 2-64 位字母、数字、下划线、点或短横线，且以字母或数字开头';
    }
    if (strlen($adminPassword) < 8 || strlen($adminPassword) > 128) {
        $errors[] = '管理员密码长度需为 8-128 位';
    }
    if ($adminPassword !== (string) ($_POST['admin_password_confirmation'] ?? '')) {
        $errors[] = '两次输入的管理员密码不一致';
    }
    if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = '管理员邮箱格式不正确';
    }

    if ($errors === []) {
        $database = BASE_PATH . '/storage/data.sqlite';
        try {
            if ($driver === 'sqlite') {
                if (!is_dir(dirname($database))) {
                    mkdir(dirname($database), 0775, true);
                }
                Database::connect(['driver' => 'sqlite', 'database' => $database]);
            } else {
                $host = trim((string) $_POST['db_host']);
                $port = (int) $_POST['db_port'];
                $username = trim((string) $_POST['db_username']);
                $password = (string) $_POST['db_password'];
                $database = trim((string) $_POST['db_database']);
                if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
                    throw new RuntimeException('数据库名只能包含字母、数字和下划线');
                }
                // 预检连接（不选库）
                try {
                    $probe = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_TIMEOUT => 8,
                    ]);
                } catch (PDOException $e) {
                    throw new RuntimeException('无法连接 MySQL：' . $e->getMessage() . '（请检查地址、端口、账号密码，以及 MySQL 用户是否允许来自本机的连接）');
                }
                $version = $probe->query('SELECT VERSION()')->fetchColumn();
                if (version_compare((string) $version, '5.5.0', '<')) {
                    throw new RuntimeException('MySQL 版本过低（' . $version . '），需要 5.5 及以上');
                }
                // 自动建库（多数 root 账户可用，无权限时给出明确提示）
                if (!empty($_POST['db_create'])) {
                    try {
                        $probe->exec("CREATE DATABASE IF NOT EXISTS `{$database}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    } catch (PDOException $e) {
                        throw new RuntimeException('自动创建数据库失败：' . $e->getMessage() . '（请手动创建后取消勾选自动建库）');
                    }
                }
                Database::connect([
                    'driver' => 'mysql',
                    'host' => $host,
                    'port' => $port,
                    'database' => $database,
                    'username' => $username,
                    'password' => $password,
                ]);
            }

            $schemaFile = BASE_PATH . '/database/schema.' . ($driver === 'sqlite' ? 'sqlite' : 'mysql') . '.sql';
            $sql = (string) file_get_contents($schemaFile);
            if ($driver === 'mysql') {
                $lines = [];
                foreach (explode("
", $sql) as $line) {
                    if (!str_starts_with(ltrim($line), '--')) {
                        $lines[] = $line;
                    }
                }
                foreach (array_filter(array_map('trim', explode(';', implode("
", $lines)))) as $statement) {
                    if ($statement !== '') {
                        Database::run($statement);
                    }
                }
            } else {
                foreach (preg_split('/;[\r\n]+/', $sql) as $statement) {
                    $statement = trim($statement);
                    $statement = preg_replace('/^--[^\r\n]*[\r\n]+/m', '', $statement);
                    $statement = trim($statement);
                    if ($statement === '' || str_starts_with(strtoupper($statement), 'PRAGMA')) {
                        continue;
                    }
                    Database::run($statement);
                }
            }

            if ((int) Database::value('SELECT COUNT(*) FROM `sky_admins`') === 0) {
                Database::insert('sky_admins', [
                    'username' => $adminUsername,
                    'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                    'name' => '超级管理员',
                    'email' => $adminEmail,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $envValues = [
                'APP_NAME' => trim((string) ($_POST['site_name'] ?? 'SkyLark Host')),
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_KEY' => \App\Core\Crypto::generateKey(),
                'APP_TIMEZONE' => 'Asia/Shanghai',
                'DB_DRIVER' => $driver,
                'DB_HOST' => trim((string) ($_POST['db_host'] ?? '127.0.0.1')),
                'DB_PORT' => (string) ($_POST['db_port'] ?? '3306'),
                'DB_DATABASE' => $driver === 'sqlite' ? $database : trim((string) $_POST['db_database']),
                'DB_USERNAME' => trim((string) ($_POST['db_username'] ?? '')),
                'DB_PASSWORD' => (string) ($_POST['db_password'] ?? ''),
                'SESSION_NAME' => 'skylark_session',
                'SESSION_LIFETIME' => '7200',
            ];
            $envContent = '';
            foreach ($envValues as $key => $value) {
                // 清理换行、引号与控制字符，防止 .env 注入
                $clean = str_replace(["'", '"', "\r", "\n", "\0"], '', (string) $value);
                $envContent .= $key . "='" . $clean . "'\n";
            }
            if (@file_put_contents(BASE_PATH . '/.env', $envContent, LOCK_EX) === false) {
                throw new RuntimeException('无法写入 .env 文件，请检查项目根目录写权限');
            }
            @chmod(BASE_PATH . '/.env', 0600);
            Env::set($envValues);
            Settings::set('site_name', $envValues['APP_NAME']);
            Settings::setMany(['app_version' => App::VERSION, 'version' => App::VERSION, 'edition' => 'community']);

            @file_put_contents(BASE_PATH . '/storage/installed.lock', date('Y-m-d H:i:s'));
            $installed = true;
        } catch (Throwable $e) {
            $errors[] = '安装失败：' . $e->getMessage();
        }
    }
}

$checks = run_checks();
$allOk = count(array_filter($checks, static fn ($c) => $c['ok'])) === count($checks);
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>安装向导 · 霄鸾 SkyLark Host</title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
    <div class="auth-shell" style="max-width: 1120px; min-height: 640px;">
        <div class="auth-brand">
            <div class="flex items-center gap-12">
                <span class="brand-mark"><?= icon('layers', 24) ?></span>
                <span>
                    <span class="auth-brand-name" style="display:block;">霄鸾 SkyLark</span>
                    <span class="auth-brand-sub">INSTALLATION</span>
                </span>
            </div>
            <div style="margin-bottom:14px;"><span class="badge badge-brand">社区版 v<?= e(App::VERSION) ?></span> <span class="badge badge-neutral">永久免费 · 开源</span></div>
<div class="auth-headline" style="font-size:26px;">五分钟<br><span>完成系统安装</span></div>
            <p class="auth-lead">检测运行环境 → 连接数据库 → 创建管理员 → 完成安装。全程无需命令行。</p>
            <div class="auth-features" style="margin-top:26px;">
                <div class="auth-feature"><span class="auth-feature-icon"><?= icon('check-circle', 15) ?></span><span>支持 MySQL 与 SQLite，自动建表</span></div>
                <div class="auth-feature"><span class="auth-feature-icon"><?= icon('check-circle', 15) ?></span><span>自动生成加密密钥与配置文件</span></div>
                <div class="auth-feature"><span class="auth-feature-icon"><?= icon('check-circle', 15) ?></span><span>PHP 8.1+，无需 Composer 依赖</span></div>
            </div>
            <div class="auth-legal">
                    社区版 · 永久免费 · 当前版本 v<?= e(App::VERSION) ?> · 最后维护 <?= e(App::RELEASE_DATE) ?><br>
                    开发团队 <?= e(App::TEAM) ?> · 仓库 <a href="<?= e(App::REPOSITORY) ?>" target="_blank" rel="noopener" style="color:#aab5ff;">github.com/xiaobocm/skylark-host</a>
                </div>
        </div>

        <div class="auth-panel">
            <div class="auth-panel-inner" style="max-width: 420px;">
                <div class="flex items-center gap-12" style="margin-bottom: 22px;">
                    <span class="stat-icon" style="width:42px;height:42px;"><?= icon('download', 20) ?></span>
                    <div><div style="font-weight:700; font-size:17px;">安装向导</div><div class="text-xs muted">按照提示完成部署</div></div>
                </div>

                <?php if ($installed): ?>
                    <div class="alert alert-success"><?= icon('check-circle', 15) ?><span>安装完成！系统已就绪（社区版 v<?= e(App::VERSION) ?> · 永久免费）。更新请前往 GitHub 仓库：<?= e(App::REPOSITORY) ?></span></div>
                    <div class="detail-list" style="grid-template-columns:1fr; margin-bottom:18px;">
                        <div class="detail-item"><div class="label-text">管理后台</div><div class="value mono" style="font-size:12px;"><?= e(app_url()) ?>/login?role=admin</div></div>
                        <div class="detail-item" style="border-bottom:0;"><div class="label-text">客户面板</div><div class="value mono" style="font-size:12px;"><?= e(app_url()) ?>/login?role=client</div></div>
                    </div>
                    <a class="btn btn-primary btn-block btn-lg" href="<?= url('/login?role=admin') ?>">进入管理后台</a>
                    <div class="alert alert-warning" style="margin-top:16px; margin-bottom:0;">
                        <?= icon('alert', 15) ?>
                        <span>请手动删除 <code>public/install.php</code> 或确保 <code>storage/installed.lock</code> 不可访问，再开始正式使用。</span>
                    </div>
                <?php else: ?>
                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger"><?= icon('alert', 15) ?><span><?= e(implode('；', $errors)) ?></span></div>
                    <?php endif; ?>

                    <div class="section-title">环境检测</div>
                    <div class="panel" style="margin-bottom: 18px;">
                        <div class="panel-body" style="padding: 14px 16px;">
                            <?php foreach ($checks as $check): ?>
                                <div class="flex items-center justify-between" style="padding:5px 0; font-size:12.5px;">
                                    <span class="ink-2"><?= e($check['label']) ?></span>
                                    <span class="badge <?= $check['ok'] ? 'badge-success' : 'badge-danger' ?>"><?= $check['ok'] ? e($check['value'] ?: '通过') : '不通过' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (!$allOk): ?>
                        <div class="alert alert-warning"><?= icon('alert', 15) ?><span>部分环境检测未通过，请修复后再继续安装。</span></div>
                    <?php endif; ?>

                    <form method="post" action="<?= url('/install.php') ?>">
                        <?= csrf_field() ?>
                        <div class="section-title">数据库连接</div>
                        <div class="form-field" style="margin-bottom:12px;">
                            <label class="label">数据库类型</label>
                            <div class="flex gap-12">
                                <label class="check"><input type="radio" name="driver" value="mysql" checked> <span>MySQL（生产推荐）</span></label>
                                <label class="check"><input type="radio" name="driver" value="sqlite"> <span>SQLite（体验用）</span></label>
                            </div>
                        </div>
                        <div class="form-grid" style="grid-template-columns:1fr 100px;">
                            <div class="form-field">
                                <label class="label" for="db_host">数据库地址</label>
                                <input class="input" type="text" id="db_host" name="db_host" value="127.0.0.1">
                            </div>
                            <div class="form-field">
                                <label class="label" for="db_port">端口</label>
                                <input class="input" type="number" id="db_port" name="db_port" value="3306">
                            </div>
                            <div class="form-field">
                                <label class="label" for="db_database">数据库名</label>
                                <input class="input" type="text" id="db_database" name="db_database" value="skylark_host" placeholder="需提前创建">
                            </div>
                            <div class="form-field">
                                <label class="label" for="db_username">用户名</label>
                                <input class="input" type="text" id="db_username" name="db_username" value="root">
                            </div>
                            <div class="form-field full">
                                <label class="label" for="db_password">密码</label>
                                <input class="input" type="password" id="db_password" name="db_password">
                            </div>
                            <div class="form-field full">
                                <label class="check"><input type="checkbox" name="db_create" value="1" checked> <span>自动创建数据库（需账号有建库权限）</span></label>
                            </div>
                        </div>

                        <div class="divider"></div>
                        <div class="section-title">站点信息</div>
                        <div class="form-field" style="margin-bottom:12px;">
                            <label class="label" for="site_name">站点名称</label>
                            <input class="input" type="text" id="site_name" name="site_name" value="SkyLark Host">
                        </div>

                        <div class="section-title">管理员账号</div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label class="label" for="admin_username">账号</label>
                                <input class="input" type="text" id="admin_username" name="admin_username" value="admin" required>
                            </div>
                            <div class="form-field">
                                <label class="label" for="admin_email">邮箱</label>
                                <input class="input" type="email" id="admin_email" name="admin_email">
                            </div>
                            <div class="form-field">
                                <label class="label" for="admin_password">密码</label>
                                <input class="input" type="password" id="admin_password" name="admin_password" minlength="8" required>
                            </div>
                            <div class="form-field">
                                <label class="label" for="admin_password_confirmation">确认密码</label>
                                <input class="input" type="password" id="admin_password_confirmation" name="admin_password_confirmation" minlength="8" required>
                            </div>
                        </div>

                        <button class="btn btn-primary btn-block btn-lg" type="submit" style="margin-top:20px;" <?= $allOk ? '' : 'disabled' ?>><?= icon('check', 17) ?> 开始安装</button>
                    </form>
                    <div class="auth-footer">安装完成后此文件建议删除 · 数据库结构将自动创建</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
