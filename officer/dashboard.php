<?php
/**
 * Cyber Desk Officer overview of the report queue and handled case activity.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$counts = $pdo->query("SELECT COUNT(*) AS total, SUM(status = 'Submitted') AS submitted, SUM(status = 'Under Review') AS under_review, SUM(status = 'Referred') AS referred FROM incident_reports")->fetch();
$recent = $pdo->query('SELECT ir.id, ir.reference_no, ir.title, ir.status, ir.submitted_at, u.full_name FROM incident_reports ir JOIN users u ON u.id = ir.reporter_id ORDER BY ir.submitted_at DESC LIMIT 6')->fetchAll();
$pageTitle = 'Cyber Desk overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CASE MANAGEMENT</span><h1>Good day, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1><p>Review incoming reports and keep case follow-up moving.</p></div><a href="/cirs/officer/reports.php" class="btn btn-primary"><i class="bi bi-inbox me-2"></i>Open report queue</a></div>
<div class="row g-3 mb-4"><?php foreach ([['All reports', $counts['total'] ?? 0, 'files', ''], ['Awaiting review', $counts['submitted'] ?? 0, 'hourglass-split', 'amber'], ['Under review', $counts['under_review'] ?? 0, 'search', 'cyan'], ['Referred cases', $counts['referred'] ?? 0, 'reply-all', 'green']] as [$label, $value, $icon, $color]): ?><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label"><?= e($label) ?></span><span class="stat-icon <?= e($color) ?>"><i class="bi bi-<?= e($icon) ?>"></i></span></div><div class="stat-value"><?= e($value) ?></div></div></div><?php endforeach; ?></div>
<div class="table-card"><div class="table-card-head"><h2>Latest reports</h2><a href="/cirs/officer/reports.php" class="text-link">View queue <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Resident</th><th>Report</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($recent as $report): ?><tr><td><strong><?= e($report['reference_no']) ?></strong></td><td><?= e($report['full_name']) ?></td><td><?= e($report['title']) ?></td><td><?= e(date('M j', strtotime($report['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></td><td><a href="/cirs/officer/case.php?id=<?= e($report['id']) ?>" class="btn btn-sm btn-outline-secondary">Review</a></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="6"><div class="empty-state">No incident reports have been submitted.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
