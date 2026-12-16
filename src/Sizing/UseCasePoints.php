<?php

declare(strict_types=1);

namespace SystemValuation\Sizing;

use SystemValuation\Errors;
use SystemValuation\Trace;
use SystemValuation\Warnings;

/**
 * Use Case Points, as described by Karner (1993), docs/REFERENCES.md [4].
 *
 * UCP = (UAW + UUCW) * TCF * ECF
 *
 * Karner's original report could not be obtained. The weights follow the
 * sources that agree with each other: actor and use case weights are confirmed
 * by all 71 projects of the Silhavy dataset [19] (tests/UcpSilhavyTest.php);
 * factor weights match Nassif et al. [20]. A 2004 draft chapter by Cohn [21]
 * uses different actor weights (5/10/15) and T2 = 2, which we do not follow.
 *
 * Factor ratings may be a list in the order below, or an object keyed by code
 * (T1..T13, E1..E8). The order of environmental factors differs between
 * sources, so the keyed form is safer.
 */
final class UseCasePoints
{
    public const ACTOR_WEIGHTS = ['simple' => 1, 'average' => 2, 'complex' => 3];
    public const USE_CASE_WEIGHTS = ['simple' => 5, 'average' => 10, 'complex' => 15];
    /** Technical factors: code => [name, weight]. */
    public const TECHNICAL_FACTORS = [
        'T1' => ['distributed_system', 2],
        'T2' => ['performance_objectives', 1],
        'T3' => ['end_user_efficiency', 1],
        'T4' => ['complex_internal_processing', 1],
        'T5' => ['reusable_code', 1],
        'T6' => ['easy_to_install', 0.5],
        'T7' => ['easy_to_use', 0.5],
        'T8' => ['portable', 2],
        'T9' => ['easy_to_change', 1],
        'T10' => ['concurrent', 1],
        'T11' => ['special_security', 1],
        'T12' => ['third_party_access', 1],
        'T13' => ['special_user_training', 1],
    ];
    /** Environmental factors: code => [name, weight]. */
    public const ENVIRONMENTAL_FACTORS = [
        'E1' => ['familiar_with_process', 1.5],
        'E2' => ['application_experience', 0.5],
        'E3' => ['object_oriented_experience', 1],
        'E4' => ['lead_analyst_capability', 0.5],
        'E5' => ['motivation', 1],
        'E6' => ['stable_requirements', 2],
        'E7' => ['part_time_staff', -1],
        'E8' => ['difficult_language', -1],
    ];
    public const TCF_RANGE = [0.6, 1.3];
    public const ECF_RANGE = [0.425, 1.7];
    private const SOURCE = '[4] Karner (1993)';

    /**
     * @param array<string, mixed> $in size.ucp from the input document
     * @param list<array<string, mixed>> $warnings
     */
    public static function calculate(array $in, Trace $trace, array &$warnings): float
    {
        $e = new Errors();
        $actorNames = self::listed($in, 'actor_list', 'actors', $e);
        $useCaseNames = self::listed($in, 'use_case_list', 'use_cases', $e);
        $actors = self::weighted($in['actors'] ?? null, self::ACTOR_WEIGHTS, 'size.ucp.actors', $e);
        $useCases = self::weighted($in['use_cases'] ?? null, self::USE_CASE_WEIGHTS, 'size.ucp.use_cases', $e);
        $tcf = self::factor($in, 'tcf', 'technical_factors', self::TECHNICAL_FACTORS, self::TCF_RANGE, 0.6, 0.01, $e, $warnings);
        $ecf = self::factor($in, 'ecf', 'environmental_factors', self::ENVIRONMENTAL_FACTORS, self::ECF_RANGE, 1.4, -0.03, $e, $warnings);
        if ($useCases['total'] === 0) {
            $e->add('size.ucp.use_cases must contain at least one use case');
        }
        $e->throwIfAny();

        $ucp = ($actors['total'] + $useCases['total']) * $tcf['value'] * $ecf['value'];

        $trace->add('size.ucp.uaw', 'UAW = 1*simple + 2*average + 3*complex actors', $actors['counts'] + ($actorNames !== null ? ['names' => $actorNames] : []), $actors['total'], self::SOURCE);
        $trace->add('size.ucp.uucw', 'UUCW = 5*simple + 10*average + 15*complex use cases', $useCases['counts'] + ($useCaseNames !== null ? ['names' => $useCaseNames] : []), $useCases['total'], self::SOURCE);
        $trace->add('size.ucp.tcf', $tcf['formula'], $tcf['inputs'], round($tcf['value'], 4), self::SOURCE);
        $trace->add('size.ucp.ecf', $ecf['formula'], $ecf['inputs'], round($ecf['value'], 4), self::SOURCE);
        $trace->add('size.ucp.total', 'UCP = (UAW + UUCW) * TCF * ECF', [], round($ucp, 2), self::SOURCE);

        return $ucp;
    }

