<?php

declare(strict_types=1);

namespace SystemValuation\Value;

use SystemValuation\Errors;
use SystemValuation\Trace;
use SystemValuation\Warnings;

/**
 * Value to the client: present value of the yearly benefits the user states.
 * The tool only computes; the benefit figures are the user's assumptions.
 * cash_share says how much of a benefit becomes real money for the client (overtime, hiring or
 * spending avoided, new income). Only that part, "cash", supports a price.
 */
final class ValueEstimator
{
    public const DEFAULT_YEARS = 3;
    public const DEFAULT_DISCOUNT_RATE = 0.08;
    public const BENEFIT_TYPES = ['time_saving', 'revenue', 'cost_reduction', 'other'];

    /**
     * @param array<string, mixed> $in the "value" object of the input
     * @param list<array<string, mixed>> $warnings
     * @return array{low: float, mid: float, high: float, cash: array{low: float, mid: float, high: float}, yearly: array{0: float, 1: float}, years: int, discount_rate: float}
     */
    public static function estimate(array $in, Trace $trace, array &$warnings): array
    {
        $e = new Errors();
        $benefits = $in['benefits'] ?? null;
        if (!is_array($benefits) || !array_is_list($benefits) || $benefits === []) {
            $e->add('value.benefits must be a non-empty list');
            $benefits = [];
        }

        $yearLow = 0.0;
        $yearHigh = 0.0;
        $cashLow = 0.0;
        $cashHigh = 0.0;
        $items = [];
        foreach ($benefits as $i => $b) {
            $path = "value.benefits[$i]";
            if (!is_array($b) || !in_array($b['type'] ?? null, self::BENEFIT_TYPES, true)) {
                $e->add("$path.type must be one of " . implode(', ', self::BENEFIT_TYPES));
                continue;
            }
            if ($b['type'] === 'time_saving') {
                [$hLow, $hHigh] = $e->range($b['hours_per_year'] ?? null, "$path.hours_per_year");
                [$rLow, $rHigh] = $e->range($b['rate_myr_hour'] ?? null, "$path.rate_myr_hour");
                $low = $hLow * $rLow;
                $high = $hHigh * $rHigh;
            } else {
                [$low, $high] = $e->range($b['myr_per_year'] ?? null, "$path.myr_per_year");
            }
            $share = $b['cash_share'] ?? null;
            if ($share === null) {
                $share = 1.0;
                if ($b['type'] === 'time_saving') {
                    Warnings::add($warnings, 'cash_share_default');
                }
            } elseif (!(is_int($share) || is_float($share)) || $share < 0 || $share > 1) {
                $e->add("$path.cash_share must be a number from 0 to 1");
                $share = 0.0;
            }
            $yearLow += $low;
            $yearHigh += $high;
            $cashLow += $low * $share;
            $cashHigh += $high * $share;
            $items[] = ['type' => $b['type'], 'low' => $low, 'high' => $high, 'cash_share' => $share];
        }

        $years = $in['years'] ?? null;
        if ($years === null) {
            $years = self::DEFAULT_YEARS;
            Warnings::add($warnings, 'value_years_default', ['years' => self::DEFAULT_YEARS]);
        } elseif (!is_int($years) || $years < 1 || $years > 30) {
            $e->add('value.years must be an integer from 1 to 30');
            $years = 1;
        }
        $rate = $in['discount_rate'] ?? null;
        if ($rate === null) {
            $rate = self::DEFAULT_DISCOUNT_RATE;
            Warnings::add($warnings, 'value_rate_default', ['rate' => self::DEFAULT_DISCOUNT_RATE]);
        } elseif (!(is_int($rate) || is_float($rate)) || $rate < 0 || $rate >= 1) {
            $e->add('value.discount_rate must be a number from 0 to below 1');
            $rate = 0.0;
        }
        $e->throwIfAny();

        $factor = 0.0;
        for ($t = 1; $t <= $years; $t++) {
            $factor += 1 / (1 + $rate) ** $t;
        }
        $result = [
            'low' => $yearLow * $factor,
            'mid' => ($yearLow + $yearHigh) / 2 * $factor,
            'high' => $yearHigh * $factor,
            'cash' => ['low' => $cashLow * $factor, 'mid' => ($cashLow + $cashHigh) / 2 * $factor, 'high' => $cashHigh * $factor],
            'yearly' => [$yearLow, $yearHigh],
            'years' => $years,
            'discount_rate' => (float) $rate,
        ];

        $trace->add('value.yearly', 'yearly benefit = sum of stated benefits (time saving = hours * rate)', ['benefits' => $items], ['low' => round($yearLow), 'high' => round($yearHigh)], null);
        $trace->add(
            'value.present',
            'value = yearly benefit * sum_{t=1..years} 1 / (1 + discount_rate)^t',
            ['years' => $years, 'discount_rate' => $rate, 'annuity_factor' => round($factor, 4)],
            ['low' => round($result['low']), 'mid' => round($result['mid']), 'high' => round($result['high'])],
            null,
        );
        if ($cashLow !== $yearLow || $cashHigh !== $yearHigh) {
            $trace->add(
                'value.cash',
                'cash value = sum(yearly benefit * cash_share) * annuity factor',
                ['yearly_cash' => ['low' => round($cashLow), 'high' => round($cashHigh)]],
                array_map(static fn (float $v): float => round($v), $result['cash']),
                null,
            );
        }
        return $result;
    }
}
