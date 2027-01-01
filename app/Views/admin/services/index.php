<?php
$overall = $state['overall'];
$counts = $state['counts'];
$labelOf = static function (array $svc): string {
    return match ($svc['service']) {
        'panel.database' => t('services.svc.database'),
        'panel.storage' => t('services.svc.storage'),
        'panel.cron' => t('services.svc.scheduler'),
        default => (string) $svc['label'],
    };
};
$overallText = t('services.overall.' . $overall);
$overallMeta = static function (string $service): string {
    if ($service === 'panel.database') return 'database';
    if ($service === 'panel.storage') return 'hard-drive';
    if ($service === 'panel.cron') return 'clock';
    return 'server';
};
$internal = array_values(array_filter($state['services'], static fn ($s) => $s['kind'] === 'internal'));
$nodes = array_values(array_filter($state['services'], static fn ($s) => $s['kind'] === 'node'));
?>
<div class="svc-hero svc-state-<?= e($overall) ?>" data-svc-hero>
    <div class="svc-hero-glow"></div>
    <div class="svc-hero-main">
        <div class="svc-orbit <?= $overall === 'operational' ? 'is-ok' : ($overall === 'unknown' ? '' : 'is-bad') ?>">
            <span class="svc-orbit-core"><?= icon($overall === 'operational' ? 'check-circle' : ($overall === 'unknown' ? 'activity' : 'alert'), 30) ?></span>
            <span class="svc-orbit-ring"></span>
        </div>
        <div class="svc-hero-copy">
            <div class="svc-eyebrow"><?= icon('shield', 13) ?> <?= t('services.title') ?></div>
            <h2 class="svc-title"><?= e($overallText) ?></h2>
            <p class="svc-sub"><?= t('services.sub') ?></p>
            <div class="svc-hero-meta">
                <span class="svc-pill"><i class="svc-dot up"></i> <?= (int) $counts['up'] ?> <?= t('services.up') ?></span>
                <span class="svc-pill"><i class="svc-dot down"></i> <?= (int) $counts['down'] ?> <?= t('services.down') ?></span>
                <span class="svc-pill"><i class="svc-dot unknown"></i> <?= (int) $counts['unknown'] ?> <?= t('services.unknown') ?></span>
                <span class="svc-pill muted-pill"><?= t('services.last_check') ?>: <?= $lastCheck !== '' ? e($lastCheck) : t('services.never') ?></span>
            </div>
        </div>
    </div>
    <div class="svc-hero-stats">
        <div class="svc-hero-stat">
            <span class="svc-hero-stat-value"><?= (int) $counts['up'] ?><small>/<?= (int) $counts['total'] ?></small></span>
            <span class="svc-hero-stat-label"><?= t('services.up') ?></span>
        </div>
        <div class="svc-hero-stat">
            <span class="svc-hero-stat-value"><?= (int) $counts['down'] ?></span>
            <span class="svc-hero-stat-label"><?= t('services.down') ?></span>
        </div>
    </div>
</div>

