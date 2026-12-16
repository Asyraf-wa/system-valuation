<?php

declare(strict_types=1);

use SystemValuation\Contribution\ContributionSchema;
use SystemValuation\Contribution\ContributionValidator;

// Runs bin/export-contributions on a temporary folder of saved contributions.
return [
    'export writes anonymised CSV, review file and ID map, never data/local' => function (): void {
        $tmp = sys_get_temp_dir() . '/sv-export-' . bin2hex(random_bytes(4));
        mkdir("$tmp/in", 0700, true);
        foreach (['C-20261216-AAAA0001', 'C-20261216-AAAA0002', 'C-20261216-AAAA0003', 'C-20261216-AAAA0004'] as $i => $ref) {
            $r = ContributionValidator::validate([
                'contributor_type' => 'student', 'client_type' => 'none', 'domain' => 'education', 'project_type' => 'new',
                'platform' => 'web', 'year_end' => '2026', 'duration_months' => '3', 'ai_code_share' => '51_90', 'usecases_simple' => '5',
                'effort_hours' => '333', 'effort_source' => 'reconstructed', 'phases_covered' => ['build'], 'team_size_peak' => '2',
                'pricing_model' => 'none', 'confidence' => '3', 'notes' => $i === 0 ? 'Email me at someone@example.com' : '',
                'consent_read' => 'yes', 'consent_voluntary' => 'yes', 'consent_right_to_share' => 'yes', 'consent_use' => 'yes',
                'consent_open_publish' => $i < 3 ? 'yes' : '',
            ], 2026);
            assert_same([], $r['errors']);
            file_put_contents("$tmp/in/$ref.json", json_encode(['schema' => ContributionSchema::VERSION, 'reference' => $ref, 'submitted_year' => 2026,
                'consent' => $r['consent'], 'record' => $r['record'], 'flags' => $r['flags']]));
        }
        file_put_contents("$tmp/in/C-broken.json", '{not json');

        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/bin/export-contributions')
            . ' --dir ' . escapeshellarg("$tmp/in") . ' --out-dir ' . escapeshellarg("$tmp/out") . ' --raw 2>&1';
        exec($cmd, $lines, $code);
        assert_same(0, $code, implode("\n", $lines));
        assert_true(str_contains($lines[0], '4 contribution(s) read, 3 exported, 1 without open-publishing consent, 0 withheld, 1 skipped'), $lines[0]);

        $stamp = date('Ymd');
        $csv = array_map(static fn (string $l): array => str_getcsv($l, ',', '"', ''), file("$tmp/out/projects-$stamp.csv", FILE_IGNORE_NEW_LINES));
        $header = str_getcsv(trim((string) file_get_contents(dirname(__DIR__) . '/data/local/template.csv')), ',', '"', '');
        assert_same($header, $csv[0]);
        assert_same(4, count($csv));
        $row = array_combine($header, $csv[1]);
        assert_same('330', $row['effort_hours']);
        assert_same('ai_generated', $row['build_category']);
        assert_true(str_starts_with($row['project_id'], 'SV-'));

        $review = (string) file_get_contents("$tmp/out/review-$stamp.md");
        assert_true(str_contains($review, '⚠️ email'), 'e-mail in notes is pointed out');
        assert_true(str_contains($review, 'C-broken.json'));
        assert_same(3, count(json_decode((string) file_get_contents("$tmp/out/id-map.json"), true)));
        assert_same(5, count(file("$tmp/out/all-raw-$stamp.csv")), 'raw file has every valid contribution');

        exec('rm -rf ' . escapeshellarg($tmp));
    },
];
