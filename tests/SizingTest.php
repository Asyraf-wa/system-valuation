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
    'UCP factors by code or name equal the list form' => function (): void {
        $w = [];
        $list = UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 2],
            'technical_factors' => [5, 4, 3, 2, 1, 0, 1, 2, 3, 4, 5, 0, 2],
            'environmental_factors' => [4, 1, 5, 2, 3, 4, 0, 5]], new Trace(), $w);
        $keyed = UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 2],
            'technical_factors' => ['T1' => 5, 'T2' => 4, 'T3' => 3, 'T4' => 2, 'T5' => 1, 'T6' => 0, 'T7' => 1, 'T8' => 2, 'T9' => 3, 'T10' => 4, 'T11' => 5, 'T12' => 0, 'T13' => 2],
            'environmental_factors' => ['familiar_with_process' => 4, 'application_experience' => 1, 'object_oriented_experience' => 5,
                'lead_analyst_capability' => 2, 'motivation' => 3, 'stable_requirements' => 4, 'part_time_staff' => 0, 'difficult_language' => 5]], new Trace(), $w);
        assert_near($list, $keyed);
        assert_same([], $w);
    },
    'UCP partial factor object warns and defaults the rest to 3' => function (): void {
        $w = [];
        $ucp = UseCasePoints::calculate(['actors' => [], 'use_cases' => ['simple' => 2],
            'technical_factors' => ['T1' => 5], 'ecf' => 1.0], new Trace(), $w);
        assert_near(10 * (0.6 + 0.01 * (14 * 3 + 2 * 2)), $ucp);
        assert_same(['ratings_partial_default'], warning_codes($w));
    },
    'UCP direct TCF/ECF and their validation' => function (): void {
        $w = [];
        assert_near(10 * 1.1 * 0.9, UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 1], 'tcf' => 1.1, 'ecf' => 0.9], new Trace(), $w));
        assert_throws(ValidationException::class, fn () => UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 1], 'tcf' => 2.0], new Trace(), $w), 'tcf');
        assert_throws(ValidationException::class, fn () => UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 1], 'tcf' => 1.0, 'technical_factors' => array_fill(0, 13, 3)], new Trace(), $w), 'not both');
        assert_throws(ValidationException::class, fn () => UseCasePoints::calculate(['actors' => [], 'use_cases' => ['average' => 1], 'technical_factors' => ['T99' => 1]], new Trace(), $w), 'not a known factor');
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
    'UCP named lists give the counts and appear in the trace' => function (): void {
        $w = [];
        $t = new Trace();
        $ucp = UseCasePoints::calculate([
            'actor_list' => [['name' => 'Student', 'type' => 'complex'], ['name' => 'E-mail service', 'type' => 'simple']],
            'use_case_list' => [['name' => 'Log in', 'type' => 'simple'], ['name' => ' Book a room ', 'type' => 'average']],
        ], $t, $w);
        $named = UseCasePoints::calculate([
            'actors' => ['simple' => 1, 'complex' => 1], 'use_cases' => ['simple' => 1, 'average' => 1],
        ], new Trace(), $w);
        assert_near($named, $ucp);
        $steps = array_column($t->steps(), null, 'step');
        assert_same(['simple' => ['E-mail service'], 'average' => [], 'complex' => ['Student']], $steps['size.ucp.uaw']['inputs']['names']);
        assert_same(['Book a room'], $steps['size.ucp.uucw']['inputs']['names']['average'], 'names are trimmed');
        assert_same(1, $steps['size.ucp.uucw']['inputs']['average']);
    },
    'UCP named lists must agree with counts and use known types' => function (): void {
        $w = [];
        assert_throws(ValidationException::class, fn () => UseCasePoints::calculate([
            'use_cases' => ['simple' => 2], 'use_case_list' => [['name' => 'Log in', 'type' => 'simple']],
        ], new Trace(), $w), 'does not match');
        $e = assert_throws(ValidationException::class, fn () => UseCasePoints::calculate([
            'actor_list' => [['name' => '', 'type' => 'complex'], ['name' => 'Admin', 'type' => 'huge']],
            'use_case_list' => 'Log in',
        ], new Trace(), $w));
        $all = implode('; ', $e->errors);
        foreach (['actor_list[0].name', 'actor_list[1].type', 'use_case_list must be a list'] as $needle) {
            assert_true(str_contains($all, $needle), "error for $needle: $all");
        }
    },
    'LOC rejects bad scc' => function (): void {
        $w = [];
        assert_throws(ValidationException::class, fn () => Loc::calculate(['scc' => [['Name' => 'PHP']]], new Trace(), $w));
    },
];
