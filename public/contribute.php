<?php
/*
  Contribute a finished project (PRD F15). Fields follow data/local/DICTIONARY.md through
  ContributionSchema; no name, email or organisation is asked. Each contribution is saved as a
  JSON file in CONTRIBUTIONS_DIR (outside the web root, not in git) for anonymisation later.
*/
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/labels.php';

use SystemValuation\Contribution\ContributionSchema;
use SystemValuation\Contribution\ContributionValidator;

$errors = [];
$form = [];
$reference = $_SESSION['contribution_reference'] ?? null;
unset($_SESSION['contribution_reference']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['website'] ?? '') !== '') {
        // Honeypot filled: almost certainly a bot. Pretend success, save nothing.
        $_SESSION['contribution_reference'] = 'C-' . date('Ymd') . '-00000000';
        redirect('contribute.php');
    }
    $form = $_POST;
    $result = ContributionValidator::validate($_POST, (int) date('Y'));
    foreach ($result['errors'] as $field => $err) {
        $errors[$field] = error_text($err['code'], $err['params'] ?? []);
    }
    if (!$errors && !contribution_slot()) {
        flash(__('Too many contributions from this connection. Please try again in an hour.'), 'error');
    } elseif (!$errors) {
        $_SESSION['contribution_reference'] = save_contribution($result, ($_POST['attach_estimate'] ?? '') === '1' ? current_input() : null);
        redirect('contribute.php');
    } else {
        flash(__('Please fix the highlighted fields.'), 'error');
    }
} elseif (isset($_GET['from_estimate']) && ($in = current_input())) {
    // Start the size fields from the last estimate (the contributor corrects them to the real figures).
    $size = $in['size'] ?? [];
    if (($size['method'] ?? '') === 'ucp') {
        foreach (['simple', 'average', 'complex'] as $lvl) {
            $form["actors_$lvl"] = (string) ($size['ucp']['actors'][$lvl] ?? '');
            $form["usecases_$lvl"] = (string) ($size['ucp']['use_cases'][$lvl] ?? '');
        }
    } elseif (($size['method'] ?? '') === 'loc' && isset($size['loc']['kloc'])) {
        $form['kloc'] = (string) $size['loc']['kloc'];
    } elseif (($size['method'] ?? '') === 'fp' && isset($size['fp']['unadjusted'])) {
        $form['fp_unadjusted'] = (string) $size['fp']['unadjusted'];
    }
}

$value = fn (string $k) => e(is_string($form[$k] ?? null) ? $form[$k] : '');

/** One field of the schema as a form control. */
$control = function (string $name, array $spec) use ($form, $value, $errors): string {
    [$label, $hint] = contribution_field($name);
    $req = !empty($spec['required']) ? ' <span class="required" aria-hidden="true">*</span>' : '';
    $hintHtml = $hint !== '' ? '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>' : '';
    $describedBy = $hint !== '' && !isset($errors[$name]) ? ' aria-describedby="' . e($name) . '-hint"' : '';
    $required = !empty($spec['required']) ? ' required' : '';

    if ($spec['type'] === 'multi') {
        $chosen = is_array($form[$name] ?? null) ? $form[$name] : [];
        $html = '<fieldset class="field fieldset"><legend class="label">' . e($label) . $req . '</legend>' . $hintHtml . '<div class="row" style="gap: 8px 20px; flex-wrap: wrap">';
        foreach ($spec['options'] as $opt) {
            $html .= '<label class="check"><input type="checkbox" name="' . e($name) . '[]" value="' . e($opt) . '"' . (in_array($opt, $chosen, true) ? ' checked' : '') . '> ' . e(contribution_option($name, $opt)) . '</label>';
        }
        return $html . '</div>' . field_error($errors, $name) . '</fieldset>';
    }
    $html = '<div class="field"><label class="label" for="' . e($name) . '">' . e($label) . $req . '</label>';
    if ($spec['type'] === 'enum') {
        $html .= '<select class="select" id="' . e($name) . '" name="' . e($name) . '"' . $describedBy . $required . ' ' . invalid_attrs($errors, $name) . '><option value="">' . e(__('Choose…')) . '</option>';
        foreach ($spec['options'] as $opt) {
            $html .= '<option value="' . e($opt) . '"' . (($form[$name] ?? '') === $opt ? ' selected' : '') . '>' . e(contribution_option($name, $opt)) . '</option>';
        }
        $html .= '</select>';
    } elseif ($spec['type'] === 'text' && ($spec['max'] ?? 0) > 500) {
        $html .= '<textarea class="textarea" id="' . e($name) . '" name="' . e($name) . '" maxlength="' . (int) $spec['max'] . '"' . $describedBy . ' ' . invalid_attrs($errors, $name) . '>' . $value($name) . '</textarea>';
    } else {
        $mode = $spec['type'] === 'text' ? '' : ' inputmode="' . (in_array($spec['type'], ['int', 'year'], true) ? 'numeric' : 'decimal') . '"';
        $html .= '<input class="input" id="' . e($name) . '" name="' . e($name) . '" value="' . $value($name) . '"' . $mode . $describedBy . $required . ' ' . invalid_attrs($errors, $name) . '>';
    }
    return $html . $hintHtml . field_error($errors, $name) . '</div>';
};

$title = __('Contribute a project');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
require __DIR__ . '/includes/layout-start.php';

