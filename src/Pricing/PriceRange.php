<?php

declare(strict_types=1);

namespace SystemValuation\Pricing;

use SystemValuation\Trace;
use SystemValuation\Warnings;

/**
 * Price range between a cost floor and a value ceiling. Defaults are
 * assumptions and are reported as warnings so users replace them.
 */
final class PriceRange
{
    public const DEFAULT_MARGIN = 0.2;
    public const DEFAULT_VALUE_CAPTURE = ['low' => 0.1, 'high' => 0.3];

    /**
     * @param array{low: float, median: float, high: float} $cost
     * @param array{low: float, mid: float, high: float}|null $value the cash part of the value to the client
     * @param array{0: float, 1: float} $capture
     * @param list<array<string, mixed>> $warnings
     * @return array{floor: float, ceiling: ?float, suggested: array{low: float, high: float}, basis: string}
     */
    public static function calculate(array $cost, ?array $value, float $margin, array $capture, Trace $trace, array &$warnings): array
    {
        $floor = $cost['median'] * (1 + $margin);
        $trace->add('price.floor', 'floor = median cost * (1 + margin)', ['median_cost' => round($cost['median']), 'margin' => $margin], round($floor), null);

        if ($value === null) {
            $high = $cost['high'] * (1 + $margin);
            Warnings::add($warnings, 'no_value');
            $trace->add('price.suggested', 'cost-based: [floor, high cost * (1 + margin)]', ['high_cost' => round($cost['high'])], ['low' => round($floor), 'high' => round($high)], null);
            return ['floor' => $floor, 'ceiling' => null, 'suggested' => ['low' => $floor, 'high' => max($floor, $high)], 'basis' => 'cost'];
        }

        $low = max($floor, $value['mid'] * $capture[0]);
        $high = max($low, $value['mid'] * $capture[1]);
        if ($value['mid'] * $capture[1] < $floor) {
            Warnings::add($warnings, 'value_price_below_floor');
        }
        if ($value['mid'] < $floor) {
            Warnings::add($warnings, 'value_below_floor');
        }
        $trace->add(
            'price.suggested',
            'low = max(floor, value_mid * capture_low); high = max(low, value_mid * capture_high); ceiling = value_mid (cash part of the value)',
            ['value_mid' => round($value['mid']), 'capture' => $capture],
            ['low' => round($low), 'high' => round($high), 'ceiling' => round($value['mid'])],
            null,
        );
        return ['floor' => $floor, 'ceiling' => $value['mid'], 'suggested' => ['low' => $low, 'high' => $high], 'basis' => 'cost_and_value'];
    }
}
