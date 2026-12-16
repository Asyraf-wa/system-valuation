<?php
/*
  Report for the estimate kept in the session: price range, cost, value, model, warnings
  and the full calculation trace. The engine is deterministic (seeded), so the report is
  recomputed on every view.
*/
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/labels.php';

use SystemValuation\ValidationException;
use SystemValuation\Value\ValueEstimator;

$in = current_input();
$out = null;
if ($in !== null) {
    try {
        $out = valuator()->run($in);
    } catch (ValidationException) {
        $in = null;
    }
}

$name = is_string($in['project']['name'] ?? null) && $in['project']['name'] !== '' ? $in['project']['name'] : __('Estimate');
$title = __('Report');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
$scripts = ['assets/js/sv.js'];
require __DIR__ . '/includes/layout-start.php';

if ($out === null): ?>
    <?= page_header($title) ?>
    <div class="card"><?= empty_state('chart', __('No estimate yet'), __('Make an estimate first, or open one of the examples on the home page.'),
        '<a class="btn btn-primary" href="estimate.php">' . icon('plus') . ' ' . e(__('New estimate')) . '</a>') ?></div>
<?php require __DIR__ . '/includes/layout-end.php'; return; endif;

$price = $out['price_myr'];
$cost = $out['cost_myr'];
$value = $out['value_myr'];
$effort = $out['effort_hours'];
$pct = (int) round($out['confidence'] * 100);
$categoryLabels = ['traditional' => __('Traditional'), 'ai_assisted' => __('AI-assisted'), 'ai_generated' => __('AI-generated')];
$unitLabels = ['use_case_points' => __('use case points'), 'function_points' => __('function points'), 'kloc' => __('thousand lines of code')];
$model = models()->get($out['model']['id']);
$accuracy = $out['model']['accuracy'];

// Scale for the range diagram: 0 to the highest number shown, plus a little room.
$points = array_filter([$cost['high'], $price['floor'], $price['suggested']['high'], $price['ceiling'] ?? null]);
$max = max($points) * 1.08;
$at = fn (float $v) => round(max(0, min(100, $v / $max * 100)), 2);

$summary = myr($price['suggested']['low']) . ' – ' . myr($price['suggested']['high']);

// Plain-language summary for readers who skip the details.
$inShort = [__('Building this would cost about :cost, most likely between :low and :high.', ['cost' => myr($cost['median']), 'low' => myr($cost['low']), 'high' => myr($cost['high'])]),
    __('That is about :hours hours of work, or :months months for one person working full-time.', ['hours' => sig($effort['median']), 'months' => num(max(0.1, $effort['median'] / 160), 1)])];
if ($value) {
    $inShort[] = __('Over :years years, the system is worth about :value to the client.', ['years' => (int) ($in['value']['years'] ?? ValueEstimator::DEFAULT_YEARS), 'value' => myr($value['mid'])]);
    $inShort[] = __('A fair price is :low to :high: it covers your cost and leaves most of the value to the client.', ['low' => myr($price['suggested']['low']), 'high' => myr($price['suggested']['high'])]);
    if ($value['mid'] < $price['floor']) {
        $inShort[] = __('Careful: it costs more to build than it is worth to this client. See the warnings below.');
    }
} else {
    $inShort[] = __('A price of :low to :high covers the cost with your margin. Add the value to the client to check the price against what the system is worth to them.', ['low' => myr($price['suggested']['low']), 'high' => myr($price['suggested']['high'])]);
}
$fileName = preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) ?: 'estimate';
?>

<div class="page-header">
    <div>
        <div class="row"><h1 class="page-title"><?= e($name) ?></h1>
            <?php if ($out['model']['provisional']): ?><span class="badge badge-warning"><?= icon('alert-triangle') ?> <?= e(__('Provisional model')) ?></span><?php endif; ?>
        </div>
