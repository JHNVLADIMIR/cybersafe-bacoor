<?php
/**
 * Creates or edits a Cyber Desk advisory with audit logging.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$advisory = ['title' => '', 'body' => '', 'category' => 'Safety Alert'];
if ($id) {
    $statement = $pdo->prepare('SELECT title, body, category FROM advisories WHERE id = ?');
    $statement->execute([$id]);
    $existing = $statement->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Advisory not found.');
    }
    $advisory = $existing;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $body = trim((string) ($_POST['body'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    if ($title === '' || mb_strlen($title) > 180 || $body === '' || $category === '' || mb_strlen($category) > 80) {
        $error = 'Enter a title, message, and category within the field limits.';
    } else {
        if ($id) {
            $pdo->prepare('UPDATE advisories SET title = ?, body = ?, category = ? WHERE id = ?')->execute([$title, $body, $category, $id]);
            $action = 'Advisory updated: ' . $title;
        } else {
            $pdo->prepare('INSERT INTO advisories (posted_by, title, body, category) VALUES (?, ?, ?, ?)')->execute([$user['id'], $title, $body, $category]);
            $action = 'Advisory created: ' . $title;
        }
        log_action($pdo, (int) $user['id'], $action, 'Advisories');
        flash('success', $id ? 'Advisory updated.' : 'Advisory published.');
        redirect('officer/advisories.php');
    }
    $advisory = compact('title', 'body', 'category');
}
$pageTitle = $id ? 'Edit advisory' : 'New advisory';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">COMMUNITY AWARENESS</span><h1><?= e($pageTitle) ?></h1><p>Residents will see published advisories in newest-first order.</p></div></div>
<div class="form-card" style="max-width:800px"><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post"><?php csrf_field(); ?><div class="mb-3"><label class="form-label" for="title">Title</label><input class="form-control" id="title" name="title" maxlength="180" required value="<?= e($advisory['title']) ?>"></div><div class="mb-3"><label class="form-label" for="category">Category</label><input class="form-control" id="category" name="category" maxlength="80" required value="<?= e($advisory['category']) ?>" placeholder="e.g. Scam Alert, Safety Tip"></div><div class="mb-3"><label class="form-label" for="body">Message</label><textarea class="form-control" id="body" name="body" rows="8" required><?= e($advisory['body']) ?></textarea></div><div class="form-actions d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $id ? 'Save changes' : 'Publish advisory' ?></button><a class="btn btn-outline-secondary" href="/cirs/officer/advisories.php">Cancel</a></div></form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
