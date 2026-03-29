<?php
// Increase PHP limits
ini_set('max_execution_time', '300');
ini_set('memory_limit', '512M');

session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin access
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header("Location: ../login.php");
    exit();
}

include 'includes/header.php';
include 'includes/sidebar.php';

$conn = getConnection();
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Analytics Dashboard</h1>
            <p>
                <i class="fas fa-chart-line"></i> 
                AI-Powered Insights & Analytics with Machine Learning
                <i class="fas fa-brain"></i>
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

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Analyzing data with AI...</p>
        </div>
    </div>

    <!-- AI Insights Banner -->
    <div class="ai-insights-banner" id="aiInsightsBanner">
        <div class="ai-icon">
            <i class="fas fa-brain"></i>
        </div>
        <div class="ai-content">
            <h3>AI Insights</h3>
            <div id="aiInsightsList">
                <div class="loading-text">Loading AI insights...</div>
            </div>
        </div>
        <button class="refresh-ai" onclick="refreshAIAnalytics()">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid" id="statsGrid">
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Total Users</div>
                <div class="stat-trend">All time</div>
            </div>
        </div>
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Active Users (30d)</div>
                <div class="stat-trend positive">Active</div>
            </div>
        </div>
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-film"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Total Movies</div>
                <div class="stat-trend">+Series</div>
            </div>
        </div>
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Total Views</div>
                <div class="stat-trend positive">All time</div>
            </div>
        </div>
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-play-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Total Watches</div>
                <div class="stat-trend">Completed streams</div>
            </div>
        </div>
        <div class="stat-card loading">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-download"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value">--</div>
                <div class="stat-label">Total Downloads</div>
                <div class="stat-trend">All time</div>
            </div>
        </div>
    </div>

    <!-- Today's Stats Row -->
    <div class="today-stats">
        <div class="today-card">
            <i class="fas fa-chart-line"></i>
            <div class="today-info">
                <span class="today-label">Today's Views</span>
                <span class="today-value" id="todayViews">--</span>
            </div>
        </div>
        <div class="today-card">
            <i class="fas fa-user-clock"></i>
            <div class="today-info">
                <span class="today-label">Active Users Today</span>
                <span class="today-value" id="todayActive">--</span>
            </div>
        </div>
        <div class="today-card">
            <i class="fas fa-chart-simple"></i>
            <div class="today-info">
                <span class="today-label">Avg. Daily Views (30d)</span>
                <span class="today-value" id="avgDailyViews">--</span>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Daily Traffic (Last 30 Days)</h3>
                <div class="chart-controls">
                    <button class="chart-btn active" data-chart="views">Views</button>
                    <button class="chart-btn" data-chart="users">Unique Users</button>
                </div>
            </div>
            <canvas id="trafficChart" width="400" height="200"></canvas>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Daily Active Users Trend</h3>
            </div>
            <canvas id="activeUsersChart" width="400" height="200"></canvas>
        </div>
    </div>

    <div class="charts-row">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-clock"></i> Hourly Activity Pattern</h3>
                <p class="chart-subtitle">Peak viewing hours analysis</p>
            </div>
            <canvas id="hourlyChart" width="400" height="200"></canvas>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-tags"></i> Content by Category</h3>
            </div>
            <canvas id="categoryChart" width="400" height="200"></canvas>
        </div>
    </div>

    <!-- Popular Movies Section -->
    <div class="popular-section">
        <div class="section-header">
            <h3><i class="fas fa-fire"></i> Most Popular Movies</h3>
            <span class="section-info">Based on views, watches, and downloads</span>
        </div>
        <div class="popular-grid" id="popularGrid">
            <div class="loading-text">Loading popular movies...</div>
        </div>
    </div>

    <!-- AI Predictions Section -->
    <div class="predictions-section">
        <div class="section-header">
            <h3><i class="fas fa-chart-line"></i> AI Predictions & Forecast</h3>
            <span class="section-info">7-day view predictions with machine learning</span>
        </div>
        <div class="predictions-card">
            <div class="confidence-meter" id="confidenceMeter">
                <span>Confidence Score: --</span>
                <div class="confidence-bar">
                    <div class="confidence-fill" style="width: 0%"></div>
                </div>
            </div>
            <div class="predictions-grid" id="predictionsGrid">
                <div class="loading-text">Calculating predictions...</div>
            </div>
        </div>
    </div>

    <!-- User Segments Section -->
    <div class="segments-section">
        <div class="section-header">
            <h3><i class="fas fa-users"></i> User Behavior Segments</h3>
            <span class="section-info">K-Means clustering analysis</span>
        </div>
        <div class="segments-grid" id="segmentsGrid">
            <div class="loading-text">Analyzing user behavior...</div>
        </div>
    </div>

    <!-- Anomaly Detection Section -->
    <div class="anomaly-section">
        <div class="section-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Anomaly Detection</h3>
            <span class="section-info">Unusual activity patterns</span>
        </div>
        <div class="anomaly-list" id="anomalyList">
            <div class="loading-text">Scanning for anomalies...</div>
        </div>
    </div>
