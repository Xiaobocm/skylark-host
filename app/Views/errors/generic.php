<?php
$statusCode = $statusCode ?? 404;
$title = $title ?? '页面不存在';
$message = $message ?? '您访问的页面可能已被移动或删除。';
?>
<div class="auth-body">
    <div style="text-align:center; position:relative; z-index:1;">
        <div style="font-size:96px; font-weight:800; letter-spacing:-.05em; background:linear-gradient(135deg,#aab5ff,#7ee7f7); -webkit-background-clip:text; background-clip:text; color:transparent; line-height:1;"><?= (int) $statusCode ?></div>
        <h1 style="color:#fff; font-size:22px; margin-top:10px; letter-spacing:-.02em;"><?= e($title) ?></h1>
        <p style="color:#a6b1cd; font-size:13px; margin-top:10px; max-width:420px; margin-left:auto; margin-right:auto; line-height:1.7;"><?= e($message) ?></p>
        <div class="flex items-center justify-center gap-12" style="margin-top:28px;">
            <a class="btn btn-light" href="<?= url('/') ?>">返回首页</a>
        </div>
        <div style="margin-top:40px; color:#68758f; font-size:11px;"><?= e(setting('site_name', 'Skyline')) ?></div>
    </div>
</div>
