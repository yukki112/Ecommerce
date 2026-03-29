<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin access
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header("Location: ../login.php");
    exit();
}

$conn = getConnection();

// Get all stats from database
// Total users (excluding admin roles for regular users count)
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role NOT IN ('superadmin', 'admin', 'staff')");
$total_users = $result->fetch_assoc()['total'] ?? 0;

// Total movies (published)
$result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE status = 'published'");
$total_movies = $result->fetch_assoc()['total'] ?? 0;

// Total series (is_series = 1)
$result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE status = 'published' AND is_series = 1");
$total_series = $result->fetch_assoc()['total'] ?? 0;

// Total downloads (from download_logs)
$result = $conn->query("SELECT COUNT(*) as total FROM download_logs WHERE status = 'success'");
$total_downloads = $result->fetch_assoc()['total'] ?? 0;

// Total reviews (movie_reviews)
$result = $conn->query("SELECT COUNT(*) as total FROM movie_reviews WHERE status = 'approved'");
$total_reviews = $result->fetch_assoc()['total'] ?? 0;

// Pending comments
$result = $conn->query("SELECT COUNT(*) as total FROM post_comments WHERE status = 'pending'");
$pending_comments = $result->fetch_assoc()['total'] ?? 0;

// Total donations amount
$result = $conn->query("SELECT SUM(amount) as total FROM donations WHERE status = 'completed'");
$total_earnings = $result->fetch_assoc()['total'] ?? 0;

// Today's visitors (unique users active today)
$result = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM user_activity WHERE DATE(created_at) = CURDATE()");
$today_visitors = $result->fetch_assoc()['total'] ?? 0;

// Get new users this month
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND role NOT IN ('superadmin', 'admin', 'staff')");
$new_users_this_month = $result->fetch_assoc()['total'] ?? 0;

// Calculate user growth percentage
$result = $conn->query("SELECT 
    (SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())) as this_month,
    (SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))) as last_month");
$growth_data = $result->fetch_assoc();
$user_growth = 0;
if ($growth_data['last_month'] > 0) {
    $user_growth = round((($growth_data['this_month'] - $growth_data['last_month']) / $growth_data['last_month']) * 100);
}

// Get new movies this week
$result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
$new_movies_week = $result->fetch_assoc()['total'] ?? 0;

// Get download growth
$result = $conn->query("SELECT 
    (SELECT COUNT(*) FROM download_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)) as this_week,
    (SELECT COUNT(*) FROM download_logs WHERE created_at BETWEEN DATE_SUB(NOW(), INTERVAL 14 DAY) AND DATE_SUB(NOW(), INTERVAL 7 DAY)) as last_week");
$download_growth_data = $result->fetch_assoc();
$download_growth = 0;
if ($download_growth_data['last_week'] > 0) {
    $download_growth = round((($download_growth_data['this_week'] - $download_growth_data['last_week']) / $download_growth_data['last_week']) * 100);
}

// Get new reviews this week
$result = $conn->query("SELECT COUNT(*) as total FROM movie_reviews WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY) AND status = 'approved'");
$new_reviews_week = $result->fetch_assoc()['total'] ?? 0;

// Get top 5 trending movies by views
$top_movies = [];
$result = $conn->query("SELECT id, title, views, rating FROM movies WHERE status = 'published' ORDER BY views DESC, total_watches DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $top_movies[] = $row;
}

// Get recent activities
$recent_activities = [];
$result = $conn->query("SELECT a.*, u.username FROM user_activity a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_activities[] = $row;
}

