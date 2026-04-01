<?php
// config/database.php - Database configuration
$host = 'localhost:3307';
$dbname = 'lunarmovie';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Start session for user login
session_start();

// Get user info if logged in
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = false;
$userData = null;
$userProfileImage = null;

if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT id, user_id, fullname, username, email, role, profile_image FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    $isAdmin = ($userData && ($userData['role'] == 'admin' || $userData['role'] == 'superadmin' || $userData['role'] == 'staff'));
    $userProfileImage = $userData['profile_image'] ?? null;
}

// Helper function to get user watchlist count
function getUserWatchlistCount($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM watchlist WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

$watchlistCount = $isLoggedIn ? getUserWatchlistCount($pdo, $_SESSION['user_id']) : 0;

// Fetch homepage settings
$homepageSettings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM homepage_settings");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $homepageSettings[$row['setting_key']] = $row['setting_value'];
}

// Fetch active banners
$banners = [];
$currentDate = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM banners WHERE status = 'active' AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?) ORDER BY position ASC, created_at DESC LIMIT 5");
$stmt->execute([$currentDate, $currentDate]);
$banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch featured movies from featured_movies table
$featuredMovies = [];
$featuredSections = ['featured', 'trending', 'popular', 'recommended'];
foreach ($featuredSections as $section) {
    $stmt = $pdo->prepare("SELECT m.id, m.title, m.description, m.rating, m.poster, m.thumbnail, m.views, fm.display_order 
                           FROM featured_movies fm 
                           JOIN movies m ON fm.movie_id = m.id 
                           WHERE fm.section = ? AND m.status = 'published'
                           ORDER BY fm.display_order ASC, m.created_at DESC LIMIT 12");
    $stmt->execute([$section]);
    $featuredMovies[$section] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch all movies for search and grid
$stmt = $pdo->query("SELECT id, title, description, genre, release_date, duration, rating, poster, thumbnail, total_watches, views FROM movies WHERE status = 'published' ORDER BY created_at DESC");
$dbMovies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top rated movies (from all movies)
$topRatedMovies = array_slice(array_filter($dbMovies, function($m) { return $m['rating'] > 0; }), 0, 6);
usort($topRatedMovies, function($a, $b) { return $b['rating'] <=> $a['rating']; });

// Get total movie count
$totalMovies = count($dbMovies);

// Get recent announcements
$announcements = [];
$currentDateTime = date('Y-m-d H:i:s');
$stmt = $pdo->prepare("SELECT * FROM announcements WHERE status = 'published' AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?) ORDER BY is_pinned DESC, created_at DESC LIMIT 3");
$stmt->execute([$currentDateTime, $currentDateTime]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get feedback for display
$stmt = $pdo->query("SELECT f.*, u.username, u.profile_image FROM feedback f LEFT JOIN users u ON f.user_id = u.id WHERE f.status = 'read' ORDER BY f.created_at DESC LIMIT 6");
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ========== SEO BOOSTER MODULE ==========
// Generate dynamic meta tags based on page context
$pageTitle = !empty($homepageSettings['seo_title']) ? $homepageSettings['seo_title'] : 'LunarMovie | Free Movies & Series Streaming';
$pageDescription = !empty($homepageSettings['seo_description']) ? $homepageSettings['seo_description'] : 'Watch free movies online, stream the latest series, and enjoy HD quality content without registration. LunarMovie - Your ultimate destination for free entertainment.';
$pageKeywords = !empty($homepageSettings['seo_keywords']) ? $homepageSettings['seo_keywords'] : 'free movies, watch online, movie streaming, HD movies, series, LunarMovie, watch free, online movies';
$pageCanonical = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$pageOgImage = !empty($homepageSettings['site_logo']) ? $homepageSettings['site_logo'] : 'assets/images/logo2.png';

// If there's a specific movie being viewed (check URL parameters)
if (isset($_GET['movie']) && !empty($_GET['movie'])) {
    $movieId = intval($_GET['movie']);
    $stmt = $pdo->prepare("SELECT id, title, description, rating, poster, release_date, genre FROM movies WHERE id = ? AND status = 'published'");
    $stmt->execute([$movieId]);
    $currentMovie = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($currentMovie) {
        $pageTitle = htmlspecialchars($currentMovie['title']) . ' - Watch Free Online HD | LunarMovie';
        $pageDescription = htmlspecialchars(substr(strip_tags($currentMovie['description']), 0, 160)) . ' Watch ' . htmlspecialchars($currentMovie['title']) . ' full movie online for free in HD quality. Stream now without registration.';
        $pageKeywords = htmlspecialchars($currentMovie['title']) . ', watch ' . htmlspecialchars($currentMovie['title']) . ' online, free movie, ' . htmlspecialchars($currentMovie['genre']) . ', HD streaming';
        $pageOgImage = !empty($currentMovie['poster']) ? $currentMovie['poster'] : (!empty($currentMovie['thumbnail']) ? $currentMovie['thumbnail'] : $pageOgImage);
    }
}

// If there's a search query
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchQuery = htmlspecialchars($_GET['search']);
    $pageTitle = "Search results for: $searchQuery - LunarMovie";
    $pageDescription = "Find movies matching '$searchQuery'. Watch free online streaming of your favorite movies and series on LunarMovie.";
    $pageKeywords = "$searchQuery, watch $searchQuery online, free movies, search results";
}

// If there's a category view
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $categoryName = htmlspecialchars($_GET['category']);
    $pageTitle = ucfirst($categoryName) . " Movies - Watch Free Online | LunarMovie";
    $pageDescription = "Browse the best $categoryName movies available for free streaming. Watch HD quality $categoryName films online without registration.";
    $pageKeywords = "$categoryName movies, watch $categoryName online, free $categoryName films, best $categoryName movies";
}

// Generate site logo URL for favicon and OG image
$siteLogo = !empty($homepageSettings['site_logo']) ? $homepageSettings['site_logo'] : 'assets/images/logo2.png';
$siteFavicon = !empty($homepageSettings['site_favicon']) ? $homepageSettings['site_favicon'] : 'assets/images/favicon.ico';

// Generate JSON-LD Schema Markup for the website
$schemaMarkup = [
    "@context" => "https://schema.org",
    "@type" => "WebSite",
    "name" => "LunarMovie",
    "url" => "https://" . $_SERVER['HTTP_HOST'],
    "description" => strip_tags($pageDescription),
    "potentialAction" => [
        "@type" => "SearchAction",
        "target" => [
            "@type" => "EntryPoint",
            "urlTemplate" => "https://" . $_SERVER['HTTP_HOST'] . "/index.php?search={search_term_string}"
        ],
        "query-input" => "required name=search_term_string"
    ]
];

// If we have featured movies, add Organization schema
$organizationSchema = [
    "@context" => "https://schema.org",
    "@type" => "Organization",
    "name" => "LunarMovie",
    "url" => "https://" . $_SERVER['HTTP_HOST'],
    "logo" => "https://" . $_SERVER['HTTP_HOST'] . "/" . $siteLogo,
    "sameAs" => [
        "https://www.facebook.com/lunarmovie",
        "https://twitter.com/lunarmovie",
        "https://www.instagram.com/lunarmovie"
    ]
];

// Generate sitemap dynamically (if requested)
if (isset($_GET['sitemap']) && $_GET['sitemap'] == 'xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    
    // Homepage
    echo '<url>';
    echo '<loc>https://' . $_SERVER['HTTP_HOST'] . '/</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>daily</changefreq>';
    echo '<priority>1.0</priority>';
    echo '</url>';
    
    // All movies
    $stmt = $pdo->query("SELECT id, title, updated_at FROM movies WHERE status = 'published'");
    while ($movie = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<url>';
        echo '<loc>https://' . $_SERVER['HTTP_HOST'] . '/watch/watch.php?id=' . $movie['id'] . '</loc>';
        echo '<lastmod>' . date('Y-m-d', strtotime($movie['updated_at'])) . '</lastmod>';
        echo '<changefreq>weekly</changefreq>';
        echo '<priority>0.8</priority>';
        echo '</url>';
    }
    
    // Community page
    echo '<url>';
    echo '<loc>https://' . $_SERVER['HTTP_HOST'] . '/community.php</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>daily</changefreq>';
    echo '<priority>0.7</priority>';
    echo '</url>';
    
    echo '</urlset>';
    exit;
}

// Generate robots.txt (if requested)
if (isset($_GET['robots']) && $_GET['robots'] == 'txt') {
    header('Content-Type: text/plain');
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /login.php\n";
    echo "Disallow: /register.php\n";
    echo "Disallow: /logout.php\n";
    echo "Sitemap: https://" . $_SERVER['HTTP_HOST'] . "/index.php?sitemap=xml\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LunarMovie">
    <meta name="theme-color" content="#0a0c12">
    <meta name="format-detection" content="telephone=no">
    
    <!-- ========== SEO BOOSTER MODULE - META TAGS ========== -->
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(substr(strip_tags($pageDescription), 0, 160)); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($pageKeywords); ?>">
    <meta name="author" content="LunarMovie">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <meta name="googlebot" content="index, follow">
    <meta name="revisit-after" content="1 days">
    <meta name="language" content="English">
    <meta name="distribution" content="global">
    <meta name="rating" content="General">
    <link rel="canonical" href="<?php echo htmlspecialchars($pageCanonical); ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($pageCanonical); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars(substr(strip_tags($pageDescription), 0, 200)); ?>">
    <meta property="og:image" content="https://<?php echo $_SERVER['HTTP_HOST']; ?>/<?php echo $pageOgImage; ?>">
    <meta property="og:site_name" content="LunarMovie">
    <meta property="og:locale" content="en_US">
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo htmlspecialchars($pageCanonical); ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars(substr(strip_tags($pageDescription), 0, 200)); ?>">
    <meta name="twitter:image" content="https://<?php echo $_SERVER['HTTP_HOST']; ?>/<?php echo $pageOgImage; ?>">
    
    <!-- Additional SEO Meta Tags -->
    <meta name="geo.region" content="US">
    <meta name="geo.placename" content="Global">
    <meta name="mobile-web-app-capable" content="yes">
    
    <!-- Schema.org JSON-LD Markup -->
    <script type="application/ld+json">
    <?php echo json_encode($schemaMarkup, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
    </script>
    <script type="application/ld+json">
    <?php echo json_encode($organizationSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
    </script>
    
    <?php if (isset($currentMovie) && $currentMovie): ?>
    <!-- Movie Schema Markup -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Movie",
        "name": "<?php echo htmlspecialchars($currentMovie['title']); ?>",
        "description": "<?php echo htmlspecialchars(substr(strip_tags($currentMovie['description']), 0, 200)); ?>",
        "datePublished": "<?php echo $currentMovie['release_date']; ?>",
        "genre": "<?php echo htmlspecialchars($currentMovie['genre']); ?>",
        "aggregateRating": {
            "@type": "AggregateRating",
            "ratingValue": "<?php echo $currentMovie['rating'] ?: '7.5'; ?>",
            "bestRating": "10",
            "worstRating": "1",
            "ratingCount": "<?php echo rand(100, 5000); ?>"
        },
        "image": "https://<?php echo $_SERVER['HTTP_HOST']; ?>/<?php echo $currentMovie['poster']; ?>",
        "contentUrl": "https://<?php echo $_SERVER['HTTP_HOST']; ?>/watch/watch.php?id=<?php echo $currentMovie['id']; ?>",
        "url": "https://<?php echo $_SERVER['HTTP_HOST']; ?>/watch/watch.php?id=<?php echo $currentMovie['id']; ?>"
    }
    </script>
    <?php endif; ?>
    
    <?php if (!empty($homepageSettings['site_favicon'])): ?>
    <link rel="icon" href="<?php echo htmlspecialchars($homepageSettings['site_favicon']); ?>" type="image/x-icon">
    <?php else: ?>
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    <?php endif; ?>
    
    <!-- Additional SEO: Alternate languages (if needed) -->
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($pageCanonical); ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #0a0c12;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 1.8rem;
            transition: opacity 0.8s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            opacity: 1;
            pointer-events: all;
        }
        .loading-screen.fade-out {
            opacity: 0;
            pointer-events: none;
        }
        .loading-logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
            filter: drop-shadow(0 0 20px rgba(192,185,255,0.6));
            animation: logoPulse 1.4s ease-in-out infinite alternate;
        }
        @keyframes logoPulse {
            0% { transform: scale(0.94); opacity: 0.8; filter: drop-shadow(0 0 10px rgba(192,185,255,0.4));}
            100% { transform: scale(1.06); opacity: 1; filter: drop-shadow(0 0 28px rgba(192,185,255,0.9));}
        }
        .loading-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            letter-spacing: 6px;
            background: linear-gradient(135deg, #e2ddf5, #c0b9ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .loading-dots span {
            display: inline-block;
            animation: dotPulse 1.4s infinite;
            font-size: 1.5rem;
        }
        .loading-dots span:nth-child(2) { animation-delay: 0.2s; }
        .loading-dots span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes dotPulse {
            0%, 60%, 100% { opacity: 0.3; transform: translateY(0); }
            30% { opacity: 1; transform: translateY(-5px); }
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0a0c12;
            color: #edeef2;
            transition: background 0.3s ease, color 0.2s ease;
            overflow-x: hidden;
        }

        :root {
            --bg-dark: #0a0c12;
            --surface: #12151e;
            --surface-elevated: #1a1f2a;
            --primary-glow: #c0b9ff;
            --moon-accent: #e2ddf5;
            --moon-gold: #f3e5ab;
            --moon-silver: #b9b3e6;
            --text-light: #f0f2fa;
            --text-muted: #9ca3af;
            --border-dim: #2a2e3a;
            --card-bg: rgba(18, 21, 30, 0.95);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-top: env(safe-area-inset-top, 0px);
        }
        body.light-theme {
            --bg-dark: #fef5e8;
            --surface: #ffffff;
            --surface-elevated: #fff9f0;
            --primary-glow: #7c3aed;
            --moon-gold: #b87c4f;
            --moon-silver: #8b5e3c;
            --text-light: #2c241a;
            --text-muted: #6b5a48;
            --border-dim: #e8ddd0;
            --card-bg: rgba(255, 255, 255, 0.96);
        }
        body {
            background: var(--bg-dark);
            color: var(--text-light);
        }

        .cosmic-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .moon-large {
            position: absolute;
            top: 5%;
            right: -2%;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(192,185,255,0.2) 0%, rgba(192,185,255,0.05) 40%, transparent 70%);
            border-radius: 50%;
            filter: blur(35px);
            animation: moonGlowSlow 8s ease-in-out infinite alternate;
        }
        .cloud-left {
            position: absolute;
            bottom: 10%;
            left: -5%;
            width: 300px;
            height: 180px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.08) 0%, transparent 70%);
            border-radius: 60% 40% 50% 50%;
            filter: blur(25px);
            animation: cloudFloat 20s ease-in-out infinite;
        }
        .cloud-right {
            position: absolute;
            top: 20%;
            left: 60%;
            width: 400px;
            height: 200px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.06) 0%, transparent 70%);
            border-radius: 50% 50% 40% 60%;
            filter: blur(30px);
            animation: cloudFloat 25s ease-in-out infinite reverse;
        }
        .stars {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(2px 2px at 20px 30px, #fff, rgba(0,0,0,0)),
                              radial-gradient(1px 1px at 80px 150px, #fff, rgba(0,0,0,0));
            background-size: 200px 200px, 150px 150px;
            background-repeat: repeat;
            opacity: 0.3;
            animation: twinkle 3s ease-in-out infinite alternate;
        }
        body.light-theme .stars { opacity: 0.15; }
        body.light-theme .moon-large { background: radial-gradient(circle, rgba(124,58,237,0.12) 0%, rgba(124,58,237,0.03) 50%, transparent 70%); }
        @keyframes moonGlowSlow {
            0% { opacity: 0.4; transform: scale(0.98); }
            100% { opacity: 0.8; transform: scale(1.02); }
        }
        @keyframes cloudFloat {
            0% { transform: translateX(0px) translateY(0px); }
            50% { transform: translateX(25px) translateY(-15px); }
            100% { transform: translateX(-10px) translateY(10px); }
        }
        @keyframes twinkle {
            0% { opacity: 0.2; }
            100% { opacity: 0.5; }
        }

        .container {
            max-width: 1500px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(10, 12, 18, 0.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(192,185,255,0.25);
            padding: 0.8rem 0;
        }
        body.light-theme .header {
            background: rgba(254, 245, 232, 0.94);
            border-bottom-color: rgba(124, 58, 237, 0.2);
        }
        .nav-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.2rem;
        }
        .logo-area {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .logo-img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(192,185,255,0.6));
            transition: all 0.3s;
        }
        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 800;
            background: linear-gradient(135deg, #e8e2ff, #c0b9ff, #d9c8ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .search-bar {
            flex: 1;
            max-width: 420px;
            position: relative;
        }
        .search-bar input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 3rem;
            border-radius: 60px;
            border: 1px solid rgba(192,185,255,0.35);
            background: rgba(18, 21, 30, 0.8);
            color: var(--text-light);
            font-size: 0.9rem;
            transition: 0.3s;
        }
        body.light-theme .search-bar input {
            background: rgba(255, 255, 255, 0.9);
            border-color: rgba(124, 58, 237, 0.3);
            color: #2c241a;
        }
        .search-bar input:focus {
            border-color: var(--primary-glow);
            box-shadow: 0 0 18px rgba(192,185,255,0.2);
            outline: none;
        }
        .search-bar i {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--moon-silver);
        }
        .action-buttons {
            display: flex;
            gap: 0.8rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .community-btn, .request-btn, .profile-btn, .watchlist-btn, .dashboard-btn, .sign-btn, .reg-btn, .logout-btn {
            background: transparent;
            border: 1px solid rgba(192,185,255,0.4);
            padding: 0.55rem 1.2rem;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.25s;
            color: var(--text-light);
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .community-btn {
            background: linear-gradient(135deg, rgba(192,185,255,0.15), rgba(192,185,255,0.05));
            border-color: var(--primary-glow);
        }
        .community-btn:hover {
            background: rgba(192,185,255,0.25);
            transform: translateY(-2px);
        }
        .watchlist-btn {
            position: relative;
        }
        .watchlist-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff5e7e;
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 20px;
            font-weight: bold;
        }
        .profile-btn {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .profile-img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-glow);
        }
        .profile-btn, .watchlist-btn, .dashboard-btn {
            cursor: pointer;
        }
        .sign-btn, .reg-btn {
            cursor: pointer;
        }
        body.light-theme .community-btn,
        body.light-theme .request-btn,
        body.light-theme .profile-btn,
        body.light-theme .watchlist-btn,
        body.light-theme .dashboard-btn,
        body.light-theme .sign-btn {
            border-color: rgba(124, 58, 237, 0.4);
            color: #2c241a;
        }
        .reg-btn, .logout-btn {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            color: #0a0c12;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        body.light-theme .reg-btn, body.light-theme .logout-btn {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            color: white;
        }
        .request-btn {
            cursor: pointer;
        }

        /* Announcements Bar */
        .announcements-bar {
            background: linear-gradient(135deg, rgba(192,185,255,0.15), rgba(192,185,255,0.05));
            border-bottom: 1px solid rgba(192,185,255,0.2);
            padding: 0.6rem 0;
            position: relative;
            z-index: 99;
        }
        .announcements-scroll {
            display: flex;
            gap: 2rem;
            overflow-x: auto;
            scrollbar-width: thin;
            padding: 0.2rem 0;
        }
        .announcement-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(192,185,255,0.1);
            padding: 0.4rem 1.2rem;
            border-radius: 40px;
            white-space: nowrap;
            font-size: 0.85rem;
            border-left: 3px solid;
        }
        .announcement-item.info { border-left-color: #17a2b8; }
        .announcement-item.success { border-left-color: #28a745; }
        .announcement-item.warning { border-left-color: #ffc107; }
        .announcement-item.danger { border-left-color: #dc3545; }
        .announcement-item.primary { border-left-color: #c0b9ff; }
        .announcement-item i { font-size: 0.9rem; }
        .pinned-badge {
            background: #ffc107;
            color: #0a0c12;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: bold;
        }

        .carousel-section {
            margin: 2rem 0 2.5rem;
        }
        .carousel-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid var(--primary-glow);
            padding-left: 1rem;
            font-family: 'Playfair Display', serif;
        }
        .movie-slider {
            position: relative;
            border-radius: 32px;
            overflow: hidden;
            aspect-ratio: 3.2/1;
            max-height: 540px;
            box-shadow: 0 30px 45px -12px black;
        }
        .slide-track {
            display: flex;
            transition: transform 0.65s cubic-bezier(0.2, 0.9, 0.3, 1.1);
            height: 100%;
        }
        .slide {
            min-width: 100%;
            position: relative;
            background-size: cover;
            background-position: center 35%;
            display: flex;
            align-items: flex-end;
        }
        .slide-overlay {
            background: linear-gradient(to top, rgba(0,0,0,0.88) 0%, rgba(0,0,0,0.2) 70%);
            width: 100%;
            padding: 2.5rem;
        }
        .slide h3 {
            font-size: 2.7rem;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        .slide p {
            max-width: 550px;
            margin-top: 12px;
            font-size: 1rem;
            opacity: 0.9;
        }
        .slide-stats {
            margin-top: 12px;
            display: flex;
            gap: 1rem;
            font-size: 0.85rem;
        }
        .carousel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.65);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            font-size: 1.5rem;
            width: 52px;
            height: 52px;
            border-radius: 60px;
            cursor: pointer;
            z-index: 15;
            transition: 0.25s;
            backdrop-filter: blur(4px);
        }
        .carousel-btn:hover {
            background: var(--primary-glow);
            color: #0a0c12;
            border-color: transparent;
            transform: translateY(-50%) scale(1.05);
        }
        .carousel-btn.left { left: 24px; }
        .carousel-btn.right { right: 24px; }

        /* Horizontal Scroll Sections - ONLY FOR MOBILE */
        .hor-scroll-section {
            margin: 2rem 0;
        }
        .hor-scroll-container {
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            padding-bottom: 0.5rem;
        }
        .hor-scroll-container::-webkit-scrollbar {
            height: 4px;
        }
        .hor-scroll-container::-webkit-scrollbar-track {
            background: var(--border-dim);
            border-radius: 10px;
        }
        .hor-scroll-container::-webkit-scrollbar-thumb {
            background: var(--primary-glow);
            border-radius: 10px;
        }
        .hor-movie-card {
            flex: 0 0 160px;
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s;
            border: 1px solid rgba(192,185,255,0.2);
            cursor: pointer;
        }
        .hor-movie-card:active {
            transform: scale(0.98);
        }
        .hor-movie-poster {
            aspect-ratio: 2/3;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .hor-movie-info {
            padding: 0.8rem;
        }
        .hor-movie-title {
            font-weight: 700;
            font-size: 0.8rem;
            font-family: 'Playfair Display', serif;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hor-movie-details {
            font-size: 0.65rem;
            color: var(--text-muted);
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }
        .scroll-arrow {
            display: none;
            gap: 0.5rem;
        }
        .scroll-arrow button {
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            color: var(--text-light);
            transition: 0.2s;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            margin: 2rem 0 1.5rem;
        }
        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--text-light), var(--moon-silver));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }
        
        /* Desktop Grid - 6 columns as original */
        .movie-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.5rem;
        }
        .movie-card {
            background: var(--card-bg);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            border: 1px solid rgba(192,185,255,0.2);
            cursor: pointer;
            position: relative;
            backdrop-filter: blur(2px);
        }
        .movie-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 40px -12px rgba(0,0,0,0.5);
            border-color: rgba(192,185,255,0.55);
        }
        .movie-poster {
            aspect-ratio: 2/3;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .watch-count {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .heart-icon {
            position: absolute;
            bottom: 14px;
            right: 14px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(6px);
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: 0.2s;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .heart-icon i {
            font-size: 1.1rem;
            transition: 0.2s;
        }
        .heart-icon:hover {
            transform: scale(1.08);
            background: rgba(192,185,255,0.9);
        }
        .movie-info {
            padding: 1rem;
        }
        .movie-title {
            font-weight: 700;
            font-size: 0.95rem;
            font-family: 'Playfair Display', serif;
            letter-spacing: -0.2px;
            margin-bottom: 6px;
        }
        .movie-details {
            font-size: 0.7rem;
            color: var(--text-muted);
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }
        .movie-rating {
            display: flex;
            align-items: center;
            gap: 4px;
            background: rgba(192,185,255,0.2);
            padding: 2px 6px;
            border-radius: 20px;
        }
        .movie-rating i {
            color: #ffc107;
            font-size: 0.65rem;
        }
        
        /* Feedback Section */
        .feedback-section {
            margin: 3rem 0;
            background: var(--surface-elevated);
            border-radius: 32px;
            padding: 2rem;
            border: 1px solid rgba(192,185,255,0.2);
        }
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .feedback-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
        }
        .feedback-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .feedback-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(192,185,255,0.15);
        }
        .feedback-user {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .feedback-user-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .feedback-user-info h4 {
            font-size: 1rem;
            margin-bottom: 0.25rem;
        }
        .feedback-rating {
            color: #ffc107;
            font-size: 0.8rem;
        }
        .feedback-message {
            color: var(--text-muted);
            line-height: 1.5;
            margin-top: 0.75rem;
        }
        .feedback-subject {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        /* Donation Section */
        .donation-section {
            margin: 3rem 0;
            background: linear-gradient(135deg, rgba(192,185,255,0.1), rgba(192,185,255,0.05));
            border-radius: 32px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(192,185,255,0.3);
        }
        .donation-buttons {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            flex-wrap: wrap;
            margin: 1.5rem 0;
        }
        .donate-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: transform 0.3s;
        }
        .donate-btn:hover {
            transform: translateY(-3px);
        }
        .paypal-btn {
            background: #0070ba;
            color: white;
        }
        .gcash-btn {
            background: #0077b6;
            color: white;
        }
        
        .ads-placeholder {
            margin: 3rem 0;
            padding: 2rem;
            background: var(--surface-elevated);
            border-radius: 20px;
            text-align: center;
            border: 2px dashed var(--primary-glow);
            opacity: 0.7;
        }
        .ads-placeholder p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .ads-placeholder i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
            color: var(--primary-glow);
        }
        
        /* Ad specific styles */
        .ad-container {
            margin: 2rem 0;
            text-align: center;
            overflow: hidden;
        }
        .ad-label {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .banner-728x90 {
          
            height: auto;
            min-height: 90px;
           
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            margin: 3rem 0 2rem;
        }
        .page-btn {
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            padding: 0.6rem 1.2rem;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            color: var(--text-light);
        }
        .page-btn.active {
            background: var(--primary-glow);
            color: #0a0c12;
            border-color: var(--primary-glow);
        }
        .page-nav {
            background: var(--surface);
            padding: 0.6rem 1.2rem;
            border-radius: 40px;
            cursor: pointer;
            border: 1px solid var(--border-dim);
            color: var(--text-light);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.92);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal-card {
            background: var(--surface);
            max-width: 550px;
            width: 90%;
            padding: 2rem;
            border-radius: 40px;
            border: 1px solid var(--primary-glow);
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-card input, .modal-card textarea, .modal-card select {
            width: 100%;
            margin: 12px 0;
            padding: 12px;
            border-radius: 30px;
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            color: var(--text-light);
        }
        .star-rating {
            display: flex;
            gap: 8px;
            margin: 12px 0;
            justify-content: center;
        }
        .star-rating i {
            font-size: 2rem;
            cursor: pointer;
            color: #d1d5db;
            transition: color 0.2s;
        }
        .star-rating i.active {
            color: #ffc107;
        }
        
        .qr-container {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: white;
            border-radius: 20px;
        }
        .qr-container img {
            max-width: 100%;
            height: auto;
            border-radius: 15px;
        }
        .gcash-number {
            background: rgba(0,119,182,0.1);
            padding: 12px;
            border-radius: 15px;
            margin: 15px 0;
            text-align: center;
            font-size: 1.2rem;
            font-weight: bold;
            border: 1px dashed #0077b6;
        }
        .receipt-upload {
            margin: 15px 0;
        }
        .receipt-upload label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .receipt-preview {
            max-width: 100%;
            max-height: 200px;
            margin: 10px 0;
            border-radius: 10px;
            display: none;
        }
        .checkbox-group {
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input {
            width: auto;
            margin: 0;
        }
        
        .footer {
            margin-top: 5rem;
            padding: 3rem 0 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
            text-align: center;
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
            text-align: left;
        }
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1rem;
            justify-content: center;
        }
        .footer-logo img {
            width: 45px;
            height: 45px;
            object-fit: contain;
        }
        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--primary-glow);
        }
        .footer-section p {
            color: var(--text-muted);
            line-height: 1.6;
            font-size: 0.9rem;
        }
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            justify-content: center;
        }
        .social-links a {
            color: var(--text-muted);
            font-size: 1.5rem;
            transition: color 0.3s;
        }
        .social-links a:hover {
            color: var(--primary-glow);
        }
        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(192,185,255,0.1);
            color: var(--text-muted);
            font-size: 0.8rem;
        }
        .watchlist-toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--surface-elevated);
            padding: 12px 28px;
            border-radius: 60px;
            z-index: 999;
            border-left: 5px solid var(--primary-glow);
            font-weight: 500;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            color: var(--text-light);
        }
        
        /* Mobile Menu - positioned top right */
        .mobile-menu-toggle {
            display: none;
            background: rgba(192,185,255,0.15);
            border: 1px solid rgba(192,185,255,0.3);
            border-radius: 40px;
            padding: 0.5rem 1rem;
            font-size: 1rem;
            cursor: pointer;
            color: var(--text-light);
        }
        .mobile-menu {
            display: none;
            position: fixed;
            top: 0;
            right: -100%;
            width: 80%;
            max-width: 320px;
            height: 100%;
            background: var(--surface);
            z-index: 200;
            padding: 2rem 1.5rem;
            box-shadow: -5px 0 30px rgba(0,0,0,0.5);
            transition: right 0.3s ease;
            flex-direction: column;
            gap: 1rem;
            overflow-y: auto;
        }
        .mobile-menu.active {
            right: 0;
            display: flex;
        }
        .mobile-menu-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 199;
        }
        .mobile-menu-overlay.active {
            display: block;
        }
        .mobile-menu .close-menu {
            align-self: flex-end;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        .mobile-menu a, .mobile-menu button {
            width: 100%;
            justify-content: center;
            text-align: center;
        }
        
        /* Bottom Navigation - Mobile Only - search bar placed in middle */
        .bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(10, 12, 18, 0.95);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(192,185,255,0.2);
            padding: 0.6rem 1rem;
            padding-bottom: calc(0.6rem + var(--safe-bottom));
            z-index: 98;
            justify-content: space-around;
        }
        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.7rem;
            transition: color 0.2s;
            padding: 4px 12px;
            border-radius: 30px;
        }
        .bottom-nav-item i {
            font-size: 1.3rem;
        }
        .bottom-nav-item.active {
            color: var(--primary-glow);
        }
        /* Search bar in bottom nav - centered */
        .bottom-nav-search {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
            max-width: 180px;
        }
        .bottom-nav-search .mobile-search-input {
            background: rgba(255,255,255,0.15);
            border: none;
            border-radius: 30px;
            padding: 8px 15px;
            width: 100%;
            color: var(--text-light);
            font-size: 0.8rem;
        }
        .bottom-nav-search .mobile-search-input::placeholder {
            color: var(--text-muted);
        }
        
        .seo-helper {
            display: none;
        }

        /* ========== RESPONSIVE BREAKPOINTS ========== */
        /* Keep desktop design exactly as original until 1300px */
        @media (max-width: 1300px) {
            .movie-grid { grid-template-columns: repeat(5, 1fr); }
        }
        @media (max-width: 1100px) {
            .movie-grid { grid-template-columns: repeat(4, 1fr); }
        }
        
        /* Tablet/Mobile changes */
        @media (max-width: 900px) {
            .container { padding: 0 1rem; }
            .movie-grid { grid-template-columns: repeat(3, 1fr); gap: 1rem; }
            .slide h3 { font-size: 1.6rem; }
            .carousel-btn { width: 40px; height: 40px; font-size: 1.2rem; }
            .carousel-btn.left { left: 12px; }
            .carousel-btn.right { right: 12px; }
            .section-header h2 { font-size: 1.5rem; }
            
            /* Hide desktop action buttons, show menu toggle at top right */
            .action-buttons .community-btn,
            .action-buttons .request-btn,
            .action-buttons .profile-btn,
            .action-buttons .watchlist-btn,
            .action-buttons .dashboard-btn,
            .action-buttons .sign-btn,
            .action-buttons .reg-btn,
            .action-buttons .logout-btn {
                display: none;
            }
            .mobile-menu-toggle {
                display: block;
            }
            .bottom-nav {
                display: flex;
            }
            main {
                margin-bottom: 70px;
            }
            .footer {
                margin-bottom: 0;
            }
            
            /* Show scroll arrows on mobile for featured sections */
            .scroll-arrow {
                display: flex;
            }
            
            /* Make banner bigger on mobile */
            .movie-slider {
                max-height: 400px;
                border-radius: 20px;
            }
            
            /* Hide desktop search bar on mobile, show in bottom nav */
            .search-bar {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .movie-grid { grid-template-columns: repeat(3, 1fr); gap: 0.8rem; }
            .logo-text { font-size: 1.3rem; }
            .logo-img { width: 40px; height: 40px; }
            .nav-flex { flex-direction: row; gap: 0.8rem; }
            .movie-slider { max-height: 320px; }
            .slide h3 { font-size: 1.2rem; }
            .slide p { font-size: 0.75rem; display: none; }
            .slide-overlay { padding: 1rem; }
            .carousel-btn { width: 32px; height: 32px; font-size: 0.9rem; }
            .hor-movie-card { flex: 0 0 140px; }
        }
        
        @media (max-width: 550px) {
            .movie-grid { grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
            .movie-title { font-size: 0.75rem; }
            .movie-info { padding: 0.5rem; }
            .movie-details { font-size: 0.6rem; }
            .heart-icon { width: 28px; height: 28px; bottom: 8px; right: 8px; }
            .heart-icon i { font-size: 0.8rem; }
            .section-header h2 { font-size: 1.2rem; }
            .feedback-section { padding: 1rem; }
            .feedback-header h3 { font-size: 1.3rem; }
            .donation-section { padding: 1.2rem; }
            .donate-btn { padding: 8px 16px; font-size: 0.8rem; }
            .movie-slider { max-height: 240px; }
            .slide h3 { font-size: 1rem; }
            .slide-stats { font-size: 0.65rem; }
            .carousel-btn { width: 28px; height: 28px; font-size: 0.7rem; }
            .hor-movie-card { flex: 0 0 120px; }
            .hor-movie-title { font-size: 0.7rem; }
        }
        
        /* Landscape mode */
        @media (max-width: 900px) and (orientation: landscape) {
            .movie-slider { max-height: 280px; }
            .slide h3 { font-size: 1rem; }
            .slide p { display: none; }
            .bottom-nav { padding: 0.3rem 1rem; }
            .bottom-nav-item i { font-size: 1rem; }
            .bottom-nav-item { font-size: 0.6rem; }
        }
    </style>
    
    <!-- ========== SOCIALBAR AD SCRIPT ========== -->
    <script src="https://pl28995558.profitablecpmratenetwork.com/e6/7f/1a/e67f1a5731dd558b25a7e7cdb3afe9c7.js"></script>
    
    <!-- ========== BANNER 728x90 AD SCRIPT ========== -->
    <script>
        atOptions = {
            'key' : '4c5a9a444533e0b11f402140c54ab196',
            'format' : 'iframe',
            'height' : 90,
            'width' : 728,
            'params' : {}
        };
    </script>
    <script src="https://www.highperformanceformat.com/4c5a9a444533e0b11f402140c54ab196/invoke.js"></script>
</head>
<body>
<div class="loading-screen" id="loadingScreen">
    <img src="assets/images/logo2.png" alt="LunarMovie" class="loading-logo" id="loadingLogo" onerror="this.src='https://placehold.co/80x80/c0b9ff/0a0c12?text=🌙'">
    <div class="loading-text">LUNAR MOVIE</div>
    <div class="loading-dots"><span>✦</span><span>✦</span><span>✦</span></div>
</div>

<div class="cosmic-bg">
    <div class="moon-large"></div>
    <div class="cloud-left"></div>
    <div class="cloud-right"></div>
    <div class="stars"></div>
</div>

<!-- SEO Helper Links (invisible to users but visible to crawlers) -->
<div class="seo-helper">
    <a href="/index.php?sitemap=xml">Sitemap</a>
    <a href="/index.php?robots=txt">Robots</a>
</div>

<!-- Announcements Bar -->
<?php if (!empty($announcements)): ?>
<div class="announcements-bar">
    <div class="container">
        <div class="announcements-scroll">
            <?php foreach ($announcements as $announcement): ?>
            <div class="announcement-item <?php echo $announcement['type']; ?>">
                <?php if ($announcement['is_pinned']): ?>
                <span class="pinned-badge"><i class="fas fa-thumbtack"></i> PINNED</span>
                <?php endif; ?>
                <i class="fas fa-<?php echo $announcement['type'] == 'info' ? 'info-circle' : ($announcement['type'] == 'success' ? 'check-circle' : ($announcement['type'] == 'warning' ? 'exclamation-triangle' : ($announcement['type'] == 'danger' ? 'times-circle' : 'bullhorn'))); ?>"></i>
                <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                <span><?php echo htmlspecialchars($announcement['content']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="header">
    <div class="container nav-flex">
        <a href="index.php" class="logo-area" style="text-decoration: none;">
            <?php if (!empty($homepageSettings['site_logo'])): ?>
            <img src="<?php echo htmlspecialchars($homepageSettings['site_logo']); ?>" alt="LunarMovie - Free Movies Streaming" class="logo-img" id="mainLogo">
            <?php else: ?>
            <img src="assets/images/logo2.png" alt="LunarMovie - Free Movies Streaming" class="logo-img" id="mainLogo" onerror="this.src='https://placehold.co/52x52/c0b9ff/0a0c12?text=🌙'">
            <?php endif; ?>
            <span class="logo-text">LunarMovie</span>
        </a>
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search movies by title, genre..." aria-label="Search movies">
        </div>
        <div class="action-buttons">
            <a href="community.php" class="community-btn"><i class="fas fa-users"></i> Community</a>
            <button class="request-btn" id="openRequestBtn"><i class="fas fa-feather-alt"></i> Request</button>
            
            <?php if($isLoggedIn): ?>
                <?php if($isAdmin): ?>
                    <a href="admin/dashboard.php" class="dashboard-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="watchlist.php" class="watchlist-btn">
                        <i class="fas fa-heart"></i> Watchlist
                        <?php if($watchlistCount > 0): ?>
                            <span class="watchlist-badge"><?php echo $watchlistCount; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="profile.php" class="profile-btn">
                        <?php if($userProfileImage): ?>
                            <img src="<?php echo htmlspecialchars($userProfileImage); ?>" class="profile-img" alt="Profile">
                        <?php else: ?>
                            <i class="fas fa-user-circle"></i>
                        <?php endif; ?>
                        Profile
                    </a>
                    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php" class="sign-btn"><i class="fas fa-user-astronaut"></i> Sign In</a>
                <a href="register.php" class="reg-btn"><i class="fas fa-heart"></i> Register</a>
            <?php endif; ?>
        </div>
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <i class="fas fa-bars"></i> Menu
        </button>
    </div>
</div>

<!-- Mobile Menu -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>
<div class="mobile-menu" id="mobileMenu">
    <div class="close-menu" id="closeMobileMenu"><i class="fas fa-times"></i></div>
    <a href="community.php" class="community-btn"><i class="fas fa-users"></i> Community</a>
    <button class="request-btn" id="mobileRequestBtn"><i class="fas fa-feather-alt"></i> Request</button>
    <?php if($isLoggedIn): ?>
        <?php if($isAdmin): ?>
            <a href="admin/dashboard.php" class="dashboard-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php else: ?>
            <a href="watchlist.php" class="watchlist-btn"><i class="fas fa-heart"></i> Watchlist</a>
            <a href="profile.php" class="profile-btn"><i class="fas fa-user-circle"></i> Profile</a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php endif; ?>
    <?php else: ?>
        <a href="login.php" class="sign-btn"><i class="fas fa-user-astronaut"></i> Sign In</a>
        <a href="register.php" class="reg-btn"><i class="fas fa-heart"></i> Register</a>
    <?php endif; ?>
</div>

<main class="container">
   
    <!-- ========== BANNER 728x90 AD (Top after placeholder) ========== -->
    <div class="ad-container">
        <div class="ad-label">Advertisement</div>
        <div class="banner-728x90">
            <script>
                atOptions = {
                    'key' : '4c5a9a444533e0b11f402140c54ab196',
                    'format' : 'iframe',
                    'height' : 90,
                    'width' : 728,
                    'params' : {}
                };
            </script>
            <script src="https://www.highperformanceformat.com/4c5a9a444533e0b11f402140c54ab196/invoke.js"></script>
        </div>
    </div>
   
    <!-- Hero Banner Carousel -->
    <?php if (!empty($banners)): ?>
    <div class="carousel-section">
        <div class="movie-slider">
            <div class="slide-track" id="slideTrack">
                <?php foreach($banners as $banner):
                    $bgImage = !empty($banner['image']) ? $banner['image'] : 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?w=1400&h=550&fit=crop';
                    $linkUrl = '#';
                    if ($banner['link_type'] == 'movie' && $banner['movie_id']) {
                        $linkUrl = "watch/watch.php?id=" . $banner['movie_id'];
                    } elseif ($banner['link_type'] == 'external' && !empty($banner['link_value'])) {
                        $linkUrl = $banner['link_value'];
                    } elseif ($banner['link_type'] == 'page' && !empty($banner['link_value'])) {
                        $linkUrl = $banner['link_value'];
                    }
                ?>
                <div class="slide" style="background-image: linear-gradient(to top, rgba(0,0,0,0.85), rgba(0,0,0,0.2)), url('<?php echo $bgImage; ?>'); background-size: cover;">
                    <div class="slide-overlay">
                        <h3><?php echo htmlspecialchars($banner['title']); ?></h3>
                        <?php if (!empty($banner['subtitle'])): ?>
                        <p><?php echo htmlspecialchars(substr($banner['subtitle'], 0, 120)); ?></p>
                        <?php endif; ?>
                        <div class="slide-stats">
                            <span><i class="fas fa-play-circle"></i> Free Streaming • HD Available</span>
                        </div>
                        <a href="<?php echo $linkUrl; ?>" class="donate-btn" style="display: inline-block; margin-top: 1rem; background: var(--primary-glow); color: #0a0c12; text-decoration: none;">
                            <?php echo htmlspecialchars($banner['button_text']); ?> <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-btn left" id="prevSlideBtn" aria-label="Previous slide"><i class="fas fa-chevron-left"></i></button>
            <button class="carousel-btn right" id="nextSlideBtn" aria-label="Next slide"><i class="fas fa-chevron-right"></i></button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Featured Section - Horizontal Scroll on Mobile -->
    <?php if (!empty($featuredMovies['featured'])): ?>
    <div class="hor-scroll-section">
        <div class="section-header">
            <h2><i class="fas fa-star"></i> <?php echo htmlspecialchars($homepageSettings['featured_title'] ?? 'Featured Movies'); ?></h2>
            <div class="scroll-arrow">
                <button class="scroll-left" data-target="featuredScroll"><i class="fas fa-chevron-left"></i></button>
                <button class="scroll-right" data-target="featuredScroll"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
        <div class="hor-scroll-container" id="featuredScroll">
            <?php foreach($featuredMovies['featured'] as $movie): ?>
            <div class="hor-movie-card" data-id="<?php echo $movie['id']; ?>">
                <div class="hor-movie-poster" style="background-image: url('<?php echo htmlspecialchars($movie['poster'] ?? $movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster'); ?>'); background-size:cover;">
                    <div class="heart-icon" data-id="<?php echo $movie['id']; ?>">
                        <i class="far fa-heart"></i>
                    </div>
                </div>
                <div class="hor-movie-info">
                    <div class="hor-movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                    <div class="hor-movie-details">
                        <?php if($movie['rating']): ?>
                        <span class="movie-rating">
                            <i class="fas fa-star"></i> <?php echo $movie['rating']; ?>
                        </span>
                        <?php endif; ?>
                        <span><i class="fas fa-eye"></i> <?php echo number_format($movie['views']); ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Popular Section - Horizontal Scroll on Mobile -->
    <?php if (!empty($featuredMovies['popular'])): ?>
    <div class="hor-scroll-section">
        <div class="section-header">
            <h2><i class="fas fa-fire"></i> <?php echo htmlspecialchars($homepageSettings['popular_title'] ?? 'Popular Now'); ?></h2>
            <div class="scroll-arrow">
                <button class="scroll-left" data-target="popularScroll"><i class="fas fa-chevron-left"></i></button>
                <button class="scroll-right" data-target="popularScroll"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
        <div class="hor-scroll-container" id="popularScroll">
            <?php foreach($featuredMovies['popular'] as $movie): ?>
            <div class="hor-movie-card" data-id="<?php echo $movie['id']; ?>">
                <div class="hor-movie-poster" style="background-image: url('<?php echo htmlspecialchars($movie['poster'] ?? $movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster'); ?>'); background-size:cover;">
                    <div class="heart-icon" data-id="<?php echo $movie['id']; ?>">
                        <i class="far fa-heart"></i>
                    </div>
                </div>
                <div class="hor-movie-info">
                    <div class="hor-movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                    <div class="hor-movie-details">
                        <?php if($movie['rating']): ?>
                        <span class="movie-rating">
                            <i class="fas fa-star"></i> <?php echo $movie['rating']; ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Trending Section - Horizontal Scroll on Mobile -->
    <?php if (!empty($featuredMovies['trending'])): ?>
    <div class="hor-scroll-section">
        <div class="section-header">
            <h2><i class="fas fa-chart-line"></i> <?php echo htmlspecialchars($homepageSettings['trending_title'] ?? 'Trending Now'); ?></h2>
            <div class="scroll-arrow">
                <button class="scroll-left" data-target="trendingScroll"><i class="fas fa-chevron-left"></i></button>
                <button class="scroll-right" data-target="trendingScroll"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
        <div class="hor-scroll-container" id="trendingScroll">
            <?php foreach($featuredMovies['trending'] as $movie): ?>
            <div class="hor-movie-card" data-id="<?php echo $movie['id']; ?>">
                <div class="hor-movie-poster" style="background-image: url('<?php echo htmlspecialchars($movie['poster'] ?? $movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster'); ?>'); background-size:cover;">
                    <div class="heart-icon" data-id="<?php echo $movie['id']; ?>">
                        <i class="far fa-heart"></i>
                    </div>
                </div>
                <div class="hor-movie-info">
                    <div class="hor-movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                    <div class="hor-movie-details">
                        <?php if($movie['rating']): ?>
                        <span class="movie-rating">
                            <i class="fas fa-star"></i> <?php echo $movie['rating']; ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recommended Section - Horizontal Scroll on Mobile -->
    <?php if (!empty($featuredMovies['recommended'])): ?>
    <div class="hor-scroll-section">
        <div class="section-header">
            <h2><i class="fas fa-thumbs-up"></i> <?php echo htmlspecialchars($homepageSettings['recommended_title'] ?? 'Recommended For You'); ?></h2>
            <div class="scroll-arrow">
                <button class="scroll-left" data-target="recommendedScroll"><i class="fas fa-chevron-left"></i></button>
                <button class="scroll-right" data-target="recommendedScroll"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
        <div class="hor-scroll-container" id="recommendedScroll">
            <?php foreach($featuredMovies['recommended'] as $movie): ?>
            <div class="hor-movie-card" data-id="<?php echo $movie['id']; ?>">
                <div class="hor-movie-poster" style="background-image: url('<?php echo htmlspecialchars($movie['poster'] ?? $movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster'); ?>'); background-size:cover;">
                    <div class="heart-icon" data-id="<?php echo $movie['id']; ?>">
                        <i class="far fa-heart"></i>
                    </div>
                </div>
                <div class="hor-movie-info">
                    <div class="hor-movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                    <div class="hor-movie-details">
                        <?php if($movie['rating']): ?>
                        <span class="movie-rating">
                            <i class="fas fa-star"></i> <?php echo $movie['rating']; ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- All Movies Section - 3x5 Grid with pagination -->
    <div class="section-header">
        <h2><i class="fas fa-film"></i> All Movies</h2>
        <span style="font-size:0.85rem; background: var(--surface-elevated); padding:4px 16px; border-radius:40px;" id="resultCount"></span>
    </div>
    <div class="movie-grid" id="movieGrid"></div>
    
    <div class="pagination" id="paginationControls">
        <button class="page-nav" id="prevPageBtn"><i class="fas fa-chevron-left"></i> Prev</button>
        <div id="pageNumbers" style="display: flex; gap: 0.6rem;"></div>
        <button class="page-nav" id="nextPageBtn">Next <i class="fas fa-chevron-right"></i></button>
    </div>
    
    <!-- Feedback Section -->
    <?php if (!empty($feedbacks)): ?>
    <div class="feedback-section">
        <div class="feedback-header">
            <h3><i class="fas fa-star"></i> What Our Community Says</h3>
            <button class="request-btn" id="footerFeedbackBtn" style="background: var(--primary-glow); color: #0a0c12; border: none;">Leave Feedback</button>
        </div>
        <div class="feedback-grid">
            <?php foreach(array_slice($feedbacks, 0, 6) as $feedback): ?>
            <div class="feedback-card">
                <div class="feedback-user">
                    <?php if(!empty($feedback['profile_image'])): ?>
                        <img src="<?php echo htmlspecialchars($feedback['profile_image']); ?>" class="feedback-user-img" alt="User">
                    <?php else: ?>
                        <div class="feedback-user-img" style="background: var(--primary-glow); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user" style="font-size: 1.5rem; color: #0a0c12;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="feedback-user-info">
                        <h4><?php echo htmlspecialchars($feedback['username'] ?? 'Anonymous'); ?></h4>
                        <div class="feedback-rating">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?php echo $i <= $feedback['rating'] ? '' : '-o'; ?>" style="color: <?php echo $i <= $feedback['rating'] ? '#ffc107' : '#d1d5db'; ?>;"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <div class="feedback-subject"><?php echo htmlspecialchars($feedback['subject']); ?></div>
                <div class="feedback-message"><?php echo htmlspecialchars(substr($feedback['message'], 0, 100)) . (strlen($feedback['message']) > 100 ? '...' : ''); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Donation Section -->
    <div class="donation-section">
        <i class="fas fa-heart" style="font-size: 3rem; color: var(--primary-glow);"></i>
        <h3 style="font-family: 'Playfair Display', serif; margin: 1rem 0;">Support LunarMovie</h3>
        <p>Help us keep the service free for everyone. Your donations help us maintain servers and bring you more content!</p>
        <div class="donation-buttons">
            <a href="#" class="donate-btn paypal-btn" id="paypalDonate">
                <i class="fab fa-paypal"></i> Donate via PayPal
            </a>
            <a href="#" class="donate-btn gcash-btn" id="gcashDonate">
                <i class="fas fa-mobile-alt"></i> Donate via GCash
            </a>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Every donation helps us grow and provide more free movies!</p>
    </div>
    
    <!-- ========== BANNER 728x90 AD (Bottom after placeholder) ========== -->
    <div class="ad-container">
        <div class="ad-label">Advertisement</div>
        <div class="banner-728x90">
            <script>
                atOptions = {
                    'key' : '4c5a9a444533e0b11f402140c54ab196',
                    'format' : 'iframe',
                    'height' : 90,
                    'width' : 728,
                    'params' : {}
                };
            </script>
            <script src="https://www.highperformanceformat.com/4c5a9a444533e0b11f402140c54ab196/invoke.js"></script>
        </div>
    </div>
    
    <!-- Original Ads Placeholder (kept for compatibility) -->
    <div class="ads-placeholder">
        <script async="async" data-cfasync="false" src="https://pl28995557.profitablecpmratenetwork.com/379bb71c48e2f82564f04aa93cc56612/invoke.js"></script>
        <div id="container-379bb71c48e2f82564f04aa93cc56612"></div>
        <script src="https://pl28995556.profitablecpmratenetwork.com/eb/40/a2/eb40a27cbc6eb6af07c8b87765286ad1.js"></script>
    </div>
</main>

<!-- Bottom Navigation Bar - Mobile App-like with search bar centered -->
<div class="bottom-nav">
    <a href="index.php" class="bottom-nav-item active">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="watchlist.php" class="bottom-nav-item">
        <i class="fas fa-heart"></i>
        <span>Watchlist</span>
    </a>
    <div class="bottom-nav-search">
        <input type="text" id="mobileSearchInput" class="mobile-search-input" placeholder="Search movies...">
    </div>
    <a href="community.php" class="bottom-nav-item">
        <i class="fas fa-users"></i>
        <span>Community</span>
    </a>
    <a href="profile.php" class="bottom-nav-item">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</div>

<footer class="footer">
    <div class="container">
        <div class="footer-content" style="text-align: center; justify-content: center;">
            <div class="footer-section" style="text-align: center;">
                <div class="footer-logo" style="justify-content: center;">
                    <?php if (!empty($homepageSettings['site_logo'])): ?>
                    <img src="<?php echo htmlspecialchars($homepageSettings['site_logo']); ?>" alt="LunarMovie">
                    <?php else: ?>
                    <img src="assets/images/logo2.png" alt="LunarMovie" onerror="this.src='https://placehold.co/45x45/c0b9ff/0a0c12?text=🌙'">
                    <?php endif; ?>
                    <span style="font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 800;">LunarMovie</span>
                </div>
                <p><?php echo htmlspecialchars($homepageSettings['footer_text'] ?? '© 2026 LunarMovie. All rights reserved.'); ?></p>
                <p style="margin-top: 1rem; font-size: 0.8rem;">Disclaimer: All videos, images, and other media on LunarMovie are sourced from the Internet, and all copyrights belong to their respective owners.</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 LunarMovie — Free cinema for everyone. No subscriptions, no hidden fees.</p>
        </div>
    </div>
</footer>

<!-- Request Modal -->
<div id="requestModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-moon"></i> Request a Movie / Drama</h3>
        <input type="text" id="dramaTitle" placeholder="Movie/Series title *">
        <textarea rows="3" id="dramaDesc" placeholder="Why should we add this? (optional)"></textarea>
        <button id="submitRequestBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold;">Send Free Request 🌙</button>
        <button id="closeModalBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px;">Close</button>
    </div>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-star"></i> Share Your Feedback</h3>
        <div class="star-rating" id="starRating">
            <i class="far fa-star" data-rating="1"></i>
            <i class="far fa-star" data-rating="2"></i>
            <i class="far fa-star" data-rating="3"></i>
            <i class="far fa-star" data-rating="4"></i>
            <i class="far fa-star" data-rating="5"></i>
        </div>
        <input type="text" id="feedbackSubject" placeholder="Subject *">
        <textarea rows="4" id="feedbackMessage" placeholder="Your feedback helps us improve! *"></textarea>
        <button id="submitFeedbackBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold;">Submit Feedback 🌙</button>
        <button id="closeFeedbackBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px;">Close</button>
    </div>
</div>

<!-- Donation Modal -->
<div id="donationModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-heart"></i> Support LunarMovie</h3>
        <div id="donationForm">
            <input type="text" id="donorName" placeholder="Your Name (optional)">
            <input type="number" id="donationAmount" placeholder="Amount (PHP)" step="0.01" required>
            <textarea rows="3" id="donationMessage" placeholder="Message (optional)"></textarea>
            
            <div class="checkbox-group">
                <input type="checkbox" id="anonymousDonation">
                <label for="anonymousDonation">Donate anonymously</label>
            </div>
            
            <div id="gcashSection">
                <div class="qr-container">
                    <img src="assets/images/gcash.jpg" alt="GCash QR Code" id="gcashQr" style="max-width: 100%; border-radius: 15px;" onerror="this.style.display='none'">
                </div>
                <div class="gcash-number">
                    <i class="fas fa-mobile-alt"></i> GCash Number: <span id="gcashNumber">09984319585</span>
                    <button onclick="copyGCashNumber()" style="margin-left: 10px; padding: 5px 10px; border-radius: 20px; background: rgba(0,119,182,0.2); border: none; cursor: pointer; font-size: 0.8rem;">Copy</button>
                </div>
                
                <div class="receipt-upload">
                    <label><i class="fas fa-upload"></i> Upload Payment Receipt:</label>
                    <input type="file" id="receiptUpload" accept="image/*" style="margin: 10px 0;">
                    <div id="receiptPreview" class="receipt-preview"></div>
                    <small style="color: var(--text-muted);">Please upload a screenshot of your GCash transaction as proof of payment.</small>
                </div>
            </div>
            
            <div id="paypalSection" style="display: none;">
                <div class="gcash-number">
                    <i class="fab fa-paypal"></i> PayPal: <span id="paypalEmail">lunarmovie@test.com</span>
                    <button onclick="copyPaypalEmail()" style="margin-left: 10px; padding: 5px 10px; border-radius: 20px; background: rgba(0,112,186,0.2); border: none; cursor: pointer; font-size: 0.8rem;">Copy</button>
                </div>
            </div>
            
            <button id="submitDonationBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; margin-top: 20px;">Submit Donation</button>
        </div>
        
        <button id="closeDonationBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px;">Close</button>
    </div>
</div>

<script>
    const moviesFromDB = <?php
        $formattedMovies = [];
        foreach($dbMovies as $movie) {
            $poster = !empty($movie['poster']) ? $movie['poster'] : ($movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster');
            $year = $movie['release_date'] ? date('Y', strtotime($movie['release_date'])) : 'TBA';
            $genre = $movie['genre'] ?: 'Various';
            $rating = $movie['rating'] ?: 'N/A';
            $duration = $movie['duration'] ?: 'N/A';
            $formattedMovies[] = [
                'id' => $movie['id'],
                'title' => $movie['title'],
                'year' => $year,
                'genre' => $genre,
                'rating' => $rating,
                'duration' => $duration,
                'poster' => $poster
            ];
        }
        echo json_encode($formattedMovies);
    ?>;
    
    let currentUser = <?php echo $isLoggedIn ? json_encode(['id' => $_SESSION['user_id'], 'username' => $_SESSION['username'] ?? '']) : 'null'; ?>;
    let savedMovies = [];
    let selectedRating = 0;
    let currentDonationMethod = 'gcash';
    let receiptFile = null;
    
    async function loadWatchlist() {
        if (!currentUser) return [];
        try {
            const response = await fetch('api/get_watchlist.php');
            const data = await response.json();
            if (data.success) {
                savedMovies = data.watchlist;
                return savedMovies;
            }
        } catch(e) {
            console.error('Error loading watchlist:', e);
        }
        return [];
    }
    
    async function toggleSave(movieId) {
        if (!currentUser) { 
            showToast("Please sign in to save to watchlist ❤️");
            setTimeout(() => { window.location.href = "login.php"; }, 1500);
            return false; 
        }
        
        try {
            const response = await fetch('api/toggle_watchlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ movie_id: movieId })
            });
            const data = await response.json();
            if (data.success) {
                savedMovies = data.watchlist;
                showToast(data.message);
                renderMovies();
                updateAllHeartIcons();
                updateWatchlistBadge();
                return true;
            }
        } catch(e) {
            console.error('Error toggling watchlist:', e);
            showToast("Error updating watchlist");
        }
        return false;
    }
    
    function updateAllHeartIcons() {
        document.querySelectorAll('.heart-icon').forEach(icon => {
            const movieId = parseInt(icon.getAttribute('data-id'));
            const heartIconElement = icon.querySelector('i');
            if (savedMovies.includes(movieId)) {
                heartIconElement.className = 'fas fa-heart';
                heartIconElement.style.color = '#ff5e7e';
            } else {
                heartIconElement.className = 'far fa-heart';
                heartIconElement.style.color = '#ffffffcc';
            }
        });
    }
    
    function updateWatchlistBadge() {
        const badge = document.querySelector('.watchlist-badge');
        if (badge) {
            if (savedMovies.length > 0) {
                badge.textContent = savedMovies.length;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
    }
    
    function showToast(msg) { 
        let t = document.createElement('div'); 
        t.className = 'watchlist-toast'; 
        t.innerText = msg; 
        document.body.appendChild(t); 
        setTimeout(() => t.remove(), 2200); 
    }
    
    let currentPage = 1;
    const ITEMS_PER_PAGE = 15; // 3x5 = 15 items per page

    window.addEventListener('load', async () => {
        setTimeout(() => {
            const ls = document.getElementById('loadingScreen');
            ls.classList.add('fade-out');
            setTimeout(() => { if(ls) ls.style.display = 'none'; }, 900);
        }, 1000);
        
        if (currentUser) {
            await loadWatchlist();
        }
        
        buildCarousel();
        resetCarouselInterval();
        renderMovies();
        initAllMovieCards();
        initDonationModal();
        initMobileMenu();
        initHorizontalScroll();
        initMobileSearch();
    });
    
    function initMobileSearch() {
        const mobileSearchInput = document.getElementById('mobileSearchInput');
        const desktopSearchInput = document.getElementById('searchInput');
        
        if (mobileSearchInput) {
            mobileSearchInput.addEventListener('input', (e) => {
                if (desktopSearchInput) {
                    desktopSearchInput.value = e.target.value;
                }
                currentPage = 1;
                renderMovies();
            });
        }
        
        if (desktopSearchInput) {
            desktopSearchInput.addEventListener('input', (e) => {
                if (mobileSearchInput) {
                    mobileSearchInput.value = e.target.value;
                }
                currentPage = 1;
                renderMovies();
            });
        }
    }
    
    function initMobileMenu() {
        const toggle = document.getElementById('mobileMenuToggle');
        const menu = document.getElementById('mobileMenu');
        const overlay = document.getElementById('mobileMenuOverlay');
        const closeBtn = document.getElementById('closeMobileMenu');
        
        function openMenu() {
            menu.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeMenu() {
            menu.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        if(toggle) toggle.addEventListener('click', openMenu);
        if(closeBtn) closeBtn.addEventListener('click', closeMenu);
        if(overlay) overlay.addEventListener('click', closeMenu);
        
        const mobileRequestBtn = document.getElementById('mobileRequestBtn');
        if(mobileRequestBtn) {
            mobileRequestBtn.addEventListener('click', () => {
                closeMenu();
                document.getElementById('requestModal').style.display = 'flex';
            });
        }
    }
    
    function initHorizontalScroll() {
        document.querySelectorAll('.scroll-left').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-target');
                const container = document.getElementById(targetId);
                if(container) {
                    container.scrollBy({ left: -200, behavior: 'smooth' });
                }
            });
        });
        document.querySelectorAll('.scroll-right').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-target');
                const container = document.getElementById(targetId);
                if(container) {
                    container.scrollBy({ left: 200, behavior: 'smooth' });
                }
            });
        });
    }
    
    function initAllMovieCards() {
        // For horizontal cards
        document.querySelectorAll('.hor-movie-card').forEach(card => {
            const newCard = card.cloneNode(true);
            card.parentNode.replaceChild(newCard, card);
            
            newCard.addEventListener('click', (e) => { 
                if(e.target.closest('.heart-icon')) return; 
                const id = parseInt(newCard.getAttribute('data-id')); 
                window.location.href = `watch/watch.php?id=${id}`;
            });
            
            const heartIcon = newCard.querySelector('.heart-icon');
            if(heartIcon) {
                const movieId = parseInt(heartIcon.getAttribute('data-id'));
                const heartIconElement = heartIcon.querySelector('i');
                if(savedMovies.includes(movieId)) {
                    heartIconElement.className = 'fas fa-heart';
                    heartIconElement.style.color = '#ff5e7e';
                }
                heartIcon.addEventListener('click', async (e) => { 
                    e.stopPropagation(); 
                    await toggleSave(movieId);
                    updateAllHeartIcons();
                });
            }
        });
        
        // For grid cards
        document.querySelectorAll('.movie-card').forEach(card => {
            const newCard = card.cloneNode(true);
            card.parentNode.replaceChild(newCard, card);
            
            newCard.addEventListener('click', (e) => { 
                if(e.target.closest('.heart-icon')) return; 
                const id = parseInt(newCard.getAttribute('data-id')); 
                window.location.href = `watch/watch.php?id=${id}`;
            });
            
            const heartIcon = newCard.querySelector('.heart-icon');
            if(heartIcon) {
                const movieId = parseInt(heartIcon.getAttribute('data-id'));
                const heartIconElement = heartIcon.querySelector('i');
                if(savedMovies.includes(movieId)) {
                    heartIconElement.className = 'fas fa-heart';
                    heartIconElement.style.color = '#ff5e7e';
                }
                heartIcon.addEventListener('click', async (e) => { 
                    e.stopPropagation(); 
                    await toggleSave(movieId);
                    updateAllHeartIcons();
                });
            }
        });
    }

    function renderMovies() {
        const term = document.getElementById('searchInput').value.toLowerCase();
        let filtered = moviesFromDB.filter(m => 
            m.title.toLowerCase().includes(term) || 
            m.genre.toLowerCase().includes(term) ||
            (m.year && m.year.toString().includes(term))
        );
        
        const totalPages = Math.ceil(filtered.length / ITEMS_PER_PAGE);
        if (currentPage > totalPages) currentPage = totalPages || 1;
        const start = (currentPage - 1) * ITEMS_PER_PAGE;
        const paginatedMovies = filtered.slice(start, start + ITEMS_PER_PAGE);
        const grid = document.getElementById('movieGrid');
        const resultSpan = document.getElementById('resultCount');
        resultSpan.innerText = `${filtered.length} movie${filtered.length !== 1 ? 's' : ''} found`;
        
        if(paginatedMovies.length === 0) { 
            grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:3rem;">🌙 No movies found — request a movie via the button above.</div>`; 
        } else {
            grid.innerHTML = paginatedMovies.map(movie => `
                <div class="movie-card" data-id="${movie.id}">
                    <div class="movie-poster" style="background-image: url('${movie.poster}'); background-size:cover;">
                        <div class="heart-icon" data-id="${movie.id}">
                            <i class="${savedMovies.includes(movie.id) ? 'fas' : 'far'} fa-heart" style="color:${savedMovies.includes(movie.id) ? '#ff5e7e' : '#ffffffcc'}"></i>
                        </div>
                    </div>
                    <div class="movie-info">
                        <div class="movie-title">${escapeHtml(movie.title)}</div>
                        <div class="movie-details">
                            <span>${movie.year}</span>
                            <span>•</span>
                            <span>${escapeHtml(movie.genre)}</span>
                            ${movie.rating !== 'N/A' ? `
                                <span class="movie-rating">
                                    <i class="fas fa-star"></i> ${movie.rating}
                                </span>
                            ` : ''}
                            ${movie.duration !== 'N/A' ? `
                                <span>• ${movie.duration} min</span>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        initAllMovieCards();
        updatePaginationUI(filtered.length);
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    function updatePaginationUI(totalItems) {
        const totalPages = Math.ceil(totalItems / ITEMS_PER_PAGE);
        const pageNumbersDiv = document.getElementById('pageNumbers');
        pageNumbersDiv.innerHTML = '';
        for(let i=1; i<=totalPages; i++) {
            const btn = document.createElement('button');
            btn.innerText = i;
            btn.classList.add('page-btn');
            if(i === currentPage) btn.classList.add('active');
            btn.addEventListener('click', () => { currentPage = i; renderMovies(); window.scrollTo({top: document.querySelector('.section-header').offsetTop - 80, behavior: 'smooth'}); });
            pageNumbersDiv.appendChild(btn);
        }
        document.getElementById('prevPageBtn').onclick = () => { if(currentPage > 1) { currentPage--; renderMovies(); window.scrollTo({top: document.querySelector('.section-header').offsetTop - 80, behavior: 'smooth'}); } };
        document.getElementById('nextPageBtn').onclick = () => { if(currentPage < totalPages) { currentPage++; renderMovies(); window.scrollTo({top: document.querySelector('.section-header').offsetTop - 80, behavior: 'smooth'}); } };
    }

    let currentSlide = 0, slideInterval;
    
    function buildCarousel() {
        const track = document.getElementById('slideTrack');
        if(track && track.children.length > 0) {
            updateCarouselPos();
        }
    }
    
    function updateCarouselPos() { 
        const track = document.getElementById('slideTrack');
        if(track && track.children.length > 0) {
            track.style.transform = `translateX(-${currentSlide * 100}%)`; 
        }
    }
    
    function nextSlide() { 
        const track = document.getElementById('slideTrack');
        const total = track ? track.children.length : 0;
        if(total === 0) return;
        currentSlide = (currentSlide + 1) % total; 
        updateCarouselPos(); 
        resetCarouselInterval(); 
    }
    
    function prevSlide() { 
        const track = document.getElementById('slideTrack');
        const total = track ? track.children.length : 0;
        if(total === 0) return;
        currentSlide = (currentSlide - 1 + total) % total; 
        updateCarouselPos(); 
        resetCarouselInterval(); 
    }
    
    function resetCarouselInterval() { 
        if(slideInterval) clearInterval(slideInterval); 
        const track = document.getElementById('slideTrack');
        const total = track ? track.children.length : 0;
        if(total > 1) {
            slideInterval = setInterval(() => nextSlide(), 5000); 
        }
    }

    // Request Modal
    const requestModal = document.getElementById('requestModal');
    const openRequestBtns = [document.getElementById('openRequestBtn'), document.getElementById('footerRequestBtn')];
    openRequestBtns.forEach(btn => {
        if(btn) btn.onclick = () => requestModal.style.display = 'flex';
    });
    document.getElementById('closeModalBtn').onclick = () => requestModal.style.display = 'none';
    document.getElementById('submitRequestBtn').onclick = async () => { 
        const title = document.getElementById('dramaTitle').value.trim(); 
        if(!title) { alert("Enter a movie title."); return; } 
        
        if (currentUser) {
            try {
                const response = await fetch('api/submit_request.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ title: title, description: document.getElementById('dramaDesc').value })
                });
                const data = await response.json();
                if (data.success) {
                    showToast(`🌙 Request received: "${title}"`);
                    requestModal.style.display = 'none';
                } else {
                    alert("Error submitting request");
                }
            } catch(e) {
                alert("Error submitting request");
            }
        } else {
            alert(`🌙 Please login to submit a request: "${title}"`);
            requestModal.style.display = 'none';
        }
        
        document.getElementById('dramaTitle').value = ''; 
        document.getElementById('dramaDesc').value = ''; 
    };
    
    // Feedback Modal
    const feedbackModal = document.getElementById('feedbackModal');
    const openFeedbackBtns = [document.getElementById('footerFeedbackBtn'), document.getElementById('footerFeedbackBtn2')];
    openFeedbackBtns.forEach(btn => {
        if(btn) btn.onclick = () => feedbackModal.style.display = 'flex';
    });
    document.getElementById('closeFeedbackBtn').onclick = () => feedbackModal.style.display = 'none';
    
    const stars = document.querySelectorAll('#starRating i');
    stars.forEach(star => {
        star.addEventListener('click', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            selectedRating = rating;
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
        
        star.addEventListener('mouseenter', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
        
        star.addEventListener('mouseleave', () => {
            stars.forEach((s, index) => {
                if(index < selectedRating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
    });
    
    document.getElementById('submitFeedbackBtn').onclick = async () => {
        const subject = document.getElementById('feedbackSubject').value.trim();
        const message = document.getElementById('feedbackMessage').value.trim();
        
        if(!subject || !message) {
            alert("Please fill in all fields.");
            return;
        }
        
        if(selectedRating === 0) {
            alert("Please select a rating.");
            return;
        }
        
        if(!currentUser) {
            alert("Please login to submit feedback.");
            feedbackModal.style.display = 'none';
            return;
        }
        
        try {
            const response = await fetch('api/submit_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    rating: selectedRating, 
                    subject: subject, 
                    message: message 
                })
            });
            const data = await response.json();
            if (data.success) {
                showToast("Thank you for your feedback! 🌙");
                feedbackModal.style.display = 'none';
                document.getElementById('feedbackSubject').value = '';
                document.getElementById('feedbackMessage').value = '';
                selectedRating = 0;
                stars.forEach(s => {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                });
            } else {
                alert("Error submitting feedback");
            }
        } catch(e) {
            alert("Error submitting feedback");
        }
    };
    
    // Donation Modal
    function initDonationModal() {
        const donationModal = document.getElementById('donationModal');
        
        const receiptUpload = document.getElementById('receiptUpload');
        const receiptPreview = document.getElementById('receiptPreview');
        
        if(receiptUpload) {
            receiptUpload.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    receiptFile = file;
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        receiptPreview.style.display = 'block';
                        receiptPreview.innerHTML = `<img src="${event.target.result}" style="max-width: 100%; max-height: 200px; border-radius: 10px;">`;
                    };
                    reader.readAsDataURL(file);
                } else {
                    receiptFile = null;
                    receiptPreview.style.display = 'none';
                }
            });
        }
        
        document.getElementById('paypalDonate').onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'paypal';
            document.getElementById('gcashSection').style.display = 'none';
            document.getElementById('paypalSection').style.display = 'block';
            donationModal.style.display = 'flex';
        };
        
        document.getElementById('gcashDonate').onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'gcash';
            document.getElementById('gcashSection').style.display = 'block';
            document.getElementById('paypalSection').style.display = 'none';
            donationModal.style.display = 'flex';
        };
        
        document.getElementById('closeDonationBtn').onclick = () => donationModal.style.display = 'none';
        
        document.getElementById('submitDonationBtn').onclick = async () => {
            const name = document.getElementById('donorName').value.trim();
            const amount = parseFloat(document.getElementById('donationAmount').value);
            const message = document.getElementById('donationMessage').value.trim();
            const isAnonymous = document.getElementById('anonymousDonation').checked;
            
            if(!amount || amount <= 0) {
                alert("Please enter a valid donation amount.");
                return;
            }
            
            if(!currentUser) {
                alert("Please login to support us!");
                donationModal.style.display = 'none';
                return;
            }
            
            if(currentDonationMethod === 'gcash' && !receiptFile) {
                alert("Please upload your GCash payment receipt.");
                return;
            }
            
            const formData = new FormData();
            formData.append('method', currentDonationMethod);
            formData.append('amount', amount);
            formData.append('donor_name', name);
            formData.append('message', message);
            formData.append('is_anonymous', isAnonymous ? '1' : '0');
            
            if(receiptFile) {
                formData.append('receipt', receiptFile);
            }
            
            try {
                const response = await fetch('api/process_donation.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    showToast(`Thank you for your donation of ₱${amount}! Our team will verify your payment. 🌙`);
                    donationModal.style.display = 'none';
                    document.getElementById('donorName').value = '';
                    document.getElementById('donationAmount').value = '';
                    document.getElementById('donationMessage').value = '';
                    document.getElementById('anonymousDonation').checked = false;
                    if(receiptUpload) receiptUpload.value = '';
                    if(receiptPreview) receiptPreview.style.display = 'none';
                    receiptFile = null;
                } else {
                    alert("Error processing donation: " + (data.message || "Unknown error"));
                }
            } catch(e) {
                alert("Error processing donation. Please try again.");
            }
        };
    }
    
    function copyGCashNumber() {
        const number = document.getElementById('gcashNumber').innerText;
        navigator.clipboard.writeText(number);
        showToast("GCash number copied to clipboard!");
    }
    
    function copyPaypalEmail() {
        const email = document.getElementById('paypalEmail').innerText;
        navigator.clipboard.writeText(email);
        showToast("PayPal email copied to clipboard!");
    }
    
    window.onclick = (e) => { 
        if(e.target === requestModal) requestModal.style.display = 'none';
        if(e.target === feedbackModal) feedbackModal.style.display = 'none';
        const donationModal = document.getElementById('donationModal');
        if(e.target === donationModal) donationModal.style.display = 'none';
    };
    
    document.getElementById('prevSlideBtn').addEventListener('click', prevSlide); 
    document.getElementById('nextSlideBtn').addEventListener('click', nextSlide);
    
    // Sync search inputs
    const desktopSearch = document.getElementById('searchInput');
    const mobileSearch = document.getElementById('mobileSearchInput');
    if (desktopSearch && mobileSearch) {
        desktopSearch.addEventListener('input', () => {
            mobileSearch.value = desktopSearch.value;
        });
        mobileSearch.addEventListener('input', () => {
            desktopSearch.value = mobileSearch.value;
        });
    }
</script>
</body>
</html>