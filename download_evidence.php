<?php
/**
 * Streams evidence only after checking the signed-in user's case access.
 */
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['Resident', 'Cyber Desk Officer', 'Administrator']);
$evidenceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$evidenceId) {
    http_response_code(404);
    exit('Evidence not found.');
}

$sql = 'SELECT ef.id, ef.file_path, ef.file_size, ef.mime_type, ef.sha256_hash,
               ef.provenance_status,
               ir.id AS report_id, ir.reporter_id, ir.reference_no
        FROM evidence_files ef JOIN incident_reports ir ON ir.id = ef.report_id
        WHERE ef.id = ?';
$parameters = [$evidenceId];
if (($user['role_name'] ?? '') === 'Resident') {
    $sql .= ' AND ir.reporter_id = ?';
    $parameters[] = $user['id'];
}
$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$evidence = $statement->fetch();
if (!$evidence || !can_view_report($user, (int) $evidence['reporter_id'])) {
    http_response_code(404);
    exit('Evidence not found.');
}
if (!evidence_provenance_is_downloadable($evidence['provenance_status'])) {
    log_action($pdo, (int) $user['id'], 'Unverified legacy evidence download denied: ' . $evidenceId, 'Evidence');
    http_response_code(410);
    exit('This legacy evidence is unavailable until it can be verified.');
}

$evidenceDirectory = realpath(__DIR__ . '/uploads/evidence');
$fileName = basename((string) $evidence['file_path']);
$filePath = $evidenceDirectory === false
    ? false
    : realpath($evidenceDirectory . DIRECTORY_SEPARATOR . $fileName);
if ($filePath === false || !str_starts_with($filePath, $evidenceDirectory . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
    http_response_code(404);
    exit('Evidence not found.');
}

$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$expectedMime = evidence_mime_for_extension($extension);
$actualMime = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$actualHash = hash_file('sha256', $filePath);
if ($expectedMime === null || $actualMime !== $expectedMime || $actualHash === false ||
    ($evidence['mime_type'] !== null && $evidence['mime_type'] !== $actualMime) ||
    ($evidence['sha256_hash'] !== null && !hash_equals($evidence['sha256_hash'], $actualHash)) ||
    ($evidence['file_size'] !== null && (int) $evidence['file_size'] !== filesize($filePath))) {
    log_action($pdo, (int) $user['id'], 'Evidence integrity verification failed: ' . $evidenceId, 'Evidence');
    http_response_code(500);
    exit('Evidence could not be verified.');
}

log_action(
    $pdo,
    (int) $user['id'],
    'Evidence downloaded: ' . $evidenceId . ' for ' . $evidence['reference_no'],
    'Evidence'
);
header('Content-Type: ' . $actualMime);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: attachment; filename="evidence-' . (int) $evidence['id'] . '.' . $extension . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
