<?php
/**
 * Shows the newest Cyber Desk advisories to signed-in residents.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Resident']);
$advisories = $pdo->query('SELECT a.title, a.body, a.category, a.posted_at, u.full_name FROM advisories a JOIN users u ON u.id = a.posted_by ORDER BY a.posted_at DESC')->fetchAll();
$pageTitle = 'Advisories';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">COMMUNITY AWARENESS</span><h1>Advisories & scam alerts</h1><p>Practical updates shared by the Cyber Desk.</p></div></div>
<div class="row g-3"><?php if (!$advisories): ?><div class="col-12"><div class="empty-state">No advisories have been posted yet.</div></div><?php endif; ?><?php foreach ($advisories as $advisory): ?><div class="col-md-6"><article class="surface-card h-100"><div class="d-flex justify-content-between gap-2"><span class="category-pill"><?= e($advisory['category']) ?></span><time class="text-muted small"><?= e(date('M j, Y', strtotime($advisory['posted_at']))) ?></time></div><h2 class="mt-3 mb-2" style="font-size:17px"><?= e($advisory['title']) ?></h2><p class="text-muted mb-3" style="white-space:pre-wrap"><?= e($advisory['body']) ?></p><small class="text-muted">Posted by <?= e($advisory['full_name']) ?></small></article></div><?php endforeach; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
