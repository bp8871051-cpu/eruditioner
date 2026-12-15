<?php
require_once __DIR__ . '/includes/helpers.php';
header('Content-Type: application/xml; charset=utf-8');

$base = rtrim(APP_BASE_URL, '/');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$staticPages = ['index.php', 'blog.php', 'notes.php', 'store.php', 'about.php', 'contact.php', 'privacy-policy.php', 'terms.php'];
foreach ($staticPages as $sp) {
    echo "  <url><loc>" . htmlspecialchars($base . '/' . $sp, ENT_XML1) . "</loc><changefreq>weekly</changefreq></url>\n";
}

foreach (get_active_subjects() as $sub) {
    echo "  <url><loc>" . htmlspecialchars($base . '/subject.php?slug=' . urlencode($sub['slug']), ENT_XML1) . "</loc><changefreq>weekly</changefreq></url>\n";
}

$posts = db_fetch_all("SELECT slug, updated_at FROM posts WHERE status = 'published' ORDER BY updated_at DESC");
foreach ($posts as $p) {
    $lastmod = date('Y-m-d', strtotime($p['updated_at']));
    echo "  <url><loc>" . htmlspecialchars($base . '/post.php?slug=' . urlencode($p['slug']), ENT_XML1) . "</loc><lastmod>$lastmod</lastmod><changefreq>monthly</changefreq></url>\n";
}

echo '</urlset>';
