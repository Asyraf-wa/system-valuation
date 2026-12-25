<?php

declare(strict_types=1);

namespace SystemValuation\Estimation;

use SystemValuation\Model\Model;
use SystemValuation\Stats\Normal;
use SystemValuation\Trace;
use SystemValuation\Warnings;

/**
 * Effort as a lognormal distribution:
 * ln(effort) ~ Normal(a + b*ln(size) + ln(multiplier), sigma^2 + extra_sigma^2).
 */
final class EffortEstimator
{
    /**
     * @param list<array<string, mixed>> $warnings
     * @param list<array{size: float, hours: float, build_category: string}> $ownProjects
     * @return array{mu: float, sigma: float, low: float, median: float, high: float}
     */
    public static function estimate(
        Model $model,
        float $size,
        string $buildCategory,
        ?float $multiplierOverride,
        float $confidence,
        Trace $trace,
        array &$warnings,
        array $ownProjects = [],
    ): array {
        if ($model->validSizeRange !== null && ($size < $model->validSizeRange[0] || $size > $model->validSizeRange[1])) {
            Warnings::add($warnings, 'size_extrapolation', [
                'size' => round($size, 1),
                'min' => round($model->validSizeRange[0], 1),
                'max' => round($model->validSizeRange[1], 1),
                'unit' => $model->sizeUnit,
            ]);
        }

        $cat = $model->buildCategories[$buildCategory];
        if ($multiplierOverride !== null) {
            Warnings::add($warnings, 'effort_multiplier_input', ['multiplier' => round($multiplierOverride, 4), 'category' => $buildCategory]);
        }
        $multiplier = $multiplierOverride ?? $cat['effort_multiplier'];
        $n = count($ownProjects);
        $a = $n > 0 ? OwnProjects::intercept($ownProjects, $model, $trace, $warnings) : $model->a;
        $mu = $a + $model->b * log($size) + log($multiplier);
        $sigma = sqrt($model->sigma ** 2 * ($n > 0 ? 1 + 1 / $n : 1) + $cat['extra_sigma'] ** 2);

        $z = Normal::quantile(0.5 + $confidence / 2);
        $result = [
            'mu' => $mu,
            'sigma' => $sigma,
            'low' => exp($mu - $z * $sigma),
            'median' => exp($mu),
            'high' => exp($mu + $z * $sigma),
        ];

        $trace->add(
            'effort.model',
            'median_hours = exp(a) * size^b',
            ['model' => $model->key(), 'a' => $a, 'b' => $model->b, 'size' => round($size, 3), 'size_unit' => $model->sizeUnit],
            round(exp($a + $model->b * log($size)), 1),
            $n > 0 ? null : $model->dataset,
        );
        $trace->add(
            'effort.build_category',
            $n > 0
                ? 'median_hours *= multiplier; sigma = sqrt(sigma_model^2 * (1 + 1/n) + extra_sigma^2), n = own projects'
                : 'median_hours *= multiplier; sigma = sqrt(sigma_model^2 + extra_sigma^2)',
            [
                'build_category' => $buildCategory,
                'multiplier' => $multiplier,
                'multiplier_source' => $multiplierOverride === null ? 'model default (assumption, not data)' : 'input',
                'sigma_model' => $model->sigma,
                'extra_sigma' => $cat['extra_sigma'],
            ],
            ['median' => round($result['median'], 1), 'sigma' => round($sigma, 4)],
            null,
        );
        $trace->add(
            'effort.interval',
            'low/high = exp(mu -/+ z * sigma), z = Normal quantile of (1 + confidence) / 2',
            ['confidence' => $confidence, 'z' => round($z, 4)],
            ['low' => round($result['low'], 1), 'high' => round($result['high'], 1)],
            null,
        );

        return $result;
    }
}
