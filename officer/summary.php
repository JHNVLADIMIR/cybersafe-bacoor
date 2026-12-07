<?php
/**
 * Summarizes incident reports handled by the signed-in Cyber Desk Officer.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$summary = $pdo->prepare('SELECT COUNT(DISTINCT cu.report_id) AS handled, SUM(cu.status = \'Resolved\') AS resolved_updates, SUM(cu.status = \'Referred\') AS referral_updates FROM case_updates cu WHERE cu.officer_id = ?');
$summary->execute([$user['id']]);
$totals = $summary->fetch();
$cases = $pdo->prepare('SELECT ir.id, ir.reference_no, ir.title, ir.status, MAX(cu.updated_at) AS last_handled FROM case_updates cu JOIN incident_reports ir ON ir.id = cu.report_id WHERE cu.officer_id = ? GROUP BY ir.id, ir.reference_no, ir.title, ir.status ORDER BY last_handled DESC');
$cases->execute([$user['id']]);
$rows = $cases->fetchAll();
$pageTitle = 'Case summary';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">OFFICER ACTIVITY</span><h1>Case summary</h1><p>Reports with status updates recorded by your account.</p></div><a href="/cirs/officer/export_summary.php" class="btn btn-outline-secondary"><i class="bi bi-download me-2"></i>Export CSV</a></div>
<div class="row g-3 mb-4"><?php foreach ([['Cases handled', (int) ($totals['handled'] ?? 0), 'clipboard-check'], ['Resolved updates', (int) ($totals['resolved_updates'] ?? 0), 'check-circle'], ['Referral updates', (int) ($totals['referral_updates'] ?? 0), 'reply-all']] as [$label, $value, $icon]): ?><div class="col-md-4"><div class="stat-card"><div class="stat-top"><span class="stat-label"><?= e($label) ?></span><span class="stat-icon"><i class="bi bi-<?= e($icon) ?>"></i></span></div><div class="stat-value"><?= e($value) ?></div></div></div><?php endforeach; ?></div>
<div class="table-card"><div class="table-card-head"><h2>Cases handled</h2></div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Reference</th><th>Title</th><th>Current status</th><th>Last updated</th><th></th></tr></thead><tbody><?php foreach ($rows as $case): ?><tr><td><strong><?= e($case['reference_no']) ?></strong></td><td><?= e($case['title']) ?></td><td><span class="status-pill <?= e(status_class($case['status'])) ?>"><?= e($case['status']) ?></span></td><td><?= e(date('M j, Y', strtotime($case['last_handled']))) ?></td><td><a href="/cirs/officer/case.php?id=<?= e($case['id']) ?>">Open</a></td></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5"><div class="empty-state">No handled cases yet.</div></td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
