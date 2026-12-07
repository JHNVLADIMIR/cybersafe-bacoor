<?php
/**
 * Provides authorized staff with a searchable, filterable incident report queue.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$statusFilter = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['Submitted', 'Under Review', 'Referred', 'Resolved', 'Closed'];
$page = page_number($_GET['page'] ?? null);
$pageSize = 25;
$where = [];
$parameters = [];
if ($search !== '') {
    $where[] = '(ir.reference_no LIKE ? OR ir.title LIKE ? OR u.full_name LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($parameters, $pattern, $pattern, $pattern);
}
if (in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = 'ir.status = ?';
    $parameters[] = $statusFilter;
} else {
    $statusFilter = '';
}
$fromSql = ' FROM incident_reports ir
             JOIN users u ON u.id = ir.reporter_id
             JOIN incident_types it ON it.id = ir.type_id';
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$countStatement = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStatement->execute($parameters);
$total = (int) $countStatement->fetchColumn();
$pageCount = max(1, (int) ceil($total / $pageSize));
$page = min($page, $pageCount);
$statement = $pdo->prepare(
    'SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at,
            it.type_name, u.full_name' . $fromSql . $whereSql .
    ' ORDER BY ir.submitted_at DESC LIMIT ? OFFSET ?'
);
foreach ($parameters as $index => $parameter) {
    $statement->bindValue($index + 1, $parameter, PDO::PARAM_STR);
}
$statement->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
$statement->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
$statement->execute();
$reports = $statement->fetchAll();
$pageTitle = 'Incident reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">SECURE INTAKE QUEUE</span><h1>Incident reports</h1><p>Review evidence, update case status, and record referrals.</p></div></div>
<div class="table-card">
    <div class="table-card-head">
        <h2><?= e($total) ?> reports</h2>
        <form method="get" class="d-flex flex-wrap gap-2" role="search" aria-label="Filter incident reports">
            <label class="visually-hidden" for="reportSearch">Search reports</label>
            <input class="form-control form-control-sm" id="reportSearch" name="q" style="max-width:200px" placeholder="Reference, title, resident" value="<?= e($search) ?>">
            <label class="visually-hidden" for="reportStatus">Filter by status</label>
            <select class="form-select form-select-sm" id="reportStatus" name="status" style="max-width:155px">
                <option value="">All statuses</option>
                <?php foreach ($allowedStatuses as $status): ?><option value="<?= e($status) ?>"<?= $statusFilter === $status ? ' selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Resident</th><th>Incident</th><th>Type</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($reports as $report): ?><tr><td><strong><?= e($report['reference_no']) ?></strong></td><td><?= e($report['full_name']) ?></td><td><?= e($report['title']) ?></td><td><?= e($report['type_name']) ?></td><td><?= e(date('M j, Y', strtotime($report['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><a class="btn btn-sm btn-outline-secondary" href="/cirs/officer/case.php?id=<?= e($report['id']) ?>">Open case</a></td></tr><?php endforeach; ?>
        <?php if (!$reports): ?><tr><td colspan="7"><div class="empty-state">No reports match your search.</div></td></tr><?php endif; ?>
    </tbody></table></div>
    <?php render_pagination($total, $pageSize, $page, array_filter(['q' => $search, 'status' => $statusFilter])); ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
