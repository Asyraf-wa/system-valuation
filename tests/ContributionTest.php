<?php

declare(strict_types=1);

use SystemValuation\Contribution\ContributionSchema;
use SystemValuation\Contribution\ContributionValidator;

$valid = static fn (array $over = []): array => array_merge([
    'contributor_type' => 'freelancer', 'client_type' => 'private_sme', 'domain' => 'retail', 'project_type' => 'new',
    'platform' => 'web', 'year_end' => '2025', 'duration_months' => '4', 'ai_code_share' => '11_50',
    'usecases_average' => '6', 'actors_complex' => '2',
    'effort_hours' => '1,200', 'effort_source' => 'timesheet', 'phases_covered' => ['build', 'req', 'test'], 'team_size_peak' => '3',
    'cost_myr' => '48700', 'price_final_myr' => '60000', 'pricing_model' => 'fixed', 'confidence' => '4',
    'consent_read' => 'yes', 'consent_voluntary' => 'yes', 'consent_right_to_share' => 'yes', 'consent_use' => 'yes',
], $over);

$codes = static fn (array $r): array => array_map(static fn ($e) => $e['code'], $r['errors']);

return [
    'schema fields plus derived fields equal template.csv columns, in order' => function (): void {
        $header = str_getcsv(trim((string) file_get_contents(dirname(__DIR__) . '/data/local/template.csv')), ',', '"', '');
        $row = ContributionValidator::toTemplateRow([], 2026);
        assert_same($header, array_keys($row));
        foreach (ContributionSchema::DERIVED as $f) {
            assert_true(!isset(ContributionSchema::FIELDS[$f]), "$f must not be a form field");
        }
    },
    'valid contribution: typed record, derived build_category, no errors' => function () use ($valid, $codes): void {
        $r = ContributionValidator::validate($valid(), 2026);
        assert_same([], $codes($r));
        assert_same(1200.0, $r['record']['effort_hours']);
        assert_same(2025, $r['record']['year_end']);
        assert_same(6, $r['record']['usecases_average']);
        assert_same('req;build;test', $r['record']['phases_covered'], 'multi kept in dictionary order');
        assert_same('ai_assisted', $r['record']['build_category']);
        assert_same(null, $r['record']['notes']);
        assert_same(false, $r['consent']['consent_open_publish']);
        assert_same([], $r['flags']);
    },
    'build_category follows the dictionary thresholds' => function () use ($valid): void {
        foreach (['0' => 'traditional', '1_10' => 'traditional', '11_50' => 'ai_assisted', '51_90' => 'ai_generated', '91_100' => 'ai_generated', 'unknown' => null] as $share => $cat) {
            $r = ContributionValidator::validate($valid(['ai_code_share' => (string) $share]), 2026);
            assert_same($cat, $r['record']['build_category'], "share $share");
        }
    },
    'required fields, consent and size are enforced' => function () use ($codes): void {
        $r = ContributionValidator::validate([], 2026);
        $c = $codes($r);
        foreach (['contributor_type', 'effort_hours', 'phases_covered', 'confidence'] as $f) {
            assert_same('required', $c[$f] ?? null, $f);
        }
        assert_same('consent_required', $c['consent_use'] ?? null);
        assert_true(!isset($c['consent_open_publish']), 'open publishing is optional');
        assert_same('size_required', $c['size'] ?? null);
    },
    'bad values give codes, not text' => function () use ($valid, $codes): void {
        $r = ContributionValidator::validate($valid([
            'domain' => 'space', 'year_end' => '2030', 'team_size_peak' => '2.5', 'cost_myr' => 'banyak',
            'confidence' => '9', 'phases_covered' => ['build', 'coffee'], 'notes' => str_repeat('x', 2001),
        ]), 2026);
        $c = $codes($r);
        assert_same('invalid_option', $c['domain']);
        assert_same('out_of_range', $c['year_end']);
        assert_same(2026, $r['errors']['year_end']['params']['max']);
        assert_same('not_integer', $c['team_size_peak']);
        assert_same('not_number', $c['cost_myr']);
        assert_same('out_of_range', $c['confidence']);
        assert_same('invalid_option', $c['phases_covered']);
        assert_same('too_long', $c['notes']);
    },
    'student project without client cannot carry a price' => function () use ($valid, $codes): void {
        $r = ContributionValidator::validate($valid(['client_type' => 'none']), 2026);
        $c = $codes($r);
        assert_same('price_without_client', $c['price_final_myr']);
        assert_same('pricing_without_client', $c['pricing_model']);
        $ok = ContributionValidator::validate($valid(['client_type' => 'none', 'price_final_myr' => '', 'pricing_model' => 'none']), 2026);
        assert_same([], $codes($ok));
    },
    'zero cost or price is rejected' => function () use ($valid, $codes): void {
        $c = $codes(ContributionValidator::validate($valid(['cost_myr' => '0']), 2026));
        assert_same('must_be_positive', $c['cost_myr']);
    },
    'implied rate outside RM 10-1,000 per hour is flagged, not rejected' => function () use ($valid, $codes): void {
        $r = ContributionValidator::validate($valid(['cost_myr' => '5000']), 2026);  // 5000 / 1200 = 4.2
        assert_same([], $codes($r));
        assert_same(['implied_rate_outside_range'], $r['flags']);
    },
];
