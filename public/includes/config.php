<?php
/*
  Project settings (CTP-Theme config, adapted for system-valuation).
*/

const APP_NAME = 'Costra';
const APP_WORDMARK = 'COSTRA';
const APP_VERSION = '0.1.0';
const APP_DESCRIPTION = 'Estimate the cost, value and price range of a software system, with the evidence behind every number.';

// Full public URL without a trailing slash, e.g. https://costra.example.my. Set it on the server with the
// environment variable SV_APP_URL. Empty: worked out from the request.
define('APP_URL', rtrim((string) getenv('SV_APP_URL'), '/'));

// true: show error details on the 500 page. Always false in production.
const APP_DEBUG = false;

// Languages. The first is the default. Strings live in lang/<code>.php (English is the key).
const LOCALES = ['ms' => 'Bahasa Melayu', 'en' => 'English'];

const REPO_URL = 'https://github.com/Asyraf-wa/system-valuation';
const MAINTAINER_NAME = 'Asyraf';

// Footer links. Label => href. Labels are translated.
const FOOTER_LINKS = [
    'Privacy' => 'privacy.php',
    'Source code' => REPO_URL,
    'Report a problem' => REPO_URL . '/issues',
];

const DEFAULT_ACCENT = 'teal';
const ACCENTS = [
    'green'  => ['label' => 'Green',  'swatch' => '#34d399'],
    'teal'   => ['label' => 'Teal',   'swatch' => '#2dd4bf'],
    'blue'   => ['label' => 'Blue',   'swatch' => '#60a5fa'],
    'violet' => ['label' => 'Violet', 'swatch' => '#a78bfa'],
    'amber'  => ['label' => 'Amber',  'swatch' => '#fbbf24'],
    'rose'   => ['label' => 'Rose',   'swatch' => '#fb7185'],
];
const ACCENT_PICKER = true;

// Sidebar menu. Group names and titles are translated.
const NAV = [
    'Estimate' => [
        ['title' => 'Home',         'href' => 'index.php',    'icon' => 'home'],
        ['title' => 'New estimate', 'href' => 'estimate.php', 'icon' => 'plus'],
        ['title' => 'Report',       'href' => 'report.php',   'icon' => 'chart'],
    ],
    'Data' => [
        ['title' => 'Contribute a project', 'href' => 'contribute.php', 'icon' => 'upload'],
    ],
    'About' => [
        ['title' => 'Methods', 'href' => 'methods.php', 'icon' => 'file-text'],
        ['title' => 'Models',  'href' => 'models.php',  'icon' => 'activity'],
        ['title' => 'Privacy', 'href' => 'privacy.php', 'icon' => 'lock'],
    ],
];

// Engine (src/) and models (models/), one level above the web root.
define('PROJECT_ROOT', dirname(__DIR__, 2));

// Contributed projects are saved here as JSON files. Keep it outside the web root and out of git
// (data/private/ is in .gitignore). Override with the SV_CONTRIBUTIONS_DIR environment variable.
// Saved contributions per connection per hour (spam guard). The IP address is never stored: see contribution_slot().
define('CONTRIBUTION_RATE_LIMIT', (int) (getenv('SV_RATE_LIMIT') ?: 5));
define('CONTRIBUTIONS_DIR', getenv('SV_CONTRIBUTIONS_DIR') ?: PROJECT_ROOT . '/data/private/contributions');

// Accuracy on local projects, written by research/evaluate.py and shown on the Models page (F16).
// Override with SV_EVALUATION_FILE (the tests point it at a synthetic fixture).
define('EVALUATION_FILE', getenv('SV_EVALUATION_FILE') ?: PROJECT_ROOT . '/models/evaluation-local.json');
