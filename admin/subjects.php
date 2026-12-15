<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? '📘') ?: '📘';
        $color = trim($_POST['accent_color'] ?? '#6366f1') ?: '#6366f1';
        $desc = trim($_POST['description'] ?? '');
        $order = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($name !== '') {
            if ($id > 0) {
                $slug = unique_slug('subjects', $name, $id);
                db_execute(
                    'UPDATE subjects SET name=?, slug=?, icon=?, accent_color=?, description=?, sort_order=?, is_active=? WHERE id=?',
                    [$name, $slug, $icon, $color, $desc, $order, $active, $id]
                );
                set_flash('success', "Subject '$name' updated.");
            } else {
                $slug = unique_slug('subjects', $name);
                db_execute(
                    'INSERT INTO subjects (name, slug, icon, accent_color, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$name, $slug, $icon, $color, $desc, $order, $active]
                );
                set_flash('success', "New subject '$name' added!");
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            db_execute('DELETE FROM subjects WHERE id = ?', [$id]);
            set_flash('success', 'Subject deleted.');
        }
    }
    header('Location: subjects.php');
    exit;
}

$editSubject = null;
if (isset($_GET['edit'])) {
    $editSubject = db_fetch_one('SELECT * FROM subjects WHERE id = ?', [(int)$_GET['edit']]);
}
$subjects = db_fetch_all('SELECT * FROM subjects ORDER BY sort_order ASC, id ASC');

admin_page_header('Manage Subjects');
?>

<h1 style="margin-top:0;">Manage Subjects</h1>
<p style="color:var(--text-muted);">Your 4 core subjects (Java, Python, Machine Learning, Maths) are ready. Add any new subject anytime!</p>

<div class="grid grid-2" style="align-items:start;">
    <div class="card">
        <h3 style="margin-top:0;"><?= $editSubject ? 'Edit Subject' : 'Add New Subject' ?></h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editSubject['id'] ?? 0) ?>">

            <div class="form-group">
                <label class="form-label">Subject Name</label>
                <input type="text" name="name" class="form-control" required value="<?= e($editSubject['name'] ?? '') ?>" placeholder="e.g., Data Structures, C++, SQL">
            </div>
            <div class="grid grid-2" style="gap:12px;">
                <div class="form-group">
                    <label class="form-label">Icon / Emoji</label>
                    <input type="text" name="icon" class="form-control" value="<?= e($editSubject['icon'] ?? '📘') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Accent Color</label>
                    <input type="color" name="accent_color" class="form-control" style="height:44px;padding:4px;" value="<?= e($editSubject['accent_color'] ?? '#6366f1') ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control"><?= e($editSubject['description'] ?? '') ?></textarea>
            </div>
            <div class="grid grid-2" style="gap:12px;">
                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= (int)($editSubject['sort_order'] ?? (count($subjects) + 1)) ?>">
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:8px;padding-top:28px;">
                    <input type="checkbox" name="is_active" id="sub-active" <?= (!$editSubject || $editSubject['is_active']) ? 'checked' : '' ?>>
                    <label for="sub-active">Active on Website</label>
                </div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><?= $editSubject ? 'Update Subject' : 'Add Subject' ?></button>
                <?php if ($editSubject): ?><a href="subjects.php" class="btn btn-outline">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">All Subjects (<?= count($subjects) ?>)</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Subject</th><th>Slug</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($subjects as $s): ?>
                        <tr>
                            <td><strong><?= e($s['icon'] . ' ' . $s['name']) ?></strong></td>
                            <td><code><?= e($s['slug']) ?></code></td>
                            <td><span class="chip <?= $s['is_active'] ? 'chip-success' : 'chip-danger' ?>"><?= $s['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                            <td style="display:flex;gap:6px;">
                                <a href="subjects.php?edit=<?= (int)$s['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this subject? Posts will remain under General.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Del</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php admin_page_footer(); ?>
