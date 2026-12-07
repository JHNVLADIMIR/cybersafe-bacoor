<?php
/**
 * Approves or rejects pending resident registrations.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Administrator']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $decision = (string) ($_POST['decision'] ?? '');
    if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
        $error = 'Choose a valid registration decision.';
    } else {
        $update = $pdo->prepare("UPDATE users SET status = ?, failed_attempts = 0, session_version = session_version + 1 WHERE id = ? AND status = 'pending' AND role_id = (SELECT id FROM roles WHERE role_name = 'Resident')");
        $update->execute([$decision, $id]);
        if ($update->rowCount() === 1) {
            log_action($pdo, (int) $user['id'], 'Registration ' . $decision . ' for user ' . $id, 'Account management');
            flash('success', 'Resident application ' . $decision . '.');
        } else {
            $error = 'That pending resident application could not be found.';
        }
        redirect('admin/registrations.php');
    }
}
$pending = $pdo->query("SELECT id, full_name, email, contact_no, address, created_at FROM users WHERE status = 'pending' AND role_id = (SELECT id FROM roles WHERE role_name = 'Resident') ORDER BY created_at ASC")->fetchAll();
$pageTitle = 'Resident registrations';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOUNT APPROVAL</span><h1>Resident registrations</h1><p>Verify new resident applications before account access is granted.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="table-card"><div class="table-card-head"><h2>Pending applications <span class="category-pill"><?= e(count($pending)) ?></span></h2></div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Applicant</th><th>Contact</th><th>Address</th><th>Applied</th><th>Decision</th></tr></thead><tbody><?php foreach ($pending as $applicant): ?><tr><td><strong><?= e($applicant['full_name']) ?></strong><small class="d-block text-muted"><?= e($applicant['email']) ?></small></td><td><?= e($applicant['contact_no']) ?></td><td><?= e($applicant['address']) ?></td><td><?= e(date('M j, Y', strtotime($applicant['created_at']))) ?></td><td><div class="d-flex gap-2"><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($applicant['id']) ?>"><input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-primary" type="submit">Approve</button></form><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($applicant['id']) ?>"><input type="hidden" name="decision" value="rejected"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="This applicant will not be able to sign in." data-confirm-title="Reject application" data-confirm-action="Reject">Reject</button></form></div></td></tr><?php endforeach; ?><?php if (!$pending): ?><tr><td colspan="5"><div class="empty-state">There are no pending resident applications.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
