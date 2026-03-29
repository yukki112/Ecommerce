<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin access
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header("Location: ../login.php");
    exit();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Monetization & Ads Management</h1>
            <p>
                <i class="fas fa-dollar-sign"></i> 
                Manage ad placements, revenue tracking, and monetization settings
                <i class="fas fa-chart-line"></i>
            </p>
        </div>
        <div class="header-actions">
            <button class="notification-btn" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
            <div class="user-profile" id="userProfileBtn">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['fullname'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Administrator'); ?></div>
                    <div class="user-role">
                        <i class="fas fa-crown"></i>
                        <span><?php echo ucfirst($_SESSION['role'] ?? 'admin'); ?></span>
                    </div>
                </div>
                <i class="fas fa-chevron-down dropdown-icon"></i>
                <div class="profile-dropdown">
                    <a href="profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                    <a href="settings.php" class="dropdown-item"><i class="fas fa-cog"></i> Settings</a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="dropdown-item logout-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Coming Soon Section -->
    <div class="coming-soon-container">
        <div class="coming-soon-card">
            <div class="coming-soon-icon">
                <i class="fas fa-chart-line"></i>
                <i class="fas fa-dollar-sign"></i>
                <i class="fas fa-ad"></i>
            </div>
            <h2>Monetization & Ads Management</h2>
            <p>This feature is currently under development and will be available soon!</p>
            <div class="feature-list">
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Ad placement management (header, sidebar, between content)</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Google AdSense integration</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Revenue tracking and analytics</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Premium subscription plans</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check-circle"></i>
                    <span>Sponsored content management</span>
                </div>
            </div>
            <div class="button-group">
                <a href="dashboard.php" class="btn-primary">
                    <i class="fas fa-tachometer-alt"></i> Back to Dashboard
                </a>
                <a href="movies.php" class="btn-secondary">
                    <i class="fas fa-film"></i> Manage Movies
                </a>
                <a href="analytics.php" class="btn-secondary">
                    <i class="fas fa-chart-line"></i> View Analytics
                </a>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: 30%;"></div>
                <span>Development Progress: 30%</span>
            </div>
        </div>
    </div>
</main>

<style>
/* Coming Soon Styles */
.coming-soon-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: calc(100vh - 200px);
    padding: 2rem;
}

.coming-soon-card {
    background: linear-gradient(135deg, rgba(18, 21, 30, 0.95), rgba(10, 12, 18, 0.9));
    backdrop-filter: blur(12px);
    border-radius: 40px;
    padding: 3rem;
    max-width: 700px;
    width: 100%;
    text-align: center;
    border: 1px solid rgba(192, 185, 255, 0.25);
    animation: fadeInUp 0.6s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.coming-soon-icon {
    margin-bottom: 2rem;
    position: relative;
    display: inline-flex;
    gap: 1rem;
}

.coming-soon-icon i {
    font-size: 3.5rem;
    color: #c0b9ff;
    animation: floatIcon 3s ease-in-out infinite;
}

.coming-soon-icon i:nth-child(1) { animation-delay: 0s; }
.coming-soon-icon i:nth-child(2) { animation-delay: 0.5s; }
.coming-soon-icon i:nth-child(3) { animation-delay: 1s; }

@keyframes floatIcon {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.coming-soon-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, #fff, #c0b9ff);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.coming-soon-card p {
    color: #9ca3af;
    margin-bottom: 2rem;
    font-size: 1rem;
}

.feature-list {
    text-align: left;
    margin-bottom: 2rem;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 20px;
}

.feature-item {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.8rem;
    color: #edeef2;
    font-size: 0.9rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.feature-item:last-child {
    border-bottom: none;
}

.feature-item i {
    color: #4caf50;
    font-size: 1rem;
}

.button-group {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
    margin-bottom: 2rem;
}

.btn-primary, .btn-secondary {
    padding: 0.8rem 1.5rem;
    border-radius: 40px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

.btn-secondary {
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    color: #c0b9ff;
}

.btn-secondary:hover {
    background: rgba(192, 185, 255, 0.2);
    transform: translateY(-2px);
}

.progress-bar {
    background: rgba(192, 185, 255, 0.1);
    border-radius: 30px;
    height: 8px;
    position: relative;
    margin-top: 1rem;
}

.progress-fill {
    background: linear-gradient(90deg, #c0b9ff, #a89eff);
    border-radius: 30px;
    height: 100%;
    transition: width 0.5s ease;
}

.progress-bar span {
    position: absolute;
    top: -25px;
    right: 0;
    font-size: 0.7rem;
    color: #9ca3af;
}

/* Responsive */
@media (max-width: 768px) {
    .coming-soon-card {
        padding: 2rem;
    }
    
    .coming-soon-card h2 {
        font-size: 1.5rem;
    }
    
    .button-group {
        flex-direction: column;
    }
    
    .btn-primary, .btn-secondary {
        justify-content: center;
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
        userProfileBtn?.classList.remove('active');
    });
}

// Notification
document.getElementById('notificationBtn')?.addEventListener('click', () => {
    alert('🔔 You have 3 new notifications!');
});
</script>


</body>
</html>