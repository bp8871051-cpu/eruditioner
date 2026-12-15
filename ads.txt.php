<?php
require_once __DIR__ . '/includes/helpers.php';
header('Content-Type: text/plain; charset=utf-8');
echo setting('ads_txt_content', '# Configure ads.txt in Admin Panel -> Settings');
