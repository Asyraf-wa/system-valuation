<?php
require __DIR__ . '/includes/helpers.php';

$title = __('Methods');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
require __DIR__ . '/includes/layout-start.php';

$refs = REPO_URL . '/blob/main/docs/REFERENCES.md';
$sections = [
    [__('Size'), [
        __('Use Case Points (UCP), Karner (1993): actors and use cases are weighted by complexity, then adjusted by 13 technical and 8 team factors. The weights were checked against all 71 projects of the Silhavy dataset.'),
        __('Function points, IFPUG (ISO/IEC 20926): files, inputs, outputs and inquiries weighted by complexity.'),
        __('Lines of code: thousands of lines, counted with a tool such as scc. Only for code that already exists.'),
    ]],
    [__('Effort'), [
        __('A log-linear model: ln(hours) = a + b × ln(size), fitted on public datasets (PROMISE). The spread of its errors gives the range around the median.'),
        __('AI-assisted and AI-generated builds use the same median effort but a wider range, because the evidence on AI productivity is mixed.'),
    ]],
    [__('Cost'), [
        __('Effort × hourly rate × (1 + overhead), plus AI tool costs. A seeded Monte Carlo simulation combines the effort range and the rate range; the seed is shown in the report so results can be repeated.'),
    ]],
    [__('Value'), [
        __('Yearly benefit to the client (time saved × value of an hour, or money), over a number of years, discounted to today (net present value).'),
    ]],
    [__('Price'), [
        __('Floor: median cost plus margin. Ceiling: the value to the client. Suggested zone: a share of the value, never below the floor. Without a value, the price comes from cost only.'),
    ]],
    [__('Accuracy'), [
        __('Each model reports its accuracy from leave-one-out cross-validation: MMRE, MdMRE, Pred(25) and SA (improvement over random guessing), plus how often the actual effort fell inside the range.'),
    ]],
];
?>

<?= page_header($title, __('The formulas behind every estimate, and where they come from.')) ?>

<?php foreach ($sections as [$heading, $paras]): ?>
    <section class="card">
        <div class="card-header"><h2 class="card-title"><?= e($heading) ?></h2></div>
        <div class="card-body sv-prose"><?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div>
    </section>
<?php endforeach; ?>

<section class="card card-body sv-cta">
    <p class="muted"><?= e(__('Every source is verified and marked in the project reference list.')) ?></p>
    <a class="btn btn-outline" href="<?= e($refs) ?>"><?= icon('file-text') ?> <?= e(__('Reference list')) ?></a>
</section>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
