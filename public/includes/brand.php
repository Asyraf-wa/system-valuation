<?php
/*
  The Code The Pixel logo. Reference: brand.php and docs/BRAND.md.
  Files for use outside the app (documents, slides, social): assets/brand/.
*/

/** The mark alone, in the current text colour (wrap it in .text-primary, .text-white…).
    The shape is read from assets/brand/mark.svg, so replacing that file changes the mark everywhere. */
function brand_mark(string $class = 'logo-mark'): string
{
    static $svg = null;
    if ($svg === null) {
        $src = (string) @file_get_contents(dirname(__DIR__) . '/assets/brand/mark.svg');
        $viewBox = preg_match('/viewBox="([^"]+)"/', $src, $m) ? $m[1] : '0 0 24 24';
        $width = preg_match('/stroke-width="([^"]+)"/', $src, $m) ? $m[1] : '2';
        $points = preg_match('/points="([^"]+)"/', $src, $m) ? $m[1] : '';
        $svg = '<svg class="%s" xmlns="http://www.w3.org/2000/svg" viewBox="' . htmlspecialchars($viewBox) . '" fill="none" stroke="currentColor" stroke-width="'
            . htmlspecialchars($width) . '" stroke-linejoin="miter" stroke-linecap="butt" aria-hidden="true" focusable="false"><polyline points="' . htmlspecialchars($points) . '"/></svg>';
    }

    return sprintf($svg, htmlspecialchars($class));
}

/**
 * The full logo: mark + wordmark (Titillium Web Bold, capitals).
 * $variant: '' (accent mark, normal text), 'inverse' (all white, for photos and colour panels).
 * $size: 'sm' (sidebar), '' (default), 'lg' (sign-in, hero).
 */
function brand_logo(string $variant = '', string $size = ''): string
{
    $classes = trim('logo ' . ($variant ? "logo-$variant " : '') . ($size ? "logo-$size" : ''));

    return '<span class="' . $classes . '" role="img" aria-label="' . e(APP_NAME) . '">'
        . brand_mark('logo-mark')
        . '<span class="logo-text" aria-hidden="true">' . e(APP_WORDMARK) . '</span></span>';
}
