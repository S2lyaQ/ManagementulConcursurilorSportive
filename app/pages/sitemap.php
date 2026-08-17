<?php
// Sitemap XML pentru SEO: paginile publice + competitiile vizibile.
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/xml; charset=UTF-8');

$scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME']);
$base = rtrim($base, '/');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (['home', 'competitii', 'stiri', 'despre', 'contact', 'login', 'register'] as $p) {
    echo '  <url><loc>' . e($base . '/' . url($p)) . '</loc></url>' . "\n";
}
$competitii = db_select('competitii', ['status' => ['deschisa', 'in_desfasurare', 'incheiata']], ['columns' => ['id']]);
foreach ($competitii as $c) {
    echo '  <url><loc>' . e($base . '/' . url('competitie', ['id' => $c['id']])) . '</loc></url>' . "\n";
}
echo '</urlset>';
exit;
