<?php
require __DIR__ . '/includes/helpers.php';

$title = __('Home');
$scripts = ['assets/js/sv.js'];
require __DIR__ . '/includes/layout-start.php';
?>

<section class="sv-hero">
    <h1 class="page-title"><?= e(__('What is a fair price for this system?')) ?></h1>
    <p class="page-description"><?= e(__('Estimate the cost to build a software system, its value to the client and a sensible price range. Every number shows its formula, its source and how uncertain it is.')) ?></p>
    <div class="page-actions mt-4">
        <a class="btn btn-primary btn-lg" href="estimate.php"><?= icon('plus') ?> <?= e(__('New estimate')) ?></a>
        <a class="btn btn-outline btn-lg" href="methods.php"><?= icon('file-text') ?> <?= e(__('How it works')) ?></a>
    </div>
</section>

<section class="grid grid-3" aria-label="<?= e(__('Steps')) ?>">
    <div class="card card-body stack">
        <span class="sv-step-num">1</span>
        <h2 class="card-title"><?= e(__('Describe the size')) ?></h2>
        <p class="muted"><?= e(__('Count use cases or function points, or use the lines of code of an existing system.')) ?></p>
    </div>
    <div class="card card-body stack">
        <span class="sv-step-num">2</span>
        <h2 class="card-title"><?= e(__('Add rates and value')) ?></h2>
        <p class="muted"><?= e(__('Your hourly rate, AI tool costs and what the client gains each year.')) ?></p>
    </div>
    <div class="card card-body stack">
        <span class="sv-step-num">3</span>
        <h2 class="card-title"><?= e(__('Get a range, not a guess')) ?></h2>
        <p class="muted"><?= e(__('Cost floor, value ceiling and a suggested price zone, with every assumption listed.')) ?></p>
    </div>
</section>

<div class="grid grid-main">
    <section class="card" aria-labelledby="saved-title">
        <div class="card-header"><h2 class="card-title" id="saved-title"><?= e(__('Saved in this browser')) ?></h2></div>
        <ul class="list" data-saved-list data-untitled="<?= e(__('Untitled estimate')) ?>"></ul>
        <div data-saved-empty><?= empty_state('folder', __('No saved estimates'), __('Estimates you save from a report stay in this browser only. Nothing is stored on the server.')) ?></div>
        <template id="saved-item">
            <li class="list-item row between">
                <span><span class="strong" data-f="name"></span><span class="small muted" style="display: block" data-f="meta"></span></span>
                <span class="row">
                    <button class="btn btn-outline btn-sm" type="button" data-open><?= e(__('Open')) ?></button>
                    <button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove aria-label="<?= e(__('Remove')) ?>"><?= icon('trash') ?></button>
                </span>
            </li>
        </template>
        <form id="open-saved" method="post" action="estimate.php" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="import">
            <input type="hidden" name="json" value="">
        </form>
    </section>

    <section class="card" aria-labelledby="examples-title">
        <div class="card-header"><h2 class="card-title" id="examples-title"><?= e(__('Try an example')) ?></h2></div>
        <div class="card-body stack">
            <?php foreach (['ucp-student-project' => [__('Room booking system'), __('Student project, AI-assisted, sized by use cases')], 'fp-vendor-project' => [__('Vendor project'), __('Traditional build, sized by function points')]] as $key => [$name, $desc]): ?>
                <form method="post" action="estimate.php" class="row between" style="gap: 12px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_action" value="example">
                    <input type="hidden" name="example" value="<?= e($key) ?>">
                    <span><span class="strong"><?= e($name) ?></span><span class="small muted" style="display: block"><?= e($desc) ?></span></span>
                    <button class="btn btn-outline btn-sm" type="submit"><?= e(__('Open')) ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card card-body sv-cta">
    <div>
        <h2 class="card-title"><?= e(__('Finished a project?')) ?></h2>
        <p class="muted"><?= e(__('Share its real effort and cost, without names. It helps calibrate the estimates for Malaysia.')) ?></p>
    </div>
    <a class="btn btn-outline" href="contribute.php"><?= icon('upload') ?> <?= e(__('Contribute a project')) ?></a>
</section>

<div class="alert alert-info" role="note">
    <?= icon('info') ?>
    <div><p><?= e(disclaimer_text()) ?></p></div>
</div>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
