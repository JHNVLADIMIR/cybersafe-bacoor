<?php
/**
 * Shared document head, responsive top bar, and authenticated page shell.
 */
require_once __DIR__ . '/functions.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$user = current_user();
$pageTitle = $pageTitle ?? 'Poblacion Cyber Safety Portal';
$isPublicPage = $user === null;
$unreadNotifications = 0;
if ($user && ($user['role_name'] ?? '') === 'Resident') {
    $notificationStatement = $GLOBALS['pdo']->prepare(
        'SELECT COUNT(*) FROM case_updates cu
         JOIN incident_reports ir ON ir.id = cu.report_id
         WHERE ir.reporter_id = ? AND cu.resident_seen_at IS NULL'
    );
    $notificationStatement->execute([$user['id']]);
    $unreadNotifications = (int) $notificationStatement->fetchColumn();
}
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8fafc">
    <title><?= e($pageTitle) ?> | Poblacion Cyber Safety Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/cirs/assets/css/theme.css" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<?php if (!$isPublicPage): ?>
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-shell">
        <header class="topbar">
            <button class="icon-button mobile-menu" type="button" aria-label="Open navigation" data-sidebar-toggle>
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title"><span>Workspace</span><strong><?= e($pageTitle) ?></strong></div>
            <div class="topbar-actions">
                <button class="icon-button" type="button" data-theme-toggle aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
                <div class="dropdown">
                    <button class="user-menu dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e(initials($user['full_name'] ?? 'User')) ?></span>
                        <span class="user-menu-copy"><strong><?= e($user['full_name'] ?? 'User') ?></strong><small><?= e($user['role_name'] ?? '') ?></small></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if (($user['role_name'] ?? '') === 'Resident'): ?>
                            <li><a class="dropdown-item" href="/cirs/resident/profile.php"><i class="bi bi-person me-2"></i>My profile</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="/cirs/logout.php" class="px-2">
                                <?php csrf_field(); ?>
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>
        <main class="main-content" id="main-content" tabindex="-1">
<?php else: ?>
    <header class="public-topbar">
        <a class="brand-lockup" href="/cirs/index.php">
            <span class="brand-mark"><i class="bi bi-shield-lock-fill"></i></span>
            <span><strong>Poblacion Cyber Safety</strong><small>Incident Reporting Portal</small></span>
        </a>
        <nav class="public-nav">
            <a href="/cirs/index.php#how-to-report">How it works</a>
            <button class="icon-button" type="button" data-theme-toggle aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
            <a class="btn btn-primary btn-sm" href="/cirs/login.php">Sign in <i class="bi bi-arrow-right ms-1"></i></a>
        </nav>
    </header>
    <main id="main-content" tabindex="-1">
<?php endif; ?>
