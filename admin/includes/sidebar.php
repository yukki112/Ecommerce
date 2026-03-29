<?php
// Include database connection
require_once '../config/database.php';

// Get database connection
$conn = getConnection();

$current_page = basename($_SERVER['PHP_SELF']);

// Get current user data for profile image
$user_profile_image = null;
$user_fullname = $_SESSION['fullname'] ?? 'Administrator';
$user_role = $_SESSION['role'] ?? 'admin';
$user_initial = strtoupper(substr($user_fullname, 0, 1));

if (isset($_SESSION['user_id'])) {
    $result = $conn->query("SELECT profile_image FROM users WHERE id = " . intval($_SESSION['user_id']));
    if ($result && $result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        $user_profile_image = $user_data['profile_image'] ?? null;
    }
}

// Get real statistics from database
$stats = [];
$stats['total_users'] = 0;
$stats['total_movies'] = 0;
$stats['total_downloads'] = 0;

// Safely get total users
$result = $conn->query("SELECT COUNT(*) as total FROM users");
if ($result) {
    $stats['total_users'] = $result->fetch_assoc()['total'] ?? 0;
}

// Safely get total published movies
$result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE status = 'published'");
if ($result) {
    $stats['total_movies'] = $result->fetch_assoc()['total'] ?? 0;
}

// Safely get total downloads
$result = $conn->query("SELECT SUM(download_count) as total FROM movies");
if ($result) {
    $stats['total_downloads'] = $result->fetch_assoc()['total'] ?? 0;
}

// Get new movies count (last 7 days)
$new_movies = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM movies WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
if ($result) {
    $new_movies = $result->fetch_assoc()['count'] ?? 0;
}

// Get new users count (last 7 days)
$new_users = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY) AND role NOT IN ('superadmin', 'admin', 'staff')");
if ($result) {
    $new_users = $result->fetch_assoc()['count'] ?? 0;
}

// Get pending comments count
$pending_comments = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM post_comments WHERE status = 'pending'");
if ($result) {
    $pending_comments = $result->fetch_assoc()['count'] ?? 0;
}

// Get pending reports count
$pending_reports = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM user_reports WHERE status = 'pending'");
if ($result) {
    $pending_reports = $result->fetch_assoc()['count'] ?? 0;
}

// Get weekly growth percentage
$weekly_growth = 0;
$result = $conn->query("SELECT 
    (SELECT COUNT(*) FROM user_activity WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)) as this_week,
    (SELECT COUNT(*) FROM user_activity WHERE created_at BETWEEN DATE_SUB(NOW(), INTERVAL 14 DAY) AND DATE_SUB(NOW(), INTERVAL 7 DAY)) as last_week
");
if ($result) {
    $growth_data = $result->fetch_assoc();
    if ($growth_data && $growth_data['last_week'] > 0) {
        $weekly_growth = round((($growth_data['this_week'] - $growth_data['last_week']) / $growth_data['last_week']) * 100);
    }
}

// Get user's last login time
$last_login_time = date('H:i');
if (isset($_SESSION['user_id'])) {
    $result = $conn->query("SELECT last_login FROM users WHERE id = " . intval($_SESSION['user_id']));
    if ($result && $result->num_rows > 0) {
        $last_login = $result->fetch_assoc()['last_login'];
        if ($last_login) {
            $last_login_time = date('H:i', strtotime($last_login));
        }
    }
}
?>
<style>
/* ============================================
   ULTRA PREMIUM SIDEBAR DESIGN
   LunarMovie - Cosmic Admin Experience
   ============================================ */

/* Base Sidebar Container */
.sidebar {
    width: 300px;
    background: radial-gradient(ellipse at 0% 0%, rgba(15, 18, 28, 0.98), rgba(8, 10, 16, 0.99));
    backdrop-filter: blur(24px);
    border-right: 1px solid rgba(192, 185, 255, 0.2);
    padding: 1.8rem 1.2rem;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
    transition: all 0.5s cubic-bezier(0.34, 1.2, 0.64, 1);
    z-index: 100;
    box-shadow: 
        8px 0 32px rgba(0, 0, 0, 0.4),
        inset -1px 0 0 rgba(192, 185, 255, 0.1);
}

body.light-theme .sidebar {
    background: radial-gradient(ellipse at 0% 0%, rgba(255, 255, 255, 0.98), rgba(255, 249, 240, 0.97));
    border-right-color: rgba(124, 58, 237, 0.15);
    box-shadow: 8px 0 32px rgba(0, 0, 0, 0.05);
}

