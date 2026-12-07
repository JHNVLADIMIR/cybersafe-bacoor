<?php
/**
 * Displays the shared forbidden-access page.
 */
$pageTitle = 'Access denied';
if (!defined('CIRS_403_INCLUDED')) {
    require_once __DIR__ . '/includes/functions.php';
    require __DIR__ . '/includes/header.php';
}
?>
<section class="container py-5"><div class="empty-state"><span class="empty-icon"><i class="bi bi-shield-exclamation"></i></span><h1>403 · Access denied</h1><p>You do not have permission to access this page.</p><a class="btn btn-primary" href="/cirs/index.php">Return home</a></div></section>
<?php if (!defined('CIRS_403_INCLUDED')) { require __DIR__ . '/includes/footer.php'; } ?>
