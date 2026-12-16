<?php

declare(strict_types=1);

// Every literal __('…') key in public/ must have a Malay translation (CTP-Theme rule: all text through __()).

$web = dirname(__DIR__) . '/public';

$keys = static function () use ($web): array {
    $files = array_merge(glob("$web/*.php") ?: [], glob("$web/includes/*.php") ?: []);
    $found = [];
    foreach ($files as $f) {
        $src = (string) file_get_contents($f);
        preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $m);
        foreach ($m[1] as $k) {
            $found[str_replace("\\'", "'", $k)] = basename($f);
        }
        preg_match_all('/__\(\s*"((?:[^"\\\\]|\\\\.)*)"/', $src, $m);
        foreach ($m[1] as $k) {
            $found[stripcslashes($k)] = basename($f);
        }
    }
    unset($found['Hello, :name']); // example in a comment
    return $found;
};

return [
    'every page string has a Malay translation' => function () use ($keys, $web): void {
        $ms = require "$web/lang/ms.php";
        $missing = [];
        foreach ($keys() as $k => $file) {
            if (!isset($ms[$k])) {
                $missing[] = "$file: $k";
            }
        }
        assert_same([], $missing);
    },
    'dynamic keys (nav groups, footer, engine disclaimer) are translated' => function () use ($web): void {
        $ms = require "$web/lang/ms.php";
        $config = (string) file_get_contents("$web/includes/config.php");
        preg_match_all("/^    '([^']+)' => \\[/m", $config, $groups);
        preg_match_all("/\\['title' => '([^']+)'/", $config, $titles);
        foreach (array_merge($groups[1], $titles[1], ['Source code', 'Report a problem', SystemValuation\Valuator::DISCLAIMER]) as $k) {
            if (in_array($k, ['green', 'teal', 'blue', 'violet', 'amber', 'rose'], true)) {
                continue;
            }
            assert_true(isset($ms[$k]), "missing: $k");
        }
    },
    'placeholders are kept in every translation' => function () use ($web): void {
        foreach (require "$web/lang/ms.php" as $en => $ms) {
            preg_match_all('/:[a-z]+/', $en, $a);
            preg_match_all('/:[a-z]+/', $ms, $b);
            $x = $a[0]; $y = $b[0];
            sort($x); sort($y);
            assert_same($x, $y, "placeholders in \"$en\"");
        }
    },
];
