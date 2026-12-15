<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login();
$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$attemptId = (int)($_GET['attempt_id'] ?? 0);

$exam = db_fetch_one(
    "SELECT e.*, s.name AS subject_name, s.icon AS subject_icon
     FROM exams e INNER JOIN subjects s ON e.subject_id = s.id
     WHERE e.id = ? AND e.is_active = 1",
    [$examId]
);

if (!$exam) {
    set_flash('error', 'Exam not found or inactive.');
    header('Location: ' . url_for('exams.php'));
    exit;
}

$questions = db_fetch_all('SELECT * FROM exam_questions WHERE exam_id = ? ORDER BY sort_order ASC, id ASC', [$examId]);

/**
 * Automatic Grading Engine for MCQ, Logical, Long, and Image-Based Questions
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam'])) {
    if (!verify_csrf()) {
        set_flash('error', 'Session expired. Please try submitting again.');
        header('Location: ' . url_for('take-exam.php?exam_id=' . $examId));
        exit;
    }

    $totalMarks = 0;
    $obtainedMarks = 0.0;
    $timeTaken = max(0, (int)($_POST['time_taken'] ?? 0));
    $gradedRows = [];

    foreach ($questions as $q) {
        $qId = (int)$q['id'];
        $maxMarks = max(1, (int)$q['marks']);
        $totalMarks += $maxMarks;
        $userAns = trim((string)($_POST['ans_' . $qId] ?? ''));
        $type = $q['question_type'];

        $awarded = 0.0;
        $isCorrect = 0;
        $feedback = '';

        if ($type === 'mcq' || ($type === 'image' && trim((string)$q['option_a']) !== '')) {
            $expected = strtoupper(trim((string)$q['correct_answer']));
            $given = strtoupper($userAns);
            if ($given !== '' && $given === $expected) {
                $awarded = (float)$maxMarks;
                $isCorrect = 1;
                $feedback = 'Correct option selected.';
            } else {
                $feedback = 'Expected option: ' . $expected;
            }
        } elseif ($type === 'logical' || $type === 'image') {
            $acceptedList = array_filter(array_map('trim', explode('|', (string)$q['correct_answer'])));
            $normGiven = strtolower(preg_replace('/\s+/', '', $userAns));
            $matched = false;
            foreach ($acceptedList as $acc) {
                if ($normGiven !== '' && $normGiven === strtolower(preg_replace('/\s+/', '', $acc))) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $awarded = (float)$maxMarks;
                $isCorrect = 1;
                $feedback = 'Exact logical match!';
            } else {
                $feedback = 'Accepted answer: ' . ($q['correct_answer'] ?? '');
            }
        } elseif ($type === 'long') {
            // Instant automated conceptual keyword evaluation + length check
            $kwList = array_values(array_filter(array_map('trim', explode(',', strtolower((string)$q['keywords'])))));
            $lowerAns = strtolower($userAns);
            if ($userAns === '') {
                $awarded = 0.0;
                $feedback = 'No answer submitted.';
            } elseif (!empty($kwList)) {
                $hits = 0;
                $matchedWords = [];
                foreach ($kwList as $kw) {
                    if ($kw !== '' && strpos($lowerAns, $kw) !== false) {
                        $hits++;
                        $matchedWords[] = $kw;
                    }
                }
                $ratio = $hits / count($kwList);
                $awarded = round($maxMarks * min(1.0, $ratio), 2);
                $isCorrect = ($ratio >= 0.5) ? 1 : 0;
                $feedback = sprintf('Matched %d/%d key concepts (%s).', $hits, count($kwList), $matchedWords ? implode(', ', $matchedWords) : 'none');
            } else {
                $wordCount = str_word_count($userAns);
                $awarded = ($wordCount >= 12) ? (float)$maxMarks : round($maxMarks * min(1.0, $wordCount / 12), 2);
                $isCorrect = ($wordCount >= 8) ? 1 : 0;
                $feedback = "Evaluated response depth ($wordCount words).";
            }
        }

        $obtainedMarks += $awarded;
        $gradedRows[] = [
            'question_id' => $qId,
            'user_answer' => $userAns,
            'is_correct' => $isCorrect,
            'marks_awarded' => $awarded,
            'feedback' => $feedback,
        ];
    }

    $pct = $totalMarks > 0 ? round(($obtainedMarks / $totalMarks) * 100, 2) : 0;
    $passed = ($pct >= (int)$exam['passing_percent']) ? 1 : 0;

    $newAttemptId = db_insert(
        'INSERT INTO exam_attempts (exam_id, user_id, total_marks, obtained_marks, percentage, passed, time_taken_seconds) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$examId, $user['id'], $totalMarks, $obtainedMarks, $pct, $passed, $timeTaken]
    );

    foreach ($gradedRows as $gr) {
        db_execute(
            'INSERT INTO exam_answers (attempt_id, question_id, user_answer, is_correct, marks_awarded, feedback) VALUES (?, ?, ?, ?, ?, ?)',
            [$newAttemptId, $gr['question_id'], $gr['user_answer'], $gr['is_correct'], $gr['marks_awarded'], $gr['feedback']]
        );
    }

    header('Location: ' . url_for('take-exam.php?exam_id=' . $examId . '&attempt_id=' . $newAttemptId));
    exit;
}

// View Result Mode if attempt_id is passed
$attempt = null;
$attemptAnswers = [];
if ($attemptId > 0) {
    $attempt = db_fetch_one(
        'SELECT * FROM exam_attempts WHERE id = ? AND exam_id = ? AND user_id = ?',
        [$attemptId, $examId, $user['id']]
    );
    if ($attempt) {
        $rows = db_fetch_all('SELECT * FROM exam_answers WHERE attempt_id = ?', [$attemptId]);
        foreach ($rows as $r) {
            $attemptAnswers[(int)$r['question_id']] = $r;
        }
    }
}

$pageTitle = $exam['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section" style="max-width:920px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
        <div>
            <span class="chip"><?= e($exam['subject_icon'] . ' ' . $exam['subject_name']) ?> • <?= strtoupper(e($exam['series_type'])) ?> EXAM</span>
            <h1 style="margin:8px 0 4px;"><?= e($exam['title']) ?></h1>
            <p style="margin:0;color:var(--text-muted);"><?= e($exam['description']) ?></p>
        </div>
        <a href="<?= e(url_for('exams.php')) ?>" class="btn btn-outline btn-sm">← All Exams</a>
    </div>

    <?php if ($attempt): ?>
        <!-- Instant Automated Result Card -->
        <div class="card" style="padding:28px;margin-bottom:28px;border-color:<?= $attempt['passed'] ? 'var(--success)' : 'var(--warning)' ?>;" data-reveal>
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:20px;">
                <div>
                    <span class="chip <?= $attempt['passed'] ? 'chip-success' : 'chip-danger' ?>">
                        <?= $attempt['passed'] ? '🎉 CONGRATULATIONS — PASSED' : '📘 KEEP PRACTICING' ?>
                    </span>
                    <h2 style="margin:10px 0 4px;">Instant Exam Scorecard</h2>
                    <p style="margin:0;color:var(--text-muted);">
                        Passing threshold: <?= (int)$exam['passing_percent'] ?>% • Completed in <?= gmdate('i\m s\s', (int)$attempt['time_taken_seconds']) ?>
                    </p>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:2.3rem;font-weight:800;color:var(--primary);line-height:1;">
                        <?= e($attempt['obtained_marks']) ?> / <?= (int)$attempt['total_marks'] ?>
                    </div>
                    <div style="font-weight:700;font-size:1.1rem;"><?= e($attempt['percentage']) ?>%</div>
                </div>
            </div>
        </div>

        <!-- Question-by-Question Review -->
        <?php foreach ($questions as $idx => $q): ?>
            <?php $ansRow = $attemptAnswers[(int)$q['id']] ?? null; ?>
            <div class="card" style="margin-bottom:18px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <span class="chip">Q<?= $idx + 1 ?> • <?= strtoupper(e($q['question_type'])) ?></span>
                    <span class="chip <?= ($ansRow && $ansRow['is_correct']) ? 'chip-success' : 'chip-warn' ?>">
                        <?= e($ansRow['marks_awarded'] ?? 0) ?> / <?= (int)$q['marks'] ?> Marks
                    </span>
                </div>
                <h3 style="margin:0 0 12px;font-size:1.05rem;"><?= nl2br(e($q['question_text'])) ?></h3>
                <?php if (!empty($q['image_path'])): ?>
                    <img src="<?= e(url_for('storage/uploads/questions/' . $q['image_path'])) ?>" alt="Question diagram" style="max-height:280px;border-radius:12px;margin-bottom:12px;border:1px solid var(--border);">
                <?php endif; ?>

                <div style="background:var(--bg);padding:12px 14px;border-radius:12px;border:1px solid var(--border);margin-bottom:10px;">
                    <strong>Your Answer:</strong> <?= $ansRow && $ansRow['user_answer'] !== '' ? nl2br(e($ansRow['user_answer'])) : '<em>Not answered</em>' ?>
                </div>
                <?php if ($ansRow && !empty($ansRow['feedback'])): ?>
                    <div style="font-size:0.9rem;color:var(--primary);font-weight:600;margin-bottom:6px;"><?= e($ansRow['feedback']) ?></div>
                <?php endif; ?>
                <?php if (!empty($q['model_answer'])): ?>
                    <div style="font-size:0.92rem;color:var(--text-muted);margin-bottom:6px;">
                        <strong>Model Answer:</strong> <?= nl2br(e($q['model_answer'])) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($q['explanation'])): ?>
                    <div style="font-size:0.9rem;color:var(--success);">
                        <strong>Explanation:</strong> <?= nl2br(e($q['explanation'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div style="display:flex;gap:12px;">
            <a href="<?= e(url_for('take-exam.php?exam_id=' . $examId)) ?>" class="btn btn-primary">Retake Exam</a>
            <a href="<?= e(url_for('exams.php')) ?>" class="btn btn-outline">Back to Exam Series</a>
        </div>

    <?php elseif (empty($questions)): ?>
        <div class="alert alert-info">This exam has no questions yet. Please check back later or add questions in the Admin Panel.</div>
    <?php else: ?>
        <!-- Active Exam Taking Form -->
        <div class="card" style="margin-bottom:20px;display:flex;flex-direction:row;justify-content:space-between;align-items:center;">
            <span>Questions: <strong><?= count($questions) ?></strong></span>
            <span>Time Remaining: <strong id="exam-timer" style="color:var(--primary);font-size:1.15rem;"><?= (int)$exam['duration_minutes'] ?>:00</strong></span>
        </div>

        <form method="post" id="exam-form">
            <?= csrf_field() ?>
            <input type="hidden" name="exam_id" value="<?= $examId ?>">
            <input type="hidden" name="submit_exam" value="1">
            <input type="hidden" name="time_taken" id="time-taken-input" value="0">

            <?php foreach ($questions as $idx => $q): ?>
                <div class="card" style="margin-bottom:18px;" data-reveal>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="chip">Question <?= $idx + 1 ?> • <?= strtoupper(e($q['question_type'])) ?></span>
                        <span class="chip"><?= (int)$q['marks'] ?> Marks</span>
                    </div>
                    <h3 style="margin:0 0 12px;font-size:1.06rem;"><?= nl2br(e($q['question_text'])) ?></h3>

                    <?php if (!empty($q['image_path'])): ?>
                        <img src="<?= e(url_for('storage/uploads/questions/' . $q['image_path'])) ?>" alt="Question diagram" style="max-height:300px;border-radius:12px;margin-bottom:14px;border:1px solid var(--border);">
                    <?php endif; ?>

                    <?php if ($q['question_type'] === 'mcq' || ($q['question_type'] === 'image' && trim((string)$q['option_a']) !== '')): ?>
                        <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $col): ?>
                            <?php if (trim((string)$q[$col]) !== ''): ?>
                                <label style="display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid var(--border);border-radius:11px;margin-bottom:8px;cursor:pointer;background:var(--bg-alt);">
                                    <input type="radio" name="ans_<?= (int)$q['id'] ?>" value="<?= $letter ?>">
                                    <span><strong><?= $letter ?>.</strong> <?= e($q[$col]) ?></span>
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php elseif ($q['question_type'] === 'logical' || $q['question_type'] === 'image'): ?>
                        <input type="text" name="ans_<?= (int)$q['id'] ?>" class="form-control" placeholder="Type your exact logical / numerical answer...">
                    <?php else: ?>
                        <textarea name="ans_<?= (int)$q['id'] ?>" rows="4" class="form-control" placeholder="Write a clear conceptual explanation (evaluated automatically for key concepts)..."></textarea>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:1.02rem;">
                Submit Exam &amp; Get Instant Result →
            </button>
        </form>

        <script>
            (function() {
                let remaining = <?= (int)$exam['duration_minutes'] * 60 ?>;
                let elapsed = 0;
                const timerEl = document.getElementById('exam-timer');
                const elapsedEl = document.getElementById('time-taken-input');
                const form = document.getElementById('exam-form');
                setInterval(() => {
                    elapsed++;
                    if (elapsedEl) elapsedEl.value = elapsed;
                    if (remaining > 0) remaining--;
                    const m = Math.floor(remaining / 60);
                    const s = remaining % 60;
                    if (timerEl) timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                    if (remaining === 0 && form) form.submit();
                }, 1000);
            })();
        </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
