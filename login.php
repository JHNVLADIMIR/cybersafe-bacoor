<?php
/**
 * Authenticates approved accounts and locks accounts after five failed attempts.
 */
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    $role = current_user()['role_name'];
    redirect($role === 'Administrator' ? 'admin/dashboard.php' : ($role === 'Cyber Desk Officer' ? 'officer/dashboard.php' : 'resident/dashboard.php'));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $remoteIp = filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: null;
    $ipThrottled = login_ip_is_throttled($pdo, $remoteIp);
    $statement = $pdo->prepare('SELECT u.*, r.role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?');
    $statement->execute([$email]);
    $account = $statement->fetch();
    $dummyPasswordHash = '$2y$12$/c84jD7LNw/926d8.yUcN.Ho.tKkNYh/B6DB9.las/kF7KSnNXf9W';
    $passwordMatches = password_verify($password, $account['password_hash'] ?? $dummyPasswordHash);
    if ($account && $account['status'] === 'approved' && $passwordMatches && !$ipThrottled) {
        $bcryptOptions = ['cost' => 12];
        if (password_needs_rehash($account['password_hash'], PASSWORD_BCRYPT, $bcryptOptions)) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_BCRYPT, $bcryptOptions), $account['id']]);
        }
        $pdo->prepare('UPDATE users SET failed_attempts = 0 WHERE id = ?')->execute([$account['id']]);
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['_session_started_at'] = time();
        $_SESSION['_last_activity_at'] = time();
        $_SESSION['user'] = [
            'id' => (int) $account['id'],
            'full_name' => $account['full_name'],
            'email' => $account['email'],
            'role_name' => $account['role_name'],
            'session_version' => (int) $account['session_version'],
        ];
        log_action($pdo, (int) $account['id'], 'Login successful', 'Authentication');
        redirect($account['role_name'] === 'Administrator' ? 'admin/dashboard.php' : ($account['role_name'] === 'Cyber Desk Officer' ? 'officer/dashboard.php' : 'resident/dashboard.php'));
    }
    if ($account && $account['status'] === 'approved' && !$ipThrottled) {
        record_failed_login($pdo, (int) $account['id']);
    }
    log_action(
        $pdo,
        $account ? (int) $account['id'] : null,
        'Failed login attempt',
        'Authentication'
    );
    $error = 'Unable to sign in with those details. Check your credentials or contact an administrator.';
}
$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout auth-layout-compact">
    <div class="auth-hero"><span class="eyebrow text-white-50">CYBER SAFETY, TOGETHER</span><div class="auth-hero-icon"><i class="bi bi-shield-lock-fill"></i></div><h1>Your community’s safety desk is one sign-in away.</h1><p>Access reports, case updates, and trusted local advisories.</p><div class="auth-note"><i class="bi bi-lock me-2"></i>Protected access for approved accounts.</div></div>
    <div class="auth-panel">    <div class="auth-form-wrap"><span class="eyebrow">WELCOME BACK</span><h2>Sign in to your account</h2><p class="text-muted">Use the email address on your account.</p>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?php csrf_field(); ?>
            <div class="form-floating mb-3"><input type="email" class="form-control" id="email" name="email" placeholder="Email" required value="<?= e($_POST['email'] ?? '') ?>"><label for="email">Email address</label><div class="invalid-feedback">Enter your email address.</div></div>
            <div class="form-floating mb-3 password-field"><input type="password" class="form-control" id="password" name="password" placeholder="Password" required><label for="password">Password</label><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><i class="bi bi-eye"></i></button></div>
            <button class="btn btn-primary w-100 btn-lg" type="submit">Sign in <i class="bi bi-arrow-right ms-2"></i></button>
        </form><p class="auth-switch">New resident? <a href="/cirs/register.php">Create an account</a></p><p class="auth-switch"><a href="/cirs/registration_status.php">Check registration status</a></p>
        <details class="demo-accounts"><summary>Demo accounts</summary><small>admin@cirs.local · officer@cirs.local · resident@cirs.local<br>Password: Password123!</small></details>
    </div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