</main>

<style>
/* ============================================
   ANALYTICS DASHBOARD STYLES
   ============================================ */

/* Loading Overlay */
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.9);
    backdrop-filter: blur(8px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    transition: opacity 0.3s;
}

.loading-overlay.hide {
    opacity: 0;
    pointer-events: none;
}

.loading-spinner {
    text-align: center;
}

.loading-spinner i {
    font-size: 3rem;
    color: #c0b9ff;
    margin-bottom: 1rem;
}

.loading-spinner p {
    color: #edeef2;
    font-size: 1rem;
}

/* AI Insights Banner */
.ai-insights-banner {
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.2), rgba(192, 185, 255, 0.05));
    border-radius: 28px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    border: 1px solid rgba(192, 185, 255, 0.3);
    position: relative;
    overflow: hidden;
}

.ai-insights-banner::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, #c0b9ff, #a89eff);
}

.ai-icon {
    width: 60px;
    height: 60px;
    background: rgba(192, 185, 255, 0.2);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.ai-icon i {
    font-size: 2rem;
    color: #c0b9ff;
}

.ai-content {
    flex: 1;
}

.ai-content h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.ai-content p {
    font-size: 0.85rem;
    color: #edeef2;
    margin: 0.25rem 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.ai-content p i {
    color: #c0b9ff;
}

.refresh-ai {
    background: rgba(192, 185, 255, 0.15);
    border: 1px solid rgba(192, 185, 255, 0.3);
    color: #c0b9ff;
    padding: 0.6rem 1.2rem;
    border-radius: 40px;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.refresh-ai:hover {
    background: rgba(192, 185, 255, 0.25);
    transform: translateY(-2px);
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: linear-gradient(135deg, rgba(18, 21, 30, 0.9), rgba(10, 12, 18, 0.85));
    backdrop-filter: blur(12px);
    border-radius: 28px;
    padding: 1.5rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    transition: all 0.4s;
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
    transform: translateY(-6px);
    border-color: rgba(192, 185, 255, 0.3);
}

.stat-icon-wrapper {
    position: relative;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle, rgba(192, 185, 255, 0.2), rgba(168, 158, 255, 0.05));
    border-radius: 20px;
    animation: statPulse 3s ease-in-out infinite;
}

@keyframes statPulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

.stat-icon-wrapper i {
    font-size: 2rem;
    color: #c0b9ff;
    position: relative;
    z-index: 1;
}

.stat-info {
    flex: 1;
}

.stat-value {
    font-size: 2rem;
    font-weight: 800;
    font-family: 'Playfair Display', serif;
    background: linear-gradient(135deg, #fff, #c0b9ff);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    line-height: 1.2;
}

.stat-label {
    font-size: 0.8rem;
    color: #9ca3af;
    margin-top: 4px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.stat-trend {
    font-size: 0.7rem;
    margin-top: 8px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 30px;
    background: rgba(192, 185, 255, 0.1);
}

.stat-trend.positive {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

/* Today Stats */
.today-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.today-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 1.2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.today-card i {
    font-size: 2rem;
    color: #c0b9ff;
}

.today-info {
    flex: 1;
}

.today-label {
    display: block;
    font-size: 0.75rem;
    color: #9ca3af;
    margin-bottom: 4px;
}

.today-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #edeef2;
}

/* Charts Row */
.charts-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.chart-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.chart-header {
    margin-bottom: 1.2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.chart-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
}

.chart-subtitle {
    font-size: 0.7rem;
    color: #9ca3af;
}

.chart-controls {
    display: flex;
    gap: 0.5rem;
}

.chart-btn {
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.7rem;
    cursor: pointer;
    transition: all 0.2s;
    color: #9ca3af;
}

.chart-btn.active {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
    border-color: transparent;
}

.chart-btn:hover:not(.active) {
    background: rgba(192, 185, 255, 0.2);
}

canvas {
    max-height: 250px;
    width: 100%;
}

/* Popular Section */
.popular-section {
    margin-bottom: 2rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.section-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
}

.section-info {
    font-size: 0.8rem;
    color: #9ca3af;
}

.popular-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
}

.popular-item {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    padding: 1rem;
    display: flex;
    gap: 1rem;
    align-items: center;
    transition: all 0.3s;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.popular-item:hover {
    transform: translateX(5px);
    border-color: rgba(192, 185, 255, 0.3);
}

.popular-rank {
    width: 40px;
    height: 40px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
    color: #c0b9ff;
}

.popular-info {
    flex: 1;
}

.popular-title {
    font-weight: 600;
    margin-bottom: 4px;
    font-size: 0.9rem;
}

.popular-stats {
    display: flex;
    gap: 1rem;
    font-size: 0.7rem;
    color: #9ca3af;
}

.popular-stats i {
    margin-right: 3px;
}

.popular-rating {
    color: #ffc107;
}

/* Predictions Section */
.predictions-section {
    margin-bottom: 2rem;
}

.predictions-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 1.5rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.confidence-meter {
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.confidence-meter span {
    font-size: 0.85rem;
    color: #9ca3af;
    display: block;
    margin-bottom: 0.5rem;
}

.confidence-bar {
    height: 8px;
    background: rgba(192, 185, 255, 0.2);
    border-radius: 10px;
    overflow: hidden;
}

.confidence-fill {
    height: 100%;
    background: linear-gradient(90deg, #c0b9ff, #a89eff);
    border-radius: 10px;
    transition: width 0.5s;
}

.predictions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
}

.prediction-item {
    text-align: center;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 16px;
}

.prediction-date {
    font-size: 0.7rem;
    color: #9ca3af;
    margin-bottom: 0.5rem;
}

.prediction-value {
    font-size: 1.2rem;
    font-weight: 700;
    color: #c0b9ff;
}

/* Segments Section */
.segments-section {
    margin-bottom: 2rem;
}

.segments-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.segment-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    padding: 1.2rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    transition: all 0.3s;
}

.segment-card:hover {
    transform: translateY(-3px);
}

.segment-name {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.segment-count {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0.5rem 0;
}

.segment-avg {
    font-size: 0.75rem;
    color: #9ca3af;
}

/* Anomaly Section */
.anomaly-section {
    margin-bottom: 2rem;
}

.anomaly-list {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 1rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.anomaly-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    transition: all 0.2s;
}

.anomaly-item:last-child {
    border-bottom: none;
}

.anomaly-item:hover {
    background: rgba(192, 185, 255, 0.05);
}

.anomaly-date {
    font-weight: 500;
}

.anomaly-count {
    color: #ff6b6b;
    font-weight: 600;
}

.anomaly-warning {
    color: #ffc107;
    font-size: 0.7rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

.loading-text {
    text-align: center;
    padding: 2rem;
    color: #9ca3af;
}

@media (max-width: 1024px) {
    .charts-row {
        grid-template-columns: 1fr;
    }
    .today-stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
    .ai-insights-banner {
        flex-direction: column;
        text-align: center;
    }
    .popular-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Global chart instances
let trafficChart = null;
let activeUsersChart = null;
let hourlyChart = null;
let categoryChart = null;

// Chart colors
const chartColors = {
    primary: '#c0b9ff',
    secondary: '#a89eff',
    success: '#4caf50',
    warning: '#ff9800',
    danger: '#ff6b6b',
    info: '#17a2b8'
};

// Load all analytics data
async function loadAnalytics() {
    showLoading(true);
    
    try {
        const response = await fetch('api/analytics_api.php?action=dashboard');
        const data = await response.json();
        
        if (data.success) {
            updateStats(data.stats);
            updateTodayStats(data.stats);
            updateTrafficChart(data.traffic);
            updateActiveUsersChart(data.daily_active);
            updateHourlyChart(data.hourly_activity);
            updateCategoryChart(data.categories);
            updatePopularMovies(data.popular_movies);
            
            // Load ML predictions
            loadMLPredictions();
        } else {
            console.error('Failed to load analytics:', data);
        }
    } catch (error) {
        console.error('Error loading analytics:', error);
    }
    
    showLoading(false);
}

// Load ML predictions
async function loadMLPredictions() {
    try {
        const response = await fetch('api/analytics_api.php?action=predictions');
        const data = await response.json();
        
        if (data.success) {
            updateAIInsights(data.ai_insights);
            updatePredictions(data.predictions);
            updateUserSegments(data.user_segments);
            updateAnomalies(data.anomalies);
            updateConfidence(data.predictions?.confidence);
        }
    } catch (error) {
        console.error('Error loading ML predictions:', error);
    }
}

// Refresh AI Analytics
async function refreshAIAnalytics() {
    showLoading(true);
    await loadMLPredictions();
    showLoading(false);
}

// Update stats cards
function updateStats(stats) {
    document.querySelectorAll('.stat-card').forEach((card, index) => {
        card.classList.remove('loading');
    });
    
    document.getElementById('totalUsers')?.remove();
    // Update using existing DOM elements
    const statValues = document.querySelectorAll('.stat-value');
    if (statValues.length >= 6) {
        statValues[0].textContent = formatNumber(stats.total_users);
        statValues[1].textContent = formatNumber(stats.active_users);
        statValues[2].textContent = formatNumber(stats.total_movies);
        statValues[3].textContent = formatNumber(stats.total_views);
        statValues[4].textContent = formatNumber(stats.total_watches);
        statValues[5].textContent = formatNumber(stats.total_downloads);
    }
}

// Update today stats
function updateTodayStats(stats) {
    document.getElementById('todayViews').textContent = formatNumber(stats.today_views);
    document.getElementById('todayActive').textContent = formatNumber(stats.today_active_users);
    
    // Calculate average daily views
    if (stats.total_views && stats.total_views > 0) {
        const avg = Math.round(stats.total_views / 30);
        document.getElementById('avgDailyViews').textContent = formatNumber(avg);
    }
}

// Update traffic chart
function updateTrafficChart(traffic) {
    const ctx = document.getElementById('trafficChart').getContext('2d');
    const dates = traffic.map(t => t.date.slice(5));
    const views = traffic.map(t => t.views);
    const users = traffic.map(t => t.unique_users);
    
    if (trafficChart) {
        trafficChart.destroy();
    }
    
    trafficChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Views',
                data: views,
                borderColor: chartColors.primary,
                backgroundColor: 'rgba(192, 185, 255, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: { color: '#edeef2' }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(192, 185, 255, 0.1)' },
                    ticks: { color: '#9ca3af' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#9ca3af', maxRotation: 45, minRotation: 45 }
                }
            }
        }
    });
    
    // Add chart toggle functionality
    document.querySelectorAll('[data-chart="users"]').forEach(btn => {
        btn.onclick = () => {
            trafficChart.data.datasets[0].data = users;
            trafficChart.data.datasets[0].label = 'Unique Users';
            trafficChart.update();
            btn.classList.add('active');
            document.querySelector('[data-chart="views"]').classList.remove('active');
        };
    });
    
    document.querySelectorAll('[data-chart="views"]').forEach(btn => {
        btn.onclick = () => {
            trafficChart.data.datasets[0].data = views;
            trafficChart.data.datasets[0].label = 'Views';
            trafficChart.update();
            btn.classList.add('active');
            document.querySelector('[data-chart="users"]').classList.remove('active');
        };
    });
}

// Update active users chart
function updateActiveUsersChart(dailyActive) {
    const ctx = document.getElementById('activeUsersChart').getContext('2d');
    const dates = dailyActive.map(d => d.date.slice(5));
    const users = dailyActive.map(d => d.active_users);
    
    if (activeUsersChart) {
        activeUsersChart.destroy();
    }
    
    activeUsersChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: dates,
            datasets: [{
                label: 'Active Users',
                data: users,
                backgroundColor: 'rgba(192, 185, 255, 0.6)',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: { color: '#edeef2' }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(192, 185, 255, 0.1)' },
                    ticks: { color: '#9ca3af' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#9ca3af', maxRotation: 45, minRotation: 45 }
                }
            }
        }
    });
}

// Update hourly chart
function updateHourlyChart(hourlyActivity) {
    const ctx = document.getElementById('hourlyChart').getContext('2d');
    const hours = hourlyActivity.map(h => `${h.hour}:00`);
    const counts = hourlyActivity.map(h => h.activity_count);
    
    if (hourlyChart) {
        hourlyChart.destroy();
    }
    
    hourlyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: hours,
            datasets: [{
                label: 'Activity Count',
                data: counts,
                borderColor: chartColors.warning,
                backgroundColor: 'rgba(255, 152, 0, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: chartColors.warning
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: { color: '#edeef2' }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(192, 185, 255, 0.1)' },
                    ticks: { color: '#9ca3af' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#9ca3af' }
                }
            }
        }
    });
}

