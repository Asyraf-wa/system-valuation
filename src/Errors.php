<?php

declare(strict_types=1);

namespace SystemValuation;

/** Collects input errors so a caller sees all problems at once, not only the first. */
final class Errors
{
    /** @var list<string> */
    private array $errors = [];

    public function add(string $message): void
    {
        $this->errors[] = $message;
    }

    /** Returns the value as a non-negative integer count, or 0 after recording an error. */
    public function count(mixed $value, string $path): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        $this->add("$path must be a non-negative integer");
        return 0;
    }

    /** Returns the value as a number > 0 (or >= 0 when $allowZero), or 0.0 after recording an error. */
    public function positive(mixed $value, string $path, bool $allowZero = false): float
    {
        if ((is_int($value) || is_float($value)) && ($value > 0 || ($allowZero && $value == 0))) {
            return (float) $value;
        }
        $this->add("$path must be a number " . ($allowZero ? '>= 0' : '> 0'));
        return 0.0;
    }

    /**
     * A number, or a {low, high} range with 0 <= low <= high. Returns [low, high].
     *
     * @return array{0: float, 1: float}
     */
    public function range(mixed $value, string $path): array
    {
        if (is_int($value) || is_float($value)) {
            $v = $this->positive($value, $path, true);
            return [$v, $v];
        }
        if (is_array($value) && array_key_exists('low', $value) && array_key_exists('high', $value)) {
            $low = $this->positive($value['low'], "$path.low", true);
            $high = $this->positive($value['high'], "$path.high", true);
            if ($low > $high) {
                $this->add("$path.low must not exceed $path.high");
            }
            return [$low, $high];
        }
        $this->add("$path must be a number or an object {low, high}");
        return [0.0, 0.0];
    }

    public function throwIfAny(): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
    }
}
