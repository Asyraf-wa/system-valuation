<?php

declare(strict_types=1);

namespace SystemValuation\Input;

use SystemValuation\Estimation\CostEstimator;
use SystemValuation\Pricing\Scope;
use SystemValuation\Sizing\UseCasePoints;
use SystemValuation\Valuator;

/**
 * Maps the flat web estimate form to an input document (system-valuation/input@0.1)
 * and back. Pure: no I/O. Errors are codes keyed by form field, for the UI to translate.
 * Percent fields on the form (overhead, discount, margin, capture) are 0-100.
 */
final class EstimateForm
{
    public const METHODS = ['ucp', 'fp', 'loc'];
    public const LEVELS_UCP = ['simple', 'average', 'complex'];
    public const FP_FUNCTIONS = ['ilf', 'eif', 'ei', 'eo', 'eq'];
    public const LEVELS_FP = ['low', 'average', 'high'];
    public const BENEFIT_TYPES = ['none', 'time_saving', 'money'];

    /**
     * @param array<string, mixed> $f form values (strings)
     * @return array{input: array<string, mixed>, errors: array<string, string>}
     */
    public static function toInput(array $f): array
    {
        $errors = [];
        $s = static fn (string $k): string => is_string($f[$k] ?? null) ? trim($f[$k]) : '';

        $project = ['build_category' => $s('build_category')];
        if (!in_array($project['build_category'], Valuator::BUILD_CATEGORIES, true)) {
            $errors['build_category'] = 'required';
        }
        if ($s('project_name') !== '') {
            $project['name'] = mb_substr($s('project_name'), 0, 120);
        }
        // "How much faster do you expect AI to make the work?" in percent; negative = slower. The user's own
        // assumption: the model keeps the same median for AI builds because the evidence disagrees (REFERENCES [13], [14]).
        if (in_array($project['build_category'], ['ai_assisted', 'ai_generated'], true)) {
            $speedup = self::num($s('ai_speedup'), 'ai_speedup', $errors, -100, 90);
            if ($speedup !== null && $speedup != 0) {
                $project['effort_multiplier'] = round(1 - $speedup / 100, 4);
            }
        }

        $method = $s('size_method');
        $size = ['method' => $method];
        if ($method === 'ucp' && $s('ucp_entry') === 'list') {
            // Named rows: actor_name[] + actor_type[], usecase_name[] + usecase_type[]. Rows without a name are ignored.
            $ucp = [
                'actor_list' => self::rows($f, 'actor', 'actor_list', $errors),
                'use_case_list' => self::rows($f, 'usecase', 'usecase_list', $errors),
            ];
            foreach (['actors' => 'actor_list', 'use_cases' => 'use_case_list'] as $countKey => $listKey) {
                $ucp[$countKey] = array_fill_keys(self::LEVELS_UCP, 0);
                foreach ($ucp[$listKey] as $row) {
                    $ucp[$countKey][$row['type']]++;
                }
            }
            if ($ucp['use_case_list'] === [] && !isset($errors['usecase_list'])) {
                $errors['usecase_list'] = 'size_required';
            }
        } elseif ($method === 'ucp') {
            $ucp = ['actors' => [], 'use_cases' => []];
            foreach (self::LEVELS_UCP as $lvl) {
                $ucp['actors'][$lvl] = self::int($s("actors_$lvl"), "actors_$lvl", $errors, 0, 100000) ?? 0;
                $ucp['use_cases'][$lvl] = self::int($s("usecases_$lvl"), "usecases_$lvl", $errors, 0, 100000) ?? 0;
            }
            if (array_sum($ucp['use_cases']) === 0 && !self::anyError($errors, 'usecases_')) {
                $errors['usecases_simple'] = 'size_required';
            }
        }
        if ($method === 'ucp') {
            if ($s('rate_factors') === '1') {
                foreach (['technical_factors' => UseCasePoints::TECHNICAL_FACTORS, 'environmental_factors' => UseCasePoints::ENVIRONMENTAL_FACTORS] as $key => $factors) {
                    foreach (array_keys($factors) as $code) {
                        $ucp[$key][$code] = self::int($s(strtolower($code)), strtolower($code), $errors, 0, 5) ?? 3;
                    }
                }
            }
            $size['ucp'] = $ucp;
        } elseif ($method === 'fp') {
            $unadjusted = self::num($s('fp_unadjusted'), 'fp_unadjusted', $errors, 0);
            if ($unadjusted !== null && $unadjusted > 0) {
                $size['fp'] = ['unadjusted' => $unadjusted];
            } else {
                $fp = [];
                $total = 0;
                foreach (self::FP_FUNCTIONS as $fn) {
                    foreach (self::LEVELS_FP as $lvl) {
                        $n = self::int($s("fp_{$fn}_{$lvl}"), "fp_{$fn}_{$lvl}", $errors, 0, 100000) ?? 0;
                        $fp[$fn][$lvl] = $n;
                        $total += $n;
                    }
                }
                if ($total === 0 && !self::anyError($errors, 'fp_')) {
                    $errors['fp_unadjusted'] = 'size_required';
                }
                $size['fp'] = $fp;
            }
        } elseif ($method === 'loc') {
            $kloc = self::num($s('kloc'), 'kloc', $errors, 0.001);
            if ($kloc === null && !isset($errors['kloc'])) {
                $errors['kloc'] = 'required';
            }
            $size['loc'] = ['kloc' => $kloc ?? 0];
        } else {
            $errors['size_method'] = 'required';
        }

        $own = self::ownProjects($f, $errors);
        $usedAi = array_diff(array_column($own, 'build_category'), ['traditional']) !== [];
        if (isset($project['effort_multiplier']) && $usedAi) {
            $errors['ai_speedup'] = 'ai_counted_twice';
        }

        // Cost
        $rateLow = self::num($s('rate_low'), 'rate_low', $errors, 0.01, 100000);
        $rateHigh = self::num($s('rate_high'), 'rate_high', $errors, 0.01, 100000);
        if ($rateLow === null && !isset($errors['rate_low'])) {
            $errors['rate_low'] = 'required';
        }
        $rateHigh ??= $rateLow;
        if ($rateLow !== null && $rateHigh !== null && $rateLow > $rateHigh) {
            $errors['rate_high'] = 'low_above_high';
        }
        $cost = ['rate_myr_hour' => $rateLow === $rateHigh ? $rateLow : ['low' => $rateLow, 'high' => $rateHigh]];
        $overhead = self::num($s('overhead_pct'), 'overhead_pct', $errors, 0, 300);
        if ($overhead !== null) {
            $cost['overhead'] = $overhead / 100;
        }
        $ai = [];
        foreach (['ai_monthly' => 'monthly_subscription_myr', 'ai_months' => 'months', 'ai_tokens' => 'token_myr'] as $field => $key) {
            $v = self::num($s($field), $field, $errors, 0);
            if ($v !== null && $v > 0) {
                $ai[$key] = $v;
            }
        }
        if (isset($ai['monthly_subscription_myr']) xor isset($ai['months'])) {
            $errors[isset($ai['months']) ? 'ai_monthly' : 'ai_months'] = 'required';
        }
        if ($ai !== []) {
            $cost['ai'] = $ai;
        }

        foreach (CostEstimator::EXTRAS as $key) {
            $v = self::num($s("extra_$key"), "extra_$key", $errors, 0);
            if ($v !== null && $v > 0) {
                $cost['extras'][$key] = $v;
            }
        }

        $in = ['schema' => Valuator::INPUT_SCHEMA, 'project' => $project, 'size' => $size, 'cost' => $cost];
        if ($own !== []) {
            $in['own_projects'] = $own;
        }

        // Value
        $benefitType = $s('benefit_type') ?: 'none';
        if ($benefitType === 'time_saving') {
            $hours = self::range($s('hours_low'), $s('hours_high'), 'hours_low', 'hours_high', $errors);
            $rate = self::num($s('benefit_rate'), 'benefit_rate', $errors, 0.01);
            if ($rate === null && !isset($errors['benefit_rate'])) {
                $errors['benefit_rate'] = 'required';
            }
            $in['value']['benefits'] = [['type' => 'time_saving', 'hours_per_year' => $hours, 'rate_myr_hour' => $rate ?? 0]];
            $cash = self::num($s('cash_pct'), 'cash_pct', $errors, 0, 100);
            if ($cash !== null) {
                $in['value']['benefits'][0]['cash_share'] = $cash / 100;
            }
        } elseif ($benefitType === 'money') {
            $myr = self::range($s('money_low'), $s('money_high'), 'money_low', 'money_high', $errors);
            $in['value']['benefits'] = [['type' => 'other', 'myr_per_year' => $myr]];
        } elseif ($benefitType !== 'none') {
            $errors['benefit_type'] = 'required';
        }
        if (isset($in['value'])) {
            $years = self::int($s('value_years'), 'value_years', $errors, 1, 30);
            if ($years !== null) {
                $in['value']['years'] = $years;
            }
            $discount = self::num($s('discount_pct'), 'discount_pct', $errors, 0, 100);
            if ($discount !== null) {
                $in['value']['discount_rate'] = $discount / 100;
            }
        }

        // Pricing
        $margin = self::num($s('margin_pct'), 'margin_pct', $errors, 0, 500);
        if ($margin !== null) {
            $in['pricing']['margin'] = $margin / 100;
        }
        $capLow = self::num($s('capture_low_pct'), 'capture_low_pct', $errors, 0, 100);
        $capHigh = self::num($s('capture_high_pct'), 'capture_high_pct', $errors, 0, 100);
        if (($capLow === null) !== ($capHigh === null)) {
            $errors[$capLow === null ? 'capture_low_pct' : 'capture_high_pct'] = 'required';
        } elseif ($capLow !== null && $capHigh !== null) {
            if ($capLow > $capHigh) {
                $errors['capture_high_pct'] = 'low_above_high';
            }
            $in['pricing']['value_capture'] = ['low' => $capLow / 100, 'high' => $capHigh / 100];
        }

        $maintenance = self::num($s('maintenance_pct'), 'maintenance_pct', $errors, 0, 100);
        if ($maintenance !== null) {
            $in['pricing']['maintenance_rate'] = $maintenance / 100;
        }

        // Scope of the quote
        foreach (Scope::ITEMS as $item) {
            $state = $s("scope_$item");
            if (in_array($state, Scope::STATES, true)) {
                $in['scope']['items'][$item] = $state;
            } elseif ($state !== '') {
                $errors["scope_$item"] = 'invalid_option';
            }
        }
        $warranty = self::int($s('warranty_months'), 'warranty_months', $errors, 0, Scope::MAX_WARRANTY_MONTHS);
        if ($warranty !== null) {
            $in['scope']['warranty_months'] = $warranty;
        }
        if ($s('scope_notes') !== '') {
            $in['scope']['notes'] = mb_substr($s('scope_notes'), 0, Scope::MAX_NOTES);
        }

        // Options: interval level on the form; seed, iterations and model kept from an imported input.
        $confidence = self::num($s('confidence_pct'), 'confidence_pct', $errors, 50, 99);
        if ($confidence !== null) {
            $in['options']['confidence'] = $confidence / 100;
        }
        foreach (['seed' => [0, PHP_INT_MAX], 'iterations' => [1000, 200000]] as $key => [$min, $max]) {
            $v = self::int($s($key), $key, $errors, $min, $max);
            if ($v !== null) {
                $in['options'][$key] = $v;
            }
        }
        if ($s('model') !== '') {
            $in['options']['model'] = $s('model');
        }

        return ['input' => $in, 'errors' => $errors];
    }