// Update category chart
function updateCategoryChart(categories) {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    const names = categories.map(c => c.name);
    const counts = categories.map(c => c.count);
    
    if (categoryChart) {
        categoryChart.destroy();
    }
    
    categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: names,
            datasets: [{
                data: counts,
                backgroundColor: [
                    '#ff4757', '#1e90ff', '#ffa502', '#a29bfe', 
                    '#6c5ce7', '#ff6b81', '#00cec9', '#e84393',
                    '#9b59b6', '#f1c40f', '#3498db', '#2c3e50'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { color: '#edeef2', font: { size: 10 } }
                }
            }
        }
    });
}

// Update popular movies
function updatePopularMovies(movies) {
    const grid = document.getElementById('popularGrid');
    
    if (!movies || movies.length === 0) {
        grid.innerHTML = '<div class="loading-text">No data available</div>';
        return;
    }
    
    grid.innerHTML = movies.map((movie, index) => `
        <div class="popular-item" onclick="window.location.href='movies.php?edit=${movie.id}'">
            <div class="popular-rank">#${index + 1}</div>
            <div class="popular-info">
                <div class="popular-title">${escapeHtml(movie.title)}</div>
                <div class="popular-stats">
                    <span><i class="fas fa-eye"></i> ${formatNumber(movie.views)}</span>
                    <span><i class="fas fa-play"></i> ${formatNumber(movie.total_watches)}</span>
                    <span><i class="fas fa-download"></i> ${formatNumber(movie.total_downloads)}</span>
                    <span class="popular-rating"><i class="fas fa-star"></i> ${movie.rating || 'N/A'}</span>
                </div>
            </div>
        </div>
    `).join('');
}

