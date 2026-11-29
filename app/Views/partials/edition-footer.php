<?php
/** 开源版信息条（页面底部） */
$version = \App\Core\App::VERSION;
?>
<div class="edition-footer">
    <div class="edition-footer-inner">
        <span class="badge badge-brand"><?= t('brand.edition.open') ?> v<?= e($version) ?></span>
        <span class="edition-text">
            <?= t('brand.sponsor.project') ?> ·
            <a href="https://github.com/Xiaobocm/skylark-host" target="_blank" rel="noopener"><?= t('brand.update.check', ['version' => $version]) ?></a>
            · Max 版本请联系 <a href="mailto:support@sinoflare.com">support@sinoflare.com</a>
            · <a href="https://ifdian.net/a/singapore" target="_blank" rel="noopener">赞助 / Sponsor</a>
        </span>
    </div>
</div>
<style>
.edition-footer { margin-top: 28px; padding-top: 16px; border-top: 1px solid var(--outline-variant); }
.edition-footer-inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 12px; color: var(--on-surface-variant); }
.edition-footer-inner a { color: var(--primary); }
.edition-text { line-height: 1.8; }
</style>
