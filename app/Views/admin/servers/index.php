<?php
$servers = $servers ?? [];
?>
<?php if ($servers === []): ?>
    <div class="panel">
        <div class="empty" style="padding: 70px 24px;">
            <div class="empty-icon"><?= icon('server', 26) ?></div>
            <div class="empty-title">还没有接入宝塔节点</div>
            <div class="empty-sub">添加第一台宝塔面板后，就可以开始开通虚拟主机了</div>
            <a class="btn btn-primary" href="<?= url('/admin/servers/create') ?>"><?= icon('plus', 16) ?> 添加宝塔节点</a>
        </div>
    </div>
<?php else: ?>
    <div class="server-grid">
        <?php foreach ($servers as $server): ?>
            <?php
            $healthy = $server['status'] === 'active' && ((int) $server['last_check_ok'] === 1 || !$server['last_check_at']);
            $pulseClass = $server['status'] !== 'active' ? 'is-off' : ($server['last_check_at'] && (int) $server['last_check_ok'] === 0 ? 'is-bad' : '');
            ?>
            <div class="server-card">
                <div class="server-card-head">
                    <span class="server-icon"><?= icon('server', 20) ?></span>
                    <div style="min-width:0;">
                        <div class="server-name truncate"><?= e($server['name']) ?></div>
                        <div class="server-code"><?= e($server['code']) ?></div>
                    </div>
                    <span class="status-dot status-<?= $server['status'] === 'active' ? 'success' : 'neutral' ?>"><?= $server['status'] === 'active' ? '已启用' : '已停用' ?></span>
                </div>
                <div class="server-metrics">
                    <div class="server-metric"><span>主机</span><strong><?= (int) $server['hosting_count'] ?></strong></div>
                    <div class="server-metric"><span>运行</span><strong><?= (int) $server['active_count'] ?></strong></div>
                    <div class="server-metric"><span>系统</span><strong style="font-size:12px; line-height:1.9;"><?= $server['os_type'] === 'windows' ? 'Win' : 'Linux' ?></strong></div>
                </div>
                <div class="server-address"><?= icon('globe', 14) ?> <?= e($server['host']) ?>:<?= (int) $server['port'] ?> <span class="kbd"><?= $server['secure'] ? 'HTTPS' : 'HTTP' ?></span></div>
                <div class="server-card-foot">
                    <span class="server-pulse <?= $pulseClass ?>"></span>
                    <span class="text-xs muted"><?= $server['last_check_at'] ? '检查于 ' . e(date('m-d H:i', strtotime($server['last_check_at']))) : '尚未检测' ?></span>
                    <span class="right"></span>
                    <a class="btn btn-ghost btn-sm" href="<?= url('/admin/servers/' . $server['id']) ?>">详情</a>
                    <form action="<?= url('/admin/servers/' . $server['id'] . '/test') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-soft btn-sm" type="submit"><?= icon('refresh', 14) ?> 测试</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
