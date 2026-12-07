<?php
/**
 * Verifies legacy evidence and records recoverable provenance metadata.
 *
 * Run from CLI after migration 002. Original CIRS evidence uploads were
 * resident-submitted, so the reporter is the recorded uploader for backfills.
 * Files that are missing, oversized, or fail MIME/signature checks are marked
 * unavailable rather than receiving invented integrity values.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/functions.php';

$evidenceRoot = realpath(__DIR__ . '/../uploads/evidence');
if ($evidenceRoot === false) {
    throw new RuntimeException('Evidence storage directory is unavailable.');
}

$statement = $pdo->query(
    "SELECT ef.id, ef.file_path, ir.reporter_id
     FROM evidence_files ef JOIN incident_reports ir ON ir.id = ef.report_id
     WHERE ef.provenance_status = 'legacy_pending'
     ORDER BY ef.id"
);
$records = $statement->fetchAll();
$markVerified = $pdo->prepare(
    "UPDATE evidence_files
     SET uploaded_by = ?, file_size = ?, mime_type = ?, sha256_hash = ?,
         provenance_status = 'legacy_verified'
     WHERE id = ? AND provenance_status = 'legacy_pending'"
);
$markUnavailable = $pdo->prepare(
    "UPDATE evidence_files SET provenance_status = 'unavailable'
     WHERE id = ? AND provenance_status = 'legacy_pending'"
);
$verified = 0;
$unavailable = 0;

$pdo->beginTransaction();
try {
    foreach ($records as $record) {
        $relativePath = str_replace('\\', '/', (string) $record['file_path']);
        $fileName = basename($relativePath);
        $candidate = realpath($evidenceRoot . DIRECTORY_SEPARATOR . $fileName);
        $isWithinEvidenceRoot = $candidate !== false
            && str_starts_with($candidate, $evidenceRoot . DIRECTORY_SEPARATOR)
            && is_file($candidate);
        if (!$isWithinEvidenceRoot || !str_starts_with($relativePath, 'uploads/evidence/')) {
            $markUnavailable->execute([$record['id']]);
            $unavailable++;
            continue;
        }

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $expectedMime = evidence_mime_for_extension($extension);
        $size = filesize($candidate);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($candidate);
        $header = file_get_contents($candidate, false, null, 0, 8);
        $hash = hash_file('sha256', $candidate);
        if ($expectedMime === null || !evidence_size_is_allowed($size) ||
            $mime !== $expectedMime || $header === false ||
            !evidence_magic_matches($extension, $header) || $hash === false) {
            $markUnavailable->execute([$record['id']]);
            $unavailable++;
            continue;
        }

        $markVerified->execute([
            $record['reporter_id'],
            $size,
            $mime,
            $hash,
            $record['id'],
        ]);
        $verified++;
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

printf(
    "Legacy evidence processed: %d verified, %d unavailable.%s",
    $verified,
    $unavailable,
    PHP_EOL
);
