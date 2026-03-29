<?php
// Increase PHP limits for large file uploads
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

// Handle category actions
$message = '';
$messageType = '';

// Add New Category
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $slug = mysqli_real_escape_string($conn, strtolower(str_replace(' ', '-', $_POST['name'])));
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    $status = $_POST['status'];
    
    // Check if category already exists
    $check = $conn->prepare("SELECT id FROM categories WHERE name = ? OR slug = ?");
    $check->bind_param("ss", $name, $slug);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $message = "Category already exists!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, color, icon, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $slug, $description, $color, $icon, $status);
        
        if ($stmt->execute()) {
            $message = "Category added successfully!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'add_category', "Added new category: $name", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to add category: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
    $check->close();
}

// Edit Category
if (isset($_POST['edit_category'])) {
    $category_id = intval($_POST['category_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $slug = mysqli_real_escape_string($conn, strtolower(str_replace(' ', '-', $_POST['name'])));
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    $status = $_POST['status'];
    
    // Check if category name already exists for another category
    $check = $conn->prepare("SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ?");
    $check->bind_param("ssi", $name, $slug, $category_id);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $message = "Category name already exists!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, color = ?, icon = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssssi", $name, $slug, $description, $color, $icon, $status, $category_id);
        
        if ($stmt->execute()) {
            $message = "Category updated successfully!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'edit_category', "Edited category: $name", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to update category: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
    $check->close();
}

// Delete Category
if (isset($_POST['delete_category'])) {
    $category_id = intval($_POST['category_id']);
    
    // Get category name for logging
    $category_data = $conn->query("SELECT name FROM categories WHERE id = $category_id")->fetch_assoc();
    $name = $category_data['name'];
    
    // Check if category has movies
    $check = $conn->prepare("SELECT COUNT(*) as count FROM movies WHERE category_id = ?");
    $check->bind_param("i", $category_id);
    $check->execute();
    $result = $check->get_result();
    $movie_count = $result->fetch_assoc()['count'];
    $check->close();
    
    if ($movie_count > 0) {
        $message = "Cannot delete category. It has $movie_count movies assigned to it. Please reassign or delete those movies first.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        
        if ($stmt->execute()) {
            $message = "Category deleted successfully!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'delete_category', "Deleted category: $name", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to delete category: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Update category counts
$conn->query("UPDATE categories SET movie_count = (SELECT COUNT(*) FROM movies WHERE movies.category_id = categories.id AND movies.status = 'published')");

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = "";

if ($search) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM categories $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_categories = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_categories / $limit);
$count_stmt->close();

// Get categories
$sql = "SELECT * FROM categories $where_clause ORDER BY movie_count DESC, name ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$categories = $stmt->get_result();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
    SUM(movie_count) as total_movies
    FROM categories";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get all categories for dropdown
$all_categories = $conn->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name");
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Category Management</h1>
            <p>
                <i class="fas fa-tags"></i> 
                Manage movie genres and categories
                <i class="fas fa-moon"></i>
            </p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <form method="GET" action="" style="display: inline;">
                    <input type="text" name="search" placeholder="Search categories..." value="<?php echo htmlspecialchars($search); ?>">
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
                <i class="fas fa-tags"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-label">Total Categories</div>
                <div class="stat-trend">All genres</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['active']); ?></div>
                <div class="stat-label">Active</div>
                <div class="stat-trend positive">Available categories</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-ban"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['inactive']); ?></div>
                <div class="stat-label">Inactive</div>
                <div class="stat-trend warning">Hidden categories</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-film"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total_movies']); ?></div>
                <div class="stat-label">Movies in Categories</div>
                <div class="stat-trend positive">Total assigned</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
        <div class="filter-group">
            <label><i class="fas fa-filter"></i> Status:</label>
            <select id="statusFilter" onchange="window.location.href='?status='+this.value+'&search=<?php echo urlencode($search); ?>'">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        <div class="filter-actions">
            <a href="categories.php" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset Filters</a>
            <button class="add-movie-btn" id="addCategoryBtn"><i class="fas fa-plus"></i> Add New Category</button>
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

    <!-- Categories Grid -->
    <div class="categories-grid">
        <?php if ($categories->num_rows > 0): ?>
            <?php while ($category = $categories->fetch_assoc()): ?>
                <div class="category-card" style="border-left-color: <?php echo $category['color']; ?>;">
                    <div class="category-header">
                        <div class="category-icon" style="background: <?php echo $category['color']; ?>20;">
                            <i class="fas <?php echo $category['icon']; ?>" style="color: <?php echo $category['color']; ?>;"></i>
                        </div>
                        <div class="category-actions">
                            <button class="action-icon edit-category" data-id="<?php echo $category['id']; ?>" data-name="<?php echo htmlspecialchars($category['name']); ?>" data-slug="<?php echo htmlspecialchars($category['slug']); ?>" data-description="<?php echo htmlspecialchars($category['description']); ?>" data-color="<?php echo $category['color']; ?>" data-icon="<?php echo $category['icon']; ?>" data-status="<?php echo $category['status']; ?>" title="Edit Category">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-icon delete" onclick="showDeleteModal(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>', <?php echo $category['movie_count']; ?>)" title="Delete Category">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="category-info">
                        <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                        <p><?php echo htmlspecialchars($category['description'] ?? 'No description'); ?></p>
                        <div class="category-meta">
                            <span class="movie-count">
                                <i class="fas fa-film"></i>
                                <?php echo $category['movie_count']; ?> Movies
                            </span>
                            <span class="category-status <?php echo $category['status']; ?>">
                                <i class="fas fa-circle"></i>
                                <?php echo ucfirst($category['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-data-full">
                <i class="fas fa-tags"></i>
                <p>No categories found</p>
                <button class="add-movie-btn" id="emptyAddBtn"><i class="fas fa-plus"></i> Create First Category</button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
        <?php endif; ?>
        
        <div class="page-numbers">
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Add/Edit Category Modal -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-tag"></i> <span id="modalTitle">Add New Category</span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="categoryForm">
                <input type="hidden" name="category_id" id="category_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Category Name *</label>
                        <input type="text" name="name" id="cat_name" required placeholder="e.g., Action, Horror, Comedy">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description</label>
                        <textarea name="description" id="cat_description" rows="3" placeholder="Enter category description"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-palette"></i> Color</label>
                            <input type="color" name="color" id="cat_color" value="#c0b9ff">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-icons"></i> Icon (Font Awesome)</label>
                            <select name="icon" id="cat_icon">
                                <option value="fa-tag">Tag</option>
                                <option value="fa-film">Film</option>
                                <option value="fa-tv">TV</option>
                                <option value="fa-fist-raised">Action</option>
                                <option value="fa-mountain">Adventure</option>
                                <option value="fa-laugh">Comedy</option>
                                <option value="fa-theater-masks">Drama</option>
                                <option value="fa-ghost">Horror</option>
                                <option value="fa-heart">Romance</option>
                                <option value="fa-rocket">Sci-Fi</option>
                                <option value="fa-skull">Thriller</option>
                                <option value="fa-dragon">Fantasy</option>
                                <option value="fa-video">Documentary</option>
                                <option value="fa-child">Animation</option>
                                <option value="fa-gavel">Crime</option>
                                <option value="fa-question-circle">Mystery</option>
                                <option value="fa-user-circle">Biography</option>
                                <option value="fa-landmark">History</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status" id="cat_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="add_category" id="submitBtn" class="btn-submit"><i class="fas fa-save"></i> Save Category</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash-alt"></i> Delete Category</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="category_id" id="delete_category_id">
                <div class="modal-body">
                    <div class="delete-category-info" id="deleteCategoryInfo"></div>
                    <div id="categoryMovieWarning" style="display: none;" class="warning-text">
                        <i class="fas fa-exclamation-triangle"></i> Warning: This category has <span id="movieCountWarning">0</span> movies assigned to it. Please reassign or delete those movies first.
                    </div>
                    <div id="categoryNoMovieWarning" class="warning-text">
                        <i class="fas fa-exclamation-triangle"></i> Warning: This action cannot be undone! The category will be permanently deleted.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="delete_category" id="deleteConfirmBtn" class="btn-danger"><i class="fas fa-trash-alt"></i> Permanently Delete</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   CATEGORY MANAGEMENT STYLES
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

.stat-trend.warning {
    background: rgba(255, 152, 0, 0.15);
    color: #ff9800;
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

.reset-btn, .add-movie-btn {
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

.add-movie-btn {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    color: #0a0c12;
    cursor: pointer;
}

.add-movie-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

/* Categories Grid */
.categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.category-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border-left: 4px solid;
    border-right: 1px solid rgba(192, 185, 255, 0.15);
    border-top: 1px solid rgba(192, 185, 255, 0.15);
    border-bottom: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
    transition: all 0.3s ease;
}

.category-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px -12px rgba(0, 0, 0, 0.4);
    border-color: rgba(192, 185, 255, 0.3);
}

.category-header {
    padding: 1.2rem 1.2rem 0.8rem 1.2rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.category-icon {
    width: 55px;
    height: 55px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.category-icon i {
    font-size: 1.8rem;
}

.category-actions {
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

.action-icon.delete:hover {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

.category-info {
    padding: 0 1.2rem 1.2rem 1.2rem;
}

.category-info h3 {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #edeef2;
}

.category-info p {
    font-size: 0.85rem;
    color: #9ca3af;
    line-height: 1.4;
    margin-bottom: 1rem;
    min-height: 60px;
}

.category-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 0.8rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
}

.movie-count {
    font-size: 0.8rem;
    color: #c0b9ff;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.movie-count i {
    font-size: 0.8rem;
}

.category-status {
    font-size: 0.7rem;
    padding: 3px 10px;
    border-radius: 30px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.category-status.active {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.category-status.inactive {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.category-status i {
    font-size: 0.5rem;
}

/* No Data Full */
.no-data-full {
    text-align: center;
    padding: 4rem;
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.no-data-full i {
    font-size: 4rem;
    color: #c0b9ff;
    margin-bottom: 1rem;
    display: block;
}

.no-data-full p {
    color: #9ca3af;
    margin-bottom: 1.5rem;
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
    max-width: 600px;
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

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-group input[type="color"] {
    padding: 0.3rem;
    height: 45px;
    cursor: pointer;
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

.delete-category-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.category-delete-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
}

.category-delete-icon i {
    font-size: 1.8rem;
    color: #c0b9ff;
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
    .categories-grid {
        grid-template-columns: 1fr;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

// Add Category Modal
document.getElementById('addCategoryBtn')?.addEventListener('click', () => {
    document.getElementById('modalTitle').textContent = 'Add New Category';
    document.getElementById('categoryForm').reset();
    document.getElementById('category_id').value = '';
    document.getElementById('cat_color').value = '#c0b9ff';
    document.getElementById('cat_icon').value = 'fa-tag';
    document.getElementById('submitBtn').name = 'add_category';
    document.getElementById('categoryModal').style.display = 'flex';
});

// Empty add button
document.getElementById('emptyAddBtn')?.addEventListener('click', () => {
    document.getElementById('addCategoryBtn').click();
});

// Edit Category Modal
document.querySelectorAll('.edit-category').forEach(btn => {
    btn.addEventListener('click', function() {
        const categoryId = this.dataset.id;
        const name = this.dataset.name;
        const description = this.dataset.description;
        const color = this.dataset.color;
        const icon = this.dataset.icon;
        const status = this.dataset.status;
        
        document.getElementById('modalTitle').textContent = 'Edit Category';
        document.getElementById('category_id').value = categoryId;
        document.getElementById('cat_name').value = name;
        document.getElementById('cat_description').value = description || '';
        document.getElementById('cat_color').value = color || '#c0b9ff';
        document.getElementById('cat_icon').value = icon || 'fa-tag';
        document.getElementById('cat_status').value = status || 'active';
        document.getElementById('submitBtn').name = 'edit_category';
        
        document.getElementById('categoryModal').style.display = 'flex';
    });
});

// Delete Category Modal
function showDeleteModal(categoryId, categoryName, movieCount) {
    document.getElementById('delete_category_id').value = categoryId;
    document.getElementById('deleteCategoryInfo').innerHTML = `
        <div class="category-delete-icon">
            <i class="fas fa-tag"></i>
        </div>
        <div>
            <strong style="font-size: 1.1rem;">${escapeHtml(categoryName)}</strong>
            <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">Category ID: ${categoryId}</p>
        </div>
    `;
    
    if (movieCount > 0) {
        document.getElementById('categoryMovieWarning').style.display = 'block';
        document.getElementById('categoryNoMovieWarning').style.display = 'none';
        document.getElementById('movieCountWarning').textContent = movieCount;
        document.getElementById('deleteConfirmBtn').disabled = true;
        document.getElementById('deleteConfirmBtn').style.opacity = '0.5';
        document.getElementById('deleteConfirmBtn').style.cursor = 'not-allowed';
    } else {
        document.getElementById('categoryMovieWarning').style.display = 'none';
        document.getElementById('categoryNoMovieWarning').style.display = 'block';
        document.getElementById('deleteConfirmBtn').disabled = false;
        document.getElementById('deleteConfirmBtn').style.opacity = '1';
        document.getElementById('deleteConfirmBtn').style.cursor = 'pointer';
    }
    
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