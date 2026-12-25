<?php

declare(strict_types=1);

use SystemValuation\Model\ModelRepository;
use SystemValuation\Valuator;

// Expected values are computed independently in Python (research/crosscheck.py).
$valuator = new Valuator(ModelRepository::default());
$tests = [];
foreach (load_json(__DIR__ . '/fixtures/crosscheck.json') as $case) {
    $tests["PHP matches Python: {$case['name']}"] = function () use ($valuator, $case): void {
        $out = $valuator->run($case['input']);
        $exp = $case['expected'];
        assert_near($exp['size'], $out['size']['value'], 0, 0.006, 'size');
        foreach (['low', 'median', 'high'] as $k) {
            assert_near($exp['effort_hours'][$k], $out['effort_hours'][$k], 0, 0.51, "effort $k");
        }
        if (isset($exp['value_myr'])) {
            foreach (['low', 'mid', 'high'] as $k) {
                assert_near($exp['value_myr'][$k], $out['value_myr'][$k], 0, 0.51, "value $k");
            }
            assert_near($exp['value_myr']['cash_mid'], $out['value_myr']['cash']['mid'], 0, 0.51, 'cash value');
        }
    };
}
return $tests;
