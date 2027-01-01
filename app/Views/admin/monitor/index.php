<?php
$labels = [
    'usage_web' => ['网页空间统计', '扫描站点目录大小，超过配额暂停主机', 'folder'],
    'usage_db' => ['数据库空间统计', '读取数据库大小，超过配额暂停主机', 'database'],
    'usage_traffic' => ['流量统计', '解析访问日志并累计当月流量', 'activity'],
    'traffic_reset' => ['流量清零', '每月 1 日执行，重置本月流量统计', 'refresh'],
    'expiry_check' => ['到期检查', '暂停已过期主机', 'calendar'],
    'service_check' => ['服务可用检测', '检测数据库、存储、计划任务与宝塔节点', 'wifi'],
];
$jobMap = [];
foreach ($jobs as $job) {
    $jobMap[$job['name']] = $job;
}
$lastRun = $lastRun ?: '尚未执行';
?>
<div class="stat-grid" style="grid-template-columns: repeat(3, minmax(0,1fr));">
    <div class="stat-card">
        <div class="stat-icon cyan"><?= icon('activity', 20) ?></div>
        <div class="stat-meta"><div class="stat-label">最近统计</div><div class="stat-value" style="font-size:19px;"><?= e($lastRun) ?></div><div class="stat-foot">监控任务最近一次执行时间</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><?= icon('pause', 20) ?></div>
        <div class="stat-meta"><div class="stat-label">超限暂停主机</div><div class="stat-value"><?= count($quotaSuspended) ?><small>台</small></div><div class="stat-foot">等待资源恢复或人工处理</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><?= icon('check-circle', 20) ?></div>
        <div class="stat-meta"><div class="stat-label">任务健康度</div><div class="stat-value" style="font-size:20px;"><?= count(array_filter($jobs, static fn ($j) => $j['last_status'] === 'success')) ?>/<?= count($jobs) ?></div><div class="stat-foot">最近一次执行成功的任务数</div></div>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(300px, .9fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy"><div class="panel-title">监控任务</div><div class="panel-sub">可手动执行，也可通过计划任务自动运行</div></div>
                <div class="panel-actions">
                    <form action="<?= url('/admin/monitor/run') ?>" method="post" data-confirm="将立即执行全部监控任务，主机较多时可能需要一些时间。确定继续吗？" data-confirm-title="执行全部监控" data-confirm-style="primary" data-confirm-button="开始执行">
                        <?= csrf_field() ?>
                        <input type="hidden" name="task" value="all">
                        <button class="btn btn-primary" type="submit"><?= icon('play', 15) ?> 全部执行</button>
                    </form>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>任务</th><th>最近执行</th><th>状态</th><th>结果</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($labels as $name => $meta): ?>
                        <?php $job = $jobMap[$name] ?? null; ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-10">
                                    <span class="stat-icon" style="width:34px;height:34px;border-radius:9px;"><?= icon($meta[2], 16) ?></span>
                                    <div><div class="cell-main"><?= e($meta[0]) ?></div><div class="cell-sub"><?= e($meta[1]) ?></div></div>
                                </div>
                            </td>
                            <td class="text-xs muted"><?= $job && $job['last_run_at'] ? e($job['last_run_at']) : '从未执行' ?></td>
                            <td>
                                <?php if ($job && $job['last_status'] === 'success'): ?>
                                    <span class="badge badge-success">成功</span>
                                <?php elseif ($job && $job['last_status'] === 'failed'): ?>
                                    <span class="badge badge-danger">失败</span>
                                <?php elseif ($job && $job['last_status'] === 'warning'): ?>
                                    <span class="badge badge-warning">需关注</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">待执行</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs muted" style="max-width:260px;"><?= e(truncate((string) ($job['last_message'] ?? '—'), 68)) ?></td>
                            <td class="right">
                                <form action="<?= url('/admin/monitor/run') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="task" value="<?= e($name) ?>">
                                    <button class="btn btn-ghost btn-sm" type="submit"><?= icon('play', 13) ?> 执行</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">超限暂停的主机</div><div class="panel-sub">资源恢复正常后会自动解除，也可手动恢复</div></div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>主机</th><th>节点</th><th>网页</th><th>数据库</th><th>流量</th><th>操作</th></tr></thead>
                    <tbody>
                    <?php if ($quotaSuspended === []): ?>
                        <tr><td colspan="6"><div class="table-empty">没有因资源超限被暂停的主机</div></td></tr>
                    <?php else: ?>
                        <?php foreach ($quotaSuspended as $item): ?>
                            <tr>
                                <td><div class="cell-main"><?= e($item['primary_domain'] ?: $item['username']) ?></div><div class="cell-sub mono"><?= e($item['username']) ?></div></td>
                                <td><span class="badge badge-neutral"><?= e($item['server_name']) ?></span></td>
                                <td class="text-xs"><?= e(format_mb($item['web_used'])) ?> / <?= e(format_mb($item['web_mb'])) ?></td>
                                <td class="text-xs"><?= e(format_mb($item['db_used'])) ?> / <?= e(format_mb($item['db_mb'])) ?></td>
                                <td class="text-xs"><?= e(format_mb($item['traffic_used'])) ?> / <?= (int) $item['traffic_gb'] ?> GB</td>
                                <td><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings/' . $item['id']) ?>">处理</a></td>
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
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">计划任务配置</div><div class="panel-sub">推荐每 10 分钟执行一次</div></div></div>
            <div class="panel-body">
                <div class="label">新任务地址</div>
                <div class="copy-field"><code><?= e($cronUrl) ?>&task=all</code><button class="copy-btn" type="button" data-copy="<?= e($cronUrl) ?>&task=all"><?= icon('copy', 14) ?></button></div>
                <div class="field-hint" style="margin-top:6px;">在宝塔计划任务中添加 Shell 任务：<code>curl -s "<?= e($cronUrl) ?>&task=all"</code></div>
                <div class="divider"></div>
                <div class="label">兼容 MNBT 的监控地址</div>
                <div class="copy-field"><code><?= e($legacyUrl) ?>web</code><button class="copy-btn" type="button" data-copy="<?= e($legacyUrl) ?>web"><?= icon('copy', 14) ?></button></div>
                <div class="field-hint" style="margin-top:6px;">将 <code>web</code> 替换为 <code>sql</code>（数据库）、<code>fh</code>（流量）、<code>fhq</code>（流量清零）。</div>
                <div class="alert alert-warning" style="margin:16px 0 0;"><?= icon('alert', 15) ?><span>监控任务是资源限制生效的前提，请务必配置。未配置时超限主机不会被自动暂停。</span></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">执行建议</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">每 10 分钟 · 全部统计</div><div class="timeline-meta">建议使用 <code>task=all</code>，一次完成到期、网页、数据库与流量检查。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">每月 1 日 · 流量清零</div><div class="timeline-meta">可额外添加 <code>task=traffic_reset</code>，或在统计任务中自动跨月清零。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">执行时间窗口</div><div class="timeline-meta">避免在业务高峰执行全量统计，以免宝塔面板短时负载升高。</div></div>
                </div>
            </div>
        </div>
    </div>
</div>
