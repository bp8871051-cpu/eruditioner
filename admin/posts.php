<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $subjectId = ($_POST['subject_id'] ?? '') !== '' ? (int)$_POST['subject_id'] : null;
        $categoryLabel = trim($_POST['category_label'] ?? 'General') ?: 'General';
        if ($subjectId) {
            $subRow = db_fetch_one('SELECT name FROM subjects WHERE id = ?', [$subjectId]);
            if ($subRow) $categoryLabel = $subRow['name'];
        }
        $title = trim($_POST['title'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $youtubeUrl = trim($_POST['youtube_url'] ?? '');
        $youtubeId = extract_youtube_id($youtubeUrl);
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        $coverName = trim($_POST['existing_cover'] ?? '');
        if (!empty($_FILES['cover_image']['name'])) {
            $up = handle_file_upload($_FILES['cover_image'], UPLOAD_PATH . '/posts', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
            if ($up['ok']) $coverName = $up['stored_name'];
            else set_flash('error', 'Cover image: ' . $up['error']);
        }

        if ($title !== '' && $content !== '') {
            if ($id > 0) {
                $slug = unique_slug('posts', $title, $id);
                db_execute(
                    'UPDATE posts SET subject_id=?, category_label=?, title=?, slug=?, excerpt=?, content=?, youtube_url=?, youtube_id=?, cover_image=?, status=? WHERE id=?',
                    [$subjectId, $categoryLabel, $title, $slug, $excerpt, $content, $youtubeUrl, $youtubeId, $coverName ?: null, $status, $id]
                );
                $postId = $id;
                set_flash('success', 'Post updated! Live on both Subject & Blog pages.');
            } else {
                $slug = unique_slug('posts', $title);
                $postId = db_insert(
                    'INSERT INTO posts (subject_id, category_label, title, slug, excerpt, content, youtube_url, youtube_id, cover_image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$subjectId, $categoryLabel, $title, $slug, $excerpt, $content, $youtubeUrl, $youtubeId, $coverName ?: null, $status]
                );
                set_flash('success', 'Post published! Automatically visible on Subject & Blog pages.');
            }

            // Handle multiple PDF / Word / PPT attachments
            if (!empty($_FILES['attachments']['name'][0])) {
                $count = count($_FILES['attachments']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    $singleFile = [
                        'name' => $_FILES['attachments']['name'][$i],
                        'type' => $_FILES['attachments']['type'][$i],
                        'tmp_name' => $_FILES['attachments']['tmp_name'][$i],
                        'error' => $_FILES['attachments']['error'][$i],
                        'size' => $_FILES['attachments']['size'][$i],
                    ];
                    $upAtt = handle_file_upload($singleFile, UPLOAD_PATH . '/posts', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip']);
                    if ($upAtt['ok']) {
                        db_execute(
                            'INSERT INTO post_attachments (post_id, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)',
                            [$postId, $upAtt['original_name'], $upAtt['stored_name'], $upAtt['ext'], $upAtt['size']]
                        );
                    } else {
                        set_flash('error', 'Attachment failed: ' . $upAtt['error']);
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            db_execute('DELETE FROM posts WHERE id = ?', [$id]);
            set_flash('success', 'Post deleted.');
        }
    } elseif ($action === 'delete_attachment') {
        $attId = (int)($_POST['attachment_id'] ?? 0);
        $att = db_fetch_one('SELECT * FROM post_attachments WHERE id = ?', [$attId]);
        if ($att) {
            @unlink(UPLOAD_PATH . '/posts/' . basename($att['file_path']));
            db_execute('DELETE FROM post_attachments WHERE id = ?', [$attId]);
            set_flash('success', 'Attachment removed.');
        }
        header('Location: posts.php?edit=' . (int)($_POST['post_id'] ?? 0));
        exit;
    }
    header('Location: posts.php');
    exit;
}

$subjects = get_active_subjects();
$editPost = null;
$editAttachments = [];
if (isset($_GET['edit'])) {
    $editPost = db_fetch_one('SELECT * FROM posts WHERE id = ?', [(int)$_GET['edit']]);
    if ($editPost) {
        $editAttachments = db_fetch_all('SELECT * FROM post_attachments WHERE post_id = ?', [$editPost['id']]);
    }
}
$posts = db_fetch_all('SELECT p.*, s.name AS subject_name FROM posts p LEFT JOIN subjects s ON p.subject_id = s.id ORDER BY p.created_at DESC');

admin_page_header('Blog & Topic Posts');
?>

<h1 style="margin-top:0;">Blog &amp; Subject Topic Posts</h1>
<p style="color:var(--text-muted);">Posts assigned to a Subject appear on both that Subject's page AND the main Blog page. Choose "General Info" for standalone blog announcements.</p>

<div class="card" style="margin-bottom:28px;">
    <h3 style="margin-top:0;"><?= $editPost ? 'Edit Post' : 'Publish New Post (Explanation → YouTube → PDF/Word/PPT)' ?></h3>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editPost['id'] ?? 0) ?>">
        <input type="hidden" name="existing_cover" value="<?= e($editPost['cover_image'] ?? '') ?>">

        <div class="grid grid-3" style="gap:12px;">
            <div class="form-group">
                <label class="form-label">Subject (or General Blog)</label>
                <select name="subject_id" class="form-control">
                    <option value="">📰 General Blog Information (No Subject)</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= ((int)($editPost['subject_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>>
                            <?= e($s['icon'] . ' ' . $s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Custom Category Label (if General)</label>
                <input type="text" name="category_label" class="form-control" value="<?= e($editPost['category_label'] ?? 'General') ?>" placeholder="Tech News, Career, Tips...">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="published" <?= (($editPost['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= (($editPost['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Post / Topic Title</label>
            <input type="text" name="title" class="form-control" required value="<?= e($editPost['title'] ?? '') ?>" placeholder="e.g., Java Multithreading Explained with Practical Code">
        </div>

        <div class="form-group">
            <label class="form-label">Short Excerpt (SEO &amp; Card Summary)</label>
            <textarea name="excerpt" rows="2" class="form-control" placeholder="1-2 sentence summary shown on blog cards and Google search..."><?= e($editPost['excerpt'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">1. Topic Explanation (HTML supported: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;pre&gt;&lt;code&gt;)</label>
            <textarea name="content" rows="9" class="form-control" required placeholder="<h2>Introduction</h2><p>Write detailed, AdSense-friendly educational explanation...</p>"><?= e($editPost['content'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-2" style="gap:14px;">
            <div class="form-group">
                <label class="form-label">2. YouTube Video Link (Auto-displays Full Video + Thumbnail)</label>
                <input type="url" name="youtube_url" class="form-control" value="<?= e($editPost['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
            </div>
            <div class="form-group">
                <label class="form-label">Optional Cover Image</label>
                <input type="file" name="cover_image" class="form-control" accept="image/*">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">3. Upload PDF, Word (.doc/.docx), or PPT (.ppt/.pptx) Files (Multiple allowed)</label>
            <input type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $editPost ? 'Update Post' : 'Publish Post →' ?></button>
            <?php if ($editPost): ?><a href="posts.php" class="btn btn-outline">Cancel Edit</a><?php endif; ?>
        </div>
    </form>

    <?php if (!empty($editAttachments)): ?>
        <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);">
            <strong>Attached Files on This Post:</strong>
            <?php foreach ($editAttachments as $att): ?>
                <form method="post" style="display:inline-flex;align-items:center;gap:8px;margin:6px 8px 0 0;padding:6px 10px;border:1px solid var(--border);border-radius:10px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_attachment">
                    <input type="hidden" name="attachment_id" value="<?= (int)$att['id'] ?>">
                    <input type="hidden" name="post_id" value="<?= (int)$editPost['id'] ?>">
                    <span><?= e($att['file_type'] . ': ' . $att['original_name']) ?></span>
                    <button type="submit" class="btn btn-danger btn-sm">✕</button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3 style="margin-top:0;">All Published &amp; Draft Posts (<?= count($posts) ?>)</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Title</th><th>Category / Subject</th><th>Video</th><th>Views</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($posts as $p): ?>
                    <tr>
                        <td><strong><?= e($p['title']) ?></strong></td>
                        <td><?= e($p['subject_name'] ?? $p['category_label']) ?></td>
                        <td><?= !empty($p['youtube_id']) ? '▶ Yes' : '—' ?></td>
                        <td><?= (int)$p['views'] ?></td>
                        <td><span class="chip <?= $p['status'] === 'published' ? 'chip-success' : 'chip-warn' ?>"><?= e($p['status']) ?></span></td>
                        <td style="display:flex;gap:6px;">
                            <a href="<?= e(url_for('post.php?slug=' . urlencode($p['slug']))) ?>" target="_blank" class="btn btn-outline btn-sm">View</a>
                            <a href="posts.php?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this post?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
