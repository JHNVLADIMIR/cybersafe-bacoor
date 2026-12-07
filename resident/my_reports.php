<?php
/**
 * Lists only incident reports owned by the signed-in resident.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$statement = $pdo->prepare(
    'SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at, it.type_name
     FROM incident_reports ir JOIN incident_types it ON it.id = ir.type_id
     WHERE ir.reporter_id = ? ORDER BY ir.submitted_at DESC'
);
$statement->execute([$user['id']]);
$reports = $statement->fetchAll();
$pageTitle = 'My reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">PRIVATE CASE HISTORY</span><h1>My reports</h1><p>Only your own reports are shown here.</p></div><a class="btn btn-primary" href="/cirs/resident/submit_report.php"><i class="bi bi-plus-lg me-2"></i>New report</a></div>
<div class="table-card"><div class="table-card-head"><h2>All submitted reports</h2><div class="d-flex gap-2"><input class="form-control form-control-sm" style="max-width:180px" placeholder="Search reports" data-table-search="#residentReports"><select class="form-select form-select-sm" style="max-width:155px" data-status-filter="#residentReports"><option value="">All statuses</option><?php foreach (['Submitted','Under Review','Referred','Resolved','Closed'] as $status): ?><option><?= e($status) ?></option><?php endforeach; ?></select></div></div><div class="table-responsive"><table class="table table-hover" id="residentReports"><thead><tr><th>Reference</th><th>Incident</th><th>Type</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($reports as $report): ?><tr data-status="<?= e($report['status']) ?>"><td><strong><?= e($report['reference_no']) ?></strong></td><td><?= e($report['title']) ?></td><td><?= e($report['type_name']) ?></td><td><?= e(date('M j, Y', strtotime($report['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><a class="btn btn-sm btn-outline-secondary" href="/cirs/resident/view_report.php?id=<?= e($report['id']) ?>">Details</a></td></tr><?php endforeach; ?><?php if (!$reports): ?><tr><td colspan="6"><div class="empty-state">No reports yet. <a href="/cirs/resident/submit_report.php">Submit your first report</a>.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