/* Premium Scrollbar */
.sidebar::-webkit-scrollbar {
    width: 5px;
}
.sidebar::-webkit-scrollbar-track {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 10px;
    margin: 10px 0;
}
.sidebar::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #c0b9ff, #a89eff, #c0b9ff);
    border-radius: 10px;
    transition: all 0.3s;
}
.sidebar::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #d9c8ff, #c0b9ff);
}

/* ========== SIDEBAR HEADER ========== */
.sidebar-header {
    position: relative;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: none;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 0 0.5rem;
    position: relative;
}

.logo-glow {
    position: absolute;
    inset: -10px;
    background: radial-gradient(circle, rgba(192, 185, 255, 0.2), transparent);
    border-radius: 50%;
    opacity: 0;
    transition: opacity 0.5s;
    pointer-events: none;
}

.sidebar-logo:hover .logo-glow {
    opacity: 1;
}

.logo-icon {
    position: relative;
    width: 52px;
    height: 52px;
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.2), rgba(168, 158, 255, 0.1));
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(192, 185, 255, 0.3);
    transition: all 0.4s cubic-bezier(0.34, 1.2, 0.64, 1);
    animation: logoFloat 3s ease-in-out infinite;
}

@keyframes logoFloat {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-3px); }
}

.logo-icon img {
    width: 50px;
    height: 50px;
    object-fit: contain;
    filter: drop-shadow(0 0 8px rgba(192, 185, 255, 0.6));
}

.logo-icon::after {
    content: '';
    position: absolute;
    inset: -2px;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border-radius: 22px;
    opacity: 0;
    transition: opacity 0.3s;
    z-index: -1;
}

.sidebar-logo:hover .logo-icon::after {
    opacity: 0.2;
}

.logo-text {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 800;
    background: linear-gradient(135deg, #e8e2ff, #c0b9ff, #d9c8ff);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    letter-spacing: -0.5px;
    position: relative;
}

.logo-text::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, #c0b9ff, transparent);
    transition: width 0.4s ease;
}

.sidebar-logo:hover .logo-text::after {
    width: 100%;
}

.logo-badge {
    position: absolute;
    top: -8px;
    right: 10px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
    color: white;
    font-size: 0.6rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 30px;
    animation: badgePulse 2s infinite;
}

@keyframes badgePulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(255, 107, 107, 0); }
}

/* Decorative Line */
.sidebar-divider {
    margin: 1rem 0.5rem;
    position: relative;
    height: 2px;
    background: linear-gradient(90deg, transparent, rgba(192, 185, 255, 0.3), rgba(192, 185, 255, 0.6), rgba(192, 185, 255, 0.3), transparent);
}

/* ========== USER PROFILE CARD ========== */
.user-profile-card {
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.08), rgba(168, 158, 255, 0.03));
    border-radius: 28px;
    padding: 1rem;
    margin-bottom: 1.8rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    backdrop-filter: blur(8px);
    transition: all 0.4s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.user-profile-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(192, 185, 255, 0.1), transparent);
    transition: left 0.6s;
}

.user-profile-card:hover::before {
    left: 100%;
}

.user-profile-card:hover {
    transform: translateY(-3px);
    border-color: rgba(192, 185, 255, 0.4);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}

.profile-avatar {
    width: 52px;
    height: 52px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.3rem;
    color: #0a0c12;
    box-shadow: 0 4px 15px rgba(192, 185, 255, 0.3);
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 20px;
}

.profile-avatar .avatar-initial {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    font-weight: 700;
    font-size: 1.3rem;
    color: #0a0c12;
}

.profile-avatar::after {
    content: '';
    position: absolute;
    bottom: -2px;
    right: -2px;
    width: 14px;
    height: 14px;
    background: #4caf50;
    border-radius: 50%;
    border: 2px solid var(--bg-dark);
    animation: statusPulse 2s infinite;
}

@keyframes statusPulse {
    0%, 100% { transform: scale(0.9); opacity: 0.7; }
    50% { transform: scale(1.1); opacity: 1; }
}

.profile-info {
    flex: 1;
}

.profile-name {
    font-weight: 700;
    font-size: 0.95rem;
    letter-spacing: -0.2px;
}

