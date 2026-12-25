<?php

declare(strict_types=1);

namespace SystemValuation\Pricing;

use SystemValuation\Errors;

/**
 * What the price covers: each item is "included" or "excluded" (left out = not stated).
 * It changes no number; it is checked here so the report can print it as the quote's boundary.
 */
final class Scope
{
    public const ITEMS = ['deployment', 'training', 'uat', 'hosting', 'licences', 'data_migration', 'content_entry', 'security_test', 'source_code', 'maintenance'];
    public const STATES = ['included', 'excluded'];
    public const MAX_WARRANTY_MONTHS = 120;
    public const MAX_NOTES = 500;

    /** @return array<string, string> item => state */
    public static function check(mixed $scope, Errors $e): array
    {
        if ($scope === null) {
            return [];
        }
        if (!is_array($scope)) {
            $e->add('scope must be an object');
            return [];
        }
        $items = $scope['items'] ?? [];
        if (!is_array($items)) {
            $e->add('scope.items must be an object');
            $items = [];
        }
        foreach ($items as $item => $state) {
            if (!in_array($item, self::ITEMS, true)) {
                $e->add("scope.items.$item is not one of " . implode(', ', self::ITEMS));
            } elseif (!in_array($state, self::STATES, true)) {
                $e->add("scope.items.$item must be included or excluded");
            }
        }
        $months = $scope['warranty_months'] ?? 0;
        if (!is_int($months) || $months < 0 || $months > self::MAX_WARRANTY_MONTHS) {
            $e->add('scope.warranty_months must be an integer from 0 to ' . self::MAX_WARRANTY_MONTHS);
        }
        $notes = $scope['notes'] ?? '';
        if (!is_string($notes) || mb_strlen($notes) > self::MAX_NOTES) {
            $e->add('scope.notes must be text of at most ' . self::MAX_NOTES . ' characters');
        }
        return $items;
    }
}
