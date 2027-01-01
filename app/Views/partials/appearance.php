<?php
/** Appearance studio modal: UI style (MD3 / WinUI), accent colors, light/dark/auto */
$presets = [
    ['#6750A4', 'violet'],
    ['#0061A4', 'ocean'],
    ['#006A6A', 'cyan'],
    ['#006C4C', 'emerald'],
    ['#8B5000', 'amber'],
    ['#B3541E', 'orange'],
    ['#9C4146', 'rose'],
    ['#4F46E5', 'indigo'],
    ['#475569', 'slate'],
];
?>
<div class="modal appearance-modal" id="appearance-modal" role="dialog" aria-modal="true" aria-labelledby="appearance-title">
    <div class="modal-backdrop"></div>
    <div class="modal-card">
        <div class="appearance-head">
            <span class="stat-icon"><?= icon('palette', 20) ?></span>
            <div style="min-width:0; flex:1;">
                <div class="modal-title" id="appearance-title" style="font-size:17px; font-weight:700;"><?= t('appearance.title') ?></div>
                <div class="modal-sub" style="font-size:12px; color:var(--on-surface-variant); margin-top:2px;"><?= t('appearance.sub') ?></div>
            </div>
            <button class="icon-btn" type="button" data-modal-close aria-label="<?= t('common.close') ?>"><?= icon('x', 17) ?></button>
        </div>
        <div class="appearance-body">
            <div>
                <div class="appearance-section-title"><?= t('appearance.ui') ?></div>
                <div class="ui-style-grid">
                    <button type="button" class="ui-style-card" data-ui-choice="md3">
                        <span class="ui-style-badge"><?= icon('check', 12) ?></span>
                        <span class="ui-style-preview md3" aria-hidden="true">
                            <span class="p-side"><i class="p-dot"></i><i class="p-line" style="width:70%"></i><i class="p-line" style="width:52%"></i></span>
                            <span class="p-main"><i class="p-line" style="width:38%"></i><span class="p-card"></span></span>
                        </span>
                        <strong><?= t('appearance.ui_md3') ?></strong>
                        <small><?= t('appearance.ui_md3_desc') ?></small>
                    </button>
                    <button type="button" class="ui-style-card" data-ui-choice="winui">
                        <span class="ui-style-badge"><?= icon('check', 12) ?></span>
                        <span class="ui-style-preview winui" aria-hidden="true">
                            <span class="p-side"><i class="p-dot"></i><i class="p-line" style="width:70%"></i><i class="p-line" style="width:52%"></i></span>
                            <span class="p-main"><i class="p-line" style="width:38%"></i><span class="p-card"></span></span>
                        </span>
                        <strong><?= t('appearance.ui_winui') ?></strong>
                        <small><?= t('appearance.ui_winui_desc') ?></small>
                    </button>
                </div>
            </div>

            <div>
                <div class="appearance-section-title"><?= t('appearance.mode') ?></div>
                <div class="mode-seg" role="group" aria-label="<?= t('appearance.mode') ?>">
                    <button type="button" data-theme-choice="light"><?= icon('sun', 14) ?> <?= t('appearance.light') ?></button>
                    <button type="button" data-theme-choice="dark"><?= icon('moon', 14) ?> <?= t('appearance.dark') ?></button>
                    <button type="button" data-theme-choice="auto"><?= icon('monitor', 14) ?> <?= t('appearance.auto') ?></button>
                </div>
            </div>

            <div>
                <div class="appearance-section-title"><?= t('appearance.accent') ?> <span class="mono" data-accent-value style="margin-left:6px; text-transform:none; letter-spacing:0;"></span></div>
                <div class="accent-row">
                    <?php foreach ($presets as [$color, $name]): ?>
                        <button type="button" class="accent-swatch" data-accent-choice="<?= e($color) ?>" title="<?= e($name) ?>" aria-label="<?= e($name) ?>" style="background:<?= e($color) ?>;"></button>
                    <?php endforeach; ?>
                    <label class="accent-custom" title="<?= t('appearance.custom_hint') ?>">
                        <?= icon('palette', 14) ?> <?= t('appearance.custom') ?>
                        <input type="color" data-accent-input value="#6750A4" aria-label="<?= t('appearance.custom') ?>">
                    </label>
                </div>
            </div>

            <div class="appearance-preview">
                <span class="brand-mark" style="width:38px;height:38px;"><?= icon('layers', 19) ?></span>
                <div style="min-width:0; flex:1;">
                    <div style="font-size:13px;font-weight:650;"><?= e(setting('site_name', t('brand.name'))) ?></div>
                    <div style="font-size:11px;color:var(--on-surface-variant);"><?= t('brand.edition') ?> · v<?= e(\App\Core\App::VERSION) ?></div>
                </div>
                <span class="btn btn-primary btn-sm"><?= icon('sparkles', 14) ?> <?= t('appearance.done') ?></span>
            </div>
        </div>
        <div class="appearance-foot">
            <button type="button" class="appearance-reset" data-appearance-reset><?= icon('refresh', 14) ?> <?= t('appearance.reset') ?></button>
            <button type="button" class="btn btn-primary btn-sm" data-modal-close><?= icon('check', 15) ?> <?= t('appearance.done') ?></button>
        </div>
    </div>
</div>
