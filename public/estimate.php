<?php
/*
  New estimate: one form in five steps (project, size, cost, value, price).
  POST validates with EstimateForm, runs the engine, keeps the input in the session
  and redirects to report.php (Post/Redirect/Get). Also imports an input JSON file.
*/
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/labels.php';

use SystemValuation\Input\EstimateForm;
use SystemValuation\Estimation\CostEstimator;
use SystemValuation\Pricing\Scope;
use SystemValuation\Sizing\UseCasePoints;
use SystemValuation\ValidationException;

const EXAMPLES = ['ucp-student-project', 'fp-vendor-project'];

$errors = [];
$engineErrors = [];
$form = [];

/** Run the engine on an input document; on success keep it and go to the report. */
$tryRun = function (array $in) use (&$engineErrors): void {
    try {
        valuator()->run($in);
    } catch (ValidationException $ex) {
        $engineErrors = $ex->errors;
        return;
    }
    set_current_input($in);
    redirect('report.php');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['_action'] ?? 'calculate';
    if ($action === 'example' && in_array($_POST['example'] ?? '', EXAMPLES, true)) {
        $in = json_decode((string) file_get_contents(PROJECT_ROOT . '/examples/' . $_POST['example'] . '.json'), true);
        $tryRun($in);
    } elseif ($action === 'import') {
        $json = trim((string) ($_POST['json'] ?? ''));
        if ($json === '' && isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name']) && $_FILES['file']['size'] <= 1048576) {
            $json = (string) file_get_contents($_FILES['file']['tmp_name']);
        }
        $in = json_decode($json, true);
        if (!is_array($in)) {
            flash(__('That is not a valid estimate file (JSON).'), 'error');
            redirect('estimate.php');
        }
        $form = EstimateForm::fromInput($in);
        $tryRun($in);
    } else {
        // Strings, plus the named-row arrays of the UCP list mode (actor_name[], usecase_type[], …).
        $form = array_map(fn ($v) => is_string($v) ? $v : (is_array($v) ? array_values(array_map(fn ($x) => is_string($x) ? $x : '', $v)) : ''), $_POST);
        $result = EstimateForm::toInput($form);
        $errors = array_map(fn ($code) => error_text($code), $result['errors']);
        if (($result['errors']['usecase_list'] ?? '') === 'size_required') {
            $errors['usecase_list'] = __('Add at least one task, with a name.');
        }
        if (!$errors) {
            $tryRun($result['input']);
        }
    }
    if ($errors || $engineErrors) {
        flash(__('Please fix the highlighted fields.'), 'error');
    }
} elseif (isset($_GET['edit']) && current_input()) {
    $form = EstimateForm::fromInput(current_input());
}

$v = fn (string $k, string $default = '') => e($form[$k] ?? $default);
$checked = fn (string $k, string $value, string $default = '') => (($form[$k] ?? $default) === $value) ? 'checked' : '';
$method = $form['size_method'] ?? 'ucp';
$ucpEntry = $form['ucp_entry'] ?? 'list';