.profile-role {
    font-size: 0.7rem;
    color: #c0b9ff;
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.profile-role i {
    font-size: 0.65rem;
}

.profile-stats {
    display: flex;
    justify-content: space-between;
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
}

.stat-item {
    text-align: center;
    flex: 1;
}

.stat-number {
    font-size: 1rem;
    font-weight: 700;
    color: #c0b9ff;
}

.stat-label {
    font-size: 0.6rem;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ========== NAVIGATION SECTIONS ========== */
.nav-section {
    margin-bottom: 1.2rem;
}

.nav-section-title {
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 2.5px;
    font-weight: 700;
    color: #9ca3af;
    padding: 0.8rem 0.8rem 0.6rem;
    display: flex;
    align-items: center;
    gap: 8px;
    position: relative;
}

.nav-section-title i {
    font-size: 0.7rem;
    color: #c0b9ff;
    animation: iconPulse 2s infinite;
}

@keyframes iconPulse {
    0%, 100% { opacity: 0.6; transform: scale(1); }
    50% { opacity: 1; transform: scale(1.1); }
}

.nav-section-title span {
    position: relative;
}

/* Navigation Items */
.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-nav li {
    margin-bottom: 0.2rem;
    position: relative;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    border-radius: 18px;
    color: #edeef2;
    text-decoration: none;
    transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
    font-size: 0.9rem;
    font-weight: 500;
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(4px);
}

body.light-theme .sidebar-nav a {
    color: #2c241a;
}

/* 3D Hover Effect */
.sidebar-nav a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, rgba(192, 185, 255, 0.12), transparent);
    transform: translateX(-100%);
    transition: transform 0.5s ease;
    z-index: -1;
}

.sidebar-nav a:hover::before {
    transform: translateX(0);
}

.sidebar-nav a i {
    width: 24px;
    font-size: 1.1rem;
    transition: all 0.3s cubic-bezier(0.34, 1.2, 0.64, 1);
    color: #c0b9ff;
    position: relative;
}

/* Icon Background Glow */
.sidebar-nav a i::after {
    content: '';
    position: absolute;
    inset: -4px;
    background: radial-gradient(circle, rgba(192, 185, 255, 0.3), transparent);
    border-radius: 50%;
    opacity: 0;
    transition: opacity 0.3s;
    z-index: -1;
}

.sidebar-nav a:hover i::after {
    opacity: 1;
}

.sidebar-nav a span {
    flex: 1;
    transition: transform 0.2s ease;
}

.sidebar-nav a:hover {
    background: rgba(192, 185, 255, 0.08);
    transform: translateX(6px);
    letter-spacing: 0.2px;
}

.sidebar-nav a:hover i {
    transform: scale(1.15) rotate(3deg);
    color: #e8e2ff;
    text-shadow: 0 0 8px rgba(192, 185, 255, 0.5);
}

/* Active State with Ripple Effect */
.sidebar-nav a.active {
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.18), rgba(168, 158, 255, 0.08));
    border-left: 3px solid #c0b9ff;
    box-shadow: 0 4px 12px rgba(192, 185, 255, 0.15);
    position: relative;
}

.sidebar-nav a.active::after {
    content: '';
    position: absolute;
    right: 0;
    top: 0;
    width: 30px;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(192, 185, 255, 0.1));
    border-radius: 0 18px 18px 0;
}

.sidebar-nav a.active i {
    color: #e8e2ff;
    text-shadow: 0 0 12px rgba(192, 185, 255, 0.6);
    transform: scale(1.05);
}

body.light-theme .sidebar-nav a.active {
    background: linear-gradient(135deg, rgba(124, 58, 237, 0.12), rgba(155, 109, 255, 0.06));
    border-left-color: #7c3aed;
}

/* Premium Badges */
.nav-badge {
    margin-left: auto;
    padding: 4px 10px;
    border-radius: 40px;
    font-size: 0.7rem;
    font-weight: 700;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.nav-badge::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s;
}

.nav-badge:hover::before {
    left: 100%;
}

.nav-badge.default {
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.25), rgba(168, 158, 255, 0.15));
    color: #c0b9ff;
}

.nav-badge.hot {
    background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
    color: white;
    animation: hotPulse 1.5s infinite;
    box-shadow: 0 2px 8px rgba(255, 107, 107, 0.4);
}

@keyframes hotPulse {
    0%, 100% { transform: scale(0.95); opacity: 0.9; }
    50% { transform: scale(1.05); opacity: 1; }
}

.nav-badge.new {
    background: linear-gradient(135deg, #4caf50, #6fbf6f);
    color: white;
    animation: newGlow 2s infinite;
}

@keyframes newGlow {
    0%, 100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(76, 175, 80, 0); }
}

