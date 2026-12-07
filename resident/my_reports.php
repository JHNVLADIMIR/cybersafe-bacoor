<?php
/**
 * Lists only incident reports owned by the signed-in resident.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$reference = strtoupper(mb_substr(trim((string) ($_GET['reference'] ?? '')), 0, 40));
$page = page_number($_GET['page'] ?? null);
$pageSize = 20;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'mark_read') {
        $pdo->prepare(
            'UPDATE case_updates cu
             JOIN incident_reports ir ON ir.id = cu.report_id
             SET cu.resident_seen_at = NOW()
             WHERE ir.reporter_id = ? AND cu.resident_seen_at IS NULL'
        )->execute([$user['id']]);
        log_action($pdo, (int) $user['id'], 'Case update notifications marked read', 'Notifications');
        flash('success', 'Your case updates are marked as read.');
        redirect('resident/my_reports.php');
    }
}
$whereSql = ' WHERE ir.reporter_id = ?';
$parameters = [$user['id']];
if ($reference !== '') {
    $whereSql .= ' AND ir.reference_no = ?';
    $parameters[] = $reference;
} elseif ($search !== '') {
    $whereSql .= ' AND (ir.reference_no LIKE ? OR ir.title LIKE ? OR it.type_name LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($parameters, $pattern, $pattern, $pattern);
}
$fromSql = ' FROM incident_reports ir JOIN incident_types it ON it.id = ir.type_id';
$countStatement = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStatement->execute($parameters);
$total = (int) $countStatement->fetchColumn();
$pageSize = 20;
$pageCount = max(1, (int) ceil($total / $pageSize));
$page = min($page, $pageCount);
$statement = $pdo->prepare(
    'SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at, it.type_name
     ' . $fromSql . $whereSql . ' ORDER BY ir.submitted_at DESC LIMIT ? OFFSET ?'
);
foreach ($parameters as $index => $parameter) {
    $statement->bindValue($index + 1, $parameter, $index === 0 ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$statement->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
$statement->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
$statement->execute();
$reports = $statement->fetchAll();
$unreadStatement = $pdo->prepare(
    'SELECT COUNT(*) FROM case_updates cu JOIN incident_reports ir ON ir.id = cu.report_id
     WHERE ir.reporter_id = ? AND cu.resident_seen_at IS NULL'
);
$unreadStatement->execute([$user['id']]);
$unreadCount = (int) $unreadStatement->fetchColumn();
$pageTitle = 'My reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">PRIVATE CASE HISTORY</span><h1>My reports</h1><p>Only your own reports are shown here.</p></div><a class="btn btn-primary" href="/cirs/resident/submit_report.php"><i class="bi bi-plus-lg me-2"></i>New report</a></div>
<?php if ($unreadCount > 0): ?><div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2" role="status"><span><i class="bi bi-bell me-2"></i><?= e($unreadCount) ?> new case update<?= $unreadCount === 1 ? '' : 's' ?>.</span><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="mark_read"><button class="btn btn-sm btn-outline-primary" type="submit">Mark updates as read</button></form></div><?php endif; ?>
<div class="table-card">
    <div class="table-card-head"><h2><?= e($total) ?> reports</h2><form method="get" class="d-flex flex-wrap gap-2" role="search" aria-label="Find a case by reference or search reports"><label class="visually-hidden" for="referenceSearch">Track by reference number</label><input class="form-control form-control-sm" id="referenceSearch" name="reference" style="max-width:210px" placeholder="Exact reference number" value="<?= e($reference) ?>"><label class="visually-hidden" for="reportSearch">Search reports</label><input class="form-control form-control-sm" id="reportSearch" name="q" style="max-width:200px" placeholder="Search title or type" value="<?= e($search) ?>"><button class="btn btn-sm btn-primary" type="submit">Find</button></form></div>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Incident</th><th>Type</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($reports as $report): ?><tr><td><strong><?= e($report['reference_no']) ?></strong></td><td><?= e($report['title']) ?></td><td><?= e($report['type_name']) ?></td><td><?= e(date('M j, Y', strtotime($report['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><a class="btn btn-sm btn-outline-secondary" href="/cirs/resident/view_report.php?id=<?= e($report['id']) ?>">Details</a></td></tr><?php endforeach; ?><?php if (!$reports): ?><tr><td colspan="6"><div class="empty-state"><?= $reference !== '' ? 'No report found with that reference number.' : 'No reports match your search.' ?></div></td></tr><?php endif; ?></tbody></table></div>
    <?php render_pagination($total, $pageSize, $page, array_filter(['q' => $search, 'reference' => $reference])); ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
