<?php
/**
 * Shows the newest security and administrative audit events.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Administrator']);
$logs = $pdo->query('SELECT al.action, al.module, al.created_at, u.full_name, u.email FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT 500')->fetchAll();
$pageTitle = 'Audit logs';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOUNTABILITY</span><h1>Audit logs</h1><p>Recent authentication, case, and system administration events.</p></div></div>
<div class="table-card"><div class="table-card-head"><h2>Latest <?= e(count($logs)) ?> events</h2><input class="form-control form-control-sm" style="max-width:220px" placeholder="Search audit events" data-table-search="#auditTable"></div><div class="table-responsive"><table class="table table-hover" id="auditTable"><thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><?= e(date('M j, Y · g:i:s a', strtotime($log['created_at']))) ?></td><td><?= e($log['full_name'] ?? 'Unknown / deleted user') ?><small class="d-block text-muted"><?= e($log['email'] ?? '') ?></small></td><td><span class="category-pill"><?= e($log['module']) ?></span></td><td><?= e($log['action']) ?></td></tr><?php endforeach; ?><?php if (!$logs): ?><tr><td colspan="4"><div class="empty-state">No audit activity has been recorded.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
