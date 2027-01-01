<?php
use App\Core\App;

/** @var string $content */
$pageTitle = $pageTitle ?? '';
$pageSubtitle = $pageSubtitle ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$pageActions = $pageActions ?? '';
$activeNav = $activeNav ?? '';
$uiDefault = setting('default_ui', 'md3') === 'winui' ? 'winui' : 'md3';
$accentDefault = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) setting('default_accent', '#6750A4')) ? strtoupper((string) setting('default_accent', '#6750A4')) : '#6750A4';
$themeDefault = setting('default_theme', 'light') === 'dark' ? 'dark' : 'light';
?>
<!DOCTYPE html>
<html lang="<?= e(lang_locale()) ?>" data-theme="<?= e($themeDefault) ?>" data-ui="<?= e($uiDefault) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?><?= $pageTitle !== '' ? ' · ' : '' ?><?= e($siteName ?? setting('site_name', t('brand.name'))) ?> · <?= t('auth.panel.client') ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <script>window.SKYLARK_DEFAULTS = { ui: '<?= e($uiDefault) ?>', accent: '<?= e($accentDefault) ?>', theme: '<?= e($themeDefault) ?>' };</script>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.css') ?>">
</head>
<body>
<?php \App\Core\View::partial('partials/flash'); ?>
<div class="app-shell">
    <?php \App\Core\View::partial('partials/sidebar-user', [
        'activeNav' => $activeNav,
        'userHostings' => $userHostings ?? [],
        'currentHosting' => $currentHosting ?? null,
        'activeHostingId' => $activeHostingId ?? 0,
    ]); ?>
    <div class="main">
        <?php \App\Core\View::partial('partials/topbar', ['mode' => 'user', 'pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'activeNav' => $activeNav]); ?>
        <main class="content">
            <div class="page-head">
                <div class="page-head-copy">
                    <?php if ($breadcrumbs !== [] && !is_string($breadcrumbs)): ?>
                        <div class="breadcrumbs">
                            <a href="<?= url('/user') ?>"><?= t('nav.user.overview') ?></a>
                            <?php foreach ($breadcrumbs as $crumb): ?>
                                <?= icon('chevron-right', 12) ?>
                                <?php $crumbLabel = is_array($crumb) ? ($crumb['label'] ?? $crumb['name'] ?? '') : (string) $crumb; ?>
                                <?php if (is_array($crumb) && !empty($crumb['url'])): ?>
                                    <a href="<?= url($crumb['url']) ?>"><?= e($crumbLabel) ?></a>
                                <?php else: ?>
                                    <span><?= e($crumbLabel) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?><p class="page-subtitle"><?= e($pageSubtitle) ?></p><?php endif; ?>
                </div>
                <?php if ($pageActions !== ''): ?>
                    <div class="page-actions"><?= $pageActions ?></div>
                <?php endif; ?>
            </div>
            <?= $content ?>
            <?php \App\Core\View::partial('partials/edition-footer'); ?>
        </main>
    </div>
</div>
<div class="sidebar-overlay"></div>
<?php \App\Core\View::partial('partials/appearance'); ?>
<?php \App\Core\View::partial('partials/confirm'); ?>
<script>
    window.SKYLARK = { base: '<?= e(App::basePath()) ?>', csrf: '<?= e(\App\Core\Csrf::token()) ?>' };
</script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