<div class="grid-2 svc-layout" style="grid-template-columns: minmax(0, 1.55fr) minmax(300px, .85fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= icon('activity', 16) ?> <?= t('services.internal') ?></div>
                    <div class="panel-sub"><?= t('services.sub') ?></div>
                </div>
            </div>
            <div class="panel-body">
                <div class="svc-list">
                    <?php foreach ($internal as $svc): ?>
                        <?php $pct = $svc['uptime_24h']['percent']; ?>
                        <div class="svc-row svc-state-<?= e($svc['status']) ?>" data-svc-row>
                            <span class="svc-icon"><?= icon($overallMeta($svc['service']), 18) ?></span>
                            <div class="svc-row-main">
                                <div class="svc-row-head">
                                    <span class="svc-name"><?= e($labelOf($svc)) ?></span>
                                    <span class="svc-state-badge <?= e($svc['status']) ?>"><i class="svc-dot <?= e($svc['status']) ?>"></i><?= t('services.' . $svc['status']) ?></span>
                                </div>
                                <div class="svc-msg"><?= e($svc['message']) ?></div>
                                <div class="svc-bars" aria-label="<?= t('services.uptime') ?>">
                                    <?php foreach ($svc['series'] as $bucket): ?>
                                        <span class="svc-bar <?= e($bucket['state']) ?>" title="<?= e($bucket['label']) ?> · <?= e($bucket['state']) ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="svc-row-side">
                                <span class="svc-uptime"><?= $pct === null ? '—' : e((string) $pct) . '%' ?><small><?= t('services.uptime') ?></small></span>
                                <span class="svc-meta"><?= t('services.latency') ?>: <?= $svc['latency_ms'] === null ? '—' : (int) $svc['latency_ms'] . ' ms' ?></span>
                                <span class="svc-meta"><?= $svc['checked_at'] !== '' ? e($svc['checked_at']) : t('services.never') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if ($nodes !== []): ?>
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= icon('server', 16) ?> <?= t('services.nodes') ?></div>
                    <div class="panel-sub"><?= count($nodes) ?> <?= t('services.nodes') ?></div>
                </div>
            </div>
            <div class="panel-body">
                <div class="svc-list">
                    <?php foreach ($nodes as $svc): ?>
                        <?php $pct = $svc['uptime_24h']['percent']; ?>
                        <div class="svc-row svc-state-<?= e($svc['status']) ?>" data-svc-row>
                            <span class="svc-icon"><?= icon('server', 18) ?></span>
                            <div class="svc-row-main">
                                <div class="svc-row-head">
                                    <span class="svc-name"><?= e($svc['label']) ?></span>
                                    <span class="svc-state-badge <?= e($svc['status']) ?>"><i class="svc-dot <?= e($svc['status']) ?>"></i><?= t('services.' . $svc['status']) ?></span>
                                </div>
                                <div class="svc-msg"><?= e($svc['message']) ?></div>
                                <div class="svc-bars">
                                    <?php foreach ($svc['series'] as $bucket): ?>
                                        <span class="svc-bar <?= e($bucket['state']) ?>" title="<?= e($bucket['label']) ?> · <?= e($bucket['state']) ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="svc-row-side">
                                <span class="svc-uptime"><?= $pct === null ? '—' : e((string) $pct) . '%' ?><small><?= t('services.uptime') ?></small></span>
                                <span class="svc-meta"><?= t('services.latency') ?>: <?= $svc['latency_ms'] === null ? '—' : (int) $svc['latency_ms'] . ' ms' ?></span>
                                <span class="svc-meta"><?= $svc['checked_at'] !== '' ? e($svc['checked_at']) : t('services.never') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= icon('alert-circle', 16) ?> <?= t('services.incidents') ?></div>
                    <div class="panel-sub"><?= count($incidents) ?></div>
                </div>
            </div>
            <div class="panel-body">
                <?php if ($incidents === []): ?>
                    <div class="empty" style="padding:18px 0;">
                        <div class="empty-icon" style="width:42px;height:42px;"><?= icon('check-circle', 20) ?></div>
                        <div class="empty-title"><?= t('services.no_incidents') ?></div>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($incidents as $incident): ?>
                            <div class="timeline-item">
                                <span class="timeline-dot" style="background:var(--error);"></span>
                                <div class="timeline-title"><?= e($incident['label']) ?> <span class="badge badge-danger" style="margin-left:6px;"><?= t('services.down') ?></span></div>
                                <div class="timeline-meta"><?= e($incident['checked_at']) ?> · <?= e($incident['message']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= icon('wifi', 16) ?> <?= t('services.public_page') ?></div></div></div>
            <div class="panel-body">
                <div class="svc-info-row">
                    <span><?= t('services.public_page') ?></span>
                    <span class="badge <?= $publicEnabled ? 'badge-success' : 'badge-neutral' ?>"><?= $publicEnabled ? t('services.enabled') : t('services.disabled') ?></span>
                </div>
                <div class="copy-field" style="margin-top:12px;"><code><?= e($statusUrl) ?></code><button class="copy-btn" type="button" data-copy="<?= e($statusUrl) ?>"><?= icon('copy', 14) ?></button></div>
                <?php if ($publicEnabled): ?>
                    <a class="btn btn-soft btn-sm btn-block" style="margin-top:12px;" href="<?= e($statusUrl) ?>" target="_blank" rel="noopener"><?= icon('external', 14) ?> <?= t('services.view_public') ?></a>
                <?php endif; ?>
                <div class="field-hint" style="margin-top:10px;">可在 系统设置 → 站点设置 中开启/关闭公开状态页。</div>
                <?php if ($publicEnabled): ?>
                    <div class="label" style="margin-top:16px;"><?= t('services.badge') ?></div>
                    <div class="copy-field"><code><?= e($statusUrl) ?>?format=svg</code><button class="copy-btn" type="button" data-copy="<?= e($statusUrl) ?>?format=svg"><?= icon('copy', 14) ?></button></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= icon('bell', 16) ?> <?= t('services.webhook') ?></div></div></div>
            <div class="panel-body">
                <div class="svc-info-row">
                    <span><?= t('services.webhook') ?></span>
                    <span class="badge <?= $webhookEnabled ? 'badge-success' : 'badge-neutral' ?>"><?= $webhookEnabled ? t('services.enabled') : t('services.disabled') ?></span>
                </div>
                <div class="svc-msg" style="margin-top:8px;word-break:break-all;"><?= $webhookUrl !== '' ? e($webhookUrl) : '—' ?></div>
                <a class="btn btn-ghost btn-sm btn-block" style="margin-top:12px;" href="<?= url('/admin/settings?tab=general') ?>"><?= icon('settings', 14) ?> 配置告警</a>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= icon('clock', 16) ?> Cron</div></div></div>
            <div class="panel-body">
                <div class="svc-msg"><?= t('services.cron_hint') ?></div>
                <div class="copy-field" style="margin-top:12px;"><code>cron.php?token=…&task=service_check</code></div>
            </div>
        </div>
    </div>
</div>
