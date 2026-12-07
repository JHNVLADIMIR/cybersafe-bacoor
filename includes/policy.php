<?php
/**
 * Central role and report ownership policy checks.
 */
declare(strict_types=1);

/**
 * Checks whether a user has one of the explicitly allowed roles.
 *
 * @param array<string, mixed> $user
 * @param list<string> $roles
 */
function role_allows(array $user, array $roles): bool
{
    return in_array($user['role_name'] ?? '', $roles, true);
}

/**
 * Allows staff to view all cases and residents to view only their own.
 *
 * @param array<string, mixed> $user
 */
function can_view_report(array $user, int $reporterId): bool
{
    return role_allows($user, ['Administrator', 'Cyber Desk Officer'])
        || (($user['role_name'] ?? '') === 'Resident' && (int) ($user['id'] ?? 0) === $reporterId);
}
