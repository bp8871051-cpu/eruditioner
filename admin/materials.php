<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $subjectId = ($_POST['subject_id'] ?? '') !== '' ? (int)$_POST['subject_id'] : null;
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = max(0, (float)($_POST['price'] ?? 0));
        $isPaid = $price > 0 ? 1 : 0;
        $badge = trim($_POST['preview_badge'] ?? '');
        $active = isset($_POST['is_active']) ? 1 : 0;

        $fileName = trim($_POST['existing_file_name'] ?? '');
        $filePath = trim($_POST['existing_file_path'] ?? '');
        $fileType = trim($_POST['existing_file_type'] ?? 'PDF');

        if (!empty($_FILES['material_file']['name'])) {
            $destDir = $isPaid ? PROTECTED_PATH : (UPLOAD_PATH . '/materials');
            $up = handle_file_upload($_FILES['material_file'], $destDir, ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt']);
            if ($up['ok']) {
                $fileName = $up['original_name'];
                $filePath = $up['stored_name'];
                $fileType = $up['ext'];
            } else {
                set_flash('error', $up['error']);
            }
        }

        if ($title !== '' && $filePath !== '') {
            if ($id > 0) {
                $slug = unique_slug('study_materials', $title, $id);
                db_execute(
                    'UPDATE study_materials SET subject_id=?, title=?, slug=?, description=?, price=?, is_paid=?, file_name=?, file_path=?, file_type=?, preview_badge=?, is_active=? WHERE id=?',
                    [$subjectId, $title, $slug, $desc, $price, $isPaid, $fileName, $filePath, $fileType, $badge ?: null, $active, $id]
                );
                set_flash('success', 'Study material updated.');
            } else {
                $slug = unique_slug('study_materials', $title);
                db_execute(
                    'INSERT INTO study_materials (subject_id, title, slug, description, price, is_paid, file_name, file_path, file_type, preview_badge, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$subjectId, $title, $slug, $desc, $price, $isPaid, $fileName, $filePath, $fileType, $badge ?: null, $active]
                );
                set_flash('success', 'Study material added to Store & Subject page!');
            }
        } else {
            set_flash('error', 'Title and upload file are required.');
        }
    } elseif ($action === 'delete') {
        db_execute('DELETE FROM study_materials WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'Study material removed.');
    }
    header('Location: materials.php');
    exit;
}

$subjects = get_active_subjects();
$editMat = isset($_GET['edit']) ? db_fetch_one('SELECT * FROM study_materials WHERE id = ?', [(int)$_GET['edit']]) : null;
$materials = db_fetch_all('SELECT m.*, s.name AS subject_name FROM study_materials m LEFT JOIN subjects s ON m.subject_id=s.id ORDER BY m.id DESC');
$orders = db_fetch_all("SELECT o.*, u.first_name, u.surname, u.email FROM orders o INNER JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 20");

admin_page_header('Study Materials & Orders');
?>

<h1 style="margin-top:0;">Study Materials &amp; E-Commerce Orders</h1>
<p style="color:var(--text-muted);">Set Price = 0 for free materials, or enter a price to sell through Cart &amp; Payment Gateway (files are stored securely in protected storage).</p>

<div class="grid grid-2" style="align-items:start;margin-bottom:28px;">
    <div class="card">
        <h3 style="margin-top:0;"><?= $editMat ? 'Edit Study Material' : 'Add Study Material' ?></h3>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editMat['id'] ?? 0) ?>">
            <input type="hidden" name="existing_file_name" value="<?= e($editMat['file_name'] ?? '') ?>">
            <input type="hidden" name="existing_file_path" value="<?= e($editMat['file_path'] ?? '') ?>">
            <input type="hidden" name="existing_file_type" value="<?= e($editMat['file_type'] ?? 'PDF') ?>">

            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">Subject</label>
                    <select name="subject_id" class="form-control">
                        <option value="">General</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ((int)($editMat['subject_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>><?= e($s['icon'] . ' ' . $s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Price (<?= CURRENCY_CODE ?> — 0 for Free)</label>
                    <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e($editMat['price'] ?? '0') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Material Title</label>
                <input type="text" name="title" class="form-control" required value="<?= e($editMat['title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control"><?= e($editMat['description'] ?? '') ?></textarea>
            </div>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">Badge (optional, e.g. BESTSELLER)</label>
                    <input type="text" name="preview_badge" class="form-control" value="<?= e($editMat['preview_badge'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Upload File (PDF / Word / PPT / ZIP)</label>
                    <input type="file" name="material_file" class="form-control" <?= $editMat ? '' : 'required' ?>>
                </div>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="is_active" id="mat-act" <?= (!$editMat || $editMat['is_active']) ? 'checked' : '' ?>>
                <label for="mat-act">Active in Store</label>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary"><?= $editMat ? 'Update Material' : 'Add Material' ?></button>
                <?php if ($editMat): ?><a href="materials.php" class="btn btn-outline">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">All Materials (<?= count($materials) ?>)</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Title</th><th>Price</th><th>Downloads</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td><strong><?= e($m['title']) ?></strong><br><small><?= e($m['subject_name'] ?? 'General') ?> • <?= e($m['file_type']) ?></small></td>
                            <td><?= $m['is_paid'] ? CURRENCY_SYMBOL . number_format((float)$m['price'], 2) : 'FREE' ?></td>
                            <td><?= (int)$m['downloads_count'] ?></td>
                            <td style="display:flex;gap:6px;">
                                <a href="materials.php?edit=<?= (int)$m['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete material?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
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

<div class="card">
    <h3 style="margin-top:0;">Recent Store Orders</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order #</th><th>Student</th><th>Amount</th><th>Gateway</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" style="color:var(--text-muted);">No orders yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?= e($o['order_number']) ?></strong></td>
                            <td><?= e($o['first_name'] . ' ' . $o['surname']) ?> (<?= e($o['email']) ?>)</td>
                            <td><?= CURRENCY_SYMBOL . number_format((float)$o['total_amount'], 2) ?></td>
                            <td><?= strtoupper(e($o['payment_gateway'])) ?></td>
                            <td><span class="chip chip-success"><?= strtoupper(e($o['payment_status'])) ?></span></td>
                            <td><?= date('M j, Y H:i', strtotime($o['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_page_footer(); ?>
