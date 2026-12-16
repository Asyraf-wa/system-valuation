<?php
/*
  Report for the estimate kept in the session: price range, cost, value, model, warnings
  and the full calculation trace. The engine is deterministic (seeded), so the report is
  recomputed on every view.
*/
require __DIR__ . '/includes/helpers.php';

use SystemValuation\ValidationException;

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
$fileName = preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) ?: 'estimate';
?>

<div class="page-header">
    <div>
        <div class="row"><h1 class="page-title"><?= e($name) ?></h1>
            <?php if ($out['model']['provisional']): ?><span class="badge badge-warning"><?= icon('alert-triangle') ?> <?= e(__('Provisional model')) ?></span><?php endif; ?>
        </div>
        <p class="page-description"><?= e($categoryLabels[$out['build_category']] ?? $out['build_category']) ?> · <?= e(num($out['size']['value'], 1)) ?> <?= e($unitLabels[$out['size']['unit']] ?? $out['size']['unit']) ?> · <?= e(__(':pct% range', ['pct' => $pct])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline" href="estimate.php?edit=1"><?= icon('pencil') ?> <?= e(__('Edit')) ?></a>
        <button class="btn btn-outline" type="button" data-download="estimate-input" data-filename="<?= e($fileName) ?>.json"><?= icon('download') ?> <?= e(__('Download file')) ?></button>
        <button class="btn btn-primary" type="button" data-save-estimate="estimate-input" data-name="<?= e($name) ?>" data-summary="<?= e($summary) ?>" data-done="<?= e(__('Saved in this browser.')) ?>"><?= icon('check') ?> <?= e(__('Save in this browser')) ?></button>
    </div>
</div>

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
        <div class="card-header"><h2 class="card-title" id="warn-title"><?= e(__('Assumptions and warnings')) ?></h2><span class="badge badge-secondary"><?= count($out['warnings']) ?></span></div>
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
        <div class="card-footer"><a class="btn btn-link" href="models.php"><?= e(__('About the models')) ?> <?= icon('chevron-right') ?></a></div>
    </section>
</div>

<section class="card" aria-labelledby="trace-title">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="trace-title"><?= e(__('How it was calculated')) ?></h2>
            <p class="card-description"><?= e(__('Every step, its formula and its source. Numbers in references refer to the project reference list.')) ?></p>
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
