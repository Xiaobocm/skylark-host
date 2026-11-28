<?php
$webPct = percent((float) ($hosting['web_used'] ?? 0), (float) ($hosting['web_mb'] ?? 0));
$dbPct = percent((float) ($hosting['db_used'] ?? 0), (float) ($hosting['db_mb'] ?? 0));
$trafficPct = percent((float) ($hosting['traffic_used'] ?? 0), ((float) ($hosting['traffic_gb'] ?? 0)) * 1024);
$chartLabels = array_map(static fn ($row) => date('m-d', strtotime($row['recorded_at'])), $usageRows);
$chartValues = array_map(static fn ($row) => round((float) ($row['web_mb'] ?? 0), 1), $usageRows);
$isActive = $hosting['status'] === 'active';
?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-body" style="padding:24px 24px 18px;">
        <div class="flex items-start gap-16" style="flex-wrap:wrap;">
            <span class="stat-icon" style="width:54px;height:54px;border-radius:16px;"><?= icon('hosting', 26) ?></span>
            <div style="min-width:0; flex:1;">
                <div class="flex items-center gap-8" style="flex-wrap:wrap;">
                    <h2 style="font-size:20px; font-weight:700; letter-spacing:-.03em;"><?= e($hosting['primary_domain'] ?: $hosting['username']) ?></h2>
                    <?= status_dot($hosting['status']) ?>
                    <?php if ($hosting['is_cdn']): ?><span class="badge badge-brand">CDN</span><?php endif; ?>
                    <?php if (!empty($hosting['plan_name'])): ?><span class="badge badge-neutral"><?= e($hosting['plan_name']) ?></span><?php endif; ?>
                </div>
                <div class="muted text-sm" style="margin-top:6px;">
                    主机账号 <span class="mono"><?= e($hosting['username']) ?></span>
                    · 站点 <span class="mono"><?= e($hosting['site_name']) ?></span>
                    · <?= e($hosting['server_name']) ?>
                </div>
                <div class="flex items-center gap-8" style="margin-top:12px; flex-wrap:wrap;">
                    <?php $expiryBadge = $hosting['expiry_date'] ? e($hosting['expiry_date']) . ' · ' . e(expiry_text($hosting['expiry_date'])) : '永久有效'; ?>
                    <span class="badge <?= $hosting['expiry_date'] && $hosting['expiry_date'] < date('Y-m-d') ? 'badge-danger' : 'badge-neutral' ?>"><?= icon('calendar', 13) ?> <?= $expiryBadge ?></span>
                    <span class="badge badge-neutral"><?= icon('globe', 13) ?> <?= count($domains) ?> 个域名</span>
                    <span class="badge badge-neutral"><?= icon('code', 13) ?> PHP <?= e($hosting['php_version']) ?></span>
                </div>
            </div>
            <div class="flex items-center gap-8" style="flex-wrap:wrap;">
                <?php if ($isActive): ?>
                    <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/suspend') ?>" method="post" data-confirm="确定暂停该主机吗？网站与 FTP 将立即停止访问。" data-confirm-title="暂停主机">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= icon('pause', 15) ?> 暂停</button>
                    </form>
                <?php else: ?>
                    <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/unsuspend') ?>" method="post" data-confirm="确定恢复该主机吗？" data-confirm-title="恢复主机" data-confirm-style="primary" data-confirm-button="恢复运行">
                        <?= csrf_field() ?>
                        <button class="btn btn-success-soft" type="submit"><?= icon('play', 15) ?> 恢复</button>
                    </form>
                <?php endif; ?>
                <button class="btn btn-primary" type="button" data-modal-open="#renew-modal"><?= icon('calendar', 15) ?> 续费</button>
                <div class="dropdown">
                    <button class="btn btn-ghost" type="button" data-dropdown><?= icon('more', 16) ?> 更多 <?= icon('chevron-down', 13) ?></button>
                    <div class="dropdown-menu">
                        <button class="dropdown-item" type="button" data-modal-open="#password-modal"><?= icon('key', 15) ?> 重置密码</button>
                        <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/sync') ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="dropdown-item" type="submit" style="width:100%;border:0;background:none;text-align:left;"><?= icon('refresh', 15) ?> 从宝塔同步域名</button>
                        </form>
                        <a class="dropdown-item" href="<?= e($serverUrl) ?>" target="_blank" rel="noopener"><?= icon('external', 15) ?> 打开宝塔面板</a>
                        <div class="dropdown-divider"></div>
                        <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/delete') ?>" method="post" data-confirm="确定永久删除主机「<?= e($hosting['username']) ?>」吗？宝塔站点、FTP、数据库及文件都会被删除，且无法恢复。" data-confirm-title="永久删除主机" data-confirm-button="确认删除">
                            <?= csrf_field() ?>
                            <button class="dropdown-item is-danger" type="submit" style="width:100%;border:0;background:none;text-align:left;"><?= icon('trash', 15) ?> 删除主机</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="quota-ring <?= $webPct >= 90 ? 'is-danger' : ($webPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($webPct, 1) ?>">
            <div class="quota-ring-inner"><strong><?= round($webPct) ?>%</strong><span>网页</span></div>
        </div>
        <div class="stat-meta">
            <div class="stat-label">网页空间</div>
            <div class="stat-value" style="font-size:22px;"><?= e(format_mb($hosting['web_used'])) ?></div>
            <div class="stat-foot">配额 <?= e(format_mb($hosting['web_mb'])) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="quota-ring <?= $dbPct >= 90 ? 'is-danger' : ($dbPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($dbPct, 1) ?>">
            <div class="quota-ring-inner"><strong><?= round($dbPct) ?>%</strong><span>数据库</span></div>
        </div>
        <div class="stat-meta">
            <div class="stat-label">数据库空间</div>
            <div class="stat-value" style="font-size:22px;"><?= e(format_mb($hosting['db_used'])) ?></div>
            <div class="stat-foot">配额 <?= e(format_mb($hosting['db_mb'])) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="quota-ring <?= $trafficPct >= 90 ? 'is-danger' : ($trafficPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($trafficPct, 1) ?>">
            <div class="quota-ring-inner"><strong><?= round($trafficPct) ?>%</strong><span>流量</span></div>
        </div>
        <div class="stat-meta">
            <div class="stat-label">本月流量</div>
            <div class="stat-value" style="font-size:22px;"><?= e(format_mb($hosting['traffic_used'])) ?></div>
            <div class="stat-foot">配额 <?= (int) $hosting['traffic_gb'] ?> GB</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green" style="width:64px;height:64px;border-radius:18px;"><?= icon('globe', 26) ?></div>
        <div class="stat-meta">
            <div class="stat-label">绑定域名</div>
            <div class="stat-value" style="font-size:22px;"><?= count($domains) ?><small>/ <?= (int) $hosting['domain_limit'] === 0 ? '∞' : (int) $hosting['domain_limit'] ?></small></div>
            <div class="stat-foot">主域名 <?= e($hosting['primary_domain']) ?></div>
        </div>
    </div>
