<?php

declare(strict_types=1);

use SystemValuation\Input\EstimateForm;
use SystemValuation\Model\ModelRepository;
use SystemValuation\Valuator;

$example = static fn (string $name): array => json_decode((string) file_get_contents(dirname(__DIR__) . "/examples/$name"), true, 512, JSON_THROW_ON_ERROR);

return [
    'examples survive form round trip with the same valuation' => function () use ($example): void {
        $v = new Valuator(ModelRepository::default());
        foreach (['ucp-student-project.json', 'fp-vendor-project.json'] as $name) {
            $in = $example($name);
            $r = EstimateForm::toInput(EstimateForm::fromInput($in));
            assert_same([], $r['errors'], $name);
            $a = $v->run($in);
            $b = $v->run($r['input']);
            foreach (['size', 'effort_hours', 'cost_myr', 'value_myr', 'price_myr'] as $k) {
                assert_same($a[$k], $b[$k], "$name $k");
            }
        }
    },
    'UCP list mode: named rows become counts and lists, and come back on edit' => function (): void {
        $form = ['build_category' => 'traditional', 'size_method' => 'ucp', 'ucp_entry' => 'list', 'rate_low' => '50',
            'actor_name' => ['Student', '', 'SMS gateway'], 'actor_type' => ['complex', 'complex', 'simple'],
            'usecase_name' => ['Log in', 'Book a room', '  '], 'usecase_type' => ['simple', 'average', 'complex']];
        $r = EstimateForm::toInput($form);
        assert_same([], $r['errors']);
        $ucp = $r['input']['size']['ucp'];
        assert_same(['simple' => 1, 'average' => 0, 'complex' => 1], $ucp['actors'], 'empty names are ignored');
        assert_same(['simple' => 1, 'average' => 1, 'complex' => 0], $ucp['use_cases']);
        assert_same([['name' => 'Student', 'type' => 'complex'], ['name' => 'SMS gateway', 'type' => 'simple']], $ucp['actor_list']);
        (new Valuator(ModelRepository::default()))->run($r['input']);
        $back = EstimateForm::fromInput($r['input']);
        assert_same('list', $back['ucp_entry']);
        assert_same(['Log in', 'Book a room'], $back['usecase_name']);
        assert_same($ucp, EstimateForm::toInput($back)['input']['size']['ucp']);
    },
    'UCP list mode: needs a named use case and known types' => function (): void {
        $r = EstimateForm::toInput(['build_category' => 'traditional', 'size_method' => 'ucp', 'ucp_entry' => 'list', 'rate_low' => '50',
            'actor_name' => ['Admin'], 'actor_type' => ['huge'], 'usecase_name' => [''], 'usecase_type' => ['simple']]);
        assert_same('invalid_option', $r['errors']['actor_list'] ?? null);
        assert_same('size_required', $r['errors']['usecase_list'] ?? null);
    },
    'AI speed-up percent becomes an effort multiplier, only for AI builds' => function (): void {
        $form = ['size_method' => 'ucp', 'usecases_average' => '5', 'rate_low' => '50'];
        $fast = EstimateForm::toInput($form + ['build_category' => 'ai_generated', 'ai_speedup' => '30']);
        assert_same([], $fast['errors']);
        assert_same(0.7, $fast['input']['project']['effort_multiplier']);
        assert_same('30', EstimateForm::fromInput($fast['input'])['ai_speedup']);
        $slow = EstimateForm::toInput($form + ['build_category' => 'ai_assisted', 'ai_speedup' => '-20']);
        assert_same(1.2, $slow['input']['project']['effort_multiplier'], 'negative means slower');
        $trad = EstimateForm::toInput($form + ['build_category' => 'traditional', 'ai_speedup' => '30']);
        assert_true(!isset($trad['input']['project']['effort_multiplier']), 'ignored for traditional builds');
        assert_true(!isset(EstimateForm::toInput($form + ['build_category' => 'ai_assisted', 'ai_speedup' => ''])['input']['project']['effort_multiplier']));
        assert_same('out_of_range', EstimateForm::toInput($form + ['build_category' => 'ai_assisted', 'ai_speedup' => '95'])['errors']['ai_speedup'] ?? null);
    },
    'minimal UCP form: defaults left to the engine, which warns' => function (): void {
        $r = EstimateForm::toInput(['build_category' => 'traditional', 'size_method' => 'ucp', 'usecases_average' => '5', 'actors_complex' => '2', 'rate_low' => '50']);
        assert_same([], $r['errors']);
        assert_same(50.0, $r['input']['cost']['rate_myr_hour']);
        assert_true(!isset($r['input']['size']['ucp']['technical_factors']), 'factors omitted unless rated');
        assert_true(!isset($r['input']['value']) && !isset($r['input']['pricing']));
        $out = (new Valuator(ModelRepository::default()))->run($r['input']);
        $codes = array_column($out['warnings'], 'code');
        assert_true(in_array('ratings_default', $codes, true) && in_array('no_value', $codes, true));
    },
    'rated factors are sent keyed by code; percents become fractions' => function (): void {
        $form = ['build_category' => 'ai_generated', 'size_method' => 'ucp', 'usecases_simple' => '3', 'rate_low' => '40', 'rate_high' => '80',
            'rate_factors' => '1', 't1' => '5', 'e8' => '0', 'overhead_pct' => '30', 'margin_pct' => '25', 'capture_low_pct' => '10', 'capture_high_pct' => '20'];
        $r = EstimateForm::toInput($form);
        assert_same([], $r['errors']);
        $ucp = $r['input']['size']['ucp'];
        assert_same(5, $ucp['technical_factors']['T1']);
        assert_same(3, $ucp['technical_factors']['T2']);
        assert_same(0, $ucp['environmental_factors']['E8']);
        assert_same(['low' => 40.0, 'high' => 80.0], $r['input']['cost']['rate_myr_hour']);
        assert_near(0.3, $r['input']['cost']['overhead']);
        assert_near(0.25, $r['input']['pricing']['margin']);
        assert_same(['low' => 0.1, 'high' => 0.2], $r['input']['pricing']['value_capture']);
    },
    'form errors are codes per field' => function (): void {
        $r = EstimateForm::toInput(['size_method' => 'ucp', 'actors_simple' => 'two', 'rate_low' => '90', 'rate_high' => '50',
            'benefit_type' => 'time_saving', 'hours_low' => '100', 'capture_low_pct' => '10', 'ai_months' => '3']);
        assert_same('required', $r['errors']['build_category']);
        assert_same('not_integer', $r['errors']['actors_simple']);
        assert_same('size_required', $r['errors']['usecases_simple']);
        assert_same('low_above_high', $r['errors']['rate_high']);
        assert_same('required', $r['errors']['benefit_rate']);
        assert_same('required', $r['errors']['capture_high_pct']);
        assert_same('required', $r['errors']['ai_monthly']);
        assert_same('required', EstimateForm::toInput([])['errors']['size_method']);
    },
    'extras, maintenance, scope, own projects and cash share round trip' => function (): void {
        $form = ['build_category' => 'traditional', 'size_method' => 'ucp', 'ucp_entry' => 'counts', 'usecases_average' => '5', 'rate_low' => '50',
            'extra_deployment' => '1,500', 'extra_uat' => '0', 'maintenance_pct' => '12', 'scope_hosting' => 'excluded', 'scope_training' => 'included',
            'warranty_months' => '3', 'scope_notes' => 'Two rounds of changes',
            'own_name' => ['Library', '', ''], 'own_size' => ['40', '', '55.5'], 'own_hours' => ['400', '', '600'], 'own_category' => ['traditional', 'traditional', 'ai_assisted'],
            'benefit_type' => 'time_saving', 'hours_low' => '1000', 'benefit_rate' => '30', 'cash_pct' => '30'];
        $r = EstimateForm::toInput($form);
        assert_same([], $r['errors']);
        $in = $r['input'];
        assert_same(['deployment' => 1500.0], $in['cost']['extras']);
        assert_same(0.12, $in['pricing']['maintenance_rate']);
        assert_same(['items' => ['training' => 'included', 'hosting' => 'excluded'], 'warranty_months' => 3, 'notes' => 'Two rounds of changes'], $in['scope']);
        assert_same([['name' => 'Library', 'size' => 40.0, 'hours' => 400.0, 'build_category' => 'traditional'], ['size' => 55.5, 'hours' => 600.0, 'build_category' => 'ai_assisted']], $in['own_projects'], 'empty rows are ignored');
        assert_same(0.3, $in['value']['benefits'][0]['cash_share']);
        (new Valuator(ModelRepository::default()))->run($in);
        assert_same($in, EstimateForm::toInput(EstimateForm::fromInput($in))['input']);
    },
    'own projects: incomplete rows and a double AI effect are refused' => function (): void {
        $form = ['build_category' => 'ai_assisted', 'size_method' => 'ucp', 'usecases_average' => '5', 'rate_low' => '50'];
        $row = fn (string $size, string $hours, string $cat): array => ['own_name' => ['A'], 'own_size' => [$size], 'own_hours' => [$hours], 'own_category' => [$cat]];
        assert_same('own_incomplete', EstimateForm::toInput($form + $row('40', '', 'traditional'))['errors']['own_projects'] ?? null);
        assert_same('own_incomplete', EstimateForm::toInput($form + $row('0', '10', 'traditional'))['errors']['own_projects'] ?? null);
        assert_same('ai_counted_twice', EstimateForm::toInput($form + ['ai_speedup' => '30'] + $row('40', '400', 'ai_generated'))['errors']['ai_speedup'] ?? null);
        assert_same([], EstimateForm::toInput($form + ['ai_speedup' => '30'] + $row('40', '400', 'traditional'))['errors']);
    },
    'FP unadjusted total and LOC are accepted' => function (): void {
        $fp = EstimateForm::toInput(['build_category' => 'traditional', 'size_method' => 'fp', 'fp_unadjusted' => '250', 'rate_low' => '60']);
        assert_same(['unadjusted' => 250.0], $fp['input']['size']['fp']);
        $loc = EstimateForm::toInput(['build_category' => 'traditional', 'size_method' => 'loc', 'kloc' => '12.5', 'rate_low' => '60']);
        assert_same(12.5, $loc['input']['size']['loc']['kloc']);
        assert_same('required', EstimateForm::toInput(['build_category' => 'traditional', 'size_method' => 'loc', 'rate_low' => '60'])['errors']['kloc']);
    },
];
