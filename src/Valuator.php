<?php

declare(strict_types=1);

namespace SystemValuation;

use SystemValuation\Estimation\CostEstimator;
use SystemValuation\Estimation\EffortEstimator;
use SystemValuation\Estimation\OwnProjects;
use SystemValuation\Model\Model;
use SystemValuation\Model\ModelRepository;
use SystemValuation\Pricing\PriceRange;
use SystemValuation\Pricing\Scope;
use SystemValuation\Sizing\FunctionPoints;
use SystemValuation\Sizing\Loc;
use SystemValuation\Sizing\UseCasePoints;
use SystemValuation\Stats\Random;
use SystemValuation\Value\ValueEstimator;

/**
 * Entry point of the engine: input document (array) -> output document (array).
 * Pure: no I/O apart from the models already loaded into the repository.
 */
final class Valuator
{
    public const INPUT_SCHEMA = 'system-valuation/input@0.1';
    public const OUTPUT_SCHEMA = 'system-valuation/output@0.1';
    public const BUILD_CATEGORIES = ['traditional', 'ai_assisted', 'ai_generated'];
    public const DEFAULT_SEED = 20261216;
    public const DEFAULT_ITERATIONS = 20000;
    public const DEFAULT_CONFIDENCE = 0.8;
    public const DISCLAIMER = 'Evidence-based estimate shown as a range, not a fact or an official price. '
        . 'It is not a formal valuation of assets, IP or a company.';

    public function __construct(private readonly ModelRepository $models)
    {
    }

