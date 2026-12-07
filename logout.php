<?php
/**
 * Ends the current session securely after validating the logout CSRF token.
 */
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$user = current_user();
if ($user) {
    log_action($pdo, (int) $user['id'], 'Logout', 'Authentication');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
session_start();
flash('success', 'You have been signed out.');
redirect('login.php');
