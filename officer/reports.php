<?php
/**
 * Provides authorized staff with a searchable, filterable incident report queue.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$reports = $pdo->query('SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at, it.type_name, u.full_name FROM incident_reports ir JOIN users u ON u.id = ir.reporter_id JOIN incident_types it ON it.id = ir.type_id ORDER BY ir.submitted_at DESC')->fetchAll();
$pageTitle = 'Incident reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">SECURE INTAKE QUEUE</span><h1>Incident reports</h1><p>Review evidence, update case status, and record referrals.</p></div></div>
<div class="table-card"><div class="table-card-head"><h2><?= e(count($reports)) ?> reports</h2><div class="d-flex gap-2"><input class="form-control form-control-sm" style="max-width:185px" placeholder="Search reports" data-table-search="#reportQueue"><select class="form-select form-select-sm" style="max-width:155px" data-status-filter="#reportQueue"><option value="">All statuses</option><?php foreach (['Submitted','Under Review','Referred','Resolved','Closed'] as $status): ?><option><?= e($status) ?></option><?php endforeach; ?></select></div></div><div class="table-responsive"><table class="table table-hover" id="reportQueue"><thead><tr><th>Reference</th><th>Resident</th><th>Incident</th><th>Type</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($reports as $report): ?><tr data-status="<?= e($report['status']) ?>"><td><strong><?= e($report['reference_no']) ?></strong></td><td><?= e($report['full_name']) ?></td><td><?= e($report['title']) ?></td><td><?= e($report['type_name']) ?></td><td><?= e(date('M j, Y', strtotime($report['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><a class="btn btn-sm btn-outline-secondary" href="/cirs/officer/case.php?id=<?= e($report['id']) ?>">Open case</a></td></tr><?php endforeach; ?><?php if (!$reports): ?><tr><td colspan="7"><div class="empty-state">The report queue is empty.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
