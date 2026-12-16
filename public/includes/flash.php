<?php
/*
  Flash messages: set one before a redirect, it shows as a toast on the next page.

    flash('Project saved');                       // success (default)
    flash('Could not save the project', 'error'); // error | warning | info | success
    redirect('projects.php');

  layout-end.php (and the auth and error layouts) print pending messages and app.js shows them.
  In JavaScript you can also call  toast('Copied', 'info').
*/

const FLASH_TYPES = ['success', 'error', 'warning', 'info'];

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'][] = ['type' => in_array($type, FLASH_TYPES, true) ? $type : 'info', 'message' => $message];
}

/** Take all pending messages (they are removed from the session). */
function pull_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $messages;
}

/** The toast container with pending messages, for the end of <body>. */
function flash_container(): string
{
    $json = json_encode(pull_flashes(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

    return '<div class="toasts" aria-live="polite" role="status" data-flash=\'' . $json . '\'></div>';
}
