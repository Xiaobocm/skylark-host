<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if (!\App\Core\App::isInstalled()) {
    echo '系统尚未安装';
    exit;
}

(new \App\Controllers\Api\CronController())->legacy();