.nav-badge.trending {
    background: linear-gradient(135deg, #ff9800, #ffb74d);
    color: white;
}

/* ========== SIDEBAR FOOTER ========== */
.sidebar-footer {
    margin-top: 2rem;
    padding-top: 1.2rem;
    border-top: 1px solid rgba(192, 185, 255, 0.15);
    position: relative;
}

.sidebar-footer::before {
    content: '';
    position: absolute;
    top: -1px;
    left: 20%;
    width: 60%;
    height: 2px;
    background: linear-gradient(90deg, transparent, #c0b9ff, #a89eff, transparent);
}

.footer-status-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 8px;
    border-radius: 20px;
    background: rgba(192, 185, 255, 0.05);
    transition: all 0.3s;
}

.footer-status-card:hover {
    background: rgba(192, 185, 255, 0.1);
}

.status-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
}

.status-dot {
    width: 10px;
    height: 10px;
    background: #4caf50;
    border-radius: 50%;
    box-shadow: 0 0 8px #4caf50;
    animation: dotPulse 2s infinite;
}

@keyframes dotPulse {
    0%, 100% { opacity: 0.5; transform: scale(0.8); }
    50% { opacity: 1; transform: scale(1.2); }
}

.status-text {
    font-size: 0.7rem;
    font-weight: 500;
    color: #9ca3af;
}

.status-time {
    font-size: 0.65rem;
    color: #c0b9ff;
    font-family: monospace;
}

.version-info {
    text-align: center;
    margin-top: 1rem;
    font-size: 0.65rem;
    color: #6b7280;
    letter-spacing: 0.5px;
}

/* ========== MOBILE RESPONSIVE ========== */
.mobile-menu-btn {
    display: none;
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1001;
    background: linear-gradient(135deg, rgba(18, 21, 30, 0.95), rgba(10, 12, 18, 0.95));
    backdrop-filter: blur(12px);
    border: 1px solid rgba(192, 185, 255, 0.3);
    border-radius: 20px;
    width: 48px;
    height: 48px;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.3rem;
    color: #c0b9ff;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.mobile-menu-btn:hover {
    transform: scale(1.05);
    border-color: #c0b9ff;
    box-shadow: 0 6px 20px rgba(192, 185, 255, 0.2);
}

.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(6px);
    z-index: 99;
    transition: all 0.3s ease;
}

