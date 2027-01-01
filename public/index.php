<?php
declare(strict_types=1);

use App\Controllers\Admin\ClientController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\HostingController;
use App\Controllers\Admin\IntegrationController;
use App\Controllers\Admin\LogController as AdminLogController;
use App\Controllers\Admin\MonitorController;
use App\Controllers\Admin\PlanController;
use App\Controllers\Admin\ServerController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\UpdateController;
use App\Controllers\AuthController;
use App\Controllers\StatusController;
use App\Controllers\User\AccountController;
use App\Controllers\User\DatabaseController;
use App\Controllers\User\DomainController;
use App\Controllers\User\FileController;
use App\Controllers\User\FtpController;
use App\Controllers\User\LogController as UserLogController;
use App\Controllers\User\SiteController;
use App\Controllers\User\SslController;
use App\Controllers\User\DashboardController as UserDashboardController;
use App\Core\App;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

require __DIR__ . '/../app/bootstrap.php';

$request = new Request();
App::setCurrentPath($request->path());

if (!App::isInstalled()) {
    if (!str_starts_with($request->path(), '/install')) {
        Response::redirect('/install.php');
    }
}

$router = new Router();

$router->get('/', static function (): void {
    if (Auth::admin() !== null) {
        Response::redirect('/admin');
    }
    if (Auth::client() !== null) {
        Response::redirect('/user');
    }
    Response::redirect('/login');
});

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/status', [StatusController::class, 'index']);

/* ---------------------------------------------------------------- 管理后台 */
$router->get('/admin', [DashboardController::class, 'index'], 'admin');

$router->get('/admin/servers', [ServerController::class, 'index'], 'admin');
$router->get('/admin/servers/create', [ServerController::class, 'create'], 'admin');
$router->post('/admin/servers', [ServerController::class, 'store'], 'admin');
$router->get('/admin/servers/{id}', [ServerController::class, 'show'], 'admin');
$router->get('/admin/servers/{id}/edit', [ServerController::class, 'edit'], 'admin');
$router->post('/admin/servers/{id}', [ServerController::class, 'update'], 'admin');
$router->post('/admin/servers/{id}/test', [ServerController::class, 'test'], 'admin');
$router->post('/admin/servers/{id}/regenerate-key', [ServerController::class, 'regenerateKey'], 'admin');
$router->post('/admin/servers/{id}/delete', [ServerController::class, 'destroy'], 'admin');

$router->get('/admin/hostings', [HostingController::class, 'index'], 'admin');
$router->get('/admin/hostings/create', [HostingController::class, 'create'], 'admin');
$router->post('/admin/hostings', [HostingController::class, 'store'], 'admin');
$router->get('/admin/hostings/{id}', [HostingController::class, 'show'], 'admin');
$router->post('/admin/hostings/{id}/suspend', [HostingController::class, 'suspend'], 'admin');
$router->post('/admin/hostings/{id}/unsuspend', [HostingController::class, 'unsuspend'], 'admin');
$router->post('/admin/hostings/{id}/renew', [HostingController::class, 'renew'], 'admin');
$router->post('/admin/hostings/{id}/update', [HostingController::class, 'update'], 'admin');
$router->post('/admin/hostings/{id}/reset-password', [HostingController::class, 'resetPassword'], 'admin');
$router->post('/admin/hostings/{id}/sync', [HostingController::class, 'sync'], 'admin');
$router->post('/admin/hostings/{id}/delete', [HostingController::class, 'destroy'], 'admin');

$router->get('/admin/clients', [ClientController::class, 'index'], 'admin');
$router->get('/admin/clients/create', [ClientController::class, 'create'], 'admin');
$router->post('/admin/clients', [ClientController::class, 'store'], 'admin');
$router->get('/admin/clients/{id}', [ClientController::class, 'show'], 'admin');
$router->get('/admin/clients/{id}/edit', [ClientController::class, 'edit'], 'admin');
$router->post('/admin/clients/{id}', [ClientController::class, 'update'], 'admin');
$router->post('/admin/clients/{id}/toggle', [ClientController::class, 'toggle'], 'admin');
$router->post('/admin/clients/{id}/reset-password', [ClientController::class, 'resetPassword'], 'admin');
$router->post('/admin/clients/{id}/delete', [ClientController::class, 'destroy'], 'admin');

$router->get('/admin/plans', [PlanController::class, 'index'], 'admin');
$router->get('/admin/plans/create', [PlanController::class, 'create'], 'admin');
$router->post('/admin/plans', [PlanController::class, 'store'], 'admin');
$router->get('/admin/plans/{id}/edit', [PlanController::class, 'edit'], 'admin');
$router->post('/admin/plans/{id}', [PlanController::class, 'update'], 'admin');
$router->post('/admin/plans/{id}/delete', [PlanController::class, 'destroy'], 'admin');

