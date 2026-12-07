<?php
/**
 * Allows administrators to change roles and suspend/restore user accounts.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Administrator']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $targetId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$targetId || $targetId === (int) $user['id']) {
        $error = 'You cannot alter your own administrator account here.';
    } elseif ($action === 'role') {
        $roleId = filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT);
        $role = $pdo->prepare('SELECT role_name FROM roles WHERE id = ?');
        $role->execute([$roleId]);
        $roleName = $role->fetchColumn();
        if (!$roleName) {
            $error = 'Select a valid role.';
        } else {
            $pdo->prepare('UPDATE users SET role_id = ?, session_version = session_version + 1 WHERE id = ?')->execute([$roleId, $targetId]);
            log_action($pdo, (int) $user['id'], 'Role changed to ' . $roleName . ' for user ' . $targetId, 'Account management');
            flash('success', 'User role updated.');
            redirect('admin/users.php');
        }
    } elseif ($action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['approved', 'suspended', 'rejected'], true)) {
            $error = 'Choose a valid account status.';
        } else {
            $pdo->prepare('UPDATE users SET status = ?, failed_attempts = 0, session_version = session_version + 1 WHERE id = ?')->execute([$status, $targetId]);
            log_action($pdo, (int) $user['id'], 'Account status changed to ' . $status . ' for user ' . $targetId, 'Account management');
            flash('success', 'Account status updated.');
            redirect('admin/users.php');
        }
    } else {
        $error = 'Unknown account action.';
    }
}
$roles = $pdo->query('SELECT id, role_name FROM roles ORDER BY id')->fetchAll();
$users = $pdo->query('SELECT u.id, u.full_name, u.email, u.contact_no, u.status, u.created_at, u.role_id, r.role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.created_at DESC')->fetchAll();
$pageTitle = 'User management';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCESS CONTROL</span><h1>User management</h1><p>Manage roles and account access for all system users.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="table-card"><div class="table-card-head"><h2>All accounts (<?= e(count($users)) ?>)</h2><input class="form-control form-control-sm" style="max-width:220px" placeholder="Search users" data-table-search="#usersTable"></div><div class="table-responsive"><table class="table table-hover" id="usersTable"><thead><tr><th>User</th><th>Contact</th><th>Role</th><th>Status</th><th>Access controls</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><strong><?= e($account['full_name']) ?></strong><small class="d-block text-muted"><?= e(mask_email($account['email'])) ?></small></td><td><?= e(mask_contact($account['contact_no'])) ?></td><td><?php if ((int) $account['id'] === (int) $user['id']): ?><?= e($account['role_name']) ?><?php else: ?><form method="post" class="d-flex gap-1"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="action" value="role"><select class="form-select form-select-sm" name="role_id" aria-label="Role for <?= e($account['full_name']) ?>"><?php foreach ($roles as $role): ?><option value="<?= e($role['id']) ?>"<?= (int) $role['id'] === (int) $account['role_id'] ? ' selected' : '' ?>><?= e($role['role_name']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-secondary" type="submit">Save</button></form><?php endif; ?></td><td><span class="status-pill <?= e($account['status'] === 'approved' ? 'status-resolved' : ($account['status'] === 'pending' ? 'status-review' : 'status-closed')) ?>"><?= e(ucfirst($account['status'])) ?></span></td><td><?php if ((int) $account['id'] !== (int) $user['id']): ?><div class="d-flex flex-column gap-2"><form method="post" class="d-flex gap-1 align-items-center"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="action" value="status"><select class="form-select form-select-sm" name="status" aria-label="Account status for <?= e($account['full_name']) ?>"><option value="approved">Approve / unlock</option><option value="suspended">Suspend</option><option value="rejected">Reject</option></select><button class="btn btn-sm btn-outline-primary" type="submit">Apply</button></form><a class="small" href="/cirs/admin/reset_password.php?id=<?= e($account['id']) ?>">Reset password</a></div><?php else: ?><span class="text-muted small">Current account</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
