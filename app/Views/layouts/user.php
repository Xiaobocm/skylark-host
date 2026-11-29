<?php
use App\Core\App;

/** @var string $content */
$pageTitle = $pageTitle ?? '';
$pageSubtitle = $pageSubtitle ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$pageActions = $pageActions ?? '';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="<?= e(lang_locale()) ?>" data-theme="<?= e(setting('default_theme', 'light')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?><?= $pageTitle !== '' ? ' · ' : '' ?><?= e($siteName ?? setting('site_name', t('brand.name'))) ?> · <?= t('auth.panel.client') ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <script>
        try { const q = new URLSearchParams(location.search).get('theme'); if (q === 'dark' || q === 'light') { document.documentElement.dataset.theme = q; } else { const t = localStorage.getItem('skylark-theme'); if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t; } } catch (e) {}
    </script>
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
<?php \App\Core\View::partial('partials/confirm'); ?>
<script>
    window.SKYLINE = { base: '<?= e(App::basePath()) ?>', csrf: '<?= e(\App\Core\Csrf::token()) ?>' };
</script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