    /**
     * Form values for an input document, to edit an estimate again (best effort:
     * shapes the form cannot show, such as several benefits, are left out).
     *
     * @param array<string, mixed> $in
     * @return array<string, string>
     */
    public static function fromInput(array $in): array
    {
        $f = [];
        $str = static fn (mixed $v): string => is_int($v) || is_float($v) ? self::fmt((float) $v) : (is_string($v) ? $v : '');
        $f['project_name'] = $str($in['project']['name'] ?? '');
        $f['build_category'] = $str($in['project']['build_category'] ?? '');
        $m = $in['project']['effort_multiplier'] ?? null;
        $f['ai_speedup'] = (is_int($m) || is_float($m)) && $m >= 0.1 && $m <= 2 ? self::fmt(round((1 - $m) * 100, 2)) : '';
        $method = $in['size']['method'] ?? '';
        $f['size_method'] = $str($method);
        $sz = is_array($in['size'][$method] ?? null) ? $in['size'][$method] : [];
        if ($method === 'ucp') {
            foreach (self::LEVELS_UCP as $lvl) {
                $f["actors_$lvl"] = $str($sz['actors'][$lvl] ?? '');
                $f["usecases_$lvl"] = $str($sz['use_cases'][$lvl] ?? '');
            }
            $f['ucp_entry'] = isset($sz['use_case_list']) ? 'list' : 'counts';
            foreach (['actor' => 'actor_list', 'usecase' => 'use_case_list'] as $prefix => $listKey) {
                $f["{$prefix}_name"] = [];
                $f["{$prefix}_type"] = [];
                foreach (is_array($sz[$listKey] ?? null) ? $sz[$listKey] : [] as $row) {
                    $f["{$prefix}_name"][] = $str($row['name'] ?? '');
                    $f["{$prefix}_type"][] = $str($row['type'] ?? '');
                }
            }
            foreach (['technical_factors' => UseCasePoints::TECHNICAL_FACTORS, 'environmental_factors' => UseCasePoints::ENVIRONMENTAL_FACTORS] as $key => $factors) {
                $ratings = $sz[$key] ?? null;
                if (!is_array($ratings)) {
                    continue;
                }
                $f['rate_factors'] = '1';
                $codes = array_keys($factors);
                $byName = array_combine(array_column($factors, 0), $codes);
                foreach ($ratings as $k => $v) {
                    $code = is_int($k) ? ($codes[$k] ?? null) : (isset($factors[$k]) ? $k : ($byName[$k] ?? null));
                    if ($code !== null) {
                        $f[strtolower($code)] = $str($v);
                    }
                }
            }
        } elseif ($method === 'fp') {
            if (isset($sz['unadjusted'])) {
                $f['fp_unadjusted'] = $str($sz['unadjusted']);
            }
            foreach (self::FP_FUNCTIONS as $fn) {
                foreach (self::LEVELS_FP as $lvl) {
                    $f["fp_{$fn}_{$lvl}"] = $str($sz[$fn][$lvl] ?? '');
                }
            }
        } elseif ($method === 'loc') {
            $f['kloc'] = $str($sz['kloc'] ?? '');
        }

        $rate = $in['cost']['rate_myr_hour'] ?? '';
        [$f['rate_low'], $f['rate_high']] = is_array($rate) ? [$str($rate['low'] ?? ''), $str($rate['high'] ?? '')] : [$str($rate), $str($rate)];
        $f['overhead_pct'] = isset($in['cost']['overhead']) ? $str($in['cost']['overhead'] * 100) : '';
        $f['ai_monthly'] = $str($in['cost']['ai']['monthly_subscription_myr'] ?? '');
        $f['ai_months'] = $str($in['cost']['ai']['months'] ?? '');
        $f['ai_tokens'] = $str($in['cost']['ai']['token_myr'] ?? '');

        foreach (CostEstimator::EXTRAS as $key) {
            $f["extra_$key"] = $str($in['cost']['extras'][$key] ?? '');
        }
        foreach (is_array($in['own_projects'] ?? null) ? $in['own_projects'] : [] as $p) {
            foreach (['name' => 'name', 'size' => 'size', 'hours' => 'hours', 'category' => 'build_category'] as $field => $key) {
                $f["own_$field"][] = $str($p[$key] ?? '');
            }
        }
        foreach (Scope::ITEMS as $item) {
            $f["scope_$item"] = $str($in['scope']['items'][$item] ?? '');
        }
        $f['warranty_months'] = $str($in['scope']['warranty_months'] ?? '');
        $f['scope_notes'] = $str($in['scope']['notes'] ?? '');

        $benefit = $in['value']['benefits'][0] ?? null;
        $f['benefit_type'] = 'none';
        if (is_array($benefit)) {
            $pair = static fn (mixed $v): array => is_array($v) ? [$str($v['low'] ?? ''), $str($v['high'] ?? '')] : [$str($v), $str($v)];
            if (($benefit['type'] ?? '') === 'time_saving') {
                $f['benefit_type'] = 'time_saving';
                [$f['hours_low'], $f['hours_high']] = $pair($benefit['hours_per_year'] ?? '');
                $f['benefit_rate'] = $str($benefit['rate_myr_hour'] ?? '');
                $f['cash_pct'] = isset($benefit['cash_share']) ? $str($benefit['cash_share'] * 100) : '';
            } else {
                $f['benefit_type'] = 'money';
                [$f['money_low'], $f['money_high']] = $pair($benefit['myr_per_year'] ?? '');
            }
        }
        $f['value_years'] = $str($in['value']['years'] ?? '');
        $f['discount_pct'] = isset($in['value']['discount_rate']) ? $str($in['value']['discount_rate'] * 100) : '';
        $f['margin_pct'] = isset($in['pricing']['margin']) ? $str($in['pricing']['margin'] * 100) : '';
        $f['maintenance_pct'] = isset($in['pricing']['maintenance_rate']) ? $str($in['pricing']['maintenance_rate'] * 100) : '';
        $cap = $in['pricing']['value_capture'] ?? null;
        $f['capture_low_pct'] = is_array($cap) && isset($cap['low']) ? $str($cap['low'] * 100) : '';
        $f['capture_high_pct'] = is_array($cap) && isset($cap['high']) ? $str($cap['high'] * 100) : '';
        $f['confidence_pct'] = isset($in['options']['confidence']) ? $str($in['options']['confidence'] * 100) : '';
        $f['seed'] = $str($in['options']['seed'] ?? '');
        $f['iterations'] = $str($in['options']['iterations'] ?? '');
        $f['model'] = $str($in['options']['model'] ?? '');

        return $f;
    }

