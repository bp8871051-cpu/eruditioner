<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $subjectId = ($_POST['subject_id'] ?? '') !== '' ? (int)$_POST['subject_id'] : null;
        $title = trim($_POST['title'] ?? '');
        $preview = trim($_POST['preview_text'] ?? '');
        $content = trim($_POST['full_content'] ?? '');
        $published = isset($_POST['is_published']) ? 1 : 0;

        $fileName = trim($_POST['existing_file_name'] ?? '');
        $filePath = trim($_POST['existing_file_path'] ?? '');
        $fileType = trim($_POST['existing_file_type'] ?? '');

        if (!empty($_FILES['note_file']['name'])) {
            $up = handle_file_upload($_FILES['note_file'], UPLOAD_PATH . '/notes', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt']);
            if ($up['ok']) {
                $fileName = $up['original_name'];
                $filePath = $up['stored_name'];
                $fileType = $up['ext'];
            } else {
                set_flash('error', $up['error']);
            }
        }

        if ($title !== '' && $content !== '') {
            if ($id > 0) {
                $slug = unique_slug('study_notes', $title, $id);
                db_execute(
                    'UPDATE study_notes SET subject_id=?, title=?, slug=?, preview_text=?, full_content=?, file_name=?, file_path=?, file_type=?, is_published=? WHERE id=?',
                    [$subjectId, $title, $slug, $preview, $content, $fileName ?: null, $filePath ?: null, $fileType ?: null, $published, $id]
                );
                set_flash('success', 'Study Note updated!');
            } else {
                $slug = unique_slug('study_notes', $title);
                db_execute(
                    'INSERT INTO study_notes (subject_id, title, slug, preview_text, full_content, file_name, file_path, file_type, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$subjectId, $title, $slug, $preview, $content, $fileName ?: null, $filePath ?: null, $fileType ?: null, $published]
                );
                set_flash('success', 'Study Note published on Study Notes page (login-gated on open).');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            db_execute('DELETE FROM study_notes WHERE id = ?', [$id]);
            set_flash('success', 'Study Note deleted.');
        }
    }
    header('Location: notes.php');
    exit;
}

$subjects = get_active_subjects();
$editNote = isset($_GET['edit']) ? db_fetch_one('SELECT * FROM study_notes WHERE id = ?', [(int)$_GET['edit']]) : null;
$notes = db_fetch_all('SELECT n.*, s.name AS subject_name FROM study_notes n LEFT JOIN subjects s ON n.subject_id = s.id ORDER BY n.created_at DESC');

admin_page_header('Manage Study Notes');
?>

<h1 style="margin-top:0;">Manage Study Notes</h1>
<p style="color:var(--text-muted);">Study Notes appear publicly as previews on the Study Notes page, and require students to log in before opening the full note or downloading the file.</p>

<div class="card" style="margin-bottom:28px;">
    <h3 style="margin-top:0;"><?= $editNote ? 'Edit Study Note' : 'Add New Study Note' ?></h3>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editNote['id'] ?? 0) ?>">
        <input type="hidden" name="existing_file_name" value="<?= e($editNote['file_name'] ?? '') ?>">
        <input type="hidden" name="existing_file_path" value="<?= e($editNote['file_path'] ?? '') ?>">
        <input type="hidden" name="existing_file_type" value="<?= e($editNote['file_type'] ?? '') ?>">

        <div class="grid grid-2" style="gap:12px;">
            <div class="form-group">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-control">
                    <option value="">General</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= ((int)($editNote['subject_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>><?= e($s['icon'] . ' ' . $s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Optional Note Attachment (PDF/Word/PPT)</label>
                <input type="file" name="note_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Note Title</label>
            <input type="text" name="title" class="form-control" required value="<?= e($editNote['title'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Public Preview Snippet (Visible before login)</label>
            <textarea name="preview_text" rows="2" class="form-control" required><?= e($editNote['preview_text'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Full Note Content (Visible ONLY after student logs in)</label>
            <textarea name="full_content" rows="8" class="form-control" required><?= e($editNote['full_content'] ?? '') ?></textarea>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:8px;">
            <input type="checkbox" name="is_published" id="note-pub" <?= (!$editNote || $editNote['is_published']) ? 'checked' : '' ?>>
            <label for="note-pub">Published</label>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editNote ? 'Update Note' : 'Save Study Note' ?></button>
            <?php if ($editNote): ?><a href="notes.php" class="btn btn-outline">Cancel</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0;">All Study Notes (<?= count($notes) ?>)</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Subject</th><th>Attachment</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($notes as $n): ?>
                    <tr>
                        <td><strong><?= e($n['title']) ?></strong></td>
                        <td><?= e($n['subject_name'] ?? 'General') ?></td>
                        <td><?= $n['file_name'] ? e($n['file_type'] . ': ' . $n['file_name']) : '—' ?></td>
                        <td><span class="chip <?= $n['is_published'] ? 'chip-success' : 'chip-warn' ?>"><?= $n['is_published'] ? 'Published' : 'Hidden' ?></span></td>
                        <td style="display:flex;gap:6px;">
                            <a href="notes.php?edit=<?= (int)$n['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this study note?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Del</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_page_footer(); ?>
