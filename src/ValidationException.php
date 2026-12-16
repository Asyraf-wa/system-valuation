<?php

declare(strict_types=1);

namespace SystemValuation;

use InvalidArgumentException;

/** Thrown when an input document breaks the input contract. Carries every error found. */
final class ValidationException extends InvalidArgumentException
{
    /** @param list<string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct("Invalid input:\n- " . implode("\n- ", $errors));
    }
}
