<?php
/*
  CSRF protection. Every POST is checked automatically (see verify_csrf(), called from helpers.php).

  In every form:          <form method="post"> <?= csrf_field() ?> … </form>
  In JavaScript fetch():  headers: { 'X-CSRF-Token': csrfToken() }   (token is in <meta name="csrf-token">)
  After login / logout:   csrf_rotate();
  Skip on one page:       define('SKIP_CSRF', true);  before requiring helpers.php (e.g. a webhook
                          that checks its own signature).

  When the token is missing or wrong (usually: the session expired while the page was open),
  the visitor is sent back to the same page with a warning toast and the form filled in again
  (password fields excepted).
*/

const CSRF_FIELD = '_token';
const CSRF_HEADER = 'HTTP_X_CSRF_TOKEN';

/** The token for this session, created on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

/** Hidden input for a form. */
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_FIELD . '" value="' . csrf_token() . '">';
}

/** New token, e.g. after login or logout, so an old token can't be reused. */
function csrf_rotate(): void
{
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

/** Check the token on POST, PUT, PATCH and DELETE. On failure: back to the same page, input kept. */
function verify_csrf(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (PHP_SAPI === 'cli' || in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) || defined('SKIP_CSRF')) {
        return;
    }
    $sent = $_POST[CSRF_FIELD] ?? $_SERVER[CSRF_HEADER] ?? '';
    $expected = $_SESSION['_csrf'] ?? '';
    if (is_string($sent) && $expected !== '' && hash_equals($expected, $sent)) {
        return;
    }

    // Requests from fetch(): answer with JSON instead of a redirect.
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code(419);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'csrf', 'message' => __('Your session expired. Please try again.')]);
        exit;
    }

    // Keep what was typed (never passwords or the token itself) so nothing is lost.
    $_SESSION['_old_input'] = array_filter(
        $_POST,
        fn ($key) => $key !== CSRF_FIELD && !str_contains(strtolower((string) $key), 'password'),
        ARRAY_FILTER_USE_KEY
    );
    flash(__('Your session expired. Please try again.'), 'warning');
    redirect($_SERVER['REQUEST_URI'] ?? 'index.php');
}

/** Input kept from a request that failed the CSRF check (read once, by old()). */
function take_old_input(): void
{
    $GLOBALS['__old_input'] = $_SESSION['_old_input'] ?? [];
    unset($_SESSION['_old_input']);
}