<?php
$m = $in['project']['effort_multiplier'] ?? null;
$speed = '';
if (is_int($m) || is_float($m)) {
    $pctFaster = round((1 - $m) * 100);
    $speed = $pctFaster >= 0 ? __('your own estimate: :pct% faster', ['pct' => $pctFaster]) : __('your own estimate: :pct% slower', ['pct' => -$pctFaster]);
}
?>
        <p class="page-description"><?= e($categoryLabels[$out['build_category']] ?? $out['build_category']) ?><?= $speed !== '' ? ' (' . e($speed) . ')' : '' ?> · <?= e(num($out['size']['value'], 1)) ?> <?= e($unitLabels[$out['size']['unit']] ?? $out['size']['unit']) ?> · <?= e(__(':pct% range', ['pct' => $pct])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline" href="estimate.php?edit=1"><?= icon('pencil') ?> <?= e(__('Edit')) ?></a>
        <button class="btn btn-outline" type="button" data-download="estimate-input" data-filename="<?= e($fileName) ?>.json"><?= icon('download') ?> <?= e(__('Download file')) ?></button>
        <button class="btn btn-primary" type="button" data-save-estimate="estimate-input" data-name="<?= e($name) ?>" data-summary="<?= e($summary) ?>" data-done="<?= e(__('Saved in this browser.')) ?>"><?= icon('check') ?> <?= e(__('Save in this browser')) ?></button>
    </div>
</div>

<section class="card" aria-labelledby="short-title">
    <div class="card-header"><h2 class="card-title" id="short-title"><?= e(__('In short')) ?></h2></div>
    <div class="card-body stack">
        <div class="sv-prose"><?= help_p(...$inShort) ?></div>
        <?= help_panel(
            help_p(__('Every figure is an estimate with a range, because nobody knows the exact cost before a system is built.'))
            . help_ul(__('The big number is the middle estimate (median): about half of similar projects would cost less and half more.'),
                __(':pct% range: the real figure should fall inside this range about :pct times out of 100. It is wide on purpose; a narrow range would only look more certain.', ['pct' => $pct]),
                __('Effort is in person-hours: the hours of everyone added together. 160 hours is about one month of full-time work for one person.'),
                __('Value to the client is the total benefit over the years you gave, in today\'s money: benefit in later years counts a little less.'),
                __('Provisional model: the formulas are not yet calibrated with Malaysian projects, so treat the numbers as a first guide.')),
            __('How to read these numbers')
        ) ?>
    </div>
</section>

<?php
$ucpIn = $in['size']['ucp'] ?? [];
$lists = [
    [__('Who uses the system'), $ucpIn['actor_list'] ?? null, ['complex' => __('person using screens'), 'simple' => __('system, automatic'), 'average' => __('other link')]],
    [__('What they do with it'), $ucpIn['use_case_list'] ?? null, ['simple' => __('short'), 'average' => __('medium'), 'complex' => __('long')]],
];
if (($in['size']['method'] ?? '') === 'ucp' && is_array($ucpIn['use_case_list'] ?? null)): ?>
<section class="card" aria-labelledby="counted-title">
    <div class="card-header"><div><h2 class="card-title" id="counted-title"><?= e(__('What was counted')) ?></h2>
        <p class="card-description"><?= e(__('The size comes from these lists. Check that nothing important is missing: a missing task makes the estimate too low.')) ?></p></div></div>
    <div class="card-body grid grid-2" style="gap: 16px">
        <?php foreach ($lists as [$heading, $items, $levels]): if (!is_array($items)) continue; ?>
            <div>
                <h3 class="strong"><?= e($heading) ?> <span class="muted">(<?= count($items) ?>)</span></h3>
                <ul class="sv-counted">
                    <?php foreach ($items as $item): ?>
                        <li><span><?= e((string) ($item['name'] ?? '')) ?></span><span class="badge badge-secondary"><?= e($levels[$item['type'] ?? ''] ?? (string) ($item['type'] ?? '')) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="grid grid-4" aria-label="<?= e(__('Key figures')) ?>">
    <div class="card card-body">
        <div class="stat-label"><?= e(__('Suggested price')) ?><span class="stat-icon"><?= icon('wallet') ?></span></div>
        <div class="stat-value sv-stat-range"><?= e($summary) ?></div>
        <div class="stat-delta"><?= e($price['basis'] === 'cost_and_value' ? __('From cost and value') : __('From cost only')) ?></div>
    </div>
    <div class="card card-body">
        <div class="stat-label"><?= e(__('Cost to build')) ?><span class="stat-icon"><?= icon('trending-up') ?></span></div>
        <div class="stat-value"><?= e(myr($cost['median'])) ?></div>
        <div class="stat-delta"><?= e(__(':pct% range: :low – :high', ['pct' => $pct, 'low' => myr($cost['low']), 'high' => myr($cost['high'])])) ?></div>
    </div>
    <div class="card card-body">
        <div class="stat-label"><?= e(__('Effort')) ?><span class="stat-icon"><?= icon('users') ?></span></div>
        <div class="stat-value"><?= e(__(':hours hours', ['hours' => sig($effort['median'])])) ?></div>
        <div class="stat-delta"><?= e(__(':pct% range: :low – :high', ['pct' => $pct, 'low' => sig($effort['low']), 'high' => sig($effort['high'])])) ?></div>
    </div>
    <div class="card card-body">
        <div class="stat-label"><?= e(__('Value to the client')) ?><span class="stat-icon"><?= icon('sparkles') ?></span></div>
        <?php if ($value): ?>
            <div class="stat-value"><?= e(myr($value['mid'])) ?></div>
            <div class="stat-delta"><?= e(__('Range: :low – :high', ['low' => myr($value['low']), 'high' => myr($value['high'])])) ?></div>
        <?php else: ?>
            <div class="stat-value muted">—</div>
            <div class="stat-delta"><?= e(__('Not given')) ?></div>
        <?php endif; ?>
    </div>
</section>

<section class="card" aria-labelledby="range-title">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="range-title"><?= e(__('Where the price sits')) ?></h2>
            <p class="card-description"><?= e(__('The price should cover the cost (floor) and stay below the value to the client (ceiling).')) ?></p>
        </div>
    </div>
    <div class="card-body">
        <div class="sv-range" role="img" aria-label="<?= e(__('Cost :clow – :chigh; floor :floor; suggested price :plow – :phigh; ceiling :ceiling', [
            'clow' => myr($cost['low']), 'chigh' => myr($cost['high']), 'floor' => myr($price['floor']),
            'plow' => myr($price['suggested']['low']), 'phigh' => myr($price['suggested']['high']),
            'ceiling' => $price['ceiling'] ? myr($price['ceiling']) : __('not given')])) ?>">
            <div class="sv-range-track">
                <span class="sv-band sv-band-cost" style="left: <?= $at($cost['low']) ?>%; width: <?= $at($cost['high']) - $at($cost['low']) ?>%"></span>
                <span class="sv-band sv-band-price" style="left: <?= $at($price['suggested']['low']) ?>%; width: <?= max(0.6, $at($price['suggested']['high']) - $at($price['suggested']['low'])) ?>%"></span>
                <span class="sv-mark sv-mark-floor" style="left: <?= $at($price['floor']) ?>%"></span>
                <?php if ($price['ceiling']): ?><span class="sv-mark sv-mark-ceiling" style="left: <?= $at($price['ceiling']) ?>%"></span><?php endif; ?>
            </div>
            <div class="sv-range-axis small muted"><span>RM 0</span><span><?= e(myr($max)) ?></span></div>
        </div>
        <?= help_panel(
            help_ul(__('Top bar: the likely cost to build, from low to high.'),
                __('Floor: the middle cost plus your margin. Pricing below it means working at a loss or without profit.'),
                __('Ceiling: the whole value of the system to the client. A price at the ceiling leaves the client nothing to gain.'),
                __('Bottom bar, the suggested price: a share of the value, never below the floor. The client still keeps most of the benefit, which makes the price easy to justify.'))
            . help_p(__('With no value entered, there is no ceiling, and the suggested price runs from the floor to the high cost plus margin.'),
                __('When negotiating, start near the top of the suggested range and treat the floor as the lowest you should accept.')),
            __('How to read this chart')
        ) ?>
        <ul class="sv-legend">
            <li><span class="sv-key sv-key-cost"></span><span><span class="strong"><?= e(__('Cost')) ?></span> · <?= e(myr($cost['low'])) ?> – <?= e(myr($cost['high'])) ?> <span class="muted">(<?= e(__(':pct% range', ['pct' => $pct])) ?>)</span></span></li>
            <li><span class="sv-key sv-key-floor"></span><span><span class="strong"><?= e(__('Floor')) ?></span> · <?= e(myr($price['floor'])) ?> <span class="muted">(<?= e(__('median cost plus margin')) ?>)</span></span></li>
            <li><span class="sv-key sv-key-price"></span><span><span class="strong"><?= e(__('Suggested price')) ?></span> · <?= e($summary) ?></span></li>
            <li><span class="sv-key sv-key-ceiling"></span><span><span class="strong"><?= e(__('Ceiling')) ?></span> · <?= e($price['ceiling'] ? myr($price['ceiling']) : __('not given (no value entered)')) ?></span></li>
        </ul>
    </div>