    private static function fmt(float $v): string
    {
        $r = round($v, 6);
        return $r == floor($r) && abs($r) < 1e15 ? (string) (int) $r : rtrim(rtrim(sprintf('%.6F', $r), '0'), '.');
    }

    /** @param array<string, string> $errors */
    private static function anyError(array $errors, string $prefix): bool
    {
        foreach (array_keys($errors) as $k) {
            if (str_starts_with($k, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /** @param array<string, string> $errors */
    private static function num(string $raw, string $field, array &$errors, float $min, ?float $max = null): ?float
    {
        if ($raw === '') {
            return null;
        }
        $clean = str_replace([',', ' ', "\u{00A0}"], '', $raw);
        if (!is_numeric($clean) || str_contains(strtolower($clean), 'e')) {
            $errors[$field] = 'not_number';
            return null;
        }
        $v = (float) $clean;
        if ($v < $min || ($max !== null && $v > $max)) {
            $errors[$field] = 'out_of_range';
            return null;
        }
        return $v;
    }

    /**
     * Named rows from parallel arrays "{$prefix}_name[]" and "{$prefix}_type[]".
     *
     * @return list<array{name: string, type: string}>
     */
    private static function rows(array $f, string $prefix, string $errorKey, array &$errors): array
    {
        $names = is_array($f["{$prefix}_name"] ?? null) ? array_values($f["{$prefix}_name"]) : [];
        $types = is_array($f["{$prefix}_type"] ?? null) ? array_values($f["{$prefix}_type"]) : [];
        $rows = [];
        foreach ($names as $i => $name) {
            $name = is_string($name) ? trim($name) : '';
            if ($name === '') {
                continue;
            }
            $type = is_string($types[$i] ?? null) ? $types[$i] : '';
            if (!in_array($type, self::LEVELS_UCP, true)) {
                $errors[$errorKey] = 'invalid_option';
                continue;
            }
            $rows[] = ['name' => mb_substr($name, 0, 120), 'type' => $type];
        }
        return $rows;
    }

    /**
     * Past projects from own_name[], own_size[], own_hours[], own_category[]. Rows without size and hours are ignored
     * unless they have a name.
     *
     * @param array<string, string> $errors
     * @return list<array{name?: string, size: float, hours: float, build_category: string}>
     */
    private static function ownProjects(array $f, array &$errors): array
    {
        $col = static fn (string $k): array => is_array($f["own_$k"] ?? null) ? array_values($f["own_$k"]) : [];
        [$names, $sizes, $hours, $categories] = [$col('name'), $col('size'), $col('hours'), $col('category')];
        $cell = static fn (array $c, int $i): string => is_string($c[$i] ?? null) ? trim($c[$i]) : '';
        $rows = [];
        for ($i = 0; $i < max(count($names), count($sizes), count($hours)); $i++) {
            [$name, $size, $hour] = [$cell($names, $i), $cell($sizes, $i), $cell($hours, $i)];
            if ($name === '' && $size === '' && $hour === '') {
                continue;
            }
            $bad = [];
            $sizeN = self::num($size, 'x', $bad, 0.001);
            $hourN = self::num($hour, 'x', $bad, 0.1);
            if ($sizeN === null || $hourN === null || !in_array($cell($categories, $i), Valuator::BUILD_CATEGORIES, true)) {
                $errors['own_projects'] = 'own_incomplete';
                continue;
            }
            $rows[] = ($name !== '' ? ['name' => mb_substr($name, 0, 120)] : []) + ['size' => $sizeN, 'hours' => $hourN, 'build_category' => $cell($categories, $i)];
        }
        return $rows;
    }

    /** @param array<string, string> $errors */
    private static function int(string $raw, string $field, array &$errors, int $min, int $max): ?int
    {
        if ($raw === '') {
            return null;
        }
        $clean = str_replace([',', ' '], '', $raw);
        if (!preg_match('/^\d+$/', $clean)) {
            $errors[$field] = 'not_integer';
            return null;
        }
        $v = (int) $clean;
        if ($v < $min || $v > $max) {
            $errors[$field] = 'out_of_range';
            return null;
        }
        return $v;
    }

    /**
     * @param array<string, string> $errors
     * @return float|array{low: float, high: float}
     */
    private static function range(string $lowRaw, string $highRaw, string $lowField, string $highField, array &$errors): float|array
    {
        $low = self::num($lowRaw, $lowField, $errors, 0);
        $high = self::num($highRaw, $highField, $errors, 0);
        if ($low === null && !isset($errors[$lowField])) {
            $errors[$lowField] = 'required';
        }
        $high ??= $low;
        if ($low !== null && $high !== null && $low > $high) {
            $errors[$highField] = 'low_above_high';
        }
        return $low === $high ? ($low ?? 0.0) : ['low' => $low ?? 0.0, 'high' => $high ?? 0.0];
    }
}
