<?php
/**
 * Runs focused security and access-control regression checks against CIRS.
 *
 * Run from the project root with: C:\xampp\php\php.exe tests\run.php
 */
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

/**
 * Records a test result without hiding later failures.
 */
function check_result(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$name}" . PHP_EOL;
    }
}

$resident = ['id' => 5, 'role_name' => 'Resident'];
$officer = ['id' => 6, 'role_name' => 'Cyber Desk Officer'];
$admin = ['id' => 7, 'role_name' => 'Administrator'];
check_result('resident allowed resident page', role_allows($resident, ['Resident']));
check_result('resident denied officer page', !role_allows($resident, ['Cyber Desk Officer']));
check_result('officer allowed report staff page', role_allows($officer, ['Cyber Desk Officer', 'Administrator']));
check_result('administrator allowed audit page', role_allows($admin, ['Administrator']));
check_result('CSP allows runtime styles only on Chart.js and confirmation pages',
    csp_allows_inline_style_attributes('/cirs/admin/statistics.php')
    && csp_allows_inline_style_attributes('/cirs/admin/registrations.php')
    && csp_allows_inline_style_attributes('/cirs/admin/incident_types.php')
    && csp_allows_inline_style_attributes('/cirs/officer/advisories.php')
    && !csp_allows_inline_style_attributes('/cirs/admin/dashboard.php')
    && !csp_allows_inline_style_attributes('/cirs/resident/submit_report.php'));
check_result('resident can view own report', can_view_report($resident, 5));
check_result('resident cannot view another resident report', !can_view_report($resident, 8));
check_result('officer can view reports', can_view_report($officer, 8));
check_result('administrator can view reports', can_view_report($admin, 8));

check_result('CSRF token accepts exact match', csrf_token_matches('known-session-token', 'known-session-token'));
check_result('CSRF token rejects changed token', !csrf_token_matches('known-session-token', 'attacker-token'));
check_result('CSRF token rejects empty token', !csrf_token_matches('', ''));

check_result('upload accepts JPEG MIME', evidence_mime_for_extension('jpg') === 'image/jpeg');
check_result('upload accepts PNG signature', evidence_magic_matches('png', "\x89PNG\r\n\x1A\n"));
check_result('upload accepts PDF signature', evidence_magic_matches('pdf', '%PDF-1.7'));
check_result('upload rejects executable extension', evidence_mime_for_extension('php') === null);
check_result('upload rejects file above 5 MB', !evidence_size_is_allowed(5 * 1024 * 1024 + 1));
check_result('upload rejects zero-byte file', !evidence_size_is_allowed(0));
check_result('upload rejects a fake PNG extension', !evidence_magic_matches('png', '%PDF-1.7'));
check_result('upload permits exactly 5 MB', evidence_size_is_allowed(5 * 1024 * 1024));
check_result('upload permits up to five evidence files', evidence_count_is_allowed(5));
check_result('upload rejects more than five evidence files', !evidence_count_is_allowed(6));
check_result('verified evidence can be downloaded', evidence_provenance_is_downloadable('verified'));
check_result('unverified legacy evidence cannot be downloaded', !evidence_provenance_is_downloadable('legacy_pending'));
check_result('unavailable evidence cannot be downloaded', !evidence_provenance_is_downloadable('unavailable'));

check_result('HTML output escapes XSS payload', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
check_result('CSV export neutralizes formula prefix', csv_safe_value('=1+1') === "'=1+1");
check_result('CSV export leaves plain text unchanged', csv_safe_value('case note') === 'case note');
check_result('password policy requires twelve characters', !password_meets_policy('Short123!'));
check_result('password policy accepts twelve characters', password_meets_policy('LongEnough123!'));

$injection = "' OR 1=1 --";
$injectionStatement = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$injectionStatement->execute([$injection]);
check_result('SQL injection string remains a bound value', $injectionStatement->fetchColumn() === false);

$roleStatement = $pdo->query("SELECT id FROM roles WHERE role_name = 'Resident'");
$residentRoleId = (int) $roleStatement->fetchColumn();
$temporaryEmail = 'security-test-' . bin2hex(random_bytes(6)) . '@example.invalid';
$pdo->beginTransaction();
try {
    $insertTestUser = $pdo->prepare(
        "INSERT INTO users (role_id, full_name, email, password_hash, contact_no, address, status)
         VALUES (?, 'Security Test', ?, ?, '0000', 'Test', 'approved')"
    );
    $insertTestUser->execute([
        $residentRoleId,
        $temporaryEmail,
        password_hash('TemporaryTestPassword123!', PASSWORD_BCRYPT, ['cost' => 12]),
    ]);
    $testUserId = (int) $pdo->lastInsertId();
    $lockoutResult = [];
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $lockoutResult = record_failed_login($pdo, $testUserId);
    }
    check_result('five failed login attempts lock account', $lockoutResult === ['attempts' => 5, 'status' => 'locked']);
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo PHP_EOL . "Results: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
