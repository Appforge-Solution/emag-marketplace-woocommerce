#!/usr/bin/env php
<?php
/**
 * Sandbox smoke test: runs minimal read calls against a live eMAG account.
 *
 * Usage:
 *   EMAG_API_USER=user EMAG_API_PASS=pass EMAG_PLATFORM=emag_ro \
 *     php bin/emag-sandbox-smoke.php
 *
 * Env:
 *   EMAG_API_USER     (required) API username
 *   EMAG_API_PASS     (required) API password
 *   EMAG_PLATFORM     (optional, default emag_ro) one of emag_ro/emag_bg/emag_hu/fd_ro/fd_bg
 *   EMAG_PLUGIN_VER   (optional, default 0.9.0-smoke) plugin version sent in User-Agent
 *
 * Exits 0 on success (every call returned a parseable envelope), 1 on any failure.
 * Does NOT require WordPress to be loaded — uses {@see CurlHttpClient}.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

// Minimal WP shims so the plugin's src/ classes can run outside WP.
if (!function_exists('wp_json_encode')) {
    /**
     * @param mixed $data
     */
    function wp_json_encode($data, int $options = 0, int $depth = 512): string|false
    {
        return json_encode($data, $options, $depth);
    }
}

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClient;
use AppForge\EmagWooCommerce\Api\RateLimiter\NullRateLimiter;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Http\CurlHttpClient;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Support\SystemClock;

/**
 * Print a labelled log line.
 */
function smoke_log(string $label, string $message): void
{
    fwrite(STDOUT, sprintf("[%s] %s\n", $label, $message));
}

/**
 * Read a required env var or bail.
 */
function smoke_env_required(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        fwrite(STDERR, "Missing required env var: {$name}\n");
        exit(1);
    }
    return $value;
}

// --- Credentials & platform ---------------------------------------------------

$username = smoke_env_required('EMAG_API_USER');
$password = smoke_env_required('EMAG_API_PASS');
$platformKey = getenv('EMAG_PLATFORM') ?: 'emag_ro';
$pluginVersion = getenv('EMAG_PLUGIN_VER') ?: '0.9.0-smoke';

$platform = Platform::tryFrom($platformKey);
if ($platform === null) {
    fwrite(STDERR, "Unknown EMAG_PLATFORM: {$platformKey}\n");
    exit(1);
}
smoke_log('env', "platform={$platform->value}");

// --- Dependencies -------------------------------------------------------------

$http = new CurlHttpClient();
$logger = new NullLogger();
$clock = new SystemClock();
$rateLimiter = new NullRateLimiter();

$account = new Account(
    id: 1,
    name: 'smoke',
    platform: $platform,
    username: $username,
    password: $password,
    isActive: true,
    defaultVatId: null,
    defaultHandlingTime: 1,
    sourceLanguage: null,
    timezone: 'UTC',
    createdAt: $clock->now(),
    updatedAt: $clock->now(),
);

$client = new EmagApiClient(
    $http,
    $logger,
    $rateLimiter,
    $account,
    $pluginVersion,
);

// --- Calls --------------------------------------------------------------------

$calls = [
    ['category', 'read', ['currentPage' => 1, 'itemsPerPage' => 1]],
    ['vat', 'read', []],
    ['handling_time', 'read', []],
    ['order', 'read', ['currentPage' => 1, 'itemsPerPage' => 1]],
];

$failures = 0;
foreach ($calls as [$resource, $action, $payload]) {
    $label = "{$resource}/{$action}";
    try {
        $results = $client->request($resource, $action, $payload);
        $count = count($results);
        smoke_log('ok', "{$label} — returned {$count} result(s)");
    } catch (\Throwable $e) {
        $failures++;
        smoke_log('ERR', "{$label} — " . $e::class . ': ' . $e->getCode());
    }
}

if ($failures > 0) {
    smoke_log('FAIL', "{$failures} of " . count($calls) . ' calls failed.');
    exit(1);
}

smoke_log('PASS', 'All sandbox smoke calls succeeded.');
exit(0);
