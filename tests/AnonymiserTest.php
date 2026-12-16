<?php

declare(strict_types=1);

use SystemValuation\Contribution\Anonymiser;
use SystemValuation\Contribution\ContributionValidator;

// A saved contribution, as the web form writes it (record from the real validator).
$saved = static function (string $ref, array $over = [], bool $open = true): array {
    $in = array_merge([
        'contributor_type' => 'freelancer', 'client_type' => 'private_sme', 'domain' => 'retail', 'project_type' => 'new',
        'platform' => 'web', 'year_end' => '2025', 'duration_months' => '4', 'ai_code_share' => '11_50',
        'usecases_average' => '6', 'effort_hours' => '1234', 'effort_source' => 'timesheet', 'phases_covered' => ['build'],
        'team_size_peak' => '3', 'cost_myr' => '48700', 'price_final_myr' => '61250', 'pricing_model' => 'fixed', 'confidence' => '4',
        'consent_read' => 'yes', 'consent_voluntary' => 'yes', 'consent_right_to_share' => 'yes', 'consent_use' => 'yes',
        'consent_open_publish' => $open ? 'yes' : '',
    ], $over);
    $r = ContributionValidator::validate($in, 2026);
    assert_same([], $r['errors'], "fixture $ref is valid");
    return ['reference' => $ref, 'submitted_year' => 2026, 'consent' => $r['consent'], 'record' => $r['record'], 'flags' => $r['flags']];
};

return [
    'rounds to 2 significant figures' => function (): void {
        assert_same(49000, Anonymiser::roundSignificant(48700, 2));
        assert_same(1200, Anonymiser::roundSignificant(1234, 2));
        assert_same(85, Anonymiser::roundSignificant(85.4, 2));
        assert_same(4.5, Anonymiser::roundSignificant(4.46, 2));
        assert_same(0, Anonymiser::roundSignificant(0, 2));
    },
    'only open-consent rows are published, rounded, with SV IDs' => function () use ($saved): void {
        $in = [$saved('C-1'), $saved('C-2'), $saved('C-3'), $saved('C-4', [], false)];
        $r = Anonymiser::anonymise($in, [], 'salt');
        assert_same(3, $r['report']['published']);
        assert_same(['C-4'], $r['report']['no_open_consent']);
        assert_same(['SV-0001', 'SV-0002', 'SV-0003'], array_column($r['rows'], 'project_id'));
        assert_same(49000, $r['rows'][0]['cost_myr']);
        assert_same(61000, $r['rows'][0]['price_final_myr']);
        assert_same(1200, $r['rows'][0]['effort_hours']);
        assert_same(2025, $r['rows'][0]['year_end'], 'no generalisation when every group has 3 rows');
        assert_true(!isset($r['id_map']['C-4']));
    },
    'rare combinations: year range, then domain and platform to other, else withheld' => function () use ($saved): void {
        $in = [
            $saved('A1'), $saved('A2'), $saved('A3', ['year_end' => '2024']),            // same group once years are ranges
            $saved('B1', ['domain' => 'health']), $saved('B2', ['domain' => 'finance']), // become domain "other"
            $saved('B3', ['domain' => 'other']),
            $saved('C1', ['client_type' => 'government']),                               // unique whatever happens
        ];
        $r = Anonymiser::anonymise($in, [], 'salt');
        assert_true($r['report']['year_end_as_range']);
        assert_same(['C1' => 'unique_after_generalisation'], $r['report']['withheld']);
        assert_same(6, $r['report']['published']);
        foreach ($r['rows'] as $row) {
            assert_same('2024-2025', $row['year_end']);
        }
        $domains = array_count_values(array_column($r['rows'], 'domain'));
        ksort($domains);
        assert_same(['other' => 3, 'retail' => 3], $domains);
        assert_same(2, count($r['report']['domain_to_other']), 'B3 was already other');
        assert_same([], Anonymiser::failing(array_combine(array_column($r['rows'], 'project_id'), $r['rows'])));
    },
    'IDs stay stable across exports and new ones continue the numbering' => function () use ($saved): void {
        $first = Anonymiser::anonymise([$saved('C-1'), $saved('C-2'), $saved('C-3')], [], 'salt');
        $second = Anonymiser::anonymise([$saved('C-1'), $saved('C-2'), $saved('C-3'), $saved('C-5')], $first['id_map'], 'other salt');
        foreach ($first['id_map'] as $ref => $id) {
            assert_same($id, $second['id_map'][$ref]);
        }
        assert_same('SV-0004', $second['id_map']['C-5']);
    },
    'new IDs do not follow submission order' => function () use ($saved): void {
        $refs = array_map(static fn (int $i): string => sprintf('C-%02d', $i), range(1, 12));
        $r = Anonymiser::anonymise(array_map($saved, $refs), [], 'fixed salt');
        assert_true(array_keys($r['id_map']) !== $refs, 'order is shuffled by the salted hash');
        $numbers = array_map(static fn (string $id): int => (int) substr($id, 3), array_values($r['id_map']));
        sort($numbers);
        assert_same(range(1, 12), $numbers);
    },
    'free text is listed for review, with hints' => function () use ($saved): void {
        $in = [
            $saved('T1', ['notes' => 'Built for Kedai Ali Sdn Bhd, call 012-345 6789 or ali@example.com']),
            $saved('T2', ['ai_tools' => 'Copilot; ChatGPT']), $saved('T3'),
        ];
        $r = Anonymiser::anonymise($in, [], 'salt');
        $review = $r['report']['text_review'];
        assert_same(2, count($review));
        $t1 = $review[$r['id_map']['T1']]['notes'];
        foreach (['email', 'phone_or_id_number', 'organisation_name'] as $hint) {
            assert_true(in_array($hint, $t1, true), "hint $hint");
        }
        assert_same([], $review[$r['id_map']['T2']]['ai_tools']);
    },
    'review flags from the form are carried to the report' => function () use ($saved): void {
        $in = [$saved('F1', ['cost_myr' => '500', 'effort_hours' => '1000']), $saved('F2'), $saved('F3')];
        $r = Anonymiser::anonymise($in, [], 'salt');
        assert_same([$r['id_map']['F1'] => ['implied_rate_outside_range']], $r['report']['flags']);
    },
];
