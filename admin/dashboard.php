<?php
/**
 * Administrator overview of resident registrations and incident activity.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Administrator']);
$stats = $pdo->query("SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM users WHERE status = 'pending') AS pending, (SELECT COUNT(*) FROM incident_reports) AS reports, (SELECT COUNT(*) FROM incident_reports WHERE status IN ('Submitted','Under Review','Referred')) AS active")->fetch();
$recent = $pdo->query('SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at, u.full_name FROM incident_reports ir JOIN users u ON u.id = ir.reporter_id ORDER BY ir.submitted_at DESC LIMIT 6')->fetchAll();
$pageTitle = 'Administrator overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">SYSTEM ADMINISTRATION</span><h1>Welcome, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1><p>Manage access, monitor case activity, and keep the system running.</p></div><a class="btn btn-primary" href="/cirs/admin/registrations.php"><i class="bi bi-person-check me-2"></i>Review applications</a></div>
<div class="row g-3 mb-4"><?php foreach ([['Registered users', $stats['users'], 'people', ''], ['Pending applications', $stats['pending'], 'person-plus', 'amber'], ['Total reports', $stats['reports'], 'files', 'cyan'], ['Active cases', $stats['active'], 'activity', 'green']] as [$label, $value, $icon, $color]): ?><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label"><?= e($label) ?></span><span class="stat-icon <?= e($color) ?>"><i class="bi bi-<?= e($icon) ?>"></i></span></div><div class="stat-value"><?= e($value) ?></div></div></div><?php endforeach; ?></div>
<div class="table-card"><div class="table-card-head"><h2>Latest incident reports</h2><a href="/cirs/officer/reports.php" class="text-link">View all reports <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Resident</th><th>Report</th><th>Status</th><th>Received</th></tr></thead><tbody><?php foreach ($recent as $report): ?><tr><td><?= e($report['reference_no']) ?></td><td><?= e($report['full_name']) ?></td><td><?= e($report['title']) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><?= e(date('M j', strtotime($report['submitted_at']))) ?></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5"><div class="empty-state">No incident reports yet.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
