<?php

declare(strict_types=1);

use SystemValuation\Model\ModelRepository;
use SystemValuation\Valuator;

// research/evaluate.py predicts each local project with its own copy of the formulas.
// The engine must give the same size and median effort, or the accuracy page would describe a different tool.
return [
    'evaluation predictions match the engine (synthetic fixture)' => function (): void {
        $eval = load_json(__DIR__ . '/fixtures/evaluation-synthetic.json');
        assert_true($eval['synthetic'] === true, 'fixture is marked synthetic');
        $fh = fopen(__DIR__ . '/fixtures/local-synthetic.csv', 'r');
        $head = fgetcsv($fh, escape: '');
        $rows = [];
        while (($line = fgetcsv($fh, escape: '')) !== false) {
            $row = array_combine($head, $line);
            $rows[$row['project_id']] = $row;
        }
        fclose($fh);
        $valuator = new Valuator(ModelRepository::default());
        $checked = 0;
        foreach (array_slice($eval['methods']['ucp']['current']['predictions'], 0, 12) as $p) {
            $r = $rows[$p['id']];
            $ucp = ['actors' => [], 'use_cases' => []];
            foreach (['simple', 'average', 'complex'] as $lvl) {
                $ucp['actors'][$lvl] = (int) $r["actors_$lvl"];
                $ucp['use_cases'][$lvl] = (int) $r["usecases_$lvl"];
            }
            $out = $valuator->run(['schema' => 'system-valuation/input@0.1', 'project' => ['build_category' => $r['build_category']],
                'size' => ['method' => 'ucp', 'ucp' => $ucp], 'cost' => ['rate_myr_hour' => 50]]);
            assert_near($p['size'], $out['size']['value'], 0, 0.006, "{$p['id']} size");
            assert_near($p['predicted_hours'], $out['effort_hours']['median'], 0, 0.51, "{$p['id']} median hours");
            $checked++;
        }
        assert_same(12, $checked);
    },
];
