<?php
// Loaded at the top of every page: config, session, security headers, CSRF check and shared functions.
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

if (!is_file(ROOT . '/includes/config.php')) {
    http_response_code(500);
    exit('Setup needed: copy includes/config.example.php to includes/config.php and edit it.');
}
$GLOBALS['CONFIG'] = require ROOT . '/includes/config.php';

/** Read a config value with dot notation, e.g. config('db.host'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set(config('timezone', 'UTC'));

require ROOT . '/includes/db.php';
require ROOT . '/includes/helpers.php';
require ROOT . '/includes/blood.php';
require ROOT . '/includes/auth.php';
require ROOT . '/includes/mailer.php';
require ROOT . '/includes/partials.php';

if (PHP_SAPI === 'cli') {
    return; // cron scripts need the functions only
}

// Friendly error page instead of a stack trace; details go to storage/error.log.
set_exception_handler(function (Throwable $e) {
    error_log(date('c') . ' ' . $e . "\n", 3, ROOT . '/storage/error.log');
    $detail = config('env') === 'local' ? $e->getMessage() : 'Please try again in a moment.';
    abort(500, 'Something went wrong', $detail);
});

// Session cookie: not readable by JavaScript, not sent on cross-site requests, HTTPS-only when deployed.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('kka_session');
session_start();

// Security headers: block clickjacking, MIME sniffing and any script not served by this site (XSS defence in depth).
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// Compress HTML responses (Lighthouse improvement: smaller pages on slow mobile connections).
if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) {
    ob_start('ob_gzhandler');
}

// Every POST form must carry the session's CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'Page expired', 'Your session expired. Go back, refresh the page and try again.');
    }
}
