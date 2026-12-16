<?php
/*
  Error pages. Uncaught exceptions and fatal errors show 500.php; abort(404) shows 404.php.
  With APP_DEBUG = true the 500 page also shows the error message and where it happened.
*/

/** Stop and show an error page, e.g. abort(404) when a record is not found. */
function abort(int $code = 404): never
{
    http_response_code($code);
    $file = dirname(__DIR__) . '/' . ($code === 404 ? '404' : '500') . '.php';
    require $file;
    exit;
}

function render_error_page(Throwable $error): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    error_log((string) $error);
    $GLOBALS['__error'] = $error;
    require dirname(__DIR__) . '/500.php';
}

set_exception_handler('render_error_page');

register_shutdown_function(function (): void {
    $last = error_get_last();
    if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        render_error_page(new ErrorException($last['message'], 0, $last['type'], $last['file'], $last['line']));
    }
});
