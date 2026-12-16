<?php
/*
  Bootstrap: every page starts with   require __DIR__ . '/includes/helpers.php';
  It loads the config, starts the session, picks the language, installs the error handler
  and checks the CSRF token on every POST.
*/

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/brand.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/errors.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/engine.php';

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
}

boot_locale();
take_old_input();
verify_csrf();   // every POST must carry the session's CSRF token (includes/csrf.php)

/** Escape for HTML output. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Initials for an avatar: "Asyraf Wahi" -> "AW". */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

    return mb_strtoupper($first . $last);
}

/** True when the nav href points at the current script (query string included if given). */
function is_current(string $href): bool
{
    $path = parse_url($href, PHP_URL_PATH);
    $query = parse_url($href, PHP_URL_QUERY);
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    // Detail and form pages light up their list page.
    $parents = [];
    if (($parents[$script] ?? $script) !== $path) {
        return false;
    }
    if ($script !== $path) {
        return true;
    }
    parse_str($_SERVER['QUERY_STRING'] ?? '', $current);
    unset($current['lang']);

    return $query === null ? !isset($current['p']) : $query === http_build_query($current);
}

/** Redirect and stop (use after handling a POST: Post/Redirect/Get). */
function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** Current URL with some query parameters changed (null removes one). */
function url_with(array $changes): string
{
    parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    $path = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');

    return $path . ($query ? '?' . http_build_query($query) : '');
}

/**
 * URL of a file in assets/ with its version, e.g. assets/css/app.css?v=1730790000.
 * The version changes whenever the file changes, so browsers can cache assets for a year
 * (see .htaccess) and still get the new file right after a deploy.
 */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');

    return e($path . (is_file($file) ? '?v=' . filemtime($file) : ''));
}

/** Absolute URL for link previews and the manifest. */
function absolute_url(string $path = ''): string
{
    $base = APP_URL;
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Page header: title, description and an optional actions HTML string. */
function page_header(string $title, string $description = '', string $actions = ''): string
{
    $html = '<div class="page-header"><div><h1 class="page-title">' . e($title) . '</h1>';
    if ($description !== '') {
        $html .= '<p class="page-description">' . e($description) . '</p>';
    }
    $html .= '</div>';
    if ($actions !== '') {
        $html .= '<div class="page-actions">' . $actions . '</div>';
    }

    return $html . '</div>';
}

/** Status badge with an icon, so colour is never the only signal. */
function status_badge(string $status): string
{
    $map = [
        'active'  => ['success', 'check-circle', 'Active'],
        'pending' => ['warning', 'alert-triangle', 'Pending'],
        'failed'  => ['danger', 'x-circle', 'Failed'],
        'draft'   => ['info', 'info', 'Draft'],
    ];
    [$tone, $ico, $label] = $map[$status] ?? ['secondary', 'info', ucfirst($status)];

    return '<span class="badge badge-' . $tone . '">' . icon($ico) . e(__($label)) . '</span>';
}

/** Empty state with an icon, text and optional actions HTML. */
function empty_state(string $iconName, string $title, string $description = '', string $actions = ''): string
{
    $html = '<div class="empty"><div class="empty-icon">' . icon($iconName) . '</div><h3>' . e($title) . '</h3>';
    if ($description !== '') {
        $html .= '<p>' . e($description) . '</p>';
    }
    if ($actions !== '') {
        $html .= '<div class="page-actions">' . $actions . '</div>';
    }

    return $html . '</div>';
}

/** Pagination links for a list page. Keeps the other query parameters. */
function pagination(int $page, int $pages, int $total, int $from, int $to): string
{
    $html = '<div class="card-footer" style="justify-content: space-between">'
        . '<span class="small muted">' . e(__('Showing :from–:to of :total', ['from' => $from, 'to' => $to, 'total' => $total])) . '</span>'
        . '<nav class="row" aria-label="' . e(__('Pagination')) . '">';
    // A disabled Previous/Next is a <span>, not an <a> without href (search engines flag those).
    $step = fn (int $to, string $label, bool $ok) => $ok
        ? '<a class="btn btn-outline btn-sm" href="' . e(url_with(['page' => $to])) . '">' . e($label) . '</a>'
        : '<span class="btn btn-outline btn-sm" aria-disabled="true">' . e($label) . '</span>';
    $html .= $step($page - 1, __('Previous'), $page > 1);
    for ($i = 1; $i <= $pages; $i++) {
        $current = $i === $page ? ' aria-current="page"' : '';
        $html .= '<a class="btn btn-sm page-num' . ($current ? ' btn-secondary' : ' btn-ghost') . '" href="' . e(url_with(['page' => $i])) . '"' . $current . '>' . $i . '</a>';
    }

    return $html . $step($page + 1, __('Next'), $page < $pages) . '</nav></div>';
}

/** The submitted value of a field, to refill a form after a validation error. */
function old(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $GLOBALS['__old_input'][$key] ?? $default;

    return e(is_array($value) ? '' : (string) $value);
}

/** True when a checkbox was ticked in the submitted (or kept) input. */
function old_checked(string $key): bool
{
    return !empty($_POST[$key] ?? $GLOBALS['__old_input'][$key] ?? null);
}

/** Error text under a field, plus the matching aria attributes for the input. */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="field-error" id="' . e($key) . '-error">' . icon('x-circle', 'icon icon-inline') . ' ' . e($errors[$key]) . '</p>' : '';
}

function invalid_attrs(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . e($key) . '-error"' : '';
}