@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        position: fixed;
        z-index: 1000;
        width: 300px;
        box-shadow: none;
    }
    .sidebar.open {
        transform: translateX(0);
        box-shadow: 8px 0 40px rgba(0, 0, 0, 0.5);
    }
    .mobile-menu-btn {
        display: flex;
    }
    .sidebar-overlay.active {
        display: block;
    }
}
</style>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" id="mobileMenuBtn">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="mainSidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <div class="logo-icon">
                <div class="logo-glow"></div>
                <img src="../assets/images/logo2.png" alt="LunarMovie" onerror="this.src='https://placehold.co/32x32/c0b9ff/0a0c12?text=🌙'">
            </div>
            <div class="logo-text">
                LunarMovie
            </div>
        </div>
        <div class="sidebar-divider"></div>
    </div>

    <!-- Enhanced User Profile Card with Profile Image -->
    <div class="user-profile-card" onclick="window.location.href='profile.php'">
        <div class="profile-header">
            <div class="profile-avatar">
                <?php if ($user_profile_image && file_exists('../' . $user_profile_image)): ?>
                    <img src="../<?php echo $user_profile_image; ?>" alt="<?php echo htmlspecialchars($user_fullname); ?>">
                <?php else: ?>
                    <div class="avatar-initial">
                        <?php echo $user_initial; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <div class="profile-name"><?php echo htmlspecialchars($user_fullname); ?></div>
                <div class="profile-role">
                    <i class="fas fa-crown"></i>
                    <span><?php echo ucfirst($user_role); ?></span>
                </div>
            </div>
            <i class="fas fa-chevron-right" style="color: #c0b9ff; font-size: 0.8rem; opacity: 0.6;"></i>
        </div>
        <div class="profile-stats">
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">Users</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($stats['total_movies']); ?></div>
                <div class="stat-label">Movies</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['total_downloads'] > 1000 ? number_format($stats['total_downloads'] / 1000, 1) . 'k' : number_format($stats['total_downloads']); ?></div>
                <div class="stat-label">Downloads</div>
            </div>
        </div>
    </div>

    <ul class="sidebar-nav">
        <!-- MAIN SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-moon"></i>
                <span>MAIN</span>
            </div>
            <li>
                <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                    <span class="nav-badge default">Live</span>
                </a>
            </li>
        </div>

        <!-- CONTENT SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-film"></i>
                <span>CONTENT</span>
            </div>
            <li>
                <a href="movies.php" class="<?php echo $current_page == 'movies.php' ? 'active' : ''; ?>">
                    <i class="fas fa-film"></i>
                    <span>Movie Management</span>
                    <?php if ($new_movies > 0): ?>
                        <span class="nav-badge new">+<?php echo $new_movies; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="categories.php" class="<?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i>
                    <span>Category / Genre</span>
                </a>
            </li>
            <li>
                <a href="downloads.php" class="<?php echo $current_page == 'downloads.php' ? 'active' : ''; ?>">
                    <i class="fas fa-download"></i>
                    <span>Download Management</span>
                </a>
            </li>
            <li>
                <a href="cms.php" class="<?php echo $current_page == 'cms.php' ? 'active' : ''; ?>">
                    <i class="fas fa-edit"></i>
                    <span>Content Management (CMS)</span>
                </a>
            </li>
        </div>

        <!-- COMMUNITY SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-users"></i>
                <span>COMMUNITY</span>
            </div>
            <li>
                <a href="users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>User Management</span>
                    <?php if ($new_users > 0): ?>
                        <span class="nav-badge default">+<?php echo $new_users; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="comments.php" class="<?php echo $current_page == 'comments.php' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i>
                    <span>Comment / Review</span>
                    <?php if ($pending_comments > 0): ?>
                        <span class="nav-badge hot"><?php echo $pending_comments; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </div>

        <!-- ANALYTICS SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-chart-line"></i>
                <span>ANALYTICS</span>
            </div>
            <li>
                <a href="analytics.php" class="<?php echo $current_page == 'analytics.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Analytics</span>
                    <?php if ($weekly_growth > 0): ?>
                        <span class="nav-badge trending">+<?php echo $weekly_growth; ?>%</span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Reports & Logs</span>
                    <?php if ($pending_reports > 0): ?>
                        <span class="nav-badge hot"><?php echo $pending_reports; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </div>

        <!-- MONETIZATION SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-dollar-sign"></i>
                <span>MONETIZATION</span>
            </div>
            <li>
                <a href="monetization.php" class="<?php echo $current_page == 'monetization.php' ? 'active' : ''; ?>">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Monetization / Ads</span>
                    <span class="nav-badge new">Beta</span>
                </a>
            </li>
        </div>

        <!-- ADMINISTRATION SECTION -->
        <div class="nav-section">
            <div class="nav-section-title">
                <i class="fas fa-shield-alt"></i>
                <span>ADMINISTRATION</span>
            </div>
            <li>
                <a href="permissions.php" class="<?php echo $current_page == 'permissions.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shield-alt"></i>
                    <span>Admin Roles & Permissions</span>
                </a>
            </li>
            <li>
                <a href="settings.php" class="<?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-circle"></i>
                    <span>Profile</span>
                </a>
            </li>
        </div>
    </ul>

    <!-- Enhanced Sidebar Footer with Real Data -->
    <div class="sidebar-footer">
        <div class="footer-status-card">
            <div class="status-indicator">
                <span class="status-dot"></span>
                <span class="status-text">Active Session</span>
            </div>
            <div class="status-time">
                <i class="fas fa-clock"></i> <?php echo $last_login_time; ?>
            </div>
        </div>
        <div class="version-info">
            <i class="fas fa-code-branch"></i> LunarMovie v2.0 | Cosmic Admin
        </div>
    </div>
</aside>

<script>
// Enhanced Mobile Sidebar Functionality with Smooth Animations
document.addEventListener('DOMContentLoaded', function() {
    const mobileBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('mainSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('open');
            document.body.style.overflow = '';
        }
        if (overlay) overlay.classList.remove('active');
    }
    
    function openSidebar() {
        if (sidebar) {
            sidebar.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        if (overlay) overlay.classList.add('active');
    }
    
    if (mobileBtn) {
        mobileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }
    
    // Close on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });
    
    // Close on window resize if screen becomes larger
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && sidebar && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });
    
    // Close when clicking a link on mobile
    const sidebarLinks = document.querySelectorAll('.sidebar-nav a');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                closeSidebar();
            }
        });
    });
    
    // Active link ripple effect
    const activeLink = document.querySelector('.sidebar-nav a.active');
    if (activeLink) {
        activeLink.style.position = 'relative';
    }
    
    // Add hover sound effect class (optional visual feedback)
    const navItems = document.querySelectorAll('.sidebar-nav a');
    navItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s cubic-bezier(0.34, 1.2, 0.64, 1)';
        });
    });
});
</script>