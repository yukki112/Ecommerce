<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get database connection
$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get user's watchlist with movie details
$stmt = $conn->prepare("
    SELECT m.*, w.added_at 
    FROM watchlist w 
    JOIN movies m ON w.movie_id = m.id 
    WHERE w.user_id = ? 
    ORDER BY w.added_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$watchlist = [];
while ($row = $result->fetch_assoc()) {
    $watchlist[] = $row;
}

// Get total watches count (for footer stats)
$totalWatchesStmt = $conn->prepare("SELECT SUM(total_watches) as total_watches FROM movies");
$totalWatchesStmt->execute();
$totalWatchesResult = $totalWatchesStmt->get_result();
$totalWatches = $totalWatchesResult->fetch_assoc()['total_watches'] ?? 0;

$conn->close();

// Helper for format numbers
function formatNumber($num) {
    if($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if($num >= 1000) return round($num / 1000, 1) . 'K';
    return (string)$num;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>My Watchlist - LunarMovie</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        /* Cosmic background */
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
        .action-buttons {
            display: flex;
            gap: 0.8rem;
            align-items: center;
        }
        .theme-toggle, .profile-btn, .watchlist-btn, .dashboard-btn, .logout-btn {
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
        .logout-btn {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            color: #0a0c12;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        body.light-theme .logout-btn {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            color: white;
        }
        .theme-toggle {
            cursor: pointer;
        }

        /* Watchlist specific styles */
        .watchlist-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin: 2rem 0 2rem;
        }
        .watchlist-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--text-light), var(--moon-silver));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .watchlist-header h1 i {
            color: #ff5e7e;
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
            color: #ff5e7e;
        }
        .watchlist-count {
            background: rgba(192,185,255,0.2);
            backdrop-filter: blur(8px);
            padding: 0.6rem 1.2rem;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(192,185,255,0.25);
        }

        .watchlist-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.5rem;
            margin: 2rem 0;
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
            z-index: 5;
        }
        .remove-btn {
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
            color: white;
            border: none;
        }
        .remove-btn i {
            font-size: 1rem;
            transition: 0.2s;
        }
        .remove-btn:hover {
            transform: scale(1.08);
            background: #ff5e7e;
            color: white;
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
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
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

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--card-bg);
            border-radius: 32px;
            margin: 2rem 0;
            border: 1px solid rgba(192,185,255,0.2);
            backdrop-filter: blur(10px);
        }
        .empty-state i {
            font-size: 4rem;
            color: var(--primary-glow);
            margin-bottom: 1rem;
        }
        .empty-state p {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }
        .btn {
            padding: 0.75rem 1.8rem;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-primary {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            color: #0a0c12;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(192,185,255,0.4);
        }

        .toast-message {
            position: fixed;
            bottom: 30px;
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

        /* Footer */
        .footer {
            margin-top: 5rem;
            padding: 3rem 0 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1rem;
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

        @media (max-width: 1300px) {
            .watchlist-grid { grid-template-columns: repeat(5, 1fr); }
        }
        @media (max-width: 1100px) {
            .watchlist-grid { grid-template-columns: repeat(4, 1fr); }
        }
        @media (max-width: 900px) {
            .watchlist-grid { grid-template-columns: repeat(3, 1fr); }
            .container { padding: 0 1rem; }
            .watchlist-header h1 { font-size: 1.8rem; }
        }
        @media (max-width: 680px) {
            .watchlist-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .watchlist-grid { grid-template-columns: repeat(1, 1fr); }
        }
    </style>
</head>
<body>
<div class="cosmic-bg">
    <div class="moon-large"></div>
    <div class="cloud-left"></div>
    <div class="cloud-right"></div>
    <div class="stars"></div>
</div>

<div class="header">
    <div class="container nav-flex">
        <a href="index.php" class="logo-area" style="text-decoration: none;">
            <img src="assets/images/logo2.png" alt="LunarMovie" class="logo-img" onerror="this.src='https://placehold.co/52x52/c0b9ff/0a0c12?text=🌙'">
            <span class="logo-text">LunarMovie</span>
        </a>
        <div class="action-buttons">
            <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i> Moonlight</button>
            <a href="index.php" class="watchlist-btn" style="background: transparent; border: 1px solid rgba(192,185,255,0.4);">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="profile.php" class="profile-btn">
                <i class="fas fa-user-circle"></i> Profile
            </a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<main class="container">
    <div class="watchlist-header">
        <h1>
            <i class="fas fa-heart" style="color: #ff5e7e;"></i> My Watchlist
        </h1>
        <div class="watchlist-count">
            <i class="fas fa-film"></i> <?php echo count($watchlist); ?> movie<?php echo count($watchlist) != 1 ? 's' : ''; ?>
        </div>
    </div>
    
    <?php if (empty($watchlist)): ?>
        <div class="empty-state">
            <i class="fas fa-heart-broken"></i>
            <p>Your watchlist feels a little empty. Start adding movies you love!</p>
            <a href="index.php" class="btn btn-primary"><i class="fas fa-meteor"></i> Browse Movies →</a>
        </div>
    <?php else: ?>
        <div class="watchlist-grid" id="watchlistGrid">
            <?php foreach ($watchlist as $movie): 
                $poster = !empty($movie['poster']) ? $movie['poster'] : ($movie['thumbnail'] ?? 'https://placehold.co/300x450/1a1f2a/c0b9ff?text=No+Poster');
                $year = $movie['release_date'] ? date('Y', strtotime($movie['release_date'])) : 'TBA';
                $rating = $movie['rating'] ?: 'N/A';
                $totalWatches = $movie['total_watches'] ?? 0;
            ?>
                <div class="movie-card" data-id="<?php echo $movie['id']; ?>">
                    <div class="movie-poster" style="background-image: url('<?php echo htmlspecialchars($poster); ?>'); background-size: cover; background-position: center;">
                        <div class="watch-count">
                            <i class="fas fa-eye"></i> <?php echo formatNumber($totalWatches); ?>
                        </div>
                        <button class="remove-btn" data-id="<?php echo $movie['id']; ?>" title="Remove from watchlist">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                    <div class="movie-info">
                        <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                        <div class="movie-details">
                            <span><?php echo $year; ?></span>
                            <?php if ($rating != 'N/A'): ?>
                                <span class="movie-rating">
                                    <i class="fas fa-star"></i> <?php echo $rating; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Donation Section (matching reference) -->
    <div class="donation-section" style="margin: 3rem 0; background: linear-gradient(135deg, rgba(192,185,255,0.1), rgba(192,185,255,0.05)); border-radius: 32px; padding: 2rem; text-align: center; border: 1px solid rgba(192,185,255,0.3);">
        <i class="fas fa-heart" style="font-size: 3rem; color: var(--primary-glow);"></i>
        <h3 style="font-family: 'Playfair Display', serif; margin: 1rem 0;">Support LunarMovie</h3>
        <p>Help us keep the service free for everyone. Your donations help us maintain servers and bring you more content!</p>
        <div class="donation-buttons" style="display: flex; justify-content: center; gap: 1.5rem; flex-wrap: wrap; margin: 1.5rem 0;">
            <a href="#" class="donate-btn paypal-btn" id="paypalDonate" style="display: inline-flex; align-items: center; gap: 10px; padding: 12px 28px; border-radius: 50px; font-weight: 600; text-decoration: none; transition: transform 0.3s; background: #0070ba; color: white;">
                <i class="fab fa-paypal"></i> Donate via PayPal
            </a>
            <a href="#" class="donate-btn gcash-btn" id="gcashDonate" style="display: inline-flex; align-items: center; gap: 10px; padding: 12px 28px; border-radius: 50px; font-weight: 600; text-decoration: none; transition: transform 0.3s; background: #0077b6; color: white;">
                <i class="fas fa-mobile-alt"></i> Donate via GCash
            </a>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Every donation helps us grow and provide more free movies!</p>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <img src="assets/images/logo2.png" alt="LunarMovie" onerror="this.src='https://placehold.co/45x45/c0b9ff/0a0c12?text=🌙'">
                    <span style="font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 800;">LunarMovie</span>
                </div>
                <p>Your ultimate destination for free movie streaming. Watch the latest movies and series without any subscription fees. Experience cinema like never before with our high-quality streaming service.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <p><a href="index.php" style="color: var(--text-muted); text-decoration: none;">All Movies</a></p>
                <p><a href="watchlist.php" style="color: var(--text-muted); text-decoration: none;">My Watchlist</a></p>
                <p><a href="#" id="footerRequestBtn" style="color: var(--text-muted); text-decoration: none;">Request Movie</a></p>
                <p><a href="#" id="footerFeedbackBtn" style="color: var(--text-muted); text-decoration: none;">Leave Feedback</a></p>
            </div>
            <div class="footer-section">
                <h3>Connect With Us</h3>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-discord"></i></a>
                </div>
                <p style="margin-top: 1rem;">Email: support@lunarmovie.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 LunarMovie — Free cinema for everyone. No subscriptions, no hidden fees.</p>
            <p style="margin-top: 0.5rem;">❤️ <?php echo formatNumber($totalWatches); ?> total watches and counting! Add movies to your watchlist and enjoy unlimited free streaming</p>
        </div>
    </div>
</footer>

<!-- Request Modal (from reference) -->
<div id="requestModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.92); align-items: center; justify-content: center; z-index: 1000;">
    <div class="modal-card" style="background: var(--surface); max-width: 500px; width: 90%; padding: 2rem; border-radius: 40px; border: 1px solid var(--primary-glow);">
        <h3 style="font-family:Playfair Display"><i class="fas fa-moon"></i> Request a Movie / Drama</h3>
        <input type="text" id="dramaTitle" placeholder="Movie/Series title *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
        <textarea rows="3" id="dramaDesc" placeholder="Why should we add this? (optional)" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);"></textarea>
        <button id="submitRequestBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Send Free Request 🌙</button>
        <button id="closeModalBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.92); align-items: center; justify-content: center; z-index: 1000;">
    <div class="modal-card" style="background: var(--surface); max-width: 500px; width: 90%; padding: 2rem; border-radius: 40px; border: 1px solid var(--primary-glow);">
        <h3 style="font-family:Playfair Display"><i class="fas fa-star"></i> Share Your Feedback</h3>
        <div class="star-rating" id="starRating" style="display: flex; gap: 8px; margin: 12px 0; justify-content: center;">
            <i class="far fa-star" data-rating="1" style="font-size: 2rem; cursor: pointer; color: #d1d5db;"></i>
            <i class="far fa-star" data-rating="2" style="font-size: 2rem; cursor: pointer; color: #d1d5db;"></i>
            <i class="far fa-star" data-rating="3" style="font-size: 2rem; cursor: pointer; color: #d1d5db;"></i>
            <i class="far fa-star" data-rating="4" style="font-size: 2rem; cursor: pointer; color: #d1d5db;"></i>
            <i class="far fa-star" data-rating="5" style="font-size: 2rem; cursor: pointer; color: #d1d5db;"></i>
        </div>
        <input type="text" id="feedbackSubject" placeholder="Subject *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
        <textarea rows="4" id="feedbackMessage" placeholder="Your feedback helps us improve! *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);"></textarea>
        <button id="submitFeedbackBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Submit Feedback 🌙</button>
        <button id="closeFeedbackBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<!-- Donation Modal -->
<div id="donationModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.92); align-items: center; justify-content: center; z-index: 1000;">
    <div class="modal-card" style="background: var(--surface); max-width: 500px; width: 90%; padding: 2rem; border-radius: 40px; border: 1px solid var(--primary-glow);">
        <h3 style="font-family:Playfair Display"><i class="fas fa-heart"></i> Support LunarMovie</h3>
        <div style="text-align: center; margin: 1rem 0;">
            <img src="assets/images/gcash_qr.png" alt="GCash QR Code" id="gcashQr" style="max-width: 200px; border-radius: 20px; display: none;" onerror="this.style.display='none'">
            <p id="donationInfo" style="margin-top: 1rem;"></p>
        </div>
        <input type="text" id="donorName" placeholder="Your Name (optional)" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
        <input type="number" id="donationAmount" placeholder="Amount (PHP)" step="0.01" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
        <textarea rows="3" id="donationMessage" placeholder="Message (optional)" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);"></textarea>
        <button id="processDonationBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Proceed to Payment</button>
        <button id="closeDonationBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<script>
    // Current user data (from PHP session)
    const currentUser = <?php echo isset($_SESSION['user_id']) ? json_encode(['id' => $_SESSION['user_id']]) : 'null'; ?>;
    
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.innerHTML = message;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
    
    // Handle remove from watchlist
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            const movieId = btn.dataset.id;
            const card = btn.closest('.movie-card');
            
            try {
                const response = await fetch('api/toggle_watchlist.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ movie_id: movieId })
                });
                const data = await response.json();
                if (data.success) {
                    // Remove card with animation
                    card.style.transition = 'all 0.3s';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        card.remove();
                        showToast('Removed from watchlist 💔');
                        // Update count
                        const remainingCards = document.querySelectorAll('.movie-card').length;
                        const countSpan = document.querySelector('.watchlist-count');
                        if (countSpan) {
                            countSpan.innerHTML = `<i class="fas fa-film"></i> ${remainingCards} movie${remainingCards !== 1 ? 's' : ''}`;
                        }
                        // Show empty state if no movies left
                        if (remainingCards === 0) {
                            const grid = document.getElementById('watchlistGrid');
                            if(grid) {
                                const emptyHtml = `
                                    <div class="empty-state" style="grid-column:1/-1;">
                                        <i class="fas fa-heart-broken"></i>
                                        <p>Your watchlist is empty. Start adding movies you love!</p>
                                        <a href="index.php" class="btn btn-primary">Browse Movies →</a>
                                    </div>
                                `;
                                grid.innerHTML = emptyHtml;
                            }
                        }
                    }, 300);
                } else {
                    showToast(data.message || 'Error updating watchlist');
                }
            } catch(e) {
                console.error('Error:', e);
                showToast('Error updating watchlist');
            }
        });
    });
    
    // Navigate to movie on card click
    document.querySelectorAll('.movie-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('.remove-btn')) return;
            const movieId = card.dataset.id;
            window.location.href = `watch/watch.php?id=${movieId}`;
        });
    });
    
    // Theme Toggle (from reference)
    const themeToggle = document.getElementById('themeToggle');
    if(themeToggle) {
        themeToggle.addEventListener('click', () => { 
            document.body.classList.toggle('light-theme'); 
            const icon = themeToggle.querySelector('i'); 
            if(document.body.classList.contains('light-theme')) { 
                icon.className = 'fas fa-sun'; 
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light'; 
            } else { 
                icon.className = 'fas fa-moon'; 
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight'; 
            } 
        });
    }
    
    // Request Modal Logic
    const requestModal = document.getElementById('requestModal');
    const openRequestBtns = [document.getElementById('footerRequestBtn')];
    openRequestBtns.forEach(btn => {
        if(btn) btn.onclick = (e) => { e.preventDefault(); if(requestModal) requestModal.style.display = 'flex'; };
    });
    const closeModalBtn = document.getElementById('closeModalBtn');
    if(closeModalBtn) closeModalBtn.onclick = () => { if(requestModal) requestModal.style.display = 'none'; };
    const submitRequestBtn = document.getElementById('submitRequestBtn');
    if(submitRequestBtn) {
        submitRequestBtn.onclick = async () => { 
            const title = document.getElementById('dramaTitle')?.value.trim(); 
            if(!title) { alert("Enter a movie title."); return; } 
            if (currentUser) {
                try {
                    const response = await fetch('api/submit_request.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ title: title, description: document.getElementById('dramaDesc')?.value || '' })
                    });
                    const data = await response.json();
                    if (data.success) {
                        showToast(`🌙 Request received: "${title}"`);
                        if(requestModal) requestModal.style.display = 'none';
                        if(document.getElementById('dramaTitle')) document.getElementById('dramaTitle').value = '';
                        if(document.getElementById('dramaDesc')) document.getElementById('dramaDesc').value = '';
                    } else {
                        alert("Error submitting request");
                    }
                } catch(e) {
                    alert("Error submitting request");
                }
            } else {
                alert(`🌙 Please login to submit a request: "${title}"`);
                if(requestModal) requestModal.style.display = 'none';
            }
        };
    }
    
    // Feedback Modal Logic
    const feedbackModal = document.getElementById('feedbackModal');
    const openFeedbackBtns = [document.getElementById('footerFeedbackBtn')];
    openFeedbackBtns.forEach(btn => {
        if(btn) btn.onclick = (e) => { e.preventDefault(); if(feedbackModal) feedbackModal.style.display = 'flex'; };
    });
    const closeFeedbackBtn = document.getElementById('closeFeedbackBtn');
    if(closeFeedbackBtn) closeFeedbackBtn.onclick = () => { if(feedbackModal) feedbackModal.style.display = 'none'; };
    
    let selectedRating = 0;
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
    
    const submitFeedbackBtn = document.getElementById('submitFeedbackBtn');
    if(submitFeedbackBtn) {
        submitFeedbackBtn.onclick = async () => {
            const subject = document.getElementById('feedbackSubject')?.value.trim();
            const message = document.getElementById('feedbackMessage')?.value.trim();
            if(!subject || !message) { alert("Please fill in all fields."); return; }
            if(selectedRating === 0) { alert("Please select a rating."); return; }
            if(!currentUser) { alert("Please login to submit feedback."); if(feedbackModal) feedbackModal.style.display = 'none'; return; }
            try {
                const response = await fetch('api/submit_feedback.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ rating: selectedRating, subject: subject, message: message })
                });
                const data = await response.json();
                if (data.success) {
                    showToast("Thank you for your feedback! 🌙");
                    if(feedbackModal) feedbackModal.style.display = 'none';
                    if(document.getElementById('feedbackSubject')) document.getElementById('feedbackSubject').value = '';
                    if(document.getElementById('feedbackMessage')) document.getElementById('feedbackMessage').value = '';
                    selectedRating = 0;
                    stars.forEach(s => { s.className = 'far fa-star'; s.style.color = '#d1d5db'; });
                } else {
                    alert("Error submitting feedback");
                }
            } catch(e) { alert("Error submitting feedback"); }
        };
    }
    
    // Donation Modal Logic
    const donationModal = document.getElementById('donationModal');
    let currentDonationMethod = '';
    const paypalBtn = document.getElementById('paypalDonate');
    const gcashBtn = document.getElementById('gcashDonate');
    if(paypalBtn) {
        paypalBtn.onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'paypal';
            const infoDiv = document.getElementById('donationInfo');
            if(infoDiv) infoDiv.innerHTML = '<strong>PayPal Donation</strong><br>Send to: support@lunarmovie.com';
            const qrImg = document.getElementById('gcashQr');
            if(qrImg) qrImg.style.display = 'none';
            if(donationModal) donationModal.style.display = 'flex';
        };
    }
    if(gcashBtn) {
        gcashBtn.onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'gcash';
            const infoDiv = document.getElementById('donationInfo');
            if(infoDiv) infoDiv.innerHTML = '<strong>GCash Donation</strong><br>Scan QR Code or send to: 09123456789';
            const qrImg = document.getElementById('gcashQr');
            if(qrImg) { qrImg.style.display = 'block'; qrImg.src = 'assets/images/gcash_qr.png'; }
            if(donationModal) donationModal.style.display = 'flex';
        };
    }
    const closeDonationBtn = document.getElementById('closeDonationBtn');
    if(closeDonationBtn) closeDonationBtn.onclick = () => { if(donationModal) donationModal.style.display = 'none'; };
    const processDonationBtn = document.getElementById('processDonationBtn');
    if(processDonationBtn) {
        processDonationBtn.onclick = async () => {
            const name = document.getElementById('donorName')?.value.trim();
            const amount = parseFloat(document.getElementById('donationAmount')?.value);
            const message = document.getElementById('donationMessage')?.value.trim();
            if(!amount || amount <= 0) { alert("Please enter a valid donation amount."); return; }
            if(currentUser) {
                try {
                    const response = await fetch('api/process_donation.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ method: currentDonationMethod, amount: amount, donor_name: name, message: message })
                    });
                    const data = await response.json();
                    if (data.success) {
                        showToast(`Thank you for your donation of ₱${amount}! 🌙`);
                        if(donationModal) donationModal.style.display = 'none';
                        if(document.getElementById('donorName')) document.getElementById('donorName').value = '';
                        if(document.getElementById('donationAmount')) document.getElementById('donationAmount').value = '';
                        if(document.getElementById('donationMessage')) document.getElementById('donationMessage').value = '';
                    } else { alert("Error processing donation"); }
                } catch(e) { alert("Error processing donation"); }
            } else { alert("Please login to support us!"); if(donationModal) donationModal.style.display = 'none'; }
        };
    }
    
    window.onclick = (e) => { 
        if(requestModal && e.target === requestModal) requestModal.style.display = 'none';
        if(feedbackModal && e.target === feedbackModal) feedbackModal.style.display = 'none';
        if(donationModal && e.target === donationModal) donationModal.style.display = 'none';
    };
</script>
</body>
</html>