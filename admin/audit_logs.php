<?php
/**
 * Shows the newest security and administrative audit events.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Administrator']);
$search = trim((string) ($_GET['q'] ?? ''));
$search = mb_substr($search, 0, 120);
$page = page_number($_GET['page'] ?? null);
$pageSize = 25;
$whereSql = '';
$parameters = [];
if ($search !== '') {
    $whereSql = ' WHERE al.action LIKE ? OR al.module LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR al.ip_address LIKE ?';
    $pattern = '%' . $search . '%';
    $parameters = [$pattern, $pattern, $pattern, $pattern, $pattern];
}
$fromSql = ' FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id';
$countStatement = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStatement->execute($parameters);
$total = (int) $countStatement->fetchColumn();
$pageSize = 25;
$pageCount = max(1, (int) ceil($total / $pageSize));
$page = min($page, $pageCount);
$statement = $pdo->prepare(
    'SELECT al.action, al.module, al.ip_address, al.user_agent, al.created_at,
            u.full_name, u.email' . $fromSql . $whereSql .
    ' ORDER BY al.created_at DESC LIMIT ? OFFSET ?'
);
foreach ($parameters as $index => $parameter) {
    $statement->bindValue($index + 1, $parameter, PDO::PARAM_STR);
}
$statement->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
$statement->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
$statement->execute();
$logs = $statement->fetchAll();
$pageTitle = 'Audit logs';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOUNTABILITY</span><h1>Audit logs</h1><p>Recent authentication, case, and system administration events.</p></div><a class="btn btn-outline-secondary" href="/cirs/admin/export_audit_logs.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>"><i class="bi bi-download me-2"></i>Export CSV</a></div>
<div class="table-card">
    <div class="table-card-head"><h2><?= e($total) ?> events</h2><form method="get" class="d-flex gap-2" role="search" aria-label="Search audit events"><label class="visually-hidden" for="auditSearch">Search audit events</label><input class="form-control form-control-sm" id="auditSearch" name="q" style="max-width:240px" placeholder="Actor, module, IP, action" value="<?= e($search) ?>"><button class="btn btn-sm btn-primary" type="submit">Search</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>IP address</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?><tr><td><?= e(date('M j, Y · g:i:s a', strtotime($log['created_at']))) ?></td><td><?= e($log['full_name'] ?? 'Unknown / deleted user') ?><small class="d-block text-muted"><?= e(isset($log['email']) ? mask_email($log['email']) : '') ?></small></td><td><span class="category-pill"><?= e($log['module']) ?></span></td><td><?= e($log['action']) ?><details class="small text-muted"><summary>Request details</summary><?= e($log['user_agent'] ?? 'User agent unavailable') ?></details></td><td><?= e($log['ip_address'] ?? 'Unknown') ?></td></tr><?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="5"><div class="empty-state">No audit events match the search.</div></td></tr><?php endif; ?>
    </tbody></table></div>
    <?php render_pagination($total, $pageSize, $page, array_filter(['q' => $search])); ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
