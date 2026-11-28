<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
?>
<div class="panel">
    <div class="tabs" style="margin:0; padding:0 18px;">
        <a class="tab <?= $tab === 'access' ? 'is-active' : '' ?>" href="<?= url('/user/logs?tab=access' . '&hosting=' . $hosting['id']) ?>">访问日志</a>
        <a class="tab <?= $tab === 'actions' ? 'is-active' : '' ?>" href="<?= url('/user/logs?tab=actions' . '&hosting=' . $hosting['id']) ?>">操作记录</a>
    </div>
    <?php if ($tab === 'access'): ?>
        <?php if ($error): ?><div style="padding:18px 20px 0;"><div class="alert alert-danger" style="margin-bottom:0;"><?= icon('alert', 15) ?><span><?= e($error) ?></span></div></div><?php endif; ?>
        <div class="fm-toolbar" style="border-top:1px solid var(--line);">
            <div class="muted text-xs">最近 200 条访问记录 · 站点 <?= e($hosting['site_name']) ?></div>
            <a class="btn btn-ghost btn-sm" style="margin-left:auto;" href="<?= url('/user/logs?tab=access' . '&hosting=' . $hosting['id']) ?>"><?= icon('refresh', 14) ?> 刷新</a>
        </div>
        <div class="panel-body" style="padding:16px 20px 20px;">
            <?php if ($lines === []): ?>
                <div class="empty" style="padding:40px 20px;"><div class="empty-icon" style="width:46px;height:46px;"><?= icon('terminal', 21) ?></div><div class="empty-title">暂无访问日志</div><div class="empty-sub">网站有访问后，日志会显示在这里</div></div>
            <?php else: ?>
                <div class="code-block" style="max-height:560px; overflow:auto; white-space:pre-wrap; word-break:break-all; line-height:1.8;"><?php foreach ($lines as $line): ?><?= e($line) ?>

<?php endforeach; ?></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>时间</th><th>操作</th><th>内容</th><th>IP</th></tr></thead>
                <tbody>
                <?php if ($lines === []): ?>
                    <tr><td colspan="4"><div class="table-empty">暂无操作记录</div></td></tr>
                <?php else: ?>
                    <?php foreach ($lines as $row): ?>
                        <tr>
                            <td class="text-xs muted nowrap"><?= e($row['created_at']) ?></td>
                            <td><span class="mono text-xs"><?= e($row['action']) ?></span></td>
                            <td><?= e($row['summary']) ?></td>
                            <td class="mono text-xs muted"><?= e($row['ip']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
