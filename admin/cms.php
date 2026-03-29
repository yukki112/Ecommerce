<?php
// Increase PHP limits
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '50M');
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');
ini_set('memory_limit', '256M');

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

// ==================== BANNER MANAGEMENT ====================
if (isset($_POST['add_banner'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $subtitle = mysqli_real_escape_string($conn, $_POST['subtitle']);
    $link_type = $_POST['link_type'];
    $link_value = mysqli_real_escape_string($conn, $_POST['link_value'] ?? '');
    $movie_id = isset($_POST['movie_id']) && $_POST['movie_id'] ? intval($_POST['movie_id']) : NULL;
    $button_text = mysqli_real_escape_string($conn, $_POST['button_text']);
    $position = intval($_POST['position']);
    $status = $_POST['status'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $target_dir = "../uploads/banners/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . uniqid() . '.' . $extension;
        $image = $target_dir . $filename;
        move_uploaded_file($_FILES['banner_image']['tmp_name'], $image);
        $image = str_replace('../', '', $image);
    }
    
    $stmt = $conn->prepare("INSERT INTO banners (title, subtitle, image, link_type, link_value, movie_id, button_text, position, status, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssisisss", $title, $subtitle, $image, $link_type, $link_value, $movie_id, $button_text, $position, $status, $start_date, $end_date);
    
    if ($stmt->execute()) {
        $message = "Banner added successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'add_banner', "Added banner: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to add banner: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['edit_banner'])) {
    $banner_id = intval($_POST['banner_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $subtitle = mysqli_real_escape_string($conn, $_POST['subtitle']);
    $link_type = $_POST['link_type'];
    $link_value = mysqli_real_escape_string($conn, $_POST['link_value'] ?? '');
    $movie_id = isset($_POST['movie_id']) && $_POST['movie_id'] ? intval($_POST['movie_id']) : NULL;
    $button_text = mysqli_real_escape_string($conn, $_POST['button_text']);
    $position = intval($_POST['position']);
    $status = $_POST['status'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    
    // Get current image
    $current = $conn->query("SELECT image FROM banners WHERE id = $banner_id")->fetch_assoc();
    $image = $current['image'];
    
    // Handle new image upload
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $target_dir = "../uploads/banners/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . uniqid() . '.' . $extension;
        $image = $target_dir . $filename;
        move_uploaded_file($_FILES['banner_image']['tmp_name'], $image);
        $image = str_replace('../', '', $image);
    }
    
    $stmt = $conn->prepare("UPDATE banners SET title=?, subtitle=?, image=?, link_type=?, link_value=?, movie_id=?, button_text=?, position=?, status=?, start_date=?, end_date=? WHERE id=?");
    $stmt->bind_param("sssssisisssi", $title, $subtitle, $image, $link_type, $link_value, $movie_id, $button_text, $position, $status, $start_date, $end_date, $banner_id);
    
    if ($stmt->execute()) {
        $message = "Banner updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'edit_banner', "Edited banner: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update banner: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_banner'])) {
    $banner_id = intval($_POST['banner_id']);
    $banner = $conn->query("SELECT title FROM banners WHERE id = $banner_id")->fetch_assoc();
    
    $stmt = $conn->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->bind_param("i", $banner_id);
    if ($stmt->execute()) {
        $message = "Banner deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_banner', "Deleted banner: " . $banner['title'], $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete banner.";
        $messageType = "error";
    }
    $stmt->close();
}

// ==================== FEATURED MOVIES ====================
if (isset($_POST['add_featured'])) {
    $movie_id = intval($_POST['movie_id']);
    $section = $_POST['section'];
    $display_order = intval($_POST['display_order']);
    
    // Check if already exists
    $check = $conn->prepare("SELECT id FROM featured_movies WHERE movie_id = ? AND section = ?");
    $check->bind_param("is", $movie_id, $section);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $message = "This movie is already in the selected section!";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO featured_movies (movie_id, section, display_order) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $movie_id, $section, $display_order);
        if ($stmt->execute()) {
            $message = "Movie added to featured section!";
            $messageType = "success";
            logUserActivity($conn, $_SESSION['user_id'], 'add_featured', "Added movie ID: $movie_id to $section section", $_SERVER['REMOTE_ADDR']);
        } else {
            $message = "Failed to add: " . $conn->error;
            $messageType = "error";
        }
        $stmt->close();
    }
    $check->close();
}

if (isset($_POST['remove_featured'])) {
    $featured_id = intval($_POST['featured_id']);
    
    $stmt = $conn->prepare("DELETE FROM featured_movies WHERE id = ?");
    $stmt->bind_param("i", $featured_id);
    if ($stmt->execute()) {
        $message = "Movie removed from featured section!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'remove_featured', "Removed featured item ID: $featured_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to remove.";
        $messageType = "error";
    }
    $stmt->close();
}

// Update trending scores
if (isset($_POST['update_trending'])) {
    // Check if trending_score column exists
    $check_column = $conn->query("SHOW COLUMNS FROM movies LIKE 'trending_score'");
    if ($check_column->num_rows == 0) {
        $conn->query("ALTER TABLE movies ADD COLUMN trending_score int(11) DEFAULT 0 AFTER views");
    }
    
    // Calculate trending score based on views, downloads, and recent activity
    $conn->query("UPDATE movies SET trending_score = (views * 1) + (total_downloads * 2) + (total_watches * 0.5)");
    $message = "Trending scores updated successfully!";
    $messageType = "success";
    logUserActivity($conn, $_SESSION['user_id'], 'update_trending', "Updated trending scores", $_SERVER['REMOTE_ADDR']);
}

// ==================== ANNOUNCEMENTS ====================
if (isset($_POST['add_announcement'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $type = $_POST['type'];
    $is_pinned = isset($_POST['is_pinned']) ? intval($_POST['is_pinned']) : 0;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    $status = $_POST['status'];
    $created_by = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO announcements (title, content, type, is_pinned, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisssi", $title, $content, $type, $is_pinned, $start_date, $end_date, $status, $created_by);
    
    if ($stmt->execute()) {
        $message = "Announcement added successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'add_announcement', "Added announcement: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to add announcement: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['edit_announcement'])) {
    $announcement_id = intval($_POST['announcement_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $type = $_POST['type'];
    $is_pinned = isset($_POST['is_pinned']) ? intval($_POST['is_pinned']) : 0;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : NULL;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE announcements SET title=?, content=?, type=?, is_pinned=?, start_date=?, end_date=?, status=? WHERE id=?");
    $stmt->bind_param("sssisssi", $title, $content, $type, $is_pinned, $start_date, $end_date, $status, $announcement_id);
    
    if ($stmt->execute()) {
        $message = "Announcement updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'edit_announcement', "Edited announcement: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update announcement: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_announcement'])) {
    $announcement_id = intval($_POST['announcement_id']);
    $announcement = $conn->query("SELECT title FROM announcements WHERE id = $announcement_id")->fetch_assoc();
    
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $announcement_id);
    if ($stmt->execute()) {
        $message = "Announcement deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_announcement', "Deleted announcement: " . $announcement['title'], $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete announcement.";
        $messageType = "error";
    }
    $stmt->close();
}

// ==================== HOME PAGE SETTINGS ====================
if (isset($_POST['save_settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $value = mysqli_real_escape_string($conn, $value);
        $stmt = $conn->prepare("UPDATE homepage_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->bind_param("ss", $value, $key);
        $stmt->execute();
        $stmt->close();
    }
    
    // Handle file uploads
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] == 0) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = 'logo_' . uniqid() . '.' . pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION);
        $filepath = $target_dir . $filename;
        move_uploaded_file($_FILES['site_logo']['tmp_name'], $filepath);
        $filepath_db = str_replace('../', '', $filepath);
        $conn->query("UPDATE homepage_settings SET setting_value = '$filepath_db' WHERE setting_key = 'site_logo'");
    }
    
    if (isset($_FILES['site_favicon']) && $_FILES['site_favicon']['error'] == 0) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = 'favicon_' . uniqid() . '.' . pathinfo($_FILES['site_favicon']['name'], PATHINFO_EXTENSION);
        $filepath = $target_dir . $filename;
        move_uploaded_file($_FILES['site_favicon']['tmp_name'], $filepath);
        $filepath_db = str_replace('../', '', $filepath);
        $conn->query("UPDATE homepage_settings SET setting_value = '$filepath_db' WHERE setting_key = 'site_favicon'");
    }
    
    if (isset($_FILES['hero_background']) && $_FILES['hero_background']['error'] == 0) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = 'hero_' . uniqid() . '.' . pathinfo($_FILES['hero_background']['name'], PATHINFO_EXTENSION);
        $filepath = $target_dir . $filename;
        move_uploaded_file($_FILES['hero_background']['tmp_name'], $filepath);
        $filepath_db = str_replace('../', '', $filepath);
        $conn->query("UPDATE homepage_settings SET setting_value = '$filepath_db' WHERE setting_key = 'hero_background'");
    }
    
    $message = "Homepage settings saved successfully!";
    $messageType = "success";
    logUserActivity($conn, $_SESSION['user_id'], 'save_homepage_settings', "Updated homepage settings", $_SERVER['REMOTE_ADDR']);
}

// Get data for display
$banners = $conn->query("SELECT b.*, m.title as movie_title FROM banners b LEFT JOIN movies m ON b.movie_id = m.id ORDER BY b.position ASC, b.created_at DESC");
$featured_movies = $conn->query("SELECT fm.*, m.title, m.thumbnail, m.rating, m.views FROM featured_movies fm JOIN movies m ON fm.movie_id = m.id ORDER BY fm.section, fm.display_order");
$announcements = $conn->query("SELECT a.*, u.username FROM announcements a LEFT JOIN users u ON a.created_by = u.id ORDER BY a.is_pinned DESC, a.created_at DESC");
$movies_list = $conn->query("SELECT id, title, is_series FROM movies WHERE status = 'published' ORDER BY title");

// Check if homepage_settings table exists and has data
$homepage_settings = [];
$check_table = $conn->query("SHOW TABLES LIKE 'homepage_settings'");
if ($check_table->num_rows > 0) {
    $settings_result = $conn->query("SELECT setting_key, setting_value, setting_type FROM homepage_settings");
    while ($row = $settings_result->fetch_assoc()) {
        $homepage_settings[$row['setting_key']] = $row;
    }
} else {
    // Create default settings array
    $default_settings = [
        'hero_title' => ['setting_value' => 'Welcome to LunarMovie', 'setting_type' => 'text'],
        'hero_subtitle' => ['setting_value' => 'Your ultimate destination for movies and series', 'setting_type' => 'textarea'],
        'hero_background' => ['setting_value' => '', 'setting_type' => 'image'],
        'featured_title' => ['setting_value' => 'Featured Movies', 'setting_type' => 'text'],
        'trending_title' => ['setting_value' => 'Trending Now', 'setting_type' => 'text'],
        'popular_title' => ['setting_value' => 'Popular Now', 'setting_type' => 'text'],
        'recommended_title' => ['setting_value' => 'Recommended For You', 'setting_type' => 'text'],
        'footer_text' => ['setting_value' => '© 2024 LunarMovie. All rights reserved.', 'setting_type' => 'textarea'],
        'site_logo' => ['setting_value' => '', 'setting_type' => 'image'],
        'site_favicon' => ['setting_value' => '', 'setting_type' => 'image'],
    ];
    $homepage_settings = $default_settings;
}
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Content Management System</h1>
            <p>
                <i class="fas fa-newspaper"></i> 
                Manage homepage banners, featured content, announcements and site settings
                <i class="fas fa-crown"></i>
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

    <!-- Navigation Tabs -->
    <div class="cms-tabs">
        <button class="tab-btn active" data-tab="banners"><i class="fas fa-images"></i> Banners</button>
        <button class="tab-btn" data-tab="featured"><i class="fas fa-star"></i> Featured Content</button>
        <button class="tab-btn" data-tab="trending"><i class="fas fa-chart-line"></i> Trending</button>
        <button class="tab-btn" data-tab="announcements"><i class="fas fa-bullhorn"></i> Announcements</button>
        <button class="tab-btn" data-tab="settings"><i class="fas fa-cog"></i> Homepage Settings</button>
    </div>

    <!-- Tab 1: Banners -->
    <div id="tab-banners" class="tab-content active">
        <div class="section-header">
            <h3><i class="fas fa-images"></i> Hero Banners</h3>
            <button class="add-btn" onclick="openBannerModal()"><i class="fas fa-plus"></i> Add Banner</button>
        </div>
        
        <div class="banners-grid">
            <?php if ($banners && $banners->num_rows > 0): ?>
                <?php while ($banner = $banners->fetch_assoc()): ?>
                    <div class="banner-card">
                        <div class="banner-image">
                            <?php if ($banner['image']): ?>
                                <img src="../<?php echo $banner['image']; ?>" alt="<?php echo htmlspecialchars($banner['title']); ?>">
                            <?php else: ?>
                                <div class="no-image"><i class="fas fa-image"></i> No Image</div>
                            <?php endif; ?>
                            <div class="banner-overlay">
                                <span class="banner-position">Position: <?php echo $banner['position']; ?></span>
                                <span class="banner-status <?php echo $banner['status']; ?>"><?php echo ucfirst($banner['status']); ?></span>
                            </div>
                        </div>
                        <div class="banner-info">
                            <h4><?php echo htmlspecialchars($banner['title']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($banner['subtitle'], 0, 80)); ?></p>
                            <div class="banner-meta">
                                <span><i class="fas fa-link"></i> 
                                    <?php 
                                    if ($banner['link_type'] == 'movie' && $banner['movie_id']) {
                                        echo "Movie: " . htmlspecialchars($banner['movie_title']);
                                    } elseif ($banner['link_type'] == 'external') {
                                        echo "External URL";
                                    } else {
                                        echo "Internal Page";
                                    }
                                    ?>
                                </span>
                                <?php if ($banner['start_date']): ?>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('M d', strtotime($banner['start_date'])); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="banner-actions">
                                <button class="action-icon edit-banner" onclick="editBanner(<?php echo htmlspecialchars(json_encode($banner)); ?>)"><i class="fas fa-edit"></i></button>
                                <button class="action-icon delete" onclick="deleteBanner(<?php echo $banner['id']; ?>, '<?php echo addslashes($banner['title']); ?>')"><i class="fas fa-trash-alt"></i></button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-images"></i>
                    <p>No banners added yet</p>
                    <button class="add-btn" onclick="openBannerModal()">Create First Banner</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 2: Featured Content -->
    <div id="tab-featured" class="tab-content">
        <div class="section-header">
            <h3><i class="fas fa-star"></i> Featured Movies & Series</h3>
            <button class="add-btn" onclick="openFeaturedModal()"><i class="fas fa-plus"></i> Add to Featured</button>
        </div>
        
        <div class="featured-sections">
            <?php
            $sections = ['featured' => 'Featured Movies', 'trending' => 'Trending Now', 'popular' => 'Popular', 'recommended' => 'Recommended'];
            $featured_by_section = [];
            if ($featured_movies && $featured_movies->num_rows > 0) {
                while ($row = $featured_movies->fetch_assoc()) {
                    $featured_by_section[$row['section']][] = $row;
                }
            }
            ?>
            
            <?php foreach ($sections as $key => $title): ?>
                <div class="featured-section">
                    <h4><i class="fas fa-<?php echo $key == 'featured' ? 'star' : ($key == 'trending' ? 'chart-line' : ($key == 'popular' ? 'fire' : 'thumbs-up')); ?>"></i> <?php echo $title; ?></h4>
                    <div class="featured-list">
                        <?php if (isset($featured_by_section[$key]) && count($featured_by_section[$key]) > 0): ?>
                            <?php foreach ($featured_by_section[$key] as $item): ?>
                                <div class="featured-item">
                                    <div class="featured-thumb">
                                        <?php if ($item['thumbnail']): ?>
                                            <img src="../<?php echo $item['thumbnail']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-film"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="featured-info">
                                        <div class="featured-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                        <div class="featured-stats">
                                            <span><i class="fas fa-star"></i> <?php echo $item['rating']; ?></span>
                                            <span><i class="fas fa-eye"></i> <?php echo number_format($item['views']); ?></span>
                                        </div>
                                    </div>
                                    <div class="featured-order">Order: <?php echo $item['display_order']; ?></div>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="featured_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" name="remove_featured" class="remove-featured" onclick="return confirm('Remove this item from featured section?')"><i class="fas fa-times"></i></button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-section">No items in this section</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tab 3: Trending -->
    <div id="tab-trending" class="tab-content">
        <div class="section-header">
            <h3><i class="fas fa-chart-line"></i> Trending Management</h3>
            <form method="POST" style="margin: 0;">
                <button type="submit" name="update_trending" class="update-trending-btn"><i class="fas fa-sync-alt"></i> Update Trending Scores</button>
            </form>
        </div>
        
        <div class="trending-info">
            <div class="info-card">
                <i class="fas fa-info-circle"></i>
                <div>
                    <h4>How Trending Scores Work</h4>
                    <p>Trending scores are calculated based on:</p>
                    <ul>
                        <li><strong>Views:</strong> Each view adds 1 point</li>
                        <li><strong>Downloads:</strong> Each download adds 2 points</li>
                        <li><strong>Watches:</strong> Each watch adds 0.5 points</li>
                    </ul>
                    <p>Click "Update Trending Scores" to recalculate based on current activity.</p>
                </div>
            </div>
        </div>
        
        <div class="movies-table-container">
            <table class="movies-table">
                <thead>
                    <tr>
                        <th>Movie/Series</th>
                        <th>Views</th>
                        <th>Downloads</th>
                        <th>Trending Score</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $trending_movies = $conn->query("SELECT id, title, thumbnail, views, total_downloads, trending_score, status FROM movies WHERE status = 'published' ORDER BY trending_score DESC LIMIT 20");
                    if ($trending_movies && $trending_movies->num_rows > 0):
                        while ($movie = $trending_movies->fetch_assoc()):
                    ?>
                        <tr>
                            <td class="movie-info-cell">
                                <div class="movie-thumbnail-small">
                                    <?php if ($movie['thumbnail']): ?>
                                        <img src="../<?php echo $movie['thumbnail']; ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-film"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                            </td>
                            <td><?php echo number_format($movie['views']); ?></td>
                            <td><?php echo number_format($movie['total_downloads']); ?></td>
                            <td><span class="trending-score"><?php echo number_format($movie['trending_score']); ?></span></td>
                            <td>
                                <span class="status-badge <?php echo $movie['status']; ?>">
                                    <i class="fas fa-<?php echo $movie['status'] == 'published' ? 'check-circle' : 'ban'; ?>"></i>
                                    <?php echo ucfirst($movie['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="5" class="no-data">No movies found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 4: Announcements -->
    <div id="tab-announcements" class="tab-content">
        <div class="section-header">
            <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
            <button class="add-btn" onclick="openAnnouncementModal()"><i class="fas fa-plus"></i> Add Announcement</button>
        </div>
        
        <div class="announcements-list">
            <?php if ($announcements && $announcements->num_rows > 0): ?>
                <?php while ($announcement = $announcements->fetch_assoc()): ?>
                    <div class="announcement-card <?php echo $announcement['type']; ?> <?php echo $announcement['is_pinned'] ? 'pinned' : ''; ?>">
                        <div class="announcement-header">
                            <div class="announcement-title">
                                <?php if ($announcement['is_pinned']): ?>
                                    <i class="fas fa-thumbtack"></i>
                                <?php endif; ?>
                                <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                <span class="announcement-type <?php echo $announcement['type']; ?>">
                                    <i class="fas fa-<?php echo $announcement['type'] == 'info' ? 'info-circle' : ($announcement['type'] == 'success' ? 'check-circle' : ($announcement['type'] == 'warning' ? 'exclamation-triangle' : ($announcement['type'] == 'danger' ? 'times-circle' : 'bullhorn'))); ?>"></i>
                                    <?php echo ucfirst($announcement['type']); ?>
                                </span>
                            </div>
                            <div class="announcement-actions">
                                <button class="action-icon edit-announcement" onclick="editAnnouncement(<?php echo htmlspecialchars(json_encode($announcement)); ?>)"><i class="fas fa-edit"></i></button>
                                <button class="action-icon delete" onclick="deleteAnnouncement(<?php echo $announcement['id']; ?>, '<?php echo addslashes($announcement['title']); ?>')"><i class="fas fa-trash-alt"></i></button>
                            </div>
                        </div>
                        <div class="announcement-content">
                            <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                        </div>
                        <div class="announcement-footer">
                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($announcement['username'] ?? 'System'); ?></span>
                            <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($announcement['created_at'])); ?></span>
                            <?php if ($announcement['start_date']): ?>
                                <span><i class="fas fa-play"></i> <?php echo date('M d, Y', strtotime($announcement['start_date'])); ?></span>
                            <?php endif; ?>
                            <?php if ($announcement['end_date']): ?>
                                <span><i class="fas fa-stop"></i> <?php echo date('M d, Y', strtotime($announcement['end_date'])); ?></span>
                            <?php endif; ?>
                            <span class="announcement-status <?php echo $announcement['status']; ?>"><?php echo ucfirst($announcement['status']); ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-bullhorn"></i>
                    <p>No announcements yet</p>
                    <button class="add-btn" onclick="openAnnouncementModal()">Create First Announcement</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab 5: Homepage Settings -->
    <div id="tab-settings" class="tab-content">
        <div class="section-header">
            <h3><i class="fas fa-cog"></i> Homepage Settings</h3>
        </div>
        
        <form method="POST" action="" enctype="multipart/form-data" class="settings-form">
            <div class="settings-grid">
                <div class="setting-group">
                    <label><i class="fas fa-heading"></i> Hero Title</label>
                    <input type="text" name="settings[hero_title]" value="<?php echo htmlspecialchars($homepage_settings['hero_title']['setting_value'] ?? ''); ?>" class="form-control">
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-align-left"></i> Hero Subtitle</label>
                    <textarea name="settings[hero_subtitle]" rows="3" class="form-control"><?php echo htmlspecialchars($homepage_settings['hero_subtitle']['setting_value'] ?? ''); ?></textarea>
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-image"></i> Hero Background Image</label>
                    <input type="file" name="hero_background" accept="image/*" class="form-control">
                    <?php if (!empty($homepage_settings['hero_background']['setting_value'])): ?>
                        <div class="current-image">
                            <img src="../<?php echo $homepage_settings['hero_background']['setting_value']; ?>" alt="Current Hero Background" style="max-height: 100px;">
                            <small>Current background</small>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-star"></i> Featured Section Title</label>
                    <input type="text" name="settings[featured_title]" value="<?php echo htmlspecialchars($homepage_settings['featured_title']['setting_value'] ?? 'Featured Movies'); ?>" class="form-control">
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-fire"></i> Popular Section Title</label>
                    <input type="text" name="settings[popular_title]" value="<?php echo htmlspecialchars($homepage_settings['popular_title']['setting_value'] ?? 'Popular Now'); ?>" class="form-control">
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-chart-line"></i> Trending Section Title</label>
                    <input type="text" name="settings[trending_title]" value="<?php echo htmlspecialchars($homepage_settings['trending_title']['setting_value'] ?? 'Trending Now'); ?>" class="form-control">
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-thumbs-up"></i> Recommended Section Title</label>
                    <input type="text" name="settings[recommended_title]" value="<?php echo htmlspecialchars($homepage_settings['recommended_title']['setting_value'] ?? 'Recommended For You'); ?>" class="form-control">
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-image"></i> Site Logo</label>
                    <input type="file" name="site_logo" accept="image/*" class="form-control">
                    <?php if (!empty($homepage_settings['site_logo']['setting_value'])): ?>
                        <div class="current-image">
                            <img src="../<?php echo $homepage_settings['site_logo']['setting_value']; ?>" alt="Current Logo" style="max-height: 50px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="setting-group">
                    <label><i class="fas fa-heart"></i> Site Favicon</label>
                    <input type="file" name="site_favicon" accept="image/*" class="form-control">
                    <?php if (!empty($homepage_settings['site_favicon']['setting_value'])): ?>
                        <div class="current-image">
                            <img src="../<?php echo $homepage_settings['site_favicon']['setting_value']; ?>" alt="Current Favicon" style="max-height: 32px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="setting-group full-width">
                    <label><i class="fas fa-file-alt"></i> Footer Text</label>
                    <textarea name="settings[footer_text]" rows="3" class="form-control"><?php echo htmlspecialchars($homepage_settings['footer_text']['setting_value'] ?? '© 2024 LunarMovie. All rights reserved.'); ?></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="save_settings" class="btn-submit"><i class="fas fa-save"></i> Save Settings</button>
            </div>
        </form>
    </div>

    <!-- Banner Modal -->
    <div id="bannerModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-images"></i> <span id="bannerModalTitle">Add New Banner</span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" id="bannerForm">
                <input type="hidden" name="banner_id" id="banner_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-heading"></i> Title *</label>
                            <input type="text" name="title" id="banner_title" required placeholder="Banner title">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> Position</label>
                            <input type="number" name="position" id="banner_position" value="0" placeholder="Display order">
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Subtitle</label>
                        <textarea name="subtitle" id="banner_subtitle" rows="2" placeholder="Banner description"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> Link Type</label>
                            <select name="link_type" id="banner_link_type" onchange="toggleLinkFields()">
                                <option value="movie">Movie/Series (Watch Page)</option>
                                <option value="external">External URL</option>
                                <option value="page">Internal Page</option>
                            </select>
                            <small>Choose "Movie/Series" to redirect to the watch page</small>
                        </div>
                        <div class="form-group" id="movie_select_group">
                            <label><i class="fas fa-film"></i> Select Movie/Series</label>
                            <select name="movie_id" id="banner_movie_id">
                                <option value="">-- Select Movie/Series --</option>
                                <?php 
                                $movies_reset = $conn->query("SELECT id, title FROM movies WHERE status = 'published' ORDER BY title");
                                if ($movies_reset && $movies_reset->num_rows > 0):
                                    while ($movie = $movies_reset->fetch_assoc()): ?>
                                        <option value="<?php echo $movie['id']; ?>"><?php echo htmlspecialchars($movie['title']); ?></option>
                                    <?php endwhile;
                                endif; ?>
                            </select>
                            <small>Select the movie/series to link to</small>
                        </div>
                        <div class="form-group" id="external_url_group" style="display: none;">
                            <label><i class="fas fa-external-link-alt"></i> External URL</label>
                            <input type="url" name="link_value" id="banner_link_value" placeholder="https://example.com">
                            <small>Will open in a new tab</small>
                        </div>
                        <div class="form-group" id="page_url_group" style="display: none;">
                            <label><i class="fas fa-file-alt"></i> Internal Page URL</label>
                            <input type="text" name="link_value" id="banner_page_value" placeholder="/about.php or /contact.php">
                            <small>Enter the internal page path (e.g., /about.php)</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Button Text</label>
                        <input type="text" name="button_text" id="banner_button_text" value="Watch Now">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Banner Image *</label>
                            <input type="file" name="banner_image" id="banner_image" accept="image/*">
                            <small>Recommended: 1920x800px</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status" id="banner_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-play"></i> Start Date</label>
                            <input type="date" name="start_date" id="banner_start_date">
                            <small>Leave empty for immediate display</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-stop"></i> End Date</label>
                            <input type="date" name="end_date" id="banner_end_date">
                            <small>Leave empty for no expiration</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="add_banner" id="bannerSubmitBtn" class="btn-submit"><i class="fas fa-save"></i> Save Banner</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Featured Modal -->
    <div id="featuredModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-star"></i> Add to Featured Section</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-film"></i> Select Movie/Series</label>
                        <select name="movie_id" required>
                            <option value="">-- Select --</option>
                            <?php 
                            $movies_reset = $conn->query("SELECT id, title, is_series FROM movies WHERE status = 'published' ORDER BY title");
                            if ($movies_reset && $movies_reset->num_rows > 0):
                                while ($movie = $movies_reset->fetch_assoc()): ?>
                                    <option value="<?php echo $movie['id']; ?>"><?php echo htmlspecialchars($movie['title']); ?> (<?php echo $movie['is_series'] ? 'Series' : 'Movie'; ?>)</option>
                                <?php endwhile;
                            endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-layer-group"></i> Section</label>
                        <select name="section" required>
                            <option value="featured">Featured Movies</option>
                            <option value="trending">Trending Now</option>
                            <option value="popular">Popular</option>
                            <option value="recommended">Recommended</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-up"></i> Display Order</label>
                        <input type="number" name="display_order" value="0" placeholder="0 = first">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="add_featured" class="btn-submit"><i class="fas fa-plus"></i> Add to Section</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Announcement Modal -->
    <div id="announcementModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-bullhorn"></i> <span id="announcementModalTitle">Add New Announcement</span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="announcementForm">
                <input type="hidden" name="announcement_id" id="announcement_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Title *</label>
                        <input type="text" name="title" id="announcement_title" required placeholder="Announcement title">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Content *</label>
                        <textarea name="content" id="announcement_content" rows="5" required placeholder="Announcement content"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Type</label>
                            <select name="type" id="announcement_type">
                                <option value="info">Info</option>
                                <option value="success">Success</option>
                                <option value="warning">Warning</option>
                                <option value="danger">Danger</option>
                                <option value="primary">Primary</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-thumbtack"></i> Pin to Top</label>
                            <select name="is_pinned" id="announcement_pinned">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-play"></i> Start Date</label>
                            <input type="datetime-local" name="start_date" id="announcement_start">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-stop"></i> End Date</label>
                            <input type="datetime-local" name="end_date" id="announcement_end">
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status</label>
                        <select name="status" id="announcement_status">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="submit" name="add_announcement" id="announcementSubmitBtn" class="btn-submit"><i class="fas fa-save"></i> Save Announcement</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   CONTENT MANAGEMENT SYSTEM STYLES
   ============================================ */

/* Tabs */
.cms-tabs {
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

/* Section Headers */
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

.add-btn, .update-trending-btn {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    color: #0a0c12;
    padding: 0.6rem 1.2rem;
    border-radius: 40px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.add-btn:hover, .update-trending-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

.update-trending-btn {
    background: rgba(192, 185, 255, 0.15);
    color: #c0b9ff;
}

/* Banners Grid */
.banners-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.banner-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
    transition: all 0.3s ease;
}

.banner-card:hover {
    transform: translateY(-5px);
    border-color: rgba(192, 185, 255, 0.3);
}

.banner-image {
    position: relative;
    height: 180px;
    overflow: hidden;
    background: rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
}

.banner-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    text-align: center;
    color: #9ca3af;
}

.banner-overlay {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    gap: 8px;
}

.banner-position, .banner-status {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
}

.banner-status.active {
    background: rgba(76, 175, 80, 0.8);
    color: #fff;
}

.banner-status.inactive {
    background: rgba(156, 163, 175, 0.8);
    color: #fff;
}

.banner-info {
    padding: 1rem;
}

.banner-info h4 {
    font-size: 1rem;
    margin-bottom: 0.5rem;
}

.banner-info p {
    font-size: 0.8rem;
    color: #9ca3af;
    margin-bottom: 0.8rem;
    line-height: 1.4;
}

.banner-meta {
    display: flex;
    gap: 1rem;
    font-size: 0.7rem;
    color: #9ca3af;
    margin-bottom: 1rem;
}

.banner-meta i {
    margin-right: 4px;
}

.banner-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
}

/* Featured Sections */
.featured-sections {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.featured-section {
    background: rgba(18, 21, 30, 0.6);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
}

.featured-section h4 {
    padding: 1rem 1.5rem;
    background: rgba(192, 185, 255, 0.05);
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    font-size: 1rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
}

.featured-list {
    padding: 1rem;
}

.featured-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.8rem;
    background: rgba(192, 185, 255, 0.03);
    border-radius: 16px;
    margin-bottom: 0.8rem;
    transition: all 0.2s;
}

.featured-item:hover {
    background: rgba(192, 185, 255, 0.08);
}

.featured-thumb {
    width: 60px;
    height: 80px;
    border-radius: 8px;
    background: rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}

.featured-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.featured-thumb i {
    font-size: 1.5rem;
    color: #c0b9ff;
}

.featured-info {
    flex: 1;
}

.featured-title {
    font-weight: 600;
    margin-bottom: 4px;
}

.featured-stats {
    display: flex;
    gap: 1rem;
    font-size: 0.7rem;
    color: #9ca3af;
}

.featured-stats i {
    margin-right: 3px;
}

.featured-order {
    font-size: 0.7rem;
    color: #c0b9ff;
    background: rgba(192, 185, 255, 0.1);
    padding: 4px 8px;
    border-radius: 20px;
}

.remove-featured {
    background: rgba(255, 107, 107, 0.2);
    border: none;
    color: #ff6b6b;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.remove-featured:hover {
    background: rgba(255, 107, 107, 0.3);
    transform: scale(1.05);
}

.empty-section {
    text-align: center;
    padding: 2rem;
    color: #9ca3af;
    font-size: 0.85rem;
}

/* Trending Info */
.trending-info {
    margin-bottom: 2rem;
}

.info-card {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 20px;
    padding: 1.5rem;
    display: flex;
    gap: 1rem;
    border-left: 3px solid #c0b9ff;
}

.info-card i {
    font-size: 2rem;
    color: #c0b9ff;
}

.info-card h4 {
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.info-card p {
    color: #9ca3af;
    margin-bottom: 0.5rem;
    font-size: 0.85rem;
}

.info-card ul {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
    color: #9ca3af;
    font-size: 0.85rem;
}

.info-card li {
    margin: 0.25rem 0;
}

.trending-score {
    display: inline-block;
    padding: 4px 12px;
    background: rgba(255, 193, 7, 0.2);
    border-radius: 30px;
    color: #ffc107;
    font-weight: 600;
}

/* Announcements List */
.announcements-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.announcement-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
    transition: all 0.3s;
}

.announcement-card.pinned {
    border-left: 4px solid #ffc107;
}

.announcement-card.info { border-top: 3px solid #17a2b8; }
.announcement-card.success { border-top: 3px solid #28a745; }
.announcement-card.warning { border-top: 3px solid #ffc107; }
.announcement-card.danger { border-top: 3px solid #dc3545; }
.announcement-card.primary { border-top: 3px solid #c0b9ff; }

.announcement-header {
    padding: 1rem 1.5rem;
    background: rgba(192, 185, 255, 0.03);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.announcement-title {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.announcement-title i.fa-thumbtack {
    color: #ffc107;
    font-size: 0.9rem;
}

.announcement-title h4 {
    font-size: 1rem;
    margin: 0;
}

.announcement-type {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
}

.announcement-type.info { background: rgba(23, 162, 184, 0.2); color: #17a2b8; }
.announcement-type.success { background: rgba(40, 167, 69, 0.2); color: #28a745; }
.announcement-type.warning { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
.announcement-type.danger { background: rgba(220, 53, 69, 0.2); color: #dc3545; }
.announcement-type.primary { background: rgba(192, 185, 255, 0.2); color: #c0b9ff; }

.announcement-content {
    padding: 1rem 1.5rem;
    color: #edeef2;
    line-height: 1.6;
    font-size: 0.9rem;
}

.announcement-footer {
    padding: 0.8rem 1.5rem;
    background: rgba(192, 185, 255, 0.02);
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    font-size: 0.7rem;
    color: #9ca3af;
}

.announcement-footer i {
    margin-right: 4px;
}

.announcement-status {
    margin-left: auto;
    padding: 2px 8px;
    border-radius: 20px;
}

.announcement-status.published { background: rgba(76, 175, 80, 0.2); color: #4caf50; }
.announcement-status.draft { background: rgba(255, 152, 0, 0.2); color: #ff9800; }
.announcement-status.archived { background: rgba(156, 163, 175, 0.2); color: #9ca3af; }

/* Settings Form */
.settings-form {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    padding: 1.5rem;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 1.5rem;
}

.setting-group {
    margin-bottom: 0;
}

.setting-group.full-width {
    grid-column: 1 / -1;
}

.setting-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
    font-size: 0.85rem;
    font-weight: 500;
}

.setting-group label i {
    margin-right: 6px;
}

.setting-group .form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
}

.setting-group .form-control:focus {
    outline: none;
    border-color: #c0b9ff;
}

.setting-group textarea.form-control {
    resize: vertical;
    font-family: inherit;
}

.current-image {
    margin-top: 0.5rem;
    text-align: center;
}

.current-image img {
    max-width: 100%;
    border-radius: 8px;
}

.current-image small {
    display: block;
    color: #9ca3af;
    font-size: 0.7rem;
    margin-top: 4px;
}

.form-actions {
    margin-top: 2rem;
    text-align: right;
}

.btn-submit {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    color: #0a0c12;
    padding: 0.75rem 2rem;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

/* Action Icons */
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

/* Movies Table */
.movies-table-container {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow-x: auto;
}

.movies-table {
    width: 100%;
    border-collapse: collapse;
}

.movies-table th {
    text-align: left;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    font-size: 0.75rem;
    font-weight: 600;
    color: #c0b9ff;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.movies-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.movie-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.movie-thumbnail-small {
    width: 50px;
    height: 70px;
    border-radius: 8px;
    background: rgba(192, 185, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.movie-thumbnail-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.movie-thumbnail-small i {
    font-size: 1.5rem;
    color: #c0b9ff;
}

.movie-title {
    font-weight: 600;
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

.status-badge.published {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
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
    max-width: 800px;
    max-height: 85vh;
    overflow: hidden;
    border: 1px solid rgba(192, 185, 255, 0.25);
    animation: modalSlideUp 0.3s ease;
}

.modal-large {
    max-width: 1000px;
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
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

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
    transition: all 0.2s;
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

.btn-cancel {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
    padding: 0.6rem 1.2rem;
    border-radius: 40px;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-cancel:hover {
    background: rgba(156, 163, 175, 0.3);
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

.no-data p {
    margin-bottom: 1rem;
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
    .cms-tabs {
        flex-direction: column;
        border-radius: 20px;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .settings-grid {
        grid-template-columns: 1fr;
    }
    .banners-grid {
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

// Tab Switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const tabId = this.dataset.tab;
        
        // Update active tab button
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        // Update active tab content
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

// Banner Functions
function openBannerModal() {
    document.getElementById('bannerModalTitle').textContent = 'Add New Banner';
    document.getElementById('bannerForm').reset();
    document.getElementById('banner_id').value = '';
    document.getElementById('banner_image').required = false;
    document.getElementById('bannerSubmitBtn').name = 'add_banner';
    toggleLinkFields();
    document.getElementById('bannerModal').style.display = 'flex';
}

function editBanner(banner) {
    document.getElementById('bannerModalTitle').textContent = 'Edit Banner';
    document.getElementById('banner_id').value = banner.id;
    document.getElementById('banner_title').value = banner.title;
    document.getElementById('banner_subtitle').value = banner.subtitle || '';
    document.getElementById('banner_position').value = banner.position;
    document.getElementById('banner_button_text').value = banner.button_text;
    document.getElementById('banner_status').value = banner.status;
    document.getElementById('banner_start_date').value = banner.start_date || '';
    document.getElementById('banner_end_date').value = banner.end_date || '';
    document.getElementById('banner_image').required = false;
    document.getElementById('bannerSubmitBtn').name = 'edit_banner';
    
    // Handle link type
    if (banner.link_type === 'movie' && banner.movie_id) {
        document.getElementById('banner_link_type').value = 'movie';
        document.getElementById('banner_movie_id').value = banner.movie_id;
        toggleLinkFields();
    } else if (banner.link_type === 'external') {
        document.getElementById('banner_link_type').value = 'external';
        document.getElementById('banner_link_value').value = banner.link_value || '';
        toggleLinkFields();
    } else {
        document.getElementById('banner_link_type').value = 'page';
        document.getElementById('banner_page_value').value = banner.link_value || '';
        toggleLinkFields();
    }
    
    document.getElementById('bannerModal').style.display = 'flex';
}

function deleteBanner(id, title) {
    if (confirm(`Are you sure you want to delete the banner "${title}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="delete_banner" value="1">
            <input type="hidden" name="banner_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleLinkFields() {
    const linkType = document.getElementById('banner_link_type').value;
    const movieGroup = document.getElementById('movie_select_group');
    const externalGroup = document.getElementById('external_url_group');
    const pageGroup = document.getElementById('page_url_group');
    
    // Hide all groups first
    movieGroup.style.display = 'none';
    externalGroup.style.display = 'none';
    pageGroup.style.display = 'none';
    
    // Show appropriate group
    if (linkType === 'movie') {
        movieGroup.style.display = 'block';
        document.getElementById('banner_movie_id').required = true;
        if (document.getElementById('banner_link_value')) document.getElementById('banner_link_value').required = false;
        if (document.getElementById('banner_page_value')) document.getElementById('banner_page_value').required = false;
    } else if (linkType === 'external') {
        externalGroup.style.display = 'block';
        document.getElementById('banner_movie_id').required = false;
        document.getElementById('banner_link_value').required = true;
        if (document.getElementById('banner_page_value')) document.getElementById('banner_page_value').required = false;
    } else if (linkType === 'page') {
        pageGroup.style.display = 'block';
        document.getElementById('banner_movie_id').required = false;
        if (document.getElementById('banner_link_value')) document.getElementById('banner_link_value').required = false;
        document.getElementById('banner_page_value').required = true;
    }
}

// Featured Functions
function openFeaturedModal() {
    document.getElementById('featuredModal').style.display = 'flex';
}

// Announcement Functions
function openAnnouncementModal() {
    document.getElementById('announcementModalTitle').textContent = 'Add New Announcement';
    document.getElementById('announcementForm').reset();
    document.getElementById('announcement_id').value = '';
    document.getElementById('announcementSubmitBtn').name = 'add_announcement';
    document.getElementById('announcementModal').style.display = 'flex';
}

function editAnnouncement(announcement) {
    document.getElementById('announcementModalTitle').textContent = 'Edit Announcement';
    document.getElementById('announcement_id').value = announcement.id;
    document.getElementById('announcement_title').value = announcement.title;
    document.getElementById('announcement_content').value = announcement.content;
    document.getElementById('announcement_type').value = announcement.type;
    document.getElementById('announcement_pinned').value = announcement.is_pinned;
    document.getElementById('announcement_status').value = announcement.status;
    
    if (announcement.start_date) {
        document.getElementById('announcement_start').value = announcement.start_date.replace(' ', 'T');
    }
    if (announcement.end_date) {
        document.getElementById('announcement_end').value = announcement.end_date.replace(' ', 'T');
    }
    
    document.getElementById('announcementSubmitBtn').name = 'edit_announcement';
    document.getElementById('announcementModal').style.display = 'flex';
}

function deleteAnnouncement(id, title) {
    if (confirm(`Are you sure you want to delete the announcement "${title}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="delete_announcement" value="1">
            <input type="hidden" name="announcement_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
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