</div>

<div class="dash-grid">
    <div class="dash-col">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">网页空间趋势</div>
                    <div class="panel-sub">最近 14 天监控快照（MB）</div>
                </div>
                <div class="panel-actions"><span class="badge badge-neutral">当前 <?= e(format_mb($hosting['web_used'])) ?></span></div>
            </div>
            <div class="panel-body">
                <?php if ($usageRows === []): ?>
                    <div class="empty" style="padding:30px 0;"><div class="empty-icon" style="width:46px;height:46px;"><?= icon('activity', 21) ?></div><div class="empty-title">尚无监控数据</div><div class="empty-sub">执行监控任务后即可看到趋势</div><a class="btn btn-soft btn-sm" href="<?= url('/admin/monitor') ?>">前往监控</a></div>
                <?php else: ?>
                    <div class="chart" data-chart='<?= e(json_encode(['type' => 'area', 'labels' => $chartLabels, 'values' => $chartValues], JSON_UNESCAPED_UNICODE)) ?>'></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy"><div class="panel-title">域名绑定</div><div class="panel-sub">主域名与附加域名，均从宝塔同步</div></div>
                <div class="panel-actions">
                    <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/sync') ?>" method="post"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh', 14) ?> 同步</button></form>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>域名</th><th>类型</th><th>创建时间</th></tr></thead>
                    <tbody>
                    <?php if ($domains === []): ?>
                        <tr><td colspan="3"><div class="table-empty">暂无域名记录</div></td></tr>
                    <?php else: ?>
                        <?php foreach ($domains as $domain): ?>
                            <tr>
                                <td><span class="mono" style="font-weight:600;"><?= e($domain['domain']) ?></span></td>
                                <td><?= (int) $domain['is_primary'] === 1 ? '<span class="badge badge-brand">主域名</span>' : '<span class="badge badge-neutral">附加</span>' ?></td>
                                <td class="muted text-xs"><?= e($domain['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">操作记录</div><div class="panel-sub">与该主机相关的操作审计</div></div></div>
            <div class="panel-body">
                <?php if ($audit === []): ?>
                    <div class="empty" style="padding:20px 0;"><div class="empty-sub">暂无操作记录</div></div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($audit as $log): ?>
                            <div class="timeline-item">
                                <span class="timeline-dot"></span>
                                <div class="timeline-title"><?= e($log['summary']) ?></div>
                                <div class="timeline-meta"><?= e($log['actor']) ?> · <?= e($log['created_at']) ?> · <?= e($log['ip']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dash-col">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">账户与连接信息</div><div class="panel-sub">密码均已加密存储</div></div></div>
            <div class="panel-body">
                <div class="section">
                    <div class="label">客户</div>
                    <div class="flex items-center gap-8">
                        <span class="avatar avatar-sm"><?= e(initials($hosting['client_name'] ?: $hosting['client_username'])) ?></span>
                        <div>
                            <div style="font-weight:600;"><?= e($hosting['client_username']) ?></div>
                            <div class="text-xs muted"><?= e($hosting['client_email'] ?: '未填写邮箱') ?></div>
                        </div>
                        <a class="btn btn-ghost btn-sm" style="margin-left:auto;" href="<?= url('/admin/clients/' . $hosting['client_id']) ?>">客户详情</a>
                    </div>
                </div>
                <div class="section">
                    <div class="label">主机账号 / 面板密码</div>
                    <div class="copy-field">
                        <code><?= e($hosting['username']) ?></code>
                        <button class="copy-btn" type="button" data-copy="<?= e($hosting['username']) ?>"><?= icon('copy', 13) ?></button>
                    </div>
                    <div class="copy-field" style="margin-top:6px;">
                        <code id="hosting-password" data-real="<?= e($password ?: '') ?>"><?= e($password ? mask_secret($password, 3) : '未设置') ?></code>
                        <button class="copy-btn" type="button" id="pw-reveal" title="显示/隐藏"><?= icon('eye', 13) ?></button>
                        <button class="copy-btn" type="button" data-copy-target="#hosting-password" data-copy=""><?= icon('copy', 13) ?></button>
                    </div>
                </div>
                <div class="section">
                    <div class="label">FTP</div>
                    <div class="detail-list" style="grid-template-columns:1fr;">
                        <div class="detail-item" style="padding-top:0;"><div class="label-text">FTP 地址 / 账号</div><div class="value mono"><?= e($hosting['ftp_host'] ?: $hosting['server_host']) ?> · <?= e($hosting['ftp_user'] ?: '—') ?></div></div>
                    </div>
                </div>
                <div class="section">
                    <div class="label">数据库</div>
                    <div class="copy-field">
                        <code><?= e($hosting['db_name'] ?: 'CDN 主机无数据库') ?></code>
                        <?php if ($hosting['db_name']): ?><button class="copy-btn" type="button" data-copy="<?= e($hosting['db_name']) ?>"><?= icon('copy', 13) ?></button><?php endif; ?>
                    </div>
                    <?php if ($hosting['db_name']): ?>
                        <div class="copy-field" style="margin-top:6px;">
                            <code id="db-password"><?= e($dbPassword ?: '未设置') ?></code>
                            <button class="copy-btn" type="button" data-copy-target="#db-password" data-copy=""><?= icon('copy', 13) ?></button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="section" style="margin-bottom:0;">
                    <div class="label">站点目录</div>
                    <div class="copy-field"><code><?= e($hosting['site_root']) ?>/<?= e($hosting['site_name']) ?></code></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">配额与配置</div><div class="panel-sub">调整后立即生效</div></div></div>
            <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/update') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="label" for="web_mb">网页空间（MB）</label>
                            <input class="input" type="number" id="web_mb" name="web_mb" value="<?= (int) $hosting['web_mb'] ?>" min="1">
                        </div>
                        <div class="form-field">
                            <label class="label" for="db_mb">数据库（MB）</label>
                            <input class="input" type="number" id="db_mb" name="db_mb" value="<?= (int) $hosting['db_mb'] ?>" min="1">
                        </div>
                        <div class="form-field">
                            <label class="label" for="traffic_gb">月流量（GB）</label>
                            <input class="input" type="number" id="traffic_gb" name="traffic_gb" value="<?= (int) $hosting['traffic_gb'] ?>" min="1">
                        </div>
                        <div class="form-field">
                            <label class="label" for="domain_limit">域名数</label>
                            <input class="input" type="number" id="domain_limit" name="domain_limit" value="<?= (int) $hosting['domain_limit'] ?>" min="0">
                        </div>
                        <div class="form-field">
                            <label class="label" for="php_version">PHP 版本</label>
                            <select class="select" id="php_version" name="php_version">
                                <?php foreach ($phpVersions as $version): ?>
                                    <option value="<?= e($version) ?>" <?= $hosting['php_version'] === $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="label" for="expiry_date">到期日期</label>
                            <input class="input" type="date" id="expiry_date" name="expiry_date" value="<?= e($hosting['expiry_date'] ?? '') ?>">
                        </div>
                        <div class="form-field full">
                            <label class="label" for="remark">备注</label>
                            <input class="input" type="text" id="remark" name="remark" value="<?= e($hosting['remark']) ?>" placeholder="内部备注">
                        </div>
                    </div>
                </div>
                <div class="panel-foot">
                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 15) ?> 保存修改</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="renew-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-head">
            <div><div class="modal-title">续费 / 修改到期时间</div><div class="modal-sub">同时会同步宝塔面板中的站点到期时间</div></div>
            <button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button>
        </div>
        <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/renew') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-field">
                <label class="label" for="new_expiry">新的到期日期</label>
                <input class="input" type="date" id="new_expiry" name="new_expiry" value="<?= e($hosting['expiry_date'] ?? date('Y-m-d', strtotime('+1 month'))) ?>">
                <div class="field-hint">留空表示设置为永久有效。</div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">保存到期时间</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="password-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:460px;">
        <div class="modal-head">
            <div><div class="modal-title">重置主机密码</div><div class="modal-sub">将同步修改 FTP 密码，并更新面板登录密码</div></div>
            <button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button>
        </div>
        <form action="<?= url('/admin/hostings/' . $hosting['id'] . '/reset-password') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-field">
                <label class="label" for="new_password">新密码</label>
                <div class="input-group">
                    <input class="input" type="text" id="new_password" name="new_password" minlength="6" required>
                    <button class="btn btn-ghost" type="button" data-generate-password="#new_password"><?= icon('refresh', 14) ?> 随机</button>
                </div>
            </div>
            <label class="check" style="margin-top:14px;">
                <input type="checkbox" name="sync_client" value="1" checked>
                <span>同时更新客户面板登录密码</span>
            </label>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">确认重置</button>
            </div>
        </form>
    </div>
</div>
