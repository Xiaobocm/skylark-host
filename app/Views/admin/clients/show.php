<?php
$enabled = (int) $client['status'] === 1;
?>
<div class="grid-2" style="grid-template-columns: minmax(280px, .8fr) minmax(0, 1.6fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-body" style="text-align:center; padding-top:28px;">
                <span class="avatar avatar-lg" style="margin:0 auto 12px;"><?= e(initials($client['name'] ?: $client['username'])) ?></span>
                <div style="font-size:18px; font-weight:700;"><?= e($client['name'] ?: $client['username']) ?></div>
                <div class="muted text-sm mono" style="margin-top:3px;"><?= e($client['username']) ?></div>
                <div style="margin-top:12px;"><?= $enabled ? '<span class="status-dot status-success">账号正常</span>' : '<span class="status-dot status-neutral">已停用</span>' ?></div>
                <div class="divider"></div>
                <div class="detail-list" style="grid-template-columns:1fr; text-align:left;">
                    <div class="detail-item"><div class="label-text">邮箱</div><div class="value" style="font-weight:500;"><?= e($client['email'] ?: '—') ?></div></div>
                    <div class="detail-item"><div class="label-text">手机</div><div class="value" style="font-weight:500;"><?= e($client['phone'] ?: '—') ?></div></div>
                    <div class="detail-item"><div class="label-text">注册时间</div><div class="value" style="font-weight:500;"><?= e($client['created_at']) ?></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">最后登录</div><div class="value" style="font-weight:500;"><?= $client['last_login_at'] ? e($client['last_login_at']) . ' · ' . e($client['last_login_ip']) : '从未登录' ?></div></div>
                </div>
                <?php if ($client['note']): ?><div class="alert alert-info" style="margin:16px 0 0; text-align:left;"><?= icon('info', 15) ?><span><?= e($client['note']) ?></span></div><?php endif; ?>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">账户操作</div></div></div>
            <div class="panel-body flex-col gap-8">
                <a class="btn btn-ghost btn-block" href="<?= url('/admin/clients/' . $client['id'] . '/edit') ?>"><?= icon('edit', 15) ?> 编辑资料</a>
                <form action="<?= url('/admin/clients/' . $client['id'] . '/toggle') ?>" method="post" data-confirm="<?= $enabled ? '停用后客户将无法登录面板，但不会影响主机运行。确定停用吗？' : '确定重新启用该客户账号吗？' ?>" data-confirm-title="<?= $enabled ? '停用客户' : '启用客户' ?>" data-confirm-style="<?= $enabled ? '' : 'primary' ?>" data-confirm-button="<?= $enabled ? '确认停用' : '确认启用' ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-block" type="submit"><?= icon('power', 15) ?> <?= $enabled ? '停用账号' : '启用账号' ?></button>
                </form>
                <button class="btn btn-ghost btn-block" type="button" data-modal-open="#client-password-modal"><?= icon('key', 15) ?> 重置登录密码</button>
                <?php if (\App\Models\Client::hostingCount((int) $client['id']) === 0): ?>
                    <form action="<?= url('/admin/clients/' . $client['id'] . '/delete') ?>" method="post" data-confirm="确定删除该客户吗？此操作不可恢复。" data-confirm-title="删除客户">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger-soft btn-block" type="submit"><?= icon('trash', 15) ?> 删除客户</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy"><div class="panel-title">名下主机</div><div class="panel-sub">共 <?= count($hostings) ?> 台虚拟主机</div></div>
            <div class="panel-actions"><a class="btn btn-primary btn-sm" href="<?= url('/admin/hostings/create?client_id=' . $client['id']) ?>"><?= icon('plus', 14) ?> 为他开通主机</a></div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>主机</th><th>套餐 / 配额</th><th>到期</th><th>状态</th><th></th></tr></thead>
                <tbody>
                <?php if ($hostings === []): ?>
                    <tr><td colspan="5"><div class="table-empty">该客户还没有主机</div></td></tr>
                <?php else: ?>
                    <?php foreach ($hostings as $hosting): ?>
                        <tr>
                            <td>
                                <div class="cell-main"><?= e($hosting['primary_domain'] ?: $hosting['username']) ?></div>
                                <div class="cell-sub mono"><?= e($hosting['username']) ?> · <?= e($hosting['server_name']) ?></div>
                            </td>
                            <td>
                                <div class="cell-main" style="font-weight:500;"><?= e(format_mb($hosting['web_mb'])) ?> / <?= e(format_mb($hosting['db_mb'])) ?></div>
                                <div class="cell-sub"><?= (int) $hosting['traffic_gb'] ?> GB 流量 · PHP <?= e($hosting['php_version']) ?></div>
                            </td>
                            <td>
                                <div class="cell-main" style="font-weight:500;"><?= e($hosting['expiry_date'] ?: '永久') ?></div>
                                <div class="cell-sub"><?= e(expiry_text($hosting['expiry_date'])) ?></div>
                            </td>
                            <td><?= status_dot($hosting['status']) ?></td>
                            <td class="right"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings/' . $hosting['id']) ?>">管理</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal" id="client-password-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-head">
            <div><div class="modal-title">重置客户登录密码</div><div class="modal-sub">不会影响主机 FTP 与数据库密码</div></div>
            <button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button>
        </div>
        <form action="<?= url('/admin/clients/' . $client['id'] . '/reset-password') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-field">
                <label class="label" for="new_password">新密码</label>
                <div class="input-group">
                    <input class="input" type="text" id="new_password" name="new_password" minlength="6" required>
                    <button class="btn btn-ghost" type="button" data-generate-password="#new_password"><?= icon('refresh', 14) ?> 随机</button>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">确认重置</button>
            </div>
        </form>
    </div>
</div>
