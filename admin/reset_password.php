<?php
/**
 * Lets administrators issue a new password without an email service.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Administrator']);
$targetId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = $pdo->prepare('SELECT id, full_name, email, status FROM users WHERE id = ?');
$statement->execute([$targetId]);
$account = $statement->fetch();
if (!$account || (int) $account['id'] === (int) $user['id']) {
    http_response_code(404);
    exit('Account not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    if (!password_meets_policy($password) || $password !== $confirmPassword) {
        $error = 'Choose a matching password between 12 and 72 bytes.';
    } else {
        $update = $pdo->prepare(
            "UPDATE users SET password_hash = ?, failed_attempts = 0,
             status = CASE WHEN status = 'locked' THEN 'approved' ELSE status END,
             session_version = session_version + 1 WHERE id = ?"
        );
        $update->execute([hash_password($password), $targetId]);
        log_action($pdo, (int) $user['id'], 'Password reset for user ' . $targetId, 'Account management');
        flash('success', 'Password reset. The user must sign in with the new password.');
        redirect('admin/users.php');
    }
}

$pageTitle = 'Reset user password';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Reset password</h1><p>Set a temporary password for <?= e($account['full_name']) ?> (<?= e(mask_email($account['email'])) ?>).</p></div></div>
<section class="form-card" style="max-width:640px">
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <p class="form-text mb-3">Share the new password with the user through a verified, private channel. The portal does not send email.</p>
    <form method="post" class="needs-validation" novalidate>
        <?php csrf_field(); ?>
        <div class="form-floating mb-2 password-field"><input type="password" class="form-control" id="password" name="password" placeholder="New password" minlength="12" maxlength="72" required data-password-strength><label for="password">New password (12+ characters)</label><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><i class="bi bi-eye"></i></button><div class="invalid-feedback">Use at least 12 characters.</div></div>
        <div class="password-strength mb-3" aria-live="polite"><div class="password-strength-track"><span data-password-strength-bar></span></div><small data-password-strength-label>Use 12 or more characters with a mix of character types.</small></div>
        <div class="form-floating mb-3"><input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm password" minlength="12" maxlength="72" required><label for="confirm_password">Confirm password</label></div>
        <div class="form-actions d-flex gap-2"><button class="btn btn-primary" type="submit">Reset password</button><a class="btn btn-outline-secondary" href="/cirs/admin/users.php">Cancel</a></div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