/** Rows for the UCP list mode: [name, type] pairs from the form, or empty starter rows. */
$listRows = function (string $prefix, string $defaultType, int $starter) use ($form): array {
    $names = is_array($form["{$prefix}_name"] ?? null) ? $form["{$prefix}_name"] : [];
    $types = is_array($form["{$prefix}_type"] ?? null) ? $form["{$prefix}_type"] : [];
    $rows = [];
    foreach ($names as $i => $name) {
        $rows[] = [$name, $types[$i] ?? $defaultType];
    }
    return $rows ?: array_fill(0, $starter, ['', $defaultType]);
};
$actorTypes = ['complex' => __('A kind of person using screens'), 'simple' => __('Another system, connected automatically'), 'average' => __('Other link (rare)')];
$taskTypes = ['simple' => __('Short: 3 steps or fewer'), 'average' => __('Medium: 4 to 7 steps'), 'complex' => __('Long: more than 7 steps')];
/** One named row: name input, type select and a remove button. */
$row = function (string $prefix, array $types, string $nameLabel, string $typeLabel, string $placeholder, string $name = '', string $type = ''): string {
    $opts = '';
    foreach ($types as $value => $label) {
        $opts .= '<option value="' . e($value) . '"' . ($value === $type ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return '<div class="sv-row" data-row>'
        . '<input class="input" name="' . $prefix . '_name[]" value="' . e($name) . '" maxlength="120" placeholder="' . e($placeholder) . '" aria-label="' . e($nameLabel) . '">'
        . '<select class="select" name="' . $prefix . '_type[]" aria-label="' . e($typeLabel) . '">' . $opts . '</select>'
        . '<button class="btn btn-ghost btn-icon" type="button" data-remove-row aria-label="' . e(__('Remove this row')) . '">' . icon('x') . '</button>'
        . '</div>';
};

/** One past project: name, size, actual hours, how it was built. */
$ownRow = function (string $name = '', string $size = '', string $hours = '', string $category = 'traditional'): string {
    $opts = '';
    foreach (['traditional' => __('Traditional'), 'ai_assisted' => __('AI-assisted'), 'ai_generated' => __('AI-generated')] as $value => $label) {
        $opts .= '<option value="' . $value . '"' . ($value === $category ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return '<div class="sv-row sv-row-own" data-row>'
        . '<input class="input" name="own_name[]" value="' . e($name) . '" maxlength="120" placeholder="' . e(__('e.g. Library system 2024')) . '" aria-label="' . e(__('Past project name (optional)')) . '">'
        . '<input class="input" name="own_size[]" value="' . e($size) . '" inputmode="decimal" placeholder="' . e(__('Size')) . '" aria-label="' . e(__('Size of the past project')) . '">'
        . '<input class="input" name="own_hours[]" value="' . e($hours) . '" inputmode="decimal" placeholder="' . e(__('Actual hours')) . '" aria-label="' . e(__('Actual hours of the past project')) . '">'
        . '<select class="select" name="own_category[]" aria-label="' . e(__('How the past project was built')) . '">' . $opts . '</select>'
        . '<button class="btn btn-ghost btn-icon" type="button" data-remove-row aria-label="' . e(__('Remove this row')) . '">' . icon('x') . '</button>'
        . '</div>';
};
$ownCol = fn (string $k): array => is_array($form["own_$k"] ?? null) ? $form["own_$k"] : [];
$ownUsed = array_filter(array_merge($ownCol('name'), $ownCol('size'), $ownCol('hours')), fn ($x) => trim($x) !== '') !== [];
$extrasUsed = array_filter(array_map(fn ($k) => $form["extra_$k"] ?? '', CostEstimator::EXTRAS), fn ($x) => $x !== '') !== [];

/** A labelled number input. */
$numField = function (string $name, string $label, string $hint = '', string $placeholder = '', string $suffix = '') use ($v, $errors): string {
    $hintId = $hint !== '' ? ' aria-describedby="' . e($name) . '-hint"' : '';
    return '<div class="field"><label class="label" for="' . e($name) . '">' . e($label) . '</label>'
        . '<input class="input" id="' . e($name) . '" name="' . e($name) . '" inputmode="decimal" value="' . $v($name) . '" placeholder="' . e($placeholder) . '"'
        . ($hint !== '' && !isset($errors[$name]) ? $hintId : '') . ' ' . invalid_attrs($errors, $name) . '>'
        . ($hint !== '' ? '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>' : '')
        . field_error($errors, $name) . '</div>';
};

$help = help_panel(...);
$p = help_p(...);
$ul = help_ul(...);

$factorHints = [
    'T1' => __('Parts of the system run on different servers or sites.'),
    'T2' => __('It must be very fast, or serve many users at once.'),
    'T3' => __('Users must finish tasks quickly, e.g. counter staff serving a queue.'),
    'T4' => __('Heavy calculations or many business rules.'),
    'T5' => __('The code must be reusable in other systems.'),
    'T6' => __('Non-technical people must be able to install it.'),
    'T7' => __('First-time users must manage without help.'),
    'T8' => __('It must run on several platforms, e.g. Android and iPhone.'),
    'T9' => __('It is expected to change often after delivery.'),
    'T10' => __('Many people change the same data at the same time.'),
    'T11' => __('Sensitive data or special security, e.g. payments or medical records.'),
    'T12' => __('Other organisations or systems get direct access.'),
    'T13' => __('Users need special training to use it.'),
    'E1' => __('The team knows its way of working well (e.g. agile, UML).'),
    'E2' => __('The team has built this kind of system before.'),
    'E3' => __('The team is experienced with object-oriented programming.'),
    'E4' => __('The person who gathers the requirements is skilled.'),
    'E5' => __('The team is motivated.'),
    'E6' => __('The requirements are unlikely to change.'),
    'E7' => __('Team members only work part-time on this project. Higher means more part-time, which adds effort.'),
    'E8' => __('The programming language is hard to work with. Higher means harder, which adds effort.'),
];

$factorLabels = [
    'T1' => __('Distributed system'), 'T2' => __('Performance objectives'), 'T3' => __('End-user efficiency'),
    'T4' => __('Complex internal processing'), 'T5' => __('Reusable code'), 'T6' => __('Easy to install'),
    'T7' => __('Easy to use'), 'T8' => __('Portable to other platforms'), 'T9' => __('Easy to change'),
    'T10' => __('Concurrent use'), 'T11' => __('Special security features'), 'T12' => __('Direct access for third parties'),
    'T13' => __('Special user training'),
    'E1' => __('Familiar with the development process'), 'E2' => __('Application experience'), 'E3' => __('Object-oriented experience'),
    'E4' => __('Lead analyst capability'), 'E5' => __('Team motivation'), 'E6' => __('Stable requirements'),
    'E7' => __('Part-time staff'), 'E8' => __('Difficult programming language'),
];

$title = __('New estimate');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
$scripts = ['assets/js/sv.js'];
require __DIR__ . '/includes/layout-start.php';
?>

<?= page_header($title, __('Fill in what you know. Not sure about a term? Open "What does this mean?" under the question. Anything you leave empty gets a default, and every default is listed in the report.'),
    '<button class="btn btn-outline" type="button" data-dialog-open="import">' . icon('upload') . ' ' . e(__('Open a saved file')) . '</button>') ?>

<?php if ($engineErrors): ?>
    <div class="alert alert-danger" role="alert">
        <?= icon('x-circle') ?>
        <div>
            <p class="alert-title"><?= e(__('The engine could not use this input')) ?></p>
            <ul><?php foreach ($engineErrors as $msg): ?><li><code><?= e($msg) ?></code></li><?php endforeach; ?></ul>
        </div>
    </div>
<?php endif; ?>

<form class="stack" method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="_action" value="calculate">
    <?php foreach (['seed', 'iterations', 'model'] as $hidden): ?>
        <?php if (($form[$hidden] ?? '') !== ''): ?><input type="hidden" name="<?= $hidden ?>" value="<?= $v($hidden) ?>"><?php endif; ?>
    <?php endforeach; ?>

    <!-- 1. Project -->
    <section class="card" aria-labelledby="step-1">
        <div class="card-header"><h2 class="card-title" id="step-1">1. <?= e(__('Project')) ?></h2></div>
        <div class="card-body stack">
            <div class="field">
                <label class="label" for="project_name"><?= e(__('Project name')) ?></label>
                <input class="input" id="project_name" name="project_name" value="<?= $v('project_name') ?>" maxlength="120" placeholder="<?= e(__('e.g. Room booking system')) ?>" aria-describedby="project_name-hint">
                <p class="hint" id="project_name-hint"><?= e(__('Optional. Only shown on your report; it is not saved on the server.')) ?></p>
            </div>
            <fieldset class="field fieldset">
                <legend class="label"><?= e(__('How will the system be built?')) ?> <span class="required" aria-hidden="true">*</span></legend>
                <div class="stack" style="gap: 8px">
                    <label class="check"><input type="radio" name="build_category" value="traditional" <?= $checked('build_category', 'traditional') ?> data-toggle-group="build_category"> <span><span class="strong"><?= e(__('Traditional')) ?></span> · <span class="muted"><?= e(__('people write almost all the code (AI 10% or less)')) ?></span></span></label>
                    <label class="check"><input type="radio" name="build_category" value="ai_assisted" <?= $checked('build_category', 'ai_assisted') ?> data-toggle-group="build_category"> <span><span class="strong"><?= e(__('AI-assisted')) ?></span> · <span class="muted"><?= e(__('AI writes part of the code, people lead (about 11–50%)')) ?></span></span></label>
                    <label class="check"><input type="radio" name="build_category" value="ai_generated" <?= $checked('build_category', 'ai_generated') ?> data-toggle-group="build_category"> <span><span class="strong"><?= e(__('AI-generated')) ?></span> · <span class="muted"><?= e(__('AI writes most of the code, people review (over 50%)')) ?></span></span></label>
                </div>
                <?= field_error($errors, 'build_category') ?>
            </fieldset>
            <?php $isAi = in_array($form['build_category'] ?? '', ['ai_assisted', 'ai_generated'], true); ?>
            <div class="stack" style="gap: 8px" data-show-for="build_category=ai_assisted,ai_generated" <?= $isAi ? '' : 'hidden' ?>>
                <?= $numField('ai_speedup', __('How much faster do you expect AI to make the work? (%) · optional'), __('e.g. 30 if you expect to finish in 70% of the usual time. Use a negative number if you expect it to be slower. Leave empty if you are not sure.'), '30') ?>
                <?= $help(
                    $p(
                        __('If you leave this empty, the tool does not assume AI saves time. It keeps the usual number of hours and widens the range instead, because studies disagree.'),
                        __('In one study, developers finished a small coding task about 56% faster with an AI assistant. In another, experienced developers working on their own large projects were 19% slower with AI, even though they felt faster.'),
                        __('Coding is also only part of a project: there are requirements, design, testing and meetings, and AI-written code needs careful checking. So the saving on the whole project is likely smaller than the saving on coding alone.'),
                        __('Only enter a number if you know from your own past projects how much AI helps you. The report will show it as your own assumption.'),
                    ),
                    __('Why does AI not lower the hours by itself?'),
                ) ?>
            </div>
        </div>
    </section>

    <!-- 2. Size -->
    <section class="card" aria-labelledby="step-2">
        <div class="card-header"><h2 class="card-title" id="step-2">2. <?= e(__('Size')) ?></h2></div>
        <div class="card-body stack">
            <fieldset class="field fieldset">
                <legend class="label"><?= e(__('How do you want to measure size?')) ?></legend>
                <p class="hint"><?= e(__('Bigger systems take more work. Pick the way of measuring that matches what you have. If you are not sure, choose use cases.')) ?></p>
                <div class="stack" style="gap: 8px">
                    <label class="check"><input type="radio" name="size_method" value="ucp" <?= $checked('size_method', 'ucp', 'ucp') ?> data-toggle-group="size"> <span><span class="strong"><?= e(__('Use cases (UCP)')) ?></span> · <span class="muted"><?= e(__('count who uses the system and what they do with it. Easiest; works from a list of features. Recommended.')) ?></span></span></label>
                    <label class="check"><input type="radio" name="size_method" value="fp" <?= $checked('size_method', 'fp', 'ucp') ?> data-toggle-group="size"> <span><span class="strong"><?= e(__('Function points (FP)')) ?></span> · <span class="muted"><?= e(__('a formal count used by trained estimators. Choose it only if you already have an FP count.')) ?></span></span></label>
                    <label class="check"><input type="radio" name="size_method" value="loc" <?= $checked('size_method', 'loc', 'ucp') ?> data-toggle-group="size"> <span><span class="strong"><?= e(__('Lines of code (existing code)')) ?></span> · <span class="muted"><?= e(__('only for a system that is already built, e.g. to value it.')) ?></span></span></label>
                </div>
                <?= field_error($errors, 'size_method') ?>
            </fieldset>

            <div class="stack" data-show-for="size=ucp" <?= $method !== 'ucp' ? 'hidden' : '' ?>>
                <p class="small muted"><?= e(__('Two lists: who uses the system (actors) and what they do with it (use cases). Method: Karner (1993).')) ?></p>
                <?= help_use_cases() ?>
                <fieldset class="field fieldset">
                    <legend class="label"><?= e(__('How do you want to count?')) ?></legend>
                    <div class="row" style="gap: 8px 20px; flex-wrap: wrap">
                        <label class="check"><input type="radio" name="ucp_entry" value="list" <?= $ucpEntry === 'list' ? 'checked' : '' ?> data-toggle-group="ucp_entry"> <?= e(__('List them by name (easiest)')) ?></label>
                        <label class="check"><input type="radio" name="ucp_entry" value="counts" <?= $ucpEntry === 'counts' ? 'checked' : '' ?> data-toggle-group="ucp_entry"> <?= e(__('I already have the counts')) ?></label>
                    </div>
                </fieldset>

                <div class="stack" data-show-for="ucp_entry=list" <?= $ucpEntry !== 'list' ? 'hidden' : '' ?>>
                    <div class="stack" style="gap: 8px">
                        <h3 class="strong"><?= e(__('Who uses the system?')) ?></h3>
                        <p class="small muted"><?= e(__('One row for each kind of user, and for each other system it connects to. Actors only add a little to the size, so a rough list is fine.')) ?></p>
                        <div class="stack" style="gap: 8px" data-rows="actor">
                            <?php foreach ($listRows('actor', 'complex', 2) as [$n, $t]): ?><?= $row('actor', $actorTypes, __('Name of the user or system'), __('What kind of actor'), __('e.g. Student'), $n, $t) ?><?php endforeach; ?>
                        </div>
                        <template data-row-template="actor"><?= $row('actor', $actorTypes, __('Name of the user or system'), __('What kind of actor'), __('e.g. Student'), '', 'complex') ?></template>
                        <div><button class="btn btn-outline btn-sm" type="button" data-add-row="actor"><?= icon('plus') ?> <?= e(__('Add a user or system')) ?></button></div>
                        <?= field_error($errors, 'actor_list') ?>
                    </div>
                    <div class="stack" style="gap: 8px">
                        <h3 class="strong"><?= e(__('What do they do with it?')) ?></h3>
                        <p class="small muted"><?= e(__('One row for each task a user can do, e.g. "Book a room". Count the steps: each time the user does something and the system responds is one step. This is the main part of the size.')) ?></p>
                        <div class="stack" style="gap: 8px" data-rows="usecase">
                            <?php foreach ($listRows('usecase', 'average', 3) as [$n, $t]): ?><?= $row('usecase', $taskTypes, __('Task name'), __('How many steps'), __('e.g. Book a room'), $n, $t) ?><?php endforeach; ?>
                        </div>
                        <template data-row-template="usecase"><?= $row('usecase', $taskTypes, __('Task name'), __('How many steps'), __('e.g. Book a room'), '', 'average') ?></template>
                        <div><button class="btn btn-outline btn-sm" type="button" data-add-row="usecase"><?= icon('plus') ?> <?= e(__('Add a task')) ?></button></div>
                        <?= field_error($errors, 'usecase_list') ?>
                    </div>
                    <p class="small sv-count-summary" data-ucp-summary="<?= e(__('Counted: :people kinds of people, :systems other systems, :other other links · :short short, :medium medium and :long long tasks.')) ?>" aria-live="polite"></p>
                </div>

                <div class="stack" data-show-for="ucp_entry=counts" <?= $ucpEntry !== 'counts' ? 'hidden' : '' ?>>
                    <h3 class="strong"><?= e(__('Who uses the system?')) ?></h3>
                    <p class="small muted"><?= e(__('Actors only add a little to the size, so a rough count is fine.')) ?></p>
                    <div class="grid grid-3" style="gap: 16px">
                        <?= $numField('actors_complex', __('Kinds of people using screens'), __('e.g. student, admin, customer. Count kinds, not people: 500 students are 1.'), '0') ?>
                        <?= $numField('actors_simple', __('Other systems that connect automatically'), __('e.g. payment gateway, SMS service, e-mail service.'), '0') ?>
                        <?= $numField('actors_average', __('Other links (rare)'), __('A system linked through files or an older connection, or a person using a command line. Usually 0.'), '0') ?>
                    </div>
                    <h3 class="strong"><?= e(__('What do they do with it?')) ?></h3>
                    <p class="small muted"><?= e(__('Think of every task a user can do, then count them by length. This is the main part of the size.')) ?></p>
                    <div class="grid grid-3" style="gap: 16px">
                        <?= $numField('usecases_simple', __('Short tasks (3 steps or fewer)'), __('e.g. log in, view a list.'), '0') ?>
                        <?= $numField('usecases_average', __('Medium tasks (4 to 7 steps)'), __('e.g. make a booking, update a profile.'), '0') ?>
                        <?= $numField('usecases_complex', __('Long tasks (more than 7 steps)'), __('e.g. checkout with payment, a multi-level approval.'), '0') ?>
                    </div>
                </div>
                <details class="accordion" <?= ($form['rate_factors'] ?? '') === '1' ? 'open' : '' ?>>
                    <summary><?= e(__('Fine-tune: how demanding the system is and how strong the team is (optional)')) ?></summary>
                    <div class="accordion-body stack">
                        <label class="check"><input type="checkbox" name="rate_factors" value="1" <?= ($form['rate_factors'] ?? '') === '1' ? 'checked' : '' ?>> <?= e(__('Use my ratings below (otherwise every factor counts as 3, average)')) ?></label>
                        <p class="small muted"><?= e(__('Skip this if you are unsure: every factor then counts as 3, average. Otherwise rate each one from 0 (does not apply at all) to 5 (applies strongly).')) ?></p>
                        <p class="small muted"><?= e(__('Technical factors: a higher rating means a more demanding system, so more effort. Team factors: a higher rating means a stronger team, so less effort, except the last two.')) ?></p>
                        <?php foreach (['T' => [UseCasePoints::TECHNICAL_FACTORS, __('Technical factors')], 'E' => [UseCasePoints::ENVIRONMENTAL_FACTORS, __('Team and environment factors')]] as [$factors, $heading]): ?>
                            <h3 class="strong"><?= e($heading) ?></h3>
                            <div class="grid grid-2" style="gap: 12px 16px">
                                <?php foreach (array_keys($factors) as $code): $name = strtolower($code); ?>
                                    <div class="field">
                                        <label class="label" for="<?= $name ?>"><?= e($code) ?> · <?= e($factorLabels[$code]) ?></label>
                                        <select class="select" id="<?= $name ?>" name="<?= $name ?>" aria-describedby="<?= $name ?>-hint" <?= invalid_attrs($errors, $name) ?>>
                                            <?php for ($i = 0; $i <= 5; $i++): ?>
                                                <option value="<?= $i ?>" <?= ($form[$name] ?? '3') === (string) $i ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        <p class="hint" id="<?= $name ?>-hint"><?= e($factorHints[$code]) ?></p>
                                        <?= field_error($errors, $name) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>

            <div class="stack" data-show-for="size=fp" <?= $method !== 'fp' ? 'hidden' : '' ?>>
                <p class="small muted"><?= e(__('IFPUG function points (ISO/IEC 20926). Enter the unadjusted total, or the counts by function type and complexity.')) ?></p>
                <?= help_function_points() ?>
                <?= $numField('fp_unadjusted', __('Unadjusted function points (total)'), __('If you have a total, the counts below are ignored.')) ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(__('Function points (FP)')) ?>">
                    <table class="table">
                        <caption class="sr-only"><?= e(__('Function counts by type and complexity')) ?></caption>
                        <thead><tr><th scope="col"><?= e(__('Function type')) ?></th><th scope="col"><?= e(__('Low')) ?></th><th scope="col"><?= e(__('Average')) ?></th><th scope="col"><?= e(__('High')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ([
                            'ilf' => [__('Internal logical files (ILF)'), __('Data it keeps, e.g. bookings')],
                            'eif' => [__('External interface files (EIF)'), __('Data it reads from elsewhere')],
                            'ei' => [__('External inputs (EI)'), __('Forms that change data')],
                            'eo' => [__('External outputs (EO)'), __('Reports with calculations')],
                            'eq' => [__('External inquiries (EQ)'), __('Simple searches and look-ups')],
                        ] as $fn => [$label, $rowHint]): ?>
                            <tr>
                                <th scope="row"><?= e($label) ?><span class="sv-row-hint"><?= e($rowHint) ?></span></th>
                                <?php foreach (EstimateForm::LEVELS_FP as $lvl): $name = "fp_{$fn}_{$lvl}"; ?>
                                    <td><input class="input" name="<?= $name ?>" inputmode="numeric" value="<?= $v($name) ?>" placeholder="0" aria-label="<?= e($label . ' · ' . __(ucfirst($lvl))) ?>" <?= invalid_attrs($errors, $name) ?>><?= field_error($errors, $name) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="stack" data-show-for="size=loc" <?= $method !== 'loc' ? 'hidden' : '' ?>>
                <p class="small muted"><?= e(__('Only for code that already exists, e.g. to value a finished system. Count with scc, without comments and blank lines.')) ?></p>
                <?= $help($p(__('Lines of code are the lines a programmer wrote. scc is a free tool that counts them: run "scc" in the project folder and use the "Code" total, which already leaves out comments and blank lines.'),
                    __('KLOC means thousands of lines: 12,500 lines is 12.5 KLOC. Count only the system\'s own code, not libraries downloaded from elsewhere.'))) ?>
                <?= $numField('kloc', __('Thousands of lines of code (KLOC)'), __('e.g. 12.5 for 12,500 lines'), '12.5') ?>
            </div>

            <details class="accordion" <?= $ownUsed ? 'open' : '' ?>>
                <summary><?= e(__('Use the real hours of your own past projects (optional)')) ?></summary>
                <div class="accordion-body stack">
                    <p class="small muted"><?= e(__('The best guide to your next project is your last one. Add finished projects with their size and actual hours, and the tool uses your own pace instead of the general one.')) ?></p>
                    <?= $help($p(
                        __('Size must be measured the same way as above: use case points if you chose use cases, function points for FP, or thousands of lines for LOC. To get it, make an estimate for the finished project first; its report shows the size at the top.'),
                        __('Count the hours of everyone, for the whole project. Example: 2 people, 20 hours a week each, for 10 weeks is 400 hours. If the size was 40 use case points, your pace is 10 hours per point, against about 20 in the general model.'),
                        __('One project is only one example, so the range stays wide. It gets a little narrower with each project you add.'),
                        __('If a past project was built with AI, its hours already include the AI effect. Then leave the "How much faster" question in step 1 empty.'),
                    )) ?>
                    <div class="stack" style="gap: 8px" data-rows="own">
                        <?php foreach (array_keys($ownCol('size') ?: ['']) as $i): ?><?= $ownRow($ownCol('name')[$i] ?? '', $ownCol('size')[$i] ?? '', $ownCol('hours')[$i] ?? '', $ownCol('category')[$i] ?? 'traditional') ?><?php endforeach; ?>
                    </div>
                    <template data-row-template="own"><?= $ownRow() ?></template>
                    <div><button class="btn btn-outline btn-sm" type="button" data-add-row="own"><?= icon('plus') ?> <?= e(__('Add a past project')) ?></button></div>
                    <?= field_error($errors, 'own_projects') ?>
                </div>
            </details>
        </div>
    </section>

    <!-- 3. Cost -->
    <section class="card" aria-labelledby="step-3">
        <div class="card-header"><h2 class="card-title" id="step-3">3. <?= e(__('Cost')) ?></h2></div>
        <div class="card-body stack">
            <p class="small muted"><?= e(__('Cost is what it costs you, the builder, to make the system. The price to the client comes later.')) ?></p>
            <?= $help(
                $p(__('The hourly rate is what one hour of work costs the builder, not what you charge.'),
                   __('From a monthly salary: divide by about 160 working hours. RM 4,000 a month is about RM 25 an hour. Freelancers can use their usual hourly charge.'),
                   __('A low and a high rate give a range, e.g. a junior and a senior developer. Overhead covers costs that are not salary: office, computers, software licences and management time.'),
                   __('AI tools: the monthly subscription for coding assistants used on this project, and any pay-per-use (API or token) charges. Leave them empty if no AI tools are used.'))
            ) ?>
            <div class="grid grid-2" style="gap: 16px">
                <?= $numField('rate_low', __('Hourly rate, low (RM) *'), __('Salary plus overhead per hour, or a freelance rate.'), '40') ?>
                <?= $numField('rate_high', __('Hourly rate, high (RM)'), __('Leave empty if you have one rate.'), '70') ?>
            </div>
            <?= $numField('overhead_pct', __('Overhead (%)'), __('Office, tools, management. Leave empty if the rate already includes it.'), '30') ?>
            <h3 class="strong"><?= e(__('AI tools (optional)')) ?></h3>
            <div class="grid grid-3" style="gap: 16px">
                <?= $numField('ai_monthly', __('Subscription per month (RM)'), __('All AI tool subscriptions used, added together.'), '90') ?>
                <?= $numField('ai_months', __('Number of months'), __('How long the subscriptions are used for this project.'), '4') ?>
                <?= $numField('ai_tokens', __('Token or API cost (RM)'), __('Pay-per-use AI charges. Leave empty if none.'), '0') ?>
            </div>
            <details class="accordion" <?= $extrasUsed ? 'open' : '' ?>>
                <summary><?= e(__('Costs besides development (optional)')) ?></summary>
                <div class="accordion-body stack">
                    <p class="small muted"><?= e(__('Work around the code that is easy to forget. Each amount is added to the cost as it is, without overhead.')) ?></p>
                    <p class="small muted"><?= e(__('Do not count twice: the hours above may already cover some testing and documentation. Only enter work you are sure is extra. Yearly maintenance goes in step 5.')) ?></p>
                    <div class="grid grid-3" style="gap: 16px">
                        <?php foreach (extra_labels() as $key => [$label, $hint]): ?><?= $numField("extra_$key", $label, $hint, '0') ?><?php endforeach; ?>
                    </div>
                </div>
            </details>
        </div>
    </section>

    <!-- 4. Value -->
    <section class="card" aria-labelledby="step-4">
        <div class="card-header"><h2 class="card-title" id="step-4">4. <?= e(__('Value to the client')) ?></h2></div>
        <div class="card-body stack">
            <fieldset class="field fieldset">
                <legend class="label"><?= e(__('What does the client gain each year?')) ?></legend>
                <p class="hint"><?= e(__('Value is what the system is worth to the client: the time or money it saves or earns. It sets the ceiling of a fair price.')) ?></p>
                <div class="row" style="gap: 20px; flex-wrap: wrap">
                    <label class="check"><input type="radio" name="benefit_type" value="none" <?= $checked('benefit_type', 'none', 'none') ?> data-toggle-group="benefit"> <?= e(__('Skip (price from cost only)')) ?></label>
                    <label class="check"><input type="radio" name="benefit_type" value="time_saving" <?= $checked('benefit_type', 'time_saving', 'none') ?> data-toggle-group="benefit"> <?= e(__('Time saved')) ?></label>
                    <label class="check"><input type="radio" name="benefit_type" value="money" <?= $checked('benefit_type', 'money', 'none') ?> data-toggle-group="benefit"> <?= e(__('Money (revenue or savings)')) ?></label>
                </div>
            </fieldset>
            <div class="stack" data-show-for="benefit=time_saving" <?= ($form['benefit_type'] ?? 'none') !== 'time_saving' ? 'hidden' : '' ?>>
                <?= $help($p(__('Work it out from the people who save time. Example: 10 staff each save 30 minutes a day, on about 240 working days: 10 × 0.5 × 240 = 1,200 hours a year.'),
                    __('Give a low and a high guess if you are not sure. The value of one hour is roughly the hourly pay of those staff: RM 3,000 a month is about RM 19 an hour.'))) ?>
                <div class="grid grid-3" style="gap: 16px">
                    <?= $numField('hours_low', __('Hours saved per year, low'), '', '2000') ?>
                    <?= $numField('hours_high', __('Hours saved per year, high'), '', '4000') ?>
                    <?= $numField('benefit_rate', __('Value of one hour to the client (RM)'), __('Roughly the hourly pay of the staff who save time.'), '35') ?>
                </div>
                <?= $numField('cash_pct', __('How much of this saving becomes real cash? (%) · optional'), __('Leave empty to count all of it.'), '100') ?>
                <?= $help($p(
                    __('Saved time is only money when the client spends less or earns more because of it: less overtime, a post that need not be filled, or more customers served.'),
                    __('If staff simply have time for other work, that is still a benefit, but few clients will pay for it. Example: 1,000 hours saved, of which 300 were paid overtime, is 30%.'),
                    __('The report shows the whole value, but only the cash part sets the ceiling and the suggested price.'),
                ), __('Why does this matter?')) ?>
            </div>
            <div class="grid grid-2" style="gap: 16px" data-show-for="benefit=money" <?= ($form['benefit_type'] ?? 'none') !== 'money' ? 'hidden' : '' ?>>
                <?= $numField('money_low', __('RM per year, low'), __('Extra sales, or costs the client no longer pays, e.g. printing or overtime.'), '50000') ?>
                <?= $numField('money_high', __('RM per year, high'), __('A cautious high guess.'), '80000') ?>
            </div>
            <div class="grid grid-2" style="gap: 16px" data-show-for="benefit=time_saving,money" <?= ($form['benefit_type'] ?? 'none') === 'none' ? 'hidden' : '' ?>>
                <?= $numField('value_years', __('Years of benefit'), __('How long the system stays useful before it needs replacing. Default 3.'), '3') ?>
                <?= $numField('discount_pct', __('Discount rate (%)'), __('Money in later years is worth less than money today. Default 8%; keep it if unsure.'), '8') ?>
            </div>
        </div>
    </section>

    <!-- 5. Price -->
    <section class="card" aria-labelledby="step-5">
        <div class="card-header"><h2 class="card-title" id="step-5">5. <?= e(__('Price')) ?></h2></div>
        <div class="card-body stack">
            <p class="small muted"><?= e(__('A fair price sits between two lines: the floor (your cost plus a margin) and the ceiling (the whole value to the client). The suggested price is a share of that value, never below the floor.')) ?></p>
            <?= $help(
                $p(__('Margin is the profit you add on top of cost. Cost RM 10,000 with a 20% margin gives a floor of RM 12,000.'),
                   __('Share of value: the client should keep most of what the system gains them, or buying it is not worth it. If the system gains the client RM 100,000 over its life, a 10–30% share is a price of RM 10,000 to RM 30,000. These defaults are a starting point, not a rule.'),
                   __('If the floor is above the ceiling, the system costs more to build than it is worth to this client. The report says so.'))
            ) ?>
            <div class="grid grid-3" style="gap: 16px">
                <?= $numField('margin_pct', __('Margin over cost (%)'), __('Profit added on top of cost. Default 20%.'), '20') ?>
                <?= $numField('capture_low_pct', __('Share of value as price, low (%)'), __('Default 10%.'), '10') ?>
                <?= $numField('capture_high_pct', __('Share of value as price, high (%)'), __('Default 30%.'), '30') ?>
            </div>
            <?= $numField('maintenance_pct', __('Yearly maintenance fee (% of the price) · optional'), __('Shown separately in the report, never added to the price. There is no default, because we have no verified figure for it.')) ?>
            <details class="accordion" <?= array_filter(array_map(fn ($k) => $form["scope_$k"] ?? '', Scope::ITEMS)) || ($form['warranty_months'] ?? '') !== '' || ($form['scope_notes'] ?? '') !== '' ? 'open' : '' ?>>
                <summary><?= e(__('What the price covers (recommended for a quote)')) ?></summary>
                <div class="accordion-body stack">
                    <p class="small muted"><?= e(__('Say clearly what is included and what is not. It is printed on the report and protects you from extra work nobody agreed to pay for. It does not change the numbers.')) ?></p>
                    <div class="grid grid-2" style="gap: 12px 16px">
                        <?php foreach (scope_labels() as $key => $label): $name = "scope_$key"; ?>
                            <div class="field">
                                <label class="label" for="<?= $name ?>"><?= e($label) ?></label>
                                <select class="select" id="<?= $name ?>" name="<?= $name ?>" <?= invalid_attrs($errors, $name) ?>>
                                    <?php foreach (['' => __('Not stated'), 'included' => __('Included'), 'excluded' => __('Not included')] as $val => $text): ?>
                                        <option value="<?= $val ?>" <?= ($form[$name] ?? '') === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= field_error($errors, $name) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?= $numField('warranty_months', __('Warranty: months of free bug fixing'), __('Bugs only, not new features. Enter 0 for none.')) ?>
                    <div class="field">
                        <label class="label" for="scope_notes"><?= e(__('Other limits')) ?></label>
                        <textarea class="textarea" id="scope_notes" name="scope_notes" maxlength="<?= Scope::MAX_NOTES ?>" placeholder="<?= e(__('e.g. Two rounds of design changes. New features are quoted separately.')) ?>"><?= $v('scope_notes') ?></textarea>
                    </div>
                </div>
            </details>
            <div class="field" style="max-width: 280px">
                <label class="label" for="confidence_pct"><?= e(__('Range shown in the report')) ?></label>
                <select class="select" id="confidence_pct" name="confidence_pct" aria-describedby="confidence_pct-hint">
                    <?php foreach (['80' => __('80% (default)'), '90' => '90%', '95' => '95%'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($form['confidence_pct'] ?? '80') === (string) $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint" id="confidence_pct-hint"><?= e(__('An 80% range means the real figure should fall inside it about 8 times out of 10. A higher percentage gives a wider range.')) ?></p>
            </div>
        </div>
        <div class="card-footer">
            <a class="btn btn-ghost" href="index.php"><?= e(__('Cancel')) ?></a>
            <button class="btn btn-primary" type="submit"><?= icon('chart') ?> <?= e(__('See the estimate')) ?></button>
        </div>
    </section>
</form>

<dialog class="dialog" id="import" aria-labelledby="import-title">
    <form class="dialog-body" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="_action" value="import">
        <h2 class="dialog-title" id="import-title"><?= e(__('Open a saved file')) ?></h2>
        <p class="dialog-text"><?= e(__('Choose an estimate file (.json) downloaded from a report or made for the command-line tool.')) ?></p>
        <div class="field">
            <label class="label" for="file"><?= e(__('Estimate file')) ?></label>
            <input class="input" id="file" name="file" type="file" accept=".json,application/json">
        </div>
        <div class="dialog-actions">
            <button class="btn btn-outline" type="button" data-dialog-close><?= e(__('Cancel')) ?></button>
            <button class="btn btn-primary" type="submit"><?= e(__('Open')) ?></button>
        </div>
    </form>
</dialog>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
