<?php
/** @var string $content */
$pageTitle = $pageTitle ?? '';
$siteName = $siteName ?? setting('site_name', t('brand.name'));
$bodyClass = $bodyClass ?? '';
$theme = setting('default_theme', 'light') === 'dark' ? 'dark' : 'light';
$uiDefault = setting('default_ui', 'md3') === 'winui' ? 'winui' : 'md3';
$accentDefault = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) setting('default_accent', '#6750A4')) ? strtoupper((string) setting('default_accent', '#6750A4')) : '#6750A4';
?>
<!DOCTYPE html>
<html lang="<?= e(lang_locale()) ?>" data-theme="<?= e($theme) ?>" data-ui="<?= e($uiDefault) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?><?= $pageTitle !== '' ? ' · ' : '' ?><?= e($siteName) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <script>window.SKYLARK_DEFAULTS = { ui: '<?= e($uiDefault) ?>', accent: '<?= e($accentDefault) ?>', theme: '<?= e($theme) ?>' };</script>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?php \App\Core\View::partial('partials/flash'); ?>
<?= $content ?>
<?php \App\Core\View::partial('partials/confirm'); ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
