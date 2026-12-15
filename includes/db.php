<?php
/**
 * PDO Database Connection & Query Helpers
 */

require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (basename($_SERVER['PHP_SELF'] ?? '') !== 'install.php') {
            http_response_code(500);
            $installUrl = APP_BASE_URL . '/install.php';
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database Setup Required</title>'
                . '<style>body{font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;}'
                . '.box{max-width:520px;background:#1e293b;border:1px solid #334155;border-radius:16px;padding:32px;text-align:center;}'
                . 'a{display:inline-block;margin-top:16px;padding:12px 24px;background:#6366f1;color:#fff;text-decoration:none;border-radius:10px;font-weight:600;}</style></head>'
                . '<body><div class="box"><h2>Database Not Configured Yet</h2>'
                . '<p>If you just uploaded this website to Hostinger, run the quick setup wizard to connect your MySQL database.</p>'
                . '<a href="' . htmlspecialchars($installUrl, ENT_QUOTES, 'UTF-8') . '">Run Setup Wizard (install.php)</a>'
                . '</div></body></html>';
            exit;
        }
        throw $e;
    }

    return $pdo;
}

function db_fetch_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_fetch_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function db_execute(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function db_insert(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) db()->lastInsertId();
}
