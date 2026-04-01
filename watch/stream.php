<?php
// Database configuration
define('DB_HOST', 'localhost:3307');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lunarmovie');

// Create connection
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get movie ID from URL
$movie_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($movie_id <= 0) {
    header('Location: ../index.php');
    exit;
}

// Get database connection
$conn = getConnection();

// Fetch movie details
$stmt = $conn->prepare("SELECT * FROM movies WHERE id = ? AND status = 'published'");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$movie = $result->fetch_assoc();

if (!$movie) {
    header('Location: ../index.php');
    exit;
}

// Check if this is a series
$is_series = ($movie['is_series'] == 1);

// Fetch episodes for series
$episodes = [];
if ($is_series) {
    $stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ? ORDER BY id ASC");
    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $episodes[] = $row;
    }
}

// If not series, fetch qualities (videos) - but we'll treat them as episodes for consistency
if (!$is_series && empty($episodes)) {
    $stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ? ORDER BY FIELD(quality, '480p', '720p', '1080p', '4K')");
    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $episodes[] = $row;
    }
}

// Fetch subtitles
$stmt = $conn->prepare("SELECT * FROM subtitles WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$subtitles = [];
while ($row = $result->fetch_assoc()) {
    // Fix subtitle path
    $subtitle_path = $row['file_path'];
    if (!preg_match('/^(\.\.\/)?uploads\//', $subtitle_path)) {
        $subtitle_path = '../' . $subtitle_path;
    } elseif (strpos($subtitle_path, 'uploads/') === 0 && strpos($subtitle_path, '../') !== 0) {
        $subtitle_path = '../' . $subtitle_path;
    }
    $row['file_path'] = $subtitle_path;
    $subtitles[] = $row;
}

// Determine current episode (first one by default)
$current_episode = !empty($episodes) ? $episodes[0] : null;
$video_source_type = 'local';
$video_url = '';
$video_file_size = 0;

if ($current_episode) {
    if (!empty($current_episode['external_url'])) {
        $video_source_type = 'external';
        $video_url = $current_episode['external_url'];
    } else {
        $video_source_type = 'local';
        $video_url = '../' . $current_episode['file_path'];
        $video_file_size = $current_episode['file_size'] ?? 0;
    }
}

// Fetch reviews
$stmt = $conn->prepare("
    SELECT r.*, u.username, u.profile_image, u.fullname 
    FROM movie_reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.movie_id = ? AND r.status = 'approved' 
    ORDER BY r.created_at DESC LIMIT 5
");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

// Calculate average rating
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM movie_reviews WHERE movie_id = ? AND status = 'approved'");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$rating_stats = $result->fetch_assoc();
$avg_rating = round($rating_stats['avg_rating'] ?? 0, 1);
$total_reviews = $rating_stats['total_reviews'] ?? 0;

// Record view
$stmt = $conn->prepare("UPDATE movies SET views = views + 1 WHERE id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();

// Close connection
$conn->close();

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes === null || $bytes == 0) return 'N/A';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

// Get episode title
function getEpisodeTitle($episode) {
    if (!empty($episode['file_path']) && strpos($episode['file_path'], 'Episode') !== false) {
        return basename($episode['file_path']);
    }
    if (!empty($episode['quality'])) {
        return $episode['quality'] . ' Quality';
    }
    return 'Episode';
}

// Check if user is logged in for watchlist
$isLoggedIn = isset($_SESSION['user_id']);
$userData = null;
if ($isLoggedIn && isset($_SESSION['user_id'])) {
    $connTemp = getConnection();
    $stmt = $connTemp->prepare("SELECT id, username, profile_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    $connTemp->close();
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
    <title><?php echo $is_series ? 'Series' : 'Streaming'; ?>: <?php echo htmlspecialchars($movie['title']); ?> | LunarMovie</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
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
            --moon-silver: #b9b3e6;
            --text-light: #f0f2fa;
            --text-muted: #9ca3af;
            --border-dim: #2a2e3a;
            --card-bg: rgba(18, 21, 30, 0.95);
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-top: env(safe-area-inset-top, 0px);
        }
        body.light-theme {
            --bg-dark: #fef5e8;
            --surface: #ffffff;
            --surface-elevated: #fff9f0;
            --primary-glow: #7c3aed;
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
        @keyframes moonGlowSlow {
            0% { opacity: 0.4; transform: scale(0.98); }
            100% { opacity: 0.8; transform: scale(1.02); }
        }
        @keyframes twinkle {
            0% { opacity: 0.2; }
            100% { opacity: 0.5; }
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }

        /* Header - Desktop Design Preserved */
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(10, 12, 18, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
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
        .action-buttons {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }
        .theme-toggle, .back-btn, .home-btn, .watchlist-btn, .profile-btn {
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
        .profile-img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-glow);
        }

        /* Mobile Menu Toggle */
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

        /* Bottom Navigation - Mobile Only */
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

        /* Main Content Layout - Responsive */
        .stream-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 2rem;
            margin: 2rem 0;
        }

        /* Video Player Section */
        .video-section {
            background: var(--surface);
            border-radius: 32px;
            overflow: hidden;
            border: 1px solid rgba(192,185,255,0.2);
        }
        .video-title {
            padding: 1rem 1.5rem;
            background: var(--surface-elevated);
            border-bottom: 1px solid var(--border-dim);
        }
        .video-title h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            margin: 0;
        }
        .video-player-container {
            position: relative;
            background: #000;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
        }
        .video-js {
            width: 100%;
            height: auto;
            max-height: 70vh;
        }
        .video-js .vjs-tech {
            object-fit: contain !important;
        }
        .video-js .vjs-control-bar {
            background-color: rgba(0,0,0,0.8);
        }
        .video-js .vjs-big-play-button {
            background-color: var(--primary-glow);
            border-radius: 50%;
            width: 70px;
            height: 70px;
            line-height: 70px;
        }
        
        /* External Player Container */
        .external-player-container {
            width: 100%;
            min-height: 400px;
            background: #000;
            position: relative;
        }
        .external-player-container iframe {
            width: 100%;
            height: 500px;
            border: none;
        }
        .external-warning {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(0,0,0,0.7);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            z-index: 10;
            color: #ffaa00;
        }

        /* Download Panel */
        .video-controls-panel {
            padding: 1rem 1.5rem;
            background: var(--surface-elevated);
            border-top: 1px solid var(--border-dim);
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: space-between;
            align-items: center;
        }
        .download-btn {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #0a0c12;
            text-decoration: none;
        }
        .download-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }
        .external-note {
            font-size: 0.7rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .episode-badge {
            background: rgba(192,185,255,0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
        }

        /* Movie Info Section */
        .movie-info-stream {
            padding: 1.5rem;
            border-top: 1px solid var(--border-dim);
        }
        .movie-meta-stream {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        .rating-stars {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #fbbf24;
        }
        .movie-description-stream {
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        .genre-tag-stream {
            display: inline-block;
            background: rgba(192,185,255,0.15);
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .action-icons {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-dim);
        }
        .action-icon {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 1rem;
            background: var(--surface-elevated);
            border-radius: 40px;
            cursor: pointer;
            transition: 0.2s;
            font-size: 0.85rem;
        }
        .action-icon:active {
            transform: scale(0.97);
        }
        .action-icon.watchlist-active {
            background: #ff5e7e;
            color: white;
        }
        .report-box {
            background: rgba(239,68,68,0.1);
            border-left: 3px solid var(--error);
            padding: 0.8rem;
            margin-top: 1rem;
            border-radius: 12px;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .report-box a {
            color: var(--error);
            text-decoration: none;
        }

        /* Episodes Section */
        .episodes-section {
            background: var(--surface);
            border-radius: 32px;
            border: 1px solid rgba(192,185,255,0.2);
            overflow: hidden;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .episodes-header {
            padding: 1rem 1.5rem;
            background: var(--surface-elevated);
            border-bottom: 1px solid var(--border-dim);
        }
        .episodes-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
        }
        .episodes-list {
            max-height: 600px;
            overflow-y: auto;
        }
        .episode-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid var(--border-dim);
            cursor: pointer;
            transition: 0.2s;
        }
        .episode-item:active {
            background: var(--surface-elevated);
        }
        .episode-item.active {
            background: rgba(192,185,255,0.1);
            border-left: 3px solid var(--primary-glow);
        }
        .episode-thumb {
            width: 60px;
            height: 60px;
            background-size: cover;
            background-position: center;
            border-radius: 12px;
            background-color: var(--surface-elevated);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .episode-info {
            flex: 1;
        }
        .episode-info h4 {
            font-size: 0.9rem;
            margin-bottom: 0.2rem;
        }
        .episode-info p {
            font-size: 0.7rem;
            color: var(--text-muted);
        }
        .episode-number {
            background: var(--primary-glow);
            color: #0a0c12;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-content {
            background: var(--surface);
            border-radius: 32px;
            max-width: 500px;
            width: 100%;
            padding: 1.5rem;
            border: 1px solid var(--primary-glow);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        .modal-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
        }

        /* Ad Section */
        .ads-section {
            margin: 2rem 0;
            background: var(--surface);
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.3);
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .ads-header {
            padding: 0.8rem 1.5rem;
            background: rgba(192,185,255,0.08);
            border-bottom: 1px solid var(--border-dim);
            text-align: center;
        }
        .ads-header span {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
            color: var(--primary-glow);
        }
        .ads-container {
            padding: 1.5rem;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 150px;
        }
        .ads-placeholder {
            width: 100%;
            text-align: center;
        }

        .footer {
            margin-top: 3rem;
            padding: 2.5rem 0 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
            text-align: center;
        }
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .footer-links a {
            color: var(--text-muted);
            text-decoration: none;
        }

        .toast-message {
            position: fixed;
            bottom: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--surface-elevated);
            backdrop-filter: blur(12px);
            padding: 12px 28px;
            border-radius: 60px;
            z-index: 1000;
            border-left: 5px solid var(--primary-glow);
            font-weight: 500;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            color: var(--text-light);
            animation: slideUp 0.3s ease;
            font-size: 0.85rem;
            white-space: nowrap;
            max-width: 90%;
            white-space: normal;
            text-align: center;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        /* Responsive Breakpoints */
        @media (max-width: 1000px) {
            .stream-layout {
                grid-template-columns: 1fr;
            }
            .episodes-section {
                position: static;
                margin-top: 1.5rem;
            }
            .container {
                padding: 0 1rem;
            }
        }
        
        @media (max-width: 900px) {
            .action-buttons .theme-toggle,
            .action-buttons .back-btn,
            .action-buttons .home-btn,
            .action-buttons .watchlist-btn,
            .action-buttons .profile-btn {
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
            .video-title h2 {
                font-size: 1rem;
            }
            .episode-item {
                padding: 0.8rem;
            }
            .episode-thumb {
                width: 45px;
                height: 45px;
                font-size: 1rem;
            }
            .episode-info h4 {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 768px) {
            .logo-text {
                font-size: 1.3rem;
            }
            .logo-img {
                width: 38px;
                height: 38px;
            }
            .video-player-container {
                min-height: 250px;
            }
            .external-player-container iframe {
                height: 300px;
            }
            .video-controls-panel {
                flex-direction: column;
                align-items: stretch;
            }
            .download-btn {
                justify-content: center;
            }
            .movie-meta-stream {
                gap: 0.5rem;
                font-size: 0.7rem;
            }
            .action-icons {
                flex-wrap: wrap;
            }
            .action-icon {
                flex: 1;
                justify-content: center;
            }
            .report-box {
                font-size: 0.7rem;
            }
        }
        
        @media (max-width: 550px) {
            .container {
                padding: 0 0.8rem;
            }
            .video-title {
                padding: 0.8rem 1rem;
            }
            .video-title h2 {
                font-size: 0.9rem;
            }
            .episode-item {
                gap: 0.8rem;
            }
            .episode-thumb {
                width: 40px;
                height: 40px;
            }
            .episode-info h4 {
                font-size: 0.75rem;
            }
            .episode-info p {
                font-size: 0.6rem;
            }
            .modal-content {
                padding: 1rem;
            }
        }
        
        /* Landscape mode */
        @media (max-width: 900px) and (orientation: landscape) {
            .video-player-container {
                min-height: 45vh;
            }
            .external-player-container iframe {
                height: 45vh;
            }
            .bottom-nav {
                padding: 0.3rem 1rem;
            }
            .bottom-nav-item i {
                font-size: 1rem;
            }
            .bottom-nav-item {
                font-size: 0.6rem;
            }
        }
    </style>
</head>
<body>
<div class="cosmic-bg">
    <div class="moon-large"></div>
    <div class="stars"></div>
</div>

<div class="header">
    <div class="container nav-flex">
        <a href="../index.php" class="logo-area" style="text-decoration: none;">
            <img src="../assets/images/logo2.png" alt="LunarMovie" class="logo-img" onerror="this.src='https://placehold.co/52x52/c0b9ff/0a0c12?text=🌙'">
            <span class="logo-text">LunarMovie</span>
        </a>
        <div class="action-buttons">
            <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i> Moonlight</button>
            <a href="../watchlist.php" class="watchlist-btn">
                <i class="fas fa-heart"></i> Watchlist
                <span class="watchlist-badge" id="watchlistBadge">0</span>
            </a>
            <?php if($isLoggedIn && $userData): ?>
                <a href="../profile.php" class="profile-btn">
                    <?php if(!empty($userData['profile_image'])): ?>
                        <img src="<?php echo htmlspecialchars($userData['profile_image']); ?>" class="profile-img" alt="Profile">
                    <?php else: ?>
                        <i class="fas fa-user-circle"></i>
                    <?php endif; ?>
                    Profile
                </a>
            <?php endif; ?>
            <a href="../index.php" class="home-btn"><i class="fas fa-home"></i> Home</a>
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
    <button class="theme-toggle" id="mobileThemeToggle"><i class="fas fa-moon"></i> Moonlight</button>
    <a href="../watchlist.php" class="watchlist-btn"><i class="fas fa-heart"></i> Watchlist</a>
    <?php if($isLoggedIn && $userData): ?>
        <a href="../profile.php" class="profile-btn"><i class="fas fa-user-circle"></i> Profile</a>
    <?php else: ?>
        <a href="../login.php" class="sign-btn"><i class="fas fa-sign-in-alt"></i> Sign In</a>
    <?php endif; ?>
    <a href="../index.php" class="home-btn"><i class="fas fa-home"></i> Home</a>
</div>

<!-- Bottom Navigation - Mobile App-like -->
<div class="bottom-nav">
    <a href="../index.php" class="bottom-nav-item">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="../watchlist.php" class="bottom-nav-item">
        <i class="fas fa-heart"></i>
        <span>Watchlist</span>
    </a>
    <a href="../community.php" class="bottom-nav-item">
        <i class="fas fa-users"></i>
        <span>Community</span>
    </a>
    <a href="../profile.php" class="bottom-nav-item">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</div>

<main class="container">
    <div class="stream-layout">
        <!-- Left Column: Video Player -->
        <div>
            <div class="video-section">
                <div class="video-title">
                    <h2>
                        <i class="fas fa-<?php echo $is_series ? 'tv' : 'play-circle'; ?>"></i> 
                        <?php echo $is_series ? 'Now Playing' : 'Now Playing'; ?>: <?php echo htmlspecialchars($movie['title']); ?>
                        <?php if($is_series && $current_episode): ?>
                            <span class="episode-badge" style="margin-left: 10px;">
                                <i class="fas fa-film"></i> 
                                <?php echo getEpisodeTitle($current_episode); ?>
                            </span>
                        <?php endif; ?>
                    </h2>
                </div>
                <div class="video-player-container" id="videoPlayerContainer">
                    <?php if ($video_source_type === 'external' && !empty($video_url)): ?>
                        <div class="external-player-container">
                            <div class="external-warning">
                                <i class="fas fa-external-link-alt"></i> External Source
                            </div>
                            <iframe 
                                id="externalIframe"
                                src="<?php echo htmlspecialchars($video_url); ?>" 
                                frameborder="0" 
                                allowfullscreen>
                            </iframe>
                        </div>
                    <?php else: ?>
                        <video id="my-video" class="video-js vjs-big-play-centered" controls preload="auto" data-setup='{}'>
                            <?php if($video_url): ?>
                            <source src="<?php echo htmlspecialchars($video_url); ?>" type="video/mp4">
                            <?php endif; ?>
                            <?php foreach($subtitles as $sub): ?>
                            <track kind="subtitles" label="<?php echo htmlspecialchars($sub['language']); ?>" srclang="en" src="<?php echo htmlspecialchars($sub['file_path']); ?>">
                            <?php endforeach; ?>
                            <p class="vjs-no-js">To view this video please enable JavaScript.</p>
                        </video>
                    <?php endif; ?>
                </div>
                
                <!-- Download Panel -->
                <div class="video-controls-panel">
                    <div>
                        <?php if ($video_source_type === 'local' && !empty($video_url)): ?>
                            <a href="<?php echo htmlspecialchars($video_url); ?>" download class="download-btn" id="downloadLink">
                                <i class="fas fa-download"></i> Download This Episode
                                <?php if($video_file_size): ?>
                                    (<?php echo formatFileSize($video_file_size); ?>)
                                <?php endif; ?>
                            </a>
                        <?php else: ?>
                            <button class="download-btn disabled" onclick="showToast('Download not available for external sources')">
                                <i class="fas fa-download"></i> Download Unavailable
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="external-note">
                        <i class="fas fa-info-circle"></i> 
                        <?php echo $is_series ? 'Select episodes from the list to watch.' : 'Select different qualities from the list.'; ?>
                    </div>
                </div>
                
                <!-- Movie Info under video -->
                <div class="movie-info-stream">
                    <div class="movie-meta-stream">
                        <span><i class="fas fa-calendar-alt"></i> <?php echo $movie['release_date'] ? date('F j, Y', strtotime($movie['release_date'])) : 'TBA'; ?></span>
                        <span><i class="fas fa-clock"></i> <?php echo $movie['duration'] ? $movie['duration'] . ' min' : 'N/A'; ?></span>
                        <span class="rating-stars">
                            <i class="fas fa-star"></i>
                            <?php echo $avg_rating; ?> / 5 (<?php echo $total_reviews; ?> reviews)
                        </span>
                        <span><i class="fas fa-eye"></i> <?php echo number_format($movie['views']); ?> views</span>
                        <?php if($is_series): ?>
                        <span><i class="fas fa-list"></i> <?php echo count($episodes); ?> Episodes</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php 
                        $genres = explode(',', $movie['genre']);
                        foreach($genres as $genre): 
                            $genre = trim($genre);
                            if($genre):
                        ?>
                        <span class="genre-tag-stream"><?php echo htmlspecialchars($genre); ?></span>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    <div class="movie-description-stream">
                        <p><?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>
                    </div>
                    <div class="action-icons">
                        <div class="action-icon" id="watchlistIcon" data-movie-id="<?php echo $movie_id; ?>">
                            <i class="far fa-heart"></i> Add to Watchlist
                        </div>
                        <div class="action-icon" id="shareBtn">
                            <i class="fas fa-share-alt"></i> Share
                        </div>
                    </div>
                    <div class="report-box">
                        <i class="fas fa-flag"></i> Find any content infringes on your rights? 
                        <a href="mailto:copyright@lunarmovie.com?subject=Copyright Infringement Report&body=Movie: <?php echo urlencode($movie['title']); ?>%0AID: <?php echo $movie_id; ?>%0AURL: <?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>">
                            Please contact us
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Episodes/Qualities -->
        <div class="episodes-section">
            <div class="episodes-header">
                <h3>
                    <i class="fas fa-<?php echo $is_series ? 'list-ul' : 'tachometer-alt'; ?>"></i> 
                    <?php echo $is_series ? 'Episodes' : 'Available Qualities'; ?>
                </h3>
            </div>
            <div class="episodes-list">
                <?php if(!empty($episodes)): ?>
                    <?php foreach($episodes as $index => $episode): ?>
                    <div class="episode-item <?php echo $index === 0 ? 'active' : ''; ?>" 
                         data-episode-index="<?php echo $index; ?>"
                         data-filepath="<?php echo htmlspecialchars($episode['file_path']); ?>"
                         data-externalurl="<?php echo htmlspecialchars($episode['external_url']); ?>"
                         data-filesize="<?php echo $episode['file_size']; ?>"
                         data-quality="<?php echo isset($episode['quality']) ? htmlspecialchars($episode['quality']) : ''; ?>">
                        <div class="episode-thumb">
                            <?php if($is_series): ?>
                                <i class="fas fa-play-circle"></i>
                            <?php else: ?>
                                <i class="fas fa-video"></i>
                            <?php endif; ?>
                        </div>
                        <div class="episode-info">
                            <h4>
                                <?php if($is_series): ?>
                                    Episode <?php echo $index + 1; ?>: 
                                <?php endif; ?>
                                <?php echo htmlspecialchars(getEpisodeTitle($episode)); ?>
                            </h4>
                            <p>
                                <?php if(!empty($episode['external_url'])): ?>
                                    <i class="fas fa-external-link-alt"></i> External Source
                                <?php else: ?>
                                    <i class="fas fa-database"></i> Local • <?php echo formatFileSize($episode['file_size']); ?>
                                <?php endif; ?>
                                <?php if(isset($episode['quality']) && $episode['quality']): ?>
                                    <br><i class="fas fa-tachometer-alt"></i> <?php echo htmlspecialchars($episode['quality']); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-episodes" style="text-align: center; padding: 2rem;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 0.5rem; display: block;"></i>
                        <p>No <?php echo $is_series ? 'episodes' : 'video sources'; ?> available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ADS SECTION -->
    <div class="ads-section">
        <div class="ads-header">
            <span><i class="fas fa-ad"></i> SPONSORED CONTENT</span>
        </div>
        <div class="ads-container">
            <div class="ads-placeholder">
                <script async="async" data-cfasync="false" src="https://pl28995557.profitablecpmratenetwork.com/379bb71c48e2f82564f04aa93cc56612/invoke.js"></script>
                <div id="container-379bb71c48e2f82564f04aa93cc56612"></div>
            </div>
        </div>
    </div>
</main>

<!-- Share Modal -->
<div id="shareModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-share-alt"></i> Share This <?php echo $is_series ? 'Series' : 'Movie'; ?></h3>
            <button onclick="closeShareModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-light);">&times;</button>
        </div>
        <div style="display: flex; gap: 0.5rem; margin: 1rem 0;">
            <input type="text" id="shareUrl" value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/watch/watch.php?id=' . $movie_id; ?>" readonly style="flex:1; padding: 0.7rem; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
            <button onclick="copyShareLink()" style="padding: 0.7rem 1.5rem; background: var(--primary-glow); border: none; border-radius: 30px; cursor: pointer;">Copy</button>
        </div>
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <div onclick="shareOnFacebook()" style="width: 50px; height: 50px; border-radius: 50%; background: var(--surface-elevated); display: flex; align-items: center; justify-content: center; cursor: pointer;"><i class="fab fa-facebook-f"></i></div>
            <div onclick="shareOnTwitter()" style="width: 50px; height: 50px; border-radius: 50%; background: var(--surface-elevated); display: flex; align-items: center; justify-content: center; cursor: pointer;"><i class="fab fa-twitter"></i></div>
            <div onclick="shareOnWhatsApp()" style="width: 50px; height: 50px; border-radius: 50%; background: var(--surface-elevated); display: flex; align-items: center; justify-content: center; cursor: pointer;"><i class="fab fa-whatsapp"></i></div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="footer-links">
            <a href="../index.php">Home</a>
            <a href="../terms.php">Terms of Service</a>
            <a href="../privacy.php">Privacy Policy</a>
        </div>
        <p>© 2026 LunarMovie — Free cinema for everyone. No subscriptions, no hidden fees.</p>
    </div>
</footer>

<!-- Popunder Script -->
<script src="https://pl28995556.profitablecpmratenetwork.com/eb/40/a2/eb40a27cbc6eb6af07c8b87765286ad1.js"></script>

<script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
<script>
    // Mobile Menu Functionality
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
    const closeMobileMenu = document.getElementById('closeMobileMenu');
    
    function openMobileMenu() {
        mobileMenu.classList.add('active');
        mobileMenuOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeMobileMenuFunc() {
        mobileMenu.classList.remove('active');
        mobileMenuOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', openMobileMenu);
    }
    if (closeMobileMenu) {
        closeMobileMenu.addEventListener('click', closeMobileMenuFunc);
    }
    if (mobileMenuOverlay) {
        mobileMenuOverlay.addEventListener('click', closeMobileMenuFunc);
    }
    
    // Video player reference
    let player = null;
    const episodesData = <?php echo json_encode($episodes); ?>;
    const isSeries = <?php echo json_encode($is_series); ?>;
    let currentEpisodeData = episodesData[0] || null;
    
    // Initialize video player if local source
    if (currentEpisodeData && !currentEpisodeData.external_url && document.getElementById('my-video')) {
        player = videojs('my-video', {
            controls: true,
            autoplay: false,
            preload: 'auto',
            fluid: true,
            playbackRates: [0.5, 0.75, 1, 1.25, 1.5, 2]
        });
    }
    
    // Switch episode/quality
    function switchEpisode(episodeData, episodeIndex) {
        if (!episodeData) return;
        
        const isExternal = episodeData.external_url && episodeData.external_url !== '';
        const container = document.getElementById('videoPlayerContainer');
        
        if (isExternal) {
            // Switch to external iframe
            container.innerHTML = `
                <div class="external-player-container">
                    <div class="external-warning">
                        <i class="fas fa-external-link-alt"></i> External Source
                    </div>
                    <iframe 
                        id="externalIframe"
                        src="${episodeData.external_url}" 
                        frameborder="0" 
                        allowfullscreen>
                    </iframe>
                </div>
            `;
            // Update download button
            const downloadBtn = document.querySelector('.download-btn');
            if (downloadBtn) {
                downloadBtn.outerHTML = '<button class="download-btn disabled" onclick="showToast(\'Download not available for external sources\')"><i class="fas fa-download"></i> Download Unavailable</button>';
            }
        } else {
            // Switch to local video
            const videoPath = '../' + episodeData.file_path;
            const fileSize = episodeData.file_size;
            
            if (player) {
                const currentTime = player.currentTime();
                const wasPlaying = !player.paused();
                player.src({ type: 'video/mp4', src: videoPath });
                player.load();
                player.ready(() => {
                    player.currentTime(currentTime);
                    if (wasPlaying) player.play();
                });
            } else {
                // Recreate video element
                container.innerHTML = `
                    <video id="my-video" class="video-js vjs-big-play-centered" controls preload="auto" data-setup='{}'>
                        <source src="${videoPath}" type="video/mp4">
                        <?php foreach($subtitles as $sub): ?>
                        <track kind="subtitles" label="<?php echo htmlspecialchars($sub['language']); ?>" srclang="en" src="<?php echo htmlspecialchars($sub['file_path']); ?>">
                        <?php endforeach; ?>
                        <p class="vjs-no-js">To view this video please enable JavaScript.</p>
                    </video>
                `;
                player = videojs('my-video', {
                    controls: true,
                    autoplay: true,
                    preload: 'auto',
                    fluid: true,
                    playbackRates: [0.5, 0.75, 1, 1.25, 1.5, 2]
                });
            }
            
            // Update download button
            const downloadBtn = document.querySelector('.download-btn');
            if (downloadBtn) {
                downloadBtn.outerHTML = `<a href="${videoPath}" download class="download-btn" id="downloadLink"><i class="fas fa-download"></i> Download ${isSeries ? 'This Episode' : 'Video'} ${fileSize ? '(' + formatFileSizeJS(fileSize) + ')' : ''}</a>`;
            }
        }
        
        // Update active state on episode items
        document.querySelectorAll('.episode-item').forEach((item, idx) => {
            item.classList.remove('active');
            if (idx === episodeIndex) {
                item.classList.add('active');
            }
        });
        
        // Update the badge text in header
        const episodeBadge = document.querySelector('.episode-badge');
        if (episodeBadge && isSeries) {
            const episodeTitle = episodeData.file_path || (episodeData.quality || 'Episode');
            episodeBadge.innerHTML = `<i class="fas fa-film"></i> ${episodeTitle}`;
        }
        
        showToast(`Switched to ${isSeries ? 'Episode ' + (episodeIndex + 1) : episodeData.quality || 'Video'}`);
        currentEpisodeData = episodeData;
    }
    
    // Episode item click handlers
    document.querySelectorAll('.episode-item').forEach((item, index) => {
        item.addEventListener('click', () => {
            const episodeData = {
                file_path: item.getAttribute('data-filepath'),
                external_url: item.getAttribute('data-externalurl'),
                file_size: item.getAttribute('data-filesize'),
                quality: item.getAttribute('data-quality')
            };
            switchEpisode(episodeData, index);
        });
    });
    
    // Share functionality
    const shareModal = document.getElementById('shareModal');
    const shareBtn = document.getElementById('shareBtn');
    if (shareBtn) {
        shareBtn.addEventListener('click', () => {
            shareModal.style.display = 'flex';
        });
    }
    
    function closeShareModal() {
        shareModal.style.display = 'none';
    }
    
    function copyShareLink() {
        const shareUrl = document.getElementById('shareUrl');
        shareUrl.select();
        document.execCommand('copy');
        showToast('Link copied to clipboard!');
    }
    
    function shareOnFacebook() {
        const url = encodeURIComponent(document.getElementById('shareUrl').value);
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank', 'width=600,height=400');
    }
    
    function shareOnTwitter() {
        const url = encodeURIComponent(document.getElementById('shareUrl').value);
        const text = encodeURIComponent('Check out this <?php echo $is_series ? 'series' : 'movie'; ?>: <?php echo htmlspecialchars($movie['title']); ?>');
        window.open(`https://twitter.com/intent/tweet?text=${text}&url=${url}`, '_blank', 'width=600,height=400');
    }
    
    function shareOnWhatsApp() {
        const url = encodeURIComponent(document.getElementById('shareUrl').value);
        window.open(`https://wa.me/?text=${url}`, '_blank');
    }
    
    function formatFileSizeJS(bytes) {
        if (!bytes || bytes == 0) return 'N/A';
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        let size = bytes;
        while (size >= 1024 && i < units.length - 1) {
            size /= 1024;
            i++;
        }
        return size.toFixed(2) + ' ' + units[i];
    }
    
    function showToast(msg) {
        let t = document.createElement('div');
        t.className = 'toast-message';
        t.innerText = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2200);
    }
    
    // Watchlist functionality
    const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
    let watchlistMovies = [];
    
    async function loadWatchlist() {
        if (!isLoggedIn) return;
        try {
            const response = await fetch('../api/get_watchlist.php');
            const data = await response.json();
            if (data.success) {
                watchlistMovies = data.watchlist;
                updateWatchlistUI();
            }
        } catch(e) {
            console.error('Error loading watchlist:', e);
        }
    }
    
    function updateWatchlistUI() {
        const movieId = <?php echo $movie_id; ?>;
        const isInWatchlist = watchlistMovies.includes(movieId);
        const watchlistIcon = document.getElementById('watchlistIcon');
        const badge = document.getElementById('watchlistBadge');
        
        if (watchlistIcon) {
            if (isInWatchlist) {
                watchlistIcon.innerHTML = '<i class="fas fa-heart" style="color: #ff5e7e;"></i> In Watchlist';
                watchlistIcon.classList.add('watchlist-active');
            } else {
                watchlistIcon.innerHTML = '<i class="far fa-heart"></i> Add to Watchlist';
                watchlistIcon.classList.remove('watchlist-active');
            }
        }
        
        if (badge && watchlistMovies.length > 0) {
            badge.textContent = watchlistMovies.length;
            badge.style.display = 'inline-block';
        } else if (badge) {
            badge.style.display = 'none';
        }
    }
    
    async function toggleWatchlist(movieId) {
        if (!isLoggedIn) {
            showToast('Please login to add to watchlist');
            setTimeout(() => { window.location.href = '../login.php'; }, 1500);
            return;
        }
        
        try {
            const response = await fetch('../api/toggle_watchlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ movie_id: movieId })
            });
            const data = await response.json();
            if (data.success) {
                watchlistMovies = data.watchlist;
                updateWatchlistUI();
                showToast(data.message);
            }
        } catch(e) {
            console.error('Error toggling watchlist:', e);
            showToast('Error updating watchlist');
        }
    }
    
    const watchlistIcon = document.getElementById('watchlistIcon');
    if (watchlistIcon) {
        watchlistIcon.addEventListener('click', () => {
            toggleWatchlist(<?php echo $movie_id; ?>);
        });
    }
    
    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    const mobileThemeToggle = document.getElementById('mobileThemeToggle');
    
    function toggleTheme() {
        document.body.classList.toggle('light-theme');
        const icon = themeToggle?.querySelector('i');
        if(document.body.classList.contains('light-theme')) {
            if(themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
            if(mobileThemeToggle) mobileThemeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
        } else {
            if(themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
            if(mobileThemeToggle) mobileThemeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
        }
    }
    
    if (themeToggle) themeToggle.addEventListener('click', toggleTheme);
    if (mobileThemeToggle) mobileThemeToggle.addEventListener('click', toggleTheme);
    
    // Close modal on outside click
    window.addEventListener('click', (e) => {
        if(e.target === shareModal) shareModal.style.display = 'none';
    });
    
    // Load watchlist on page load
    loadWatchlist();
    
    // PiP Mode for local videos
    if (player && document.pictureInPictureEnabled) {
        player.ready(() => {
            const controlBar = player.controlBar;
            const pipButton = document.createElement('button');
            pipButton.className = 'vjs-control vjs-button';
            pipButton.innerHTML = '<i class="fas fa-window-restore"></i>';
            pipButton.setAttribute('aria-label', 'Picture in Picture');
            pipButton.onclick = async function() {
                const video = player.el().querySelector('video');
                if (document.pictureInPictureElement) {
                    await document.exitPictureInPicture();
                } else {
                    await video.requestPictureInPicture();
                }
            };
            controlBar.el().appendChild(pipButton);
        });
    }
</script>
</body>
</html>