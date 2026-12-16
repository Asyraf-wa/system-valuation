<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$run = static function (string $args) use ($root): array {
    exec(PHP_BINARY . " $root/bin/valuate $args 2>&1", $lines, $code);
    return [$code, implode("\n", $lines)];
};

return [
    'CLI JSON output parses and matches the engine schema' => function () use ($run, $root): void {
        [$code, $out] = $run("$root/examples/fp-vendor-project.json --format json");
        assert_same(0, $code, $out);
        $doc = json_decode($out, true, 64, JSON_THROW_ON_ERROR);
        assert_same('system-valuation/output@0.1', $doc['schema']);
    },
    'CLI text output in Malay and English' => function () use ($run, $root): void {
        [, $ms] = $run("$root/examples/ucp-student-project.json");
        assert_true(str_contains($ms, 'Julat harga cadangan'), $ms);
        assert_true(str_contains($ms, 'bukan fakta atau harga rasmi'));
        [, $en] = $run("$root/examples/ucp-student-project.json --lang en --trace");
        assert_true(str_contains($en, 'Suggested price range') && str_contains($en, 'size.ucp.total'));
    },
    'CLI exits 1 on invalid input, 2 on unreadable file' => function () use ($run, $root): void {
        $tmp = tempnam(sys_get_temp_dir(), 'sv');
        file_put_contents($tmp, '{"schema": "nope"}');
        [$code, $out] = $run($tmp);
        unlink($tmp);
        assert_same(1, $code);
        assert_true(str_contains($out, 'schema must be'));
        [$code] = $run("$root/does-not-exist.json");
        assert_same(2, $code);
    },
    'CLI lists models' => function () use ($run): void {
        [$code, $out] = $run('--models');
        assert_same(0, $code);
        assert_true(str_contains($out, 'fp-china') && str_contains($out, 'ucp-karner') && str_contains($out, 'loc-nasa93'));
    },
];
