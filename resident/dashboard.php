<?php
/**
 * Resident home page showing personal report totals and recent cases.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$count = $pdo->prepare('SELECT COUNT(*) FROM incident_reports WHERE reporter_id = ?');
$count->execute([$user['id']]);
$total = (int) $count->fetchColumn();
$open = $pdo->prepare("SELECT COUNT(*) FROM incident_reports WHERE reporter_id = ? AND status IN ('Submitted','Under Review','Referred')");
$open->execute([$user['id']]);
$unread = $pdo->prepare(
    'SELECT COUNT(*) FROM case_updates cu JOIN incident_reports ir ON ir.id = cu.report_id
     WHERE ir.reporter_id = ? AND cu.resident_seen_at IS NULL'
);
$unread->execute([$user['id']]);
$unreadCount = (int) $unread->fetchColumn();
$recent = $pdo->prepare('SELECT id, reference_no, title, status, submitted_at FROM incident_reports WHERE reporter_id = ? ORDER BY submitted_at DESC LIMIT 5');
$recent->execute([$user['id']]);
$rows = $recent->fetchAll();
$pageTitle = 'Resident overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">YOUR PRIVATE WORKSPACE</span><h1>Welcome back, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1><p>Keep track of your reports and the latest community updates.</p></div><a class="btn btn-primary" href="/cirs/resident/submit_report.php"><i class="bi bi-plus-lg me-2"></i>New report</a></div>
<div class="row g-3 mb-4"><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label">Total reports</span><span class="stat-icon"><i class="bi bi-files"></i></span></div><div class="stat-value"><?= e($total) ?></div><span class="stat-label">Reports submitted by you</span></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label">Active cases</span><span class="stat-icon amber"><i class="bi bi-hourglass-split"></i></span></div><div class="stat-value"><?= e((int) $open->fetchColumn()) ?></div><span class="stat-label">Currently being handled</span></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label">Unread updates</span><span class="stat-icon cyan"><i class="bi bi-bell"></i></span></div><div class="stat-value"><?= e($unreadCount) ?></div><span class="stat-label">New case timeline entries</span></div></div><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-top"><span class="stat-label">Support</span><span class="stat-icon green"><i class="bi bi-shield-check"></i></span></div><div class="stat-value">24/7</div><span class="stat-label">Submit a report at any time</span></div></div></div>
<div class="table-card"><div class="table-card-head"><h2>Recent reports</h2><a href="/cirs/resident/my_reports.php" class="text-link">View all <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Incident</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><strong><?= e($row['reference_no']) ?></strong></td><td><?= e($row['title']) ?></td><td><?= e(date('M j, Y', strtotime($row['submitted_at']))) ?></td><td><span class="status-pill <?= e(status_class($row['status'])) ?>"><?= e($row['status']) ?></span></td><td><a href="/cirs/resident/view_report.php?id=<?= e($row['id']) ?>" aria-label="View report"><i class="bi bi-arrow-up-right"></i></a></td></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5"><div class="empty-state">You haven’t submitted a report yet. <a href="/cirs/resident/submit_report.php">Start a report</a>.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
