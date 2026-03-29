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

// --- Helper Functions ---
function formatNumber($num) {
    if($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if($num >= 1000) return round($num / 1000, 1) . 'K';
    return (string)$num;
}

// Get total watches count (for footer stats)
$totalWatchesStmt = $conn->prepare("SELECT SUM(total_watches) as total_watches FROM movies");
$totalWatchesStmt->execute();
$totalWatchesResult = $totalWatchesStmt->get_result();
$totalWatches = $totalWatchesResult->fetch_assoc()['total_watches'] ?? 0;

// Get total movies count
$totalMoviesStmt = $conn->prepare("SELECT COUNT(*) as total FROM movies WHERE status = 'published'");
$totalMoviesStmt->execute();
$totalMoviesResult = $totalMoviesStmt->get_result();
$totalMovies = $totalMoviesResult->fetch_assoc()['total'] ?? 0;

// Get total users count
$totalUsersStmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'users' AND status = 'active'");
$totalUsersStmt->execute();
$totalUsersResult = $totalUsersStmt->get_result();
$totalUsers = $totalUsersResult->fetch_assoc()['total'] ?? 0;

// Get total posts count
$totalPostsStmt = $conn->prepare("SELECT COUNT(*) as total FROM community_posts WHERE status = 'published'");
$totalPostsStmt->execute();
$totalPostsResult = $totalPostsStmt->get_result();
$totalPosts = $totalPostsResult->fetch_assoc()['total'] ?? 0;

// Get current user info
$userStmt = $conn->prepare("SELECT username, profile_image FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$currentUser = $userStmt->get_result()->fetch_assoc();

// --- Fetch data for updates section (pinned announcements from system)
$updatesStmt = $conn->prepare("
    SELECT ua.*, u.username, u.profile_image 
    FROM community_updates ua
    LEFT JOIN users u ON ua.user_id = u.id
    WHERE ua.is_pinned = 1 OR ua.status = 'published'
    ORDER BY ua.is_pinned DESC, ua.created_at DESC
    LIMIT 20
");
$updatesStmt->execute();
$updates = $updatesStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// --- Fetch data for general posts (discussions, suggestions, feedback, questions)
$postsStmt = $conn->prepare("
    SELECT p.*, u.username, u.profile_image,
           (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND type = 'like') as like_count,
           (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND type = 'dislike') as dislike_count,
           (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comment_count,
           (SELECT type FROM post_likes WHERE post_id = p.id AND user_id = ?) as user_reaction
    FROM community_posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'published' AND p.parent_post_id IS NULL
    ORDER BY p.created_at DESC
    LIMIT 50
");
$postsStmt->bind_param("i", $user_id);
$postsStmt->execute();
$posts = $postsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// --- Fetch top community data for different timeframes (LIMIT 10)
$timeframes = ['day', 'week', 'month'];
$leaderboardData = [];

foreach ($timeframes as $timeframe) {
    $interval = '';
    switch($timeframe) {
        case 'day': $interval = 'DAY'; break;
        case 'week': $interval = 'WEEK'; break;
        case 'month': $interval = 'MONTH'; break;
    }
    
    // Top users by total interactions (LIMIT 10)
    $topUsersStmt = $conn->prepare("
        SELECT u.id, u.username, u.profile_image,
               (COALESCE(SUM(CASE WHEN pl.type = 'like' THEN 1 ELSE 0 END), 0) + 
                COALESCE(SUM(CASE WHEN pl.type = 'dislike' THEN 1 ELSE 0 END), 0) + 
                COUNT(DISTINCT pc.id)) as total_score
        FROM users u
        LEFT JOIN community_posts p ON u.id = p.user_id AND p.status = 'published' 
            AND p.created_at >= DATE_SUB(NOW(), INTERVAL 1 $interval)
        LEFT JOIN post_likes pl ON p.id = pl.post_id
        LEFT JOIN post_comments pc ON p.id = pc.post_id
        WHERE u.role = 'users' AND u.status = 'active'
        GROUP BY u.id
        ORDER BY total_score DESC
        LIMIT 10
    ");
    $topUsersStmt->execute();
    $leaderboardData[$timeframe]['users'] = $topUsersStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Top comments by likes (LIMIT 10)
    $topCommentsStmt = $conn->prepare("
        SELECT pc.id, pc.content, pc.created_at, u.username, u.profile_image,
               (SELECT COUNT(*) FROM comment_likes WHERE comment_id = pc.id) as total_likes
        FROM post_comments pc
        JOIN users u ON pc.user_id = u.id
        WHERE pc.status = 'approved' 
            AND pc.created_at >= DATE_SUB(NOW(), INTERVAL 1 $interval)
        ORDER BY total_likes DESC
        LIMIT 10
    ");
    $topCommentsStmt->execute();
    $leaderboardData[$timeframe]['comments'] = $topCommentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Top discussions (posts with most comments) (LIMIT 10)
    $topDiscussionsStmt = $conn->prepare("
        SELECT p.id, p.title, p.content, p.created_at, u.username, u.profile_image,
               (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comment_count,
               (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as like_count
        FROM community_posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.status = 'published' AND p.parent_post_id IS NULL 
            AND p.created_at >= DATE_SUB(NOW(), INTERVAL 1 $interval)
        ORDER BY comment_count DESC
        LIMIT 10
    ");
    $topDiscussionsStmt->execute();
    $leaderboardData[$timeframe]['discussions'] = $topDiscussionsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Community Hub - LunarMovie</title>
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

        /* Header */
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
            flex-wrap: wrap;
        }
        
        .theme-toggle, .profile-btn, .watchlist-btn, .logout-btn {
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

        /* Community Layout */
        .community-layout {
            display: grid;
            grid-template-columns: 320px 1fr 320px;
            gap: 2rem;
            margin: 2rem 0;
        }

        /* Left Sidebar - Chatbox */
        .chat-sidebar {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 120px);
            position: sticky;
            top: 90px;
        }
        
        .chat-header {
            padding: 1rem;
            border-bottom: 1px solid var(--border-dim);
            background: rgba(192,185,255,0.05);
        }
        
        .chat-header h3 {
            font-family: 'Playfair Display', serif;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .chat-message {
            display: flex;
            gap: 10px;
            animation: fadeIn 0.2s ease;
        }
        
        .chat-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-glow);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .chat-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .chat-bubble {
            background: var(--surface-elevated);
            border-radius: 18px;
            padding: 8px 14px;
            max-width: calc(100% - 50px);
        }
        
        .chat-username {
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--primary-glow);
        }
        
        .chat-text {
            font-size: 0.85rem;
            word-break: break-word;
        }
        
        .chat-time {
            font-size: 0.65rem;
            color: var(--text-muted);
            margin-top: 4px;
        }
        
        .chat-input-area {
            padding: 1rem;
            border-top: 1px solid var(--border-dim);
            display: flex;
            gap: 8px;
        }
        
        .chat-input-area input {
            flex: 1;
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            border-radius: 40px;
            padding: 10px 16px;
            color: var(--text-light);
            font-family: inherit;
        }
        
        .chat-input-area button {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            border-radius: 40px;
            width: 40px;
            height: 40px;
            cursor: pointer;
            color: #0a0c12;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        /* Updates Section */
        .updates-section {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.2);
            overflow: hidden;
        }
        
        .section-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid var(--border-dim);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .section-header h2 {
            font-family: 'Playfair Display', serif;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .updates-list {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .update-card {
            background: var(--surface-elevated);
            border-radius: 20px;
            padding: 1rem;
            transition: all 0.2s;
            border-left: 3px solid var(--primary-glow);
        }
        
        .update-card.pinned {
            border-left: 3px solid #ffc107;
            background: linear-gradient(135deg, rgba(255,193,7,0.05), transparent);
        }
        
        .update-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }
        
        .update-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-glow);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .update-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .update-info {
            flex: 1;
        }
        
        .update-author {
            font-weight: 600;
        }
        
        .update-date {
            font-size: 0.7rem;
            color: var(--text-muted);
        }
        
        .update-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin: 8px 0 4px;
        }
        
        .update-content {
            color: var(--text-muted);
            margin: 8px 0;
            line-height: 1.5;
        }
        
        .update-stats {
            display: flex;
            gap: 1rem;
            margin-top: 12px;
            font-size: 0.8rem;
        }
        
        .update-stats span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .update-stats span:hover { opacity: 0.7; }

        /* Posts Section */
        .posts-section {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.2);
            overflow: hidden;
        }
        
        .create-post {
            padding: 1.2rem;
            border-bottom: 1px solid var(--border-dim);
        }
        
        .post-input {
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }
        
        .post-input img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .post-input textarea {
            flex: 1;
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            border-radius: 24px;
            padding: 12px 16px;
            color: var(--text-light);
            font-family: inherit;
            resize: vertical;
            min-height: 80px;
        }
        
        .post-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            padding-left: 57px;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .category-select {
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            border-radius: 40px;
            padding: 8px 16px;
            color: var(--text-light);
        }
        
        .post-submit {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            border-radius: 40px;
            padding: 8px 24px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .posts-list {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .post-card {
            background: var(--surface-elevated);
            border-radius: 24px;
            padding: 1.2rem;
            transition: all 0.2s;
        }
        
        .post-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        
        .post-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--primary-glow);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .post-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .post-author-info {
            flex: 1;
        }
        
        .post-author {
            font-weight: 700;
        }
        
        .post-category {
            font-size: 0.7rem;
            background: rgba(192,185,255,0.2);
            padding: 2px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .post-time {
            font-size: 0.7rem;
            color: var(--text-muted);
        }
        
        .post-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin: 8px 0;
        }
        
        .post-content {
            color: var(--text-muted);
            margin: 8px 0;
            line-height: 1.5;
        }
        
        .post-stats {
            display: flex;
            gap: 1.5rem;
            margin: 12px 0 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border-dim);
            flex-wrap: wrap;
        }
        
        .post-stats span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: 0.2s;
            font-size: 0.85rem;
        }
        
        .post-stats span.liked { color: #c0b9ff; }
        .post-stats span.disliked { color: #ff6b6b; }
        .post-stats span:hover { opacity: 0.7; }
        
        .comment-section {
            margin-top: 12px;
            padding-left: 57px;
            display: none;
        }
        
        .comment-section.active { display: block; }
        
        .comment-input {
            display: flex;
            gap: 10px;
            margin: 12px 0;
        }
        
        .comment-input input {
            flex: 1;
            background: var(--surface);
            border: 1px solid var(--border-dim);
            border-radius: 40px;
            padding: 8px 16px;
            color: var(--text-light);
        }
        
        .comment-list {
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .comment-item {
            display: flex;
            gap: 10px;
            font-size: 0.85rem;
        }
        
        .comment-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: var(--primary-glow);
        }

        /* Right Sidebar - Leaderboard */
        .leaderboard-sidebar {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            border: 1px solid rgba(192,185,255,0.2);
            overflow: hidden;
            position: sticky;
            top: 90px;
            height: fit-content;
        }
        
        .leaderboard-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-dim);
        }
        
        .leaderboard-tab {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            cursor: pointer;
            transition: 0.2s;
            font-weight: 500;
        }
        
        .leaderboard-tab.active {
            border-bottom: 2px solid var(--primary-glow);
            color: var(--primary-glow);
        }
        
        .timeframe-buttons {
            display: flex;
            gap: 8px;
            padding: 0.8rem;
            border-bottom: 1px solid var(--border-dim);
        }
        
        .time-btn {
            flex: 1;
            background: transparent;
            border: 1px solid var(--border-dim);
            border-radius: 40px;
            padding: 5px;
            cursor: pointer;
            font-size: 0.8rem;
            color: var(--text-light);
        }
        
        .time-btn.active {
            background: var(--primary-glow);
            color: #0a0c12;
            border-color: var(--primary-glow);
        }
        
        .leaderboard-content {
            padding: 1rem;
            max-height: 500px;
            overflow-y: auto;
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-dim);
        }
        
        .leaderboard-rank {
            width: 30px;
            font-weight: bold;
            color: var(--primary-glow);
        }
        
        .leaderboard-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-glow);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .leaderboard-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .leaderboard-info {
            flex: 1;
        }
        
        .leaderboard-name {
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .leaderboard-score {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        /* Ad Placeholder Styles */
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
        
        .ad-icon {
            font-size: 2.5rem;
            color: var(--primary-glow);
            opacity: 0.6;
        }
        
        .ad-text {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-muted);
        }
        
        .ad-subtext {
            font-size: 0.7rem;
            color: var(--text-muted);
            opacity: 0.6;
        }
        
        .ad-placeholder:hover {
            border-color: var(--primary-glow);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.3);
        }
        
        .ad-placeholder:hover .ad-icon {
            opacity: 1;
            transform: scale(1.05);
            transition: all 0.3s;
        }

        /* Footer Styles */
        .footer {
            margin-top: 2rem;
            background: var(--surface);
            border-top: 1px solid rgba(192,185,255,0.2);
            position: relative;
            z-index: 2;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 3rem;
            padding: 3rem 0;
        }
        
        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 1.2rem;
            color: var(--primary-glow);
            position: relative;
            display: inline-block;
        }
        
        .footer-section h3:after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 40px;
            height: 2px;
            background: var(--primary-glow);
            border-radius: 2px;
        }
        
        .footer-section p {
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 0.8rem;
            font-size: 0.9rem;
        }
        
        .footer-section a {
            color: var(--text-muted);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: var(--primary-glow);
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
        
        .footer-logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #e8e2ff, #c0b9ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .footer-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            background: rgba(192,185,255,0.1);
            padding: 0.8rem;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s;
        }
        
        .stat-item:hover {
            background: rgba(192,185,255,0.2);
            transform: translateY(-2px);
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-glow);
        }
        
        .stat-label {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 4px;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(192,185,255,0.1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background: var(--primary-glow);
            color: #0a0c12;
            transform: translateY(-3px);
        }
        
        .footer-bottom {
            text-align: center;
            padding: 1.5rem 0;
            border-top: 1px solid rgba(192,185,255,0.1);
            color: var(--text-muted);
            font-size: 0.8rem;
        }
        
        .footer-bottom p {
            margin: 0.3rem 0;
        }
        
        .heart-icon {
            color: #ff5e7e;
            display: inline-block;
            animation: heartbeat 1.5s ease infinite;
        }
        
        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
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
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .community-layout {
                grid-template-columns: 1fr;
            }
            .chat-sidebar, .leaderboard-sidebar {
                position: static;
                height: auto;
                max-height: 400px;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            .post-actions {
                flex-direction: column;
                align-items: stretch;
                padding-left: 0;
            }
            .comment-section {
                padding-left: 0;
            }
            .footer-content {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }
            .footer-section h3:after {
                left: 50%;
                transform: translateX(-50%);
            }
            .footer-logo {
                justify-content: center;
            }
            .social-links {
                justify-content: center;
            }
            .ad-placeholder {
                margin: 1.5rem 0 1rem 0;
            }
        }
        
        @media (max-width: 480px) {
            .nav-flex {
                flex-direction: column;
                text-align: center;
            }
            .action-buttons {
                justify-content: center;
            }
            .section-header {
                flex-direction: column;
                text-align: center;
            }
            .ad-content {
                padding: 0.8rem;
                min-height: 100px;
            }
            .ad-icon {
                font-size: 1.8rem;
            }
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
            <a href="index.php" class="watchlist-btn"><i class="fas fa-home"></i> Home</a>
            <a href="watchlist.php" class="watchlist-btn"><i class="fas fa-heart"></i> Watchlist</a>
            <a href="profile.php" class="profile-btn"><i class="fas fa-user-circle"></i> Profile</a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<main class="container">
    <div class="community-layout">
        <!-- Left Sidebar - Real-time Chat -->
        <div class="chat-sidebar">
            <div class="chat-header">
                <h3><i class="fas fa-comments"></i> Live Chat</h3>
                <p style="font-size: 0.7rem; color: var(--text-muted);">Connect with the community in real-time</p>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="chat-message">
                    <div class="chat-avatar"><i class="fas fa-user"></i></div>
                    <div class="chat-bubble">
                        <div class="chat-username">LunarBot</div>
                        <div class="chat-text">Welcome to the community chat! Be respectful and enjoy!</div>
                        <div class="chat-time">Just now</div>
                    </div>
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text" id="chatInput" placeholder="Type a message..." maxlength="500">
                <button id="sendChatBtn"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Updates Section (Pinned Announcements) -->
            <div class="updates-section">
                <div class="section-header">
                    <h2><i class="fas fa-bullhorn"></i> Lunar Updates</h2>
                    <span style="font-size: 0.8rem;">System announcements & movie updates</span>
                </div>
                <div class="updates-list" id="updatesList">
                    <?php foreach ($updates as $update): ?>
                        <div class="update-card <?php echo $update['is_pinned'] ? 'pinned' : ''; ?>" data-id="<?php echo $update['id']; ?>">
                            <div class="update-header">
                                <div class="update-avatar">
                                    <?php if (!empty($update['profile_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($update['profile_image']); ?>" alt="">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="update-info">
                                    <div class="update-author"><?php echo htmlspecialchars($update['username'] ?? 'LunarTeam'); ?></div>
                                    <div class="update-date"><?php echo date('M d, Y H:i', strtotime($update['created_at'])); ?></div>
                                </div>
                                <?php if ($update['is_pinned']): ?>
                                    <span style="background: #ffc107; padding: 2px 8px; border-radius: 20px; font-size: 0.7rem;"><i class="fas fa-thumbtack"></i> Pinned</span>
                                <?php endif; ?>
                            </div>
                            <div class="update-title"><?php echo htmlspecialchars($update['title']); ?></div>
                            <div class="update-content"><?php echo nl2br(htmlspecialchars($update['content'])); ?></div>
                            <div class="update-stats">
                                <span class="like-update" data-id="<?php echo $update['id']; ?>">
                                    <i class="far fa-thumbs-up"></i> <span class="like-count"><?php echo $update['likes'] ?? 0; ?></span>
                                </span>
                                <span class="dislike-update" data-id="<?php echo $update['id']; ?>">
                                    <i class="far fa-thumbs-down"></i> <span class="dislike-count"><?php echo $update['dislikes'] ?? 0; ?></span>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($updates)): ?>
                        <div style="text-align: center; padding: 2rem;">No updates yet. Check back soon!</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- General Posts Section -->
            <div class="posts-section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> Community Feed</h2>
                    <span style="font-size: 0.8rem;">Discussions · Suggestions · Questions · Feedback</span>
                </div>
                <div class="create-post">
                    <div class="post-input">
                        <img src="<?php echo !empty($currentUser['profile_image']) ? htmlspecialchars($currentUser['profile_image']) : 'https://placehold.co/45x45/c0b9ff/ffffff?text=👤'; ?>" alt="">
                        <textarea id="newPostContent" placeholder="Share your thoughts, ask a question, or start a discussion..."></textarea>
                    </div>
                    <div class="post-actions">
                        <select id="postCategory" class="category-select">
                            <option value="general">💬 General Discussion</option>
                            <option value="suggestion">✨ Suggestion</option>
                            <option value="question">❓ Question</option>
                            <option value="feedback">📝 Feedback</option>
                            <option value="review">🎬 Movie Review</option>
                        </select>
                        <input type="text" id="postTitle" placeholder="Title (optional)" style="background: var(--surface-elevated); border: 1px solid var(--border-dim); border-radius: 40px; padding: 8px 16px; color: var(--text-light); width: 200px;">
                        <button class="post-submit" id="submitPostBtn"><i class="fas fa-paper-plane"></i> Post</button>
                    </div>
                </div>
                <div class="posts-list" id="postsList">
                    <?php foreach ($posts as $post): ?>
                        <div class="post-card" data-id="<?php echo $post['id']; ?>">
                            <div class="post-header">
                                <div class="post-avatar">
                                    <?php if (!empty($post['profile_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($post['profile_image']); ?>" alt="">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="post-author-info">
                                    <div class="post-author"><?php echo htmlspecialchars($post['username']); ?></div>
                                    <div class="post-time"><?php echo date('M d, Y H:i', strtotime($post['created_at'])); ?></div>
                                </div>
                                <div class="post-category">
                                    <?php 
                                        $categoryIcons = ['general' => '💬', 'suggestion' => '✨', 'question' => '❓', 'feedback' => '📝', 'review' => '🎬'];
                                        echo ($categoryIcons[$post['category']] ?? '💬') . ' ' . ucfirst($post['category'] ?? 'General');
                                    ?>
                                </div>
                            </div>
                            <?php if (!empty($post['title'])): ?>
                                <div class="post-title"><?php echo htmlspecialchars($post['title']); ?></div>
                            <?php endif; ?>
                            <div class="post-content"><?php echo nl2br(htmlspecialchars($post['content'])); ?></div>
                            <div class="post-stats">
                                <span class="like-post" data-id="<?php echo $post['id']; ?>">
                                    <i class="far fa-thumbs-up"></i> <span class="like-count"><?php echo $post['like_count']; ?></span>
                                </span>
                                <span class="dislike-post" data-id="<?php echo $post['id']; ?>">
                                    <i class="far fa-thumbs-down"></i> <span class="dislike-count"><?php echo $post['dislike_count']; ?></span>
                                </span>
                                <span class="comment-toggle" data-id="<?php echo $post['id']; ?>">
                                    <i class="far fa-comment"></i> <span class="comment-count"><?php echo $post['comment_count']; ?></span> Comments
                                </span>
                            </div>
                            <div class="comment-section" id="comments-<?php echo $post['id']; ?>">
                                <div class="comment-input">
                                    <input type="text" placeholder="Write a comment..." id="commentInput-<?php echo $post['id']; ?>">
                                    <button class="submit-comment" data-id="<?php echo $post['id']; ?>">Send</button>
                                </div>
                                <div class="comment-list" id="commentList-<?php echo $post['id']; ?>">
                                    <!-- Comments will load here -->
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right Sidebar - Top Community Leaderboard -->
        <div class="leaderboard-sidebar">
            <div class="leaderboard-tabs">
                <div class="leaderboard-tab active" data-tab="users">🏆 Top Users</div>
                <div class="leaderboard-tab" data-tab="comments">💬 Top Comments</div>
                <div class="leaderboard-tab" data-tab="discussions">📌 Top Discussions</div>
            </div>
            <div class="timeframe-buttons">
                <button class="time-btn active" data-time="day">Today</button>
                <button class="time-btn" data-time="week">Week</button>
                <button class="time-btn" data-time="month">Month</button>
            </div>
            <div class="leaderboard-content" id="leaderboardContent">
                <div style="text-align: center; padding: 2rem;">Loading leaderboard...</div>
            </div>
        </div>
    </div>

    <!-- ADS PLACEHOLDER - Integrated with your ad scripts -->
    <div class="ad-placeholder">
        <div class="ad-label">
            <i class="fas fa-ad"></i> SPONSORED CONTENT
        </div>
        <div class="ad-content">
            <!-- Your ad script (banner) -->
            <script async="async" data-cfasync="false" src="https://pl28995557.profitablecpmratenetwork.com/379bb71c48e2f82564f04aa93cc56612/invoke.js"></script>
            <div id="container-379bb71c48e2f82564f04aa93cc56612"></div>
        </div>
    </div>
</main>

<!-- Popunder script (loads after main content) -->
<script src="https://pl28995556.profitablecpmratenetwork.com/eb/40/a2/eb40a27cbc6eb6af07c8b87765286ad1.js"></script>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <img src="assets/images/logo2.png" alt="LunarMovie" onerror="this.src='https://placehold.co/45x45/c0b9ff/0a0c12?text=🌙'">
                    <span>LunarMovie</span>
                </div>
                <p>Your ultimate destination for free movie streaming. Connect with fellow movie lovers in our community! Experience cinema like never before with our high-quality streaming service.</p>
                <div class="footer-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo formatNumber($totalMovies); ?></div>
                        <div class="stat-label">Movies</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo formatNumber($totalUsers); ?></div>
                        <div class="stat-label">Members</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo formatNumber($totalPosts); ?></div>
                        <div class="stat-label">Posts</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo formatNumber($totalWatches); ?></div>
                        <div class="stat-label">Watches</div>
                    </div>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <p><a href="index.php"><i class="fas fa-film"></i> All Movies</a></p>
                <p><a href="watchlist.php"><i class="fas fa-heart"></i> My Watchlist</a></p>
                <p><a href="community.php"><i class="fas fa-users"></i> Community Hub</a></p>
                <p><a href="#" id="footerRequestBtn"><i class="fas fa-plus-circle"></i> Request Movie</a></p>
                <p><a href="#" id="footerFeedbackBtn"><i class="fas fa-comment-dots"></i> Leave Feedback</a></p>
            </div>
            <div class="footer-section">
                <h3>Connect With Us</h3>
                <p>Join our community and stay updated with the latest movies and discussions!</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-discord"></i></a>
                    <a href="#"><i class="fab fa-telegram"></i></a>
                </div>
                <p style="margin-top: 1.5rem;"><i class="fas fa-envelope"></i> support@lunarmovie.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Online 24/7</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 LunarMovie — Free cinema for everyone. No subscriptions, no hidden fees.</p>
            <p>Made with <span class="heart-icon"><i class="fas fa-heart"></i></span> by the LunarMovie Team</p>
            <p style="margin-top: 0.5rem;">❤️ <?php echo formatNumber($totalWatches); ?> total watches and counting! Join our community today!</p>
        </div>
    </div>
</footer>

<script>
    // Current user data
    const currentUserId = <?php echo $user_id; ?>;
    const currentUsername = "<?php echo htmlspecialchars($currentUser['username'] ?? 'User'); ?>";
    const currentAvatar = "<?php echo !empty($currentUser['profile_image']) ? $currentUser['profile_image'] : ''; ?>";
    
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
    
    // --- Real-time Chat Logic (Polling every 3 seconds) ---
    let lastChatId = 0;
    function loadChatMessages() {
        fetch(`api/community_chat.php?action=get&last_id=${lastChatId}`)
            .then(res => res.json())
            .then(data => {
                if (data.messages && data.messages.length) {
                    const container = document.getElementById('chatMessages');
                    data.messages.forEach(msg => {
                        if (msg.id > lastChatId) lastChatId = msg.id;
                        const messageDiv = document.createElement('div');
                        messageDiv.className = 'chat-message';
                        messageDiv.innerHTML = `
                            <div class="chat-avatar">
                                ${msg.avatar ? `<img src="${msg.avatar}" alt="">` : '<i class="fas fa-user"></i>'}
                            </div>
                            <div class="chat-bubble">
                                <div class="chat-username">${escapeHtml(msg.username)}</div>
                                <div class="chat-text">${escapeHtml(msg.message)}</div>
                                <div class="chat-time">${msg.time}</div>
                            </div>
                        `;
                        container.appendChild(messageDiv);
                        container.scrollTop = container.scrollHeight;
                    });
                }
            })
            .catch(console.error);
    }
    
    function sendChatMessage() {
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        if (!message) return;
        fetch('api/community_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'send', message: message })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                input.value = '';
                loadChatMessages();
            } else {
                showToast(data.message || 'Error sending message');
            }
        })
        .catch(console.error);
    }
    
    document.getElementById('sendChatBtn').addEventListener('click', sendChatMessage);
    document.getElementById('chatInput').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendChatMessage();
    });
    setInterval(loadChatMessages, 3000);
    loadChatMessages();
    
    // --- Helper function to escape HTML ---
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    // --- Post Interactions (Likes/Dislikes) ---
    function handlePostReaction(postId, type) {
        fetch('api/community_posts.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'react', post_id: postId, reaction_type: type })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const card = document.querySelector(`.post-card[data-id="${postId}"]`);
                if (card) {
                    const likeSpan = card.querySelector('.like-post .like-count');
                    const dislikeSpan = card.querySelector('.dislike-post .dislike-count');
                    if (likeSpan) likeSpan.textContent = data.likes;
                    if (dislikeSpan) dislikeSpan.textContent = data.dislikes;
                    // Update active state styling
                    const likeBtn = card.querySelector('.like-post');
                    const dislikeBtn = card.querySelector('.dislike-post');
                    if (data.user_reaction === 'like') {
                        likeBtn.classList.add('liked');
                        dislikeBtn.classList.remove('disliked');
                    } else if (data.user_reaction === 'dislike') {
                        dislikeBtn.classList.add('disliked');
                        likeBtn.classList.remove('liked');
                    } else {
                        likeBtn.classList.remove('liked');
                        dislikeBtn.classList.remove('disliked');
                    }
                }
            } else {
                showToast(data.message || 'Error');
            }
        })
        .catch(console.error);
    }
    
    function handleUpdateReaction(updateId, type) {
        fetch('api/community_updates.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'react', update_id: updateId, reaction_type: type })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const card = document.querySelector(`.update-card[data-id="${updateId}"]`);
                if (card) {
                    card.querySelector('.like-update .like-count').textContent = data.likes;
                    card.querySelector('.dislike-update .dislike-count').textContent = data.dislikes;
                }
            }
        })
        .catch(console.error);
    }
    
    // Attach event listeners to existing posts and updates
    document.querySelectorAll('.like-post').forEach(btn => {
        btn.addEventListener('click', () => handlePostReaction(btn.dataset.id, 'like'));
    });
    document.querySelectorAll('.dislike-post').forEach(btn => {
        btn.addEventListener('click', () => handlePostReaction(btn.dataset.id, 'dislike'));
    });
    document.querySelectorAll('.like-update').forEach(btn => {
        btn.addEventListener('click', () => handleUpdateReaction(btn.dataset.id, 'like'));
    });
    document.querySelectorAll('.dislike-update').forEach(btn => {
        btn.addEventListener('click', () => handleUpdateReaction(btn.dataset.id, 'dislike'));
    });
    
    // --- Comment Toggle and Submission ---
    document.querySelectorAll('.comment-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const postId = btn.dataset.id;
            const commentSection = document.getElementById(`comments-${postId}`);
            commentSection.classList.toggle('active');
            if (commentSection.classList.contains('active')) {
                loadComments(postId);
            }
        });
    });
    
    function loadComments(postId) {
        fetch(`api/community_posts.php?action=get_comments&post_id=${postId}`)
            .then(res => res.json())
            .then(data => {
                const container = document.getElementById(`commentList-${postId}`);
                if (container && data.comments) {
                    container.innerHTML = data.comments.map(comment => `
                        <div class="comment-item">
                            <div class="comment-avatar">
                                ${comment.avatar ? `<img src="${comment.avatar}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">` : '<i class="fas fa-user"></i>'}
                            </div>
                            <div>
                                <strong>${escapeHtml(comment.username)}</strong><br>
                                ${escapeHtml(comment.content)}
                                <div style="font-size:0.7rem; color:var(--text-muted);">${comment.time}</div>
                            </div>
                        </div>
                    `).join('');
                }
            })
            .catch(console.error);
    }
    
    document.querySelectorAll('.submit-comment').forEach(btn => {
        btn.addEventListener('click', () => {
            const postId = btn.dataset.id;
            const input = document.getElementById(`commentInput-${postId}`);
            const content = input.value.trim();
            if (!content) return;
            fetch('api/community_posts.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'comment', post_id: postId, content: content })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    loadComments(postId);
                    // Update comment count
                    const countSpan = document.querySelector(`.comment-toggle[data-id="${postId}"] .comment-count`);
                    if (countSpan) countSpan.textContent = data.comment_count;
                    showToast('Comment added!');
                } else {
                    showToast(data.message || 'Error');
                }
            })
            .catch(console.error);
        });
    });
    
    // --- Create New Post ---
    document.getElementById('submitPostBtn').addEventListener('click', () => {
        const content = document.getElementById('newPostContent').value.trim();
        const title = document.getElementById('postTitle').value.trim();
        const category = document.getElementById('postCategory').value;
        if (!content) {
            showToast('Please write something to post.');
            return;
        }
        fetch('api/community_posts.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'create', title: title, content: content, category: category })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Post published!');
                document.getElementById('newPostContent').value = '';
                document.getElementById('postTitle').value = '';
                location.reload(); // Simple refresh to show new post
            } else {
                showToast(data.message || 'Error creating post');
            }
        })
        .catch(console.error);
    });
    
    // --- Leaderboard Logic ---
    let currentTab = 'users';
    let currentTimeframe = 'day';
    const leaderboardData = <?php echo json_encode($leaderboardData); ?>;
    
    function renderLeaderboard() {
        const container = document.getElementById('leaderboardContent');
        let data = leaderboardData[currentTimeframe]?.[currentTab] || [];
        if (!data.length) {
            container.innerHTML = '<div style="text-align: center; padding: 2rem;">No data for this period</div>';
            return;
        }
        let html = '';
        if (currentTab === 'users') {
            html = data.map((item, idx) => `
                <div class="leaderboard-item">
                    <div class="leaderboard-rank">${idx + 1}</div>
                    <div class="leaderboard-avatar">
                        ${item.profile_image ? `<img src="${item.profile_image}" alt="">` : '<i class="fas fa-user"></i>'}
                    </div>
                    <div class="leaderboard-info">
                        <div class="leaderboard-name">${escapeHtml(item.username)}</div>
                        <div class="leaderboard-score">${item.total_score || 0} points</div>
                    </div>
                </div>
            `).join('');
        } else if (currentTab === 'comments') {
            html = data.map((item, idx) => `
                <div class="leaderboard-item">
                    <div class="leaderboard-rank">${idx + 1}</div>
                    <div class="leaderboard-avatar">
                        ${item.profile_image ? `<img src="${item.profile_image}" alt="">` : '<i class="fas fa-user"></i>'}
                    </div>
                    <div class="leaderboard-info">
                        <div class="leaderboard-name">${escapeHtml(item.username)}</div>
                        <div class="leaderboard-score">❤️ ${item.total_likes || 0} likes</div>
                        <div style="font-size:0.7rem;">"${escapeHtml(item.content).substring(0, 60)}..."</div>
                    </div>
                </div>
            `).join('');
        } else {
            html = data.map((item, idx) => `
                <div class="leaderboard-item">
                    <div class="leaderboard-rank">${idx + 1}</div>
                    <div class="leaderboard-avatar">
                        ${item.profile_image ? `<img src="${item.profile_image}" alt="">` : '<i class="fas fa-user"></i>'}
                    </div>
                    <div class="leaderboard-info">
                        <div class="leaderboard-name">${escapeHtml(item.username)}</div>
                        <div class="leaderboard-score">💬 ${item.comment_count || 0} comments | 👍 ${item.like_count || 0} likes</div>
                        <div style="font-size:0.7rem;">${escapeHtml(item.title || item.content).substring(0, 50)}...</div>
                    </div>
                </div>
            `).join('');
        }
        container.innerHTML = html;
    }
    
    // Tab switching
    document.querySelectorAll('.leaderboard-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.leaderboard-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            currentTab = tab.dataset.tab;
            renderLeaderboard();
        });
    });
    
    // Timeframe switching
    document.querySelectorAll('.time-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.time-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentTimeframe = btn.dataset.time;
            renderLeaderboard();
        });
    });
    
    renderLeaderboard();
    
    // --- Theme Toggle ---
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('light-theme');
            const icon = themeToggle.querySelector('i');
            if (document.body.classList.contains('light-theme')) {
                icon.className = 'fas fa-sun';
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
            } else {
                icon.className = 'fas fa-moon';
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight';
            }
        });
    }
    
    // --- Modal logic for request/feedback ---
    const requestModal = document.createElement('div');
    requestModal.id = 'requestModal';
    requestModal.className = 'modal';
    requestModal.style.cssText = 'display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.92); align-items: center; justify-content: center; z-index: 1000;';
    requestModal.innerHTML = `
        <div class="modal-card" style="background: var(--surface); max-width: 500px; width: 90%; padding: 2rem; border-radius: 40px; border: 1px solid var(--primary-glow);">
            <h3 style="font-family:Playfair Display"><i class="fas fa-moon"></i> Request a Movie / Drama</h3>
            <input type="text" id="dramaTitle" placeholder="Movie/Series title *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
            <textarea rows="3" id="dramaDesc" placeholder="Why should we add this? (optional)" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);"></textarea>
            <button id="submitRequestBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Send Free Request 🌙</button>
            <button id="closeModalBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
        </div>
    `;
    document.body.appendChild(requestModal);
    
    const feedbackModal = document.createElement('div');
    feedbackModal.id = 'feedbackModal';
    feedbackModal.className = 'modal';
    feedbackModal.style.cssText = 'display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.92); align-items: center; justify-content: center; z-index: 1000;';
    feedbackModal.innerHTML = `
        <div class="modal-card" style="background: var(--surface); max-width: 500px; width: 90%; padding: 2rem; border-radius: 40px; border: 1px solid var(--primary-glow);">
            <h3 style="font-family:Playfair Display"><i class="fas fa-star"></i> Share Your Feedback</h3>
            <div class="star-rating" id="starRating" style="display: flex; gap: 8px; margin: 12px 0; justify-content: center;">
                <i class="far fa-star" data-rating="1" style="font-size: 2rem; cursor: pointer;"></i>
                <i class="far fa-star" data-rating="2" style="font-size: 2rem; cursor: pointer;"></i>
                <i class="far fa-star" data-rating="3" style="font-size: 2rem; cursor: pointer;"></i>
                <i class="far fa-star" data-rating="4" style="font-size: 2rem; cursor: pointer;"></i>
                <i class="far fa-star" data-rating="5" style="font-size: 2rem; cursor: pointer;"></i>
            </div>
            <input type="text" id="feedbackSubject" placeholder="Subject *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);">
            <textarea rows="4" id="feedbackMessage" placeholder="Your feedback helps us improve! *" style="width: 100%; margin: 12px 0; padding: 12px; border-radius: 30px; background: var(--surface-elevated); border: 1px solid var(--border-dim); color: var(--text-light);"></textarea>
            <button id="submitFeedbackBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Submit Feedback 🌙</button>
            <button id="closeFeedbackBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
        </div>
    `;
    document.body.appendChild(feedbackModal);
    
    document.getElementById('footerRequestBtn').addEventListener('click', (e) => {
        e.preventDefault();
        requestModal.style.display = 'flex';
    });
    document.getElementById('closeModalBtn').addEventListener('click', () => {
        requestModal.style.display = 'none';
    });
    document.getElementById('footerFeedbackBtn').addEventListener('click', (e) => {
        e.preventDefault();
        feedbackModal.style.display = 'flex';
    });
    document.getElementById('closeFeedbackBtn').addEventListener('click', () => {
        feedbackModal.style.display = 'none';
    });
    
    // Simple feedback star rating
    let selectedRating = 0;
    document.querySelectorAll('#starRating i').forEach(star => {
        star.addEventListener('click', () => {
            selectedRating = parseInt(star.dataset.rating);
            document.querySelectorAll('#starRating i').forEach((s, i) => {
                if (i < selectedRating) s.className = 'fas fa-star';
                else s.className = 'far fa-star';
            });
        });
    });
    
    document.getElementById('submitFeedbackBtn').addEventListener('click', async () => {
        const subject = document.getElementById('feedbackSubject').value.trim();
        const message = document.getElementById('feedbackMessage').value.trim();
        if (!subject || !message) { alert('Please fill in all fields'); return; }
        if (selectedRating === 0) { alert('Please select a rating'); return; }
        try {
            const res = await fetch('api/submit_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ rating: selectedRating, subject: subject, message: message })
            });
            const data = await res.json();
            if (data.success) {
                showToast('Thank you for your feedback! 🌙');
                feedbackModal.style.display = 'none';
                document.getElementById('feedbackSubject').value = '';
                document.getElementById('feedbackMessage').value = '';
                selectedRating = 0;
                document.querySelectorAll('#starRating i').forEach(s => s.className = 'far fa-star');
            } else {
                alert('Error submitting feedback');
            }
        } catch(e) { alert('Error'); }
    });
    
    document.getElementById('submitRequestBtn').addEventListener('click', async () => {
        const title = document.getElementById('dramaTitle').value.trim();
        if (!title) { alert('Please enter a movie title'); return; }
        try {
            const res = await fetch('api/submit_request.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title: title, description: document.getElementById('dramaDesc')?.value || '' })
            });
            const data = await res.json();
            if (data.success) {
                showToast(`🌙 Request received: "${title}"`);
                requestModal.style.display = 'none';
                document.getElementById('dramaTitle').value = '';
                document.getElementById('dramaDesc').value = '';
            } else {
                alert('Error submitting request');
            }
        } catch(e) { alert('Error'); }
    });
    
    window.onclick = (e) => {
        if (e.target === requestModal) requestModal.style.display = 'none';
        if (e.target === feedbackModal) feedbackModal.style.display = 'none';
    };
</script>
</body>
</html>