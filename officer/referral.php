<?php
/**
 * Records an agency referral and adds the corresponding Referred case update.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$report = $reportId ? find_report($pdo, $reportId) : null;
if (!$report) {
    http_response_code(404);
    exit('Report not found.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $agency = (string) ($_POST['agency_name'] ?? '');
    $agencyReference = trim((string) ($_POST['reference_no'] ?? ''));
    if (!in_array($agency, ['PNP-ACG', 'NBI', 'DICT'], true) || $agencyReference === '' || mb_strlen($agencyReference) > 120) {
        $error = 'Choose an agency and enter a reference number of at most 120 characters.';
    } else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO referrals (report_id, referred_by, agency_name, reference_no) VALUES (?, ?, ?, ?)')->execute([$reportId, $user['id'], $agency, $agencyReference]);
            $pdo->prepare("UPDATE incident_reports SET status = 'Referred' WHERE id = ?")->execute([$reportId]);
            $remarks = 'Referred to ' . $agency . ' under agency reference ' . $agencyReference . '.';
            $pdo->prepare('INSERT INTO case_updates (report_id, officer_id, status, remarks) VALUES (?, ?, \'Referred\', ?)')->execute([$reportId, $user['id'], $remarks]);
            log_action($pdo, (int) $user['id'], 'Referral recorded for ' . $report['reference_no'] . ' to ' . $agency, 'Case management');
            $pdo->commit();
            flash('success', 'Agency referral recorded and case status changed to Referred.');
            redirect('officer/case.php?id=' . $reportId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('CIRS referral failed: ' . $exception->getMessage());
            $error = 'The referral could not be saved.';
        }
    }
}
$pageTitle = 'Refer case ' . $report['reference_no'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CASE REFERRAL</span><h1>Refer <?= e($report['reference_no']) ?></h1><p><?= e($report['title']) ?></p></div></div>
<div class="form-card" style="max-width:720px"><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><p class="text-muted small">Recording a referral updates the case status to <strong>Referred</strong> and creates a resident-visible timeline entry.</p><form method="post"><?php csrf_field(); ?><div class="mb-3"><label class="form-label" for="agency_name">Agency</label><select class="form-select" id="agency_name" name="agency_name" required><option value="">Choose agency</option><?php foreach (['PNP-ACG','NBI','DICT'] as $agency): ?><option value="<?= e($agency) ?>"><?= e($agency) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label class="form-label" for="reference_no">Agency reference number</label><input class="form-control" id="reference_no" name="reference_no" maxlength="120" required value="<?= e($_POST['reference_no'] ?? '') ?>"></div><div class="form-actions d-flex gap-2"><button class="btn btn-primary" type="submit">Save referral</button><a class="btn btn-outline-secondary" href="/cirs/officer/case.php?id=<?= e($reportId) ?>">Cancel</a></div></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
