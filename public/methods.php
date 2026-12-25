<?php
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/labels.php';

$title = __('Methods');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
require __DIR__ . '/includes/layout-start.php';

$refs = REPO_URL . '/blob/main/docs/REFERENCES.md';

// Worked example: the room booking example, run through the real engine so every number matches its report.
$ex = json_decode((string) file_get_contents(PROJECT_ROOT . '/examples/ucp-student-project.json'), true);
$o = valuator()->run($ex);
$t = array_column($o['trace'], null, 'step');
$rm = fn (float $v): string => 'RM ' . num($v);
$actors = $ex['size']['ucp']['actors'];
$cases = $ex['size']['ucp']['use_cases'];
$uaw = (float) $t['size.ucp.uaw']['result'];
$uucw = (float) $t['size.ucp.uucw']['result'];
$tcf = (float) $t['size.ucp.tcf']['result'];
$ecf = (float) $t['size.ucp.ecf']['result'];
$ucp = (float) $t['size.ucp.total']['result'];
$hoursPerUcp = exp($t['effort.model']['inputs']['a']);
$hours = $o['effort_hours'];
$rate = $ex['cost']['rate_myr_hour'];
$rateMid = ($rate['low'] + $rate['high']) / 2;
$overhead = $ex['cost']['overhead'];
$ai = $o['cost_myr']['ai_myr'];
$simple = $hours['median'] * $rateMid * (1 + $overhead) + $ai;
$benefit = $ex['value']['benefits'][0];
$yearly = $t['value.yearly']['result'];
$years = $ex['value']['years'];
$capture = $ex['pricing']['value_capture'];
$price = $o['price_myr'];
$pct = (int) round($o['confidence'] * 100);
$steps = [
    [__('Size'), [
        __('Actors: :simple simple (the e-mail service, weight 1) and :complex complex (people using screens, weight 3): :simple × 1 + :complex × 3 = :uaw.', ['simple' => $actors['simple'], 'complex' => $actors['complex'], 'uaw' => num($uaw)]),
        __('Use cases: :simple simple (weight 5) and :average average (weight 10): :simple × 5 + :average × 10 = :uucw.', ['simple' => $cases['simple'], 'average' => $cases['average'], 'uucw' => num($uucw)]),
        __('The system and team ratings adjust this a little: (:uaw + :uucw) × :tcf × :ecf = :ucp use case points.', ['uaw' => num($uaw), 'uucw' => num($uucw), 'tcf' => num($tcf, 3), 'ecf' => num($ecf, 2), 'ucp' => num($ucp, 1)]),
    ]],
    [__('Effort'), [
        __('Each use case point takes about :per person-hours (Karner, 1993): :ucp × :per = about :hours hours, or :months months for one person working full-time.', ['per' => num($hoursPerUcp), 'ucp' => num($ucp, 1), 'hours' => num($hours['median']), 'months' => num($hours['median'] / 160, 1)]),
        __('Real projects vary a lot, so the report also gives a range: :pct% of similar projects would need between :low and :high hours.', ['pct' => $pct, 'low' => num($hours['low']), 'high' => num($hours['high'])]),
    ]],
    [__('Cost'), [
        __('Hours × hourly rate × (1 + overhead), plus AI tools. With the middle of the RM :rlow–:rhigh rate: :hours × RM :rate × :oh + :ai = about :simple.', ['rlow' => num($rate['low']), 'rhigh' => num($rate['high']), 'hours' => num($hours['median']), 'rate' => num($rateMid), 'oh' => num(1 + $overhead, 2), 'ai' => $rm($ai), 'simple' => $rm(round($simple, -2))]),
        __('The report runs this calculation :n times with different hours and rates from their ranges, and takes the middle: :median, with a range of :low to :high.', ['n' => num($t['cost.simulation']['inputs']['iterations']), 'median' => $rm($o['cost_myr']['median']), 'low' => $rm($o['cost_myr']['low']), 'high' => $rm($o['cost_myr']['high'])]),
    ]],
    [__('Value'), [
        __('Staff save :hlow to :hhigh hours a year, at RM :rate an hour: :ylow to :yhigh a year.', ['hlow' => num($benefit['hours_per_year']['low']), 'hhigh' => num($benefit['hours_per_year']['high']), 'rate' => num($benefit['rate_myr_hour']), 'ylow' => $rm($yearly['low']), 'yhigh' => $rm($yearly['high'])]),
        __('Over :years years, with later years counting a little less (:discount% a year), the middle value is about :value.', ['years' => $years, 'discount' => num($ex['value']['discount_rate'] * 100), 'value' => $rm($o['value_myr']['mid'])]),
    ]],
    [__('Price'), [
        __('Floor: cost plus a :margin% margin: :cost × :factor = :floor. Below this, the builder earns less than the planned margin.', ['margin' => num($ex['pricing']['margin'] * 100), 'cost' => $rm($o['cost_myr']['median']), 'factor' => num(1 + $ex['pricing']['margin'], 1), 'floor' => $rm($price['floor'])]),
        __('Ceiling: the whole value, :ceiling. This example asks for :low–:high% of it as the price, but never less than the floor, so the suggested price is :plow to :phigh.', ['ceiling' => $rm($price['ceiling']), 'low' => num($capture['low'] * 100), 'high' => num($capture['high'] * 100), 'plow' => $rm($price['suggested']['low']), 'phigh' => $rm($price['suggested']['high'])]),
    ]],
];
$sections = [
    [__('Size'), [
        __('Use Case Points (UCP), Karner (1993): actors and use cases are weighted by complexity, then adjusted by 13 technical and 8 team factors. The weights were checked against all 71 projects of the Silhavy dataset.'),
        __('Function points, IFPUG (ISO/IEC 20926): files, inputs, outputs and inquiries weighted by complexity.'),
        __('Lines of code: thousands of lines, counted with a tool such as scc. Only for code that already exists.'),
    ]],
    [__('Effort'), [
        __('A log-linear model: ln(hours) = a + b × ln(size). For use cases, the provisional model uses Karner\'s 20 person-hours per use case point; the function point and lines-of-code models are fitted on public datasets (PROMISE). The spread of errors gives the range around the median.'),
        __('AI-assisted and AI-generated builds use the same median effort but a wider range, because the evidence on AI productivity is mixed. If you know from your own projects how much faster AI makes you, you can enter it; the report then marks it as your own assumption.'),
        __('With your own past projects, their average pace replaces the general one: a = the mean of ln(hours) − b × ln(size). The variance of the model is kept and multiplied by 1 + 1/n for n projects, because a few projects are a small sample.'),
    ]],
    [__('Cost'), [
        __('Effort × hourly rate × (1 + overhead), plus AI tool costs. A seeded Monte Carlo simulation combines the effort range and the rate range; the seed is shown in the report so results can be repeated.'),
        __('Costs besides development (deployment, training, changes after user testing, warranty) are added as fixed amounts, without overhead. Yearly maintenance is a share of the price, shown separately and never added to it.'),
    ]],
    [__('Value'), [
        __('Yearly benefit to the client (time saved × value of an hour, or money), over a number of years, discounted to today (net present value).'),
        __('Saved time is not always money. You can say which share becomes real cash; the report shows the whole value, but only the cash part sets the ceiling and the price.'),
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

<section class="card" aria-labelledby="example-title">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="example-title"><?= e(__('Worked example: a room booking system')) ?></h2>
            <p class="card-description"><?= e(__('The tool does not ask how long the work will take: it works that out from the size of the system. Here is every step for one example, with the same numbers as its report.')) ?></p>
        </div>
    </div>
    <div class="card-body">
        <ol class="sv-steps">
            <?php foreach ($steps as $i => [$heading, $lines]): ?>
                <li>
                    <h3 class="strong"><?= e(($i + 1) . '. ' . $heading) ?></h3>
                    <?= help_p(...$lines) ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
    <div class="card-footer">
        <form method="post" action="estimate.php">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="example">
            <input type="hidden" name="example" value="ucp-student-project">
            <button class="btn btn-outline" type="submit"><?= icon('chart') ?> <?= e(__('Open the report of this example')) ?></button>
        </form>
    </div>
</section>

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
