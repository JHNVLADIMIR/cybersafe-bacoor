<?php
/**
 * Applies global HTTP headers, PHP error handling, and hardened session policy.
 */
declare(strict_types=1);

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
$cspNonce = base64_encode(random_bytes(18));
$styleAttributePolicy = csp_allows_inline_style_attributes((string) ($_SERVER['SCRIPT_NAME'] ?? ''))
    ? "'unsafe-inline'"
    : "'none'";

if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; " .
        "frame-ancestors 'none'; form-action 'self'; img-src 'self' data:; " .
        "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; " .
        "style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net; " .
        "style-src-elem 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net " .
        "'sha256-47DEQpj8HBSa+/TImW+5JCeuQeRkm5NMpJWZG3hSuFU=' " .
        "'sha256-4Hp34kejS2ebnG2znG00qXJODVa0mXDBGtDnbB1o+dk='; " .
        "style-src-attr {$styleAttributePolicy}; " .
        "script-src 'self' 'nonce-{$cspNonce}' https://cdn.jsdelivr.net; connect-src 'self'"
    );
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Allows runtime style attributes only on pages that need Chart.js or SweetAlert2.
 */
function csp_allows_inline_style_attributes(string $scriptPath): bool
{
    $scriptPath = str_replace('\\', '/', $scriptPath);
    $directory = basename(dirname($scriptPath));
    $script = basename($scriptPath);

    return ($directory === 'admin' && in_array(
        $script,
        ['statistics.php', 'registrations.php', 'incident_types.php'],
        true
    )) || ($directory === 'officer' && $script === 'advisories.php');
}

/**
 * Returns the per-response nonce used by trusted inline scripts.
 */
function csp_nonce(): string
{
    global $cspNonce;

    return $cspNonce;
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', $isHttps ? '1' : '0');
ini_set('session.cookie_samesite', 'Strict');

$logDirectory = dirname(__DIR__) . '/storage/logs';
if (!is_dir($logDirectory) && !mkdir($logDirectory, 0700, true) && !is_dir($logDirectory)) {
    error_log('Unable to create the CIRS application log directory.');
} else {
    ini_set('error_log', $logDirectory . '/application.log');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/cirs/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    $now = time();
    $sessionStarted = (int) ($_SESSION['_session_started_at'] ?? $now);
    $lastActivity = (int) ($_SESSION['_last_activity_at'] ?? $now);
    if (($now - $lastActivity) > 900 || ($now - $sessionStarted) > 28800) {
        $_SESSION = [];
        session_regenerate_id(true);
        $sessionStarted = $now;
    }
    $_SESSION['_session_started_at'] = $sessionStarted;
    $_SESSION['_last_activity_at'] = $now;
}

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        'Uncaught %s: %s in %s:%d',
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Service error</title>' .
        '<main><h1>We could not complete that request</h1>' .
        '<p>Please try again later or contact the Cyber Desk.</p></main></html>';
});
