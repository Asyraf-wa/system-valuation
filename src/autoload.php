<?php

declare(strict_types=1);

// Autoloader for use without Composer (PSR-4: SystemValuation\ => src/).
spl_autoload_register(static function (string $class): void {
    $prefix = 'SystemValuation\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
