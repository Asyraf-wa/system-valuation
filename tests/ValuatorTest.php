<?php

declare(strict_types=1);

use SystemValuation\Model\Model;
use SystemValuation\Model\ModelRepository;
use SystemValuation\Pricing\PriceRange;
use SystemValuation\Trace;
use SystemValuation\ValidationException;
use SystemValuation\Valuator;
use SystemValuation\Value\ValueEstimator;

$root = dirname(__DIR__);
$valuator = new Valuator(ModelRepository::default());
$base = static fn (array $over = []): array => array_replace_recursive([
    'schema' => 'system-valuation/input@0.1',
    'project' => ['build_category' => 'traditional'],
    'size' => ['method' => 'fp', 'fp' => ['unadjusted' => 200]],
    'cost' => ['rate_myr_hour' => 50],
], $over);

return [
    'repository loads the three provisional models' => function (): void {
        $repo = ModelRepository::default();
        foreach (['ucp', 'fp', 'loc'] as $m) {
            $model = $repo->defaultFor($m);
            assert_true($model instanceof Model, "no default model for $m");
            assert_same($m, $model->method);
            assert_true($model->provisional);
        }
    },
    'model rejects an unknown schema' => function (): void {
        assert_throws(RuntimeException::class, fn () => Model::fromArray(['schema' => 'x'], 'test'), 'schema');
    },
    'output follows the contract' => function () use ($valuator, $base): void {
        $out = $valuator->run($base());
        foreach (['schema', 'model', 'build_category', 'confidence', 'seed', 'size', 'effort_hours', 'cost_myr', 'value_myr', 'price_myr', 'warnings', 'trace', 'disclaimer'] as $k) {
            assert_true(array_key_exists($k, $out), "missing $k");
        }
        assert_same('system-valuation/output@0.1', $out['schema']);
        assert_true($out['effort_hours']['low'] < $out['effort_hours']['median'] && $out['effort_hours']['median'] < $out['effort_hours']['high']);
        assert_true($out['cost_myr']['low'] < $out['cost_myr']['median'] && $out['cost_myr']['median'] < $out['cost_myr']['high']);
        assert_true(in_array('model_provisional', warning_codes($out['warnings']), true));
        assert_same(Valuator::DEFAULT_SEED, $out['seed']);
    },
    'same input gives the same output' => function () use ($valuator, $base): void {
        assert_same($valuator->run($base()), $valuator->run($base()));
    },
    'different seed changes only the simulation' => function () use ($valuator, $base): void {
        $a = $valuator->run($base(['options' => ['seed' => 1]]));
        $b = $valuator->run($base(['options' => ['seed' => 2]]));
        assert_same($a['effort_hours'], $b['effort_hours']);
        assert_true($a['cost_myr'] !== $b['cost_myr']);
    },
    'fixed rate: simulated median cost close to analytic median' => function () use ($valuator, $base): void {
        $out = $valuator->run($base(['cost' => ['rate_myr_hour' => 50, 'overhead' => 0.2]]));
        $analytic = $out['effort_hours']['median'] * 50 * 1.2;
        assert_near($analytic, $out['cost_myr']['median'], 0.03);
    },
    'AI cost is added and AI categories widen the range' => function () use ($valuator, $base): void {
        $trad = $valuator->run($base());
        $gen = $valuator->run($base(['project' => ['build_category' => 'ai_generated'], 'cost' => ['ai' => ['monthly_subscription_myr' => 100, 'months' => 3, 'token_myr' => 50]]]));
        assert_same(350.0, $gen['cost_myr']['ai_myr']);
        assert_same($trad['effort_hours']['median'], $gen['effort_hours']['median']);
        assert_true($gen['effort_hours']['high'] / $gen['effort_hours']['low'] > $trad['effort_hours']['high'] / $trad['effort_hours']['low']);
    },
    'effort multiplier override scales the median' => function () use ($valuator, $base): void {
        $a = $valuator->run($base());
        $b = $valuator->run($base(['project' => ['effort_multiplier' => 0.5]]));
        assert_near($a['effort_hours']['median'] * 0.5, $b['effort_hours']['median'], 0, 1.0);
        assert_true(in_array('effort_multiplier_input', warning_codes($b['warnings']), true), 'own assumption is flagged');
        assert_true(!in_array('effort_multiplier_input', warning_codes($a['warnings']), true));
    },
    'size outside calibration range warns' => function () use ($valuator, $base): void {
        $out = $valuator->run($base(['size' => ['fp' => ['unadjusted' => 100000]]]));
        assert_true(in_array('size_extrapolation', warning_codes($out['warnings']), true));
    },
    'model must match method' => function () use ($valuator, $base): void {
        assert_throws(ValidationException::class, fn () => $valuator->run($base(['options' => ['model' => 'loc-nasa93']])), 'not fp');
    },
    'top-level validation lists all errors' => function () use ($valuator): void {
        $e = assert_throws(ValidationException::class, fn () => $valuator->run(['schema' => 'x', 'size' => ['method' => 'zz'], 'options' => ['confidence' => 2]]));
        assert_true(count($e->errors) >= 4, implode('; ', $e->errors));
    },
    'value: present value with annuity factor' => function (): void {
        $w = [];
        $v = ValueEstimator::estimate(['benefits' => [['type' => 'revenue', 'myr_per_year' => 1000]], 'years' => 2, 'discount_rate' => 0.1], new Trace(), $w);
        assert_near(1000 / 1.1 + 1000 / 1.21, $v['mid']);
        assert_same([], $w);
    },
    'value: defaults are reported as warnings' => function (): void {
        $w = [];
        ValueEstimator::estimate(['benefits' => [['type' => 'other', 'myr_per_year' => 10]]], new Trace(), $w);
        assert_same(['value_years_default', 'value_rate_default'], warning_codes($w));
    },
    'price: cost-only basis' => function (): void {
        $w = [];
        $p = PriceRange::calculate(['low' => 50.0, 'median' => 100.0, 'high' => 200.0], null, 0.2, [0.0, 0.0], new Trace(), $w);
        assert_same('cost', $p['basis']);
        assert_near(120.0, $p['floor']);
        assert_near(240.0, $p['suggested']['high']);
        assert_same(['no_value'], warning_codes($w));
    },
    'price: value capture between floor and ceiling' => function (): void {
        $w = [];
        $p = PriceRange::calculate(['low' => 50.0, 'median' => 100.0, 'high' => 200.0], ['low' => 800.0, 'mid' => 1000.0, 'high' => 1200.0], 0.2, [0.2, 0.4], new Trace(), $w);
        assert_near(200.0, $p['suggested']['low']);
        assert_near(400.0, $p['suggested']['high']);
        assert_near(1000.0, $p['ceiling']);
        assert_same([], $w);
    },
    'price: value below floor is flagged' => function (): void {
        $w = [];
        $p = PriceRange::calculate(['low' => 50.0, 'median' => 100.0, 'high' => 200.0], ['low' => 80.0, 'mid' => 100.0, 'high' => 120.0], 0.2, [0.1, 0.3], new Trace(), $w);
        assert_near(120.0, $p['suggested']['low']);
        assert_same(['value_price_below_floor', 'value_below_floor'], warning_codes($w));
    },
    'extra costs: a fixed amount, no overhead, margin applies' => function () use ($valuator, $base): void {
        $a = $valuator->run($base(['cost' => ['overhead' => 0.5]]));
        $b = $valuator->run($base(['cost' => ['overhead' => 0.5, 'extras' => ['deployment' => 1000, 'training' => 500]]]));
        assert_same(1500.0, $b['cost_myr']['extras_myr']);
        assert_same(0.0, $a['cost_myr']['extras_myr']);
        foreach (['low', 'median', 'high'] as $k) {
            assert_near($a['cost_myr'][$k] + 1500, $b['cost_myr'][$k], 0, 1.01, $k);
        }
        assert_near($a['price_myr']['floor'] + 1800, $b['price_myr']['floor'], 0, 1.01);
        $e = assert_throws(ValidationException::class, fn () => $valuator->run($base(['cost' => ['extras' => ['snacks' => 1, 'uat' => -5]]])));
        assert_same(2, count($e->errors));
    },
    'maintenance is a share of the price, beside it and never in it' => function () use ($valuator, $base): void {
        $a = $valuator->run($base());
        $b = $valuator->run($base(['pricing' => ['maintenance_rate' => 0.1]]));
        assert_same(null, $a['price_myr']['maintenance_year']);
        assert_same($a['price_myr']['suggested'], $b['price_myr']['suggested']);
        assert_near($b['price_myr']['suggested']['high'] * 0.1, $b['price_myr']['maintenance_year']['high'], 0, 1.01);
        assert_throws(ValidationException::class, fn () => $valuator->run($base(['pricing' => ['maintenance_rate' => 15]])), 'maintenance_rate');
    },
    'scope changes no number, but a cost for an excluded item is flagged' => function () use ($valuator, $base): void {
        $cost = ['cost' => ['extras' => ['training' => 500]]];
        $a = $valuator->run($base($cost));
        $b = $valuator->run($base($cost + ['scope' => ['items' => ['training' => 'excluded', 'hosting' => 'excluded'], 'warranty_months' => 3, 'notes' => 'x']]));
        assert_same($a['price_myr'], $b['price_myr']);
        assert_true(in_array('scope_cost_conflict', warning_codes($b['warnings']), true));
        assert_true(!in_array('scope_cost_conflict', warning_codes($a['warnings']), true));
        $e = assert_throws(ValidationException::class, fn () => $valuator->run($base(['scope' => ['items' => ['x' => 'included', 'uat' => 'maybe'], 'warranty_months' => -1, 'notes' => str_repeat('a', 501)]])));
        assert_same(4, count($e->errors));
    },
    'own projects set the pace: geometric mean of hours per UCP, wider for few projects' => function () use ($valuator): void {
        $in = ['schema' => 'system-valuation/input@0.1', 'project' => ['build_category' => 'traditional'], 'cost' => ['rate_myr_hour' => 50],
            'size' => ['method' => 'ucp', 'ucp' => ['actors' => [], 'use_cases' => ['average' => 10], 'tcf' => 1.0, 'ecf' => 1.0]]];
        $own = fn (array $rows): array => array_map(fn ($r) => ['size' => $r[0], 'hours' => $r[1], 'build_category' => $r[2] ?? 'traditional'], $rows);
        $base = $valuator->run($in);
        assert_same(2000.0, $base['effort_hours']['median'], '100 UCP at 20 h');
        $one = $valuator->run($in + ['own_projects' => $own([[40, 400]])]);
        assert_same(1000.0, $one['effort_hours']['median'], '10 h per UCP');
        $two = $valuator->run($in + ['own_projects' => $own([[40, 400], [10, 400]])]);
        assert_same(2000.0, $two['effort_hours']['median'], 'geometric mean of 10 and 40 is 20');
        $width = fn (array $o): float => log($o['effort_hours']['high'] / $o['effort_hours']['low']);
        assert_near($width($base) * sqrt(2), $width($one), 0.005);
        assert_near($width($base) * sqrt(1.5), $width($two), 0.005);
        assert_true(in_array('own_projects', warning_codes($one['warnings']), true));
        // An AI-built past project already holds the AI effect: no speed-up on top of it.
        $ai = ['project' => ['build_category' => 'ai_assisted', 'effort_multiplier' => 0.7]] + $in;
        assert_throws(ValidationException::class, fn () => $valuator->run($ai + ['own_projects' => $own([[40, 400, 'ai_assisted']])]), 'twice');
        assert_same(700.0, $valuator->run($ai + ['own_projects' => $own([[40, 400]])])['effort_hours']['median']);
        $e = assert_throws(ValidationException::class, fn () => $valuator->run($in + ['own_projects' => [['size' => 0, 'hours' => 'x', 'build_category' => 'y']]]));
        assert_same(3, count($e->errors));
    },
    'cash share: whole value reported, only cash sets the price' => function () use ($valuator, $base): void {
        $v = fn (?float $share): array => $valuator->run($base(['value' => ['benefits' => [array_filter(['type' => 'time_saving', 'hours_per_year' => 100000, 'rate_myr_hour' => 30, 'cash_share' => $share], fn ($x) => $x !== null)], 'years' => 3, 'discount_rate' => 0.08]]));
        $all = $v(null);
        $part = $v(0.25);
        assert_same($all['value_myr']['mid'], $part['value_myr']['mid']);
        assert_same($all['value_myr']['mid'], $all['value_myr']['cash']['mid']);
        assert_near($all['value_myr']['mid'] / 4, $part['value_myr']['cash']['mid'], 0, 1.0);
        assert_same($part['value_myr']['cash']['mid'], $part['price_myr']['ceiling']);
        assert_true(in_array('cash_share_default', warning_codes($all['warnings']), true));
        assert_true(!in_array('cash_share_default', warning_codes($part['warnings']), true));
        $none = $v(0.0);
        assert_same(0.0, $none['price_myr']['ceiling']);
        assert_true(in_array('value_below_floor', warning_codes($none['warnings']), true));
        assert_throws(ValidationException::class, fn () => $v(1.5), 'cash_share');
    },
    'examples run without errors' => function () use ($valuator, $root): void {
        foreach (glob("$root/examples/*.json") as $f) {
            $out = $valuator->run(load_json($f));
            assert_same('system-valuation/output@0.1', $out['schema'], basename($f));
        }
    },
];
