<?php
/**
 * Shared rendering, flash-message, URL, and audit-log helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/policy.php';
require_once __DIR__ . '/evidence.php';

/**
 * Hashes a password using bcrypt cost 12 for XAMPP portability.
 */
function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Enforces the application password length and bcrypt byte limit.
 */
function password_meets_policy(string $password): bool
{
    $length = mb_strlen($password, 'UTF-8');

    return $length >= 12 && strlen($password) <= 72;
}

/**
 * Masks an email address while retaining enough text for recognition.
 */
function mask_email(string $email): string
{
    [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, '');
    $visible = mb_substr($localPart, 0, 1);

    return $domain === '' ? '•••' : $visible . '•••@' . $domain;
}

/**
 * Masks a phone/contact value while retaining its final four characters.
 */
function mask_contact(string $contact): string
{
    $suffix = mb_substr($contact, -4);

    return str_repeat('•', max(0, mb_strlen($contact) - mb_strlen($suffix))) . $suffix;
}

/**
 * Returns a query-bound page number within the supplied result count.
 */
function page_number(mixed $value): int
{
    $page = filter_var($value, FILTER_VALIDATE_INT);

    return $page !== false && $page !== null ? max(1, $page) : 1;
}

/**
 * Renders accessible page links while preserving safe search/filter parameters.
 *
 * @param array<string, scalar|null> $parameters
 */
function render_pagination(int $total, int $perPage, int $currentPage, array $parameters = []): void
{
    $pageCount = (int) ceil($total / $perPage);
    if ($pageCount <= 1) {
        return;
    }

    echo '<nav class="server-pagination" aria-label="Pagination"><ul class="pagination">';
    for ($page = 1; $page <= $pageCount; $page++) {
        $query = http_build_query(array_merge($parameters, ['page' => $page]));
        $active = $page === $currentPage;
        echo '<li class="page-item' . ($active ? ' active' : '') . '"><a class="page-link" href="?' .
            e($query) . '"' . ($active ? ' aria-current="page"' : '') . '>' . e($page) . '</a></li>';
    }
    echo '</ul></nav>';
}

/**
 * Neutralizes spreadsheet formula prefixes in exported user-controlled cells.
 */
function csv_safe_value(mixed $value): string
{
    $text = (string) $value;
    if (preg_match('/^[\s]*[=+\-@]/u', $text) === 1) {
        return "'" . $text;
    }

    return $text;
}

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
        'INSERT INTO audit_logs (user_id, action, module, ip_address, user_agent, created_at)
         VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $ipAddress = filter_var($_SERVER['REMOTE_ADDR'] ?? null, FILTER_VALIDATE_IP) ?: null;
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512);
    $statement->execute([$userId, $action, $module, $ipAddress, $userAgent]);
}

/**
 * Applies a fixed per-IP failed-login limit over the previous fifteen minutes.
 */
function login_ip_is_throttled(PDO $pdo, ?string $ipAddress): bool
{
    if ($ipAddress === null) {
        return false;
    }

    $statement = $pdo->prepare(
        "SELECT COUNT(*) FROM audit_logs
         WHERE module = 'Authentication' AND action LIKE 'Failed login%'
           AND ip_address = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
    );
    $statement->execute([$ipAddress]);

    return (int) $statement->fetchColumn() >= 20;
}

/**
 * Atomically increments a failed-login counter and locks at the fifth attempt.
 *
 * @return array{attempts: int, status: string}
 */
function record_failed_login(PDO $pdo, int $userId): array
{
    $pdo->prepare(
        "UPDATE users SET status = CASE WHEN failed_attempts >= 4 THEN 'locked' ELSE status END,
         failed_attempts = failed_attempts + 1
         WHERE id = ? AND status = 'approved'"
    )->execute([$userId]);
    $statement = $pdo->prepare('SELECT failed_attempts, status FROM users WHERE id = ?');
    $statement->execute([$userId]);
    $result = $statement->fetch();

    return [
        'attempts' => (int) ($result['failed_attempts'] ?? 0),
        'status' => (string) ($result['status'] ?? 'missing'),
    ];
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
