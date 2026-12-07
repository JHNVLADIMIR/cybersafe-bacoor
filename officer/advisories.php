<?php
/**
 * Lists and manages Cyber Desk community advisories.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        $pdo->prepare('DELETE FROM advisories WHERE id = ?')->execute([$id]);
        log_action($pdo, (int) $user['id'], 'Advisory deleted: ' . $id, 'Advisories');
        flash('success', 'Advisory deleted.');
        redirect('officer/advisories.php');
    }
}
$advisories = $pdo->query('SELECT a.id, a.title, a.body, a.category, a.posted_at, u.full_name FROM advisories a JOIN users u ON u.id = a.posted_by ORDER BY a.posted_at DESC')->fetchAll();
$pageTitle = 'Manage advisories';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">PUBLIC AWARENESS</span><h1>Advisories</h1><p>Publish trusted scam alerts and online safety guidance.</p></div><a class="btn btn-primary" href="/cirs/officer/advisory_form.php"><i class="bi bi-plus-lg me-2"></i>New advisory</a></div>
<div class="row g-3"><?php if (!$advisories): ?><div class="col-12"><div class="empty-state">No advisories have been created.</div></div><?php endif; ?><?php foreach ($advisories as $advisory): ?><div class="col-md-6"><article class="surface-card h-100"><div class="d-flex justify-content-between"><span class="category-pill"><?= e($advisory['category']) ?></span><small class="text-muted"><?= e(date('M j, Y', strtotime($advisory['posted_at']))) ?></small></div><h2 class="mt-3 mb-2" style="font-size:16px"><?= e($advisory['title']) ?></h2><p class="text-muted" style="white-space:pre-wrap"><?= e($advisory['body']) ?></p><div class="d-flex justify-content-between align-items-center mt-3"><small class="text-muted">By <?= e($advisory['full_name']) ?></small><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="/cirs/officer/advisory_form.php?id=<?= e($advisory['id']) ?>">Edit</a><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($advisory['id']) ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="This advisory will be removed for all residents." data-confirm-title="Delete advisory" data-confirm-action="Delete">Delete</button></form></div></div></article></div><?php endforeach; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
