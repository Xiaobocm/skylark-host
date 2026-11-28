<?php
$admin = auth_admin();
$hour = (int) date('G');
$greeting = $hour < 6 ? '夜深了' : ($hour < 12 ? '早上好' : ($hour < 18 ? '下午好' : '晚上好'));
$webPct = percent($usage['web_used'] ?? 0, $usage['web_total'] ?? 0);
$dbPct = percent($usage['db_used'] ?? 0, $usage['db_total'] ?? 0);
$trafficPct = percent($usage['traffic_used'] ?? 0, ((float) ($usage['traffic_total'] ?? 0)) * 1024);
$quotaSuspended = (int) ($counts['suspended'] ?? 0);
?>
<div class="hero">
    <div class="hero-copy">
        <span class="hero-eyebrow"><?= icon('sparkles', 12) ?> Overview · <?= date('Y年n月j日') ?></span>
        <h2 class="hero-title"><?= $greeting ?>，<?= e($admin['name'] ?: $admin['username']) ?>。<br>今天也把主机业务<em>照顾好</em>。</h2>
        <p class="hero-sub">
            当前有 <strong><?= (int) ($counts['active'] ?? 0) ?></strong> 台主机稳定运行，
            <strong><?= $activeServers ?></strong> 个宝塔节点在线。<?= $quotaSuspended > 0 ? '有 ' . $quotaSuspended . ' 台主机处于暂停状态，建议关注。' : '所有节点状态良好。' ?>
        </p>
        <div class="hero-actions">
            <a class="btn btn-light" href="<?= url('/admin/hostings/create') ?>"><?= icon('plus', 16) ?> 开通新主机</a>
            <a class="btn btn-outline-light" href="<?= url('/admin/monitor') ?>"><?= icon('activity', 16) ?> 运行监控任务</a>
        </div>
    </div>
    <div class="hero-visual">
        <div class="hero-orbit">
            <div class="hero-orbit-core"><?= icon('server', 38) ?></div>
            <div class="hero-stat one"><strong><?= count($servers) ?></strong><span>接入节点</span></div>
            <div class="hero-stat two"><strong><?= (int) ($counts['all'] ?? 0) ?></strong><span>虚拟主机</span></div>
        </div>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon"><?= icon('hosting', 20) ?></div>
        <div class="stat-meta">
            <div class="stat-label">主机总数</div>
            <div class="stat-value"><?= (int) ($counts['all'] ?? 0) ?><small>台</small></div>
            <div class="stat-foot"><span class="up"><?= (int) ($counts['active'] ?? 0) ?></span> 台运行中 · <?= (int) ($counts['suspended'] ?? 0) ?> 台暂停</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><?= icon('users', 20) ?></div>
        <div class="stat-meta">
            <div class="stat-label">客户账号</div>
            <div class="stat-value"><?= $clientCount ?><small>位</small></div>
            <div class="stat-foot">平均每位 <?= $clientCount > 0 ? number_format((float) ($counts['all'] ?? 0) / $clientCount, 1) : '0' ?> 台主机</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon cyan"><?= icon('server', 20) ?></div>
        <div class="stat-meta">
            <div class="stat-label">宝塔节点</div>
            <div class="stat-value"><?= $activeServers ?><small>/ <?= count($servers) ?></small></div>
            <div class="stat-foot"><?= count($servers) - $activeServers === 0 ? '全部节点在线' : (count($servers) - $activeServers) . ' 个节点停用' ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon violet"><?= icon('zap', 20) ?></div>
        <div class="stat-meta">
            <div class="stat-label">API 调用 · 24h</div>
            <div class="stat-value"><?= $apiCalls24h ?><small>次</small></div>
            <div class="stat-foot">来自魔方财务 / ProKVM 的自动化请求</div>
        </div>
    </div>
</div>

