<?php
/*
  Translations. English text is the key; lang/ms.php maps it to Malay.
  Usage:  <?= e(__('Save changes')) ?>   <?= e(__('Hello, :name', ['name' => $user])) ?>
  Switch: any URL with ?lang=ms (remembered in a cookie).
  Add a language: copy lang/ms.php to lang/xx.php and add 'xx' to LOCALES in config.php.
*/

$GLOBALS['__strings'] = [];
$GLOBALS['__locale'] = array_key_first(LOCALES);

function boot_locale(): void
{
    $locale = $_GET['lang'] ?? $_COOKIE['lang'] ?? array_key_first(LOCALES);
    if (!isset(LOCALES[$locale])) {
        $locale = array_key_first(LOCALES);
    }
    if (isset($_GET['lang']) && PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('lang', $locale, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    }
    $GLOBALS['__locale'] = $locale;
    $file = dirname(__DIR__) . '/lang/' . $locale . '.php';
    $GLOBALS['__strings'] = is_file($file) ? require $file : [];
}

/** Current language code, e.g. "en" or "ms". */
function locale(): string
{
    return $GLOBALS['__locale'];
}

/** Translate a string and fill :placeholders. Missing strings fall back to English. */
function __(string $text, array $replace = []): string
{
    $out = $GLOBALS['__strings'][$text] ?? $text;
    // Longest names first, so :to never eats the start of :total.
    uksort($replace, fn ($a, $b) => strlen($b) <=> strlen($a));
    foreach ($replace as $key => $value) {
        $out = str_replace(':' . $key, (string) $value, $out);
    }

    return $out;
}
