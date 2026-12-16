<?php
require_once __DIR__ . '/includes/helpers.php';

if (!headers_sent()) {
    http_response_code(500);
}
$code = 500;
$heading = __('Something went wrong');
$message = __('An unexpected error happened on our side. Please try again in a moment.');

// Details only when debugging (APP_DEBUG in includes/config.php). Never show them in production.
$error = $GLOBALS['__error'] ?? null;
if (APP_DEBUG && $error) {
    $details = '<details class="error-details" open><summary>' . e(get_class($error)) . '</summary><pre>'
        . e($error->getMessage() . "\n\n" . $error->getFile() . ':' . $error->getLine() . "\n\n" . $error->getTraceAsString())
        . '</pre></details>';
} elseif (APP_DEBUG) {
    $details = '<p class="small muted mt-4">' . e(__('Preview of the error page. Add ?throw=1 to see it with a real error.')) . '</p>';
    if (isset($_GET['throw'])) {
        throw new RuntimeException('Test error from 500.php?throw=1');
    }
}
require __DIR__ . '/includes/error-layout.php';
