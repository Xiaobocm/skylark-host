<?php
/** @var string $content */
$pageTitle = $pageTitle ?? '';
$siteName = $siteName ?? setting('site_name', t('brand.name'));
$bodyClass = $bodyClass ?? '';
$theme = setting('default_theme', 'light');
?>
<!DOCTYPE html>
<html lang="<?= e(lang_locale()) ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?><?= $pageTitle !== '' ? ' · ' : '' ?><?= e($siteName) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <script>
        try { const q = new URLSearchParams(location.search).get('theme'); if (q === 'dark' || q === 'light') { document.documentElement.dataset.theme = q; } else { const t = localStorage.getItem('skylark-theme'); if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t; } } catch (e) {}
    </script>
</head>
<body class="<?= e($bodyClass) ?>">
<?php \App\Core\View::partial('partials/flash'); ?>
<?= $content ?>
<?php \App\Core\View::partial('partials/confirm'); ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
