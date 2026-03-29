<?php
// sitemap.php - Dynamic XML Sitemap Generator
header('Content-Type: application/xml; charset=utf-8');

require_once 'config/database.php';

// Get all published movies
$stmt = $pdo->query("SELECT id, title, slug, updated_at FROM movies WHERE status = 'published' ORDER BY updated_at DESC");
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$stmt = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 'active'");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get series
$stmt = $pdo->query("SELECT id, title, updated_at FROM series WHERE status IN ('ongoing', 'completed')");
$series = $stmt->fetchAll(PDO::FETCH_ASSOC);

$baseUrl = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
        xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">
    
    <!-- Homepage -->
    <url>
        <loc><?php echo $baseUrl; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    
    <!-- Community Page -->
    <url>
        <loc><?php echo $baseUrl; ?>/community.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    
    <!-- Movie Pages -->
    <?php foreach ($movies as $movie): ?>
    <url>
        <loc><?php echo $baseUrl; ?>/watch/watch.php?id=<?php echo $movie['id']; ?></loc>
        <lastmod><?php echo date('Y-m-d', strtotime($movie['updated_at'] ?? 'now')); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <?php if (!empty($movie['poster'])): ?>
        <image:image>
            <image:loc><?php echo $baseUrl; ?>/<?php echo ltrim($movie['poster'], '/'); ?></image:loc>
            <image:title><?php echo htmlspecialchars($movie['title']); ?></image:title>
        </image:image>
        <?php endif; ?>
    </url>
    <?php endforeach; ?>
    
    <!-- Category Pages -->
    <?php foreach ($categories as $category): ?>
    <url>
        <loc><?php echo $baseUrl; ?>/category.php?slug=<?php echo $category['slug']; ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    <?php endforeach; ?>
    
    <!-- Series Pages -->
    <?php foreach ($series as $show): ?>
    <url>
        <loc><?php echo $baseUrl; ?>/series.php?id=<?php echo $show['id']; ?></loc>
        <lastmod><?php echo date('Y-m-d', strtotime($show['updated_at'] ?? 'now')); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <?php endforeach; ?>
    
</urlset>