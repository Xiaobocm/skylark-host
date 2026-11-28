<?php
$client = auth_client();
$hosting = $currentHosting ?? null;
$hour = (int) date('G');
$greeting = $hour < 6 ? '夜深了' : ($hour < 12 ? '早上好' : ($hour < 18 ? '下午好' : '晚上好'));
?>
<?php if ($hosting === null): ?>
    <div class="hero">
        <div class="hero-copy">
            <span class="hero-eyebrow"><?= icon('sparkles', 12) ?> Welcome</span>
            <h2 class="hero-title"><?= $greeting ?>，<?= e($client['name'] ?: $client['username']) ?>。<br>准备好开启您的<em>第一台主机</em>了吗？</h2>
            <p class="hero-sub">您还没有可管理的主机。联系服务商开通后，这里会显示空间用量、到期时间与全部管理入口。</p>
            <div class="hero-actions">
                <a class="btn btn-light" href="mailto:<?= e(setting('support_contact', '')) ?>"><?= icon('mail', 16) ?> 联系服务商</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-orbit">
                <div class="hero-orbit-core"><?= icon('hosting', 38) ?></div>
                <div class="hero-stat one"><strong>0</strong><span>台主机</span></div>
                <div class="hero-stat two"><strong>24/7</strong><span>在线支持</span></div>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php
    $webPct = percent($hosting['web_used'], $hosting['web_mb']);
    $dbPct = percent($hosting['db_used'], $hosting['db_mb']);
    $trafficPct = percent($hosting['traffic_used'], ((float) $hosting['traffic_gb']) * 1024);
    $days = days_left($hosting['expiry_date']);
    $chartLabels = array_map(static fn ($row) => date('m-d', strtotime($row['recorded_at'])), $usageRows);
    $chartValues = array_map(static fn ($row) => round((float) ($row['web_mb'] ?? 0), 1), $usageRows);
    $siteUrl = 'http://' . $hosting['primary_domain'];
    $isSuspended = $hosting['status'] === 'suspended';
    ?>
    <?php if ($isSuspended): ?>
        <div class="alert alert-warning">
            <?= icon('alert', 16) ?>
            <span>
                主机当前处于暂停状态<?= $hosting['suspend_reason'] ? '（' . e(['quota' => '资源超限', 'expiry' => '已到期', 'manual' => '管理员操作', 'api' => '服务商操作'][$hosting['suspend_reason']] ?? $hosting['suspend_reason']) . '）' : '' ?>。
                <?= $hosting['suspend_reason'] === 'expiry' ? '请尽快联系服务商续费。' : '请联系服务商处理或检查资源使用情况。' ?>
            </span>
        </div>
    <?php endif; ?>

    <div class="hero">
        <div class="hero-copy">
            <span class="hero-eyebrow"><?= icon('sparkles', 12) ?> Client Area · <?= date('Y年n月j日') ?></span>
            <h2 class="hero-title"><?= $greeting ?>，<?= e($client['name'] ?: $client['username']) ?>。<br>您的站点正在<em><?= $hosting['status'] === 'active' ? '稳定运行' : '等待恢复' ?></em>。</h2>
            <p class="hero-sub">
                主域名 <strong><?= e($hosting['primary_domain']) ?></strong>
                · <?= e($hosting['server_name']) ?>
                · <?= e(expiry_text($hosting['expiry_date'])) ?>
            </p>
            <div class="hero-actions">
                <a class="btn btn-light" href="<?= e($siteUrl) ?>" target="_blank" rel="noopener"><?= icon('globe', 16) ?> 打开网站</a>
                <a class="btn btn-outline-light" href="<?= url('/user/files?hosting=' . $hosting['id']) ?>"><?= icon('folder', 16) ?> 管理文件</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-orbit">
                <div class="hero-orbit-core"><?= icon('hosting', 38) ?></div>
                <div class="hero-stat one"><strong><?= $days === null ? '∞' : max(0, $days) ?></strong><span>剩余天数</span></div>
                <div class="hero-stat two"><strong><?= e(format_mb($hosting['web_used'])) ?></strong><span>已用空间</span></div>
            </div>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="quota-ring <?= $webPct >= 90 ? 'is-danger' : ($webPct >= 70 ? 'is-warning' : '') ?>" style="--p:<?= round($webPct, 1) ?>; width:58px;">
                <div class="quota-ring-inner"><strong style="font-size:12px;"><?= round($webPct) ?>%</strong></div>
            </div>
            <div class="stat-meta">
                <div class="stat-label">网页空间</div>
                <div class="stat-value" style="font-size:20px;"><?= e(format_mb($hosting['web_used'])) ?></div>
                <div class="stat-foot">共 <?= e(format_mb($hosting['web_mb'])) ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="quota-ring <?= $dbPct >= 90 ? 'is-danger' : ($dbPct >= 70 ? 'is-warning' : '') ?>" style="--p:<?= round($dbPct, 1) ?>; width:58px;">
                <div class="quota-ring-inner"><strong style="font-size:12px;"><?= round($dbPct) ?>%</strong></div>
            </div>
            <div class="stat-meta">
                <div class="stat-label">数据库</div>
                <div class="stat-value" style="font-size:20px;"><?= e(format_mb($hosting['db_used'])) ?></div>
                <div class="stat-foot">共 <?= e(format_mb($hosting['db_mb'])) ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="quota-ring <?= $trafficPct >= 90 ? 'is-danger' : ($trafficPct >= 70 ? 'is-warning' : '') ?>" style="--p:<?= round($trafficPct, 1) ?>; width:58px;">
                <div class="quota-ring-inner"><strong style="font-size:12px;"><?= round($trafficPct) ?>%</strong></div>
            </div>
            <div class="stat-meta">
                <div class="stat-label">本月流量</div>
                <div class="stat-value" style="font-size:20px;"><?= e(format_mb($hosting['traffic_used'])) ?></div>
                <div class="stat-foot">共 <?= (int) $hosting['traffic_gb'] ?> GB / 月</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon cyan" style="width:58px;height:58px;border-radius:16px;"><?= icon('clock', 24) ?></div>
            <div class="stat-meta">
                <div class="stat-label">到期时间</div>
                <div class="stat-value" style="font-size:20px;"><?= $days === null ? '永久' : max(0, $days) . ' 天' ?></div>
                <div class="stat-foot"><?= e($hosting['expiry_date'] ?: '永久有效') ?></div>
            </div>
        </div>
    </div>

    <div class="dash-grid">
        <div class="dash-col">
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-head-copy"><div class="panel-title">空间用量趋势</div><div class="panel-sub">最近 14 天网页空间使用情况（MB）</div></div>
                    <div class="panel-actions"><span class="badge badge-neutral">当前 <?= e(format_mb($hosting['web_used'])) ?></span></div>
                </div>
                <div class="panel-body">
                    <?php if ($usageRows === []): ?>
                        <div class="empty" style="padding:26px 0;"><div class="empty-title">暂无统计数据</div><div class="empty-sub">服务商会定时统计资源用量</div></div>
                    <?php else: ?>
                        <div class="chart" data-chart='<?= e(json_encode(['type' => 'area', 'labels' => $chartLabels, 'values' => $chartValues], JSON_UNESCAPED_UNICODE)) ?>'></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div class="panel-head-copy"><div class="panel-title">快捷操作</div><div class="panel-sub">常用的主机管理入口</div></div>
                </div>
                <div class="panel-body">
                    <div class="grid-2" style="gap:12px;">
                        <?php foreach ([
                            ['files', '文件管理', '上传、编辑与管理站点文件', 'folder', '/user/files'],
                            ['database', '数据库', '管理数据库账号与备份', 'database', '/user/database'],
                            ['domains', '域名管理', '绑定域名与查看解析', 'globe', '/user/domains'],
                            ['ssl', 'SSL 证书', '申请免费 HTTPS 证书', 'shield', '/user/ssl'],
                        ] as $action): ?>
                            <a class="server-card" href="<?= url($action[4] . '?hosting=' . $hosting['id']) ?>" style="padding:16px;">
                                <div class="flex items-center gap-12">
                                    <span class="stat-icon" style="width:38px;height:38px;"><?= icon($action[3], 18) ?></span>
                                    <div>
                                        <div style="font-weight:650; font-size:13px; color:var(--ink);"><?= e($action[1]) ?></div>
                                        <div class="text-xs muted" style="margin-top:2px;"><?= e($action[2]) ?></div>
                                    </div>
                                    <span style="margin-left:auto; color:var(--muted-2);"><?= icon('arrow-up-right', 15) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div class="panel-head-copy"><div class="panel-title">已绑定域名</div><div class="panel-sub">共 <?= count($domains) ?> 个 · 上限 <?= (int) $hosting['domain_limit'] === 0 ? '不限制' : (int) $hosting['domain_limit'] ?></div></div>
                    <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/user/domains?hosting=' . $hosting['id']) ?>">管理域名</a></div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>域名</th><th>类型</th><th>添加时间</th></tr></thead>
                        <tbody>
                        <?php if ($domains === []): ?>
                            <tr><td colspan="3"><div class="table-empty">尚未绑定域名</div></td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($domains, 0, 5) as $domain): ?>
                                <tr>
                                    <td><span class="mono" style="font-weight:600;"><?= e($domain['domain']) ?></span></td>
                                    <td><?= (int) $domain['is_primary'] === 1 ? '<span class="badge badge-brand">主域名</span>' : '<span class="badge badge-neutral">附加</span>' ?></td>
                                    <td class="text-xs muted"><?= e($domain['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="dash-col">
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">主机信息</div></div></div>
                <div class="panel-body">
                    <div class="detail-list" style="grid-template-columns:1fr;">
                        <div class="detail-item"><div class="label-text">主机账号</div><div class="value mono"><?= e($hosting['username']) ?></div></div>
                        <div class="detail-item"><div class="label-text">当前套餐</div><div class="value"><?= e(($hosting['plan_name'] ?? '') ?: '自定义配置') ?></div></div>
                        <div class="detail-item"><div class="label-text">PHP 版本</div><div class="value">PHP <?= e($hosting['php_version']) ?></div></div>
                        <div class="detail-item"><div class="label-text">FTP 地址</div><div class="value mono"><?= e($hosting['ftp_host'] ?: $hosting['server_host']) ?></div></div>
                        <div class="detail-item"><div class="label-text">开通时间</div><div class="value"><?= e(date('Y-m-d', strtotime($hosting['created_at']))) ?></div></div>
                        <div class="detail-item"><div class="label-text">主机状态</div><div class="value"><?= status_dot($hosting['status']) ?></div></div>
                    </div>
                </div>
            </div>

            <?php if ($announcement !== ''): ?>
                <div class="panel">
                    <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= icon('bell', 15) ?> 服务商公告</div></div></div>
                    <div class="panel-body"><p class="text-sm muted" style="line-height:1.8; white-space:pre-line;"><?= e($announcement) ?></p></div>
                </div>
            <?php endif; ?>

            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">到期提醒</div></div></div>
                <div class="panel-body">
                    <?php if ($days === null): ?>
                        <div class="flex items-center gap-12"><span class="stat-icon green" style="width:40px;height:40px;"><?= icon('check-circle', 19) ?></span><div><div style="font-weight:650;">永久有效</div><div class="text-xs muted">无需续费</div></div></div>
                    <?php elseif ($days <= 0): ?>
                        <div class="alert alert-danger" style="margin-bottom:0;"><?= icon('alert', 15) ?><span>主机已到期，请立即联系服务商续费。</span></div>
                    <?php elseif ($days <= 7): ?>
                        <div class="alert alert-warning" style="margin-bottom:0;"><?= icon('clock', 15) ?><span>主机将在 <?= $days ?> 天后到期（<?= e($hosting['expiry_date']) ?>），请及时续费。</span></div>
                    <?php else: ?>
                        <div class="flex items-center gap-12"><span class="stat-icon cyan" style="width:40px;height:40px;"><?= icon('calendar', 19) ?></span><div><div style="font-weight:650;"><?= $days ?> 天后到期</div><div class="text-xs muted"><?= e($hosting['expiry_date']) ?></div></div></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">最近动态</div></div></div>
                <div class="panel-body" style="padding-top:8px;">
                    <?php if ($audit === []): ?>
                        <div class="empty" style="padding:18px 0;"><div class="empty-sub">暂无操作记录</div></div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($audit as $log): ?>
                                <div class="timeline-item">
                                    <span class="timeline-dot"></span>
                                    <div class="timeline-title"><?= e($log['summary']) ?></div>
                                    <div class="timeline-meta"><?= e(date('m-d H:i', strtotime($log['created_at']))) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
