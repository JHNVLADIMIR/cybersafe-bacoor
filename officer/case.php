<?php
/**
 * Reviews report details and evidence and records a status change with remarks.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$report = $reportId ? find_report($pdo, $reportId) : null;
if (!$report) {
    http_response_code(404);
    exit('Report not found.');
}
$errors = [];
$validStatuses = ['Submitted', 'Under Review', 'Referred', 'Resolved', 'Closed'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = (string) ($_POST['status'] ?? '');
    $remarks = trim((string) ($_POST['remarks'] ?? ''));
    if (!in_array($status, $validStatuses, true) || mb_strlen($remarks) > 4000) {
        $errors[] = 'Choose a valid status and keep remarks under 4,000 characters.';
    } else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE incident_reports SET status = ? WHERE id = ?')->execute([$status, $reportId]);
            $pdo->prepare('INSERT INTO case_updates (report_id, officer_id, status, remarks) VALUES (?, ?, ?, ?)')->execute([$reportId, $user['id'], $status, $remarks !== '' ? $remarks : null]);
            log_action($pdo, (int) $user['id'], 'Status changed to ' . $status . ' for ' . $report['reference_no'], 'Case management');
            $pdo->commit();
            flash('success', 'Case status and remarks were saved.');
            redirect('officer/case.php?id=' . $reportId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('CIRS case update failed: ' . $exception->getMessage());
            $errors[] = 'The case update could not be saved.';
        }
    }
}
$files = $pdo->prepare('SELECT file_path, uploaded_at FROM evidence_files WHERE report_id = ? ORDER BY uploaded_at');
$files->execute([$reportId]);
$evidence = $files->fetchAll();
$updates = $pdo->prepare('SELECT cu.status, cu.remarks, cu.updated_at, u.full_name FROM case_updates cu JOIN users u ON u.id = cu.officer_id WHERE cu.report_id = ? ORDER BY cu.updated_at DESC');
$updates->execute([$reportId]);
$caseUpdates = $updates->fetchAll();
$pageTitle = 'Case ' . $report['reference_no'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CASE REVIEW · <?= e($report['reference_no']) ?></span><h1><?= e($report['title']) ?></h1><p>Submitted by <?= e($report['reporter_name']) ?> · <?= e(date('M j, Y', strtotime($report['submitted_at']))) ?></p></div><span class="status-pill <?= e(status_class($report['status'])) ?>"><?= e($report['status']) ?></span></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<div class="row g-4"><div class="col-lg-7"><section class="surface-card mb-4"><div class="card-heading"><h2>Incident details</h2><span class="category-pill"><?= e($report['type_name']) ?></span></div><div class="row g-3 small mb-3"><div class="col-sm-6"><span class="text-muted d-block">Reporter</span><strong><?= e($report['reporter_name']) ?></strong> · <a href="mailto:<?= e($report['reporter_email']) ?>"><?= e($report['reporter_email']) ?></a></div><div class="col-sm-6"><span class="text-muted d-block">Platform / date</span><strong><?= e($report['platform_used']) ?></strong> · <?= e(date('M j, Y', strtotime($report['date_occurred']))) ?></div></div><p style="white-space:pre-wrap"><?= e($report['description']) ?></p><?php if ($report['suspect_details']): ?><h3 class="fs-6 fw-bold">Suspect details</h3><p class="text-muted" style="white-space:pre-wrap"><?= e($report['suspect_details']) ?></p><?php endif; ?><h3 class="fs-6 fw-bold mt-4">Evidence</h3><?php if (!$evidence): ?><p class="text-muted small">No files attached.</p><?php else: ?><ul class="list-unstyled mb-0"><?php foreach ($evidence as $file): ?><li class="border-bottom py-2 small"><a href="/cirs/<?= e($file['file_path']) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip me-1"></i><?= e(basename($file['file_path'])) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
<section class="surface-card"><h2>Case update history</h2><div class="timeline"><?php foreach ($caseUpdates as $update): ?><div class="timeline-item"><h3><?= e($update['status']) ?></h3><?php if ($update['remarks']): ?><p><?= e($update['remarks']) ?></p><?php endif; ?><time><?= e(date('M j, Y · g:i a', strtotime($update['updated_at']))) ?> · <?= e($update['full_name']) ?></time></div><?php endforeach; ?><?php if (!$caseUpdates): ?><p class="text-muted small mt-3 mb-0">No status updates have been recorded.</p><?php endif; ?></div></section></div>
<div class="col-lg-5"><section class="form-card mb-4"><h2>Update case status</h2><p class="form-text mb-3">A status update is added to the case history.</p><form method="post"><?php csrf_field(); ?><div class="mb-3"><label class="form-label" for="status">New status</label><select class="form-select" id="status" name="status" required><?php foreach ($validStatuses as $status): ?><option<?= $report['status'] === $status ? ' selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label class="form-label" for="remarks">Remarks for resident</label><textarea class="form-control" id="remarks" name="remarks" rows="4" maxlength="4000" placeholder="Share a helpful progress update."><?= e($_POST['remarks'] ?? '') ?></textarea></div><button class="btn btn-primary" type="submit">Save case update</button></form></section><a class="btn btn-outline-secondary w-100" href="/cirs/officer/referral.php?id=<?= e($reportId) ?>"><i class="bi bi-reply-all me-2"></i>Record agency referral</a></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
