<?php
/**
 * Role-specific navigation sidebar.
 */
$navItems = [];
$roleName = $user['role_name'] ?? '';
if ($roleName === 'Resident') {
    $navItems = [
        ['resident/dashboard.php', 'house-door', 'Overview'],
        ['resident/submit_report.php', 'file-earmark-plus', 'Submit a report'],
        ['resident/my_reports.php', 'folder2-open', 'My reports'],
        ['resident/advisories.php', 'megaphone', 'Advisories'],
        ['resident/profile.php', 'person', 'My profile'],
    ];
} elseif ($roleName === 'Cyber Desk Officer') {
    $navItems = [
        ['officer/dashboard.php', 'house-door', 'Overview'],
        ['officer/reports.php', 'inbox', 'Incident reports'],
        ['officer/summary.php', 'clipboard-data', 'Case summary'],
        ['officer/advisories.php', 'megaphone', 'Advisories'],
    ];
} elseif ($roleName === 'Administrator') {
    $navItems = [
        ['admin/dashboard.php', 'house-door', 'Overview'],
        ['admin/registrations.php', 'person-check', 'Registrations'],
        ['admin/users.php', 'people', 'User management'],
        ['admin/incident_types.php', 'tag', 'Incident types'],
        ['admin/statistics.php', 'bar-chart', 'Statistics'],
        ['admin/audit_logs.php', 'journal-text', 'Audit logs'],
        ['officer/reports.php', 'inbox', 'All reports'],
    ];
}
?>
<aside class="sidebar" id="appSidebar" aria-label="Main navigation">
    <a class="brand-lockup" href="/cirs/<?= e($roleName === 'Administrator' ? 'admin/dashboard.php' : ($roleName === 'Cyber Desk Officer' ? 'officer/dashboard.php' : 'resident/dashboard.php')) ?>">
        <span class="brand-mark"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
        <span><strong>Poblacion Cyber Safety</strong><small>Incident Reporting Portal</small></span>
    </a>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as [$path, $icon, $label]): ?>
            <?php $active = ($_SERVER['PHP_SELF'] ?? '') === '/cirs/' . $path; ?>
            <a class="nav-link<?= $active ? ' active' : '' ?>" href="/cirs/<?= e($path) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-<?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
                <?php if ($label === 'My reports' && $unreadNotifications > 0): ?><span class="badge rounded-pill text-bg-primary ms-auto" aria-label="<?= e($unreadNotifications) ?> unread case updates"><?= e($unreadNotifications) ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-help">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        <strong>Stay cyber safe</strong>
        <p>Report suspicious activity and protect your community.</p>
        <a href="/cirs/index.php#safety">Safety tips <i class="bi bi-arrow-up-right"></i></a>
    </div>
</aside>
