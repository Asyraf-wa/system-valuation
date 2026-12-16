<?php

declare(strict_types=1);

namespace SystemValuation\Model;

use RuntimeException;

/** A versioned log-linear effort model loaded from models/*.json. */
final class Model
{
    /**
     * @param array<string, array{effort_multiplier: float, extra_sigma: float}> $buildCategories
     * @param array{0: float, 1: float}|null $validSizeRange
     * @param array<string, mixed>|null $accuracy
     */
    public function __construct(
        public readonly string $id,
        public readonly string $version,
        public readonly string $method,
        public readonly string $sizeUnit,
        public readonly float $a,
        public readonly float $b,
        public readonly float $sigma,
        public readonly bool $provisional,
        public readonly ?array $validSizeRange,
        public readonly array $buildCategories,
        public readonly ?array $accuracy,
        public readonly ?string $dataset,
    ) {
    }

    /** @param array<string, mixed> $doc */
    public static function fromArray(array $doc, string $origin): self
    {
        $need = static function (bool $ok, string $what) use ($origin): void {
            if (!$ok) {
                throw new RuntimeException("Model $origin: $what");
            }
        };
        $need(($doc['schema'] ?? null) === 'system-valuation/model@0.1', 'unsupported schema');
        $need(($doc['form'] ?? null) === 'loglinear', 'only the loglinear form is supported');
        $c = $doc['coefficients'] ?? null;
        $need(is_array($c) && is_numeric($c['a'] ?? null) && is_numeric($c['b'] ?? null) && is_numeric($c['sigma'] ?? null), 'coefficients a, b, sigma required');
        $need((float) $c['sigma'] > 0, 'sigma must be > 0');
        $cats = $doc['build_category'] ?? null;
        $need(is_array($cats), 'build_category required');
        foreach (['traditional', 'ai_assisted', 'ai_generated'] as $cat) {
            $need(isset($cats[$cat]['effort_multiplier'], $cats[$cat]['extra_sigma']), "build_category.$cat incomplete");
        }
        $range = $doc['valid_size_range'] ?? null;

        return new self(
            id: (string) $doc['id'],
            version: (string) $doc['version'],
            method: (string) $doc['method'],
            sizeUnit: (string) $doc['size_unit'],
            a: (float) $c['a'],
            b: (float) $c['b'],
            sigma: (float) $c['sigma'],
            provisional: (bool) ($doc['provisional'] ?? true),
            validSizeRange: is_array($range) ? [(float) $range[0], (float) $range[1]] : null,
            buildCategories: array_map(
                static fn (array $v) => ['effort_multiplier' => (float) $v['effort_multiplier'], 'extra_sigma' => (float) $v['extra_sigma']],
                $cats,
            ),
            accuracy: is_array($doc['accuracy'] ?? null) ? $doc['accuracy'] : null,
            dataset: isset($doc['calibration']['dataset']) ? (string) $doc['calibration']['dataset'] : null,
        );
    }

    public function key(): string
    {
        return $this->id . '@' . $this->version;
    }
}
