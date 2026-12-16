<?php
// Items for the command palette (Ctrl K): every menu page plus a few actions.
$commands = [];
foreach (NAV as $group => $items) {
    foreach ($items as $item) {
        $commands[] = ['label' => __($item['title']), 'group' => __('Pages'), 'href' => $item['href'], 'icon' => icon($item['icon'])];
    }
}
$commands[] = ['label' => __('Full screen'), 'group' => __('Actions'), 'action' => 'fullscreen', 'icon' => icon('maximize')];
$commands[] = ['label' => __('Switch to light theme'), 'group' => __('Actions'), 'action' => 'theme:light', 'icon' => icon('sun')];
$commands[] = ['label' => __('Switch to dark theme'),  'group' => __('Actions'), 'action' => 'theme:dark', 'icon' => icon('moon')];
foreach (LOCALES as $code => $langName) {
    if ($code !== locale()) {
        $commands[] = ['label' => __('Language') . ': ' . $langName, 'group' => __('Actions'), 'href' => url_with(['lang' => $code]), 'icon' => icon('globe')];
    }
}
?>
        </main>

        <footer class="app-footer">
            <div class="app-footer-inner">
                <p>&copy; <?= date('Y') ?> <?= e(MAINTAINER_NAME) ?> · <?= e(__('Code: Apache-2.0 · Documents and models: CC BY 4.0')) ?></p>
                <nav class="footer-links" aria-label="<?= e(__('Footer')) ?>">
                    <?php foreach (FOOTER_LINKS as $label => $href): ?>
                        <a href="<?= e($href) ?>"><?= e(__($label)) ?></a>
                    <?php endforeach; ?>
                    <span class="badge badge-secondary" title="<?= e(__('Version')) ?>">v<?= e(APP_VERSION) ?></span>
                </nav>
            </div>
        </footer>
    </div>
</div>

<!-- Command palette (Ctrl K / ⌘ K) -->
<dialog class="dialog command" id="command" aria-label="<?= e(__('Search')) ?>">
    <div class="command-search">
        <?= icon('search') ?>
        <input class="command-input" type="text" placeholder="<?= e(__('Search pages and actions…')) ?>" autocomplete="off"
            role="combobox" aria-expanded="true" aria-controls="command-list" aria-label="<?= e(__('Search pages and actions')) ?>">
        <kbd>Esc</kbd>
    </div>
    <ul class="command-list" id="command-list" role="listbox"></ul>
    <p class="command-empty" hidden><?= e(__('No results')) ?></p>
    <script type="application/json" id="command-data"><?= json_encode($commands, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</dialog>

<?= flash_container() ?>
</body>
</html>
