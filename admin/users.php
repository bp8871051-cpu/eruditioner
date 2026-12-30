<?php
require_once __DIR__ . '/../includes/xlsx_exporter.php';
require_once __DIR__ . '/../includes/mailer.php';

if (isset($_GET['export_excel'])) {
    require_once __DIR__ . '/../includes/auth.php';
    require_admin();
    $rows = db_fetch_all("SELECT id, first_name, surname, email, mobile, role, created_at FROM users ORDER BY id ASC");
    $data = [];
    foreach ($rows as $r) {
        $data[] = [
            $r['id'],
            $r['first_name'],
            $r['surname'],
            $r['email'],
            $r['mobile'],
            $r['role'],
            $r['created_at'],
        ];
    }
    output_xlsx_download('Eruditioner Academy-users-' . date('Y-m-d') . '.xlsx', ['ID', 'Name', 'Surname', 'Email ID', 'Mobile Number', 'Role', 'Joined At'], $data);
}

require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'send_bulk') {
        $selectedIds = array_map('intval', $_POST['user_ids'] ?? []);
        $channel = in_array($_POST['channel'] ?? '', ['message', 'email', 'both'], true) ? $_POST['channel'] : 'both';
        $subject = trim($_POST['mail_subject'] ?? '');
        $body = trim($_POST['mail_body'] ?? '');

        if (empty($selectedIds) || $subject === '' || $body === '') {
            set_flash('error', 'Select at least one user and fill in both Subject and Message.');
        } else {
            $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
            $targets = db_fetch_all("SELECT id, first_name, surname, email FROM users WHERE id IN ($placeholders)", $selectedIds);
            $sentEmails = 0;
            $savedMsgs = 0;

            foreach ($targets as $u) {
                $emailStatus = 'n/a';
                if ($channel === 'email' || $channel === 'both') {
                    $res = send_platform_email($u['email'], $u['first_name'] . ' ' . $u['surname'], $subject, $body);
                    $emailStatus = $res['status'];
                    if ($res['ok']) $sentEmails++;
                }
                if ($channel === 'message' || $channel === 'both') {
                    db_execute(
                        'INSERT INTO user_messages (user_id, subject, body, channel, email_status) VALUES (?, ?, ?, ?, ?)',
                        [$u['id'], $subject, $body, $channel, $emailStatus]
                    );
                    $savedMsgs++;
                } else {
                    // Still log email dispatch record
                    db_execute(
                        'INSERT INTO user_messages (user_id, subject, body, channel, email_status, is_read) VALUES (?, ?, ?, ?, ?, 1)',
                        [$u['id'], $subject, $body, $channel, $emailStatus]
                    );
                }
            }
            set_flash('success', "Dispatched to " . count($targets) . " selected user(s): $savedMsgs dashboard inbox message(s), $sentEmails email(s) accepted by mail server.");
        }
        header('Location: users.php');
        exit;
    } elseif ($action === 'toggle_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 1) {
            db_execute('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$uid]);
            set_flash('success', 'User status updated.');
        }
        header('Location: users.php');
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($search !== '') {
    $where = '(first_name LIKE ? OR surname LIKE ? OR email LIKE ? OR mobile LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}
$users = db_fetch_all("SELECT * FROM users WHERE $where ORDER BY id DESC", $params);

admin_page_header('Users, Excel Export & Bulk Mail');
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;">Users, Excel Export &amp; Mail / Messaging</h1>
        <p style="margin:4px 0 0;color:var(--text-muted);">View all registered students, download their details in Excel (.xlsx), or select users to send Email / Inbox Messages.</p>
    </div>
    <a href="users.php?export_excel=1" class="btn btn-success">📊 Download All Users in Excel (.xlsx)</a>
</div>

<form method="get" style="display:flex;gap:10px;max-width:440px;margin-bottom:20px;">
    <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search by name, email, or mobile...">
    <button type="submit" class="btn btn-outline">Search</button>
</form>

<form method="post" id="bulk-user-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="send_bulk">

    <div class="card" style="margin-bottom:24px;">
        <h3 style="margin-top:0;">Registered Users (<?= count($users) ?>)</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:40px;"><input type="checkbox" id="select-all-users" title="Select All"></th>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Surname</th>
                        <th>Email ID</th>
                        <th>Mobile Number</th>
                        <th>Role</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><input type="checkbox" name="user_ids[]" value="<?= (int)$u['id'] ?>" class="user-checkbox"></td>
                            <td>#<?= (int)$u['id'] ?></td>
                            <td><strong><?= e($u['first_name']) ?></strong></td>
                            <td><?= e($u['surname']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['mobile']) ?></td>
                            <td><span class="chip"><?= e($u['role']) ?></span></td>
                            <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">✉ Send Mail / Message to Selected Users</h3>
        <p style="color:var(--text-muted);font-size:0.9rem;">Check the users above (or click the top checkbox to Select All), choose delivery channel, and send immediately.</p>
        <div class="grid grid-2" style="gap:12px;">
            <div class="form-group">
                <label class="form-label">Subject / Title</label>
                <input type="text" name="mail_subject" class="form-control" required placeholder="e.g., New Weekly Exam & Python Notes Live!">
            </div>
            <div class="form-group">
                <label class="form-label">Delivery Channel</label>
                <select name="channel" class="form-control">
                    <option value="both">Both Email + Student Dashboard Message</option>
                    <option value="message">Student Dashboard Inbox Message Only</option>
                    <option value="email">Email Only (SMTP / PHP Mail)</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Message Body</label>
            <textarea name="mail_body" rows="4" class="form-control" required placeholder="Write your announcement, exam reminder, or study update..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send Mail / Message to Selected Users →</button>
    </div>
</form>

<script>
document.getElementById('select-all-users')?.addEventListener('change', function() {
    document.querySelectorAll('.user-checkbox').forEach(cb => { cb.checked = this.checked; });
});
</script>

<?php admin_page_footer(); ?>
