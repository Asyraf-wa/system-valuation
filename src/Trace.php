<?php

declare(strict_types=1);

namespace SystemValuation;

/**
 * Ordered record of every calculation step, so each number in the output can be
 * traced to its formula, inputs and source (docs/REFERENCES.md numbers).
 */
final class Trace
{
    /** @var list<array{step: string, formula: string, inputs: array<string, mixed>, result: mixed, source: ?string}> */
    private array $steps = [];

    /** @param array<string, mixed> $inputs */
    public function add(string $step, string $formula, array $inputs, mixed $result, ?string $source = null): void
    {
        $this->steps[] = [
            'step' => $step,
            'formula' => $formula,
            'inputs' => $inputs,
            'result' => $result,
            'source' => $source,
        ];
    }

    /** @return list<array{step: string, formula: string, inputs: array<string, mixed>, result: mixed, source: ?string}> */
    public function steps(): array
    {
        return $this->steps;
    }
}
