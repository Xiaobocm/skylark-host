<?php
$overall = $summary['overall'];
$counts = $summary['counts'];
$overallText = t('status.' . $overall);
$overallNote = t('status.' . $overall . '_note');
$initials = mb_strtoupper(mb_substr((string) setting('site_name', t('brand.name')), 0, 1));
$statusLabels = [
    'up' => t('services.up'),
    'down' => t('services.down'),
    'unknown' => t('services.unknown'),
];
$labelOf = static function (array $svc): string {
    return match ($svc['service']) {
        'panel.database' => t('services.svc.database'),
        'panel.storage' => t('services.svc.storage'),
        'panel.cron' => t('services.svc.scheduler'),
        default => (string) $svc['label'],
    };
};
$iconOf = static function (string $service): string {
    if ($service === 'panel.database') return 'database';
    if ($service === 'panel.storage') return 'hard-drive';
    if ($service === 'panel.cron') return 'clock';
    return 'server';
};
?>
<div class="status-shell" data-status-page>
    <div class="status-aurora" aria-hidden="true"><span></span><span></span><span></span></div>
    <header class="status-topbar">
        <a class="status-brand" href="<?= url('/') ?>">
            <span class="brand-mark"><?= icon('layers', 21) ?></span>
            <span class="status-brand-text">
                <strong><?= e(setting('site_name', t('brand.name'))) ?></strong>
                <small><?= t('status.title') ?></small>
            </span>
        </a>
        <div class="status-top-actions">
            <a class="btn btn-ghost btn-sm" href="<?= url('/login') ?>"><?= icon('user', 14) ?> <?= t('status.back_login') ?></a>
        </div>
    </header>

    <main class="status-main">
        <section class="status-hero status-state-<?= e($overall) ?>" data-status-hero data-state="<?= e($overall) ?>">
            <div class="status-hero-ring">
                <span class="status-ring-pulse"></span>
                <span class="status-hero-icon"><?= icon($overall === 'operational' ? 'check-circle' : ($overall === 'unknown' ? 'activity' : 'alert'), 42) ?></span>
            </div>
            <h1 class="status-headline" data-status-headline><?= e($overallText) ?></h1>
            <p class="status-note" data-status-note><?= e($overallNote) ?></p>
            <div class="status-meta">
                <span class="status-chip"><i class="svc-dot up"></i> <?= (int) $counts['up'] ?> <?= t('services.up') ?></span>
                <span class="status-chip"><i class="svc-dot down"></i> <?= (int) $counts['down'] ?> <?= t('services.down') ?></span>
                <span class="status-chip"><i class="svc-dot unknown"></i> <?= (int) $counts['unknown'] ?> <?= t('services.unknown') ?></span>
            </div>
            <div class="status-updated">
                <?= icon('clock', 13) ?> <?= t('status.last_updated') ?>: <span data-status-checked><?= $summary['checked_at'] !== '' ? e($summary['checked_at']) : '—' ?></span>
                · <?= t('status.auto_refresh') ?>
            </div>
        </section>

        <section class="status-grid" data-status-list>
            <?php foreach ($summary['services'] as $svc): ?>
                <?php $pct = $svc['uptime_24h']; ?>
                <article class="status-card" data-svc="<?= e($svc['service']) ?>" data-state="<?= e($svc['status']) ?>">
                    <div class="status-card-head">
                        <span class="svc-icon"><?= icon($iconOf($svc['service']), 18) ?></span>
                        <div class="status-card-title">
                            <strong><?= e($labelOf($svc)) ?></strong>
                            <small><?= $svc['kind'] === 'node' ? t('services.nodes') : t('services.internal') ?></small>
                        </div>
                        <span class="svc-state-badge <?= e($svc['status']) ?>" data-svc-badge><i class="svc-dot <?= e($svc['status']) ?>"></i><span data-svc-state><?= e($statusLabels[$svc['status']] ?? $svc['status']) ?></span></span>
                    </div>
                    <div class="svc-bars" data-svc-bars>
                        <?php foreach ($svc['series'] as $bucket): ?>
                            <span class="svc-bar <?= e($bucket['state']) ?>" title="<?= e($bucket['label']) ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="status-card-foot">
                        <span><?= t('status.uptime') ?>: <strong data-svc-uptime><?= $pct === null ? '—' : e((string) $pct) . '%' ?></strong></span>
                        <span><?= t('services.latency') ?>: <strong data-svc-latency><?= $svc['latency_ms'] === null ? '—' : (int) $svc['latency_ms'] . ' ms' ?></strong></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <footer class="status-footer">
            <?= icon('layers', 14) ?> <?= t('status.powered', ['name' => e(setting('site_name', 'SkyLark Host')) . ' v' . e(\App\Core\App::VERSION)]) ?>
            · <?= t('brand.edition.open') ?> · <?= t('brand.free') ?>
        </footer>
    </main>
