<?php
/**
 * Creates, edits, and deletes incident type categories.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Administrator']);
$error = '';
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        try {
            $pdo->prepare('DELETE FROM incident_types WHERE id = ?')->execute([$id]);
            log_action($pdo, (int) $user['id'], 'Incident type deleted: ' . $id, 'Incident type management');
            flash('success', 'Incident type deleted.');
            redirect('admin/incident_types.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') throw $exception;
            $error = 'This incident type is used by existing reports and cannot be deleted.';
        }
    } elseif (in_array($action, ['create', 'update'], true)) {
        $name = trim((string) ($_POST['type_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Enter a type name of no more than 100 characters.';
        } else {
            try {
                if ($action === 'update' && $id) {
                    $pdo->prepare('UPDATE incident_types SET type_name = ?, description = ? WHERE id = ?')->execute([$name, $description !== '' ? $description : null, $id]);
                    log_action($pdo, (int) $user['id'], 'Incident type updated: ' . $name, 'Incident type management');
                    flash('success', 'Incident type updated.');
                } else {
                    $pdo->prepare('INSERT INTO incident_types (type_name, description) VALUES (?, ?)')->execute([$name, $description !== '' ? $description : null]);
                    log_action($pdo, (int) $user['id'], 'Incident type created: ' . $name, 'Incident type management');
                    flash('success', 'Incident type created.');
                }
                redirect('admin/incident_types.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') throw $exception;
                $error = 'That incident type name already exists.';
            }
        }
    }
}
$editType = ['type_name' => '', 'description' => ''];
if ($editId) {
    $statement = $pdo->prepare('SELECT type_name, description FROM incident_types WHERE id = ?');
    $statement->execute([$editId]);
    $editType = $statement->fetch() ?: $editType;
}
$types = $pdo->query('SELECT id, type_name, description FROM incident_types ORDER BY type_name')->fetchAll();
$pageTitle = 'Incident types';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">REPORT CONFIGURATION</span><h1>Incident types</h1><p>Manage the categories residents can select when reporting an incident.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-5"><section class="form-card"><h2><?= $editId ? 'Edit incident type' : 'Add incident type' ?></h2><form method="post" class="mt-3"><?php csrf_field(); ?><input type="hidden" name="action" value="<?= $editId ? 'update' : 'create' ?>"><?php if ($editId): ?><input type="hidden" name="id" value="<?= e($editId) ?>"><?php endif; ?><div class="mb-3"><label class="form-label" for="type_name">Type name</label><input class="form-control" id="type_name" name="type_name" maxlength="100" required value="<?= e($_POST['type_name'] ?? $editType['type_name']) ?>"></div><div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4"><?= e($_POST['description'] ?? $editType['description']) ?></textarea></div><div class="d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $editId ? 'Save changes' : 'Add type' ?></button><?php if ($editId): ?><a href="/cirs/admin/incident_types.php" class="btn btn-outline-secondary">Cancel</a><?php endif; ?></div></form></section></div>
<div class="col-lg-7"><div class="table-card"><div class="table-card-head"><h2>Available categories</h2></div><div class="table-responsive"><table class="table"><thead><tr><th>Type</th><th>Description</th><th>Actions</th></tr></thead><tbody><?php foreach ($types as $type): ?><tr><td><strong><?= e($type['type_name']) ?></strong></td><td><?= e($type['description'] ?? '') ?></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="/cirs/admin/incident_types.php?edit=<?= e($type['id']) ?>">Edit</a><form method="post"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= e($type['id']) ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Existing reports use this category and will prevent deletion." data-confirm-title="Delete incident type" data-confirm-action="Delete">Delete</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
