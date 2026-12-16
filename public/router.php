<?php
/*
  Router for PHP's built-in server only:   php -S localhost:8150 router.php
  - blocks private folders and shows 404.php for anything missing
  - sends static files compressed and with cache headers, like Apache with .htaccess does,
    so Lighthouse scores measured on the dev server match production
  Apache uses .htaccess for the same rules; on nginx see the README.
*/
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (preg_match('#^/(includes|lang|tests|bin)(/|$)|/\.#', $path)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return true;
}
if ($path === '/') {
    return false; // index.php
}
$file = realpath(__DIR__ . $path);
if ($file === false || !is_file($file) || !str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return true;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if ($ext === 'php') {
    return false; // run it
}

$types = [
    'css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json', 'webmanifest' => 'application/manifest+json',
    'svg' => 'image/svg+xml', 'png' => 'image/png', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
    'md' => 'text/plain; charset=utf-8', 'txt' => 'text/plain; charset=utf-8',
];
if (!isset($types[$ext])) {
    return false; // anything else: the built-in server decides
}
header('Content-Type: ' . $types[$ext]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: ' . (in_array($ext, ['css', 'js', 'woff2'], true) ? 'public, max-age=31536000, immutable' : 'public, max-age=604800'));

$body = file_get_contents($file);
$compressible = !in_array($ext, ['png', 'ico', 'woff2'], true);
if ($compressible && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
    $body = gzencode($body, 6);
    header('Content-Encoding: gzip');
    header('Vary: Accept-Encoding');
}
header('Content-Length: ' . strlen($body));
echo $body;
return true;
