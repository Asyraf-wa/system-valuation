<?php
/*
  New estimate: one form in five steps (project, size, cost, value, price).
  POST validates with EstimateForm, runs the engine, keeps the input in the session
  and redirects to report.php (Post/Redirect/Get). Also imports an input JSON file.
*/
require __DIR__ . '/includes/helpers.php';

use SystemValuation\Input\EstimateForm;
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
        $form = array_map(fn ($v) => is_string($v) ? $v : '', $_POST);
        $result = EstimateForm::toInput($form);
        $errors = array_map(fn ($code) => error_text($code), $result['errors']);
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

/** A labelled number input. */
$numField = function (string $name, string $label, string $hint = '', string $placeholder = '', string $suffix = '') use ($v, $errors): string {
    $hintId = $hint !== '' ? ' aria-describedby="' . e($name) . '-hint"' : '';
    return '<div class="field"><label class="label" for="' . e($name) . '">' . e($label) . '</label>'
        . '<input class="input" id="' . e($name) . '" name="' . e($name) . '" inputmode="decimal" value="' . $v($name) . '" placeholder="' . e($placeholder) . '"'
        . ($hint !== '' && !isset($errors[$name]) ? $hintId : '') . ' ' . invalid_attrs($errors, $name) . '>'
        . ($hint !== '' ? '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>' : '')
        . field_error($errors, $name) . '</div>';
};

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