// Update AI insights
function updateAIInsights(insights) {
    const container = document.getElementById('aiInsightsList');
    
    if (!insights || insights.length === 0) {
        container.innerHTML = '<p><i class="fas fa-info-circle"></i> No insights available</p>';
        return;
    }
    
    container.innerHTML = insights.map(insight => `
        <p><i class="fas fa-chart-line"></i> ${escapeHtml(insight)}</p>
    `).join('');
}

// Update predictions
function updatePredictions(predictions) {
    const grid = document.getElementById('predictionsGrid');
    
    if (!predictions || !predictions.predictions || predictions.predictions.length === 0) {
        grid.innerHTML = '<div class="loading-text">No predictions available</div>';
        return;
    }
    
    grid.innerHTML = predictions.predictions.map(pred => `
        <div class="prediction-item">
            <div class="prediction-date">${pred.date}</div>
            <div class="prediction-value">${formatNumber(pred.predicted_views)} views</div>
        </div>
    `).join('');
}

// Update confidence meter
function updateConfidence(predictions) {
    const confidence = predictions?.confidence || 0;
    const meter = document.querySelector('.confidence-fill');
    const text = document.querySelector('.confidence-meter span');
    
    if (meter && text) {
        meter.style.width = `${confidence}%`;
        text.textContent = `Confidence Score: ${confidence}%`;
    }
}

