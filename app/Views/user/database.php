<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
$isCdn = (int) $hosting['is_cdn'] === 1;
$accessRemote = $access === '%' || $access === '0.0.0.0';
?>
<?php if ($isCdn): ?>
    <div class="panel"><div class="empty" style="padding:60px 24px;"><div class="empty-icon"><?= icon('database', 25) ?></div><div class="empty-title">CDN 主机不包含数据库</div><div class="empty-sub">如需数据库，请开通标准虚拟主机</div></div></div>
<?php else: ?>
    <?php if ($warning): ?><div class="alert alert-warning"><?= icon('alert', 15) ?><span><?= e($warning) ?></span></div><?php endif; ?>
    <div class="stat-grid" style="grid-template-columns: repeat(3, minmax(0,1fr));">
        <div class="stat-card">
            <div class="stat-icon cyan"><?= icon('database', 20) ?></div>
            <div class="stat-meta"><div class="stat-label">数据库大小</div><div class="stat-value" style="font-size:22px;"><?= e(format_mb($size)) ?></div><div class="stat-foot">配额 <?= e(format_mb($hosting['db_mb'])) ?></div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><?= icon('wifi', 20) ?></div>
            <div class="stat-meta"><div class="stat-label">访问权限</div><div class="stat-value" style="font-size:18px;"><?= $accessRemote ? '远程访问' : '仅本机' ?></div><div class="stat-foot"><?= e($access) ?></div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon violet"><?= icon('archive', 20) ?></div>
            <div class="stat-meta"><div class="stat-label">备份数量</div><div class="stat-value" style="font-size:22px;"><?= count($backups) ?></div><div class="stat-foot">可在下方创建与删除</div></div>
        </div>
    </div>

    <div class="grid-2" style="grid-template-columns: minmax(0, 1.3fr) minmax(300px, .8fr); align-items:start;">
        <div class="flex-col gap-16">
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">数据库连接信息</div><div class="panel-sub">请妥善保管，避免泄露</div></div></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="label">数据库名</label>
                            <div class="copy-field"><code><?= e($hosting['db_name']) ?></code><button class="copy-btn" type="button" data-copy="<?= e($hosting['db_name']) ?>"><?= icon('copy', 13) ?></button></div>
                        </div>
                        <div class="form-field">
                            <label class="label">数据库用户</label>
                            <div class="copy-field"><code><?= e($hosting['db_user']) ?></code><button class="copy-btn" type="button" data-copy="<?= e($hosting['db_user']) ?>"><?= icon('copy', 13) ?></button></div>
                        </div>
                        <div class="form-field">
                            <label class="label">数据库密码</label>
                            <div class="copy-field"><code id="db-pass"><?= e($dbPassword ?: '未设置') ?></code><button class="copy-btn" type="button" data-copy-target="#db-pass" data-copy=""><?= icon('copy', 13) ?></button></div>
                        </div>
                        <div class="form-field">
                            <label class="label">数据库地址</label>
                            <div class="copy-field"><code><?= e($hosting['server_host']) ?></code></div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary btn-sm" type="button" data-modal-open="#db-password-modal"><?= icon('key', 15) ?> 重置密码</button>
                        <form action="<?= url('/user/database/access' . $param) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="remote" value="<?= $accessRemote ? '0' : '1' ?>">
                            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('wifi', 15) ?> <?= $accessRemote ? '关闭远程访问' : '开启远程访问' ?></button>
                        </form>
                        <?php if ($phpMyAdmin): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= e($phpMyAdmin) ?>" target="_blank" rel="noopener"><?= icon('external', 15) ?> phpMyAdmin</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div class="panel-head-copy"><div class="panel-title">数据库备份</div><div class="panel-sub">由宝塔面板执行备份与存储</div></div>
                    <div class="panel-actions">
                        <form action="<?= url('/user/database/backup' . $param) ?>" method="post" data-confirm="将立即创建一份数据库备份，可能占用一定磁盘空间。确定继续吗？" data-confirm-title="创建数据库备份" data-confirm-style="primary" data-confirm-button="开始备份">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary btn-sm" type="submit"><?= icon('plus', 14) ?> 创建备份</button>
                        </form>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>备份文件</th><th>大小</th><th>时间</th><th></th></tr></thead>
                        <tbody>
                        <?php if ($backups === []): ?>
                            <tr><td colspan="4"><div class="table-empty">暂无备份文件</div></td></tr>
                        <?php else: ?>
                            <?php foreach ($backups as $backup): ?>
                                <tr>
                                    <td><div class="cell-main mono" style="font-size:12px;"><?= e($backup['name'] ?? $backup['filename'] ?? '备份') ?></div></td>
                                    <td class="text-xs muted"><?= e($backup['size'] ?? '—') ?></td>
                                    <td class="text-xs muted"><?= e($backup['addtime'] ?? $backup['mtime'] ?? '—') ?></td>
                                    <td class="right">
                                        <form action="<?= url('/user/database/backup-delete' . $param) ?>" method="post" data-confirm="确定删除该备份吗？" data-confirm-title="删除备份">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="backup_id" value="<?= (int) ($backup['id'] ?? 0) ?>">
                                            <button class="btn btn-danger-soft btn-sm" type="submit"><?= icon('trash', 13) ?> 删除</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="flex-col gap-16">
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">数据库配额</div></div></div>
                <div class="panel-body">
                    <div class="quota-ring <?= percent($size, $hosting['db_mb']) >= 90 ? 'is-danger' : (percent($size, $hosting['db_mb']) >= 70 ? 'is-warning' : '') ?>" style="--p:<?= round(percent($size, $hosting['db_mb']), 1) ?>; margin:0 auto 14px; width:110px;">
                        <div class="quota-ring-inner"><strong style="font-size:20px;"><?= round(percent($size, $hosting['db_mb'])) ?>%</strong><span>已使用</span></div>
                    </div>
                    <div class="quota-label"><span>数据库空间</span><small><?= e(format_mb($size)) ?> / <?= e(format_mb($hosting['db_mb'])) ?></small></div>
                    <div class="quota-bar <?= percent($size, $hosting['db_mb']) >= 90 ? 'is-danger' : '' ?>"><span style="width:<?= round(percent($size, $hosting['db_mb'])) ?>%"></span></div>
                    <div class="quota-note">超出配额后主机将被自动暂停</div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">安全建议</div></div></div>
                <div class="panel-body">
                    <div class="alert alert-info" style="margin-bottom:10px;"><?= icon('shield', 15) ?><span>非必要请保持「仅本机访问」，避免数据库暴露在公网。</span></div>
                    <div class="alert alert-warning" style="margin-bottom:0;"><?= icon('alert', 15) ?><span>重置数据库密码后，请同步修改网站配置文件中的数据库密码。</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="db-password-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-card" style="max-width:440px;">
            <div class="modal-head"><div><div class="modal-title">重置数据库密码</div><div class="modal-sub">不会影响 FTP 与面板登录密码</div></div><button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button></div>
            <form action="<?= url('/user/database/password' . $param) ?>" method="post">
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
<?php endif; ?>
