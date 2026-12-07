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

    $statement = $GLOBALS['pdo']->prepare(
        'SELECT u.full_name, u.email, u.status, u.session_version, r.role_name
         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
    );
    $statement->execute([$user['id']]);
    $account = $statement->fetch();
    if (!$account || $account['status'] !== 'approved' ||
        (int) ($user['session_version'] ?? -1) !== (int) $account['session_version']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'Your account access changed. Please sign in again.');
        redirect('login.php');
    }
    if (($user['role_name'] ?? '') !== $account['role_name']) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
    }
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $account['full_name'],
        'email' => $account['email'],
        'role_name' => $account['role_name'],
        'session_version' => (int) $account['session_version'],
    ];

    return $_SESSION['user'];
}

/**
 * Enforces that the signed-in user's role is in the allowed role list.
 *
 * @param list<string> $roles
 */
function require_role(array $roles): array
{
    $user = require_login();
    if (!role_allows($user, $roles)) {
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }

    return $user;
}
