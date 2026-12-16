<?php

declare(strict_types=1);

namespace SystemValuation\Stats;

/**
 * Seeded random numbers. Same seed, same sequence (PHP's Mt19937), so every
 * simulation can be repeated; the seed is written to the output.
 */
final class Random
{
    private ?float $spare = null;

    public function __construct(public readonly int $seed)
    {
        mt_srand($seed, MT_RAND_MT19937);
    }

    /** Uniform in (0, 1). */
    public function uniform(): float
    {
        return (mt_rand() + 0.5) / (mt_getrandmax() + 1.0);
    }

    /** Standard normal (Box-Muller). */
    public function normal(): float
    {
        if ($this->spare !== null) {
            $z = $this->spare;
            $this->spare = null;
            return $z;
        }
        $r = sqrt(-2 * log($this->uniform()));
        $theta = 2 * M_PI * $this->uniform();
        $this->spare = $r * sin($theta);
        return $r * cos($theta);
    }

    /**
     * Linear-interpolation quantile of sorted samples (type 7).
     *
     * @param list<float> $sorted
     */
    public static function quantile(array $sorted, float $p): float
    {
        $h = (count($sorted) - 1) * $p;
        $lo = (int) floor($h);
        $hi = min($lo + 1, count($sorted) - 1);
        return $sorted[$lo] + ($h - $lo) * ($sorted[$hi] - $sorted[$lo]);
    }
}
