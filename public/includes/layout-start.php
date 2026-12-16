<?php
/*
  App shell: sidebar + top bar. Pages set $title and optional $breadcrumbs
  ([['title' => 'Projects', 'href' => 'projects.php'], ['title' => 'Detail']]) first.
*/
require __DIR__ . '/head.php';
$breadcrumbs = $breadcrumbs ?? [['title' => $title]];
?>
<body>
<a class="skip-link" href="#content"><?= e(__('Skip to content')) ?></a>

<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="<?= e(__('Main navigation')) ?>">
        <div class="sidebar-header">
            <a class="brand" href="index.php"><?= brand_logo('', 'sm') ?></a>
        </div>

        <nav class="sidebar-body">
            <?php foreach (NAV as $group => $items): ?>
                <div class="nav-group">
                    <div class="nav-label"><?= e(__($group)) ?></div>
                    <ul class="nav-list">
                        <?php foreach ($items as $item): ?>
                            <li>
                                <a class="nav-link" href="<?= e($item['href']) ?>" title="<?= e(__($item['title'])) ?>"
                                    <?= is_current($item['href']) ? 'aria-current="page"' : '' ?>>
                                    <?= icon($item['icon']) ?>
                                    <span><?= e(__($item['title'])) ?></span>
                                    <?php if (isset($item['count'])): ?>
                                        <span class="nav-count"><?= (int) $item['count'] ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <p class="small muted"><?= e(__('Estimates are ranges based on evidence, not official prices.')) ?></p>
        </div>
    </aside>
    <div class="sidebar-overlay" data-sidebar-close></div>

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-ghost btn-icon" type="button" data-sidebar-toggle aria-controls="sidebar" aria-label="<?= e(__('Toggle sidebar')) ?>">
                <?= icon('panel-left') ?>
            </button>

            <nav aria-label="<?= e(__('Breadcrumb')) ?>">
                <ol class="breadcrumb">
                    <?php foreach ($breadcrumbs as $i => $crumb): ?>
                        <li>
                            <?php if ($i === array_key_last($breadcrumbs) || empty($crumb['href'])): ?>
                                <span aria-current="page"><?= e($crumb['title']) ?></span>
                            <?php else: ?>
                                <a href="<?= e($crumb['href']) ?>"><?= e($crumb['title']) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <div class="topbar-actions">
                <button class="search" type="button" data-command-open aria-keyshortcuts="Control+K Meta+K">
                    <?= icon('search', 'icon') ?>
                    <span class="search-text"><?= e(__('Search…')) ?></span>
                    <kbd>Ctrl K</kbd>
                </button>

                <!-- Full screen: shown by app.js only where the browser supports it (not on iPhone). -->
                <button class="btn btn-subtle btn-icon fullscreen-btn" type="button" data-fullscreen aria-pressed="false" aria-label="<?= e(__('Full screen')) ?>" hidden>
                    <span class="fs-enter"><?= icon('maximize') ?></span>
                    <span class="fs-exit"><?= icon('minimize') ?></span>
                </button>

                <div class="dropdown">
                    <button class="btn btn-subtle btn-icon" type="button" aria-label="<?= e(__('Theme and colour')) ?>" aria-haspopup="menu" aria-expanded="false" data-dropdown>
                        <span data-theme-icon="dark"><?= icon('moon') ?></span>
                        <span data-theme-icon="light"><?= icon('sun') ?></span>
                    </button>
                    <div class="menu" role="menu" hidden style="min-width: 200px">
                        <div class="menu-label"><?= e(__('Theme')) ?></div>
                        <button class="menu-item" role="menuitemradio" data-set-theme="light"><?= icon('sun') ?> <?= e(__('Light')) ?></button>
                        <button class="menu-item" role="menuitemradio" data-set-theme="dark"><?= icon('moon') ?> <?= e(__('Dark')) ?></button>
                        <button class="menu-item" role="menuitemradio" data-set-theme="system"><?= icon('monitor') ?> <?= e(__('System')) ?></button>
                        <?php if (ACCENT_PICKER): ?>
                            <div class="menu-sep"></div>
                            <div class="menu-label"><?= e(__('Accent')) ?></div>
                            <?php foreach (ACCENTS as $key => $accent): ?>
                                <button class="menu-item" role="menuitemradio" data-set-accent="<?= e($key) ?>">
                                    <span class="accent-dot" style="background: <?= e($accent['swatch']) ?>"></span> <?= e(__($accent['label'])) ?>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (count(LOCALES) > 1): ?>
                    <div class="dropdown">
                        <button class="btn btn-subtle" type="button" aria-label="<?= e(__('Language')) ?>" aria-haspopup="menu" aria-expanded="false" data-dropdown>
                            <?= icon('globe') ?> <span><?= e(strtoupper(locale())) ?></span>
                        </button>
                        <div class="menu" role="menu" hidden>
                            <div class="menu-label"><?= e(__('Language')) ?></div>
                            <?php foreach (LOCALES as $code => $langName): ?>
                                <a class="menu-item" role="menuitemradio" aria-checked="<?= $code === locale() ? 'true' : 'false' ?>" href="<?= e(url_with(['lang' => $code])) ?>" lang="<?= e($code) ?>"><?= icon('globe') ?> <?= e($langName) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="content" id="content" tabindex="-1">
