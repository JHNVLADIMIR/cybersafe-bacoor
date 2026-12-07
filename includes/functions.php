<?php
/**
 * Shared rendering, flash-message, URL, and audit-log helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/csrf.php';

/**
 * Escapes untrusted text for safe HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Stores a one-time message for the next page load.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Writes an audit record for an authenticated or anonymous action.
 */
function log_action(PDO $pdo, ?int $userId, string $action, string $module): void
{
    $statement = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, module, created_at) VALUES (?, ?, ?, NOW())'
    );
    $statement->execute([$userId, $action, $module]);
}

/**
 * Returns the signed-in user from the session, or null for a guest.
 *
 * @return array<string, mixed>|null
 */
function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

/**
 * Redirects to an application-relative page and stops execution.
 */
function redirect(string $path): never
{
    header('Location: /cirs/' . ltrim($path, '/'));
    exit;
}

/**
 * Returns the first two initials for an avatar.
 */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $letters !== '' ? $letters : 'U';
}

/**
 * Fetches one report with its resident and incident type for authorized staff.
 *
 * @return array<string, mixed>|null
 */
function find_report(PDO $pdo, int $reportId): ?array
{
    $statement = $pdo->prepare(
        'SELECT ir.*, u.full_name AS reporter_name, u.email AS reporter_email,
                it.type_name
         FROM incident_reports ir
         JOIN users u ON u.id = ir.reporter_id
         JOIN incident_types it ON it.id = ir.type_id
         WHERE ir.id = ?'
    );
    $statement->execute([$reportId]);
    $report = $statement->fetch();

    return $report ?: null;
}

/**
 * Returns the CSS class used for a report status pill.
 */
function status_class(string $status): string
{
    return match ($status) {
        'Under Review' => 'status-review',
        'Referred' => 'status-referred',
        'Resolved' => 'status-resolved',
        'Closed' => 'status-closed',
        default => 'status-submitted',
    };
}
