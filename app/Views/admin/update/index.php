<?php
use App\Core\App;

$statusOk = !empty($update['ok']);
$hasUpdate = !empty($update['has_update']);
$checkedAt = (string) ($update['checked_at'] ?? '');
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.35fr) minmax(300px, .85fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= t('brand.name') ?> <span class="badge badge-brand">v<?= e(App::VERSION) ?></span></div>
                    <div class="panel-sub"><?= t('update.free') ?></div>
                </div>
                <div class="panel-actions">
                    <?php if ($hasUpdate): ?>
                        <span class="badge badge-warning"><?= icon('upload', 13) ?> <?= t('update.available', ['version' => e((string) $update['latest'])]) ?></span>
                    <?php elseif (!empty($update['ok'])): ?>
                        <span class="badge badge-success"><?= icon('check', 13) ?> <?= t('update.uptodate') ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="panel-body">
                <div class="detail-list">
                    <div class="detail-item"><div class="label-text"><?= t('update.edition') ?></div><div class="value"><?= t('brand.edition') ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.current') ?></div><div class="value mono">v<?= e(App::VERSION) ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.latest') ?></div><div class="value mono"><?= $update['latest'] ? 'v' . e((string) $update['latest']) : '—' ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.release_date') ?></div><div class="value"><?= e(App::RELEASE_DATE) ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.team') ?></div><div class="value"><?= e(App::TEAM) ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.repo') ?></div><div class="value"><a href="<?= e(App::REPOSITORY) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', App::REPOSITORY)) ?></a></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.version_source') ?></div><div class="value mono"><?= e($versionFile) ?></div></div>
                    <div class="detail-item"><div class="label-text"><?= t('update.last_check') ?></div><div class="value"><?= $checkedAt !== '' ? e($checkedAt) : t('update.not_checked') ?></div></div>
                </div>
                <?php if ($statusOk): ?>
                    <div class="alert <?= $hasUpdate ? 'alert-warning' : 'alert-success' ?>" style="margin-top:16px; margin-bottom:0;">
                        <?= icon($hasUpdate ? 'upload' : 'check-circle', 15) ?>
                        <span>
                            <?php if ($hasUpdate): ?>
                                <?= t('update.available', ['version' => '<strong>v' . e((string) $update['latest']) . '</strong>']) ?>
                                <?php if (($update['release_url'] ?? '') !== ''): ?>
                                    · <a href="<?= e((string) $update['release_url']) ?>" target="_blank" rel="noopener"><?= t('update.visit_release') ?></a>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= t('update.uptodate') ?>
                            <?php endif; ?>
                            <?php if (!empty($update['release_name'])): ?><br><?= e((string) $update['release_name']) ?><?php endif; ?>
                        </span>
                    </div>
                <?php elseif (!empty($update['error'])): ?>
                    <div class="alert alert-warning" style="margin-top:16px; margin-bottom:0;">
                        <?= icon('alert', 15) ?><span><?= t('update.error') ?>：<?= e((string) $update['error']) ?>（离线环境可忽略，直接前往仓库查看）</span>
                    </div>
                <?php endif; ?>
                <div class="form-actions" style="margin-top:16px;">
                    <form action="<?= url('/admin/update/check') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit"><?= icon('refresh', 16) ?> <?= t('update.check_now') ?></button>
                    </form>
                    <a class="btn btn-ghost" href="<?= e(App::REPOSITORY) ?>" target="_blank" rel="noopener"><?= icon('external', 15) ?> <?= t('brand.repo') ?></a>
                    <form action="<?= url('/admin/update/diagnostics') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit"><?= icon('download', 15) ?> <?= t('update.diagnostics') ?></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= t('update.changelog') ?></div>
                    <div class="panel-sub">版本更新内容</div>
                </div>
            </div>
            <div class="panel-body">
                <pre class="code-block" style="max-height:520px; overflow:auto; white-space:pre-wrap; word-break:break-word; line-height:1.8;"><?= e($changelog !== '' ? $changelog : 'CHANGELOG.md 不存在') ?></pre>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title"><?= t('update.health') ?></div>
                    <div class="panel-sub"><?= t('update.sub') ?></div>
                </div>
            </div>
            <div class="panel-body">
                <div class="list">
                    <?php foreach ($health as $item): ?>
                        <div class="list-item">
                            <span class="stat-icon <?= $item['ok'] ? 'green' : 'amber' ?>" style="width:30px; height:30px; border-radius:8px;"><?= icon($item['ok'] ? 'check' : 'alert', 14) ?></span>
                            <div class="list-main">
                                <div class="list-title" style="font-size:12.5px;"><?= e($item['label']) ?></div>
                                <div class="list-sub"><?= e($item['detail']) ?></div>
                            </div>
                            <span class="badge <?= $item['ok'] ? 'badge-success' : 'badge-warning' ?>"><?= $item['ok'] ? 'OK' : 'Attention' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($update['commit_sha'])): ?>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= t('update.commit') ?></div></div></div>
            <div class="panel-body">
                <div class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item"><div class="label-text">SHA</div><div class="value mono"><?= e((string) $update['commit_sha']) ?></div></div>
                    <div class="detail-item"><div class="label-text">Date</div><div class="value"><?= e((string) ($update['commit_date'] ?? '')) ?></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">Message</div><div class="value" style="white-space:pre-wrap;"><?= e((string) $update['commit_message']) ?></div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($update['notes'])): ?>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title"><?= t('update.remote_info') ?></div></div></div>
            <div class="panel-body">
                <div class="text-sm muted" style="white-space:pre-wrap; line-height:1.8;"><?= e((string) $update['notes']) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