// Update user segments
function updateUserSegments(segments) {
    const grid = document.getElementById('segmentsGrid');
    
    if (!segments || !segments.segments || segments.segments.length === 0) {
        grid.innerHTML = '<div class="loading-text">No segments data available</div>';
        return;
    }
    
    grid.innerHTML = segments.segments.map(segment => `
        <div class="segment-card">
            <div class="segment-name">${escapeHtml(segment.name)}</div>
            <div class="segment-count">${formatNumber(segment.count)} users</div>
            <div class="segment-avg">Avg. ${segment.avg_activity} activities</div>
        </div>
    `).join('');
}

// Update anomalies
function updateAnomalies(anomalies) {
    const container = document.getElementById('anomalyList');
    
    if (!anomalies || !anomalies.anomalies || anomalies.anomalies.length === 0) {
        container.innerHTML = '<div class="loading-text"><i class="fas fa-check-circle"></i> No anomalies detected</div>';
        return;
    }
    
    container.innerHTML = anomalies.anomalies.map(anomaly => `
        <div class="anomaly-item">
            <span class="anomaly-date">${anomaly.date}</span>
            <span class="anomaly-count">${formatNumber(anomaly.count)} activities</span>
            <span class="anomaly-warning"><i class="fas fa-exclamation-triangle"></i> Unusual pattern detected</span>
        </div>
    `).join('');
}

// Helper functions
function formatNumber(num) {
    if (!num && num !== 0) return '0';
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toString();
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function showLoading(show) {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        if (show) {
            overlay.classList.remove('hide');
        } else {
            overlay.classList.add('hide');
            setTimeout(() => {
                if (overlay.classList.contains('hide')) {
                    overlay.style.display = 'none';
                }
            }, 300);
        }
    }
}

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    loadAnalytics();
    
    // Auto-refresh every 5 minutes
    setInterval(() => {
        loadAnalytics();
    }, 300000);
});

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

<?php $conn->close(); ?>
</body>
</html>