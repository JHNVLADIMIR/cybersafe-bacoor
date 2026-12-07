<?php
/**
 * CSRF token helpers used by every state-changing form.
 */
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Returns the session's CSRF token, creating it when needed.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Prints the hidden CSRF field for a POST form.
 */
function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Rejects POST requests with a missing or invalid CSRF token.
 */
function verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !csrf_token_matches(csrf_token(), $submittedToken)) {
        http_response_code(419);
        exit('Your session token expired. Please go back, refresh, and try again.');
    }
}

/**
 * Compares a submitted CSRF token without exposing comparison timing.
 */
function csrf_token_matches(string $sessionToken, string $submittedToken): bool
{
    return $sessionToken !== '' && $submittedToken !== '' && hash_equals($sessionToken, $submittedToken);
}
