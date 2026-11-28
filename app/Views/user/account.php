<?php
$client = auth_client();
?>
<div class="grid-2" style="grid-template-columns: minmax(280px, .8fr) minmax(0, 1.4fr); align-items:start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-body" style="text-align:center; padding:28px;">
                <span class="avatar avatar-lg" style="margin:0 auto 12px;"><?= e(initials($client['name'] ?: $client['username'])) ?></span>
                <div style="font-size:18px; font-weight:700;"><?= e($client['name'] ?: $client['username']) ?></div>
                <div class="text-sm muted mono" style="margin-top:3px;"><?= e($client['username']) ?></div>
                <div style="margin-top:12px;"><span class="status-dot status-success">账户正常</span></div>
                <div class="divider"></div>
                <div class="detail-list" style="grid-template-columns:1fr; text-align:left;">
                    <div class="detail-item"><div class="label-text">邮箱</div><div class="value" style="font-weight:500;"><?= e($client['email'] ?: '未填写') ?></div></div>
                    <div class="detail-item"><div class="label-text">手机</div><div class="value" style="font-weight:500;"><?= e($client['phone'] ?: '未填写') ?></div></div>
                    <div class="detail-item"><div class="label-text">注册时间</div><div class="value" style="font-weight:500;"><?= e($client['created_at']) ?></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">最后登录</div><div class="value" style="font-weight:500;"><?= $client['last_login_at'] ? e($client['last_login_at']) : '—' ?></div></div>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">我的主机</div></div></div>
            <div class="panel-body" style="padding-top:10px;">
                <?php if (($userHostings ?? []) === []): ?>
                    <div class="empty" style="padding:20px 0;"><div class="empty-sub">暂无主机</div></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach ($userHostings as $item): ?>
                            <div class="list-item">
                                <span class="stat-icon" style="width:34px;height:34px;border-radius:9px;"><?= icon('globe', 16) ?></span>
                                <div class="list-main">
                                    <div class="list-title"><?= e($item['primary_domain'] ?: $item['username']) ?></div>
                                    <div class="list-sub"><span><?= e($item['server_name']) ?></span><span><?= e(expiry_text($item['expiry_date'])) ?></span></div>
                                </div>
                                <a class="btn btn-ghost btn-sm" href="<?= url('/user?hosting=' . $item['id']) ?>">进入</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">个人资料</div><div class="panel-sub">用于接收服务商通知</div></div></div>
            <form action="<?= url('/user/account/profile') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="label" for="name">姓名 / 称呼</label>
                            <input class="input" type="text" id="name" name="name" value="<?= e($client['name']) ?>" placeholder="如何称呼您">
                        </div>
                        <div class="form-field">
                            <label class="label" for="email">邮箱</label>
                            <input class="input" type="email" id="email" name="email" value="<?= e($client['email']) ?>" placeholder="接收通知的邮箱">
                        </div>
                        <div class="form-field">
                            <label class="label" for="phone">手机号</label>
                            <input class="input" type="text" id="phone" name="phone" value="<?= e($client['phone']) ?>" placeholder="选填">
                        </div>
                        <div class="form-field">
                            <label class="label">登录账号</label>
                            <input class="input mono" type="text" value="<?= e($client['username']) ?>" disabled>
                        </div>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 15) ?> 保存资料</button></div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">修改登录密码</div><div class="panel-sub">修改后请使用新密码重新登录</div></div></div>
            <form action="<?= url('/user/account/password') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label class="label" for="current_password">当前密码</label>
                            <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        </div>
                        <div class="form-field">
                            <label class="label" for="new_password">新密码</label>
                            <input class="input" type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="6" required>
                        </div>
                        <div class="form-field">
                            <label class="label" for="confirm_password">确认新密码</label>
                            <input class="input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="6" required>
                        </div>
                    </div>
                    <div class="alert alert-info" style="margin-top:16px; margin-bottom:0;"><?= icon('info', 15) ?><span>此密码仅用于登录客户面板，不会修改 FTP 与数据库密码。如需修改 FTP 密码请前往 FTP 账户页面。</span></div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary btn-sm" type="submit"><?= icon('lock', 15) ?> 更新密码</button></div>
            </form>
        </div>
    </div>
</div>