</section>

<div class="grid grid-main">
    <section class="card" aria-labelledby="warn-title">
        <div class="card-header"><div><h2 class="card-title" id="warn-title"><?= e(__('Assumptions and warnings')) ?></h2><p class="card-description"><?= e(__('Assumptions are values the tool filled in for you. Warnings point out things to check before you use the numbers.')) ?></p></div><span class="badge badge-secondary"><?= count($out['warnings']) ?></span></div>
        <ul class="list mt-2">
            <?php foreach ($out['warnings'] as $w): ?>
                <li class="list-item"><span class="row" style="align-items: flex-start; gap: 10px"><?= icon('alert-triangle', 'icon text-warning') ?><span><?= e(warning_text($w)) ?></span></span></li>
            <?php endforeach; ?>
            <?php if (!$out['warnings']): ?><li class="list-item muted"><?= e(__('No warnings.')) ?></li><?php endif; ?>
        </ul>
    </section>
    <section class="card" aria-labelledby="model-title">
        <div class="card-header"><h2 class="card-title" id="model-title"><?= e(__('Model')) ?></h2></div>
        <dl class="details card-body">
            <dt><?= e(__('Model')) ?></dt><dd><code><?= e($out['model']['id']) ?>@<?= e($out['model']['version']) ?></code></dd>
            <dt><?= e(__('Status')) ?></dt><dd><?= $out['model']['provisional'] ? '<span class="badge badge-warning">' . icon('alert-triangle') . e(__('Provisional')) . '</span>' : '<span class="badge badge-success">' . icon('check-circle') . e(__('Calibrated')) . '</span>' ?></dd>
            <dt><?= e(__('Data')) ?></dt><dd><?= e($out['model']['dataset'] ?? __('Not calibrated on data')) ?></dd>
            <dt><?= e(__('Accuracy')) ?></dt>
            <dd><?php if ($accuracy): ?>MdMRE <?= e(num($accuracy['mdmre'] ?? 0, 2)) ?> · Pred(25) <?= e(num($accuracy['pred25'] ?? 0, 2)) ?> · SA <?= e(num($accuracy['sa'] ?? 0, 2)) ?><?php else: ?><?= e(__('Not measured')) ?><?php endif; ?></dd>
            <dt><?= e(__('Seed')) ?></dt><dd><code><?= e((string) $out['seed']) ?></code></dd>
        </dl>
        <div class="card-body"><?= help_panel(help_ul(
            __('Model: the set of formulas and numbers used to turn size into effort. The version shows exactly which one, so the report can be repeated.'),
            __('Provisional: calibrated on public data from other countries, or not at all. It becomes calibrated once enough Malaysian projects are contributed.'),
            __('MdMRE: the typical error. 0.40 means the estimates are usually about 40% away from the real effort.'),
            __('Pred(25): the share of projects estimated within 25% of the real effort. 0.30 means 3 in 10.'),
            __('SA: how much better the model is than guessing. 0 is no better, 1 is perfect.'),
            __('Seed: the starting number of the random simulation. The same input and seed always give the same report.'))) ?></div>
        <div class="card-footer"><a class="btn btn-link" href="models.php"><?= e(__('About the models')) ?> <?= icon('chevron-right') ?></a></div>
    </section>
