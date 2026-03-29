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

// Helper function for logging user activity
function logUserActivity($conn, $user_id, $activity_type, $details, $ip_address) {
    $stmt = $conn->prepare("INSERT INTO user_activity (user_id, activity_type, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $activity_type, $details, $ip_address);
    $stmt->execute();
    $stmt->close();
}

include 'includes/header.php';
include 'includes/sidebar.php';

$conn = getConnection();

$message = '';
$messageType = '';

// ==================== USER REPORTS MANAGEMENT ====================
// Update report status
if (isset($_POST['update_report'])) {
    $report_id = intval($_POST['report_id']);
    $status = $_POST['status'];
    $admin_notes = mysqli_real_escape_string($conn, $_POST['admin_notes']);
    $resolved_by = $_SESSION['user_id'];
    $resolved_at = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("UPDATE user_reports SET status = ?, admin_notes = ?, resolved_by = ?, resolved_at = ? WHERE id = ?");
    $stmt->bind_param("ssisi", $status, $admin_notes, $resolved_by, $resolved_at, $report_id);
    
    if ($stmt->execute()) {
        $message = "Report status updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_report', "Updated report #$report_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update report: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Delete report
if (isset($_POST['delete_report'])) {
    $report_id = intval($_POST['report_id']);
    
    $stmt = $conn->prepare("DELETE FROM user_reports WHERE id = ?");
    $stmt->bind_param("i", $report_id);
    
    if ($stmt->execute()) {
        $message = "Report deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_report', "Deleted report #$report_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete report.";
        $messageType = "error";
    }
    $stmt->close();
}

// ==================== ERROR LOGS MANAGEMENT ====================
// Update error log status
if (isset($_POST['update_error'])) {
    $error_id = intval($_POST['error_id']);
    $status = $_POST['status'];
    $severity = $_POST['severity'];
    
    $stmt = $conn->prepare("UPDATE error_logs SET status = ?, severity = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $severity, $error_id);
    
    if ($stmt->execute()) {
        $message = "Error log updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_error', "Updated error #$error_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update error log.";
        $messageType = "error";
    }
    $stmt->close();
}

// Delete error log
if (isset($_POST['delete_error'])) {
    $error_id = intval($_POST['error_id']);
    
    $stmt = $conn->prepare("DELETE FROM error_logs WHERE id = ?");
    $stmt->bind_param("i", $error_id);
    
    if ($stmt->execute()) {
        $message = "Error log deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_error', "Deleted error #$error_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete error log.";
        $messageType = "error";
    }
    $stmt->close();
}

// Clear all error logs
if (isset($_POST['clear_all_errors'])) {
    $days = isset($_POST['clear_days']) ? intval($_POST['clear_days']) : 30;
    $clear_date = date('Y-m-d H:i:s', strtotime("-$days days"));
    
    $stmt = $conn->prepare("DELETE FROM error_logs WHERE created_at < ?");
    $stmt->bind_param("s", $clear_date);
    
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
        $message = "Cleared $deleted error logs older than $days days!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'clear_error_logs', "Cleared error logs older than $days days", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to clear error logs.";
        $messageType = "error";
    }
    $stmt->close();
}

// ==================== SYSTEM LOGS ====================
// Clear activity logs
if (isset($_POST['clear_activity_logs'])) {
    $days = isset($_POST['clear_activity_days']) ? intval($_POST['clear_activity_days']) : 90;
    $clear_date = date('Y-m-d H:i:s', strtotime("-$days days"));
    
    $stmt = $conn->prepare("DELETE FROM user_activity WHERE created_at < ?");
    $stmt->bind_param("s", $clear_date);
    
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
        $message = "Cleared $deleted activity logs older than $days days!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'clear_activity_logs', "Cleared activity logs older than $days days", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to clear activity logs.";
        $messageType = "error";
    }
    $stmt->close();
}

// Get filter parameters
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'reports';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';
$severity_filter = isset($_GET['severity']) ? $_GET['severity'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Get statistics
// Reports statistics
$reports_stats = [];
$reports_stats['total'] = $conn->query("SELECT COUNT(*) as total FROM user_reports")->fetch_assoc()['total'];
$reports_stats['pending'] = $conn->query("SELECT COUNT(*) as total FROM user_reports WHERE status = 'pending'")->fetch_assoc()['total'];
$reports_stats['reviewing'] = $conn->query("SELECT COUNT(*) as total FROM user_reports WHERE status = 'reviewing'")->fetch_assoc()['total'];
$reports_stats['resolved'] = $conn->query("SELECT COUNT(*) as total FROM user_reports WHERE status = 'resolved'")->fetch_assoc()['total'];
$reports_stats['dismissed'] = $conn->query("SELECT COUNT(*) as total FROM user_reports WHERE status = 'dismissed'")->fetch_assoc()['total'];

// Error logs statistics
$error_stats = [];
$error_stats['total'] = $conn->query("SELECT COUNT(*) as total FROM error_logs")->fetch_assoc()['total'];
$error_stats['critical'] = $conn->query("SELECT COUNT(*) as total FROM error_logs WHERE severity = 'critical'")->fetch_assoc()['total'];
$error_stats['high'] = $conn->query("SELECT COUNT(*) as total FROM error_logs WHERE severity = 'high'")->fetch_assoc()['total'];
$error_stats['medium'] = $conn->query("SELECT COUNT(*) as total FROM error_logs WHERE severity = 'medium'")->fetch_assoc()['total'];
$error_stats['low'] = $conn->query("SELECT COUNT(*) as total FROM error_logs WHERE severity = 'low'")->fetch_assoc()['total'];
$error_stats['new'] = $conn->query("SELECT COUNT(*) as total FROM error_logs WHERE status = 'new'")->fetch_assoc()['total'];

// Activity logs statistics
$activity_stats = [];
$activity_stats['total'] = $conn->query("SELECT COUNT(*) as total FROM user_activity")->fetch_assoc()['total'];
$activity_stats['today'] = $conn->query("SELECT COUNT(*) as total FROM user_activity WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];
$activity_stats['week'] = $conn->query("SELECT COUNT(*) as total FROM user_activity WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['total'];
$activity_stats['month'] = $conn->query("SELECT COUNT(*) as total FROM user_activity WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_assoc()['total'];

// Build query for user_reports
$reports_where = [];
$reports_params = [];
$reports_types = "";

if ($search && $active_tab == 'reports') {
    $reports_where[] = "(reported_title LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $reports_params[] = $search_param;
    $reports_params[] = $search_param;
    $reports_types .= "ss";
}

if ($status_filter !== 'all' && $active_tab == 'reports') {
    $reports_where[] = "status = ?";
    $reports_params[] = $status_filter;
    $reports_types .= "s";
}

if ($type_filter !== 'all' && $active_tab == 'reports') {
    $reports_where[] = "reported_type = ?";
    $reports_params[] = $type_filter;
    $reports_types .= "s";
}

if ($date_from && $active_tab == 'reports') {
    $reports_where[] = "DATE(created_at) >= ?";
    $reports_params[] = $date_from;
    $reports_types .= "s";
}

if ($date_to && $active_tab == 'reports') {
    $reports_where[] = "DATE(created_at) <= ?";
    $reports_params[] = $date_to;
    $reports_types .= "s";
}

$reports_where_clause = !empty($reports_where) ? "WHERE " . implode(" AND ", $reports_where) : "";

// Get reports count
$reports_count_sql = "SELECT COUNT(*) as total FROM user_reports $reports_where_clause";
$reports_count_stmt = $conn->prepare($reports_count_sql);
if (!empty($reports_params)) {
    $reports_count_stmt->bind_param($reports_types, ...$reports_params);
}
$reports_count_stmt->execute();
$reports_total = $reports_count_stmt->get_result()->fetch_assoc()['total'];
$reports_total_pages = ceil($reports_total / $limit);
$reports_count_stmt->close();

// Get reports
$reports_sql = "SELECT r.*, u.username as reporter_name, u2.username as resolver_name 
                FROM user_reports r 
                LEFT JOIN users u ON r.reporter_id = u.id 
                LEFT JOIN users u2 ON r.resolved_by = u2.id 
                $reports_where_clause 
                ORDER BY 
                    CASE WHEN r.status = 'pending' THEN 1 
                         WHEN r.status = 'reviewing' THEN 2 
                         ELSE 3 END,
                    r.created_at DESC 
                LIMIT ? OFFSET ?";
$reports_params[] = $limit;
$reports_params[] = $offset;
$reports_types .= "ii";

$reports_stmt = $conn->prepare($reports_sql);
$reports_stmt->bind_param($reports_types, ...$reports_params);
$reports_stmt->execute();
$reports = $reports_stmt->get_result();

// Build query for error_logs
$errors_where = [];
$errors_params = [];
$errors_types = "";

if ($search && $active_tab == 'errors') {
    $errors_where[] = "(error_message LIKE ? OR file_path LIKE ?)";
    $search_param = "%$search%";
    $errors_params[] = $search_param;
    $errors_params[] = $search_param;
    $errors_types .= "ss";
}

if ($severity_filter !== 'all' && $active_tab == 'errors') {
    $errors_where[] = "severity = ?";
    $errors_params[] = $severity_filter;
    $errors_types .= "s";
}

if ($date_from && $active_tab == 'errors') {
    $errors_where[] = "DATE(created_at) >= ?";
    $errors_params[] = $date_from;
    $errors_types .= "s";
}

if ($date_to && $active_tab == 'errors') {
    $errors_where[] = "DATE(created_at) <= ?";
    $errors_params[] = $date_to;
    $errors_types .= "s";
}

$errors_where_clause = !empty($errors_where) ? "WHERE " . implode(" AND ", $errors_where) : "";

// Get errors count
$errors_count_sql = "SELECT COUNT(*) as total FROM error_logs $errors_where_clause";
$errors_count_stmt = $conn->prepare($errors_count_sql);
if (!empty($errors_params)) {
    $errors_count_stmt->bind_param($errors_types, ...$errors_params);
}
$errors_count_stmt->execute();
$errors_total = $errors_count_stmt->get_result()->fetch_assoc()['total'];
$errors_total_pages = ceil($errors_total / $limit);
$errors_count_stmt->close();

// Get errors
$errors_sql = "SELECT * FROM error_logs $errors_where_clause ORDER BY 
                CASE WHEN severity = 'critical' THEN 1 
                     WHEN severity = 'high' THEN 2 
                     WHEN severity = 'medium' THEN 3 
                     ELSE 4 END,
                created_at DESC LIMIT ? OFFSET ?";
$errors_params[] = $limit;
$errors_params[] = $offset;
$errors_types .= "ii";

$errors_stmt = $conn->prepare($errors_sql);
$errors_stmt->bind_param($errors_types, ...$errors_params);
$errors_stmt->execute();
$errors = $errors_stmt->get_result();

// Build query for activity logs
$activity_where = [];
$activity_params = [];
$activity_types = "";

if ($search && $active_tab == 'activity') {
    $activity_where[] = "(details LIKE ? OR ip_address LIKE ?)";
    $search_param = "%$search%";
    $activity_params[] = $search_param;
    $activity_params[] = $search_param;
    $activity_types .= "ss";
}

if ($date_from && $active_tab == 'activity') {
    $activity_where[] = "DATE(created_at) >= ?";
    $activity_params[] = $date_from;
    $activity_types .= "s";
}

if ($date_to && $active_tab == 'activity') {
    $activity_where[] = "DATE(created_at) <= ?";
    $activity_params[] = $date_to;
    $activity_types .= "s";
}

$activity_where_clause = !empty($activity_where) ? "WHERE " . implode(" AND ", $activity_where) : "";

// Get activity count
$activity_count_sql = "SELECT COUNT(*) as total FROM user_activity $activity_where_clause";
$activity_count_stmt = $conn->prepare($activity_count_sql);
if (!empty($activity_params)) {
    $activity_count_stmt->bind_param($activity_types, ...$activity_params);
}
$activity_count_stmt->execute();
$activity_total = $activity_count_stmt->get_result()->fetch_assoc()['total'];
$activity_total_pages = ceil($activity_total / $limit);
$activity_count_stmt->close();

// Get activity logs
$activity_sql = "SELECT a.*, u.username, u.fullname 
                 FROM user_activity a 
                 LEFT JOIN users u ON a.user_id = u.id 
                 $activity_where_clause 
                 ORDER BY a.created_at DESC 
                 LIMIT ? OFFSET ?";
$activity_params[] = $limit;
$activity_params[] = $offset;
$activity_types .= "ii";

$activity_stmt = $conn->prepare($activity_sql);
$activity_stmt->bind_param($activity_types, ...$activity_params);
$activity_stmt->execute();
$activities = $activity_stmt->get_result();
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Reports & Logs Management</h1>
            <p>
                <i class="fas fa-chart-line"></i> 
                Monitor system activity, user reports, and error logs
                <i class="fas fa-shield-alt"></i>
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

    <!-- Message Display -->
    <?php if ($message): ?>
    <div class="message-popup <?php echo $messageType; ?>">
        <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $message; ?>
        <button class="close-msg">&times;</button>
    </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-flag"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($reports_stats['total']); ?></div>
                <div class="stat-label">Total Reports</div>
                <div class="stat-trend <?php echo $reports_stats['pending'] > 0 ? 'warning' : ''; ?>">
                    <?php echo $reports_stats['pending']; ?> pending
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($error_stats['total']); ?></div>
                <div class="stat-label">Total Errors</div>
                <div class="stat-trend danger">
                    <?php echo $error_stats['critical']; ?> critical
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-history"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($activity_stats['total']); ?></div>
                <div class="stat-label">Activity Logs</div>
                <div class="stat-trend">
                    <?php echo $activity_stats['today']; ?> today
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($reports_stats['resolved']); ?></div>
                <div class="stat-label">Resolved Reports</div>
                <div class="stat-trend positive">
                    Resolved
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="reports-tabs">
        <a href="?tab=reports" class="tab-btn <?php echo $active_tab == 'reports' ? 'active' : ''; ?>">
            <i class="fas fa-flag"></i> User Reports
            <?php if ($reports_stats['pending'] > 0): ?>
                <span class="badge"><?php echo $reports_stats['pending']; ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=errors" class="tab-btn <?php echo $active_tab == 'errors' ? 'active' : ''; ?>">
            <i class="fas fa-bug"></i> Error Logs
            <?php if ($error_stats['critical'] > 0): ?>
                <span class="badge danger"><?php echo $error_stats['critical']; ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=activity" class="tab-btn <?php echo $active_tab == 'activity' ? 'active' : ''; ?>">
            <i class="fas fa-history"></i> Activity Logs
        </a>
    </div>

    <!-- Tab 1: User Reports -->
    <div id="tab-reports" class="tab-content <?php echo $active_tab == 'reports' ? 'active' : ''; ?>">
        <div class="section-header">
            <h3><i class="fas fa-flag"></i> User Reports</h3>
            <div class="filter-actions">
                <form method="GET" action="" class="filter-form">
                    <input type="hidden" name="tab" value="reports">
                    <input type="text" name="search" placeholder="Search reports..." value="<?php echo htmlspecialchars($search); ?>" class="filter-input">
                    <select name="status" class="filter-select">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="reviewing" <?php echo $status_filter == 'reviewing' ? 'selected' : ''; ?>>Reviewing</option>
                        <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="dismissed" <?php echo $status_filter == 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
                    </select>
                    <select name="type" class="filter-select">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="movie" <?php echo $type_filter == 'movie' ? 'selected' : ''; ?>>Movie</option>
                        <option value="comment" <?php echo $type_filter == 'comment' ? 'selected' : ''; ?>>Comment</option>
                        <option value="post" <?php echo $type_filter == 'post' ? 'selected' : ''; ?>>Post</option>
                        <option value="user" <?php echo $type_filter == 'user' ? 'selected' : ''; ?>>User</option>
                    </select>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="date-input">
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="date-input">
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
                    <a href="?tab=reports" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset</a>
                </form>
            </div>
        </div>

        <div class="reports-container">
            <?php if ($reports && $reports->num_rows > 0): ?>
                <?php while ($report = $reports->fetch_assoc()): ?>
                    <div class="report-card <?php echo $report['status']; ?>">
                        <div class="report-header">
                            <div class="report-type">
                                <i class="fas fa-<?php 
                                    echo $report['reported_type'] == 'movie' ? 'film' : 
                                        ($report['reported_type'] == 'comment' ? 'comment' : 
                                        ($report['reported_type'] == 'post' ? 'newspaper' : 'user')); 
                                ?>"></i>
                                <?php echo ucfirst($report['reported_type']); ?> Report
                            </div>
                            <div class="report-status status-<?php echo $report['status']; ?>">
                                <i class="fas fa-<?php 
                                    echo $report['status'] == 'pending' ? 'clock' : 
                                        ($report['status'] == 'reviewing' ? 'search' : 
                                        ($report['status'] == 'resolved' ? 'check-circle' : 'times-circle')); 
                                ?>"></i>
                                <?php echo ucfirst($report['status']); ?>
                            </div>
                        </div>
                        <div class="report-content">
                            <h4><?php echo htmlspecialchars($report['reported_title']); ?></h4>
                            <div class="report-meta">
                                <span><i class="fas fa-user"></i> Reporter: <?php echo htmlspecialchars($report['reporter_name'] ?? 'Anonymous'); ?></span>
                                <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($report['created_at'])); ?></span>
                                <span><i class="fas fa-tag"></i> Reason: <?php echo ucfirst(str_replace('_', ' ', $report['reason'])); ?></span>
                            </div>
                            <div class="report-reason">
                                <strong>Reason:</strong> <?php echo htmlspecialchars($report['reason']); ?>
                            </div>
                            <?php if ($report['description']): ?>
                                <div class="report-description">
                                    <strong>Description:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($report['admin_notes']): ?>
                                <div class="admin-notes">
                                    <strong><i class="fas fa-sticky-note"></i> Admin Notes:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?></p>
                                    <?php if ($report['resolver_name']): ?>
                                        <small>By: <?php echo htmlspecialchars($report['resolver_name']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="report-actions">
                            <button class="action-icon view-report" onclick="viewReport(<?php echo htmlspecialchars(json_encode($report)); ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-icon edit-report" onclick="editReport(<?php echo htmlspecialchars(json_encode($report)); ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-icon delete" onclick="deleteReport(<?php echo $report['id']; ?>, '<?php echo addslashes($report['reported_title']); ?>')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <!-- Pagination for reports -->
                <?php if ($reports_total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?tab=reports&page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($reports_total_pages, $page + 2);
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?tab=reports&page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $reports_total_pages): ?>
                        <a href="?tab=reports&page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-flag"></i>
                    <p>No reports found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 2: Error Logs -->
    <div id="tab-errors" class="tab-content <?php echo $active_tab == 'errors' ? 'active' : ''; ?>">
        <div class="section-header">
            <h3><i class="fas fa-bug"></i> Error Logs</h3>
            <div class="filter-actions">
                <form method="GET" action="" class="filter-form">
                    <input type="hidden" name="tab" value="errors">
                    <input type="text" name="search" placeholder="Search errors..." value="<?php echo htmlspecialchars($search); ?>" class="filter-input">
                    <select name="severity" class="filter-select">
                        <option value="all" <?php echo $severity_filter == 'all' ? 'selected' : ''; ?>>All Severity</option>
                        <option value="critical" <?php echo $severity_filter == 'critical' ? 'selected' : ''; ?>>Critical</option>
                        <option value="high" <?php echo $severity_filter == 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $severity_filter == 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $severity_filter == 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="date-input">
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="date-input">
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
                    <a href="?tab=errors" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset</a>
                </form>
                <button class="clear-logs-btn" onclick="openClearErrorsModal()"><i class="fas fa-trash-alt"></i> Clear Old Logs</button>
            </div>
        </div>

        <div class="errors-container">
            <?php if ($errors && $errors->num_rows > 0): ?>
                <table class="errors-table">
                    <thead>
                        <tr>
                            <th>Severity</th>
                            <th>Error Message</th>
                            <th>Location</th>
                            <th>User</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($error = $errors->fetch_assoc()): ?>
                            <tr class="error-row severity-<?php echo $error['severity']; ?>">
                                <td>
                                    <span class="severity-badge <?php echo $error['severity']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $error['severity'] == 'critical' ? 'skull' : 
                                                ($error['severity'] == 'high' ? 'exclamation-triangle' : 
                                                ($error['severity'] == 'medium' ? 'exclamation-circle' : 'info-circle')); 
                                        ?>"></i>
                                        <?php echo ucfirst($error['severity']); ?>
                                    </span>
                                </td>
                                <td class="error-message">
                                    <?php echo htmlspecialchars(substr($error['error_message'], 0, 100)) . (strlen($error['error_message']) > 100 ? '...' : ''); ?>
                                </td>
                                <td class="error-location">
                                    <?php if ($error['file_path']): ?>
                                        <small><?php echo basename($error['file_path']); ?></small>
                                        <small><?php echo $error['line_number'] ? "Line: {$error['line_number']}" : ''; ?></small>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $error['user_id'] ? "User #{$error['user_id']}" : 'System'; ?></td>
                                <td class="error-date"><?php echo date('M d, Y H:i', strtotime($error['created_at'])); ?></td>
                                <td class="error-actions">
                                    <button class="action-icon view-error" onclick="viewError(<?php echo htmlspecialchars(json_encode($error)); ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="action-icon edit-error" onclick="editError(<?php echo htmlspecialchars(json_encode($error)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-icon delete" onclick="deleteError(<?php echo $error['id']; ?>)">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <!-- Pagination for errors -->
                <?php if ($errors_total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?tab=errors&page=<?php echo $page-1; ?>&severity=<?php echo $severity_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($errors_total_pages, $page + 2);
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?tab=errors&page=<?php echo $i; ?>&severity=<?php echo $severity_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $errors_total_pages): ?>
                        <a href="?tab=errors&page=<?php echo $page+1; ?>&severity=<?php echo $severity_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-check-circle"></i>
                    <p>No error logs found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 3: Activity Logs -->
    <div id="tab-activity" class="tab-content <?php echo $active_tab == 'activity' ? 'active' : ''; ?>">
        <div class="section-header">
            <h3><i class="fas fa-history"></i> Activity Logs</h3>
            <div class="filter-actions">
                <form method="GET" action="" class="filter-form">
                    <input type="hidden" name="tab" value="activity">
                    <input type="text" name="search" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>" class="filter-input">
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="date-input">
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="date-input">
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
                    <a href="?tab=activity" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset</a>
                </form>
                <button class="clear-logs-btn" onclick="openClearActivityModal()"><i class="fas fa-trash-alt"></i> Clear Old Logs</button>
            </div>
        </div>

        <div class="activity-container">
            <?php if ($activities && $activities->num_rows > 0): ?>
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Activity</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($activity = $activities->fetch_assoc()): ?>
                            <tr>
                                <td class="activity-user">
                                    <?php if ($activity['username']): ?>
                                        <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                        <small>ID: <?php echo $activity['user_id']; ?></small>
                                    <?php else: ?>
                                        <span class="guest-badge">System</span>
                                    <?php endif; ?>
                                </td>
                                <td class="activity-type">
                                    <span class="activity-badge <?php echo $activity['activity_type']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $activity['activity_type'] == 'watch' ? 'play' : 
                                                ($activity['activity_type'] == 'download' ? 'download' : 
                                                ($activity['activity_type'] == 'login' ? 'sign-in-alt' : 
                                                ($activity['activity_type'] == 'logout' ? 'sign-out-alt' : 
                                                ($activity['activity_type'] == 'search' ? 'search' : 'comment')))); 
                                        ?>"></i>
                                        <?php echo ucfirst($activity['activity_type']); ?>
                                    </span>
                                </td>
                                <td class="activity-details">
                                    <?php echo htmlspecialchars($activity['details'] ?? 'No details'); ?>
                                </td>
                                <td class="activity-ip">
                                    <code><?php echo htmlspecialchars($activity['ip_address'] ?? 'N/A'); ?></code>
                                </td>
                                <td class="activity-date">
                                    <?php echo date('M d, Y H:i:s', strtotime($activity['created_at'])); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <!-- Pagination for activity -->
                <?php if ($activity_total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?tab=activity&page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($activity_total_pages, $page + 2);
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?tab=activity&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $activity_total_pages): ?>
                        <a href="?tab=activity&page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-history"></i>
                    <p>No activity logs found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Report Modal -->
    <div id="reportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-flag"></i> <span id="reportModalTitle">Report Details</span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="reportForm">
                <input type="hidden" name="report_id" id="report_id">
                <div class="modal-body">
                    <div class="report-details" id="reportDetails"></div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Status</label>
                        <select name="status" id="report_status">
                            <option value="pending">Pending</option>
                            <option value="reviewing">Reviewing</option>
                            <option value="resolved">Resolved</option>
                            <option value="dismissed">Dismissed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sticky-note"></i> Admin Notes</label>
                        <textarea name="admin_notes" id="report_notes" rows="4" placeholder="Add your notes about this report..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="update_report" class="btn-submit"><i class="fas fa-save"></i> Update Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Error Modal -->
    <div id="errorModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-bug"></i> Error Details</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="errorForm">
                <input type="hidden" name="error_id" id="error_id">
                <div class="modal-body">
                    <div class="error-details" id="errorDetails"></div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-exclamation-triangle"></i> Severity</label>
                            <select name="severity" id="error_severity">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status" id="error_status">
                                <option value="new">New</option>
                                <option value="investigating">Investigating</option>
                                <option value="fixed">Fixed</option>
                                <option value="ignored">Ignored</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="update_error" class="btn-submit"><i class="fas fa-save"></i> Update Error</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Clear Errors Modal -->
    <div id="clearErrorsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash-alt"></i> Clear Old Error Logs</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Clear logs older than:</label>
                        <select name="clear_days" class="form-control">
                            <option value="7">7 days</option>
                            <option value="30" selected>30 days</option>
                            <option value="60">60 days</option>
                            <option value="90">90 days</option>
                            <option value="180">180 days</option>
                            <option value="365">1 year</option>
                        </select>
                    </div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Warning: This action cannot be undone! All error logs older than the selected period will be permanently deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="clear_all_errors" class="btn-danger"><i class="fas fa-trash-alt"></i> Clear Logs</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Clear Activity Modal -->
    <div id="clearActivityModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash-alt"></i> Clear Old Activity Logs</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Clear logs older than:</label>
                        <select name="clear_activity_days" class="form-control">
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90" selected>90 days</option>
                            <option value="180">180 days</option>
                            <option value="365">1 year</option>
                        </select>
                    </div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Warning: This action cannot be undone! All activity logs older than the selected period will be permanently deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="clear_activity_logs" class="btn-danger"><i class="fas fa-trash-alt"></i> Clear Logs</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   REPORTS & LOGS MANAGEMENT STYLES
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

.stat-trend.warning {
    background: rgba(255, 152, 0, 0.15);
    color: #ff9800;
}

.stat-trend.danger {
    background: rgba(255, 107, 107, 0.15);
    color: #ff6b6b;
}

.stat-trend.positive {
    background: rgba(76, 175, 80, 0.15);
    color: #4caf50;
}

/* Tabs */
.reports-tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 2rem;
    background: rgba(18, 21, 30, 0.6);
    backdrop-filter: blur(12px);
    border-radius: 60px;
    padding: 0.5rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    flex-wrap: wrap;
}

.tab-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 40px;
    background: transparent;
    border: none;
    color: #9ca3af;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.tab-btn i {
    font-size: 1rem;
}

.tab-btn:hover {
    background: rgba(192, 185, 255, 0.1);
    color: #c0b9ff;
}

.tab-btn.active {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.tab-btn .badge {
    background: #ff6b6b;
    color: white;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.7rem;
    margin-left: 5px;
}

.tab-btn .badge.danger {
    background: #dc3545;
}

.tab-content {
    display: none;
    animation: fadeIn 0.3s ease;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Section Header */
.section-header {
    margin-bottom: 1.5rem;
}

.section-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 1rem;
}

.filter-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
}

.filter-form {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-input, .filter-select, .date-input {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.5rem 1rem;
    color: #edeef2;
    font-size: 0.85rem;
}

.filter-input:focus, .filter-select:focus, .date-input:focus {
    outline: none;
    border-color: #c0b9ff;
}

.filter-btn {
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    color: #c0b9ff;
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    cursor: pointer;
    transition: all 0.2s;
}

.filter-btn:hover {
    background: rgba(192, 185, 255, 0.2);
}

.reset-btn, .clear-logs-btn {
    background: rgba(156, 163, 175, 0.1);
    border: 1px solid rgba(156, 163, 175, 0.25);
    color: #9ca3af;
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.reset-btn:hover, .clear-logs-btn:hover {
    background: rgba(156, 163, 175, 0.2);
}

.clear-logs-btn {
    background: rgba(255, 107, 107, 0.1);
    border-color: rgba(255, 107, 107, 0.3);
    color: #ff6b6b;
}

.clear-logs-btn:hover {
    background: rgba(255, 107, 107, 0.2);
}

/* Reports Cards */
.reports-container {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.report-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
    transition: all 0.3s;
}

.report-card:hover {
    transform: translateY(-2px);
    border-color: rgba(192, 185, 255, 0.3);
}

.report-card.pending {
    border-left: 4px solid #ff9800;
}

.report-card.reviewing {
    border-left: 4px solid #17a2b8;
}

.report-card.resolved {
    border-left: 4px solid #4caf50;
}

.report-card.dismissed {
    border-left: 4px solid #9ca3af;
}

.report-header {
    padding: 1rem 1.5rem;
    background: rgba(192, 185, 255, 0.03);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.report-type {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #c0b9ff;
}

.report-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
}

.report-status.status-pending {
    background: rgba(255, 152, 0, 0.2);
    color: #ff9800;
}

.report-status.status-reviewing {
    background: rgba(23, 162, 184, 0.2);
    color: #17a2b8;
}

.report-status.status-resolved {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.report-status.status-dismissed {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.report-content {
    padding: 1.5rem;
}

.report-content h4 {
    font-size: 1rem;
    margin-bottom: 0.8rem;
}

.report-meta {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
    font-size: 0.75rem;
    color: #9ca3af;
    margin-bottom: 1rem;
}

.report-meta i {
    margin-right: 4px;
}

.report-reason, .report-description, .admin-notes {
    margin-top: 1rem;
    padding: 0.8rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.report-reason strong, .report-description strong, .admin-notes strong {
    display: block;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.admin-notes {
    background: rgba(76, 175, 80, 0.05);
}

.admin-notes small {
    display: block;
    margin-top: 0.5rem;
    color: #9ca3af;
}

.report-actions {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}

/* Errors Table */
.errors-container {
    overflow-x: auto;
}

.errors-table {
    width: 100%;
    border-collapse: collapse;
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    overflow: hidden;
}

.errors-table th {
    text-align: left;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    font-size: 0.75rem;
    font-weight: 600;
    color: #c0b9ff;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.errors-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.error-row.severity-critical {
    background: rgba(220, 53, 69, 0.05);
}

.error-row.severity-high {
    background: rgba(255, 107, 107, 0.03);
}

.severity-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.severity-badge.critical {
    background: rgba(220, 53, 69, 0.2);
    color: #dc3545;
}

.severity-badge.high {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.severity-badge.medium {
    background: rgba(255, 152, 0, 0.2);
    color: #ff9800;
}

.severity-badge.low {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.error-message {
    max-width: 300px;
    word-break: break-word;
}

.error-location small {
    display: block;
    font-size: 0.7rem;
    color: #9ca3af;
}

.error-date, .activity-date {
    font-size: 0.8rem;
    white-space: nowrap;
}

/* Activity Table */
.activity-container {
    overflow-x: auto;
}

.activity-table {
    width: 100%;
    border-collapse: collapse;
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    overflow: hidden;
}

.activity-table th {
    text-align: left;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    font-size: 0.75rem;
    font-weight: 600;
    color: #c0b9ff;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.activity-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.activity-user {
    min-width: 120px;
}

.activity-user strong {
    display: block;
    font-size: 0.85rem;
}

.activity-user small {
    font-size: 0.7rem;
    color: #9ca3af;
}

.guest-badge {
    display: inline-block;
    padding: 4px 8px;
    background: rgba(156, 163, 175, 0.2);
    border-radius: 20px;
    font-size: 0.7rem;
    color: #9ca3af;
}

.activity-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.activity-badge.watch {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
}

.activity-badge.download {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.activity-badge.login {
    background: rgba(23, 162, 184, 0.2);
    color: #17a2b8;
}

.activity-badge.logout {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.activity-details {
    max-width: 300px;
    word-break: break-word;
}

.activity-ip code {
    background: rgba(192, 185, 255, 0.1);
    padding: 2px 6px;
    border-radius: 5px;
    font-size: 0.7rem;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1rem;
    margin-top: 2rem;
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
    max-width: 700px;
    max-height: 85vh;
    overflow: hidden;
    border: 1px solid rgba(192, 185, 255, 0.25);
    animation: modalSlideUp 0.3s ease;
}

.modal-large {
    max-width: 900px;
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
    margin-bottom: 1rem;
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

.form-group input, .form-group select, .form-group textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
}

.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    outline: none;
    border-color: #c0b9ff;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

/* Button Styles */
.btn-cancel, .btn-submit, .btn-danger {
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

.btn-danger {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
    border: 1px solid rgba(255, 107, 107, 0.3);
}

.btn-danger:hover {
    background: rgba(255, 107, 107, 0.3);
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
}

.action-icon:hover {
    background: rgba(192, 185, 255, 0.2);
    transform: scale(1.05);
}

.action-icon.delete:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

/* Warning Text */
.warning-text {
    background: rgba(255, 107, 107, 0.1);
    border-left: 3px solid #ff6b6b;
    padding: 1rem;
    border-radius: 8px;
    color: #ff6b6b;
    font-size: 0.85rem;
    margin-top: 1rem;
}

.warning-text i {
    margin-right: 8px;
}

/* No Data */
.no-data {
    text-align: center;
    padding: 3rem;
    background: rgba(18, 21, 30, 0.6);
    border-radius: 24px;
    color: #9ca3af;
}

.no-data i {
    font-size: 3rem;
    margin-bottom: 1rem;
    display: block;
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

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    .errors-table, .activity-table {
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

// Modal Management
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
}

// Report Functions
function viewReport(report) {
    document.getElementById('reportModalTitle').textContent = 'Report Details';
    document.getElementById('report_id').value = report.id;
    document.getElementById('report_status').value = report.status;
    document.getElementById('report_notes').value = report.admin_notes || '';
    
    const detailsDiv = document.getElementById('reportDetails');
    detailsDiv.innerHTML = `
        <div style="margin-bottom: 1rem;">
            <div><strong>Reported Item:</strong> ${escapeHtml(report.reported_title)}</div>
            <div><strong>Type:</strong> ${report.reported_type}</div>
            <div><strong>Reason:</strong> ${report.reason}</div>
            <div><strong>Reporter:</strong> ${escapeHtml(report.reporter_name || 'Anonymous')}</div>
            <div><strong>Date:</strong> ${new Date(report.created_at).toLocaleString()}</div>
            ${report.description ? `<div><strong>Description:</strong><br>${escapeHtml(report.description)}</div>` : ''}
        </div>
    `;
    
    document.getElementById('reportModal').style.display = 'flex';
}

function editReport(report) {
    viewReport(report);
}

function deleteReport(id, title) {
    if (confirm(`Are you sure you want to delete the report for "${title}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="delete_report" value="1">
            <input type="hidden" name="report_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Error Functions
function viewError(error) {
    document.getElementById('error_id').value = error.id;
    document.getElementById('error_severity').value = error.severity;
    document.getElementById('error_status').value = error.status;
    
    const detailsDiv = document.getElementById('errorDetails');
    detailsDiv.innerHTML = `
        <div style="margin-bottom: 1rem;">
            <div><strong>Error Type:</strong> ${error.error_type || 'General'}</div>
            <div><strong>Error Code:</strong> ${error.error_code || 'N/A'}</div>
            <div><strong>Error Message:</strong><br><pre style="background: rgba(0,0,0,0.3); padding: 10px; border-radius: 8px; overflow-x: auto;">${escapeHtml(error.error_message)}</pre></div>
            ${error.file_path ? `<div><strong>File:</strong> ${escapeHtml(error.file_path)}</div>` : ''}
            ${error.line_number ? `<div><strong>Line:</strong> ${error.line_number}</div>` : ''}
            ${error.user_id ? `<div><strong>User ID:</strong> ${error.user_id}</div>` : ''}
            <div><strong>IP Address:</strong> ${error.ip_address || 'N/A'}</div>
            <div><strong>Date:</strong> ${new Date(error.created_at).toLocaleString()}</div>
            ${error.stack_trace ? `<div><strong>Stack Trace:</strong><br><pre style="background: rgba(0,0,0,0.3); padding: 10px; border-radius: 8px; overflow-x: auto; max-height: 200px;">${escapeHtml(error.stack_trace)}</pre></div>` : ''}
        </div>
    `;
    
    document.getElementById('errorModal').style.display = 'flex';
}

function editError(error) {
    viewError(error);
}

function deleteError(id) {
    if (confirm('Are you sure you want to delete this error log?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="delete_error" value="1">
            <input type="hidden" name="error_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Clear Logs Functions
function openClearErrorsModal() {
    document.getElementById('clearErrorsModal').style.display = 'flex';
}

function openClearActivityModal() {
    document.getElementById('clearActivityModal').style.display = 'flex';
}

// Close modals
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