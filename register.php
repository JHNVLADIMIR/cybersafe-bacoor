<?php
/**
 * Registers a resident applicant and stores the account as pending approval.
 */
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect('resident/dashboard.php');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $contact = trim((string) ($_POST['contact_no'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $privacyAccepted = ($_POST['privacy_ack'] ?? '') === '1';
    if ($name === '' || mb_strlen($name) > 150 || $address === '' || mb_strlen($address) > 255 ||
        $contact === '' || mb_strlen($contact) > 40 || mb_strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || !password_meets_policy($password) || !$privacyAccepted) {
        $errors[] = 'Complete all fields, use a 12–72 character password, and accept the privacy notice.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account already uses this email address.';
        } else {
            $role = $pdo->query("SELECT id FROM roles WHERE role_name = 'Resident'")->fetchColumn();
            $applicationCode = bin2hex(random_bytes(16));
            $insert = $pdo->prepare(
                'INSERT INTO users
                 (role_id, full_name, email, password_hash, contact_no, address, status,
                  privacy_notice_version, privacy_consented_at, application_token_hash)
                 VALUES (?, ?, ?, ?, ?, ?, \'pending\', ?, NOW(), ?)'
            );
            try {
                $insert->execute([
                    $role, $name, $email, hash_password($password), $contact, $address,
                    '2026-12-01', hash('sha256', $applicationCode),
                ]);
                log_action($pdo, (int) $pdo->lastInsertId(), 'Registration submitted', 'Account management');
                $_SESSION['new_application_code'] = $applicationCode;
                flash('success', 'Application received. An administrator will review your registration.');
                redirect('registration_status.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors[] = 'An account already uses this email address.';
            }
        }
    }
}
$pageTitle = 'Create a resident account';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-hero"><span class="eyebrow text-white-50">JOIN YOUR COMMUNITY</span><div class="auth-hero-icon"><i class="bi bi-shield-lock-fill"></i></div><h1>Safety is stronger when we look out for one another.</h1><p>Create a resident account to report incidents and stay updated on community advisories.</p><div class="auth-note"><i class="bi bi-check-circle me-2"></i>Your application is reviewed by the barangay administrator.</div></div>
    <div class="auth-panel"><div class="auth-form-wrap"><span class="eyebrow">RESIDENT ACCESS</span><h2>Create your account</h2><p class="text-muted">Your information stays private and secure.</p>
        <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post" class="needs-validation" novalidate>
            <?php csrf_field(); ?>
            <div class="form-floating mb-3"><input class="form-control" id="full_name" name="full_name" placeholder="Full name" required value="<?= e($_POST['full_name'] ?? '') ?>"><label for="full_name">Full name</label><div class="invalid-feedback">Enter your full name.</div></div>
            <div class="form-floating mb-3"><input class="form-control" id="address" name="address" placeholder="Address" required value="<?= e($_POST['address'] ?? '') ?>"><label for="address">Barangay address</label><div class="invalid-feedback">Enter your address.</div></div>
            <div class="form-floating mb-3"><input type="email" class="form-control" id="email" name="email" placeholder="Email" required value="<?= e($_POST['email'] ?? '') ?>"><label for="email">Email address</label><div class="invalid-feedback">Enter a valid email.</div></div>
            <div class="form-floating mb-3"><input class="form-control" id="contact_no" name="contact_no" placeholder="Contact number" required value="<?= e($_POST['contact_no'] ?? '') ?>"><label for="contact_no">Contact number</label><div class="invalid-feedback">Enter a contact number.</div></div>
            <div class="form-floating mb-2 password-field"><input type="password" class="form-control" id="password" name="password" placeholder="Password" minlength="12" maxlength="72" required data-password-strength><label for="password">Password (12+ characters)</label><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><i class="bi bi-eye"></i></button><div class="invalid-feedback">Use at least 12 characters (maximum 72 bytes).</div></div>
            <div class="password-strength mb-3" aria-live="polite"><div class="password-strength-track"><span data-password-strength-bar></span></div><small data-password-strength-label>Use 12 or more characters with a mix of character types.</small></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="privacy_ack" name="privacy_ack" value="1" required<?= ($_POST['privacy_ack'] ?? '') === '1' ? ' checked' : '' ?>><label class="form-check-label small" for="privacy_ack">I have read the <a href="/cirs/privacy.php" target="_blank" rel="noopener">Privacy Notice</a> and understand how my information is used to process and follow up on reports.</label><div class="invalid-feedback">Please review and accept the privacy notice.</div></div>
            <button class="btn btn-primary w-100 btn-lg" type="submit">Submit application <i class="bi bi-arrow-right ms-2"></i></button>
        </form><p class="auth-switch">Already registered? <a href="/cirs/login.php">Sign in</a></p>
    </div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