$username = $_SESSION['fullname'] ?? 'Administrator';
$role = $_SESSION['role'] ?? 'admin';
$greeting = '';
$hour = date('H');
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 18) $greeting = 'Good Afternoon';
else $greeting = 'Good Evening';

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<main class="main-content">
    <!-- Enhanced Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Admin Dashboard</h1>
            <p>
                <i class="fas fa-calendar-alt"></i> 
                <?php echo date('l, F j, Y'); ?> 
                <i class="fas fa-clock"></i> 
                <?php echo date('h:i A'); ?>
                <i class="fas fa-moon"></i> 
                <?php echo $greeting; ?>, <?php echo htmlspecialchars($username); ?>
            </p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search anything..." id="globalSearch">
            </div>
            <div class="notification-btn" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge"><?php echo $pending_comments + $new_reviews_week; ?></span>
            </div>
            <div class="user-profile" id="userProfileBtn">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($username, 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($username); ?></div>
                    <div class="user-role">
                        <i class="fas fa-crown"></i>
                        <span><?php echo ucfirst($role); ?></span>
                    </div>
                </div>
                <i class="fas fa-chevron-down dropdown-icon"></i>
                <div class="profile-dropdown">
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="dropdown-item logout-item">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Welcome Banner - Enhanced -->
    <div class="welcome-banner">
        <div class="banner-content">
            <div class="banner-text">
                <div class="banner-greeting">
                    <i class="fas fa-star"></i>
                    <?php echo $greeting; ?>, <?php echo htmlspecialchars($username); ?>
                    <i class="fas fa-star"></i>
                </div>
                <h2>Welcome to your Lunar Command Center</h2>
                <p>Manage your cosmic empire from this dashboard. The moon is watching over your success.</p>
            </div>
            <div class="banner-stats">
                <div class="banner-stat">
                    <div class="banner-stat-value">+<?php echo $user_growth; ?>%</div>
                    <div class="banner-stat-label">Growth this month</div>
                </div>
                <div class="banner-stat">
                    <div class="banner-stat-value"><?php echo number_format($today_visitors); ?></div>
                    <div class="banner-stat-label">Visitors today</div>
                </div>
            </div>
        </div>
        <div class="banner-decoration">
            <i class="fas fa-moon"></i>
            <i class="fas fa-star"></i>
            <i class="fas fa-cloud-moon"></i>
        </div>
    </div>

    <!-- Stats Grid - Premium Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_users); ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> +<?php echo $user_growth; ?>% this month
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-film"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_movies); ?></div>
                <div class="stat-label">Total Movies</div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> +<?php echo $new_movies_week; ?> new this week
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-tv"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_series); ?></div>
                <div class="stat-label">TV Series</div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> Ongoing series
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-download"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_downloads); ?></div>
                <div class="stat-label">Total Downloads</div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> +<?php echo $download_growth; ?>% this week
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_reviews); ?></div>
                <div class="stat-label">Total Reviews</div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> +<?php echo $new_reviews_week; ?> new
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">₱<?php echo number_format($total_earnings); ?></div>
                <div class="stat-label">Total Donations</div>
                <div class="stat-trend positive">
                    <i class="fas fa-heart"></i> Community support
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Recent Activity -->
    <div class="dashboard-grid">
        <!-- Quick Actions Section -->
        <div class="quick-actions-card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                <span class="card-subtitle">Frequently used tools</span>
            </div>
            <div class="actions-grid">
                <a href="movies.php?action=add" class="action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add New Movie</span>
                </a>
                <a href="users.php" class="action-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Manage Users</span>
                </a>
                <a href="comments.php" class="action-btn">
                    <i class="fas fa-comment-dots"></i>
                    <span>Moderate Comments</span>
                    <?php if ($pending_comments > 0): ?>
                        <span class="action-badge"><?php echo $pending_comments; ?></span>
                    <?php endif; ?>
                </a>
                <a href="analytics.php" class="action-btn">
                    <i class="fas fa-chart-line"></i>
                    <span>View Analytics</span>
                </a>
                <a href="reports.php" class="action-btn">
                    <i class="fas fa-download"></i>
                    <span>View Reports</span>
                </a>
                <a href="cms.php" class="action-btn">
                    <i class="fas fa-edit"></i>
                    <span>Manage CMS</span>
                </a>
            </div>
        </div>

        <!-- Recent Activity Feed -->
        <div class="recent-activity-card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Recent Activity</h3>
                <a href="reports.php?tab=activity" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="activity-timeline">
                <?php if (count($recent_activities) > 0): ?>
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <?php 
                                $icon = 'fa-history';
                                if (strpos($activity['details'], 'added') !== false) $icon = 'fa-plus-circle';
                                elseif (strpos($activity['details'], 'deleted') !== false) $icon = 'fa-trash';
                                elseif (strpos($activity['details'], 'updated') !== false) $icon = 'fa-edit';
                                elseif (strpos($activity['details'], 'banned') !== false) $icon = 'fa-ban';
                                elseif ($activity['activity_type'] == 'login') $icon = 'fa-sign-in-alt';
                                elseif ($activity['activity_type'] == 'logout') $icon = 'fa-sign-out-alt';
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="activity-details">
                                <div class="activity-title">
                                    <?php 
                                    if ($activity['username']) {
                                        echo htmlspecialchars($activity['username']);
                                    } else {
                                        echo 'System';
                                    }
                                    ?>
                                </div>
                                <div class="activity-desc"><?php echo htmlspecialchars(substr($activity['details'] ?? 'No details', 0, 50)); ?></div>
                                <div class="activity-time">
                                    <?php 
                                    $time = strtotime($activity['created_at']);
                                    $now = time();
                                    $diff = $now - $time;
                                    
                                    if ($diff < 60) echo 'Just now';
                                    elseif ($diff < 3600) echo floor($diff / 60) . ' minutes ago';
                                    elseif ($diff < 86400) echo floor($diff / 3600) . ' hours ago';
                                    else echo date('M d, H:i', $time);
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-title">No recent activity</div>
                            <div class="activity-desc">Check back later for updates</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Movies Section -->
        <div class="top-movies-card">
            <div class="card-header">
                <h3><i class="fas fa-fire"></i> Trending Movies</h3>
                <a href="movies.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="movies-list">
                <?php if (count($top_movies) > 0): ?>
                    <?php $rank = 1; foreach ($top_movies as $movie): ?>
                        <div class="movie-item">
                            <div class="movie-rank"><?php echo $rank; ?></div>
                            <div class="movie-info">
                                <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                <div class="movie-stats"><?php echo number_format($movie['views']); ?> views total</div>
                            </div>
                            <div class="movie-rating">
                                <i class="fas fa-star"></i> <?php echo number_format($movie['rating'], 1); ?>
                            </div>
                        </div>
                    <?php $rank++; endforeach; ?>
                <?php else: ?>
                    <div class="movie-item">
                        <div class="movie-info">
                            <div class="movie-title">No movies available</div>
                            <div class="movie-stats">Add movies to see trends</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <style>
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, rgba(192, 185, 255, 0.12), rgba(168, 158, 255, 0.05));
            border-radius: 28px;
            padding: 1.8rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(192, 185, 255, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(192, 185, 255, 0.1), transparent);
            border-radius: 50%;
        }
        .banner-greeting {
            font-size: 0.85rem;
            color: #c0b9ff;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .banner-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .banner-text p {
            color: #9ca3af;
        }
        .banner-stats {
            display: flex;
            gap: 2rem;
        }
        .banner-stat {
            text-align: center;
        }
        .banner-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #c0b9ff;
        }
        .banner-stat-label {
            font-size: 0.7rem;
            color: #9ca3af;
        }
        .banner-decoration {
            font-size: 3rem;
            color: rgba(192, 185, 255, 0.2);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: rgba(18, 21, 30, 0.8);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid rgba(192, 185, 255, 0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #c0b9ff, #a89eff);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(192, 185, 255, 0.3);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        .stat-icon-wrapper {
            position: relative;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .stat-icon-bg {
            position: absolute;
            width: 100%;
            height: 100%;
            background: rgba(192, 185, 255, 0.15);
            border-radius: 20px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        .stat-icon-wrapper i {
            font-size: 1.8rem;
            color: #c0b9ff;
            position: relative;
            z-index: 1;
        }
        .stat-info {
            flex: 1;
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
        .stat-label {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-top: 4px;
        }
        .stat-trend {
            font-size: 0.7rem;
            margin-top: 6px;
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
        }
        .stat-trend.positive {
            background: rgba(76, 175, 80, 0.15);
            color: #4caf50;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        
        /* Cards */
        .quick-actions-card,
        .recent-activity-card,
        .top-movies-card {
            background: rgba(18, 21, 30, 0.8);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            border: 1px solid rgba(192, 185, 255, 0.15);
            overflow: hidden;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(192, 185, 255, 0.1);
        }
        .card-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-header h3 i {
            color: #c0b9ff;
        }
        .card-subtitle {
            font-size: 0.7rem;
            color: #9ca3af;
        }
        .view-all {
            font-size: 0.75rem;
            color: #c0b9ff;
            text-decoration: none;
            transition: all 0.2s;
        }
        .view-all:hover {
            opacity: 0.8;
        }
        
        /* Actions Grid */
        .actions-grid {
            padding: 1.2rem 1.5rem;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.8rem;
        }
        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 12px;
            background: rgba(192, 185, 255, 0.05);
            border-radius: 16px;
            color: #edeef2;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
        }
        .action-btn:hover {
            background: rgba(192, 185, 255, 0.12);
            transform: translateX(5px);
        }
        .action-btn i {
            width: 24px;
            color: #c0b9ff;
        }
        .action-btn span {
            flex: 1;
            font-size: 0.85rem;
        }
        .action-badge {
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        /* Activity Timeline */
        .activity-timeline {
            padding: 1rem 1.5rem;
            max-height: 380px;
            overflow-y: auto;
        }
        .activity-timeline::-webkit-scrollbar {
            width: 4px;
        }
        .activity-timeline::-webkit-scrollbar-track {
            background: rgba(192, 185, 255, 0.05);
            border-radius: 10px;
        }
        .activity-timeline::-webkit-scrollbar-thumb {
            background: #c0b9ff;
            border-radius: 10px;
        }
        .activity-item {
            display: flex;
            gap: 1rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(192, 185, 255, 0.08);
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .activity-icon {
            width: 36px;
            height: 36px;
            background: rgba(192, 185, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .activity-icon i {
            color: #c0b9ff;
            font-size: 0.9rem;
        }
        .activity-details {
            flex: 1;
        }
        .activity-title {
            font-size: 0.85rem;
            font-weight: 600;
        }
        .activity-desc {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 2px;
        }
        .activity-time {
            font-size: 0.7rem;
            color: #6b7280;
            margin-top: 4px;
        }
        
        /* Movies List */
        .movies-list {
            padding: 0.5rem 1.5rem 1rem;
        }
        .movie-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(192, 185, 255, 0.08);
        }
        .movie-item:last-child {
            border-bottom: none;
        }
        .movie-rank {
            width: 32px;
            height: 32px;
            background: rgba(192, 185, 255, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            color: #c0b9ff;
        }
        .movie-info {
            flex: 1;
        }
        .movie-title {
            font-size: 0.85rem;
            font-weight: 600;
        }
        .movie-stats {
            font-size: 0.7rem;
            color: #9ca3af;
            margin-top: 2px;
        }
        .movie-rating {
            font-size: 0.8rem;
            color: #ffc107;
        }
        
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .welcome-banner {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            .banner-stats {
                justify-content: center;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        // User Profile Dropdown
        const userProfileBtn = document.getElementById('userProfileBtn');
        if (userProfileBtn) {
            userProfileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                this.classList.toggle('active');
            });
            
            document.addEventListener('click', function() {
                if (userProfileBtn) userProfileBtn.classList.remove('active');
            });
        }
        
        // Notification Click
        const notificationBtn = document.getElementById('notificationBtn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', function() {
                alert('🔔 You have <?php echo $pending_comments + $new_reviews_week; ?> new notifications!\n\n- <?php echo $pending_comments; ?> pending comments\n- <?php echo $new_reviews_week; ?> new reviews');
            });
        }
        
        // Global Search
        const globalSearch = document.getElementById('globalSearch');
        if (globalSearch) {
            globalSearch.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    window.location.href = 'movies.php?search=' + encodeURIComponent(this.value);
                }
            });
        }
        
        // Add hover animation to stat cards
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</main>
<?php $conn->close(); ?>
</body>
</html>