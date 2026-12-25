<?php

declare(strict_types=1);

namespace SystemValuation\Estimation;

use SystemValuation\Stats\Random;
use SystemValuation\Trace;

/**
 * Cost = effort_hours * rate * (1 + overhead) + AI costs + extra costs, simulated with a
 * seeded Monte Carlo so that uncertainty in effort and rate combine.
 */
final class CostEstimator
{
    /** Costs outside the development hours, each a fixed amount in RM. Overhead is not added to them. */
    public const EXTRAS = ['deployment', 'training', 'uat', 'warranty', 'other'];

    /**
     * @param array{mu: float, sigma: float} $effort
     * @param array{0: float, 1: float} $rate RM per hour, low and high (uniform between)
     * @param array{subscription_myr: float, token_myr: float} $ai
     * @param array<string, float> $extras RM by EXTRAS key
     * @return array{low: float, median: float, high: float, mean: float, ai_myr: float, extras_myr: float}
     */
    public static function estimate(
        array $effort,
        array $rate,
        float $overhead,
        array $ai,
        float $confidence,
        Random $random,
        int $iterations,
        Trace $trace,
        array $extras = [],
    ): array {
        $aiCost = $ai['subscription_myr'] + $ai['token_myr'];
        $trace->add('cost.ai', 'ai_myr = subscription + tokens', $ai, round($aiCost, 2), null);
        $extraCost = (float) array_sum($extras);
        if ($extras !== []) {
            $trace->add('cost.extras', 'extras_myr = sum of the extra costs', $extras, round($extraCost, 2), null);
        }

        $samples = [];
        for ($i = 0; $i < $iterations; $i++) {
            $hours = exp($effort['mu'] + $effort['sigma'] * $random->normal());
            $r = $rate[0] + ($rate[1] - $rate[0]) * $random->uniform();
            $samples[] = $hours * $r * (1 + $overhead) + $aiCost + $extraCost;
        }
        sort($samples);
        $tail = (1 - $confidence) / 2;
        $result = [
            'low' => Random::quantile($samples, $tail),
            'median' => Random::quantile($samples, 0.5),
            'high' => Random::quantile($samples, 1 - $tail),
            'mean' => array_sum($samples) / $iterations,
            'ai_myr' => $aiCost,
            'extras_myr' => $extraCost,
        ];

        $trace->add(
            'cost.simulation',
            'cost = exp(mu + sigma*Z) * U(rate_low, rate_high) * (1 + overhead) + ai_myr + extras_myr; quantiles of the samples',
            [
                'rate_myr_hour' => ['low' => $rate[0], 'high' => $rate[1]],
                'overhead' => $overhead,
                'iterations' => $iterations,
                'seed' => $random->seed,
                'confidence' => $confidence,
            ],
            array_map(static fn (float $v) => round($v), array_diff_key($result, ['ai_myr' => 0, 'extras_myr' => 0])),
            null,
        );

        return $result;
    }
}
