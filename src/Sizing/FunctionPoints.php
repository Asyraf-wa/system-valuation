<?php

declare(strict_types=1);

namespace SystemValuation\Sizing;

use SystemValuation\Errors;
use SystemValuation\Trace;

/**
 * Unadjusted function points with the IFPUG complexity weights
 * (ISO/IEC 20926, docs/REFERENCES.md [5]; Albrecht [2], [3]).
 */
final class FunctionPoints
{
    public const WEIGHTS = [
        'ilf' => ['low' => 7, 'average' => 10, 'high' => 15],
        'eif' => ['low' => 5, 'average' => 7, 'high' => 10],
        'ei' => ['low' => 3, 'average' => 4, 'high' => 6],
        'eo' => ['low' => 4, 'average' => 5, 'high' => 7],
        'eq' => ['low' => 3, 'average' => 4, 'high' => 6],
    ];
    private const SOURCE = '[5] ISO/IEC 20926 (IFPUG)';

    /** @param array<string, mixed> $in size.fp from the input document */
    public static function calculate(array $in, Trace $trace): float
    {
        $e = new Errors();
        if (array_key_exists('unadjusted', $in)) {
            $ufp = $e->positive($in['unadjusted'], 'size.fp.unadjusted');
            $e->throwIfAny();
            $trace->add('size.fp.total', 'UFP given directly', [], $ufp, null);
            return $ufp;
        }

        $counts = [];
        $total = 0;
        foreach (self::WEIGHTS as $type => $levels) {
            $given = $in[$type] ?? [];
            if (!is_array($given)) {
                $e->add("size.fp.$type must be an object {low, average, high}");
                $given = [];
            }
            foreach ($levels as $level => $w) {
                $n = $e->count($given[$level] ?? 0, "size.fp.$type.$level");
                $counts[$type][$level] = $n;
                $total += $w * $n;
            }
        }
        if ($total === 0) {
            $e->add('size.fp needs either "unadjusted" or at least one function count');
        }
        $e->throwIfAny();

        $trace->add('size.fp.total', 'UFP = sum(count * IFPUG weight) over ILF, EIF, EI, EO, EQ', $counts, $total, self::SOURCE);
        return (float) $total;
    }
}
