<?php

declare(strict_types=1);

// Dependency-free test runner. Each tests/*Test.php returns array<string, callable>.
// Run: php tests/run.php   (or via Docker, see README)

require dirname(__DIR__) . '/src/autoload.php';
require __DIR__ . '/assert.php';

$files = glob(__DIR__ . '/*Test.php') ?: [];
$passed = 0;
$failed = [];
foreach ($files as $file) {
    $suite = basename($file, '.php');
    foreach (require $file as $name => $test) {
        try {
            $test();
            $passed++;
            echo '.';
        } catch (Throwable $e) {
            $failed[] = "$suite :: $name\n    " . get_class($e) . ': ' . $e->getMessage()
                . "\n    at " . basename($e->getFile()) . ':' . $e->getLine();
            echo 'F';
        }
    }
}
echo "\n\n";
foreach ($failed as $f) {
    echo "FAIL $f\n\n";
}
printf("%d passed, %d failed\n", $passed, count($failed));
exit($failed === [] ? 0 : 1);
