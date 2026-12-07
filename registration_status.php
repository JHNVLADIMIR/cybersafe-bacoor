<?php
/**
 * Looks up a registration application by email without exposing account details.
 */
require_once __DIR__ . '/includes/functions.php';
$status = null;
$email = strtolower(trim((string) ($_GET['email'] ?? '')));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
}
if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $statement = $pdo->prepare('SELECT status FROM users WHERE email = ?');
    $statement->execute([$email]);
    $status = $statement->fetchColumn();
}
$pageTitle = 'Check registration status';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout auth-layout-compact"><div class="auth-hero"><span class="eyebrow text-white-50">APPLICATION TRACKING</span><div class="auth-hero-icon"><i class="bi bi-hourglass-split"></i></div><h1>We’ll keep your application moving.</h1><p>Registration helps ensure case information is shared with verified community members.</p></div>
<div class="auth-panel"><div class="auth-form-wrap"><span class="eyebrow">REGISTRATION</span><h2>Check your status</h2><p class="text-muted">Enter the email address used when you registered.</p>
    <form method="post"><?php csrf_field(); ?><div class="form-floating mb-3"><input type="email" class="form-control" id="email" name="email" placeholder="Email" required value="<?= e($email) ?>"><label for="email">Email address</label></div><button class="btn btn-primary w-100" type="submit">Check status</button></form>
    <?php if ($status !== null): ?><div class="status-result mt-4"><span class="status-dot"></span><strong>Application status: <?= e(ucfirst($status)) ?></strong><p class="mb-0 mt-2 text-muted"><?= $status === 'approved' ? 'Your account is ready. You can sign in now.' : ($status === 'pending' ? 'Your application is awaiting administrator review.' : 'Please contact the barangay Cyber Desk for assistance.') ?></p><?php if ($status === 'approved'): ?><a href="/cirs/login.php" class="btn btn-primary btn-sm mt-3">Sign in</a><?php endif; ?></div><?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?><div class="alert alert-info mt-3">No application was found for that email. Check the address or register for an account.</div><?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
