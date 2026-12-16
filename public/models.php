<?php
require __DIR__ . '/includes/helpers.php';

$title = __('Models');
$breadcrumbs = [['title' => __('Home'), 'href' => 'index.php'], ['title' => $title]];
$methodLabels = ['ucp' => __('Use cases (UCP)'), 'fp' => __('Function points (FP)'), 'loc' => __('Lines of code')];
require __DIR__ . '/includes/layout-start.php';
?>

<?= page_header($title, __('The models used for effort, their data and how accurate they were in testing.')) ?>

<div class="alert alert-warning" role="note">
    <?= icon('alert-triangle') ?>
    <div>
        <p class="alert-title"><?= e(__('All current models are provisional')) ?></p>
        <p><?= e(__('They are calibrated on public data from outside Malaysia, or not calibrated at all. Local data from contributed projects will replace them.')) ?></p>
    </div>
</div>

<section class="card">
    <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(__('Models')) ?>">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col"><?= e(__('Model')) ?></th>
                    <th scope="col"><?= e(__('Size method')) ?></th>
                    <th scope="col"><?= e(__('Data')) ?></th>
                    <th scope="col" class="num">MdMRE</th>
                    <th scope="col" class="num">Pred(25)</th>
                    <th scope="col" class="num">SA</th>
                    <th scope="col" class="num"><?= e(__('Inside 80% range')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (models()->all() as $m): $a = $m->accuracy; ?>
                <tr>
                    <th scope="row"><code><?= e($m->key()) ?></code><?php if ($m->provisional): ?> <span class="badge badge-warning"><?= icon('alert-triangle') ?><?= e(__('Provisional')) ?></span><?php endif; ?></th>
                    <td><?= e($methodLabels[$m->method] ?? $m->method) ?></td>
                    <td><?= e($m->dataset ?? __('Not calibrated on data')) ?><?php if ($a && isset($a['n'])): ?> <span class="muted">(n = <?= (int) $a['n'] ?>)</span><?php endif; ?></td>
                    <?php if ($a): ?>
                        <td class="num"><?= e(num($a['mdmre'], 2)) ?></td>
                        <td class="num"><?= e(num($a['pred25'], 2)) ?></td>
                        <td class="num"><?= e(num($a['sa'], 2)) ?></td>
                        <td class="num"><?= e(num(($a['coverage80'] ?? 0) * 100)) ?>%</td>
                    <?php else: ?>
                        <td class="num muted" colspan="4"><?= e(__('Not measured')) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
$eval = local_evaluation();
$categoryLabels = ['all' => __('All projects'), 'traditional' => __('Traditional'), 'ai_assisted' => __('AI-assisted'), 'ai_generated' => __('AI-generated')];
$x = static fn (?float $v): string => $v === null ? '–' : '×' . num($v, 2);
?>
<section class="card" aria-labelledby="local-title">
    <div class="card-header"><div>
        <h2 class="card-title" id="local-title"><?= e(__('Accuracy on Malaysian projects')) ?></h2>
        <p class="card-description"><?= e(__('How well each model estimated real contributed projects, for each way of building, and how much AI changed the effort.')) ?></p>
    </div></div>
    <div class="card-body stack">
    <?php if ($eval === null): ?>
        <p class="muted"><?= e(__('No local projects have been evaluated yet. This section fills in once contributed projects are reviewed and published.')) ?></p>
    <?php else: ?>
        <?php if (!empty($eval['synthetic'])): ?>
            <div class="alert alert-warning" role="note"><?= icon('alert-triangle') ?><div>
                <p class="alert-title"><?= e(__('Test data only')) ?></p>
                <p><?= e(__('These numbers come from invented projects used to test this page. They say nothing about real projects.')) ?></p>
            </div></div>
        <?php endif; ?>
        <p><?= e(__(':n projects evaluated; :x left out because they had no effort, no build category, or only an estimated effort.', ['n' => num($eval['dataset']['projects'] ?? 0), 'x' => num(array_sum($eval['dataset']['excluded'] ?? []))])) ?></p>
        <?php foreach ($eval['methods'] as $method => $res): $cur = $res['current']; $fit = $res['local_fit']; ?>
            <div class="stack" style="gap: 8px">
                <h3 class="strong"><?= e($methodLabels[$method] ?? $method) ?> · <code><?= e($cur['model']) ?></code></h3>
                <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(__('Accuracy of :model on local projects', ['model' => $cur['model']])) ?>">
                    <table class="table">
                        <thead><tr>
                            <th scope="col"><?= e(__('Build category')) ?></th>
                            <th scope="col" class="num">n</th>
                            <th scope="col" class="num">MdMRE</th>
                            <th scope="col" class="num">Pred(25)</th>
                            <th scope="col" class="num">SA</th>
                            <th scope="col" class="num"><?= e(__('Inside 80% range')) ?></th>
                            <th scope="col" class="num"><?= e(__('Actual ÷ estimate')) ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($categoryLabels as $cat => $label): $a = $cur['accuracy'][$cat] ?? null; ?>
                            <tr>
                                <th scope="row"><?= e($label) ?></th>
                                <?php if ($a): ?>
                                    <td class="num"><?= (int) $a['n'] ?></td>
                                    <td class="num"><?= e(num($a['mdmre'], 2)) ?></td>
                                    <td class="num"><?= e(num($a['pred25'], 2)) ?></td>
                                    <td class="num"><?= $a['sa'] === null ? '–' : e(num($a['sa'], 2)) ?></td>
                                    <td class="num"><?= e(num(($a['coverage80'] ?? 0) * 100)) ?>%</td>
                                    <td class="num"><?= e($x($a['bias'])) ?></td>
                                <?php else: ?>
                                    <td class="num">0</td><td class="num muted" colspan="5"><?= e(__('No projects')) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (($fit['status'] ?? '') === 'fitted'): ?>
                    <p><?= e(__('A model fitted on these :n projects (checked by leaving each project out in turn) gives these effort multipliers, compared with a traditional build:', ['n' => num($fit['n'])])) ?></p>
                    <ul class="sv-counted">
                        <?php foreach (['ai_assisted', 'ai_generated'] as $cat): $m = $fit['effort_multiplier'][$cat]; ?>
                            <li><span><?= e($categoryLabels[$cat]) ?></span>
                                <span><?php if ($m['basis'] === 'fitted'): ?><strong><?= e($x($m['value'])) ?></strong> <span class="muted"><?= e(__('95% interval :low to :high', ['low' => $x($m['low95']), 'high' => $x($m['high95'])])) ?></span><?php else: ?><span class="muted"><?= e(__('Fewer than 3 projects')) ?></span><?php endif; ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="small muted"><?= e(__('×0.70 means 70% of the hours of a traditional build. If the interval includes ×1.00, the data cannot yet tell whether AI changes the effort.')) ?></p>
                <?php else: ?>
                    <p class="small muted"><?= e(__('A local model needs at least :needed projects sized this way; there are :n.', ['needed' => num($fit['needed'] ?? 10), 'n' => num($fit['n'] ?? 0)])) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="card-header"><h2 class="card-title"><?= e(__('Reading the numbers')) ?></h2></div>
    <dl class="details card-body">
        <dt>MdMRE</dt><dd><?= e(__('Median relative error. 0.37 means half of the estimates were off by 37% or less. Lower is better.')) ?></dd>
        <dt>Pred(25)</dt><dd><?= e(__('Share of estimates within 25% of the actual effort. Higher is better.')) ?></dd>
        <dt>SA</dt><dd><?= e(__('Improvement over random guessing. 0 = no better than guessing, 1 = perfect.')) ?></dd>
        <dt><?= e(__('Inside 80% range')) ?></dt><dd><?= e(__('How often the actual effort fell inside the 80% range. Close to 80% means the range is honest.')) ?></dd>
        <dt><?= e(__('Actual ÷ estimate')) ?></dt><dd><?= e(__('The typical (median) ratio of actual hours to the model\'s estimate. Above ×1 the model estimated too few hours; below ×1, too many.')) ?></dd>
    </dl>
</section>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
