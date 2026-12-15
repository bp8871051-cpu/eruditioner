<?php
require_once __DIR__ . '/../includes/docx_parser.php';

if (isset($_GET['download_template'])) {
    require_once __DIR__ . '/../includes/auth.php';
    require_admin();
    output_sample_questions_docx();
}

require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_exam') {
        $id = (int)($_POST['id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $seriesType = ($_POST['series_type'] ?? 'daily') === 'weekly' ? 'weekly' : 'daily';
        $desc = trim($_POST['description'] ?? '');
        $duration = max(1, (int)($_POST['duration_minutes'] ?? 20));
        $passing = max(1, min(100, (int)($_POST['passing_percent'] ?? 40)));
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($subjectId > 0 && $title !== '') {
            if ($id > 0) {
                db_execute(
                    'UPDATE exams SET subject_id=?, title=?, series_type=?, description=?, duration_minutes=?, passing_percent=?, is_active=? WHERE id=?',
                    [$subjectId, $title, $seriesType, $desc, $duration, $passing, $active, $id]
                );
                set_flash('success', 'Exam updated.');
            } else {
                $newId = db_insert(
                    'INSERT INTO exams (subject_id, title, series_type, description, duration_minutes, passing_percent, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$subjectId, $title, $seriesType, $desc, $duration, $passing, $active]
                );
                set_flash('success', 'Exam created! Now upload a Word (.docx) file or add questions below.');
                header('Location: exams.php?manage=' . $newId);
                exit;
            }
        }
    } elseif ($action === 'delete_exam') {
        db_execute('DELETE FROM exams WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        set_flash('success', 'Exam deleted.');
    } elseif ($action === 'import_docx') {
        $examId = (int)($_POST['exam_id'] ?? 0);
        if ($examId > 0 && !empty($_FILES['docx_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['docx_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'docx') {
                set_flash('error', 'Please upload a valid .docx Word file.');
            } else {
                try {
                    $parsed = parse_docx_questions($_FILES['docx_file']['tmp_name'], UPLOAD_PATH . '/questions');
                    if (empty($parsed)) {
                        set_flash('error', 'No questions detected in the Word file. Download our sample .docx template to see the exact format.');
                    } else {
                        $maxSort = (int)(db_fetch_one('SELECT COALESCE(MAX(sort_order),0) m FROM exam_questions WHERE exam_id = ?', [$examId])['m'] ?? 0);
                        foreach ($parsed as $idx => $q) {
                            db_execute(
                                'INSERT INTO exam_questions (exam_id, question_type, question_text, image_path, option_a, option_b, option_c, option_d, correct_answer, keywords, model_answer, explanation, marks, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                                [
                                    $examId, $q['question_type'], $q['question_text'], $q['image_path'],
                                    $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'],
                                    $q['correct_answer'], $q['keywords'], $q['model_answer'], $q['explanation'],
                                    $q['marks'], $maxSort + $idx + 1
                                ]
                            );
                        }
                        set_flash('success', count($parsed) . ' questions imported automatically from Word (.docx)!');
                    }
                } catch (Throwable $ex) {
                    set_flash('error', 'Word import error: ' . $ex->getMessage());
                }
            }
        }
        header('Location: exams.php?manage=' . $examId);
        exit;
    } elseif ($action === 'add_question') {
        $examId = (int)($_POST['exam_id'] ?? 0);
        $qType = in_array($_POST['question_type'] ?? '', ['mcq', 'logical', 'long', 'image'], true) ? $_POST['question_type'] : 'mcq';
        $qText = trim($_POST['question_text'] ?? '');
        $imgName = null;
        if (!empty($_FILES['q_image']['name'])) {
            $up = handle_file_upload($_FILES['q_image'], UPLOAD_PATH . '/questions', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
            if ($up['ok']) $imgName = $up['stored_name'];
            else set_flash('error', $up['error']);
        }
        if ($examId > 0 && $qText !== '') {
            db_execute(
                'INSERT INTO exam_questions (exam_id, question_type, question_text, image_path, option_a, option_b, option_c, option_d, correct_answer, keywords, model_answer, explanation, marks, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $examId, $qType, $qText, $imgName,
                    trim($_POST['option_a'] ?? ''), trim($_POST['option_b'] ?? ''),
                    trim($_POST['option_c'] ?? ''), trim($_POST['option_d'] ?? ''),
                    trim($_POST['correct_answer'] ?? ''), trim($_POST['keywords'] ?? ''),
                    trim($_POST['model_answer'] ?? ''), trim($_POST['explanation'] ?? ''),
                    max(1, (int)($_POST['marks'] ?? 1)), 999
                ]
            );
            set_flash('success', 'Question added.');
        }
        header('Location: exams.php?manage=' . $examId);
        exit;
    } elseif ($action === 'delete_question') {
        $examId = (int)($_POST['exam_id'] ?? 0);
        db_execute('DELETE FROM exam_questions WHERE id = ? AND exam_id = ?', [(int)($_POST['q_id'] ?? 0), $examId]);
        set_flash('success', 'Question removed.');
        header('Location: exams.php?manage=' . $examId);
        exit;
    }
    header('Location: exams.php');
    exit;
}

$subjects = get_active_subjects();
$manageId = (int)($_GET['manage'] ?? 0);
$managedExam = $manageId > 0 ? db_fetch_one('SELECT e.*, s.name AS subject_name FROM exams e INNER JOIN subjects s ON e.subject_id=s.id WHERE e.id=?', [$manageId]) : null;
$managedQuestions = $managedExam ? db_fetch_all('SELECT * FROM exam_questions WHERE exam_id = ? ORDER BY sort_order ASC, id ASC', [$manageId]) : [];
$exams = db_fetch_all('SELECT e.*, s.name AS subject_name, (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id=e.id) AS q_count FROM exams e INNER JOIN subjects s ON e.subject_id=s.id ORDER BY e.created_at DESC');

admin_page_header('Exams & Word Importer');
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;">Daily &amp; Weekly Exam Series</h1>
        <p style="margin:4px 0 0;color:var(--text-muted);">Create exams, bulk-load MCQ / Logical / Long / Image questions from Word (.docx), and auto-grade students instantly.</p>
    </div>
    <a href="exams.php?download_template=1" class="btn btn-outline btn-sm">⬇ Download Sample Word (.docx) Template</a>
</div>

<?php if ($managedExam): ?>
    <div class="card" style="margin-bottom:26px;border-color:var(--primary);">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <h2 style="margin:0;">Managing Questions: <?= e($managedExam['title']) ?> (<?= e($managedExam['subject_name']) ?>)</h2>
            <a href="exams.php" class="btn btn-outline btn-sm">← Back to All Exams</a>
        </div>

        <!-- Bulk Import via Word (.docx) -->
        <div style="margin-top:20px;padding:18px;border-radius:14px;background:var(--bg);border:1px dashed var(--primary);">
            <h3 style="margin-top:0;">📄 Upload Word (.docx) File to Auto-Load Questions</h3>
            <p style="font-size:0.9rem;color:var(--text-muted);">
                Supports <code>[TYPE: MCQ]</code>, <code>[TYPE: LOGICAL]</code>, <code>[TYPE: LONG]</code>, and <code>[TYPE: IMAGE]</code> (even extracts images embedded directly inside Word!).
                <a href="exams.php?download_template=1"><strong>Download Template .docx</strong></a>
            </p>
            <form method="post" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="import_docx">
                <input type="hidden" name="exam_id" value="<?= $manageId ?>">
                <input type="file" name="docx_file" class="form-control" style="max-width:360px;" accept=".docx" required>
                <button type="submit" class="btn btn-primary">Import Questions from Word →</button>
            </form>
        </div>

        <!-- Manual Add Question -->
        <details style="margin-top:20px;">
            <summary style="cursor:pointer;font-weight:700;color:var(--primary);">+ Add Single Question Manually (MCQ / Logical / Long / Image)</summary>
            <form method="post" enctype="multipart/form-data" style="margin-top:16px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_question">
                <input type="hidden" name="exam_id" value="<?= $manageId ?>">

                <div class="grid grid-3" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Question Type</label>
                        <select name="question_type" class="form-control">
                            <option value="mcq">MCQ (4 Options)</option>
                            <option value="logical">Logical (Exact Short Answer)</option>
                            <option value="long">Long Question (Keyword Auto-Graded)</option>
                            <option value="image">Image-Based Question</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Marks</label>
                        <input type="number" name="marks" class="form-control" value="2" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Question Image (for Image-Based Qs)</label>
                        <input type="file" name="q_image" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Question Text</label>
                    <textarea name="question_text" rows="2" class="form-control" required></textarea>
                </div>

                <div class="grid grid-4" style="gap:10px;">
                    <div class="form-group"><label class="form-label">Option A</label><input type="text" name="option_a" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Option B</label><input type="text" name="option_b" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Option C</label><input type="text" name="option_c" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Option D</label><input type="text" name="option_d" class="form-control"></div>
                </div>

                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Correct Answer (A/B/C/D for MCQ, or exact value like 42 or 0.5|1/2)</label>
                        <input type="text" name="correct_answer" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Long Question Keywords (comma-separated, e.g. gradient,learning rate,loss)</label>
                        <input type="text" name="keywords" class="form-control">
                    </div>
                </div>
                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group"><label class="form-label">Model Answer (for Long Qs)</label><textarea name="model_answer" rows="2" class="form-control"></textarea></div>
                    <div class="form-group"><label class="form-label">Explanation (shown after submission)</label><textarea name="explanation" rows="2" class="form-control"></textarea></div>
                </div>
                <button type="submit" class="btn btn-primary">Add Question</button>
            </form>
        </details>

        <!-- Existing Questions List -->
        <h3 style="margin-top:26px;">Questions in This Exam (<?= count($managedQuestions) ?>)</h3>
        <?php foreach ($managedQuestions as $i => $q): ?>
            <div style="padding:14px;border:1px solid var(--border);border-radius:12px;margin-bottom:10px;display:flex;justify-content:space-between;gap:12px;align-items:flex-start;">
                <div>
                    <span class="chip">Q<?= $i + 1 ?> • <?= strtoupper(e($q['question_type'])) ?> • <?= (int)$q['marks'] ?>m</span>
                    <div style="margin-top:6px;font-weight:600;"><?= e($q['question_text']) ?></div>
                    <?php if (!empty($q['image_path'])): ?>
                        <img src="<?= e(url_for('storage/uploads/questions/' . $q['image_path'])) ?>" style="max-height:110px;border-radius:8px;margin-top:8px;">
                    <?php endif; ?>
                    <div style="font-size:0.84rem;color:var(--text-muted);margin-top:4px;">
                        Ans: <strong><?= e($q['correct_answer'] ?: $q['keywords']) ?></strong>
                    </div>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_question">
                    <input type="hidden" name="exam_id" value="<?= $manageId ?>">
                    <input type="hidden" name="q_id" value="<?= (int)$q['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Del</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="grid grid-2" style="align-items:start;">
    <div class="card">
        <h3 style="margin-top:0;">Create New Exam</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_exam">
            <div class="form-group">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-control" required>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= e($s['icon'] . ' ' . $s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Exam Title</label>
                <input type="text" name="title" class="form-control" required placeholder="e.g., Python Weekly Challenge #2">
            </div>
            <div class="grid grid-3" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">Series</label>
                    <select name="series_type" class="form-control">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Minutes</label>
                    <input type="number" name="duration_minutes" class="form-control" value="20" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Pass %</label>
                    <input type="number" name="passing_percent" class="form-control" value="40" min="1" max="100">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-control"></textarea>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="is_active" id="ex-active" checked>
                <label for="ex-active">Active</label>
            </div>
            <button type="submit" class="btn btn-primary">Create Exam &amp; Upload Questions →</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">All Exams (<?= count($exams) ?>)</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Exam</th><th>Subject</th><th>Qs</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($exams as $ex): ?>
                        <tr>
                            <td><strong><?= e($ex['title']) ?></strong><br><small><?= strtoupper(e($ex['series_type'])) ?></small></td>
                            <td><?= e($ex['subject_name']) ?></td>
                            <td><?= (int)$ex['q_count'] ?></td>
                            <td style="display:flex;gap:6px;">
                                <a href="exams.php?manage=<?= (int)$ex['id'] ?>" class="btn btn-primary btn-sm">Questions / Word</a>
                                <form method="post" onsubmit="return confirm('Delete this exam?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_exam">
                                    <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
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