    /**
     * TCF or ECF, from a value given directly or from factor ratings.
     *
     * @param array<string, mixed> $in
     * @param array<string, array{0: string, 1: int|float}> $factors
     * @param array{0: float, 1: float} $range
     * @param list<array<string, mixed>> $warnings
     * @return array{value: float, formula: string, inputs: array<string, mixed>}
     */
    private static function factor(array $in, string $key, string $listKey, array $factors, array $range, float $base, float $step, Errors $e, array &$warnings): array
    {
        $name = strtoupper($key);
        if (array_key_exists($key, $in)) {
            if (array_key_exists($listKey, $in)) {
                $e->add("size.ucp: give either $key or $listKey, not both");
            }
            $v = $in[$key];
            if (!(is_int($v) || is_float($v)) || $v < $range[0] || $v > $range[1]) {
                $e->add("size.ucp.$key must be a number from {$range[0]} to {$range[1]}");
                $v = 1.0;
            }
            return ['value' => (float) $v, 'formula' => "$name given directly", 'inputs' => []];
        }
        $ratings = self::ratings($in[$listKey] ?? null, $factors, "size.ucp.$listKey", $e, $warnings);
        $sum = 0.0;
        foreach ($factors as $code => [, $w]) {
            $sum += $w * $ratings[$code];
        }
        $op = $step < 0 ? '-' : '+';
        return [
            'value' => $base + $step * $sum,
            'formula' => sprintf('%s = %s %s %s * sum(Wi * rating_i)', $name, $base, $op, abs($step)),
            'inputs' => ['ratings' => $ratings, 'sum' => $sum],
        ];
    }

    /**
     * @param array<string, int> $weights
     * @return array{counts: array<string, int>, total: int}
     */
    /**
     * Optional named list (e.g. actor_list: [{name: "Student", type: "complex"}, ...]), so a report can
     * show what was counted. When the matching counts are also given, they must agree with the list;
     * when they are missing, they are taken from the list. Returns names grouped by level, or null.
     *
     * @param array<string, mixed> $in size.ucp, updated in place with counts from the list
     * @return array<string, list<string>>|null
     */
    private static function listed(array &$in, string $listKey, string $countKey, Errors $e): ?array
    {
        if (!array_key_exists($listKey, $in)) {
            return null;
        }
        $path = "size.ucp.$listKey";
        if (!is_array($in[$listKey]) || !array_is_list($in[$listKey])) {
            $e->add("$path must be a list of {name, type}");
            return null;
        }
        $names = array_fill_keys(array_keys(self::ACTOR_WEIGHTS), []);
        foreach ($in[$listKey] as $i => $item) {
            $name = is_array($item) ? ($item['name'] ?? null) : null;
            $type = is_array($item) ? ($item['type'] ?? null) : null;
            if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 200) {
                $e->add("{$path}[$i].name must be text of 1 to 200 characters");
                continue;
            }
            if (!is_string($type) || !isset($names[$type])) {
                $e->add("{$path}[$i].type must be one of simple, average, complex");
                continue;
            }
            $names[$type][] = trim($name);
        }
        $counts = array_map('count', $names);
        if (!isset($in[$countKey])) {
            $in[$countKey] = $counts;
        } elseif (is_array($in[$countKey])) {
            foreach ($counts as $level => $n) {
                if ((int) ($in[$countKey][$level] ?? 0) !== $n) {
                    $e->add("size.ucp.$countKey.$level does not match $path ($n)");
                }
            }
        }
        return $names;
    }

    private static function weighted(mixed $in, array $weights, string $path, Errors $e): array
    {
        if (!is_array($in)) {
            $e->add("$path must be an object {simple, average, complex}");
            $in = [];
        }
        $counts = [];
        $total = 0;
        foreach ($weights as $level => $w) {
            $counts[$level] = $e->count($in[$level] ?? 0, "$path.$level");
            $total += $w * $counts[$level];
        }
        return ['counts' => $counts, 'total' => $total];
    }

    /**
     * Ratings 0..5 keyed by factor code. A list is read in the documented
     * order; an object may use codes (T1) or names (distributed_system).
     * Missing ratings default to 3 (average) with a warning.
     *
     * @param array<string, array{0: string, 1: int|float}> $factors
     * @param list<array<string, mixed>> $warnings
     * @return array<string, int>
     */
    private static function ratings(mixed $in, array $factors, string $path, Errors $e, array &$warnings): array
    {
        $codes = array_keys($factors);
        $out = array_fill_keys($codes, 3);
        if ($in === null) {
            Warnings::add($warnings, 'ratings_default', ['field' => $path]);
            return $out;
        }
        if (!is_array($in)) {
            $e->add("$path must be a list of " . count($codes) . ' ratings or an object keyed by factor code');
            return $out;
        }
        if (array_is_list($in)) {
            if (count($in) !== count($codes)) {
                $e->add("$path must be a list of " . count($codes) . ' ratings from 0 to 5');
                return $out;
            }
            $in = array_combine($codes, $in);
        } else {
            $byName = [];
            foreach ($factors as $code => [$name]) {
                $byName[$name] = $code;
            }
            $keyed = [];
            foreach ($in as $k => $v) {
                $code = isset($factors[$k]) ? $k : ($byName[$k] ?? null);
                if ($code === null) {
                    $e->add("$path.$k is not a known factor");
                    continue;
                }
                $keyed[$code] = $v;
            }
            $missing = array_values(array_diff($codes, array_keys($keyed)));
            if ($missing !== []) {
                Warnings::add($warnings, 'ratings_partial_default', ['field' => $path, 'factors' => implode(', ', $missing)]);
            }
            $in = $keyed;
        }
        foreach ($in as $code => $r) {
            if (!is_int($r) || $r < 0 || $r > 5) {
                $e->add("$path.$code must be an integer from 0 to 5");
                continue;
            }
            $out[$code] = $r;
        }
        return $out;
    }
}
