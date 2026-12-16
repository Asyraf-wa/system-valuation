<?php

declare(strict_types=1);

use SystemValuation\Sizing\UseCasePoints;
use SystemValuation\Trace;

// Oracle: the 71 real projects in the Silhavy UCP benchmark (docs/REFERENCES.md [19]),
// whose UAW and UUCW were "computed by using UCP equation" by the dataset authors.
// Karner's own worked example could not be obtained, so this is the strongest
// independent check of the actor and use case weights.
$csv = dirname(__DIR__) . '/data/raw/ucp-silhavy/UCP_Dataset.csv';
$rows = [];
if (($fh = fopen($csv, 'r')) !== false) {
    $header = fgetcsv($fh, 0, ';', '"', '');
    while (($r = fgetcsv($fh, 0, ';', '"', '')) !== false) {
        $rows[] = array_combine($header, $r);
    }
    fclose($fh);
}
$int = static fn (string $v): int => $v === '' ? 0 : (int) $v;        // project 9 leaves one count blank (= 0)
$num = static fn (string $v): float => (float) str_replace(',', '.', $v);

$stepResult = static function (Trace $t, string $step): mixed {
    foreach ($t->steps() as $s) {
        if ($s['step'] === $step) {
            return $s['result'];
        }
    }
    throw new AssertionFailed("trace has no $step");
};

return [
    'Silhavy data loaded (71 projects)' => function () use ($rows): void {
        assert_same(71, count($rows));
    },
    'UAW, UUCW and UCP match all 71 Silhavy projects' => function () use ($rows, $int, $num, $stepResult): void {
        foreach ($rows as $r) {
            $t = new Trace();
            $w = [];
            $ucp = UseCasePoints::calculate([
                'actors' => ['simple' => $int($r['Simple Actors']), 'average' => $int($r['Average Actors']), 'complex' => $int($r['Complex Actors'])],
                'use_cases' => ['simple' => $int($r['Simple UC']), 'average' => $int($r['Average UC']), 'complex' => $int($r['Complex UC'])],
                'tcf' => $num($r['TCF']),
                'ecf' => $num($r['ECF']),
            ], $t, $w);
            $id = "project {$r['Project_No']}:";
            assert_same((int) $r['UAW'], $stepResult($t, 'size.ucp.uaw'), "$id UAW");
            assert_same((int) $r['UUCW'], $stepResult($t, 'size.ucp.uucw'), "$id UUCW");
            assert_near(((int) $r['UAW'] + (int) $r['UUCW']) * $num($r['TCF']) * $num($r['ECF']), $ucp, 1e-12, 0, "$id UCP");
            assert_same([], $w, $id);
        }
    },
    'Cohn (2004) Table 6.8 ratings give ECF 0.875' => function () use ($stepResult): void {
        // Cohn's draft chapter [21]: EFactor = 17.5. 1.4 - 0.03 * 17.5 = 0.875; the chapter prints 0.89.
        $t = new Trace();
        $w = [];
        UseCasePoints::calculate([
            'actors' => [], 'use_cases' => ['simple' => 12, 'average' => 8, 'complex' => 8],
            'tcf' => 1.0,
            'environmental_factors' => ['E1' => 3, 'E2' => 4, 'E3' => 4, 'E4' => 4, 'E5' => 5, 'E6' => 1, 'E7' => 0, 'E8' => 2],
        ], $t, $w);
        assert_same(260, $stepResult($t, 'size.ucp.uucw'), 'UUCW (Cohn Table 6.2)');
        assert_same(0.875, $stepResult($t, 'size.ucp.ecf'));
    },
    'Cohn (2004) Table 6.6 ratings: TFactor 39 with T2 weight 1 (Cohn uses 2 and gets 42)' => function (): void {
        // Cohn's table lists T13 with rating 0 but impact 1; his total of 42 needs rating 1, so 1 is used.
        // With Cohn's T2 weight of 2 the same ratings give 42; with weight 1 (Karner, per [20]) they give 39.
        $t = new Trace();
        $w = [];
        UseCasePoints::calculate([
            'actors' => [], 'use_cases' => ['simple' => 1], 'ecf' => 1.0,
            'technical_factors' => [3, 3, 3, 2, 0, 0, 4, 2, 5, 5, 5, 3, 1],
        ], $t, $w);
        assert_same(39.0, $t->steps()[2]['inputs']['sum']);
    },
];
