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

// Check if user has permission to manage roles (only superadmin can manage roles)
// For now, let's allow superadmin and admin to view the page
if ($_SESSION['role'] !== 'superadmin' && $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

include 'includes/header.php';
include 'includes/sidebar.php';

$conn = getConnection();

$message = '';
$messageType = '';

// Handle user role update - only superadmin can update roles
if (isset($_POST['update_user_role']) && $_SESSION['role'] === 'superadmin') {
    $user_id = intval($_POST['user_id']);
    $new_role = $_POST['role'];
    
    // Prevent changing own role if not superadmin
    if ($user_id == $_SESSION['user_id'] && $_SESSION['role'] !== 'superadmin') {
        $message = "You cannot change your own role!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $user_id);
        
        if ($stmt->execute()) {
            $message = "User role updated successfully!";
            $messageType = "success";
            
            // Log the activity (assuming this function exists)
            if (function_exists('logUserActivity')) {
                logUserActivity($conn, $_SESSION['user_id'], 'update_user_role', "Updated user #$user_id role to $new_role", $_SERVER['REMOTE_ADDR']);
            }
        } else {
            $message = "Failed to update role: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Handle permission update - only superadmin can update permissions
if (isset($_POST['update_permissions']) && $_SESSION['role'] === 'superadmin') {
    $role = $_POST['role'];
    $permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];
    
    // Clear existing permissions
    $stmt = $conn->prepare("DELETE FROM role_permissions WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $stmt->close();
    
    // Insert new permissions
    if (!empty($permissions)) {
        $stmt = $conn->prepare("INSERT INTO role_permissions (role, permission_id) VALUES (?, ?)");
        foreach ($permissions as $perm_id) {
            $stmt->bind_param("si", $role, $perm_id);
            $stmt->execute();
        }
        $stmt->close();
    }
    
    $message = "Permissions updated successfully!";
    $messageType = "success";
    
    if (function_exists('logUserActivity')) {
        logUserActivity($conn, $_SESSION['user_id'], 'update_permissions', "Updated permissions for role: $role", $_SERVER['REMOTE_ADDR']);
    }
}

// Handle user ban - only superadmin and admin can ban users
if (isset($_POST['ban_user']) && in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    $user_id = intval($_POST['user_id']);
    $ban_until = !empty($_POST['ban_until']) ? $_POST['ban_until'] : date('Y-m-d H:i:s', strtotime('+30 days'));
    $ban_reason = mysqli_real_escape_string($conn, $_POST['ban_reason']);
    
    $stmt = $conn->prepare("UPDATE users SET status = 'banned', banned_until = ?, ban_reason = ? WHERE id = ?");
    $stmt->bind_param("ssi", $ban_until, $ban_reason, $user_id);
    
    if ($stmt->execute()) {
        $message = "User banned successfully!";
        $messageType = "success";
        
        if (function_exists('logUserActivity')) {
            logUserActivity($conn, $_SESSION['user_id'], 'ban_user', "Banned user #$user_id", $_SERVER['REMOTE_ADDR']);
        }
    } else {
        $message = "Failed to ban user: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle user unban - only superadmin and admin can unban users
if (isset($_POST['unban_user']) && in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    $user_id = intval($_POST['user_id']);
    
    $stmt = $conn->prepare("UPDATE users SET status = 'active', banned_until = NULL, ban_reason = NULL WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $message = "User unbanned successfully!";
        $messageType = "success";
        
        if (function_exists('logUserActivity')) {
            logUserActivity($conn, $_SESSION['user_id'], 'unban_user', "Unbanned user #$user_id", $_SERVER['REMOTE_ADDR']);
        }
    } else {
        $message = "Failed to unban user: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build user query
$user_where = [];
$user_params = [];
$user_types = "";

if ($search) {
    $user_where[] = "(username LIKE ? OR email LIKE ? OR fullname LIKE ?)";
    $search_param = "%$search%";
    $user_params[] = $search_param;
    $user_params[] = $search_param;
    $user_params[] = $search_param;
    $user_types .= "sss";
}

if ($role_filter !== 'all') {
    $user_where[] = "role = ?";
    $user_params[] = $role_filter;
    $user_types .= "s";
}

if ($status_filter !== 'all') {
    $user_where[] = "status = ?";
    $user_params[] = $status_filter;
    $user_types .= "s";
}

$user_where_clause = !empty($user_where) ? "WHERE " . implode(" AND ", $user_where) : "";

// Get user count
$user_count_sql = "SELECT COUNT(*) as total FROM users $user_where_clause";
$user_count_stmt = $conn->prepare($user_count_sql);
if (!empty($user_params)) {
    $user_count_stmt->bind_param($user_types, ...$user_params);
}
$user_count_stmt->execute();
$user_total = $user_count_stmt->get_result()->fetch_assoc()['total'];
$user_total_pages = ceil($user_total / $limit);
$user_count_stmt->close();

// Get users
$user_sql = "SELECT * FROM users $user_where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$user_params[] = $limit;
$user_params[] = $offset;
$user_types .= "ii";

$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param($user_types, ...$user_params);
$user_stmt->execute();
$users = $user_stmt->get_result();

// Get roles and their permissions (only for superadmin)
$roles = ['superadmin', 'admin', 'staff', 'users'];
$permissions_by_module = [];
$role_permissions = [];

// Check if permissions tables exist
$tables_check = $conn->query("SHOW TABLES LIKE 'permissions'");
if ($tables_check->num_rows > 0) {
    $perm_result = $conn->query("SELECT * FROM permissions ORDER BY module, name");
    $permissions = [];
    while ($row = $perm_result->fetch_assoc()) {
        $permissions_by_module[$row['module']][] = $row;
        $permissions[] = $row;
    }
    
    // Get current permissions for each role
    foreach ($roles as $role) {
        $stmt = $conn->prepare("SELECT permission_id FROM role_permissions WHERE role = ?");
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $role_permissions[$role] = [];
        while ($row = $result->fetch_assoc()) {
            $role_permissions[$role][] = $row['permission_id'];
        }
        $stmt->close();
    }
}

// Get statistics
$stats = [];
$stats['total'] = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$stats['superadmin'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'superadmin'")->fetch_assoc()['total'];
$stats['admin'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];
$stats['staff'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'staff'")->fetch_assoc()['total'];
$stats['users'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'users'")->fetch_assoc()['total'];
$stats['active'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'")->fetch_assoc()['total'];
$stats['banned'] = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'banned'")->fetch_assoc()['total'];
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Admin Roles & Permissions</h1>
            <p>
                <i class="fas fa-shield-alt"></i> 
                Manage user roles, permissions, and access control
                <i class="fas fa-lock"></i>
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
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-trend">All accounts</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-crown"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['superadmin']); ?></div>
                <div class="stat-label">Super Admins</div>
                <div class="stat-trend">Full access</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['admin']); ?></div>
                <div class="stat-label">Admins</div>
                <div class="stat-trend">Most permissions</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user-edit"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['staff']); ?></div>
                <div class="stat-label">Content Managers</div>
                <div class="stat-trend">Content only</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-user"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['users']); ?></div>
                <div class="stat-label">Regular Users</div>
                <div class="stat-trend">Basic access</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-ban"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['banned']); ?></div>
                <div class="stat-label">Banned Users</div>
                <div class="stat-trend danger">Restricted</div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="roles-tabs">
        <button class="tab-btn active" data-tab="users"><i class="fas fa-users"></i> User Management</button>
        <button class="tab-btn" data-tab="permissions"><i class="fas fa-key"></i> Role Permissions</button>
    </div>

    <!-- Tab 1: User Management -->
    <div id="tab-users" class="tab-content active">
        <div class="section-header">
            <h3><i class="fas fa-users"></i> User Management</h3>
            <div class="filter-actions">
                <form method="GET" action="" class="filter-form">
                    <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>" class="filter-input">
                    <select name="role" class="filter-select">
                        <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>All Roles</option>
                        <option value="superadmin" <?php echo $role_filter == 'superadmin' ? 'selected' : ''; ?>>Super Admin</option>
                        <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="staff" <?php echo $role_filter == 'staff' ? 'selected' : ''; ?>>Content Manager</option>
                        <option value="users" <?php echo $role_filter == 'users' ? 'selected' : ''; ?>>Regular User</option>
                    </select>
                    <select name="status" class="filter-select">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="banned" <?php echo $status_filter == 'banned' ? 'selected' : ''; ?>>Banned</option>
                    </select>
                    <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
                    <a href="roles.php" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset</a>
                </form>
            </div>
        </div>

        <div class="users-table-container">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td class="user-info-cell">
                                    <div class="user-avatar-small">
                                        <?php if ($user['profile_image']): ?>
                                            <img src="../<?php echo $user['profile_image']; ?>" alt="<?php echo htmlspecialchars($user['username']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-user-circle"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-details">
                                        <div class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></div>
                                        <div class="user-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge <?php echo $user['role']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $user['role'] == 'superadmin' ? 'crown' : 
                                                ($user['role'] == 'admin' ? 'user-shield' : 
                                                ($user['role'] == 'staff' ? 'user-edit' : 'user')); 
                                        ?>"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['status'] == 'active'): ?>
                                        <span class="status-badge active"><i class="fas fa-check-circle"></i> Active</span>
                                    <?php elseif ($user['status'] == 'banned'): ?>
                                        <span class="status-badge banned"><i class="fas fa-ban"></i> Banned</span>
                                        <?php if ($user['banned_until']): ?>
                                            <small>Until: <?php echo date('M d, Y', strtotime($user['banned_until'])); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-badge inactive"><i class="fas fa-clock"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                <td class="action-buttons">
                                    <button class="action-icon edit-role" onclick="editUserRole(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                        <i class="fas fa-user-tag"></i>
                                    </button>
                                    <?php if ($user['status'] == 'active'): ?>
                                        <button class="action-icon ban-user" onclick="banUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="action-icon unban-user" onclick="unbanUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['username']); ?>')">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-users"></i>
                                <p>No users found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($user_total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            
            <div class="page-numbers">
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($user_total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            
            <?php if ($page < $user_total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Tab 2: Role Permissions -->
    <div id="tab-permissions" class="tab-content">
        <div class="section-header">
            <h3><i class="fas fa-key"></i> Role Permissions Management</h3>
            <p class="section-info">Configure what each role can access</p>
        </div>

        <div class="permissions-container">
            <?php foreach ($roles as $role): ?>
                <div class="permissions-card">
                    <div class="permissions-header">
                        <div class="role-icon">
                            <i class="fas fa-<?php 
                                echo $role == 'superadmin' ? 'crown' : 
                                    ($role == 'admin' ? 'user-shield' : 
                                    ($role == 'staff' ? 'user-edit' : 'user')); 
                            ?>"></i>
                        </div>
                        <div class="role-info">
                            <h3><?php echo ucfirst(str_replace('_', ' ', $role)); ?></h3>
                            <p><?php 
                                echo $role == 'superadmin' ? 'Full system access with all permissions' : 
                                    ($role == 'admin' ? 'Administrative access with most permissions' : 
                                    ($role == 'staff' ? 'Content management only' : 'Regular user access')); 
                            ?></p>
                        </div>
                    </div>
                    <form method="POST" action="" class="permissions-form">
                        <input type="hidden" name="role" value="<?php echo $role; ?>">
                        <div class="permissions-list">
                            <?php foreach ($permissions_by_module as $module => $module_perms): ?>
                                <div class="permission-module">
                                  <div class="module-header">
    <i class="fas fa-<?php 
        if ($module == 'movies') echo 'film';
        elseif ($module == 'categories') echo 'tags';
        elseif ($module == 'cms') echo 'newspaper';
        elseif ($module == 'users') echo 'users';
        elseif ($module == 'community') echo 'comments';
        elseif ($module == 'downloads') echo 'download';
        elseif ($module == 'analytics') echo 'chart-line';
        elseif ($module == 'logs') echo 'history';
        else echo 'cog';
    ?>"></i>
    <h4><?php echo ucfirst($module); ?></h4>
</div>
                                    <div class="module-permissions">
                                        <?php foreach ($module_perms as $perm): ?>
                                            <label class="permission-checkbox">
                                                <input type="checkbox" name="permissions[]" value="<?php echo $perm['id']; ?>" 
                                                    <?php echo in_array($perm['id'], $role_permissions[$role]) ? 'checked' : ''; ?>
                                                    <?php echo $role == 'superadmin' ? 'disabled' : ''; ?>>
                                                <span>
                                                    <i class="fas fa-<?php 
                                                        echo $perm['action'] == 'view' ? 'eye' : 
                                                            ($perm['action'] == 'add' ? 'plus' : 
                                                            ($perm['action'] == 'edit' ? 'edit' : 
                                                            ($perm['action'] == 'delete' ? 'trash' : 
                                                            ($perm['action'] == 'manage' ? 'cog' : 'check')))); 
                                                    ?>"></i>
                                                    <?php echo htmlspecialchars($perm['name']); ?>
                                                </span>
                                                <small><?php echo htmlspecialchars($perm['description']); ?></small>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($role != 'superadmin'): ?>
                            <div class="permissions-actions">
                                <button type="submit" name="update_permissions" class="btn-submit">
                                    <i class="fas fa-save"></i> Save Permissions for <?php echo ucfirst($role); ?>
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="info-note">
                                <i class="fas fa-info-circle"></i>
                                Super Admin has all permissions by default and cannot be modified.
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Edit Role Modal -->
    <div id="editRoleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-tag"></i> Update User Role</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="editRoleForm">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="user-info-display" id="edit_user_info"></div>
                    <div class="form-group">
                        <label><i class="fas fa-user-shield"></i> Select Role</label>
                        <select name="role" id="edit_user_role" required>
                            <option value="superadmin">Super Admin</option>
                            <option value="admin">Admin</option>
                            <option value="staff">Content Manager</option>
                            <option value="users">Regular User</option>
                        </select>
                        <small>Changing a user's role will update their permissions immediately.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="update_user_role" class="btn-submit"><i class="fas fa-save"></i> Update Role</button>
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
                <div class="modal-body">
                    <div class="user-info-display" id="ban_user_info"></div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Ban Until</label>
                        <input type="datetime-local" name="ban_until" id="ban_until" required>
                        <small>Leave empty for permanent ban</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Ban Reason</label>
                        <textarea name="ban_reason" id="ban_reason" rows="3" placeholder="Enter reason for banning this user..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="ban_user" class="btn-danger"><i class="fas fa-ban"></i> Ban User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Unban Modal -->
    <div id="unbanModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle"></i> Unban User</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="unbanForm">
                <input type="hidden" name="user_id" id="unban_user_id">
                <div class="modal-body">
                    <div class="user-info-display" id="unban_user_info"></div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Are you sure you want to unban this user? They will regain full access to the platform.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="unban_user" class="btn-success"><i class="fas fa-check-circle"></i> Unban User</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   ADMIN ROLES & PERMISSIONS STYLES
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

.stat-trend.danger {
    background: rgba(255, 107, 107, 0.15);
    color: #ff6b6b;
}

/* Tabs */
.roles-tabs {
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

.filter-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-form {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-input, .filter-select {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.5rem 1rem;
    color: #edeef2;
    font-size: 0.85rem;
}

.filter-input:focus, .filter-select:focus {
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

.reset-btn {
    background: rgba(156, 163, 175, 0.1);
    border: 1px solid rgba(156, 163, 175, 0.25);
    color: #9ca3af;
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.reset-btn:hover {
    background: rgba(156, 163, 175, 0.2);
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
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    font-size: 0.75rem;
    font-weight: 600;
    color: #c0b9ff;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.users-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.user-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 250px;
}

.user-avatar-small {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    background: rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.user-avatar-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-avatar-small i {
    font-size: 1.8rem;
    color: #c0b9ff;
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: 600;
    margin-bottom: 2px;
}

.user-username {
    font-size: 0.7rem;
    color: #9ca3af;
}

.user-email {
    font-size: 0.7rem;
    color: #9ca3af;
}

/* Role Badges */
.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
}

.role-badge.superadmin {
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.1));
    color: #ffc107;
}

.role-badge.admin {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
}

.role-badge.staff {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.role-badge.users {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.status-badge.active {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.banned {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.status-badge.inactive {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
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

.action-icon.ban-user:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.action-icon.unban-user:hover {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

/* Permissions Container */
.permissions-container {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.permissions-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 28px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
}

.permissions-header {
    padding: 1.5rem;
    background: rgba(192, 185, 255, 0.05);
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.role-icon {
    width: 60px;
    height: 60px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.role-icon i {
    font-size: 2rem;
    color: #c0b9ff;
}

.role-info h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    margin-bottom: 0.25rem;
}

.role-info p {
    font-size: 0.8rem;
    color: #9ca3af;
}

.permissions-list {
    padding: 1.5rem;
}

.permission-module {
    margin-bottom: 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    padding-bottom: 1rem;
}

.permission-module:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.module-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 1rem;
    padding: 0.5rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.module-header i {
    color: #c0b9ff;
    font-size: 1rem;
}

.module-header h4 {
    font-size: 0.9rem;
    font-weight: 600;
    color: #c0b9ff;
}

.module-permissions {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 0.8rem;
    padding-left: 1rem;
}

.permission-checkbox {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 0.5rem;
    background: rgba(192, 185, 255, 0.03);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
}

.permission-checkbox:hover {
    background: rgba(192, 185, 255, 0.08);
}

.permission-checkbox input[type="checkbox"] {
    margin-top: 2px;
    width: 16px;
    height: 16px;
    cursor: pointer;
}

.permission-checkbox span {
    flex: 1;
    font-size: 0.85rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}

.permission-checkbox small {
    display: block;
    font-size: 0.7rem;
    color: #9ca3af;
    margin-top: 2px;
}

.permissions-actions {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    text-align: right;
}

.info-note {
    padding: 1rem 1.5rem;
    background: rgba(192, 185, 255, 0.05);
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    gap: 10px;
    color: #9ca3af;
    font-size: 0.85rem;
}

.info-note i {
    color: #c0b9ff;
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
    max-width: 500px;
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

.user-info-display {
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 16px;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-info-display i {
    font-size: 2rem;
    color: #c0b9ff;
}

.user-info-display strong {
    display: block;
    margin-bottom: 4px;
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

.form-group small {
    display: block;
    margin-top: 0.3rem;
    color: #9ca3af;
    font-size: 0.7rem;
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

/* No Data */
.no-data {
    text-align: center;
    padding: 3rem;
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
    .module-permissions {
        grid-template-columns: 1fr;
    }
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    .users-table-container {
        overflow-x: auto;
    }
    .users-table {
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

// Tab Switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const tabId = this.dataset.tab;
        
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        document.getElementById(`tab-${tabId}`).classList.add('active');
    });
});

// Modal Management
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
}

// Edit User Role
function editUserRole(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_user_role').value = user.role;
    document.getElementById('edit_user_info').innerHTML = `
        <i class="fas fa-user-circle"></i>
        <div>
            <strong>${escapeHtml(user.fullname)}</strong>
            <small>@${escapeHtml(user.username)}</small>
            <small>${escapeHtml(user.email)}</small>
        </div>
    `;
    document.getElementById('editRoleModal').style.display = 'flex';
}

// Ban User
function banUser(user) {
    document.getElementById('ban_user_id').value = user.id;
    
    // Set default ban until (30 days from now)
    const defaultDate = new Date();
    defaultDate.setDate(defaultDate.getDate() + 30);
    const formattedDate = defaultDate.toISOString().slice(0, 16);
    document.getElementById('ban_until').value = formattedDate;
    
    document.getElementById('ban_user_info').innerHTML = `
        <i class="fas fa-user-circle"></i>
        <div>
            <strong>${escapeHtml(user.fullname)}</strong>
            <small>@${escapeHtml(user.username)}</small>
        </div>
    `;
    document.getElementById('banModal').style.display = 'flex';
}

// Unban User
function unbanUser(userId, username) {
    document.getElementById('unban_user_id').value = userId;
    document.getElementById('unban_user_info').innerHTML = `
        <i class="fas fa-user-circle"></i>
        <div>
            <strong>${escapeHtml(username)}</strong>
            <small>User ID: ${userId}</small>
        </div>
    `;
    document.getElementById('unbanModal').style.display = 'flex';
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