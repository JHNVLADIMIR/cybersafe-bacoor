<?php
/**
 * Displays one resident's report, attachments, case updates, and referrals.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$reportId) {
    http_response_code(404);
    exit('Report not found.');
}
// Ownership is enforced in this SQL predicate, not only in the page controls.
$statement = $pdo->prepare(
    'SELECT ir.*, it.type_name FROM incident_reports ir
     JOIN incident_types it ON it.id = ir.type_id
     WHERE ir.id = ? AND ir.reporter_id = ?'
);
$statement->execute([$reportId, $user['id']]);
$report = $statement->fetch();
if (!$report) {
    http_response_code(404);
    exit('Report not found.');
}
$evidenceStatement = $pdo->prepare('SELECT file_path, uploaded_at FROM evidence_files WHERE report_id = ? ORDER BY uploaded_at');
$evidenceStatement->execute([$reportId]);
$evidence = $evidenceStatement->fetchAll();
$updatesStatement = $pdo->prepare('SELECT cu.status, cu.remarks, cu.updated_at, u.full_name AS officer_name FROM case_updates cu JOIN users u ON u.id = cu.officer_id WHERE cu.report_id = ? ORDER BY cu.updated_at');
$updatesStatement->execute([$reportId]);
$updates = $updatesStatement->fetchAll();
$referralStatement = $pdo->prepare('SELECT agency_name, reference_no, referred_at FROM referrals WHERE report_id = ? ORDER BY referred_at');
$referralStatement->execute([$reportId]);
$referrals = $referralStatement->fetchAll();
$pageTitle = 'Report ' . $report['reference_no'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CASE TRACKING</span><h1><?= e($report['reference_no']) ?></h1><p>Submitted <?= e(date('F j, Y', strtotime($report['submitted_at']))) ?></p></div><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></div>
<div class="row g-4"><div class="col-lg-7"><section class="surface-card mb-4"><div class="card-heading"><h2><?= e($report['title']) ?></h2><span class="category-pill"><?= e($report['type_name']) ?></span></div><div class="row g-3 small mb-3"><div class="col-sm-6"><span class="text-muted d-block">Platform</span><strong><?= e($report['platform_used']) ?></strong></div><div class="col-sm-6"><span class="text-muted d-block">Date occurred</span><strong><?= e(date('M j, Y', strtotime($report['date_occurred']))) ?></strong></div></div><h3 class="fs-6 fw-bold mt-4">Incident details</h3><p class="text-muted" style="white-space:pre-wrap"><?= e($report['description']) ?></p><?php if ($report['suspect_details']): ?><h3 class="fs-6 fw-bold mt-4">Suspect details</h3><p class="text-muted" style="white-space:pre-wrap"><?= e($report['suspect_details']) ?></p><?php endif; ?></section>
<section class="surface-card"><h2>Evidence files</h2><?php if ($evidence): ?><ul class="list-unstyled mt-3 mb-0"><?php foreach ($evidence as $file): ?><li class="d-flex justify-content-between border-bottom py-2 small"><a href="/cirs/<?= e($file['file_path']) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip me-1"></i><?= e(basename($file['file_path'])) ?></a><span class="text-muted"><?= e(date('M j, Y', strtotime($file['uploaded_at']))) ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="text-muted small mt-3 mb-0">No evidence files were attached.</p><?php endif; ?></section></div>
<div class="col-lg-5"><section class="surface-card mb-4"><h2>Case history</h2><div class="timeline"><?php if (!$updates): ?><div class="timeline-item"><h3>Report submitted</h3><p>Your report has been received and is awaiting review.</p><time><?= e(date('M j, Y · g:i a', strtotime($report['submitted_at']))) ?></time></div><?php endif; ?><?php foreach ($updates as $update): ?><div class="timeline-item"><h3><?= e($update['status']) ?></h3><?php if ($update['remarks']): ?><p><?= e($update['remarks']) ?></p><?php endif; ?><time><?= e(date('M j, Y · g:i a', strtotime($update['updated_at']))) ?> · <?= e($update['officer_name']) ?></time></div><?php endforeach; ?></div></section>
<section class="surface-card"><h2>Agency referrals</h2><?php if (!$referrals): ?><p class="text-muted small mt-3 mb-0">No referral has been recorded.</p><?php else: ?><?php foreach ($referrals as $referral): ?><div class="border-bottom py-3 small"><strong><?= e($referral['agency_name']) ?></strong><p class="text-muted mb-1">Agency reference: <?= e($referral['reference_no']) ?></p><span class="text-muted"><?= e(date('M j, Y', strtotime($referral['referred_at']))) ?></span></div><?php endforeach; ?><?php endif; ?></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
