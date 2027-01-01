<?php
/** 社区版信息条（页面底部） */
use App\Core\App;

$version = App::VERSION;
$isAdminArea = str_starts_with(App::currentPath(), '/admin');
?>
<div class="edition-footer">
    <div class="edition-footer-inner">
        <span class="badge badge-brand"><?= t('brand.edition.open') ?> v<?= e($version) ?></span>
        <span class="badge badge-success"><?= t('brand.free') ?></span>
        <span class="edition-text">
            <?= t('brand.release_date', ['date' => App::RELEASE_DATE]) ?>
            · <?= t('brand.team', ['team' => App::TEAM]) ?>
            · <a href="<?= e(App::REPOSITORY) ?>" target="_blank" rel="noopener"><?= t('brand.repo') ?></a>
            <?php if (setting_bool('public_status_enabled', true)): ?>
                · <a href="<?= url('/status') ?>" target="_blank" rel="noopener"><?= t('brand.status') ?></a>
            <?php endif; ?>
            <?php if ($isAdminArea): ?>
                · <a href="<?= url('/admin/update') ?>"><?= t('brand.update.check', ['version' => $version]) ?></a>
            <?php endif; ?>
        </span>
    </div>
</div>
<style>
.edition-footer { margin-top: 28px; padding-top: 16px; border-top: 1px solid var(--outline-variant); }
.edition-footer-inner { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12px; color: var(--on-surface-variant); }
.edition-footer-inner a { color: var(--primary); }
.edition-text { line-height: 1.8; }
</style>
