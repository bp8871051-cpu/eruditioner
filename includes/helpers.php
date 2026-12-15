<?php
/**
 * Shared Utility Helpers: Sanitization, YouTube Parser, Uploads, Visitor Counter, Settings
 */

require_once __DIR__ . '/db.php';

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim((string)$text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

function unique_slug(string $table, string $baseSlug, ?int $ignoreId = null): string
{
    $allowed = ['subjects', 'posts', 'study_notes', 'study_materials'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Invalid table for slug check.');
    }
    $slug = slugify($baseSlug);
    $candidate = $slug;
    $i = 2;
    while (true) {
        if ($ignoreId !== null) {
            $row = db_fetch_one("SELECT id FROM `$table` WHERE slug = ? AND id != ?", [$candidate, $ignoreId]);
        } else {
            $row = db_fetch_one("SELECT id FROM `$table` WHERE slug = ?", [$candidate]);
        }
        if (!$row) {
            return $candidate;
        }
        $candidate = $slug . '-' . $i;
        $i++;
    }
}

function get_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $rows = db_fetch_all('SELECT setting_key, setting_value FROM site_settings');
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $all = get_settings();
    return isset($all[$key]) && $all[$key] !== null ? (string)$all[$key] : $default;
}

function save_setting(string $key, string $value): void
{
    db_execute(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

function get_active_subjects(): array
{
    return db_fetch_all('SELECT * FROM subjects WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
}

function extract_youtube_id(?string $url): ?string
{
    if (!$url) {
        return null;
    }
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
        return $url;
    }
    $patterns = [
        '/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/|youtube\.com\/live\/)([a-zA-Z0-9_-]{11})/',
        '/[?&]v=([a-zA-Z0-9_-]{11})/',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

function track_and_get_visitors(): array
{
    $today = date('Y-m-d');
    $row = db_fetch_one('SELECT * FROM visitor_stats WHERE id = 1');
    if (!$row) {
        db_execute('INSERT INTO visitor_stats (id, total_visits, today_date, today_visits) VALUES (1, 1, ?, 1)', [$today]);
        $row = ['total_visits' => 1, 'today_date' => $today, 'today_visits' => 1];
    }

    if (empty($_SESSION['visitor_counted_date']) || $_SESSION['visitor_counted_date'] !== $today) {
        if ($row['today_date'] !== $today) {
            db_execute('UPDATE visitor_stats SET total_visits = total_visits + 1, today_date = ?, today_visits = 1 WHERE id = 1', [$today]);
        } else {
            db_execute('UPDATE visitor_stats SET total_visits = total_visits + 1, today_visits = today_visits + 1 WHERE id = 1');
        }
        $_SESSION['visitor_counted_date'] = $today;
        $row = db_fetch_one('SELECT * FROM visitor_stats WHERE id = 1');
    }

    return [
        'total' => (int)($row['total_visits'] ?? 1),
        'today' => (int)($row['today_visits'] ?? 1),
    ];
}

function handle_file_upload(array $file, string $targetDir, array $allowedExtensions, int $maxBytes = 25 * 1024 * 1024): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload error code: ' . ($file['error'] ?? 'unknown')];
    }
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576) . ' MB).'];
    }
    $originalName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['ok' => false, 'error' => 'Unsupported file extension: .' . $ext];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safeFilename = bin2hex(random_bytes(8)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
    $dest = rtrim($targetDir, '/\\') . '/' . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Failed to move uploaded file. Check directory permissions.'];
    }

    return [
        'ok' => true,
        'original_name' => $originalName,
        'stored_name' => $safeFilename,
        'ext' => strtoupper($ext),
        'size' => (int)$file['size'],
    ];
}

function format_bytes(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $msgs = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $msgs;
}

function get_cart_ids(): array
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return [];
    }
    return array_values(array_unique(array_map('intval', $_SESSION['cart'])));
}

function get_cart_items(): array
{
    $ids = get_cart_ids();
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    return db_fetch_all(
        "SELECT m.*, s.name AS subject_name FROM study_materials m LEFT JOIN subjects s ON m.subject_id = s.id WHERE m.id IN ($placeholders) AND m.is_active = 1",
        $ids
    );
}

function has_purchased_material(int $userId, int $materialId): bool
{
    $row = db_fetch_one(
        "SELECT oi.id FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE o.user_id = ? AND oi.material_id = ? AND o.payment_status = 'paid' LIMIT 1",
        [$userId, $materialId]
    );
    return $row !== null;
}

function safe_post_html(string $html): string
{
    // Allow rich educational HTML tags from trusted admin while stripping script/event handlers
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
    $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', (string)$html);
    return (string)$html;
}

function url_for(string $path): string
{
    return rtrim(APP_BASE_URL, '/') . '/' . ltrim($path, '/');
}