</div>

<section class="card" aria-labelledby="trace-title">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="trace-title"><?= e(__('How it was calculated')) ?></h2>
            <p class="card-description"><?= e(__('Every step, its formula and its source. Numbers in references refer to the project reference list.')) ?> <?= e(__('You do not need to read this part: it is here so anyone can check the numbers.')) ?></p>
        </div>
    </div>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="trace-title">
        <table class="table sv-trace">
            <thead><tr><th scope="col"><?= e(__('Step')) ?></th><th scope="col"><?= e(__('Formula')) ?></th><th scope="col" class="num"><?= e(__('Result')) ?></th><th scope="col"><?= e(__('Source')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($out['trace'] as $t): ?>
                <tr>
                    <th scope="row"><code><?= e($t['step']) ?></code></th>
                    <td><?= e($t['formula']) ?><?php if ($t['inputs']): ?><details class="chart-table"><summary><?= e(__('Inputs')) ?></summary><pre class="sv-pre"><?= e(json_encode($t['inputs'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></details><?php endif; ?></td>
                    <td class="num"><?= e(is_array($t['result']) ? json_encode($t['result']) : (is_float($t['result']) || is_int($t['result']) ? num((float) $t['result'], is_float($t['result']) && abs($t['result']) < 100 ? 4 : 0) : (string) $t['result'])) ?></td>
                    <td class="small"><?= e((string) ($t['source'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer"><a class="btn btn-link" href="<?= e(REPO_URL) ?>/blob/main/docs/REFERENCES.md"><?= e(__('Reference list')) ?> <?= icon('chevron-right') ?></a></div>
</section>

<div class="alert alert-info" role="note">
    <?= icon('info') ?>
    <div>
        <p class="alert-title"><?= e(__('Read this before using the numbers')) ?></p>
        <p><?= e(disclaimer_text()) ?></p>
    </div>
</div>

<section class="card card-body sv-cta">
    <div>
        <h2 class="card-title"><?= e(__('Help make the estimates better')) ?></h2>
        <p class="muted"><?= e(__('When a project is finished, share its real effort and cost. Each project helps calibrate the models for Malaysia.')) ?></p>
    </div>
    <a class="btn btn-outline" href="contribute.php"><?= icon('upload') ?> <?= e(__('Contribute a project')) ?></a>
</section>

<script type="application/json" id="estimate-input"><?= json_encode($in, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
