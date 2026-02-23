<?php
/**
 * Génération dynamique de robots.txt (optionnel).
 * Sitemap utilise APP_URL quand il est défini (.env ou getenv).
 * Pour l’activer : dans .htaccess, activer la règle qui redirige robots.txt vers ce script.
 */
require_once __DIR__ . '/load_env.php';

$app_url = trim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''));

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=86400');

echo "# ACAD Association - robots.txt\n";
echo "# Généré dynamiquement\n\n";

echo "User-agent: *\n";
echo "Allow: /\n\n";

echo "Disallow: /dashboard.php\n";
echo "Disallow: /logout.php\n";
echo "Disallow: /modules/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /api/\n";
echo "Disallow: /config.php\n";
echo "Disallow: /.env\n\n";

if ($app_url !== '') {
    $sitemap_url = rtrim($app_url, '/') . '/sitemap.php';
    echo "Sitemap: " . $sitemap_url . "\n";
}
