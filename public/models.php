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

<section class="card">
    <div class="card-header"><h2 class="card-title"><?= e(__('Reading the numbers')) ?></h2></div>
    <dl class="details card-body">
        <dt>MdMRE</dt><dd><?= e(__('Median relative error. 0.37 means half of the estimates were off by 37% or less. Lower is better.')) ?></dd>
        <dt>Pred(25)</dt><dd><?= e(__('Share of estimates within 25% of the actual effort. Higher is better.')) ?></dd>
        <dt>SA</dt><dd><?= e(__('Improvement over random guessing. 0 = no better than guessing, 1 = perfect.')) ?></dd>
        <dt><?= e(__('Inside 80% range')) ?></dt><dd><?= e(__('How often the actual effort fell inside the 80% range. Close to 80% means the range is honest.')) ?></dd>
    </dl>
</section>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