</div>
<script>
(function () {
    const jsonUrl = <?= json_encode(url('/status')) ?> + '?format=json';
    const labels = <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
    const overallText = <?= json_encode([
        'operational' => t('status.operational'),
        'degraded' => t('status.degraded'),
        'outage' => t('status.outage'),
        'unknown' => t('status.unknown'),
    ], JSON_UNESCAPED_UNICODE) ?>;
    const overallNote = <?= json_encode([
        'operational' => t('status.operational_note'),
        'degraded' => t('status.degraded_note'),
        'outage' => t('status.outage_note'),
        'unknown' => t('status.unknown_note'),
    ], JSON_UNESCAPED_UNICODE) ?>;
    function setState(el, state) {
        if (!el) return;
        el.dataset.state = state;
        el.classList.remove('svc-state-up', 'svc-state-down', 'svc-state-unknown', 'status-state-operational', 'status-state-degraded', 'status-state-outage', 'status-state-unknown');
        el.classList.add('status-state-' + ({ up: 'operational', down: 'outage', unknown: 'unknown' }[state] || 'unknown'));
    }
    async function refresh() {
        try {
            const res = await fetch(jsonUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const json = await res.json();
            if (!json || !json.data) return;
            const d = json.data;
            const hero = document.querySelector('[data-status-hero]');
            if (hero) {
                hero.dataset.state = d.overall;
                hero.classList.remove('status-state-operational', 'status-state-degraded', 'status-state-outage', 'status-state-unknown');
                hero.classList.add('status-state-' + d.overall);
                const hl = document.querySelector('[data-status-headline]');
                const nt = document.querySelector('[data-status-note]');
                if (hl) hl.textContent = overallText[d.overall] || overallText.unknown;
                if (nt) nt.textContent = overallNote[d.overall] || overallNote.unknown;
            }
            const checked = document.querySelector('[data-status-checked]');
            if (checked) checked.textContent = d.checked_at || '—';
            (d.services || []).forEach((svc) => {
                const card = document.querySelector('[data-svc="' + svc.service + '"]');
                if (!card) return;
                card.dataset.state = svc.status;
                const badge = card.querySelector('[data-svc-badge]');
                if (badge) {
                    badge.classList.remove('up', 'down', 'unknown');
                    badge.classList.add(svc.status);
                    const dot = badge.querySelector('.svc-dot');
                    if (dot) dot.className = 'svc-dot ' + svc.status;
                }
                const stateEl = card.querySelector('[data-svc-state]');
                if (stateEl) stateEl.textContent = labels[svc.status] || svc.status;
                const upEl = card.querySelector('[data-svc-uptime]');
                if (upEl) upEl.textContent = svc.uptime_24h === null ? '—' : svc.uptime_24h + '%';
                const latEl = card.querySelector('[data-svc-latency]');
                if (latEl) latEl.textContent = svc.latency_ms === null ? '—' : svc.latency_ms + ' ms';
                const bars = card.querySelector('[data-svc-bars]');
                if (bars && Array.isArray(svc.series)) {
                    bars.innerHTML = svc.series.map((b) => '<span class="svc-bar ' + b.state + '" title="' + b.label + '"></span>').join('');
                }
            });
        } catch (e) { /* keep last snapshot */ }
    }
    setInterval(refresh, 30000);
})();
</script>