if ($reference): ?>
    <?= page_header(__('Thank you')) ?>
    <section class="card card-body stack">
        <div class="row"><?= icon('check-circle', 'icon text-success') ?><p class="strong"><?= e(__('Your project has been received.')) ?></p></div>
        <p><?= e(__('Keep this reference. We do not ask for your name or email, so it is the only way to ask for your data to be corrected or withdrawn:')) ?></p>
        <p><code style="font-size: 1.1rem"><?= e($reference) ?></code></p>
        <p class="small muted"><?= e(__('To withdraw, open an issue on the project page with only this reference, or contact the maintainer.')) ?></p>
        <div class="page-actions"><a class="btn btn-outline" href="contribute.php"><?= icon('plus') ?> <?= e(__('Contribute another project')) ?></a><a class="btn btn-primary" href="index.php"><?= e(__('Back to home')) ?></a></div>
    </section>
<?php require __DIR__ . '/includes/layout-end.php'; return; endif; ?>

<?= page_header($title, __('Share the real figures of a finished software project. About 15 minutes. Only the starred fields are required. Not sure about a term? Open "What does this mean?" in the section.'),
    current_input() ? '<a class="btn btn-outline" href="contribute.php?from_estimate=1">' . icon('download') . ' ' . e(__('Fill size from my estimate')) . '</a>' : '') ?>

<section class="card" aria-labelledby="info-title">
    <div class="card-header"><h2 class="card-title" id="info-title"><?= e(__('Before you start')) ?></h2></div>
    <div class="card-body sv-prose">
        <p><?= e(__('Costra is a personal open-source project, not an official study of a university or company. Your data helps calibrate the estimates with real Malaysian projects.')) ?></p>
        <ul>
            <li><?= e(__('We do not ask for your name, email, company, client or project name.')) ?></li>
            <li><?= e(__('Answers are kept privately by the maintainer. Before anything is published, money and effort are rounded and rare combinations are merged so a project cannot be recognised.')) ?></li>
            <li><?= e(__('Only share what you are allowed to share. If the project is under a non-disclosure agreement, ask first or leave it out.')) ?></li>
            <li><?= e(__('Taking part is voluntary. For students: it has nothing to do with marks or any course.')) ?></li>
        </ul>
        <p><a href="privacy.php"><?= e(__('Read the full information sheet')) ?></a></p>
    </div>
</section>

<form class="stack" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="sv-hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>

    <?php if (isset($errors['size'])): ?>
        <div class="alert alert-danger" role="alert"><?= icon('x-circle') ?><div><p class="alert-title"><?= e(__('Size is missing')) ?></p><p><?= e(__('Fill in at least one size measure: use cases, function points or one of the other measures.')) ?></p></div></div>
    <?php endif; ?>

    <?php foreach (contribution_sections() as $section => $heading): $fields = array_filter(ContributionSchema::FIELDS, fn ($s) => $s['section'] === $section); ?>
        <section class="card" aria-labelledby="sec-<?= e($section) ?>">
            <div class="card-header"><h2 class="card-title" id="sec-<?= e($section) ?>"><?= e($heading) ?></h2>
                <?php if (str_starts_with($section, 'size_')): ?><span class="small muted"><?= e(__('Fill in any one size group')) ?></span><?php endif; ?></div>
            <div class="card-body stack">
                <?php [$intro, $helpHtml] = contribution_section_help($section); ?>
                <?php if ($intro !== ''): ?><p class="small muted"><?= e($intro) ?></p><?php endif; ?>
                <?= $helpHtml ?>
                <div class="grid grid-2" style="gap: 16px">
                    <?php foreach ($fields as $name => $spec): ?>
                        <?php if ($spec['type'] === 'multi' || ($spec['type'] === 'text' && ($spec['max'] ?? 0) > 500)): ?>
                            <div style="grid-column: 1 / -1"><?= $control($name, $spec) ?></div>
                        <?php else: ?>
                            <?= $control($name, $spec) ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="card" aria-labelledby="consent-title">
        <div class="card-header"><h2 class="card-title" id="consent-title"><?= e(__('Consent')) ?></h2></div>
        <div class="card-body stack">
            <?php foreach ([
                'consent_read' => __('I have read the information above.'),
                'consent_voluntary' => __('I understand that taking part is voluntary and that I can withdraw before the dataset is published, without giving a reason.'),
                'consent_right_to_share' => __('I confirm that I am allowed to share the project information I give.'),
                'consent_use' => __('I agree that my answers are used for this project, including published summaries.'),
                'consent_open_publish' => __('Optional: I agree that my answers, after anonymisation, are published as an open dataset under the CC BY 4.0 licence.'),
            ] as $key => $text): ?>
                <div>
                    <label class="check"><input type="checkbox" name="<?= $key ?>" value="yes" <?= ($form[$key] ?? '') === 'yes' ? 'checked' : '' ?> <?= invalid_attrs($errors, $key) ?>> <?= e($text) ?><?= ContributionSchema::CONSENT[$key] ? ' <span class="required" aria-hidden="true">*</span>' : '' ?></label>
                    <?= field_error($errors, $key) ?>
                </div>
            <?php endforeach; ?>
            <?php if (current_input()): ?>
                <label class="check"><input type="checkbox" name="attach_estimate" value="1" <?= ($form['attach_estimate'] ?? '') === '1' ? 'checked' : '' ?>> <?= e(__('Optional: also send my last estimate from this tool, so its accuracy can be checked.')) ?></label>
            <?php endif; ?>
        </div>
        <div class="card-footer">
            <a class="btn btn-ghost" href="index.php"><?= e(__('Cancel')) ?></a>
            <button class="btn btn-primary" type="submit"><?= icon('upload') ?> <?= e(__('Send project')) ?></button>
        </div>
    </section>
</form>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
