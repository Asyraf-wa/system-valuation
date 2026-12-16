<?php

declare(strict_types=1);

use SystemValuation\Stats\Normal;
use SystemValuation\Stats\Random;

return [
    'normal quantile matches reference values' => function (): void {
        // Reference values from Python statistics.NormalDist().inv_cdf
        assert_near(1.2815515655446008, Normal::quantile(0.9), 2e-9);
        assert_near(1.9599639845400536, Normal::quantile(0.975), 2e-9);
        assert_near(-3.090232306167813, Normal::quantile(0.001), 2e-9);
        assert_near(0.0, Normal::quantile(0.5), 0, 1e-12);
    },
    'same seed gives same sequence' => function (): void {
        $a = new Random(42);
        $x = [$a->normal(), $a->normal(), $a->uniform()];
        $b = new Random(42);
        assert_same($x, [$b->normal(), $b->normal(), $b->uniform()]);
    },
    'normal samples have mean 0 and sd 1' => function (): void {
        $r = new Random(1);
        $n = 50000;
        $xs = [];
        for ($i = 0; $i < $n; $i++) {
            $xs[] = $r->normal();
        }
        $mean = array_sum($xs) / $n;
        $var = array_sum(array_map(fn ($x) => ($x - $mean) ** 2, $xs)) / ($n - 1);
        assert_near(0.0, $mean, 0, 0.02);
        assert_near(1.0, sqrt($var), 0, 0.02);
    },
    'quantile interpolates' => function (): void {
        assert_same(2.5, Random::quantile([1.0, 2.0, 3.0, 4.0], 0.5));
        assert_same(1.0, Random::quantile([1.0, 2.0, 3.0, 4.0], 0.0));
    },
];
