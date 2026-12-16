<?php

declare(strict_types=1);

namespace SystemValuation\Contribution;

/**
 * Turns saved contributions into rows for the open dataset (data/local/), following the
 * anonymisation procedure in docs/data-collection/ETHICS-PDPA.md §3:
 *
 *   1. only contributions with consent_open_publish are published;
 *   2. no identifying raw fields exist (the web form never collects them);
 *   3. each published project gets a random-looking ID (SV-0001 …), stable across exports;
 *   4. money and effort are rounded to 2 significant figures;
 *   5. k-anonymity (k = 3) on domain + client_type + platform + year_end: year_end becomes a
 *      2-year range, then rare domain and platform values become "other"; rows still unique
 *      are withheld;
 *   6. free text (notes, ai_tools) is listed for manual review, with hints for e-mail
 *      addresses, links and phone numbers.
 *
 * Steps 7 (second review) and 8 (CHANGELOG) stay manual. Pure: no file access.
 */
final class Anonymiser
{
    public const K = 3;

    /** Quasi-identifiers checked for k-anonymity (ETHICS-PDPA.md §3 step 5). */
    public const QUASI_IDENTIFIERS = ['domain', 'client_type', 'platform', 'year_end'];

    /** Rounded to 2 significant figures (DICTIONARY.md §7). */
    public const ROUNDED = ['ai_cost_myr', 'effort_hours', 'rate_myr_hour', 'cost_myr', 'price_quoted_myr', 'price_final_myr', 'benefit_myr_year'];

    public const FREE_TEXT = ['notes', 'ai_tools'];

    /**
     * @param list<array<string, mixed>> $contributions decoded files saved by the web form
     * @param array<string, string> $idMap reference => project_id from earlier exports
     * @param string $salt secret used only to order new IDs, so they do not follow submission order
     * @return array{rows: list<array<string, mixed>>, id_map: array<string, string>, report: array<string, mixed>}
     */
    public static function anonymise(array $contributions, array $idMap, string $salt): array
    {
        $report = [
            'total' => count($contributions), 'published' => 0, 'k' => self::K,
            'no_open_consent' => [], 'withheld' => [], 'year_end_as_range' => false,
            'domain_to_other' => [], 'platform_to_other' => [], 'text_review' => [], 'flags' => [],
        ];

        // 1. Consent filter.
        $open = [];
        foreach ($contributions as $c) {
            $ref = (string) ($c['reference'] ?? '');
            if (($c['consent']['consent_open_publish'] ?? false) !== true) {
                $report['no_open_consent'][] = $ref;
                continue;
            }
            $row = ContributionValidator::toTemplateRow($c['record'] ?? [], (int) ($c['submitted_year'] ?? 0));
            // 4. Rounding.
            foreach (self::ROUNDED as $f) {
                if (is_int($row[$f]) || is_float($row[$f])) {
                    $row[$f] = self::roundSignificant((float) $row[$f], 2);
                }
            }
            $open[$ref] = ['row' => $row, 'flags' => $c['flags'] ?? []];
        }

        // 5. k-anonymity.
        $rows = array_map(static fn (array $o): array => $o['row'], $open);
        if (self::failing($rows) !== []) {
            $report['year_end_as_range'] = true;
            foreach ($rows as &$r) {
                $r['year_end'] = self::yearRange($r['year_end']);
            }
            unset($r);
        }
        foreach (['domain' => 'domain_to_other', 'platform' => 'platform_to_other'] as $field => $key) {
            foreach (self::failing($rows) as $ref) {
                if ($rows[$ref][$field] !== 'other') {
                    $rows[$ref][$field] = 'other';
                    $report[$key][] = $ref;
                }
            }
        }
        foreach (self::failing($rows) as $ref) {
            $report['withheld'][$ref] = 'unique_after_generalisation';
            unset($rows[$ref]);
        }

        // 3. IDs: keep earlier ones, then number new ones in salted-hash order.
        $next = 1 + max([0, ...array_map(static fn (string $id): int => (int) substr($id, 3), array_values($idMap))]);
        $new = array_values(array_diff(array_keys($rows), array_keys($idMap)));
        usort($new, static fn (string $a, string $b): int => strcmp(hash('sha256', $salt . $a), hash('sha256', $salt . $b)));
        foreach ($new as $ref) {
            $idMap[$ref] = sprintf('SV-%04d', $next++);
        }

        $out = [];
        foreach ($rows as $ref => $row) {
            $id = $idMap[$ref];
            $row['project_id'] = $id;
            $out[$id] = $row;
            // 6. Free text.
            foreach (self::FREE_TEXT as $f) {
                if (is_string($row[$f]) && trim($row[$f]) !== '') {
                    $report['text_review'][$id][$f] = self::textHints($row[$f]);
                }
            }
            if ($open[$ref]['flags'] !== []) {
                $report['flags'][$id] = $open[$ref]['flags'];
            }
        }
        ksort($out);
        ksort($report['text_review']);
        ksort($report['flags']);
        $report['published'] = count($out);
        $report['domain_to_other'] = array_values(array_intersect_key($idMap, array_flip($report['domain_to_other'])));
        $report['platform_to_other'] = array_values(array_intersect_key($idMap, array_flip($report['platform_to_other'])));

        return ['rows' => array_values($out), 'id_map' => $idMap, 'report' => $report];
    }

    public static function roundSignificant(float $x, int $digits): float|int
    {
        if ($x == 0.0) {
            return 0;
        }
        $scale = $digits - 1 - (int) floor(log10(abs($x)));
        $r = round($x, $scale);
        return $scale <= 0 ? (int) $r : $r;
    }

    /** 2-year range starting on an even year, e.g. 2025 -> "2024-2025". */
    public static function yearRange(mixed $year): mixed
    {
        if (!is_int($year)) {
            return $year;
        }
        $start = $year - ($year % 2);
        return $start . '-' . ($start + 1);
    }

    /**
     * References of rows whose quasi-identifier combination occurs fewer than K times.
     *
     * @param array<string, array<string, mixed>> $rows
     * @return list<string>
     */
    public static function failing(array $rows): array
    {
        $key = static fn (array $r): string => implode('|', array_map(static fn (string $f): string => (string) $r[$f], self::QUASI_IDENTIFIERS));
        $counts = array_count_values(array_map($key, $rows));
        $fail = [];
        foreach ($rows as $ref => $r) {
            if ($counts[$key($r)] < self::K) {
                $fail[] = (string) $ref;
            }
        }
        return $fail;
    }

    /** @return list<string> what the reviewer should look for; the review itself is always manual */
    public static function textHints(string $text): array
    {
        $hints = [];
        if (preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+/u', $text)) {
            $hints[] = 'email';
        }
        if (preg_match('~https?://|www\.|\b[a-z0-9-]+\.(com|my|net|org|gov|edu)\b~iu', $text)) {
            $hints[] = 'link';
        }
        if (preg_match('/(?:\d[\s-]?){7,}/u', $text)) {
            $hints[] = 'phone_or_id_number';
        }
        if (preg_match('/\b(Sdn\.? Bhd|Bhd|Berhad|Enterprise|Holdings|Universiti|University|Kementerian|Jabatan)\b/iu', $text)) {
            $hints[] = 'organisation_name';
        }
        return $hints;
    }
}
