<?php
/** @var string $title  Page title, set by the page before including this file. */
$title = $title ?? APP_NAME;
$description = $description ?? APP_DESCRIPTION;
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="dark" data-accent="<?= e(DEFAULT_ACCENT) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#151219">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <!-- Icons and install (PWA) -->
    <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="icon" href="assets/img/icon-32.png" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <link rel="manifest" href="manifest.webmanifest">

    <!-- Link previews (WhatsApp, Facebook, LinkedIn, X) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <meta property="og:title" content="<?= e($title) ?> · <?= e(APP_NAME) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:image" content="<?= e(absolute_url('assets/brand/og-image.png')) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">

    <script>
        // Apply the saved theme, accent and sidebar state before paint (no flash).
        (function () {
            var root = document.documentElement;
            try {
                var theme = localStorage.getItem('theme') || 'dark';
                if (theme === 'system') {
                    theme = matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                }
                root.dataset.theme = theme;
                var accent = <?= ACCENT_PICKER ? "localStorage.getItem('accent')" : 'null' ?>;
                if (accent) root.dataset.accent = accent;
                if (localStorage.getItem('sidebar') === 'collapsed') root.classList.add('sidebar-collapsed');
            } catch (e) {}
        })();
    </script>
    <link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/sv.css') ?>">
    <?php /* Scripts download in parallel with the CSS and run after the page is parsed (defer keeps their order).
             Pages with charts set $scripts = ['assets/vendor/chart.umd.min.js'] before including the layout. */ ?>
    <?php foreach ($scripts ?? [] as $src): ?>
        <script src="<?= asset($src) ?>" defer></script>
    <?php endforeach; ?>
    <script src="<?= asset('assets/js/app.js') ?>" defer></script>
</head>
