<?php
/**
 * Allows a resident to update only their own contact and address profile.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $contact = trim((string) ($_POST['contact_no'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    if ($name === '' || $contact === '' || $address === '') {
        $message = 'All profile fields are required.';
    } else {
        $update = $pdo->prepare('UPDATE users SET full_name = ?, contact_no = ?, address = ? WHERE id = ?');
        $update->execute([$name, $contact, $address, $user['id']]);
        $_SESSION['user']['full_name'] = $name;
        $user['full_name'] = $name;
        flash('success', 'Your profile has been updated.');
        redirect('resident/profile.php');
    }
}
$statement = $pdo->prepare('SELECT full_name, email, contact_no, address FROM users WHERE id = ?');
$statement->execute([$user['id']]);
$profile = $statement->fetch();
$pageTitle = 'My profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOUNT SETTINGS</span><h1>My profile</h1><p>Keep your contact details up to date.</p></div></div>
<div class="form-card" style="max-width:720px"><?php if ($message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?><form method="post"><?php csrf_field(); ?><div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" required value="<?= e($profile['full_name']) ?>"></div><div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" value="<?= e($profile['email']) ?>" disabled><div class="form-text">Email is used to sign in and cannot be changed here.</div></div><div class="mb-3"><label class="form-label" for="contact_no">Contact number</label><input class="form-control" id="contact_no" name="contact_no" required value="<?= e($profile['contact_no']) ?>"></div><div class="mb-3"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" required value="<?= e($profile['address']) ?>"></div><div class="form-actions"><button class="btn btn-primary" type="submit">Save changes</button></div></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