<div class="dash-grid">
    <div class="dash-col">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">主机开通趋势</div>
                    <div class="panel-sub">近 12 个月新开通虚拟主机数量</div>
                </div>
                <div class="panel-actions">
                    <div class="chart-legend"><span><i></i> 新开通</span></div>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart" data-chart='<?= e(json_encode(['type' => 'area', 'labels' => $chartLabels, 'values' => $chartValues], JSON_UNESCAPED_UNICODE)) ?>'></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">最近开通</div>
                    <div class="panel-sub">最新创建的虚拟主机</div>
                </div>
                <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings') ?>">全部主机 <?= icon('chevron-right', 14) ?></a></div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>主机</th><th>客户</th><th>节点</th><th>到期</th><th>状态</th></tr></thead>
                    <tbody>
                    <?php if ($recentHostings === []): ?>
                        <tr><td colspan="5"><div class="table-empty">还没有主机，<a href="<?= url('/admin/hostings/create') ?>">立即开通第一台</a></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($recentHostings as $item): ?>
                            <tr>
                                <td>
                                    <div class="cell-main"><a href="<?= url('/admin/hostings/' . $item['id']) ?>" style="color:var(--ink);"><?= e($item['primary_domain'] ?: $item['username']) ?></a></div>
                                    <div class="cell-sub mono"><?= e($item['username']) ?></div>
                                </td>
                                <td><?= e($item['client_username']) ?></td>
                                <td><span class="badge badge-neutral"><?= e($item['server_name']) ?></span></td>
                                <td><?= e($item['expiry_date'] ?: '永久') ?><div class="cell-sub"><?= e(expiry_text($item['expiry_date'])) ?></div></td>
                                <td><?= status_dot($item['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">资源使用 Top 5</div>
                    <div class="panel-sub">按网页空间使用率排序</div>
                </div>
            </div>
            <div class="panel-body">
                <?php if ($topUsage === []): ?>
                    <div class="empty" style="padding:20px 0;"><div class="empty-sub">暂无资源数据</div></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach ($topUsage as $index => $item): ?>
                            <?php $p = percent($item['web_used'], $item['web_mb']); ?>
                            <div class="list-item">
                                <span class="avatar avatar-sm" style="background:<?= $index === 0 ? 'linear-gradient(135deg,#f79009,#f04438)' : 'linear-gradient(135deg,#6d7cff,#a36bff)' ?>;"><?= $index + 1 ?></span>
                                <div class="list-main">
                                    <div class="list-title"><?= e($item['primary_domain'] ?: $item['username']) ?></div>
                                    <div class="list-sub"><span><?= e($item['server_name']) ?></span><span><?= e(format_mb($item['web_used'])) ?> / <?= e(format_mb($item['web_mb'])) ?></span></div>
                                </div>
                                <div class="meter">
                                    <div class="meter-bar <?= $p >= 90 ? 'is-danger' : ($p >= 70 ? 'is-warning' : '') ?>"><span style="width:<?= round($p) ?>%"></span></div>
                                    <span class="meter-text"><?= round($p) ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dash-col">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">整体资源用量</div>
                    <div class="panel-sub">所有主机配额汇总</div>
                </div>
            </div>
            <div class="panel-body">
                <div class="quota-list">
                    <div class="quota-row">
                        <div class="quota-ring <?= $webPct >= 90 ? 'is-danger' : ($webPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($webPct, 1) ?>">
                            <div class="quota-ring-inner"><strong><?= round($webPct) ?>%</strong><span>网页</span></div>
                        </div>
                        <div class="quota-meta">
                            <div class="quota-label"><span>网页空间</span><small><?= e(format_mb($usage['web_used'] ?? 0)) ?> / <?= e(format_mb($usage['web_total'] ?? 0)) ?></small></div>
                            <div class="quota-bar <?= $webPct >= 90 ? 'is-danger' : ($webPct >= 70 ? 'is-warning' : '') ?>"><span style="width:<?= round($webPct) ?>%"></span></div>
                            <div class="quota-note">所有站点目录的实际占用</div>
                        </div>
                    </div>
                    <div class="quota-row">
                        <div class="quota-ring <?= $dbPct >= 90 ? 'is-danger' : ($dbPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($dbPct, 1) ?>">
                            <div class="quota-ring-inner"><strong><?= round($dbPct) ?>%</strong><span>数据库</span></div>
                        </div>
                        <div class="quota-meta">
                            <div class="quota-label"><span>数据库空间</span><small><?= e(format_mb($usage['db_used'] ?? 0)) ?> / <?= e(format_mb($usage['db_total'] ?? 0)) ?></small></div>
                            <div class="quota-bar <?= $dbPct >= 90 ? 'is-danger' : ($dbPct >= 70 ? 'is-warning' : '') ?>"><span style="width:<?= round($dbPct) ?>%"></span></div>
                            <div class="quota-note">MySQL 数据库总占用</div>
                        </div>
                    </div>
                    <div class="quota-row">
                        <div class="quota-ring <?= $trafficPct >= 90 ? 'is-danger' : ($trafficPct >= 70 ? 'is-warning' : '') ?>" style="--p: <?= round($trafficPct, 1) ?>">
                            <div class="quota-ring-inner"><strong><?= round($trafficPct) ?>%</strong><span>流量</span></div>
                        </div>
                        <div class="quota-meta">
                            <div class="quota-label"><span>本月流量</span><small><?= e(format_mb($usage['traffic_used'] ?? 0)) ?> / <?= e(format_mb(((float) ($usage['traffic_total'] ?? 0)) * 1024)) ?></small></div>
                            <div class="quota-bar <?= $trafficPct >= 90 ? 'is-danger' : ($trafficPct >= 70 ? 'is-warning' : '') ?>"><span style="width:<?= round($trafficPct) ?>%"></span></div>
                            <div class="quota-note">每月 1 日自动清零重新统计</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">即将到期</div>
                    <div class="panel-sub">未来 7 天内到期的主机</div>
                </div>
                <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings?expiring=7') ?>">查看全部</a></div>
            </div>
            <div class="panel-body" style="padding-top:12px; padding-bottom:12px;">
                <?php if ($expiring === []): ?>
                    <div class="empty" style="padding:24px 0;"><div class="empty-icon" style="width:42px;height:42px;"><?= icon('check-circle', 20) ?></div><div class="empty-title">暂无即将到期</div><div class="empty-sub">所有主机都在有效期内</div></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach ($expiring as $item): ?>
                            <?php $days = days_left($item['expiry_date']); ?>
                            <div class="list-item">
                                <span class="stat-icon amber" style="width:34px;height:34px;border-radius:9px;"><?= icon('clock', 16) ?></span>
                                <div class="list-main">
                                    <div class="list-title"><?= e($item['primary_domain'] ?: $item['username']) ?></div>
                                    <div class="list-sub"><span><?= e($item['server_name']) ?></span><span><?= e($item['expiry_date']) ?></span></div>
                                </div>
                                <div class="list-side"><span class="badge <?= $days !== null && $days <= 3 ? 'badge-danger' : 'badge-warning' ?>"><?= $days !== null && $days <= 0 ? '今天' : $days . ' 天' ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">节点状态</div>
                    <div class="panel-sub">宝塔面板连接与负载</div>
                </div>
                <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/servers') ?>">管理</a></div>
            </div>
            <div class="panel-body" style="padding-top:10px; padding-bottom:10px;">
                <?php if ($servers === []): ?>
                    <div class="empty" style="padding:24px 0;"><div class="empty-sub">尚未添加节点</div><a class="btn btn-soft btn-sm" href="<?= url('/admin/servers/create') ?>">添加节点</a></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach (array_slice($servers, 0, 5) as $server): ?>
                            <div class="list-item">
                                <span class="server-pulse <?= $server['status'] !== 'active' ? 'is-off' : ((int) $server['last_check_ok'] === 0 && $server['last_check_at'] ? 'is-bad' : '') ?>" style="margin:0 4px 0 6px;"></span>
                                <div class="list-main">
                                    <div class="list-title"><?= e($server['name']) ?> <span class="text-xs muted mono"><?= e($server['code']) ?></span></div>
                                    <div class="list-sub"><span><?= e($server['host']) ?>:<?= (int) $server['port'] ?></span><span><?= (int) $server['hosting_count'] ?> 台主机</span></div>
                                </div>
                                <div class="list-side"><span class="badge <?= $server['status'] === 'active' ? 'badge-success' : 'badge-neutral' ?>"><?= $server['status'] === 'active' ? '在线' : '停用' ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">最近动态</div>
                    <div class="panel-sub">系统操作审计</div>
                </div>
                <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/logs') ?>">日志</a></div>
            </div>
            <div class="panel-body">
                <?php if ($recentLogs === []): ?>
                    <div class="empty" style="padding:20px 0;"><div class="empty-sub">暂无操作记录</div></div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($recentLogs as $log): ?>
                            <div class="timeline-item">
                                <span class="timeline-dot"></span>
                                <div class="timeline-title"><?= e($log['summary']) ?></div>
                                <div class="timeline-meta"><?= e($log['actor']) ?> · <?= e(date('m-d H:i', strtotime($log['created_at']))) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
