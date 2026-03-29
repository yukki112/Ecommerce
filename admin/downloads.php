<?php
// Increase PHP limits for large file downloads
ini_set('upload_max_filesize', '5G');
ini_set('post_max_size', '5G');
ini_set('max_execution_time', '3600');
ini_set('max_input_time', '3600');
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

// Handle download settings updates
$message = '';
$messageType = '';

// Update movie download settings
if (isset($_POST['update_download_settings'])) {
    $movie_id = intval($_POST['movie_id']);
    $download_enabled = isset($_POST['download_enabled']) ? 1 : 0;
    $download_limit = intval($_POST['download_limit']);
    $download_expiry_days = intval($_POST['download_expiry_days']);
    $file_protection = isset($_POST['file_protection']) ? 1 : 0;
    $download_url = isset($_POST['download_url']) ? trim($_POST['download_url']) : '';
    
    $stmt = $conn->prepare("UPDATE movies SET download_enabled = ?, download_limit = ?, download_expiry_days = ?, file_protection = ?, download_url = ? WHERE id = ?");
    $stmt->bind_param("iiiiis", $download_enabled, $download_limit, $download_expiry_days, $file_protection, $download_url, $movie_id);
    
    if ($stmt->execute()) {
        $message = "Download settings updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_download_settings', "Updated download settings for movie ID: $movie_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update settings: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Clear download logs
if (isset($_POST['clear_logs'])) {
    $days = isset($_POST['clear_days']) ? intval($_POST['clear_days']) : 30;
    $clear_date = date('Y-m-d H:i:s', strtotime("-$days days"));
    
    $stmt = $conn->prepare("DELETE FROM download_logs WHERE created_at < ?");
    $stmt->bind_param("s", $clear_date);
    
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
        $message = "Cleared $deleted download log entries older than $days days!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'clear_download_logs', "Cleared download logs older than $days days", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to clear logs: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Reset download counts for a movie
if (isset($_POST['reset_download_count'])) {
    $movie_id = intval($_POST['movie_id']);
    
    $stmt = $conn->prepare("UPDATE movies SET download_count = 0 WHERE id = ?");
    $stmt->bind_param("i", $movie_id);
    
    if ($stmt->execute()) {
        $message = "Download count reset successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'reset_download_count', "Reset download count for movie ID: $movie_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to reset count: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$movie_filter = isset($_GET['movie']) ? intval($_GET['movie']) : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_downloads,
    COUNT(DISTINCT user_id) as unique_users,
    COUNT(DISTINCT movie_id) as unique_movies,
    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
    SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked,
    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired
    FROM download_logs";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get today's downloads
$today = date('Y-m-d');
$today_sql = "SELECT COUNT(*) as today_count FROM download_logs WHERE DATE(created_at) = ?";
$today_stmt = $conn->prepare($today_sql);
$today_stmt->bind_param("s", $today);
$today_stmt->execute();
$today_count = $today_stmt->get_result()->fetch_assoc()['today_count'];
$today_stmt->close();

// Get total downloads from movies table
$total_downloads_sql = "SELECT SUM(download_count) as total FROM movies";
$total_downloads_result = $conn->query($total_downloads_sql);
$total_downloads = $total_downloads_result->fetch_assoc()['total'] ?? 0;

// Get movies list for filter
$movies_list = $conn->query("SELECT id, title, download_enabled, download_limit, download_count, download_url, movie_source FROM movies WHERE status = 'published' ORDER BY title");

// Build query for download logs
$where_conditions = [];
$params = [];
$types = "";

if ($search) {
    $where_conditions[] = "(movie_title LIKE ? OR ip_address LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($movie_filter > 0) {
    $where_conditions[] = "movie_id = ?";
    $params[] = $movie_filter;
    $types .= "i";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($date_from) {
    $where_conditions[] = "DATE(created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to) {
    $where_conditions[] = "DATE(created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM download_logs $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_logs = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_logs / $limit);
$count_stmt->close();

// Get download logs
$sql = "SELECT dl.*, u.username, u.fullname 
        FROM download_logs dl 
        LEFT JOIN users u ON dl.user_id = u.id 
        $where_clause 
        ORDER BY dl.created_at DESC 
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$logs = $stmt->get_result();

// Get movies with download statistics
$movies_stats_sql = "SELECT 
    m.id,
    m.title,
    m.download_enabled,
    m.download_limit,
    m.download_count,
    m.file_protection,
    m.download_expiry_days,
    m.download_url,
    m.movie_source,
    COUNT(dl.id) as total_downloads,
    COUNT(DISTINCT dl.user_id) as unique_downloaders,
    MAX(dl.created_at) as last_download
    FROM movies m
    LEFT JOIN download_logs dl ON m.id = dl.movie_id
    GROUP BY m.id
    ORDER BY m.download_count DESC, m.title ASC
    LIMIT 20";
$movies_stats = $conn->query($movies_stats_sql);

// Get top downloaders
$top_users_sql = "SELECT 
    u.id,
    u.username,
    u.fullname,
    COUNT(dl.id) as download_count,
    MAX(dl.created_at) as last_download
    FROM download_logs dl
    JOIN users u ON dl.user_id = u.id
    WHERE dl.user_id IS NOT NULL
    GROUP BY u.id
    ORDER BY download_count DESC
    LIMIT 10";
$top_users = $conn->query($top_users_sql);
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Download Management</h1>
            <p>
                <i class="fas fa-download"></i> 
                Track downloads, manage settings, and protect your content
                <i class="fas fa-shield-alt"></i>
            </p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <form method="GET" action="" style="display: inline;">
                    <input type="text" name="search" placeholder="Search logs..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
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

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-download"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($total_downloads); ?></div>
                <div class="stat-label">Total Downloads</div>
                <div class="stat-trend positive"><i class="fas fa-chart-line"></i> All time</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($today_count); ?></div>
                <div class="stat-label">Today's Downloads</div>
                <div class="stat-trend positive"><i class="fas fa-clock"></i> Last 24h</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['unique_users']); ?></div>
                <div class="stat-label">Unique Users</div>
                <div class="stat-trend">Downloaders</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-film"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['unique_movies']); ?></div>
                <div class="stat-label">Movies Downloaded</div>
                <div class="stat-trend">Unique content</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['successful']); ?></div>
                <div class="stat-label">Successful</div>
                <div class="stat-trend positive">Completed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-ban"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['blocked'] + $stats['expired']); ?></div>
                <div class="stat-label">Blocked/Expired</div>
                <div class="stat-trend danger">Restricted</div>
            </div>
        </div>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
    <div class="message-popup <?php echo $messageType; ?>">
        <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $message; ?>
        <button class="close-msg">&times;</button>
    </div>
    <?php endif; ?>

    <!-- Download Settings Panel -->
    <div class="settings-panel">
        <div class="panel-header">
            <h3><i class="fas fa-cog"></i> Download Settings</h3>
            <button class="panel-toggle"><i class="fas fa-chevron-down"></i></button>
        </div>
        <div class="panel-content">
            <div class="settings-grid">
                <div class="setting-card">
                    <div class="setting-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="setting-info">
                        <h4>File Protection</h4>
                        <p>Enable token-based download links to prevent hotlinking and unauthorized access.</p>
                        <span class="setting-status active"><i class="fas fa-check-circle"></i> Enabled for protected movies</span>
                    </div>
                </div>
                <div class="setting-card">
                    <div class="setting-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="setting-info">
                        <h4>Link Expiry</h4>
                        <p>Download links expire after a set number of days (configurable per movie).</p>
                        <span class="setting-status"><i class="fas fa-info-circle"></i> Default: 30 days</span>
                    </div>
                </div>
                <div class="setting-card">
                    <div class="setting-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="setting-info">
                        <h4>Download Limits</h4>
                        <p>Set per-user download limits to prevent abuse.</p>
                        <span class="setting-status"><i class="fas fa-infinity"></i> Unlimited by default</span>
                    </div>
                </div>
                <div class="setting-card">
                    <div class="setting-icon">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <div class="setting-info">
                        <h4>Log Retention</h4>
                        <p>Automatically clear old download logs to save space.</p>
                        <form method="POST" action="" style="display: inline-block;">
                            <select name="clear_days" class="clear-days-select">
                                <option value="7">7 days</option>
                                <option value="30" selected>30 days</option>
                                <option value="60">60 days</option>
                                <option value="90">90 days</option>
                                <option value="180">180 days</option>
                                <option value="365">1 year</option>
                            </select>
                            <button type="submit" name="clear_logs" class="btn-clear-logs" onclick="return confirm('Are you sure you want to clear old download logs? This action cannot be undone.')"><i class="fas fa-trash"></i> Clear Old Logs</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Movie Download Settings Table -->
    <div class="movies-downloads-section">
        <div class="section-header">
            <h3><i class="fas fa-film"></i> Movie Download Settings</h3>
            <span class="section-info">Configure download settings per movie</span>
        </div>
        <div class="movies-table-container">
            <table class="movies-table">
                <thead>
                    <tr>
                        <th>Movie</th>
                        <th>Downloads</th>
                        <th>Status</th>
                        <th>Per-User Limit</th>
                        <th>Link Expiry</th>
                        <th>Protection</th>
                        <th>Source</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($movies_stats && $movies_stats->num_rows > 0): ?>
                        <?php while ($movie = $movies_stats->fetch_assoc()): ?>
                            <tr>
                                <td class="movie-info-cell">
                                    <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                    <div class="movie-stats">
                                        <span><i class="fas fa-download"></i> <?php echo number_format($movie['download_count']); ?> total</span>
                                        <span><i class="fas fa-users"></i> <?php echo number_format($movie['unique_downloaders']); ?> users</span>
                                        <?php if ($movie['last_download']): ?>
                                            <span><i class="fas fa-clock"></i> <?php echo date('M d, Y', strtotime($movie['last_download'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="download-count">
                                    <span class="count-badge"><?php echo number_format($movie['total_downloads']); ?></span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $movie['download_enabled'] ? 'enabled' : 'disabled'; ?>">
                                        <i class="fas fa-<?php echo $movie['download_enabled'] ? 'check-circle' : 'ban'; ?>"></i>
                                        <?php echo $movie['download_enabled'] ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($movie['download_limit'] > 0): ?>
                                        <span class="limit-badge"><i class="fas fa-chart-simple"></i> <?php echo $movie['download_limit']; ?> per user</span>
                                    <?php else: ?>
                                        <span class="limit-badge unlimited"><i class="fas fa-infinity"></i> Unlimited</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="expiry-badge"><?php echo $movie['download_expiry_days']; ?> days</span>
                                </td>
                                <td>
                                    <?php if ($movie['file_protection']): ?>
                                        <span class="protection-badge enabled"><i class="fas fa-shield-alt"></i> Protected</span>
                                    <?php else: ?>
                                        <span class="protection-badge disabled"><i class="fas fa-lock-open"></i> Open</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="source-badge <?php echo $movie['movie_source'] == 'external' ? 'external' : 'local'; ?>">
                                        <i class="fas fa-<?php echo $movie['movie_source'] == 'external' ? 'link' : 'database'; ?>"></i>
                                        <?php echo ucfirst($movie['movie_source'] ?? 'local'); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="action-icon configure-downloads" 
                                        data-id="<?php echo $movie['id']; ?>" 
                                        data-title="<?php echo htmlspecialchars($movie['title']); ?>" 
                                        data-enabled="<?php echo $movie['download_enabled']; ?>" 
                                        data-limit="<?php echo $movie['download_limit']; ?>" 
                                        data-expiry="<?php echo $movie['download_expiry_days']; ?>" 
                                        data-protection="<?php echo $movie['file_protection']; ?>"
                                        data-url="<?php echo htmlspecialchars($movie['download_url']); ?>"
                                        data-source="<?php echo $movie['movie_source']; ?>"
                                        title="Configure Downloads">
                                        <i class="fas fa-cog"></i>
                                    </button>
                                    <button class="action-icon reset-count" 
                                        data-id="<?php echo $movie['id']; ?>" 
                                        data-title="<?php echo htmlspecialchars($movie['title']); ?>" 
                                        title="Reset Download Count">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-data">
                                <i class="fas fa-film"></i>
                                <p>No movies found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Download Logs Section -->
    <div class="logs-section">
        <div class="section-header">
            <h3><i class="fas fa-history"></i> Download Logs</h3>
            <div class="logs-filters">
                <form method="GET" action="" class="filter-form">
                    <select name="movie" class="filter-select">
                        <option value="0">All Movies</option>
                        <?php 
                        $movies_list->data_seek(0);
                        while ($movie = $movies_list->fetch_assoc()): ?>
                            <option value="<?php echo $movie['id']; ?>" <?php echo $movie_filter == $movie['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($movie['title']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <select name="status" class="filter-select">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="success" <?php echo $status_filter == 'success' ? 'selected' : ''; ?>>Success</option>
                        <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="blocked" <?php echo $status_filter == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                        <option value="expired" <?php echo $status_filter == 'expired' ? 'selected' : ''; ?>>Expired</option>
                    </select>
                    <input type="date" name="date_from" placeholder="From" value="<?php echo $date_from; ?>" class="date-input">
                    <input type="date" name="date_to" placeholder="To" value="<?php echo $date_to; ?>" class="date-input">
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Apply</button>
                    <a href="downloads.php" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset</a>
                </form>
            </div>
        </div>
        
        <div class="logs-table-container">
            <table class="logs-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Movie</th>
                        <th>Quality</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logs->num_rows > 0): ?>
                        <?php while ($log = $logs->fetch_assoc()): ?>
                            <tr>
                                <td class="log-date"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td class="log-user">
                                    <?php if ($log['user_id']): ?>
                                        <div class="user-info">
                                            <strong><?php echo htmlspecialchars($log['username'] ?? $log['fullname']); ?></strong>
                                            <small>ID: <?php echo $log['user_id']; ?></small>
                                        </div>
                                    <?php else: ?>
                                        <span class="guest-badge"><i class="fas fa-user"></i> Guest</span>
                                    <?php endif; ?>
                                </td>
                                <td class="log-movie">
                                    <strong><?php echo htmlspecialchars($log['movie_title']); ?></strong>
                                    <small>ID: <?php echo $log['movie_id']; ?></small>
                                </td>
                                <td class="log-quality">
                                    <span class="quality-badge"><?php echo $log['quality'] ?: 'N/A'; ?></span>
                                </td>
                                <td class="log-ip">
                                    <code><?php echo htmlspecialchars($log['ip_address'] ?: 'N/A'); ?></code>
                                </td>
                                <td class="log-status">
                                    <span class="status-badge <?php echo $log['status']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $log['status'] == 'success' ? 'check-circle' : 
                                                ($log['status'] == 'failed' ? 'times-circle' : 
                                                ($log['status'] == 'blocked' ? 'ban' : 'clock')); 
                                        ?>"></i>
                                        <?php echo ucfirst($log['status']); ?>
                                    </span>
                                </td>
                                <td class="log-method">
                                    <span class="method-badge">
                                        <i class="fas fa-<?php echo $log['download_method'] == 'token' ? 'key' : ($log['download_method'] == 'api' ? 'code' : 'link'); ?>"></i>
                                        <?php echo ucfirst($log['download_method']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">
                                <i class="fas fa-download"></i>
                                <p>No download logs found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&movie=<?php echo $movie_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            
            <div class="page-numbers">
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&movie=<?php echo $movie_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&movie=<?php echo $movie_filter; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Top Downloaders Section -->
    <div class="top-users-section">
        <div class="section-header">
            <h3><i class="fas fa-trophy"></i> Top Downloaders</h3>
            <span class="section-info">Most active users</span>
        </div>
        <div class="top-users-grid">
            <?php if ($top_users && $top_users->num_rows > 0): ?>
                <?php $rank = 1; while ($user = $top_users->fetch_assoc()): ?>
                    <div class="top-user-card">
                        <div class="rank-badge <?php echo $rank <= 3 ? 'top-' . $rank : ''; ?>">#<?php echo $rank; ?></div>
                        <div class="user-avatar-small">
                            <?php echo strtoupper(substr($user['username'] ?? $user['fullname'], 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($user['username'] ?? $user['fullname']); ?></div>
                            <div class="user-stats">
                                <span><i class="fas fa-download"></i> <?php echo number_format($user['download_count']); ?> downloads</span>
                                <span><i class="fas fa-clock"></i> Last: <?php echo date('M d', strtotime($user['last_download'])); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php $rank++; endwhile; ?>
            <?php else: ?>
                <div class="no-data-small">
                    <i class="fas fa-users"></i>
                    <p>No download data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Configure Downloads Modal -->
    <div id="configureModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-cog"></i> Configure Downloads - <span id="configureMovieTitle"></span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="configureForm">
                <input type="hidden" name="movie_id" id="config_movie_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-download"></i> Enable Downloads</label>
                        <select name="download_enabled" id="config_download_enabled">
                            <option value="1">Enabled</option>
                            <option value="0">Disabled</option>
                        </select>
                        <small>Allow users to download this content</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-chart-simple"></i> Download Limit Per User</label>
                        <input type="number" name="download_limit" id="config_download_limit" min="0" value="0">
                        <small>0 = Unlimited, any other number = maximum downloads per user</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Download Link Expiry (Days)</label>
                        <input type="number" name="download_expiry_days" id="config_download_expiry" min="1" max="365" value="30">
                        <small>Number of days before download links expire</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-shield-alt"></i> File Protection</label>
                        <select name="file_protection" id="config_file_protection">
                            <option value="1">Enabled (Token-based links)</option>
                            <option value="0">Disabled (Direct links)</option>
                        </select>
                        <small>Protects against hotlinking and unauthorized access</small>
                    </div>
                    <div class="form-group" id="externalUrlGroup" style="display: none;">
                        <label><i class="fas fa-link"></i> External Download URL</label>
                        <input type="url" name="download_url" id="config_download_url" placeholder="https://example.com/movie-file.zip">
                        <small>For external embedded movies, provide the direct download URL</small>
                    </div>
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <span>Current total downloads: <strong id="currentDownloadCount">0</strong></span>
                    </div>
                    <div class="info-box external-info" style="display: none; background: rgba(192, 185, 255, 0.1);">
                        <i class="fas fa-globe"></i>
                        <span>This movie is from an <strong>external source</strong>. Make sure the download URL is accessible.</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="update_download_settings" class="btn-submit"><i class="fas fa-save"></i> Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Count Modal -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-sync-alt"></i> Reset Download Count</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="movie_id" id="reset_movie_id">
                <div class="modal-body">
                    <div class="reset-info" id="resetMovieInfo"></div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Warning: This will reset the total download count for this movie to 0. This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="reset_download_count" class="btn-warning"><i class="fas fa-sync-alt"></i> Reset Count</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   DOWNLOAD MANAGEMENT STYLES
   ============================================ */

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
    transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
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
    transition: width 0.3s ease;
}

.stat-card:hover::before {
    width: 6px;
}

.stat-card:hover {
    transform: translateY(-6px);
    border-color: rgba(192, 185, 255, 0.3);
    box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.4);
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

/* Settings Panel */
.settings-panel {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    margin-bottom: 2rem;
    overflow: hidden;
}

.panel-header {
    padding: 1.2rem 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}

.panel-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    color: #c0b9ff;
}

.panel-toggle {
    background: none;
    border: none;
    color: #9ca3af;
    cursor: pointer;
    transition: transform 0.3s;
}

.panel-toggle.active {
    transform: rotate(180deg);
}

.panel-content {
    padding: 1.5rem;
    display: block;
}

.panel-content.collapsed {
    display: none;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1.5rem;
}

.setting-card {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 20px;
    padding: 1.2rem;
    display: flex;
    gap: 1rem;
    transition: all 0.3s;
}

.setting-card:hover {
    background: rgba(192, 185, 255, 0.08);
    transform: translateY(-2px);
}

.setting-icon {
    width: 50px;
    height: 50px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.setting-icon i {
    font-size: 1.5rem;
    color: #c0b9ff;
}

.setting-info {
    flex: 1;
}

.setting-info h4 {
    font-size: 1rem;
    margin-bottom: 0.5rem;
    color: #edeef2;
}

.setting-info p {
    font-size: 0.8rem;
    color: #9ca3af;
    margin-bottom: 0.8rem;
    line-height: 1.4;
}

.setting-status {
    font-size: 0.7rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 30px;
    background: rgba(192, 185, 255, 0.1);
    color: #c0b9ff;
}

.setting-status.active {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

.clear-days-select {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.4rem 0.8rem;
    color: #edeef2;
    font-size: 0.8rem;
    margin-right: 0.5rem;
}

.btn-clear-logs {
    background: rgba(255, 107, 107, 0.2);
    border: none;
    color: #ff6b6b;
    padding: 0.4rem 1rem;
    border-radius: 40px;
    cursor: pointer;
    font-size: 0.8rem;
    transition: all 0.2s;
}

.btn-clear-logs:hover {
    background: rgba(255, 107, 107, 0.3);
}

/* Section Headers */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.section-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
}

.section-info {
    font-size: 0.8rem;
    color: #9ca3af;
}

/* Movies Table */
.movies-downloads-section, .logs-section, .top-users-section {
    margin-bottom: 2rem;
}

.movies-table-container, .logs-table-container {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow-x: auto;
}

.movies-table, .logs-table {
    width: 100%;
    border-collapse: collapse;
}

.movies-table th, .logs-table th {
    text-align: left;
    padding: 1rem 1rem;
    background: rgba(192, 185, 255, 0.05);
    font-size: 0.75rem;
    font-weight: 600;
    color: #c0b9ff;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.movies-table td, .logs-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.movies-table tr:hover, .logs-table tr:hover {
    background: rgba(192, 185, 255, 0.03);
}

.movie-info-cell {
    min-width: 250px;
}

.movie-title {
    font-weight: 600;
    font-size: 0.95rem;
    margin-bottom: 5px;
}

.movie-stats {
    display: flex;
    gap: 1rem;
    font-size: 0.7rem;
    color: #9ca3af;
}

.movie-stats i {
    margin-right: 3px;
}

.count-badge {
    display: inline-block;
    padding: 4px 12px;
    background: rgba(192, 185, 255, 0.15);
    border-radius: 30px;
    font-weight: 600;
    font-size: 0.9rem;
    color: #c0b9ff;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.status-badge.enabled {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.disabled {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.status-badge.success {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.failed {
    background: rgba(255, 152, 0, 0.2);
    color: #ff9800;
}

.status-badge.blocked {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.status-badge.expired {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.limit-badge, .expiry-badge, .protection-badge, .quality-badge, .method-badge, .source-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 30px;
    font-size: 0.7rem;
}

.limit-badge {
    background: rgba(192, 185, 255, 0.15);
    color: #c0b9ff;
}

.limit-badge.unlimited {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

.expiry-badge {
    background: rgba(255, 152, 0, 0.15);
    color: #ff9800;
}

.protection-badge.enabled {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

.protection-badge.disabled {
    background: rgba(156, 163, 175, 0.15);
    color: #9ca3af;
}

.quality-badge {
    background: rgba(192, 185, 255, 0.15);
    color: #c0b9ff;
}

.method-badge {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

.source-badge {
    background: rgba(192, 185, 255, 0.15);
    color: #c0b9ff;
}

.source-badge.external {
    background: rgba(33, 150, 243, 0.2);
    color: #2196f3;
}

.source-badge.local {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

/* Logs Filters */
.logs-filters {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.filter-form {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-select, .date-input {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.5rem 1rem;
    color: #edeef2;
    font-size: 0.85rem;
    cursor: pointer;
}

.filter-btn {
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    color: #c0b9ff;
    padding: 0.5rem 1rem;
    border-radius: 40px;
    cursor: pointer;
    transition: all 0.2s;
}

.filter-btn:hover {
    background: rgba(192, 185, 255, 0.2);
}

.reset-btn {
    background: rgba(156, 163, 175, 0.1);
    border: 1px solid rgba(156, 163, 175, 0.25);
    color: #9ca3af;
    padding: 0.5rem 1rem;
    border-radius: 40px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.reset-btn:hover {
    background: rgba(156, 163, 175, 0.2);
}

/* Log Entries */
.log-date {
    font-family: monospace;
    font-size: 0.85rem;
    color: #edeef2;
}

.log-user {
    min-width: 120px;
}

.user-info {
    display: flex;
    flex-direction: column;
}

.user-info strong {
    font-size: 0.85rem;
}

.user-info small {
    font-size: 0.7rem;
    color: #9ca3af;
}

.guest-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    background: rgba(156, 163, 175, 0.15);
    border-radius: 30px;
    font-size: 0.7rem;
    color: #9ca3af;
}

.log-movie {
    min-width: 200px;
}

.log-movie strong {
    font-size: 0.85rem;
    display: block;
}

.log-movie small {
    font-size: 0.7rem;
    color: #9ca3af;
}

.log-ip code {
    background: rgba(192, 185, 255, 0.1);
    padding: 2px 6px;
    border-radius: 5px;
    font-size: 0.75rem;
}

/* Top Users Section */
.top-users-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
}

.top-user-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    transition: all 0.3s;
    position: relative;
}

.top-user-card:hover {
    transform: translateY(-2px);
    border-color: rgba(192, 185, 255, 0.3);
}

.rank-badge {
    position: absolute;
    top: -8px;
    left: -8px;
    width: 28px;
    height: 28px;
    background: rgba(192, 185, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: bold;
    color: #c0b9ff;
}

.rank-badge.top-1 {
    background: linear-gradient(135deg, #ffd700, #ffb347);
    color: #fff;
}

.rank-badge.top-2 {
    background: linear-gradient(135deg, #c0c0c0, #a0a0a0);
    color: #fff;
}

.rank-badge.top-3 {
    background: linear-gradient(135deg, #cd7f32, #b87333);
    color: #fff;
}

.user-avatar-small {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
    color: #0a0c12;
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: 600;
    margin-bottom: 5px;
}

.user-stats {
    display: flex;
    gap: 1rem;
    font-size: 0.7rem;
    color: #9ca3af;
}

.user-stats i {
    margin-right: 3px;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1rem;
    margin-top: 1.5rem;
}

.page-nav {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    padding: 0.6rem 1.2rem;
    border-radius: 40px;
    color: #edeef2;
    text-decoration: none;
    transition: all 0.2s;
}

.page-nav:hover {
    background: rgba(192, 185, 255, 0.1);
}

.page-numbers {
    display: flex;
    gap: 0.5rem;
}

.page-btn {
    padding: 0.6rem 1rem;
    border-radius: 40px;
    background: rgba(26, 31, 42, 0.6);
    color: #9ca3af;
    text-decoration: none;
    transition: all 0.2s;
}

.page-btn.active {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.page-btn:hover:not(.active) {
    background: rgba(192, 185, 255, 0.2);
    color: #edeef2;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(12px);
    z-index: 10000;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: linear-gradient(135deg, rgba(18, 21, 30, 0.98), rgba(10, 12, 18, 0.98));
    backdrop-filter: blur(20px);
    border-radius: 32px;
    width: 90%;
    max-width: 550px;
    max-height: 85vh;
    overflow: hidden;
    border: 1px solid rgba(192, 185, 255, 0.25);
    animation: modalSlideUp 0.3s ease;
}

@keyframes modalSlideUp {
    from { transform: translateY(50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.2rem 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.modal-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #9ca3af;
    transition: all 0.2s;
}

.modal-close:hover {
    color: #ff6b6b;
}

.modal-body {
    padding: 1.5rem;
    max-height: 65vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
}

/* Form Styles */
.form-group {
    margin-bottom: 1.2rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
    font-size: 0.85rem;
    font-weight: 500;
}

.form-group label i {
    margin-right: 6px;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
}

.form-group input:focus, .form-group select:focus {
    outline: none;
    border-color: #c0b9ff;
}

.form-group small {
    display: block;
    margin-top: 0.3rem;
    color: #9ca3af;
    font-size: 0.7rem;
}

.info-box {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
    padding: 1rem;
    margin-top: 1rem;
    display: flex;
    align-items: center;
    gap: 0.8rem;
}

.info-box i {
    font-size: 1.2rem;
    color: #c0b9ff;
}

.info-box span {
    font-size: 0.85rem;
    color: #9ca3af;
}

.info-box strong {
    color: #c0b9ff;
}

.reset-info {
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
    margin-bottom: 1rem;
}

.warning-text {
    background: rgba(255, 107, 107, 0.1);
    border-left: 3px solid #ff6b6b;
    padding: 1rem;
    border-radius: 8px;
    color: #ff6b6b;
    font-size: 0.85rem;
}

.warning-text i {
    margin-right: 8px;
}

/* Button Styles */
.btn-cancel, .btn-submit, .btn-warning {
    padding: 0.6rem 1.2rem;
    border-radius: 40px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}

.btn-cancel {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.btn-cancel:hover {
    background: rgba(156, 163, 175, 0.3);
}

.btn-submit {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

.btn-warning {
    background: rgba(255, 152, 0, 0.2);
    color: #ff9800;
    border: 1px solid rgba(255, 152, 0, 0.3);
}

.btn-warning:hover {
    background: rgba(255, 152, 0, 0.3);
    transform: translateY(-2px);
}

.action-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: rgba(192, 185, 255, 0.1);
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    color: #c0b9ff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin: 0 2px;
}

.action-icon:hover {
    background: rgba(192, 185, 255, 0.2);
    transform: scale(1.05);
}

/* Message Popup */
.message-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 16px;
    background: rgba(18, 21, 30, 0.95);
    backdrop-filter: blur(12px);
    border-left: 4px solid;
    z-index: 10001;
    animation: slideIn 0.3s ease;
    display: flex;
    align-items: center;
    gap: 12px;
}

.message-popup.success {
    border-left-color: #4caf50;
}

.message-popup.error {
    border-left-color: #ff6b6b;
}

.close-msg {
    background: none;
    border: none;
    color: #9ca3af;
    cursor: pointer;
    font-size: 1.2rem;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.no-data, .no-data-small {
    text-align: center;
    padding: 3rem;
    color: #9ca3af;
}

.no-data i, .no-data-small i {
    font-size: 3rem;
    margin-bottom: 1rem;
    display: block;
}

.no-data-small {
    padding: 2rem;
}

.no-data-small i {
    font-size: 2rem;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
    .settings-grid {
        grid-template-columns: 1fr;
    }
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    .logs-table-container {
        overflow-x: auto;
    }
    .movies-table, .logs-table {
        min-width: 800px;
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

// Close message popup
document.querySelectorAll('.close-msg').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.parentElement.remove();
    });
});

// Auto hide message after 5 seconds
setTimeout(() => {
    document.querySelectorAll('.message-popup').forEach(msg => msg.remove());
}, 5000);

// Panel Toggle
document.querySelectorAll('.panel-toggle').forEach(toggle => {
    toggle.addEventListener('click', function() {
        const panel = this.closest('.settings-panel');
        const content = panel.querySelector('.panel-content');
        content.classList.toggle('collapsed');
        this.classList.toggle('active');
    });
});

// Modal Management
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
}

// Configure Downloads Modal
document.querySelectorAll('.configure-downloads').forEach(btn => {
    btn.addEventListener('click', function() {
        const movieId = this.dataset.id;
        const movieTitle = this.dataset.title;
        const enabled = this.dataset.enabled;
        const limit = this.dataset.limit;
        const expiry = this.dataset.expiry;
        const protection = this.dataset.protection;
        const downloadUrl = this.dataset.url || '';
        const source = this.dataset.source || 'local';
        
        document.getElementById('configureMovieTitle').textContent = movieTitle;
        document.getElementById('config_movie_id').value = movieId;
        document.getElementById('config_download_enabled').value = enabled;
        document.getElementById('config_download_limit').value = limit;
        document.getElementById('config_download_expiry').value = expiry;
        document.getElementById('config_file_protection').value = protection;
        document.getElementById('config_download_url').value = downloadUrl;
        
        // Show/hide external URL field based on movie source
        const externalUrlGroup = document.getElementById('externalUrlGroup');
        const externalInfo = document.querySelector('.external-info');
        
        if (source === 'external') {
            externalUrlGroup.style.display = 'block';
            externalInfo.style.display = 'flex';
        } else {
            externalUrlGroup.style.display = 'none';
            externalInfo.style.display = 'none';
        }
        
        // Get current download count
        const row = btn.closest('tr');
        const countCell = row.querySelector('.count-badge');
        if (countCell) {
            document.getElementById('currentDownloadCount').textContent = countCell.textContent;
        }
        
        document.getElementById('configureModal').style.display = 'flex';
    });
});

// Reset Count Modal
document.querySelectorAll('.reset-count').forEach(btn => {
    btn.addEventListener('click', function() {
        const movieId = this.dataset.id;
        const movieTitle = this.dataset.title;
        
        document.getElementById('reset_movie_id').value = movieId;
        document.getElementById('resetMovieInfo').innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 50px; height: 70px; background: rgba(192,185,255,0.2); display: flex; align-items: center; justify-content: center; border-radius: 8px;">
                    <i class="fas fa-film" style="font-size: 1.5rem;"></i>
                </div>
                <div>
                    <strong style="font-size: 1.1rem;">${escapeHtml(movieTitle)}</strong>
                    <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">Movie ID: ${movieId}</p>
                </div>
            </div>
        `;
        
        document.getElementById('resetModal').style.display = 'flex';
    });
});

// Close modal functionality
document.querySelectorAll('.modal-close, .btn-cancel').forEach(btn => {
    btn.addEventListener('click', closeAllModals);
});

window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        closeAllModals();
    }
});

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php $conn->close(); ?>
</body>
</html>