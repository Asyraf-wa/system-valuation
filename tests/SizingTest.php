<?php

declare(strict_types=1);

use SystemValuation\Sizing\FunctionPoints;
use SystemValuation\Sizing\Loc;
use SystemValuation\Sizing\UseCasePoints;
use SystemValuation\Trace;
use SystemValuation\ValidationException;

return [
    'UCP follows Karner weights' => function (): void {
        $w = [];
        $ucp = UseCasePoints::calculate([
            'actors' => ['simple' => 1, 'average' => 1, 'complex' => 1],          // UAW = 6
            'use_cases' => ['simple' => 1, 'average' => 1, 'complex' => 1],       // UUCW = 30
            'technical_factors' => array_fill(0, 13, 0),                          // TCF = 0.6
            'environmental_factors' => array_fill(0, 8, 0),                       // ECF = 1.4
        ], new Trace(), $w);
        assert_near(36 * 0.6 * 1.4, $ucp);
        assert_same([], $w);
    },
    'UCP max technical factors' => function (): void {
        $w = [];
        $ucp = UseCasePoints::calculate([
            'actors' => [], 'use_cases' => ['average' => 1],
            'technical_factors' => array_fill(0, 13, 5),                          // sum W = 14 -> TCF = 1.3
            'environmental_factors' => array_fill(0, 8, 5),                       // sum W = 4.5 -> ECF = 0.725
        ], new Trace(), $w);
        assert_near(10 * 1.3 * 0.725, $ucp);
    },
    'UCP missing factors default to 3 with warnings' => function (): void {
        $w = [];
        $ucp = UseCasePoints::calculate(['actors' => [], 'use_cases' => ['simple' => 2]], new Trace(), $w);
        assert_near(10 * (0.6 + 0.42) * (1.4 - 0.405), $ucp);
        assert_same(['ratings_default', 'ratings_default'], warning_codes($w));
    },
    'UCP rejects bad input and lists all errors' => function (): void {
        $w = [];
        $e = assert_throws(ValidationException::class, fn () => UseCasePoints::calculate([
            'actors' => ['simple' => -1], 'use_cases' => [],
            'technical_factors' => [1, 2], 'environmental_factors' => array_fill(0, 8, 9),
        ], new Trace(), $w));
        assert_true(count($e->errors) >= 4, 'expected at least 4 errors, got ' . count($e->errors));
    },
    'FP uses IFPUG weights' => function (): void {
        $fp = FunctionPoints::calculate([
            'ilf' => ['low' => 1, 'average' => 1, 'high' => 1],   // 32
            'eif' => ['low' => 1, 'average' => 1, 'high' => 1],   // 22
            'ei' => ['low' => 1, 'average' => 1, 'high' => 1],    // 13
            'eo' => ['low' => 1, 'average' => 1, 'high' => 1],    // 16
            'eq' => ['low' => 1, 'average' => 1, 'high' => 1],    // 13
        ], new Trace());
        assert_same(96.0, $fp);
    },
    'FP accepts unadjusted total' => function (): void {
        assert_same(250.0, FunctionPoints::calculate(['unadjusted' => 250], new Trace()));
    },
    'FP rejects empty counts' => function (): void {
        assert_throws(ValidationException::class, fn () => FunctionPoints::calculate([], new Trace()), 'at least one');
    },
    'LOC from kloc warns it is post-hoc' => function (): void {
        $w = [];
        assert_same(12.5, Loc::calculate(['kloc' => 12.5], new Trace(), $w));
        assert_same(['loc_after_code'], warning_codes($w));
    },
    'LOC from scc JSON (list and languageSummary)' => function (): void {
        $w = [];
        $scc = [['Name' => 'PHP', 'Code' => 8000], ['Name' => 'JavaScript', 'Code' => 2000]];
        assert_near(10.0, Loc::calculate(['scc' => $scc], new Trace(), $w));
        assert_near(10.0, Loc::calculate(['scc' => ['languageSummary' => $scc]], new Trace(), $w));
    },
    'LOC rejects bad scc' => function (): void {
        $w = [];
        assert_throws(ValidationException::class, fn () => Loc::calculate(['scc' => [['Name' => 'PHP']]], new Trace(), $w));
    },
];
