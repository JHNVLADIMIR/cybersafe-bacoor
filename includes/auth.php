<?php
/**
 * Session and role-based access control for CIRS pages.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Redirects guests to the sign-in page.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }

    return $user;
}

/**
 * Enforces that the signed-in user's role is in the allowed role list.
 *
 * @param list<string> $roles
 */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role_name'] ?? '', $roles, true)) {
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }

    return $user;
}
