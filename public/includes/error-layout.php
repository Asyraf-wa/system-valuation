<?php
/*
  Layout for error pages (404, 500). Set $code, $heading and $message before including.
  Kept small on purpose: it must still work when something else is broken.
*/
$title = $code . ' · ' . $heading;
require __DIR__ . '/head.php';
?>
<body>
<main class="error-page" id="content">
    <a class="brand" href="index.php"><?= brand_logo() ?></a>
    <div class="error-box">
        <p class="error-code"><?= e((string) $code) ?></p>
        <h1 class="page-title"><?= e($heading) ?></h1>
        <p class="page-description"><?= e($message) ?></p>
        <div class="page-actions mt-4" style="justify-content: center">
            <button class="btn btn-outline" type="button" onclick="history.length > 1 ? history.back() : location.assign('index.php')"><?= icon('arrow-left') ?> <?= e(__('Go back')) ?></button>
            <a class="btn btn-primary" href="index.php"><?= icon('home') ?> <?= e(__('Go to dashboard')) ?></a>
        </div>
        <?= $details ?? '' ?>
    </div>
    <p class="small muted">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></p>
</main>
<?= flash_container() ?>
</body>
</html>
