<?php

declare(strict_types=1);

namespace SystemValuation\Estimation;

use SystemValuation\Errors;
use SystemValuation\Model\Model;
use SystemValuation\Trace;
use SystemValuation\Valuator;
use SystemValuation\Warnings;

/**
 * The user's own finished projects set the level of the effort model (the intercept a);
 * the slope b and sigma stay those of the model, because a few projects cannot show them.
 * With b = 1 (use case points) exp(a) is the geometric mean of the user's hours per point.
 *
 * a_own = mean( ln(hours_i) - b*ln(size_i) - ln(category multiplier_i) )
 * The mean of n projects is itself uncertain, so sigma^2 becomes sigma^2 * (1 + 1/n):
 * the usual variance of a prediction from a mean when sigma is known.
 */
final class OwnProjects
{
    public const MAX = 50;

    /** @return list<array{size: float, hours: float, build_category: string}> */
    public static function parse(mixed $in, Errors $e): array
    {
        if ($in === null) {
            return [];
        }
        if (!is_array($in) || !array_is_list($in) || count($in) > self::MAX) {
            $e->add('own_projects must be a list of at most ' . self::MAX . ' projects');
            return [];
        }
        $out = [];
        foreach ($in as $i => $p) {
            $path = "own_projects[$i]";
            if (!is_array($p)) {
                $e->add("$path must be an object {size, hours, build_category}");
                continue;
            }
            $category = $p['build_category'] ?? null;
            if (!in_array($category, Valuator::BUILD_CATEGORIES, true)) {
                $e->add("$path.build_category must be one of " . implode(', ', Valuator::BUILD_CATEGORIES));
                $category = 'traditional';
            }
            $out[] = [
                'size' => $e->positive($p['size'] ?? null, "$path.size"),
                'hours' => $e->positive($p['hours'] ?? null, "$path.hours"),
                'build_category' => $category,
            ];
        }
        return $out;
    }

    /** @param list<array{size: float, hours: float, build_category: string}> $projects */
    public static function usedAi(array $projects): bool
    {
        return array_diff(array_column($projects, 'build_category'), ['traditional']) !== [];
    }

    /**
     * @param non-empty-list<array{size: float, hours: float, build_category: string}> $projects
     * @param list<array<string, mixed>> $warnings
     */
    public static function intercept(array $projects, Model $model, Trace $trace, array &$warnings): float
    {
        $sum = 0.0;
        foreach ($projects as $p) {
            $sum += log($p['hours']) - $model->b * log($p['size']) - log($model->buildCategories[$p['build_category']]['effort_multiplier']);
        }
        $n = count($projects);
        $a = $sum / $n;
        $trace->add(
            'effort.own_projects',
            'a = mean(ln(hours) - b * ln(size) - ln(category multiplier)) over your own projects',
            ['projects' => $projects, 'model_a' => $model->a, 'b' => $model->b],
            ['n' => $n, 'a' => round($a, 4)] + ($model->b == 1.0 ? ['hours_per_unit' => round(exp($a), 2)] : []),
            null,
        );
        Warnings::add($warnings, 'own_projects', ['n' => $n]);
        return $a;
    }
}
