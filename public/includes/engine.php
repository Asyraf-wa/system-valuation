<?php
/*
  Bridge between the web pages and the engine in src/ (which has no I/O of its own).
  Session, files and output formatting live here, not in the engine.
*/

require_once PROJECT_ROOT . '/src/autoload.php';

use SystemValuation\Contribution\ContributionSchema;
use SystemValuation\Model\ModelRepository;
use SystemValuation\Valuator;
use SystemValuation\Warnings;

function models(): ModelRepository
{
    static $repo = null;

    return $repo ??= new ModelRepository(PROJECT_ROOT . '/models');
}

/** The evaluation on local projects (research/evaluate.py), or null when there is none yet. */
function local_evaluation(): ?array
{
    if (!is_file(EVALUATION_FILE)) {
        return null;
    }
    $doc = json_decode((string) file_get_contents(EVALUATION_FILE), true);
    return is_array($doc) && ($doc['schema'] ?? null) === 'system-valuation/evaluation@0.1' && is_array($doc['methods'] ?? null) ? $doc : null;
}

function valuator(): Valuator
{
    return new Valuator(models());
}

/** The estimate input kept for this visit (set by estimate.php, read by report.php). */
function current_input(): ?array
{
    $in = $_SESSION['estimate_input'] ?? null;

    return is_array($in) ? $in : null;
}

function set_current_input(array $in): void
{
    $_SESSION['estimate_input'] = $in;
}

/** A number rounded to 2 significant figures and grouped, e.g. 65203 -> "65,000". */
function sig(float $v, int $digits = 2): string
{
    if ($v == 0.0) {
        return '0';
    }
    $mag = (int) floor(log10(abs($v)));
    $decimals = max(0, $digits - 1 - $mag);
    $rounded = round($v, $digits - 1 - $mag);

    return number_format($rounded, $decimals, locale() === 'ms' ? '.' : '.', ',');
}

function myr(float $v): string
{
    return 'RM ' . sig($v);
}

/** A number with a fixed number of decimals, grouped. */
function num(float $v, int $decimals = 0): string
{
    return number_format($v, $decimals, '.', ',');
}

/** Engine warning in the page language. */
function warning_text(array $w): string
{
    $params = (array) ($w['params'] ?? []);
    if ($w['code'] === 'scope_cost_conflict') {
        $params['item'] = scope_labels()[$params['item']] ?? $params['item'];
    }
    return Warnings::format((string) $w['code'], $params, locale() === 'ms' ? 'ms' : 'en');
}

/** Engine disclaimer in the page language. */
function disclaimer_text(): string
{
    return __(Valuator::DISCLAIMER);
}

/**
 * Save a validated contribution as one JSON file. Returns the reference id the contributor
 * keeps to withdraw it later (no email is collected, so this id is the only link).
 */
/** Creates a private folder that Apache refuses to serve, even if it ends up under the web root by mistake. */
function private_dir(string $dir): string
{
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create a private folder');
    }
    if (!is_file("$dir/.htaccess")) {
        @file_put_contents("$dir/.htaccess", "Require all denied\n");
    }
    return $dir;
}

/**
 * Spam guard: true if this connection may save another contribution now, and counts it.
 * Stores only a keyed hash of the IP address and the day (the key is a random secret in the
 * contributions folder), with the times of saves in the last hour. Files older than a day are deleted.
 */
function contribution_slot(): bool
{
    $dir = private_dir(CONTRIBUTIONS_DIR . '/.ratelimit');
    $saltFile = CONTRIBUTIONS_DIR . '/.salt';
    if (!is_file($saltFile)) {
        file_put_contents($saltFile, bin2hex(random_bytes(32)), LOCK_EX);
        @chmod($saltFile, 0600);
    }
    $now = time();
    foreach (glob("$dir/*.json") ?: [] as $old) {
        if (filemtime($old) < $now - 86400) {
            @unlink($old);
        }
    }
    $key = hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . date('Ymd'), trim((string) file_get_contents($saltFile)));
    $file = "$dir/$key.json";
    $times = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    $times = array_values(array_filter($times, static fn ($t): bool => is_int($t) && $t > $now - 3600));
    if (count($times) >= CONTRIBUTION_RATE_LIMIT) {
        return false;
    }
    $times[] = $now;
    file_put_contents($file, json_encode($times), LOCK_EX);
    return true;
}

function save_contribution(array $result, ?array $estimateInput): string
{
    // The form promises not to ask for names: drop free text that may hold them.
    unset($estimateInput['project']['name'], $estimateInput['scope']['notes']);
    foreach (array_keys($estimateInput['own_projects'] ?? []) as $i) {
        unset($estimateInput['own_projects'][$i]['name']);
    }
    $dir = private_dir(CONTRIBUTIONS_DIR);
    $id = 'C-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $doc = [
        'schema' => ContributionSchema::VERSION,
        'reference' => $id,
        'submitted_at' => gmdate('c'),
        'submitted_year' => (int) date('Y'),
        'locale' => locale(),
        'consent' => $result['consent'],
        'record' => $result['record'],
        'flags' => $result['flags'],
        'estimate_input' => $estimateInput,
    ];
    $file = $dir . '/' . $id . '.json';
    $json = json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($file, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Cannot save the contribution');
    }
    @chmod($file, 0600);

    return $id;
}

/** Translated label for a form error code. */
function error_text(string $code, array $params = []): string
{
    return match ($code) {
        'required' => __('This field is required.'),
        'not_number' => __('Enter a number, e.g. 2500 or 2,500.'),
        'not_integer' => __('Enter a whole number.'),
        'out_of_range' => isset($params['max']) && $params['max'] !== null
            ? __('Enter a value from :min to :max.', ['min' => num((float) ($params['min'] ?? 0)), 'max' => num((float) $params['max'])])
            : __('Enter a value of at least :min.', ['min' => num((float) ($params['min'] ?? 0), 2)]),
        'low_above_high' => __('The high value must not be lower than the low value.'),
        'size_required' => __('Enter at least one size count.'),
        'invalid_option' => __('Choose one of the options.'),
        'too_long' => __('Too long: at most :max characters.', ['max' => $params['max'] ?? '']),
        'consent_required' => __('This statement must be agreed to take part.'),
        'price_without_client' => __('A project without a client has no price. Leave this empty.'),
        'pricing_without_client' => __('For a project without a client, choose "none".'),
        'must_be_positive' => __('Enter a value above 0, or leave it empty.'),
        'own_incomplete' => __('Each past project needs a size and its actual hours, both above 0.'),
        'ai_counted_twice' => __('Leave this empty: one of your past projects was built with AI, so its hours already include the AI effect.'),
        default => __('Check this value.'),
    };
}
