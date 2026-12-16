<?php
require_once __DIR__ . '/includes/helpers.php';

if (!headers_sent()) {
    http_response_code(404);
}
$code = 404;
$heading = __('Page not found');
$message = __('The page you are looking for does not exist or has been moved.');
require __DIR__ . '/includes/error-layout.php';
