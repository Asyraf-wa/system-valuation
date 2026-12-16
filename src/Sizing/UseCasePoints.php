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
 */
final class UseCasePoints
{
    public const ACTOR_WEIGHTS = ['simple' => 1, 'average' => 2, 'complex' => 3];
    public const USE_CASE_WEIGHTS = ['simple' => 5, 'average' => 10, 'complex' => 15];
    /** Technical factors T1..T13. */
    public const TCF_WEIGHTS = [2, 1, 1, 1, 1, 0.5, 0.5, 2, 1, 1, 1, 1, 1];
    /** Environmental factors E1..E8. */
    public const ECF_WEIGHTS = [1.5, 0.5, 1, 0.5, 1, 2, -1, -1];
    private const SOURCE = '[4] Karner (1993)';

    /**
     * @param array<string, mixed> $in size.ucp from the input document
     * @param list<array<string, mixed>> $warnings
     */
    public static function calculate(array $in, Trace $trace, array &$warnings): float
    {
        $e = new Errors();
        $actors = self::weighted($in['actors'] ?? null, self::ACTOR_WEIGHTS, 'size.ucp.actors', $e);
        $useCases = self::weighted($in['use_cases'] ?? null, self::USE_CASE_WEIGHTS, 'size.ucp.use_cases', $e);
        $tcfRatings = self::ratings($in['technical_factors'] ?? null, 13, 'size.ucp.technical_factors', $e, $warnings);
        $ecfRatings = self::ratings($in['environmental_factors'] ?? null, 8, 'size.ucp.environmental_factors', $e, $warnings);
        if ($useCases['total'] === 0) {
            $e->add('size.ucp.use_cases must contain at least one use case');
        }
        $e->throwIfAny();

        $tFactor = self::dot(self::TCF_WEIGHTS, $tcfRatings);
        $eFactor = self::dot(self::ECF_WEIGHTS, $ecfRatings);
        $tcf = 0.6 + 0.01 * $tFactor;
        $ecf = 1.4 - 0.03 * $eFactor;
        $ucp = ($actors['total'] + $useCases['total']) * $tcf * $ecf;

        $trace->add('size.ucp.uaw', 'UAW = 1*simple + 2*average + 3*complex actors', $actors['counts'], $actors['total'], self::SOURCE);
        $trace->add('size.ucp.uucw', 'UUCW = 5*simple + 10*average + 15*complex use cases', $useCases['counts'], $useCases['total'], self::SOURCE);
        $trace->add('size.ucp.tcf', 'TCF = 0.6 + 0.01 * sum(Wi * Ti)', ['ratings' => $tcfRatings, 'sum' => $tFactor], round($tcf, 4), self::SOURCE);
        $trace->add('size.ucp.ecf', 'ECF = 1.4 - 0.03 * sum(Wi * Ei)', ['ratings' => $ecfRatings, 'sum' => $eFactor], round($ecf, 4), self::SOURCE);
        $trace->add('size.ucp.total', 'UCP = (UAW + UUCW) * TCF * ECF', [], round($ucp, 2), self::SOURCE);

        return $ucp;
    }

    /**
     * @param array<string, int> $weights
     * @return array{counts: array<string, int>, total: int}
     */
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
     * Ratings 0..5. Missing ratings default to 3 for every factor (Karner: TCF is about 1).
     *
     * @param list<array<string, mixed>> $warnings
     * @return list<int>
     */
    private static function ratings(mixed $in, int $n, string $path, Errors $e, array &$warnings): array
    {
        if ($in === null) {
            Warnings::add($warnings, 'ratings_default', ['field' => $path]);
            return array_fill(0, $n, 3);
        }
        if (!is_array($in) || !array_is_list($in) || count($in) !== $n) {
            $e->add("$path must be a list of $n ratings from 0 to 5");
            return array_fill(0, $n, 3);
        }
        foreach ($in as $i => $r) {
            if (!is_int($r) || $r < 0 || $r > 5) {
                $e->add("$path[$i] must be an integer from 0 to 5");
            }
        }
        return array_map(static fn ($r) => is_int($r) ? $r : 3, $in);
    }

    /**
     * @param list<int|float> $w
     * @param list<int> $r
     */
    private static function dot(array $w, array $r): float
    {
        $sum = 0.0;
        foreach ($w as $i => $wi) {
            $sum += $wi * $r[$i];
        }
        return $sum;
    }
}
