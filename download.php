<?php
/**
 * Secure Download Handler for Free/Paid Study Materials and Login-Gated Study Notes
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isset($_GET['note_id'])) {
    $user = require_login();
    $noteId = (int)$_GET['note_id'];
    $note = db_fetch_one('SELECT * FROM study_notes WHERE id = ? AND is_published = 1', [$noteId]);
    if (!$note || empty($note['file_path'])) {
        http_response_code(404);
        exit('Note file not found.');
    }
    $fullPath = UPLOAD_PATH . '/notes/' . basename($note['file_path']);
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('File missing on server.');
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($note['file_name'] ?: $note['file_path']) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

$materialId = (int)($_GET['material_id'] ?? 0);
$mat = db_fetch_one('SELECT * FROM study_materials WHERE id = ? AND is_active = 1', [$materialId]);
if (!$mat) {
    http_response_code(404);
    exit('Study material not found.');
}

if ((int)$mat['is_paid'] === 1) {
    $user = require_login();
    if ($user['role'] !== 'admin' && !has_purchased_material((int)$user['id'], $materialId)) {
        set_flash('error', 'Please purchase this study material before downloading.');
        header('Location: ' . url_for('store.php'));
        exit;
    }
    $fullPath = PROTECTED_PATH . '/' . basename($mat['file_path']);
} else {
    $fullPath = UPLOAD_PATH . '/materials/' . basename($mat['file_path']);
}

if (!is_file($fullPath)) {
    // Fallback check in protected or materials folder for seeded demo items
    $altPath = is_file(PROTECTED_PATH . '/' . basename($mat['file_path']))
        ? PROTECTED_PATH . '/' . basename($mat['file_path'])
        : UPLOAD_PATH . '/materials/' . basename($mat['file_path']);
    if (!is_file($altPath)) {
        http_response_code(404);
        exit('Study material file not found on disk.');
    }
    $fullPath = $altPath;
}

db_execute('UPDATE study_materials SET downloads_count = downloads_count + 1 WHERE id = ?', [$materialId]);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($mat['file_name']) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
