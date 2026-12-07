<?php
/**
 * Accepts and securely records a resident incident report with optional evidence.
 *
 * Server-side submission flow:
 * 1. Require an authenticated Resident and verify the one-time CSRF token.
 * 2. Validate every required field and confirm the selected incident type exists.
 * 3. Inspect each evidence file's extension, size, and detected MIME type.
 * 4. Generate a unique CIRS reference and insert the report plus evidence metadata.
 * 5. Use one database transaction; remove saved files if any database write fails.
 * 6. Write the audit record in the same transaction, then confirm by redirect.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$types = $pdo->query('SELECT id, type_name FROM incident_types ORDER BY type_name')->fetchAll();
$errors = [];
$maxFileBytes = 5 * 1024 * 1024;
$uploadDirectory = __DIR__ . '/../uploads/evidence/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate the request token before reading form values or saving uploads.
    verify_csrf();

    $typeId = filter_input(INPUT_POST, 'type_id', FILTER_VALIDATE_INT);
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $platform = trim((string) ($_POST['platform_used'] ?? ''));
    $dateOccurred = trim((string) ($_POST['date_occurred'] ?? ''));
    $suspectDetails = trim((string) ($_POST['suspect_details'] ?? ''));

    // Required narrative and date fields must be valid before beginning a transaction.
    $validType = false;
    foreach ($types as $type) {
        if ((int) $type['id'] === (int) $typeId) {
            $validType = true;
            break;
        }
    }
    $parsedDate = DateTime::createFromFormat('Y-m-d', $dateOccurred);
    if (!$validType || $title === '' || mb_strlen($title) > 180 || $description === '' ||
        $platform === '' || !$parsedDate || $parsedDate->format('Y-m-d') !== $dateOccurred ||
        $dateOccurred > date('Y-m-d')) {
        $errors[] = 'Choose an incident type and complete the title, description, platform, and a valid incident date.';
    }

    // Collect only actual uploaded files and reject malformed or oversized submissions.
    $uploads = [];
    if (isset($_FILES['evidence']) && is_array($_FILES['evidence']['name'])) {
        $fileCount = count($_FILES['evidence']['name']);
        if (!evidence_count_is_allowed($fileCount)) {
            $errors[] = 'Attach no more than five evidence files to one report.';
        }
        for ($index = 0; $index < $fileCount; $index++) {
            $errorCode = (int) ($_FILES['evidence']['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($errorCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errorCode !== UPLOAD_ERR_OK) {
                $errors[] = 'An evidence upload failed. Please choose the file again.';
                continue;
            }
            $originalName = (string) $_FILES['evidence']['name'][$index];
            $temporaryPath = (string) $_FILES['evidence']['tmp_name'][$index];
            $size = (int) $_FILES['evidence']['size'][$index];
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $expectedMime = evidence_mime_for_extension($extension);
            if (!evidence_count_is_allowed($fileCount) || !evidence_size_is_allowed($size) || $expectedMime === null ||
                !is_uploaded_file($temporaryPath)) {
                $errors[] = e($originalName) . ' is not an allowed file type or exceeds 5 MB.';
                continue;
            }

            // finfo inspects actual file bytes rather than trusting a browser-supplied MIME type.
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $fileInfo->file($temporaryPath);
            $header = file_get_contents($temporaryPath, false, null, 0, 8);
            if ($detectedMime !== $expectedMime || $header === false ||
                !evidence_magic_matches($extension, $header)) {
                $errors[] = e($originalName) . ' does not match its file extension.';
                continue;
            }
            $uploads[] = [
                'temporary_path' => $temporaryPath,
                'extension' => $extension,
                'mime_type' => $detectedMime,
                'size' => $size,
            ];
        }
    }

    if (!$errors) {
        $savedPaths = [];
        try {
            // The report, evidence paths, and audit event are committed together.
            $pdo->beginTransaction();
            $reference = '';
            $insertReport = $pdo->prepare(
                'INSERT INTO incident_reports
                 (reference_no, reporter_id, type_id, title, description, platform_used, date_occurred, suspect_details, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'Submitted\')'
            );
            $inserted = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $reference = 'CIRS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                try {
                    $insertReport->execute([
                        $reference, $user['id'], $typeId, $title, $description, $platform,
                        $dateOccurred, $suspectDetails !== '' ? $suspectDetails : null,
                    ]);
                    $inserted = true;
                    break;
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000' || $attempt === 4) {
                        throw $exception;
                    }
                }
            }
            if (!$inserted) {
                throw new RuntimeException('Unable to allocate a unique report reference.');
            }
            $reportId = (int) $pdo->lastInsertId();
            $insertEvidence = $pdo->prepare(
                'INSERT INTO evidence_files
                 (report_id, uploaded_by, file_path, file_size, mime_type, sha256_hash)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            // Move each validated upload to a random, non-user-controlled filename.
            foreach ($uploads as $upload) {
                $storedName = bin2hex(random_bytes(20)) . '.' . $upload['extension'];
                $destination = $uploadDirectory . $storedName;
                if (!move_uploaded_file($upload['temporary_path'], $destination)) {
                    throw new RuntimeException('Could not securely store an evidence file.');
                }
                $savedPaths[] = $destination;
                $sha256 = hash_file('sha256', $destination);
                if ($sha256 === false) {
                    throw new RuntimeException('Could not calculate the evidence integrity hash.');
                }
                $insertEvidence->execute([
                    $reportId,
                    $user['id'],
                    'uploads/evidence/' . $storedName,
                    $upload['size'],
                    $upload['mime_type'],
                    $sha256,
                ]);
            }
            log_action($pdo, (int) $user['id'], 'Incident report submitted: ' . $reference, 'Incident reporting');
            $pdo->commit();
            flash('success', 'Report ' . $reference . ' was submitted securely.');
            redirect('resident/view_report.php?id=' . $reportId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($savedPaths as $savedPath) {
                if (is_file($savedPath)) {
                    unlink($savedPath);
                }
            }
            error_log('CIRS report submission failed: ' . $exception->getMessage());
            $errors[] = 'We could not save your report. Please try again or contact the Cyber Desk.';
        }
    }
}

$pageTitle = 'Submit incident report';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CONFIDENTIAL CASE INTAKE</span><h1>Submit an incident report</h1><p>Share what happened. Only authorized case staff can view your report.</p></div></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?php csrf_field(); ?>
    <div class="row g-4"><div class="col-lg-8"><section class="form-card mb-4"><h2>Incident details</h2><p class="form-text mb-4">Fields marked required help the Cyber Desk understand and follow up on your case.</p>
        <div class="mb-3"><label class="form-label" for="type_id">Incident type <span class="text-danger">*</span></label><select class="form-select" id="type_id" name="type_id" required><option value="">Select an incident type</option><?php foreach ($types as $type): ?><option value="<?= e($type['id']) ?>"<?= (string) ($_POST['type_id'] ?? '') === (string) $type['id'] ? ' selected' : '' ?>><?= e($type['type_name']) ?></option><?php endforeach; ?></select><div class="invalid-feedback">Choose an incident type.</div></div>
        <div class="mb-3"><label class="form-label" for="title">Report title <span class="text-danger">*</span></label><input class="form-control" id="title" name="title" maxlength="180" required value="<?= e($_POST['title'] ?? '') ?>" placeholder="Briefly describe the incident"><div class="invalid-feedback">Enter a title.</div></div>
        <div class="mb-3"><label class="form-label" for="description">What happened? <span class="text-danger">*</span></label><textarea class="form-control" id="description" name="description" rows="6" required placeholder="Include relevant details, messages, or actions taken."><?= e($_POST['description'] ?? '') ?></textarea><div class="invalid-feedback">Describe the incident.</div></div>
        <div class="row"><div class="col-md-7 mb-3"><label class="form-label" for="platform_used">Platform or service <span class="text-danger">*</span></label><input class="form-control" id="platform_used" name="platform_used" required value="<?= e($_POST['platform_used'] ?? '') ?>" placeholder="e.g. Facebook, GCash, online marketplace"><div class="invalid-feedback">Enter the platform used.</div></div><div class="col-md-5 mb-3"><label class="form-label" for="date_occurred">Date it happened <span class="text-danger">*</span></label><input type="date" class="form-control" id="date_occurred" name="date_occurred" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($_POST['date_occurred'] ?? '') ?>"><div class="invalid-feedback">Choose a valid date.</div></div></div>
        <div class="mb-3"><label class="form-label" for="suspect_details">Suspect details <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="suspect_details" name="suspect_details" rows="3" placeholder="Usernames, account details, or other identifying context."><?= e($_POST['suspect_details'] ?? '') ?></textarea></div>
    </section>
    <section class="form-card"><h2>Evidence files <span class="text-muted fw-normal">(optional)</span></h2><p class="form-text mb-3">Attach screenshots or supporting documents. Each file must be JPG, PNG, or PDF and no larger than 5 MB.</p>
        <label class="upload-zone d-block" data-upload-zone for="evidence"><input class="visually-hidden" type="file" id="evidence" name="evidence[]" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple data-file-input><span class="upload-icon"><i class="bi bi-cloud-arrow-up"></i></span><strong>Drop files here or browse</strong><p>JPG, PNG, PDF · up to 5 MB per file</p><ul data-file-list></ul><div class="upload-error" data-file-error role="status"></div></label>
    </section></div>
    <div class="col-lg-4"><aside class="surface-card"><h2 class="mb-3 form-card-heading-small">Before you submit</h2><ul class="small text-muted ps-3 mb-4"><li class="mb-2">Provide accurate information to help with follow-up.</li><li class="mb-2">Do not upload passwords or unrelated sensitive data.</li><li>Your report cannot be edited or deleted after submission.</li></ul><div class="alert alert-info small mb-0"><i class="bi bi-lock-fill me-1"></i>Your evidence is stored securely and visible only to authorized staff.</div></aside></div></div>
    <div class="form-actions d-flex justify-content-end"><button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-send me-2"></i>Submit secure report</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
