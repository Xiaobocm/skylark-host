<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!\App\Core\App::isInstalled()) {
    echo json_encode(['code' => 100, 'msg' => '系统尚未安装'], JSON_UNESCAPED_UNICODE);
    exit;
}

(new \App\Controllers\Api\LegacyApiController())->handle();
