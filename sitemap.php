<?php
/**
 * Sitemap XML pour ACAD
 * À appeler via sitemap.xml (rewrite) ou directement sitemap.php
 */
require_once __DIR__ . '/config.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = defined('APP_URL') ? rtrim(APP_URL, '/') : ('https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
?>
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc><?php echo htmlspecialchars($base . '/index.php'); ?></loc>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/contact.php'); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/login.php'); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/register.php'); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/premiers-pas.php'); ?></loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/conditions-utilisation.php'); ?></loc>
        <changefreq>yearly</changefreq>
        <priority>0.4</priority>
    </url>
    <url>
        <loc><?php echo htmlspecialchars($base . '/politique-confidentialite.php'); ?></loc>
        <changefreq>yearly</changefreq>
        <priority>0.4</priority>
    </url>
</urlset>