$router->get('/admin/settings', [SettingController::class, 'index'], 'admin');
$router->post('/admin/settings/general', [SettingController::class, 'saveGeneral'], 'admin');
$router->post('/admin/settings/api', [SettingController::class, 'saveApi'], 'admin');
$router->post('/admin/settings/provisioning', [SettingController::class, 'saveProvisioning'], 'admin');
$router->post('/admin/settings/security', [SettingController::class, 'saveSecurity'], 'admin');
$router->post('/admin/settings/api-key', [SettingController::class, 'generateApiKey'], 'admin');

$router->get('/admin/logs', [AdminLogController::class, 'index'], 'admin');
$router->get('/admin/integration', [IntegrationController::class, 'index'], 'admin');
$router->get('/admin/monitor', [MonitorController::class, 'index'], 'admin');
$router->post('/admin/monitor/run', [MonitorController::class, 'run'], 'admin');
$router->get('/admin/services', [ServiceController::class, 'index'], 'admin');
$router->post('/admin/services/check', [ServiceController::class, 'check'], 'admin');
$router->get('/admin/update', [UpdateController::class, 'index'], 'admin');
$router->post('/admin/update/check', [UpdateController::class, 'check'], 'admin');
$router->post('/admin/update/diagnostics', [UpdateController::class, 'diagnostics'], 'admin');

/* ---------------------------------------------------------------- 用户面板 */
$router->get('/user', [UserDashboardController::class, 'index'], 'client');
$router->get('/user/site', [SiteController::class, 'index'], 'client');
$router->post('/user/site/php', [SiteController::class, 'updatePhp'], 'client');
$router->post('/user/site/index', [SiteController::class, 'updateIndex'], 'client');
$router->post('/user/site/runpath', [SiteController::class, 'updateRunPath'], 'client');
$router->post('/user/site/rewrite', [SiteController::class, 'updateRewrite'], 'client');

$router->get('/user/domains', [DomainController::class, 'index'], 'client');
$router->post('/user/domains/add', [DomainController::class, 'add'], 'client');
$router->post('/user/domains/remove', [DomainController::class, 'remove'], 'client');
$router->post('/user/domains/sync', [DomainController::class, 'sync'], 'client');

$router->get('/user/files', [FileController::class, 'index'], 'client');
$router->get('/user/files/edit', [FileController::class, 'edit'], 'client');
$router->get('/user/files/download', [FileController::class, 'download'], 'client');
$router->post('/user/files/save', [FileController::class, 'save'], 'client');
$router->post('/user/files/create', [FileController::class, 'create'], 'client');
$router->post('/user/files/delete', [FileController::class, 'delete'], 'client');
$router->post('/user/files/rename', [FileController::class, 'rename'], 'client');
$router->post('/user/files/upload', [FileController::class, 'upload'], 'client');
$router->post('/user/files/unzip', [FileController::class, 'unzip'], 'client');
$router->post('/user/files/compress', [FileController::class, 'compress'], 'client');

$router->get('/user/database', [DatabaseController::class, 'index'], 'client');
$router->post('/user/database/password', [DatabaseController::class, 'resetPassword'], 'client');
$router->post('/user/database/access', [DatabaseController::class, 'access'], 'client');
$router->post('/user/database/backup', [DatabaseController::class, 'backup'], 'client');
$router->post('/user/database/backup-delete', [DatabaseController::class, 'deleteBackup'], 'client');

$router->get('/user/ftp', [FtpController::class, 'index'], 'client');
$router->post('/user/ftp/create', [FtpController::class, 'create'], 'client');
$router->post('/user/ftp/delete', [FtpController::class, 'delete'], 'client');
$router->post('/user/ftp/password', [FtpController::class, 'password'], 'client');
$router->post('/user/ftp/toggle', [FtpController::class, 'toggle'], 'client');

$router->get('/user/ssl', [SslController::class, 'index'], 'client');
$router->post('/user/ssl/apply', [SslController::class, 'apply'], 'client');
$router->post('/user/ssl/force-https', [SslController::class, 'forceHttps'], 'client');
$router->post('/user/ssl/close', [SslController::class, 'close'], 'client');

$router->get('/user/logs', [UserLogController::class, 'index'], 'client');
$router->get('/user/account', [AccountController::class, 'index'], 'client');
$router->post('/user/account/profile', [AccountController::class, 'profile'], 'client');
$router->post('/user/account/password', [AccountController::class, 'password'], 'client');

$router->dispatch($request);
