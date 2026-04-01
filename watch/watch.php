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

// Fetch movie videos (qualities available)
$stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ? ORDER BY FIELD(quality, '480p', '720p', '1080p', '4K')");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$videos = [];
while ($row = $result->fetch_assoc()) {
    $videos[] = $row;
}

// Fetch subtitles
$stmt = $conn->prepare("SELECT * FROM subtitles WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$subtitles = [];
while ($row = $result->fetch_assoc()) {
    $subtitles[] = $row;
}

// Fetch reviews with user info - ONLY approved reviews
$stmt = $conn->prepare("
    SELECT r.*, u.username, u.profile_image, u.fullname 
    FROM movie_reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.movie_id = ? AND r.status = 'approved' 
    ORDER BY r.created_at DESC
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

// Handle review submission - ONE REVIEW PER USER ONLY
$review_error = '';
$review_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_error = 'Please login to leave a review.';
    } else {
        $rating = (int)$_POST['rating'];
        $comment = trim($_POST['comment']);
        
        if ($rating < 1 || $rating > 5) {
            $review_error = 'Please select a valid rating (1-5 stars).';
        } elseif (empty($comment)) {
            $review_error = 'Please write a comment.';
        } else {
            // Check if user already reviewed this movie
            $stmt = $conn->prepare("SELECT id, status FROM movie_reviews WHERE movie_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $movie_id, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $existing = $result->fetch_assoc();
            
            if ($existing) {
                // User already reviewed - silently ignore, don't show error
                $review_error = '';
            } else {
                // Insert new review (pending approval by default)
                $stmt = $conn->prepare("INSERT INTO movie_reviews (movie_id, user_id, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->bind_param("iiis", $movie_id, $_SESSION['user_id'], $rating, $comment);
                
                if ($stmt->execute()) {
                    $review_success = 'Thank you for your review! It will be visible after admin approval.';
                    
                    // Refresh reviews (only approved ones show)
                    $stmt = $conn->prepare("
                        SELECT r.*, u.username, u.profile_image, u.fullname 
                        FROM movie_reviews r 
                        JOIN users u ON r.user_id = u.id 
                        WHERE r.movie_id = ? AND r.status = 'approved' 
                        ORDER BY r.created_at DESC
                    ");
                    $stmt->bind_param("i", $movie_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $reviews = [];
                    while ($row = $result->fetch_assoc()) {
                        $reviews[] = $row;
                    }
                    
                    // Update rating stats
                    $stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM movie_reviews WHERE movie_id = ? AND status = 'approved'");
                    $stmt->bind_param("i", $movie_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $rating_stats = $result->fetch_assoc();
                    $avg_rating = round($rating_stats['avg_rating'] ?? 0, 1);
                    $total_reviews = $rating_stats['total_reviews'] ?? 0;
                } else {
                    $review_error = 'Failed to submit review. Please try again.';
                }
            }
            $stmt->close();
        }
    }
}

// Handle download request (for external links)
$download_error = '';
$download_success = '';

if (isset($_GET['download_movie']) && $_GET['download_movie'] == 1) {
    if (!isset($_SESSION['user_id'])) {
        $download_error = 'Please login to download movies.';
    } elseif ($movie['download_enabled'] != 1) {
        $download_error = 'Downloads are disabled for this movie.';
    } else {
        // Check if user already downloaded this movie
        $stmt = $conn->prepare("SELECT id FROM download_logs WHERE movie_id = ? AND user_id = ? AND status = 'success'");
        $stmt->bind_param("ii", $movie_id, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $already_downloaded = $result->fetch_assoc();
        
        // Check download limit per user
        $download_limit = $movie['download_limit'] ?? 0;
        if ($download_limit > 0) {
            $stmt = $conn->prepare("SELECT COUNT(*) as download_count FROM download_logs WHERE movie_id = ? AND user_id = ? AND status = 'success'");
            $stmt->bind_param("ii", $movie_id, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_downloads = $result->fetch_assoc();
            
            if ($user_downloads['download_count'] >= $download_limit) {
                $download_error = "You have reached the download limit for this movie (Max: $download_limit downloads).";
            }
        }
        
        if (empty($download_error)) {
            // Get download URL (either external or local)
            $download_url = null;
            $selected_quality = isset($_GET['quality']) ? $_GET['quality'] : null;
            
            // Check if it's an external movie with download_url
            if ($movie['movie_source'] == 'external' && !empty($movie['download_url'])) {
                $download_url = $movie['download_url'];
                $download_method = 'external';
                $quality = 'External Link';
            } 
            // Check if it's a local movie with video files
            elseif (!empty($videos)) {
                // If specific quality selected, use that
                if ($selected_quality) {
                    foreach ($videos as $video) {
                        if ($video['quality'] == $selected_quality) {
                            $download_url = $video['file_path'];
                            $quality = $video['quality'];
                            break;
                        }
                    }
                }
                
                // If no quality selected or not found, use highest quality
                if (!$download_url) {
                    $qualities = ['4K', '1080p', '720p', '480p'];
                    foreach ($qualities as $quality_name) {
                        foreach ($videos as $video) {
                            if ($video['quality'] == $quality_name) {
                                $download_url = $video['file_path'];
                                $quality = $video['quality'];
                                break 2;
                            }
                        }
                    }
                }
                $download_method = 'local';
            }
            
            if ($download_url) {
                // Record download in logs
                $stmt = $conn->prepare("INSERT INTO download_logs (movie_id, user_id, movie_title, quality, ip_address, status, download_method) VALUES (?, ?, ?, ?, ?, 'success', ?)");
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $stmt->bind_param("iissss", $movie_id, $_SESSION['user_id'], $movie['title'], $quality, $ip_address, $download_method);
                $stmt->execute();
                $stmt->close();
                
                // Update movie download count
                $stmt = $conn->prepare("UPDATE movies SET download_count = download_count + 1 WHERE id = ?");
                $stmt->bind_param("i", $movie_id);
                $stmt->execute();
                $stmt->close();
                
                // For external URLs, redirect to the external download link
                if ($download_method == 'external') {
                    header("Location: $download_url");
                    exit;
                } else {
                    // For local files, serve the file
                    $file_path = $download_url;
                    if (file_exists($file_path)) {
                        header('Content-Description: File Transfer');
                        header('Content-Type: video/mp4');
                        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
                        header('Content-Length: ' . filesize($file_path));
                        header('Cache-Control: must-revalidate');
                        header('Pragma: public');
                        readfile($file_path);
                        exit;
                    } else {
                        $download_error = 'File not found on server.';
                    }
                }
            } else {
                $download_error = 'No download source available for this movie.';
            }
        }
    }
}

// Record view
$stmt = $conn->prepare("UPDATE movies SET views = views + 1 WHERE id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();

// Get user's previous review if logged in
$user_review = null;
$has_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT * FROM movie_reviews WHERE movie_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $movie_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_review = $result->fetch_assoc();
    $has_reviewed = ($user_review !== null);
}

// Get user's download history
$user_download_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM download_logs WHERE movie_id = ? AND user_id = ? AND status = 'success'");
    $stmt->bind_param("ii", $movie_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_downloads = $result->fetch_assoc();
    $user_download_count = $user_downloads['count'] ?? 0;
}

// Close connection
$conn->close();

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes === null) return 'N/A';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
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
    <title><?php echo htmlspecialchars($movie['title']); ?> | LunarMovie</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            max-width: 1400px;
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
        }
        .theme-toggle, .back-btn {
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
        .theme-toggle:hover, .back-btn:hover {
            background: rgba(192,185,255,0.15);
            transform: translateY(-2px);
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

        /* Movie Hero Section - Responsive */
        .movie-hero {
            margin: 2rem 0;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2.5rem;
            background: var(--card-bg);
            border-radius: 32px;
            overflow: hidden;
            border: 1px solid rgba(192,185,255,0.2);
        }
        .movie-poster-large {
            aspect-ratio: 2/3;
            background-size: cover;
            background-position: center;
            border-radius: 24px;
            margin: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }
        .movie-info-details {
            padding: 2rem 2rem 2rem 0;
        }
        .movie-title {
            font-size: 2.5rem;
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            margin-bottom: 1rem;
        }
        .movie-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .rating-stars {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #fbbf24;
        }
        .movie-description {
            margin-bottom: 1.5rem;
            line-height: 1.6;
            color: var(--text-light);
        }
        .movie-genre {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .genre-tag {
            background: rgba(192,185,255,0.15);
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.8rem;
        }
        .cast-director {
            margin-bottom: 1.5rem;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .cast-director p {
            margin: 0.3rem 0;
        }

        /* Action Buttons Section */
        .action-buttons-section {
            margin-top: 2rem;
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .watch-btn, .download-btn {
            padding: 1rem 2rem;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            border: none;
        }
        .watch-btn {
            background: linear-gradient(135deg, var(--primary-glow), #a89eff);
            color: #0a0c12;
            box-shadow: 0 4px 15px rgba(192,185,255,0.3);
        }
        .watch-btn:hover, .watch-btn:active {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(192,185,255,0.4);
        }
        .download-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 15px rgba(16,185,129,0.3);
        }
        .download-btn:hover, .download-btn:active {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(16,185,129,0.4);
        }
        .download-btn.disabled {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            cursor: not-allowed;
            opacity: 0.7;
        }
        .download-btn.disabled:hover {
            transform: none;
            box-shadow: 0 4px 15px rgba(107,114,128,0.3);
        }
        .external-badge {
            background: rgba(33, 150, 243, 0.2);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-left: 10px;
            color: #2196f3;
        }

        /* Reviews Section */
        .reviews-section {
            margin: 2rem 0;
            background: var(--surface);
            border-radius: 32px;
            padding: 2rem;
            border: 1px solid rgba(192,185,255,0.2);
        }
        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .reviews-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
        }
        .rating-summary {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .avg-rating {
            font-size: 2.5rem;
            font-weight: 800;
            color: #fbbf24;
        }
        .review-form {
            background: var(--surface-elevated);
            padding: 1.5rem;
            border-radius: 24px;
            margin-bottom: 2rem;
        }
        .review-form h3 {
            margin-bottom: 1rem;
        }
        .star-rating {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            font-size: 2rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: 0.2s;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #fbbf24;
        }
        .review-form textarea {
            width: 100%;
            padding: 1rem;
            border-radius: 20px;
            background: var(--surface);
            border: 1px solid var(--border-dim);
            color: var(--text-light);
            resize: vertical;
            margin-bottom: 1rem;
            font-family: inherit;
        }
        .submit-review {
            background: linear-gradient(135deg, var(--primary-glow), #a89eff);
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            color: #0a0c12;
        }
        .review-card {
            background: var(--surface-elevated);
            padding: 1.2rem;
            border-radius: 20px;
            margin-bottom: 1rem;
            border: 1px solid var(--border-dim);
        }
        .review-user {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.8rem;
        }
        .review-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-glow);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .review-user-info h4 {
            margin-bottom: 0.2rem;
        }
        .review-stars {
            color: #fbbf24;
            font-size: 0.8rem;
        }
        .review-comment {
            line-height: 1.5;
            margin-top: 0.5rem;
        }
        .review-date {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 0.5rem;
        }
        .alert {
            padding: 1rem;
            border-radius: 20px;
            margin-bottom: 1rem;
        }
        .alert-success {
            background: rgba(16,185,129,0.2);
            border: 1px solid var(--success);
            color: var(--success);
        }
        .alert-error {
            background: rgba(239,68,68,0.2);
            border: 1px solid var(--error);
            color: var(--error);
        }

        /* Modal Styles - Mobile Optimized */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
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
            animation: modalSlideIn 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-dim);
        }
        .modal-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: var(--text-muted);
            transition: 0.2s;
            padding: 0 0.5rem;
        }
        .close-modal:hover, .close-modal:active {
            color: var(--error);
        }
        .quality-option {
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            border-radius: 20px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .quality-option:active {
            transform: scale(0.98);
        }
        .quality-option.selected {
            border-color: var(--primary-glow);
            background: rgba(192,185,255,0.1);
        }
        .quality-name {
            font-weight: 600;
            font-size: 1rem;
        }
        .quality-size {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .subtitle-option {
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            border-radius: 20px;
            padding: 0.8rem;
            margin-bottom: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .subtitle-option:active {
            transform: scale(0.98);
        }
        .subtitle-option.selected {
            border-color: var(--primary-glow);
            background: rgba(192,185,255,0.1);
        }
        .download-final-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 40px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            margin-top: 1.5rem;
            transition: 0.2s;
        }
        .download-final-btn:active {
            transform: scale(0.98);
        }

        /* Ad Placeholder */
        .ad-placeholder {
            margin: 2rem 0 1.5rem 0;
            padding: 1rem;
            background: linear-gradient(145deg, rgba(192,185,255,0.08), rgba(18, 21, 30, 0.95));
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.3);
            backdrop-filter: blur(4px);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        
        body.light-theme .ad-placeholder {
            background: linear-gradient(145deg, rgba(124,58,237,0.05), rgba(255,255,255,0.9));
            border-color: rgba(124,58,237,0.2);
        }
        
        .ad-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
            color: var(--primary-glow);
            margin-bottom: 0.8rem;
            opacity: 0.7;
        }
        
        .ad-content {
            padding: 1.2rem;
            background: rgba(0,0,0,0.2);
            border-radius: 20px;
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0.8rem;
        }

        .footer {
            margin-top: 5rem;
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
            transition: color 0.2s;
        }
        .footer-links a:active {
            color: var(--primary-glow);
        }

        /* Toast Notification */
        .toast-notification {
            position: fixed;
            bottom: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--surface-elevated);
            padding: 10px 22px;
            border-radius: 60px;
            z-index: 999;
            border-left: 4px solid var(--primary-glow);
            font-weight: 500;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            color: var(--text-light);
            font-size: 0.85rem;
            white-space: nowrap;
            max-width: 90%;
            white-space: normal;
            text-align: center;
        }

        /* Responsive Breakpoints - Keep Desktop Design */
        @media (max-width: 900px) {
            .container {
                padding: 0 1rem;
            }
            .movie-hero {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .movie-poster-large {
                max-width: 250px;
                margin: 1.5rem auto;
            }
            .movie-info-details {
                padding: 0 1.5rem 1.5rem;
            }
            .movie-title {
                font-size: 1.8rem;
            }
            .action-buttons-section {
                justify-content: center;
            }
            .watch-btn, .download-btn {
                padding: 0.8rem 1.5rem;
                font-size: 1rem;
            }
            
            /* Hide action buttons on mobile, show menu toggle */
            .action-buttons {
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
            .reviews-section {
                padding: 1rem;
            }
            .reviews-header h2 {
                font-size: 1.3rem;
            }
            .avg-rating {
                font-size: 1.8rem;
            }
            .star-rating label {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 550px) {
            .container {
                padding: 0 0.8rem;
            }
            .movie-title {
                font-size: 1.4rem;
            }
            .movie-meta {
                gap: 0.8rem;
                font-size: 0.75rem;
            }
            .movie-description {
                font-size: 0.85rem;
            }
            .genre-tag {
                font-size: 0.7rem;
                padding: 0.2rem 0.8rem;
            }
            .cast-director {
                font-size: 0.8rem;
            }
            .watch-btn, .download-btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.85rem;
                gap: 8px;
            }
            .reviews-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.8rem;
            }
            .review-form {
                padding: 1rem;
            }
            .review-form textarea {
                font-size: 0.85rem;
            }
            .modal-content {
                padding: 1rem;
            }
            .quality-option {
                padding: 0.8rem;
            }
            .quality-name {
                font-size: 0.9rem;
            }
            .footer-links {
                gap: 1rem;
            }
            .footer-links a {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 400px) {
            .movie-poster-large {
                max-width: 200px;
            }
            .action-buttons-section {
                flex-direction: column;
                align-items: stretch;
            }
            .watch-btn, .download-btn {
                justify-content: center;
            }
        }
        
        /* Landscape mode */
        @media (max-width: 900px) and (orientation: landscape) {
            .movie-hero {
                grid-template-columns: 200px 1fr;
            }
            .movie-poster-large {
                margin: 1rem;
                max-width: 180px;
            }
            .movie-info-details {
                padding: 1rem 1rem 1rem 0;
            }
            .movie-title {
                font-size: 1.2rem;
                margin-bottom: 0.5rem;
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
            <a href="../index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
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
    <a href="../index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</div>

<main class="container">
    <!-- Movie Hero Section -->
    <div class="movie-hero">
        <div class="movie-poster-large" style="background-image: url('<?php echo !empty($movie['poster']) ? '../' . htmlspecialchars($movie['poster']) : (!empty($movie['thumbnail']) ? '../' . htmlspecialchars($movie['thumbnail']) : 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster'); ?>');"></div>
        <div class="movie-info-details">
            <h1 class="movie-title">
                <?php echo htmlspecialchars($movie['title']); ?>
                <?php if($movie['movie_source'] == 'external'): ?>
                    <span class="external-badge"><i class="fas fa-globe"></i> External Source</span>
                <?php endif; ?>
            </h1>
            <div class="movie-meta">
                <span><i class="fas fa-calendar-alt"></i> <?php echo $movie['release_date'] ? date('F j, Y', strtotime($movie['release_date'])) : 'TBA'; ?></span>
                <span><i class="fas fa-clock"></i> <?php echo $movie['duration'] ? $movie['duration'] . ' min' : 'N/A'; ?></span>
                <span class="rating-stars">
                    <i class="fas fa-star"></i>
                    <?php echo $avg_rating; ?> / 5 (<?php echo $total_reviews; ?> reviews)
                </span>
                <?php if($movie['rating']): ?>
                <span><i class="fas fa-imdb"></i> IMDb: <?php echo $movie['rating']; ?></span>
                <?php endif; ?>
            </div>
            <div class="movie-genre">
                <?php 
                $genres = explode(',', $movie['genre']);
                foreach($genres as $genre): 
                    $genre = trim($genre);
                    if($genre):
                ?>
                <span class="genre-tag"><?php echo htmlspecialchars($genre); ?></span>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
            <div class="movie-description">
                <p><?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>
            </div>
            <div class="cast-director">
                <?php if($movie['director']): ?>
                <p><strong>Director:</strong> <?php echo htmlspecialchars($movie['director']); ?></p>
                <?php endif; ?>
                <?php if($movie['cast']): ?>
                <p><strong>Cast:</strong> <?php echo htmlspecialchars($movie['cast']); ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons Section -->
            <div class="action-buttons-section">
                <button class="watch-btn" onclick="window.location.href='stream.php?id=<?php echo $movie_id; ?>'">
                    <i class="fas fa-play-circle"></i> Watch Online
                </button>
                <?php if($movie['download_enabled'] == 1): ?>
                    <?php if($movie['movie_source'] == 'external' && !empty($movie['download_url'])): ?>
                        <!-- External movie - direct download -->
                        <a href="?id=<?php echo $movie_id; ?>&download_movie=1" class="download-btn" id="directDownloadBtn">
                            <i class="fas fa-download"></i> Download Movie <i class="fas fa-external-link-alt" style="font-size: 0.8rem;"></i>
                        </a>
                    <?php elseif($movie['movie_source'] == 'local' && !empty($videos)): ?>
                        <!-- Local movie - quality selection modal -->
                        <button class="download-btn" id="openDownloadModalBtn">
                            <i class="fas fa-download"></i> Download Movie
                        </button>
                    <?php else: ?>
                        <button class="download-btn disabled" disabled>
                            <i class="fas fa-ban"></i> No Download Available
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="download-btn disabled" disabled>
                        <i class="fas fa-ban"></i> Download Disabled
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Download Error/Success Messages -->
    <?php if($download_error): ?>
    <div class="alert alert-error"><?php echo $download_error; ?></div>
    <?php endif; ?>
    
    <?php if($download_success): ?>
    <div class="alert alert-success"><?php echo $download_success; ?></div>
    <?php endif; ?>

    <!-- Reviews Section -->
    <div class="reviews-section">
        <div class="reviews-header">
            <h2><i class="fas fa-comments"></i> User Reviews</h2>
            <div class="rating-summary">
                <span class="avg-rating"><?php echo $avg_rating; ?></span>
                <div>
                    <div class="rating-stars">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color: <?php echo $i <= round($avg_rating) ? '#fbbf24' : '#4b5563'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <span><?php echo $total_reviews; ?> reviews</span>
                </div>
            </div>
        </div>
        
        <!-- Review Form - Only show if user hasn't reviewed yet -->
        <?php if(isset($_SESSION['user_id'])): ?>
            <?php if(!$has_reviewed): ?>
                <div class="review-form">
                    <h3>Write a Review</h3>
                    
                    <?php if($review_error): ?>
                    <div class="alert alert-error"><?php echo $review_error; ?></div>
                    <?php endif; ?>
                    
                    <?php if($review_success): ?>
                    <div class="alert alert-success"><?php echo $review_success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="star5">
                            <label for="star5"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="4" id="star4">
                            <label for="star4"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="3" id="star3">
                            <label for="star3"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="2" id="star2">
                            <label for="star2"><i class="fas fa-star"></i></label>
                            <input type="radio" name="rating" value="1" id="star1">
                            <label for="star1"><i class="fas fa-star"></i></label>
                        </div>
                        <textarea name="comment" rows="3" placeholder="Share your thoughts about this movie..."></textarea>
                        <button type="submit" name="submit_review" class="submit-review">Submit Review</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="review-form">
                <h3>Write a Review</h3>
                <p><a href="../login.php" style="color: var(--primary-glow);">Sign in</a> to leave a review and rate this movie.</p>
            </div>
        <?php endif; ?>
        
        <!-- Reviews List -->
        <div class="reviews-list">
            <?php if(empty($reviews)): ?>
            <p style="text-align: center; padding: 2rem; color: var(--text-muted);">No reviews yet. Be the first to review this movie!</p>
            <?php else: ?>
                <?php foreach($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-user">
                        <div class="review-avatar">
                            <?php echo strtoupper(substr($review['username'], 0, 1)); ?>
                        </div>
                        <div class="review-user-info">
                            <h4><?php echo htmlspecialchars($review['fullname'] ?: $review['username']); ?></h4>
                            <div class="review-stars">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#fbbf24' : '#4b5563'; ?>; font-size: 0.8rem;"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    <div class="review-comment">
                        <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    </div>
                    <div class="review-date">
                        <i class="far fa-clock"></i> <?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ADS PLACEHOLDER -->
    <div class="ad-placeholder">
        <div class="ad-label">
            <i class="fas fa-ad"></i> SPONSORED CONTENT
        </div>
        <div class="ad-content">
            <script async="async" data-cfasync="false" src="https://pl28995557.profitablecpmratenetwork.com/379bb71c48e2f82564f04aa93cc56612/invoke.js"></script>
            <div id="container-379bb71c48e2f82564f04aa93cc56612"></div>
        </div>
    </div>
</main>

<!-- Bottom Navigation Bar - Mobile App-like -->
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

<!-- Download Modal (Only for local movies with quality selection) -->
<?php if($movie['download_enabled'] == 1 && $movie['movie_source'] == 'local' && !empty($videos)): ?>
<div id="downloadModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-download"></i> Download Movie</h3>
            <button class="close-modal" id="closeModalBtn">&times;</button>
        </div>
        
        <div style="margin-bottom: 1.5rem;">
            <h4 style="margin-bottom: 1rem;"><i class="fas fa-hd"></i> Select Quality:</h4>
            <div id="qualityOptions">
                <?php foreach($videos as $index => $video): ?>
                <div class="quality-option" data-quality="<?php echo $video['quality']; ?>" data-file="<?php echo htmlspecialchars($video['file_path']); ?>" data-size="<?php echo $video['file_size']; ?>">
                    <div>
                        <div class="quality-name"><?php echo $video['quality']; ?></div>
                        <div class="quality-size"><?php echo formatFileSize($video['file_size']); ?></div>
                    </div>
                    <i class="fas fa-check-circle" style="color: var(--primary-glow); display: none;"></i>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <?php if(!empty($subtitles)): ?>
        <div style="margin-bottom: 1.5rem;">
            <h4 style="margin-bottom: 1rem;"><i class="fas fa-language"></i> Select Subtitle (Optional):</h4>
            <div id="subtitleOptions">
                <div class="subtitle-option" data-subtitle="" data-subtitle-file="">
                    <i class="fas fa-times-circle"></i>
                    <div>No Subtitle</div>
                </div>
                <?php foreach($subtitles as $sub): ?>
                <div class="subtitle-option" data-subtitle="<?php echo htmlspecialchars($sub['language']); ?>" data-subtitle-file="<?php echo htmlspecialchars($sub['file_path']); ?>">
                    <i class="fas fa-language"></i>
                    <div><?php echo htmlspecialchars($sub['language']); ?> Subtitle</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <button class="download-final-btn" id="confirmDownloadBtn">
            <i class="fas fa-download"></i> Download Now
        </button>
    </div>
</div>
<?php endif; ?>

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
    
    // Mobile Theme Toggle
    const mobileThemeToggle = document.getElementById('mobileThemeToggle');
    if (mobileThemeToggle) {
        mobileThemeToggle.addEventListener('click', () => {
            document.body.classList.toggle('light-theme');
            const icon = mobileThemeToggle.querySelector('i');
            if(document.body.classList.contains('light-theme')) {
                icon.className = 'fas fa-sun';
                mobileThemeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
                if(themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
            } else {
                icon.className = 'fas fa-moon';
                mobileThemeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
                if(themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
            }
            closeMobileMenuFunc();
        });
    }
    
    // Download Modal Functionality - Only for local movies
    <?php if($movie['download_enabled'] == 1 && $movie['movie_source'] == 'local' && !empty($videos)): ?>
    const downloadModal = document.getElementById('downloadModal');
    const openModalBtn = document.getElementById('openDownloadModalBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    let selectedQuality = null;
    let selectedSubtitle = null;
    
    // Quality selection
    document.querySelectorAll('.quality-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.quality-option').forEach(opt => {
                opt.classList.remove('selected');
                opt.querySelector('.fa-check-circle').style.display = 'none';
            });
            this.classList.add('selected');
            this.querySelector('.fa-check-circle').style.display = 'block';
            selectedQuality = {
                quality: this.getAttribute('data-quality'),
                file: this.getAttribute('data-file')
            };
        });
    });
    
    // Subtitle selection
    document.querySelectorAll('.subtitle-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.subtitle-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            this.classList.add('selected');
            const subtitleName = this.getAttribute('data-subtitle');
            const subtitleFile = this.getAttribute('data-subtitle-file');
            selectedSubtitle = subtitleName ? { name: subtitleName, file: subtitleFile } : null;
        });
    });
    
    // Open modal
    if (openModalBtn) {
        openModalBtn.addEventListener('click', () => {
            downloadModal.style.display = 'flex';
            if (!selectedQuality && document.querySelector('.quality-option')) {
                const firstQuality = document.querySelector('.quality-option');
                firstQuality.click();
            }
        });
    }
    
    // Close modal
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', () => {
            downloadModal.style.display = 'none';
        });
    }
    
    window.addEventListener('click', (e) => {
        if (e.target === downloadModal) {
            downloadModal.style.display = 'none';
        }
    });
    
    // Confirm download
    const confirmDownloadBtn = document.getElementById('confirmDownloadBtn');
    if (confirmDownloadBtn) {
        confirmDownloadBtn.addEventListener('click', () => {
            if (!selectedQuality) {
                alert('Please select a quality first.');
                return;
            }
            
            // Create download link with download parameter
            const downloadUrl = '?id=<?php echo $movie_id; ?>&download_movie=1&quality=' + encodeURIComponent(selectedQuality.quality);
            
            window.location.href = downloadUrl;
            showToast(`Downloading ${selectedQuality.quality} quality...`);
            
            setTimeout(() => {
                downloadModal.style.display = 'none';
            }, 1000);
        });
    }
    <?php endif; ?>
    
    // Direct external download confirmation
    const directDownloadBtn = document.getElementById('directDownloadBtn');
    if (directDownloadBtn) {
        directDownloadBtn.addEventListener('click', function(e) {
            <?php if(!isset($_SESSION['user_id'])): ?>
            e.preventDefault();
            alert('Please login to download movies.');
            window.location.href = '../login.php';
            <?php else: ?>
            if (!confirm('This will redirect you to an external download link. Continue?')) {
                e.preventDefault();
            }
            <?php endif; ?>
        });
    }
    
    function showToast(msg) {
        let t = document.createElement('div');
        t.className = 'toast-notification';
        t.innerText = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2200);
    }
    
    // Theme toggle (desktop)
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('light-theme');
            const icon = themeToggle.querySelector('i');
            if(document.body.classList.contains('light-theme')) {
                icon.className = 'fas fa-sun';
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
                if(mobileThemeToggle) mobileThemeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
            } else {
                icon.className = 'fas fa-moon';
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
                if(mobileThemeToggle) mobileThemeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
            }
        });
    }
</script>
</body>
</html>