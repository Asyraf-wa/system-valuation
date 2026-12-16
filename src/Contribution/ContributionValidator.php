<?php

declare(strict_types=1);

namespace SystemValuation\Contribution;

/**
 * Validates a contributed project against the data dictionary.
 *
 * Input is form-shaped: strings (or a list of strings for "multi" fields), empty
 * string meaning "not given". Output is a typed record plus error and flag codes
 * that the caller translates; nothing here is user-facing text. Pure: no I/O.
 */
final class ContributionValidator
{
    /**
     * @param array<string, mixed> $in
     * @return array{record: array<string, mixed>, consent: array<string, bool>, errors: array<string, array{code: string, params?: array<string, mixed>}>, flags: list<string>}
     */
    public static function validate(array $in, int $currentYear): array
    {
        $record = [];
        $errors = [];

        foreach (ContributionSchema::FIELDS as $name => $spec) {
            $raw = $in[$name] ?? '';
            if (is_string($raw)) {
                $raw = trim($raw);
            }
            if ($raw === '' || $raw === []) {
                $record[$name] = null;
                if (!empty($spec['required'])) {
                    $errors[$name] = ['code' => 'required'];
                }
                continue;
            }
            [$value, $error] = self::parse($raw, $spec, $currentYear);
            $record[$name] = $value;
            if ($error !== null) {
                $errors[$name] = $error;
            }
        }

        $consent = [];
        foreach (ContributionSchema::CONSENT as $key => $mustAgree) {
            $consent[$key] = ($in[$key] ?? '') === 'yes';
            if ($mustAgree && !$consent[$key]) {
                $errors[$key] = ['code' => 'consent_required'];
            }
        }

        // Derived: build_category from ai_code_share (DICTIONARY.md §2).
        $share = $record['ai_code_share'];
        $record['build_category'] = is_string($share) ? (ContributionSchema::BUILD_CATEGORY_BY_AI_SHARE[$share] ?? null) : null;

        // At least one size field.
        $hasSize = false;
        foreach (ContributionSchema::SIZE_FIELDS as $f) {
            if ($record[$f] !== null && $record[$f] > 0) {
                $hasSize = true;
                break;
            }
        }
        if (!$hasSize) {
            $errors['size'] = ['code' => 'size_required'];
        }

        // client_type none: no price, pricing_model none.
        if ($record['client_type'] === 'none') {
            foreach (['price_quoted_myr', 'price_final_myr'] as $f) {
                if ($record[$f] !== null && !isset($errors[$f])) {
                    $errors[$f] = ['code' => 'price_without_client'];
                }
            }
            if ($record['pricing_model'] !== null && $record['pricing_model'] !== 'none' && !isset($errors['pricing_model'])) {
                $errors['pricing_model'] = ['code' => 'pricing_without_client'];
            }
        }
        if ($record['price_quoted_myr'] === 0.0 || $record['price_final_myr'] === 0.0 || $record['cost_myr'] === 0.0) {
            foreach (['price_quoted_myr', 'price_final_myr', 'cost_myr'] as $f) {
                if ($record[$f] === 0.0 && !isset($errors[$f])) {
                    $errors[$f] = ['code' => 'must_be_positive'];
                }
            }
        }

        $flags = [];
        if (is_float($record['cost_myr']) && is_float($record['effort_hours']) && $record['effort_hours'] > 0) {
            $rate = $record['cost_myr'] / $record['effort_hours'];
            [$lo, $hi] = ContributionSchema::RATE_REVIEW_RANGE;
            if ($rate < $lo || $rate > $hi) {
                $flags[] = 'implied_rate_outside_range';
            }
        }
        if ($record['ai_code_share'] === 'unknown') {
            $flags[] = 'build_category_unknown';
        }

        return ['record' => $record, 'consent' => $consent, 'errors' => $errors, 'flags' => $flags];
    }

    /**
     * @param array{type: string, options?: list<string>, min?: int|float, max?: int|float} $spec
     * @return array{0: mixed, 1: array{code: string, params?: array<string, mixed>}|null}
     */
    private static function parse(mixed $raw, array $spec, int $currentYear): array
    {
        $type = $spec['type'];
        if ($type === 'multi') {
            $items = is_array($raw) ? $raw : explode(';', (string) $raw);
            $items = array_values(array_unique(array_filter(array_map(static fn ($v) => is_string($v) ? trim($v) : '', $items), static fn ($v) => $v !== '')));
            foreach ($items as $item) {
                if (!in_array($item, $spec['options'], true)) {
                    return [null, ['code' => 'invalid_option']];
                }
            }
            // Keep the dictionary order so equal answers compare equal.
            $items = array_values(array_intersect($spec['options'], $items));
            return [$items === [] ? null : implode(';', $items), null];
        }
        if (!is_string($raw)) {
            return [null, ['code' => 'invalid']];
        }
        if ($type === 'enum') {
            return in_array($raw, $spec['options'], true) ? [$raw, null] : [null, ['code' => 'invalid_option']];
        }
        if ($type === 'text') {
            $max = (int) ($spec['max'] ?? 1000);
            if (mb_strlen($raw) > $max) {
                return [null, ['code' => 'too_long', 'params' => ['max' => $max]]];
            }
            return [$raw, null];
        }

        // Numbers: accept "48,700" or "48 700" as thousands, "2.5" as decimal.
        $clean = str_replace([',', ' ', "\u{00A0}"], '', $raw);
        if ($type === 'int' || $type === 'year') {
            if (!preg_match('/^\d+$/', $clean)) {
                return [null, ['code' => 'not_integer']];
            }
            $value = (int) $clean;
        } else {
            if (!is_numeric($clean) || str_contains(strtolower($clean), 'e')) {
                return [null, ['code' => 'not_number']];
            }
            $value = (float) $clean;
        }
        $min = $spec['min'] ?? null;
        $max = $type === 'year' ? $currentYear : ($spec['max'] ?? null);
        if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
            return [null, ['code' => 'out_of_range', 'params' => ['min' => $min, 'max' => $max]]];
        }
        return [$value, null];
    }

    /**
     * The record in template.csv column order (derived fields filled; project_id left empty).
     *
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public static function toTemplateRow(array $record, int $submittedYear): array
    {
        $row = ['project_id' => null, 'submitted_year' => $submittedYear];
        foreach (ContributionSchema::FIELDS as $name => $_) {
            if ($name === 'ai_tools') {
                $row['build_category'] = $record['build_category'] ?? null;
            }
            $row[$name] = $record[$name] ?? null;
        }
        return $row;
    }
}
