<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
?>
<?php if ($warning): ?><div class="alert alert-warning"><?= icon('alert', 15) ?><span><?= e($warning) ?></span></div><?php endif; ?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(300px, .8fr); align-items:start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy"><div class="panel-title">FTP 账户</div><div class="panel-sub">用于上传与管理网站文件</div></div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>用户名</th><th>目录</th><th>类型</th><th>状态</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td>
                            <div class="cell-main mono"><?= e($account['name']) ?></div>
                            <?php if ($account['primary']): ?><div class="cell-sub"><span class="badge badge-brand" style="height:20px;font-size:10px;">主账户</span></div><?php endif; ?>
                        </td>
                        <td class="text-xs muted mono"><?= e($account['path'] ?: $sitePath) ?></td>
                        <td><span class="badge badge-neutral"><?= $account['primary'] ? '主账户' : '子账户' ?></span></td>
                        <td><span class="status-dot status-<?= $account['status'] ? 'success' : 'neutral' ?>"><?= $account['status'] ? '正常' : '已停用' ?></span></td>
                        <td>
                            <div class="table-actions">
                                <button class="btn btn-ghost btn-xs" type="button" data-ftp-password="<?= e($account['name']) ?>" data-ftp-id="<?= e($account['id']) ?>"><?= icon('key', 13) ?> 密码</button>
                                <form action="<?= url('/user/ftp/toggle' . $param) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="ftp_id" value="<?= e($account['id']) ?>">
                                    <input type="hidden" name="username" value="<?= e($account['name']) ?>">
                                    <input type="hidden" name="current_disabled" value="<?= $account['status'] ? '0' : '1' ?>">
                                    <button class="btn btn-ghost btn-xs" type="submit"><?= $account['status'] ? '停用' : '启用' ?></button>
                                </form>
                                <?php if (!$account['primary']): ?>
                                    <form action="<?= url('/user/ftp/delete' . $param) ?>" method="post" data-confirm="确定删除 FTP 账户「<?= e($account['name']) ?>」吗？" data-confirm-title="删除 FTP 账户">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="ftp_id" value="<?= e($account['id']) ?>">
                                        <input type="hidden" name="username" value="<?= e($account['name']) ?>">
                                        <button class="btn btn-danger-soft btn-xs" type="submit"><?= icon('trash', 13) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="panel-foot">
            <div class="flex items-center gap-8 muted text-xs"><?= icon('info', 14) ?> 子账户与主账户共用站点目录，可分配给不同开发者使用。</div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">FTP 连接信息</div></div></div>
            <div class="panel-body">
                <div class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item"><div class="label-text">FTP 地址</div><div class="value mono"><?= e($ftpHost) ?></div></div>
                    <div class="detail-item"><div class="label-text">端口</div><div class="value">21（默认）</div></div>
                    <div class="detail-item"><div class="label-text">主账户</div><div class="value mono"><?= e($hosting['ftp_user']) ?></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">主账户密码</div><div class="value mono" id="ftp-main-pass"><?= e($ftpPassword ?: '未设置') ?></div></div>
                </div>
                <div class="flex gap-8" style="margin-top:14px;">
                    <button class="btn btn-ghost btn-sm" type="button" data-copy-target="#ftp-main-pass" data-copy=""><?= icon('copy', 14) ?> 复制密码</button>
                    <button class="btn btn-ghost btn-sm" type="button" data-ftp-password="<?= e($hosting['ftp_user']) ?>" data-ftp-id="<?= e($hosting['ftp_id']) ?>"><?= icon('key', 14) ?> 修改密码</button>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">添加 FTP 子账户</div><div class="panel-sub">分配给协作开发者</div></div></div>
            <form action="<?= url('/user/ftp/create' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field" style="margin-bottom:12px;">
                        <label class="label" for="ftp_username">用户名</label>
                        <input class="input mono" type="text" id="ftp_username" name="username" placeholder="例如 dev_team" pattern="[a-z][a-z0-9_]{2,19}" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="ftp_password">密码</label>
                        <div class="input-group">
                            <input class="input" type="text" id="ftp_password" name="password" minlength="6" required>
                            <button class="btn btn-ghost" type="button" data-generate-password="#ftp_password"><?= icon('refresh', 14) ?></button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block" style="margin-top:14px;" type="submit"><?= icon('plus', 15) ?> 创建账户</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="ftp-password-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-head"><div><div class="modal-title">修改 FTP 密码</div><div class="modal-sub" id="ftp-password-name">—</div></div><button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button></div>
        <form action="<?= url('/user/ftp/password' . $param) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="ftp_id" id="ftp-password-id">
            <input type="hidden" name="username" id="ftp-password-user">
            <div class="form-field">
                <label class="label" for="ftp_new_password">新密码</label>
                <div class="input-group">
                    <input class="input" type="text" id="ftp_new_password" name="new_password" minlength="6" required>
                    <button class="btn btn-ghost" type="button" data-generate-password="#ftp_new_password"><?= icon('refresh', 14) ?> 随机</button>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">确认修改</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.querySelectorAll('[data-ftp-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const username = this.getAttribute('data-ftp-password');
            document.getElementById('ftp-password-name').textContent = username;
            document.getElementById('ftp-password-user').value = username;
            document.getElementById('ftp-password-id').value = this.getAttribute('data-ftp-id');
            if (window.SkyModal) window.SkyModal.open('#ftp-password-modal');
        });
    });
</script>
