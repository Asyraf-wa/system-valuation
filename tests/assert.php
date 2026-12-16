<?php

declare(strict_types=1);

final class AssertionFailed extends RuntimeException
{
}

function assert_true(bool $cond, string $msg = 'expected true'): void
{
    if (!$cond) {
        throw new AssertionFailed($msg);
    }
}

function assert_same(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(trim("$msg expected " . var_export($expected, true) . ', got ' . var_export($actual, true)));
    }
}

/** |actual - expected| <= abs + rel * |expected| */
function assert_near(float $expected, float $actual, float $rel = 1e-9, float $abs = 1e-9, string $msg = ''): void
{
    if (abs($actual - $expected) > $abs + $rel * abs($expected)) {
        throw new AssertionFailed(trim("$msg expected ~$expected, got $actual"));
    }
}

/** @return Throwable the caught exception */
function assert_throws(string $class, callable $fn, ?string $contains = null): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!$e instanceof $class) {
            throw new AssertionFailed("expected $class, got " . get_class($e) . ': ' . $e->getMessage());
        }
        if ($contains !== null && !str_contains($e->getMessage(), $contains)) {
            throw new AssertionFailed("exception message lacks '$contains': " . $e->getMessage());
        }
        return $e;
    }
    throw new AssertionFailed("expected $class, nothing thrown");
}

/** @return array<string, mixed> */
function load_json(string $path): array
{
    return json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
}

/** @param list<array{code: string}> $warnings */
function warning_codes(array $warnings): array
{
    return array_column($warnings, 'code');
}
