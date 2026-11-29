<?php
/** 语言切换器（下拉） */
$current = lang_locale();
$available = \App\Core\Lang::locales();
$labels = ['zh-CN' => t('lang.zh'), 'en' => t('lang.en')];
$target = $_SERVER['REQUEST_URI'] ?? '/';
$target = preg_replace('/([?&])lang=[^&]*/', '$1', $target);
$target = rtrim(str_replace(['&&', '?&'], ['&', '?'], $target), '?&');
$sep = str_contains($target, '?') ? '&' : '?';
?>
<div class="dropdown lang-switch">
    <button type="button" class="icon-btn" data-dropdown aria-label="<?= t('lang.label') ?>" style="width:auto; padding:0 10px; gap:6px; display:inline-flex; font-size:12px; font-weight:600;">
        <?= icon('globe', 16) ?>
        <span><?= e(strtoupper($current === 'zh-CN' ? 'zh' : $current)) ?></span>
        <?= icon('chevron-down', 12) ?>
    </button>
    <div class="dropdown-menu" style="min-width:160px;">
        <div class="dropdown-head"><strong><?= t('lang.label') ?></strong></div>
        <?php foreach ($available as $locale): ?>
            <a class="dropdown-item <?= $locale === $current ? 'is-active' : '' ?>" href="<?= e($target . $sep . 'lang=' . $locale) ?>">
                <?= icon($locale === $current ? 'check' : 'globe', 15) ?>
                <?= e($labels[$locale] ?? $locale) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