    /**
     * @param array<string, mixed> $in
     * @return array<string, mixed>
     */
    public function run(array $in): array
    {
        $e = new Errors();
        if (($in['schema'] ?? null) !== self::INPUT_SCHEMA) {
            $e->add('schema must be "' . self::INPUT_SCHEMA . '"');
        }
        $category = $in['project']['build_category'] ?? null;
        if (!in_array($category, self::BUILD_CATEGORIES, true)) {
            $e->add('project.build_category must be one of ' . implode(', ', self::BUILD_CATEGORIES));
        }
        $method = $in['size']['method'] ?? null;
        if (!in_array($method, ['ucp', 'fp', 'loc'], true)) {
            $e->add('size.method must be one of ucp, fp, loc');
        } elseif (!is_array($in['size'][$method] ?? null)) {
            $e->add("size.$method must be an object");
        }

        $opts = is_array($in['options'] ?? null) ? $in['options'] : [];
        $seed = $opts['seed'] ?? self::DEFAULT_SEED;
        if (!is_int($seed)) {
            $e->add('options.seed must be an integer');
        }
        $iterations = $opts['iterations'] ?? self::DEFAULT_ITERATIONS;
        if (!is_int($iterations) || $iterations < 1000 || $iterations > 200000) {
            $e->add('options.iterations must be an integer from 1000 to 200000');
        }
        $confidence = $opts['confidence'] ?? self::DEFAULT_CONFIDENCE;
        if (!(is_int($confidence) || is_float($confidence)) || $confidence < 0.5 || $confidence >= 1) {
            $e->add('options.confidence must be a number from 0.5 to below 1');
        }

        $cost = is_array($in['cost'] ?? null) ? $in['cost'] : [];
        if (!array_key_exists('rate_myr_hour', $cost)) {
            $e->add('cost.rate_myr_hour is required (a number or {low, high})');
            $rate = [0.0, 0.0];
        } else {
            $rate = $e->range($cost['rate_myr_hour'], 'cost.rate_myr_hour');
            if ($rate[0] <= 0) {
                $e->add('cost.rate_myr_hour must be > 0');
            }
        }
        $overhead = $cost['overhead'] ?? 0.0;
        if (!(is_int($overhead) || is_float($overhead)) || $overhead < 0 || $overhead > 3) {
            $e->add('cost.overhead must be a number from 0 to 3 (0.3 = 30%)');
        }
        $aiIn = is_array($cost['ai'] ?? null) ? $cost['ai'] : [];
        $ai = [
            'subscription_myr' => $e->positive($aiIn['monthly_subscription_myr'] ?? 0, 'cost.ai.monthly_subscription_myr', true)
                * $e->positive($aiIn['months'] ?? 0, 'cost.ai.months', true),
            'token_myr' => $e->positive($aiIn['token_myr'] ?? 0, 'cost.ai.token_myr', true),
        ];
        $extras = [];
        $extrasIn = $cost['extras'] ?? [];
        if (!is_array($extrasIn)) {
            $e->add('cost.extras must be an object');
            $extrasIn = [];
        }
        foreach ($extrasIn as $k => $amount) {
            if (!in_array($k, CostEstimator::EXTRAS, true)) {
                $e->add("cost.extras.$k is not one of " . implode(', ', CostEstimator::EXTRAS));
                continue;
            }
            $extras[$k] = $e->positive($amount, "cost.extras.$k", true);
        }
        $multiplier = null;
        if (isset($in['project']['effort_multiplier'])) {
            $multiplier = $e->positive($in['project']['effort_multiplier'], 'project.effort_multiplier');
        }

        $own = OwnProjects::parse($in['own_projects'] ?? null, $e);
        if ($multiplier !== null && OwnProjects::usedAi($own)) {
            $e->add('project.effort_multiplier cannot be combined with own_projects built with AI: the AI effect would be counted twice');
        }
        $scope = Scope::check($in['scope'] ?? null, $e);

        $pricing = is_array($in['pricing'] ?? null) ? $in['pricing'] : [];
        $margin = $pricing['margin'] ?? null;
        $capture = $pricing['value_capture'] ?? null;
        $maintenance = $pricing['maintenance_rate'] ?? null;
        if ($maintenance !== null && (!(is_int($maintenance) || is_float($maintenance)) || $maintenance < 0 || $maintenance > 1)) {
            $e->add('pricing.maintenance_rate must be a number from 0 to 1');
        }
        $e->throwIfAny();

        $warnings = [];
        $trace = new Trace();

        $model = $this->model($method, $opts['model'] ?? null);
        if ($model->provisional) {
            Warnings::add($warnings, 'model_provisional', ['model' => $model->key()]);
        }

        $size = match ($method) {
            'ucp' => UseCasePoints::calculate($in['size']['ucp'], $trace, $warnings),
            'fp' => FunctionPoints::calculate($in['size']['fp'], $trace),
            'loc' => Loc::calculate($in['size']['loc'], $trace, $warnings),
        };

        $effort = EffortEstimator::estimate($model, $size, $category, $multiplier, (float) $confidence, $trace, $warnings, $own);
        $costResult = CostEstimator::estimate($effort, $rate, (float) $overhead, $ai, (float) $confidence, new Random($seed), $iterations, $trace, $extras);
        foreach ($extras as $k => $amount) {
            if ($amount > 0 && ($scope[$k] ?? '') === 'excluded') {
                Warnings::add($warnings, 'scope_cost_conflict', ['item' => $k]);
            }
        }

        $value = null;
        if (isset($in['value'])) {
            if (!is_array($in['value'])) {
                throw new ValidationException(['value must be an object']);
            }
            $value = ValueEstimator::estimate($in['value'], $trace, $warnings);
        }

        if ($margin === null) {
            $margin = PriceRange::DEFAULT_MARGIN;
            Warnings::add($warnings, 'margin_default', ['margin' => PriceRange::DEFAULT_MARGIN]);
        }
        if ($capture === null && $value !== null) {
            $capture = PriceRange::DEFAULT_VALUE_CAPTURE;
            Warnings::add($warnings, 'capture_default', PriceRange::DEFAULT_VALUE_CAPTURE);
        }
        $pe = new Errors();
        $margin = $pe->positive($margin, 'pricing.margin', true);
        if ($capture !== null) {
            [$c0, $c1] = $pe->range($capture, 'pricing.value_capture');
            if ($c1 > 1) {
                $pe->add('pricing.value_capture must be between 0 and 1');
            }
            $capture = [$c0, $c1];
        }
        $pe->throwIfAny();
        $price = PriceRange::calculate($costResult, $value['cash'] ?? null, $margin, $capture ?? [0.0, 0.0], $trace, $warnings);

        // Yearly maintenance is a separate fee after hand-over: shown next to the price, never added to it.
        $maintenanceYear = null;
        if ($maintenance !== null) {
            $maintenanceYear = ['low' => $price['suggested']['low'] * $maintenance, 'high' => $price['suggested']['high'] * $maintenance];
            $trace->add('price.maintenance', 'maintenance per year = suggested price * maintenance_rate (not part of the price)', ['maintenance_rate' => $maintenance], array_map(static fn (float $v): float => round($v), $maintenanceYear), null);
        }

        return [
            'schema' => self::OUTPUT_SCHEMA,
            'model' => [
                'id' => $model->id,
                'version' => $model->version,
                'provisional' => $model->provisional,
                'dataset' => $model->dataset,
                'accuracy' => $model->accuracy,
            ],
            'build_category' => $category,
            'confidence' => (float) $confidence,
            'seed' => $seed,
            'size' => ['method' => $method, 'unit' => $model->sizeUnit, 'value' => round($size, 2)],
            'effort_hours' => self::rounded($effort, ['low', 'median', 'high']),
            'cost_myr' => self::rounded($costResult, ['low', 'median', 'high', 'mean', 'ai_myr', 'extras_myr']),
            'value_myr' => $value === null ? null : self::rounded($value, ['low', 'mid', 'high']) + ['cash' => self::rounded($value['cash'], ['low', 'mid', 'high'])],
            'price_myr' => [
                'basis' => $price['basis'],
                'floor' => round($price['floor']),
                'ceiling' => $price['ceiling'] === null ? null : round($price['ceiling']),
                'suggested' => self::rounded($price['suggested'], ['low', 'high']),
                'maintenance_year' => $maintenanceYear === null ? null : self::rounded($maintenanceYear, ['low', 'high']),
            ],
            'warnings' => $warnings,
            'trace' => $trace->steps(),
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    private function model(string $method, mixed $requested): Model
    {
        if ($requested !== null && !is_string($requested)) {
            throw new ValidationException(['options.model must be a model id string']);
        }
        $model = $requested === null ? $this->models->defaultFor($method) : $this->models->get($requested);
        if ($model === null) {
            throw new ValidationException(['No model found for ' . ($requested ?? "method $method")]);
        }
        if ($model->method !== $method) {
            throw new ValidationException(["Model {$model->id} is for method {$model->method}, not $method"]);
        }
        return $model;
    }

    /**
     * @param array<string, float> $values
     * @param list<string> $keys
     * @return array<string, float>
     */
    private static function rounded(array $values, array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = round($values[$k]);
        }
        return $out;
    }
}