<?= page_header($title, __('Fill in what you know. Every default the tool uses is listed in the report.'),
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
                    <label class="check"><input type="radio" name="build_category" value="traditional" <?= $checked('build_category', 'traditional') ?>> <span><span class="strong"><?= e(__('Traditional')) ?></span> · <span class="muted"><?= e(__('people write almost all the code (AI 10% or less)')) ?></span></span></label>
                    <label class="check"><input type="radio" name="build_category" value="ai_assisted" <?= $checked('build_category', 'ai_assisted') ?>> <span><span class="strong"><?= e(__('AI-assisted')) ?></span> · <span class="muted"><?= e(__('AI writes part of the code, people lead (about 11–50%)')) ?></span></span></label>
                    <label class="check"><input type="radio" name="build_category" value="ai_generated" <?= $checked('build_category', 'ai_generated') ?>> <span><span class="strong"><?= e(__('AI-generated')) ?></span> · <span class="muted"><?= e(__('AI writes most of the code, people review (over 50%)')) ?></span></span></label>
                </div>
                <?= field_error($errors, 'build_category') ?>
            </fieldset>
        </div>
    </section>

    <!-- 2. Size -->
    <section class="card" aria-labelledby="step-2">
        <div class="card-header"><h2 class="card-title" id="step-2">2. <?= e(__('Size')) ?></h2></div>
        <div class="card-body stack">
            <fieldset class="field fieldset">
                <legend class="label"><?= e(__('How do you want to measure size?')) ?></legend>
                <div class="row" style="gap: 20px; flex-wrap: wrap">
                    <label class="check"><input type="radio" name="size_method" value="ucp" <?= $checked('size_method', 'ucp', 'ucp') ?> data-toggle-group="size"> <?= e(__('Use cases (UCP)')) ?></label>
                    <label class="check"><input type="radio" name="size_method" value="fp" <?= $checked('size_method', 'fp', 'ucp') ?> data-toggle-group="size"> <?= e(__('Function points (FP)')) ?></label>
                    <label class="check"><input type="radio" name="size_method" value="loc" <?= $checked('size_method', 'loc', 'ucp') ?> data-toggle-group="size"> <?= e(__('Lines of code (existing code)')) ?></label>
                </div>
                <?= field_error($errors, 'size_method') ?>
            </fieldset>

            <div class="stack" data-show-for="size=ucp" <?= $method !== 'ucp' ? 'hidden' : '' ?>>
                <p class="small muted"><?= e(__('Count the actors (who or what uses the system) and the use cases (what they do with it). Method: Karner (1993).')) ?></p>
                <h3 class="strong"><?= e(__('Actors')) ?></h3>
                <div class="grid grid-3" style="gap: 16px">
                    <?= $numField('actors_simple', __('Simple'), __('Another system through an API'), '0') ?>
                    <?= $numField('actors_average', __('Average'), __('Another system through a protocol, or a person through a text interface'), '0') ?>
                    <?= $numField('actors_complex', __('Complex'), __('A person through a graphical interface'), '0') ?>
                </div>
                <h3 class="strong"><?= e(__('Use cases')) ?></h3>
                <div class="grid grid-3" style="gap: 16px">
                    <?= $numField('usecases_simple', __('Simple'), __('3 steps or fewer'), '0') ?>
                    <?= $numField('usecases_average', __('Average'), __('4 to 7 steps'), '0') ?>
                    <?= $numField('usecases_complex', __('Complex'), __('More than 7 steps'), '0') ?>
                </div>
                <details class="accordion" <?= ($form['rate_factors'] ?? '') === '1' ? 'open' : '' ?>>
                    <summary><?= e(__('Technical and team factors (optional)')) ?></summary>
                    <div class="accordion-body stack">
                        <label class="check"><input type="checkbox" name="rate_factors" value="1" <?= ($form['rate_factors'] ?? '') === '1' ? 'checked' : '' ?>> <?= e(__('Use my ratings below (otherwise every factor counts as 3, average)')) ?></label>
                        <p class="small muted"><?= e(__('Rate each factor from 0 (no influence) to 5 (strong influence).')) ?></p>
                        <?php foreach (['T' => [UseCasePoints::TECHNICAL_FACTORS, __('Technical factors')], 'E' => [UseCasePoints::ENVIRONMENTAL_FACTORS, __('Team and environment factors')]] as [$factors, $heading]): ?>
                            <h3 class="strong"><?= e($heading) ?></h3>
                            <div class="grid grid-2" style="gap: 12px 16px">
                                <?php foreach (array_keys($factors) as $code): $name = strtolower($code); ?>
                                    <div class="field">
                                        <label class="label" for="<?= $name ?>"><?= e($code) ?> · <?= e($factorLabels[$code]) ?></label>
                                        <select class="select" id="<?= $name ?>" name="<?= $name ?>" <?= invalid_attrs($errors, $name) ?>>
                                            <?php for ($i = 0; $i <= 5; $i++): ?>
                                                <option value="<?= $i ?>" <?= ($form[$name] ?? '3') === (string) $i ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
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
                <?= $numField('fp_unadjusted', __('Unadjusted function points (total)'), __('If you have a total, the counts below are ignored.')) ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(__('Function points (FP)')) ?>">
                    <table class="table">
                        <caption class="sr-only"><?= e(__('Function counts by type and complexity')) ?></caption>
                        <thead><tr><th scope="col"><?= e(__('Function type')) ?></th><th scope="col"><?= e(__('Low')) ?></th><th scope="col"><?= e(__('Average')) ?></th><th scope="col"><?= e(__('High')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach (['ilf' => __('Internal logical files (ILF)'), 'eif' => __('External interface files (EIF)'), 'ei' => __('External inputs (EI)'), 'eo' => __('External outputs (EO)'), 'eq' => __('External inquiries (EQ)')] as $fn => $label): ?>
                            <tr>
                                <th scope="row"><?= e($label) ?></th>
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
                <?= $numField('kloc', __('Thousands of lines of code (KLOC)'), __('e.g. 12.5 for 12,500 lines'), '12.5') ?>
            </div>
        </div>
    </section>

    <!-- 3. Cost -->
    <section class="card" aria-labelledby="step-3">
        <div class="card-header"><h2 class="card-title" id="step-3">3. <?= e(__('Cost')) ?></h2></div>
        <div class="card-body stack">
            <div class="grid grid-2" style="gap: 16px">
                <?= $numField('rate_low', __('Hourly rate, low (RM) *'), __('Salary plus overhead per hour, or a freelance rate.'), '40') ?>
                <?= $numField('rate_high', __('Hourly rate, high (RM)'), __('Leave empty if you have one rate.'), '70') ?>
            </div>
            <?= $numField('overhead_pct', __('Overhead (%)'), __('Office, tools, management. Leave empty if the rate already includes it.'), '30') ?>
            <h3 class="strong"><?= e(__('AI tools (optional)')) ?></h3>
            <div class="grid grid-3" style="gap: 16px">
                <?= $numField('ai_monthly', __('Subscription per month (RM)'), '', '90') ?>
                <?= $numField('ai_months', __('Number of months'), '', '4') ?>
                <?= $numField('ai_tokens', __('Token or API cost (RM)'), '', '0') ?>
            </div>
        </div>
    </section>

    <!-- 4. Value -->
    <section class="card" aria-labelledby="step-4">
        <div class="card-header"><h2 class="card-title" id="step-4">4. <?= e(__('Value to the client')) ?></h2></div>
        <div class="card-body stack">
            <fieldset class="field fieldset">
                <legend class="label"><?= e(__('What does the client gain each year?')) ?></legend>
                <div class="row" style="gap: 20px; flex-wrap: wrap">
                    <label class="check"><input type="radio" name="benefit_type" value="none" <?= $checked('benefit_type', 'none', 'none') ?> data-toggle-group="benefit"> <?= e(__('Skip (price from cost only)')) ?></label>
                    <label class="check"><input type="radio" name="benefit_type" value="time_saving" <?= $checked('benefit_type', 'time_saving', 'none') ?> data-toggle-group="benefit"> <?= e(__('Time saved')) ?></label>
                    <label class="check"><input type="radio" name="benefit_type" value="money" <?= $checked('benefit_type', 'money', 'none') ?> data-toggle-group="benefit"> <?= e(__('Money (revenue or savings)')) ?></label>
                </div>
            </fieldset>
            <div class="grid grid-3" style="gap: 16px" data-show-for="benefit=time_saving" <?= ($form['benefit_type'] ?? 'none') !== 'time_saving' ? 'hidden' : '' ?>>
                <?= $numField('hours_low', __('Hours saved per year, low'), '', '2000') ?>
                <?= $numField('hours_high', __('Hours saved per year, high'), '', '4000') ?>
                <?= $numField('benefit_rate', __('Value of one hour to the client (RM)'), '', '35') ?>
            </div>
            <div class="grid grid-2" style="gap: 16px" data-show-for="benefit=money" <?= ($form['benefit_type'] ?? 'none') !== 'money' ? 'hidden' : '' ?>>
                <?= $numField('money_low', __('RM per year, low'), '', '50000') ?>
                <?= $numField('money_high', __('RM per year, high'), '', '80000') ?>
            </div>
            <div class="grid grid-2" style="gap: 16px" data-show-for="benefit=time_saving,money" <?= ($form['benefit_type'] ?? 'none') === 'none' ? 'hidden' : '' ?>>
                <?= $numField('value_years', __('Years of benefit'), __('Default 3.'), '3') ?>
                <?= $numField('discount_pct', __('Discount rate (%)'), __('Default 8%.'), '8') ?>
            </div>
        </div>
    </section>

    <!-- 5. Price -->
    <section class="card" aria-labelledby="step-5">
        <div class="card-header"><h2 class="card-title" id="step-5">5. <?= e(__('Price')) ?></h2></div>
        <div class="card-body stack">
            <div class="grid grid-3" style="gap: 16px">
                <?= $numField('margin_pct', __('Margin over cost (%)'), __('Default 20%.'), '20') ?>
                <?= $numField('capture_low_pct', __('Share of value as price, low (%)'), __('Default 10%.'), '10') ?>
                <?= $numField('capture_high_pct', __('Share of value as price, high (%)'), __('Default 30%.'), '30') ?>
            </div>
            <div class="field" style="max-width: 280px">
                <label class="label" for="confidence_pct"><?= e(__('Range shown in the report')) ?></label>
                <select class="select" id="confidence_pct" name="confidence_pct">
                    <?php foreach (['80' => __('80% (default)'), '90' => '90%', '95' => '95%'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($form['confidence_pct'] ?? '80') === (string) $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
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
