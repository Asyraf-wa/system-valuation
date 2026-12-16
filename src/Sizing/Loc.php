<?php

declare(strict_types=1);

namespace SystemValuation\Sizing;

use SystemValuation\Errors;
use SystemValuation\Trace;
use SystemValuation\Warnings;

/**
 * Size in thousands of source lines, given directly or from `scc --format json`
 * output (docs/REFERENCES.md [9]). Only for systems whose code already exists.
 */
final class Loc
{
    /**
     * @param array<string, mixed> $in size.loc from the input document
     * @param list<array<string, mixed>> $warnings
     */
    public static function calculate(array $in, Trace $trace, array &$warnings): float
    {
        $e = new Errors();
        if (array_key_exists('kloc', $in)) {
            $kloc = $e->positive($in['kloc'], 'size.loc.kloc');
            $e->throwIfAny();
            $trace->add('size.loc.total', 'KSLOC given directly', [], $kloc, null);
        } elseif (array_key_exists('scc', $in)) {
            $code = self::sccCodeLines($in['scc'], $e);
            $e->throwIfAny();
            $kloc = $code / 1000;
            $trace->add('size.loc.total', 'KSLOC = sum(Code lines over languages in scc output) / 1000', ['code_lines' => $code], round($kloc, 3), '[9] scc');
        } else {
            $e->add('size.loc needs "kloc" or "scc"');
            $e->throwIfAny();
            return 0.0; // unreachable
        }
        Warnings::add($warnings, 'loc_after_code');
        return $kloc;
    }

    /** Accepts the language list from scc JSON output, or an object with "languageSummary". */
    private static function sccCodeLines(mixed $scc, Errors $e): int
    {
        if (is_array($scc) && isset($scc['languageSummary']) && is_array($scc['languageSummary'])) {
            $scc = $scc['languageSummary'];
        }
        if (!is_array($scc) || !array_is_list($scc) || $scc === []) {
            $e->add('size.loc.scc must be the JSON array printed by `scc --format json`');
            return 0;
        }
        $code = 0;
        foreach ($scc as $i => $lang) {
            if (!is_array($lang) || !is_int($lang['Code'] ?? null) || $lang['Code'] < 0) {
                $e->add("size.loc.scc[$i].Code must be a non-negative integer");
                continue;
            }
            $code += $lang['Code'];
        }
        if ($code === 0) {
            $e->add('size.loc.scc reports no code lines');
        }
        return $code;
    }
}
