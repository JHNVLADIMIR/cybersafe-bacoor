<?php
/**
 * Looks up a registration application by email without exposing account details.
 */
require_once __DIR__ . '/includes/functions.php';
$status = null;
$email = '';
$applicationCode = '';
$lookupAttempted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $applicationCode = strtolower(trim((string) ($_POST['application_code'] ?? '')));
    $lookupAttempted = true;
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/^[a-f0-9]{32}$/', $applicationCode) === 1) {
        $statement = $pdo->prepare('SELECT id, status, application_token_hash FROM users WHERE email = ?');
        $statement->execute([$email]);
        $application = $statement->fetch();
        if ($application && is_string($application['application_token_hash']) &&
            hash_equals($application['application_token_hash'], hash('sha256', $applicationCode))) {
            $status = $application['status'];
            log_action($pdo, (int) $application['id'], 'Registration status checked', 'Account management');
        } else {
            log_action($pdo, null, 'Failed registration status lookup', 'Account management');
        }
    } else {
        log_action($pdo, null, 'Failed registration status lookup', 'Account management');
    }
}
$pageTitle = 'Check registration status';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout auth-layout-compact"><div class="auth-hero"><span class="eyebrow text-white-50">APPLICATION TRACKING</span><div class="auth-hero-icon"><i class="bi bi-hourglass-split"></i></div><h1>We’ll keep your application moving.</h1><p>Registration helps ensure case information is shared with verified community members.</p></div>
<div class="auth-panel"><div class="auth-form-wrap"><span class="eyebrow">REGISTRATION</span><h2>Check your status</h2><p class="text-muted">Enter the email address used when you registered.</p>
    <?php if (!empty($_SESSION['new_application_code'])): ?><div class="alert alert-info" role="status"><strong>Save your private application code:</strong><code class="d-block mt-2 user-select-all"><?= e($_SESSION['new_application_code']) ?></code><span class="small">You will need this code and your email to check status. This code is shown only once.</span></div><?php unset($_SESSION['new_application_code']); endif; ?>
    <form method="post"><?php csrf_field(); ?><div class="form-floating mb-3"><input type="email" class="form-control" id="email" name="email" placeholder="Email" autocomplete="email" required value="<?= e($email) ?>"><label for="email">Email address</label></div><div class="form-floating mb-3"><input class="form-control" id="application_code" name="application_code" placeholder="Application code" autocomplete="off" minlength="32" maxlength="32" pattern="[A-Fa-f0-9]{32}" required value="<?= e($applicationCode) ?>"><label for="application_code">Private application code</label></div><button class="btn btn-primary w-100" type="submit">Check status</button></form>
    <?php if ($status !== null): ?><div class="status-result mt-4"><span class="status-dot"></span><strong>Application status: <?= e(ucfirst($status)) ?></strong><p class="mb-0 mt-2 text-muted"><?= $status === 'approved' ? 'Your account is ready. You can sign in now.' : ($status === 'pending' ? 'Your application is awaiting administrator review.' : 'Please contact the barangay Cyber Desk for assistance.') ?></p><?php if ($status === 'approved'): ?><a href="/cirs/login.php" class="btn btn-primary btn-sm mt-3">Sign in</a><?php endif; ?></div><?php elseif ($lookupAttempted): ?><div class="alert alert-info mt-3">We could not verify that application. Check the email and private application code.</div><?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
