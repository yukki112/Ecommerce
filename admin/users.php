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

$conn = getConnection();

// Handle user actions
$message = '';
$messageType = '';

// Add New User
if (isset($_POST['add_user'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $status = 'active';
    
    // Generate unique user_id
    $user_id = 'CDL-' . strtoupper(uniqid());
    
    // Check if username or email already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = "Username or email already exists!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (user_id, fullname, username, email, birthdate, gender, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss", $user_id, $fullname, $username, $email, $birthdate, $gender, $password, $role, $status);
        
        if ($stmt->execute()) {
            $new_user_id = $stmt->insert_id;
            $message = "User added successfully!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'add_user', "Added new user: $username", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to add user: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Edit User
if (isset($_POST['edit_user'])) {
    $user_id = intval($_POST['user_id']);
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    // Check if username or email already exists for other users
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    $check_stmt->bind_param("ssi", $username, $email, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = "Username or email already exists!";
        $messageType = "error";
    } else {
        $sql = "UPDATE users SET fullname = ?, username = ?, email = ?, birthdate = ?, gender = ?, role = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssi", $fullname, $username, $email, $birthdate, $gender, $role, $status, $user_id);
        
        if ($stmt->execute()) {
            $message = "User updated successfully!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'edit_user', "Edited user: $username", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to update user: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Ban/Unban User with Modal
if (isset($_POST['toggle_ban'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];
    
    if ($action === 'ban') {
        $ban_reason = mysqli_real_escape_string($conn, $_POST['ban_reason'] ?? 'Violation of terms');
        $banned_until = !empty($_POST['banned_until']) ? $_POST['banned_until'] . ' 23:59:59' : date('Y-m-d H:i:s', strtotime('+30 days'));
        $stmt = $conn->prepare("UPDATE users SET status = 'banned', ban_reason = ?, banned_until = ? WHERE id = ?");
        $stmt->bind_param("ssi", $ban_reason, $banned_until, $user_id);
        if ($stmt->execute()) {
            $message = "User has been banned successfully.";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'ban', "User banned by admin. Reason: $ban_reason", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to ban user.";
            $messageType = "error";
        }
        $stmt->close();
    } elseif ($action === 'unban') {
        $stmt = $conn->prepare("UPDATE users SET status = 'active', ban_reason = NULL, banned_until = NULL WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User has been unbanned successfully.";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'unban', "User unbanned by admin", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to unban user.";
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Delete User
if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    
    // Check if user is trying to delete themselves
    if ($user_id == $_SESSION['user_id']) {
        $message = "You cannot delete your own account!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User has been deleted permanently.";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'delete_user', "Deleted user ID: $user_id", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to delete user.";
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Function to log user activity
function logUserActivity($conn, $user_id, $action, $details, $ip) {
    $stmt = $conn->prepare("INSERT INTO user_activity (user_id, activity_type, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = "";

if ($search) {
    $where_conditions[] = "(fullname LIKE ? OR username LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($role_filter !== 'all') {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_users = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);
$count_stmt->close();

// Get users
$sql = "SELECT id, user_id, fullname, username, email, birthdate, gender, role, status, ban_reason, banned_until, created_at, last_login 
        FROM users $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN status = 'banned' THEN 1 ELSE 0 END) as banned,
    SUM(CASE WHEN role = 'superadmin' THEN 1 ELSE 0 END) as superadmin,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) as staff,
    SUM(CASE WHEN role = 'users' THEN 1 ELSE 0 END) as users
    FROM users";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Calculate new users this week
$week_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
$new_users_sql = "SELECT COUNT(*) as new_count FROM users WHERE created_at > ?";
$new_stmt = $conn->prepare($new_users_sql);
$new_stmt->bind_param("s", $week_ago);
$new_stmt->execute();
$new_count = $new_stmt->get_result()->fetch_assoc()['new_count'];
$new_stmt->close();
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>User Management</h1>
            <p>
                <i class="fas fa-users"></i> 
                Manage all users of your platform
                <i class="fas fa-moon"></i>
            </p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <form method="GET" action="" style="display: inline;">
                    <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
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
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-trend">Total registered accounts</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['active']); ?></div>
                <div class="stat-label">Active Users</div>
                <div class="stat-trend positive"><?php echo round(($stats['active'] / max($stats['total'], 1)) * 100); ?>% of total</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['inactive']); ?></div>
                <div class="stat-label">Inactive Users</div>
                <div class="stat-trend warning">Needs attention</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-slash"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['banned']); ?></div>
                <div class="stat-label">Banned Users</div>
                <div class="stat-trend danger">Restricted access</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($new_count); ?></div>
                <div class="stat-label">New This Week</div>
                <div class="stat-trend positive"><i class="fas fa-arrow-up"></i> +<?php echo $new_count; ?> new users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['users']); ?></div>
                <div class="stat-label">Regular Users</div>
                <div class="stat-trend">Main audience</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
        <div class="filter-group">
            <label><i class="fas fa-filter"></i> Status:</label>
            <select id="statusFilter" onchange="window.location.href='?status='+this.value+'&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>'">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                <option value="banned" <?php echo $status_filter == 'banned' ? 'selected' : ''; ?>>Banned</option>
            </select>
        </div>
        <div class="filter-group">
            <label><i class="fas fa-tag"></i> Role:</label>
            <select id="roleFilter" onchange="window.location.href='?role='+this.value+'&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>'">
                <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>All Roles</option>
                <option value="superadmin" <?php echo $role_filter == 'superadmin' ? 'selected' : ''; ?>>Super Admin</option>
                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="staff" <?php echo $role_filter == 'staff' ? 'selected' : ''; ?>>Staff</option>
                <option value="users" <?php echo $role_filter == 'users' ? 'selected' : ''; ?>>Users</option>
            </select>
        </div>
        <div class="filter-actions">
            <a href="users.php" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset Filters</a>
            <button class="add-user-btn" id="addUserBtn"><i class="fas fa-plus"></i> Add New User</button>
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

    <!-- Users Table -->
    <div class="users-table-container">
        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users->num_rows > 0): ?>
                    <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td class="user-id">#<?php echo $user['id']; ?></td>
                        <td class="user-info-cell">
                            <div class="user-avatar-small" style="background: linear-gradient(135deg, <?php echo $user['role'] == 'superadmin' ? '#ff6b6b' : ($user['role'] == 'admin' ? '#c0b9ff' : ($user['role'] == 'staff' ? '#4caf50' : '#a89eff')); ?>, <?php echo $user['role'] == 'superadmin' ? '#ff8e8e' : ($user['role'] == 'admin' ? '#a89eff' : ($user['role'] == 'staff' ? '#6fbf6f' : '#9b6dff')); ?>);">
                                <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                            </div>
                            <div class="user-details">
                                <div class="user-fullname"><?php echo htmlspecialchars($user['fullname']); ?></div>
                                <div class="user-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="user-email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></div>
                            <div class="user-birth"><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($user['birthdate'])); ?></div>
                        </td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <i class="fas fa-<?php echo $user['role'] == 'superadmin' ? 'crown' : ($user['role'] == 'admin' ? 'shield-alt' : ($user['role'] == 'staff' ? 'user-tie' : 'user')); ?>"></i>
                                <?php echo $user['role'] == 'superadmin' ? 'Super Admin' : ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['status'] == 'active'): ?>
                                <span class="status-badge active"><i class="fas fa-circle"></i> Active</span>
                            <?php elseif ($user['status'] == 'inactive'): ?>
                                <span class="status-badge inactive"><i class="fas fa-circle"></i> Inactive</span>
                            <?php else: ?>
                                <span class="status-badge banned"><i class="fas fa-ban"></i> Banned</span>
                                <?php if ($user['ban_reason']): ?>
                                    <div class="ban-reason-tooltip" title="<?php echo htmlspecialchars($user['ban_reason']); ?>">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="join-date"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td class="last-login"><?php echo $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never'; ?></td>
                        <td class="action-buttons">
                            <button class="action-icon view-user" data-id="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['fullname']); ?>" title="View Activity">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-icon edit-user" data-id="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['fullname']); ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>" data-birthdate="<?php echo $user['birthdate']; ?>" data-gender="<?php echo $user['gender']; ?>" data-role="<?php echo $user['role']; ?>" data-status="<?php echo $user['status']; ?>" title="Edit User">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($user['status'] == 'banned'): ?>
                                <button class="action-icon unban" onclick="showUnbanModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['fullname']); ?>')" title="Unban User">
                                    <i class="fas fa-user-check"></i>
                                </button>
                            <?php else: ?>
                                <button class="action-icon ban" onclick="showBanModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['fullname']); ?>')" title="Ban User">
                                    <i class="fas fa-ban"></i>
                                </button>
                            <?php endif; ?>
                            <button class="action-icon delete" onclick="showDeleteModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['fullname']); ?>')" title="Delete User">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="no-data">
                            <i class="fas fa-users-slash"></i>
                            <p>No users found</p>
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
            <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Prev</a>
        <?php endif; ?>
        
        <div class="page-numbers">
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Enhanced User Activity Modal -->
    <div id="activityModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-history"></i> User Activity Dashboard</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="user-info-header" id="modalUserInfo"></div>
                <div class="activity-stats" id="activityStats"></div>
                <div class="activity-tabs">
                    <button class="tab-btn active" data-tab="watch"><i class="fas fa-play-circle"></i> Watch History</button>
                    <button class="tab-btn" data-tab="downloads"><i class="fas fa-download"></i> Downloads</button>
                    <button class="tab-btn" data-tab="activity"><i class="fas fa-list-alt"></i> All Activity</button>
                </div>
                <div class="tab-content active" id="watchTab">
                    <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
                </div>
                <div class="tab-content" id="downloadsTab">
                    <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
                </div>
                <div class="tab-content" id="activityTab">
                    <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add New User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="addUserForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" name="fullname" required placeholder="Enter full name">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-at"></i> Username *</label>
                            <input type="text" name="username" required placeholder="Enter username">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" required placeholder="Enter email address">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Birth Date *</label>
                            <input type="date" name="birthdate" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-venus-mars"></i> Gender</label>
                            <select name="gender">
                                <option value="prefer_not_to_say">Prefer not to say</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password *</label>
                            <input type="password" name="password" required placeholder="Enter password">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Role *</label>
                            <select name="role">
                                <option value="users">User</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                                <?php if ($_SESSION['role'] == 'superadmin'): ?>
                                <option value="superadmin">Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="add_user" class="btn-submit"><i class="fas fa-save"></i> Add User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Edit User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="editUserForm">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" name="fullname" id="edit_fullname" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-at"></i> Username *</label>
                            <input type="text" name="username" id="edit_username" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="email" id="edit_email" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Birth Date *</label>
                            <input type="date" name="birthdate" id="edit_birthdate" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-venus-mars"></i> Gender</label>
                            <select name="gender" id="edit_gender">
                                <option value="prefer_not_to_say">Prefer not to say</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Role *</label>
                            <select name="role" id="edit_role">
                                <option value="users">User</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                                <?php if ($_SESSION['role'] == 'superadmin'): ?>
                                <option value="superadmin">Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status *</label>
                            <select name="status" id="edit_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="banned">Banned</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="edit_user" class="btn-submit"><i class="fas fa-save"></i> Update User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ban User Modal -->
    <div id="banModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-ban"></i> Ban User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="banForm">
                <input type="hidden" name="user_id" id="ban_user_id">
                <input type="hidden" name="action" value="ban">
                <div class="modal-body">
                    <div class="ban-user-info" id="banUserInfo"></div>
                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Ban Reason *</label>
                        <textarea name="ban_reason" rows="3" placeholder="Enter reason for banning this user..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Ban Until</label>
                        <input type="date" name="banned_until" id="banned_until">
                        <small>Leave empty for permanent ban (30 days default)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="toggle_ban" class="btn-danger"><i class="fas fa-gavel"></i> Ban User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Unban User Modal -->
    <div id="unbanModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-check"></i> Unban User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="unbanForm">
                <input type="hidden" name="user_id" id="unban_user_id">
                <input type="hidden" name="action" value="unban">
                <div class="modal-body">
                    <div class="unban-user-info" id="unbanUserInfo"></div>
                    <p>Are you sure you want to unban this user? They will regain access to the platform.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="toggle_ban" class="btn-success"><i class="fas fa-check-circle"></i> Unban User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash-alt"></i> Delete User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="deleteForm">
                <input type="hidden" name="user_id" id="delete_user_id">
                <div class="modal-body">
                    <div class="delete-user-info" id="deleteUserInfo"></div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Warning: This action cannot be undone! All user data including watch history, downloads, and activity logs will be permanently deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="delete_user" class="btn-danger"><i class="fas fa-trash-alt"></i> Permanently Delete</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   ENHANCED STATS CARD DESIGN
   ============================================ */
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

.stat-trend.warning {
    background: rgba(255, 152, 0, 0.15);
    color: #ff9800;
}

.stat-trend.danger {
    background: rgba(255, 107, 107, 0.15);
    color: #ff6b6b;
}

/* Filters Bar */
.filters-bar {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 0.8rem;
}

.filter-group label {
    font-size: 0.8rem;
    color: #9ca3af;
    font-weight: 500;
}

.filter-group label i {
    color: #c0b9ff;
    margin-right: 4px;
}

.filter-group select {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.5rem 1rem;
    color: #edeef2;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
}

.filter-group select:focus {
    outline: none;
    border-color: #c0b9ff;
}

.filter-actions {
    display: flex;
    gap: 0.8rem;
}

.reset-btn, .add-user-btn {
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    font-size: 0.85rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.reset-btn {
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    color: #c0b9ff;
}

.reset-btn:hover {
    background: rgba(192, 185, 255, 0.2);
    transform: translateY(-2px);
}

.add-user-btn {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    color: #0a0c12;
    cursor: pointer;
}

.add-user-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

/* Users Table */
.users-table-container {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow-x: auto;
    margin-bottom: 1.5rem;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table th {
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

.users-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.users-table tr:hover {
    background: rgba(192, 185, 255, 0.03);
}

.user-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar-small {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1rem;
    color: #0a0c12;
    flex-shrink: 0;
}

.user-details {
    flex: 1;
}

.user-fullname {
    font-weight: 600;
    font-size: 0.9rem;
}

.user-username {
    font-size: 0.7rem;
    color: #9ca3af;
}

.user-email {
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.user-email i {
    font-size: 0.7rem;
    color: #c0b9ff;
}

.user-birth {
    font-size: 0.7rem;
    color: #9ca3af;
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Role Badges */
.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.role-superadmin {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.role-admin {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
}

.role-staff {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.role-users {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.status-badge.active {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.active i {
    font-size: 0.5rem;
}

.status-badge.inactive {
    background: rgba(158, 158, 158, 0.2);
    color: #9e9e9e;
}

.status-badge.banned {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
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

.action-icon.ban:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.action-icon.delete:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.action-icon.unban:hover {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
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

.form-group input, 
.form-group select, 
.form-group textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
    transition: all 0.2s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #c0b9ff;
    box-shadow: 0 0 0 3px rgba(192, 185, 255, 0.1);
}

.form-group textarea {
    resize: vertical;
    font-family: inherit;
}

.form-group small {
    display: block;
    margin-top: 0.3rem;
    color: #9ca3af;
    font-size: 0.7rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

/* Button Styles */
.btn-cancel, .btn-submit, .btn-danger, .btn-success {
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

.btn-success {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
    border: 1px solid rgba(76, 175, 80, 0.3);
}

.btn-success:hover {
    background: rgba(76, 175, 80, 0.3);
    transform: translateY(-2px);
}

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

.ban-user-info, .unban-user-info, .delete-user-info {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1rem;
    text-align: center;
}

/* Activity Modal Styles */
.activity-stats {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 16px;
}

.stat-badge {
    flex: 1;
    text-align: center;
}

.stat-badge .number {
    font-size: 1.5rem;
    font-weight: 700;
    color: #c0b9ff;
}

.stat-badge .label {
    font-size: 0.7rem;
    color: #9ca3af;
}

.activity-tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    padding-bottom: 0.5rem;
}

.tab-btn {
    background: none;
    border: none;
    padding: 0.5rem 1.2rem;
    border-radius: 30px;
    color: #9ca3af;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.tab-btn.active {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.activity-item, .history-item, .download-item {
    padding: 0.8rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 12px;
}

.activity-icon {
    width: 36px;
    height: 36px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.activity-details {
    flex: 1;
}

.activity-title {
    font-size: 0.85rem;
    font-weight: 500;
}

.activity-time {
    font-size: 0.7rem;
    color: #9ca3af;
    margin-top: 4px;
}

.loading {
    text-align: center;
    padding: 2rem;
    color: #9ca3af;
}

.no-data {
    text-align: center;
    padding: 2rem;
    color: #9ca3af;
}

.no-data i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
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

/* Responsive */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .filters-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .filter-group {
        justify-content: space-between;
    }
    .filter-actions {
        justify-content: center;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .modal-large {
        max-width: 95%;
    }
}

@media (max-width: 480px) {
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

// Add User Modal
document.getElementById('addUserBtn')?.addEventListener('click', () => {
    document.getElementById('addUserModal').style.display = 'flex';
});

// Edit User Modal
document.querySelectorAll('.edit-user').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.id;
        const fullname = this.dataset.name;
        const username = this.dataset.username;
        const email = this.dataset.email;
        const birthdate = this.dataset.birthdate;
        const gender = this.dataset.gender;
        const role = this.dataset.role;
        const status = this.dataset.status;
        
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_fullname').value = fullname;
        document.getElementById('edit_username').value = username;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_birthdate').value = birthdate;
        document.getElementById('edit_gender').value = gender;
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_status').value = status;
        
        document.getElementById('editUserModal').style.display = 'flex';
    });
});

// Ban Modal
function showBanModal(userId, userName) {
    document.getElementById('ban_user_id').value = userId;
    document.getElementById('banUserInfo').innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="user-avatar-small" style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff6b6b, #ff8e8e);">${userName.charAt(0)}</div>
            <div>
                <strong style="font-size: 1.1rem;">${userName}</strong>
                <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">User ID: ${userId}</p>
            </div>
        </div>
    `;
    document.getElementById('banned_until').value = '';
    document.getElementById('banModal').style.display = 'flex';
}

// Unban Modal
function showUnbanModal(userId, userName) {
    document.getElementById('unban_user_id').value = userId;
    document.getElementById('unbanUserInfo').innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="user-avatar-small" style="width: 50px; height: 50px; background: linear-gradient(135deg, #4caf50, #6fbf6f);">${userName.charAt(0)}</div>
            <div>
                <strong style="font-size: 1.1rem;">${userName}</strong>
                <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">User ID: ${userId}</p>
            </div>
        </div>
    `;
    document.getElementById('unbanModal').style.display = 'flex';
}

// Delete Modal
function showDeleteModal(userId, userName) {
    document.getElementById('delete_user_id').value = userId;
    document.getElementById('deleteUserInfo').innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="user-avatar-small" style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff6b6b, #ff8e8e);">${userName.charAt(0)}</div>
            <div>
                <strong style="font-size: 1.1rem;">${userName}</strong>
                <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">User ID: ${userId}</p>
            </div>
        </div>
    `;
    document.getElementById('deleteModal').style.display = 'flex';
}

// Close modal functionality
document.querySelectorAll('.modal-close, .btn-cancel').forEach(btn => {
    btn.addEventListener('click', closeAllModals);
});

window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        closeAllModals();
    }
});

// View User Activity Modal
const modal = document.getElementById('activityModal');

document.querySelectorAll('.view-user').forEach(btn => {
    btn.addEventListener('click', async function() {
        const userId = this.dataset.id;
        const userName = this.dataset.name;
        
        document.getElementById('modalUserInfo').innerHTML = `
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid rgba(192,185,255,0.1);">
                <div class="user-avatar-small" style="width: 60px; height: 60px; font-size: 1.5rem; background: linear-gradient(135deg, #c0b9ff, #a89eff);">${userName.charAt(0)}</div>
                <div>
                    <h4 style="font-size: 1.2rem; margin-bottom: 4px;">${escapeHtml(userName)}</h4>
                    <p style="color: #9ca3af; font-size: 0.8rem;">User ID: ${userId}</p>
                </div>
            </div>
        `;
        
        // Show loading
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        });
        
        // Clear stats
        document.getElementById('activityStats').innerHTML = '';
        
        // Fetch data via AJAX
        try {
            const response = await fetch(`api/get_user_activity.php?user_id=${userId}`);
            const data = await response.json();
            
            // Display stats
            if (data.stats) {
                document.getElementById('activityStats').innerHTML = `
                    <div class="stat-badge">
                        <div class="number">${data.stats.total_watch || 0}</div>
                        <div class="label">Movies Watched</div>
                    </div>
                    <div class="stat-badge">
                        <div class="number">${data.stats.total_downloads || 0}</div>
                        <div class="label">Downloads</div>
                    </div>
                    <div class="stat-badge">
                        <div class="number">${data.stats.total_activities || 0}</div>
                        <div class="label">Total Activities</div>
                    </div>
                `;
            }
            
            // Watch History
            const watchHtml = data.watch_history?.length ? data.watch_history.map(item => `
                <div class="history-item">
                    <div class="activity-icon"><i class="fas fa-play"></i></div>
                    <div class="activity-details">
                        <div class="activity-title">${escapeHtml(item.movie_title)}</div>
                        <div class="activity-time">${new Date(item.watched_at).toLocaleString()}</div>
                    </div>
                    ${item.completed ? '<span class="status-badge active"><i class="fas fa-check"></i> Completed</span>' : '<span class="status-badge inactive"><i class="fas fa-play"></i> In Progress</span>'}
                </div>
            `).join('') : '<div class="no-data"><i class="fas fa-film"></i><p>No watch history found</p></div>';
            document.getElementById('watchTab').innerHTML = watchHtml;
            
            // Downloads
            const downloadsHtml = data.downloads?.length ? data.downloads.map(item => `
                <div class="download-item">
                    <div class="activity-icon"><i class="fas fa-download"></i></div>
                    <div class="activity-details">
                        <div class="activity-title">${escapeHtml(item.movie_title)}</div>
                        <div class="activity-time">${new Date(item.downloaded_at).toLocaleString()} • ${item.quality}</div>
                    </div>
                </div>
            `).join('') : '<div class="no-data"><i class="fas fa-download"></i><p>No downloads found</p></div>';
            document.getElementById('downloadsTab').innerHTML = downloadsHtml;
            
            // All Activity
            const activityHtml = data.activities?.length ? data.activities.map(item => `
                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-${item.activity_type === 'watch' ? 'play' : (item.activity_type === 'download' ? 'download' : 'history')}"></i></div>
                    <div class="activity-details">
                        <div class="activity-title">${escapeHtml(item.details || item.activity_type)}</div>
                        <div class="activity-time">${new Date(item.created_at).toLocaleString()}</div>
                    </div>
                </div>
            `).join('') : '<div class="no-data"><i class="fas fa-history"></i><p>No activity found</p></div>';
            document.getElementById('activityTab').innerHTML = activityHtml;
            
        } catch (error) {
            console.error('Error loading activity:', error);
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.innerHTML = '<div class="no-data"><i class="fas fa-exclamation-circle"></i><p>Failed to load data</p></div>';
            });
        }
        
        modal.style.display = 'flex';
    });
});

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(`${btn.dataset.tab}Tab`).classList.add('active');
    });
});

// Form validation for add user
document.getElementById('addUserForm')?.addEventListener('submit', function(e) {
    const password = this.querySelector('input[name="password"]').value;
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long!');
    }
});
</script>

<?php $conn->close(); ?>
</body>
</html>