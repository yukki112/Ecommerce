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

// Handle movie actions
$message = '';
$messageType = '';

// Add New Movie
// Add New Movie - Replace this section
if (isset($_POST['add_movie'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $cast = mysqli_real_escape_string($conn, $_POST['cast']);
    $director = mysqli_real_escape_string($conn, $_POST['director']);
    $release_date = $_POST['release_date'];
    $duration = intval($_POST['duration']);
    $rating = floatval($_POST['rating']);
    $trailer_url = mysqli_real_escape_string($conn, $_POST['trailer_url']);
    // FIX: Get the actual value from select dropdown
    $download_enabled = isset($_POST['download_enabled']) ? intval($_POST['download_enabled']) : 0;
    $status = $_POST['status'];
    // FIX: Get the actual value from select dropdown
    $is_series = isset($_POST['is_series']) ? intval($_POST['is_series']) : 0;
    $content_type = $is_series ? 'series' : 'movie';
    
    // Generate unique movie_id
    $movie_id = 'MOV-' . strtoupper(uniqid());
    
    // Handle thumbnail upload
    $thumbnail = '';
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $target_dir = "../uploads/movies/thumbnails/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $thumbnail = $target_dir . $movie_id . '_thumb.' . $extension;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbnail);
        $thumbnail = str_replace('../', '', $thumbnail);
    }
    
    // Handle poster upload
    $poster = '';
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] == 0) {
        $target_dir = "../uploads/movies/posters/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
        $poster = $target_dir . $movie_id . '_poster.' . $extension;
        move_uploaded_file($_FILES['poster']['tmp_name'], $poster);
        $poster = str_replace('../', '', $poster);
    }
    
    $stmt = $conn->prepare("INSERT INTO movies (movie_id, title, description, genre, cast, director, release_date, duration, rating, trailer_url, thumbnail, poster, download_enabled, status, is_series) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssidsssisi", $movie_id, $title, $description, $genre, $cast, $director, $release_date, $duration, $rating, $trailer_url, $thumbnail, $poster, $download_enabled, $status, $is_series);
    
    if ($stmt->execute()) {
        $movie_db_id = $stmt->insert_id;
        
        // Handle video files for different qualities
        if (isset($_FILES['video_480p']) && $_FILES['video_480p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '480p', $_FILES['video_480p']);
        }
        if (isset($_FILES['video_720p']) && $_FILES['video_720p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '720p', $_FILES['video_720p']);
        }
        if (isset($_FILES['video_1080p']) && $_FILES['video_1080p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '1080p', $_FILES['video_1080p']);
        }
        
        // Handle external URLs
        if (!empty($_POST['external_url_480p'])) {
            saveExternalVideo($conn, $movie_db_id, '480p', $_POST['external_url_480p']);
        }
        if (!empty($_POST['external_url_720p'])) {
            saveExternalVideo($conn, $movie_db_id, '720p', $_POST['external_url_720p']);
        }
        if (!empty($_POST['external_url_1080p'])) {
            saveExternalVideo($conn, $movie_db_id, '1080p', $_POST['external_url_1080p']);
        }
        
        // Handle series episodes
        if ($is_series && isset($_POST['episode_links']) && is_array($_POST['episode_links'])) {
            $episode_titles = isset($_POST['episode_titles']) ? $_POST['episode_titles'] : [];
            $episode_numbers = isset($_POST['episode_numbers']) ? $_POST['episode_numbers'] : [];
            $episode_qualities = isset($_POST['episode_qualities']) ? $_POST['episode_qualities'] : [];
            saveSeriesEpisodes($conn, $movie_db_id, $_POST['episode_links'], $episode_titles, $episode_qualities);
        }
        
        // Handle subtitles
        if (isset($_FILES['subtitles']) && is_array($_FILES['subtitles']['name'])) {
            for ($i = 0; $i < count($_FILES['subtitles']['name']); $i++) {
                if ($_FILES['subtitles']['error'][$i] == 0 && !empty($_FILES['subtitles']['name'][$i])) {
                    $language = isset($_POST['subtitle_language'][$i]) ? $_POST['subtitle_language'][$i] : 'Unknown';
                    saveSubtitle($conn, $movie_db_id, $language, $_FILES['subtitles']['tmp_name'][$i], $_FILES['subtitles']['name'][$i]);
                }
            }
        }
        
        $message = "Movie/Series added successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'add_movie', "Added new $content_type: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to add movie: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Edit Movie
// Edit Movie - Replace this section
if (isset($_POST['edit_movie'])) {
    $movie_db_id = intval($_POST['movie_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $cast = mysqli_real_escape_string($conn, $_POST['cast']);
    $director = mysqli_real_escape_string($conn, $_POST['director']);
    $release_date = $_POST['release_date'];
    $duration = intval($_POST['duration']);
    $rating = floatval($_POST['rating']);
    $trailer_url = mysqli_real_escape_string($conn, $_POST['trailer_url']);
    // FIX: Get the actual value from select dropdown
    $download_enabled = isset($_POST['download_enabled']) ? intval($_POST['download_enabled']) : 0;
    $status = $_POST['status'];
    // FIX: Get the actual value from select dropdown
    $is_series = isset($_POST['is_series']) ? intval($_POST['is_series']) : 0;
    $content_type = $is_series ? 'series' : 'movie';
    
    // Get current movie data
    $current_movie = $conn->query("SELECT thumbnail, poster, movie_id FROM movies WHERE id = $movie_db_id")->fetch_assoc();
    $thumbnail = $current_movie['thumbnail'];
    $poster = $current_movie['poster'];
    
    // Handle thumbnail upload
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $target_dir = "../uploads/movies/thumbnails/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $thumbnail = $target_dir . $current_movie['movie_id'] . '_thumb.' . $extension;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbnail);
        $thumbnail = str_replace('../', '', $thumbnail);
    }
    
    // Handle poster upload
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] == 0) {
        $target_dir = "../uploads/movies/posters/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $extension = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
        $poster = $target_dir . $current_movie['movie_id'] . '_poster.' . $extension;
        move_uploaded_file($_FILES['poster']['tmp_name'], $poster);
        $poster = str_replace('../', '', $poster);
    }
    
    $sql = "UPDATE movies SET title=?, description=?, genre=?, cast=?, director=?, release_date=?, duration=?, rating=?, trailer_url=?, thumbnail=?, poster=?, download_enabled=?, status=?, is_series=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssidsssissi", $title, $description, $genre, $cast, $director, $release_date, $duration, $rating, $trailer_url, $thumbnail, $poster, $download_enabled, $status, $is_series, $movie_db_id);
    
    if ($stmt->execute()) {
        // Handle new video files
        if (isset($_FILES['video_480p']) && $_FILES['video_480p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '480p', $_FILES['video_480p']);
        }
        if (isset($_FILES['video_720p']) && $_FILES['video_720p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '720p', $_FILES['video_720p']);
        }
        if (isset($_FILES['video_1080p']) && $_FILES['video_1080p']['error'] == 0) {
            saveVideoFile($conn, $movie_db_id, '1080p', $_FILES['video_1080p']);
        }
        
        // Handle new external URLs
        if (!empty($_POST['external_url_480p'])) {
            saveExternalVideo($conn, $movie_db_id, '480p', $_POST['external_url_480p']);
        }
        if (!empty($_POST['external_url_720p'])) {
            saveExternalVideo($conn, $movie_db_id, '720p', $_POST['external_url_720p']);
        }
        if (!empty($_POST['external_url_1080p'])) {
            saveExternalVideo($conn, $movie_db_id, '1080p', $_POST['external_url_1080p']);
        }
        
        // Handle series episodes
        if ($is_series && isset($_POST['episode_links']) && is_array($_POST['episode_links'])) {
            $episode_titles = isset($_POST['episode_titles']) ? $_POST['episode_titles'] : [];
            $episode_numbers = isset($_POST['episode_numbers']) ? $_POST['episode_numbers'] : [];
            $episode_qualities = isset($_POST['episode_qualities']) ? $_POST['episode_qualities'] : [];
            saveSeriesEpisodes($conn, $movie_db_id, $_POST['episode_links'], $episode_titles, $episode_qualities);
        }
        
        // Handle new subtitles
        if (isset($_FILES['subtitles']) && is_array($_FILES['subtitles']['name'])) {
            for ($i = 0; $i < count($_FILES['subtitles']['name']); $i++) {
                if ($_FILES['subtitles']['error'][$i] == 0 && !empty($_FILES['subtitles']['name'][$i])) {
                    $language = isset($_POST['subtitle_language'][$i]) ? $_POST['subtitle_language'][$i] : 'Unknown';
                    saveSubtitle($conn, $movie_db_id, $language, $_FILES['subtitles']['tmp_name'][$i], $_FILES['subtitles']['name'][$i]);
                }
            }
        }
        
        $message = "Movie/Series updated successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'edit_movie', "Edited $content_type: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update movie: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Delete Movie
if (isset($_POST['delete_movie'])) {
    $movie_id = intval($_POST['movie_id']);
    
    // Get movie title for logging
    $movie_data = $conn->query("SELECT title, is_series FROM movies WHERE id = $movie_id")->fetch_assoc();
    $title = $movie_data['title'];
    $content_type = $movie_data['is_series'] ? 'series' : 'movie';
    
    $stmt = $conn->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->bind_param("i", $movie_id);
    if ($stmt->execute()) {
        $message = "Movie/Series deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_movie', "Deleted $content_type: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete movie.";
        $messageType = "error";
    }
    $stmt->close();
}

// Delete Video
if (isset($_POST['delete_video'])) {
    $video_id = intval($_POST['video_id']);
    $movie_id = intval($_POST['movie_id']);
    
    $stmt = $conn->prepare("DELETE FROM movie_videos WHERE id = ?");
    $stmt->bind_param("i", $video_id);
    if ($stmt->execute()) {
        $message = "Video removed successfully!";
        $messageType = "success";
    } else {
        $message = "Failed to remove video.";
        $messageType = "error";
    }
    $stmt->close();
}

// Delete Episode
if (isset($_POST['delete_episode'])) {
    $episode_id = intval($_POST['episode_id']);
    
    $stmt = $conn->prepare("DELETE FROM movie_videos WHERE id = ?");
    $stmt->bind_param("i", $episode_id);
    if ($stmt->execute()) {
        $message = "Episode removed successfully!";
        $messageType = "success";
    } else {
        $message = "Failed to remove episode.";
        $messageType = "error";
    }
    $stmt->close();
}

// Delete Subtitle
if (isset($_POST['delete_subtitle'])) {
    $subtitle_id = intval($_POST['subtitle_id']);
    
    $stmt = $conn->prepare("DELETE FROM subtitles WHERE id = ?");
    $stmt->bind_param("i", $subtitle_id);
    if ($stmt->execute()) {
        $message = "Subtitle removed successfully!";
        $messageType = "success";
    } else {
        $message = "Failed to remove subtitle.";
        $messageType = "error";
    }
    $stmt->close();
}

// Add Video
if (isset($_POST['add_video'])) {
    $movie_id = intval($_POST['movie_id']);
    $quality = $_POST['quality'];
    $is_downloadable = isset($_POST['is_downloadable']) ? 1 : 0;
    
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] == 0) {
        saveVideoFile($conn, $movie_id, $quality, $_FILES['video_file']);
        $message = "Video added successfully!";
        $messageType = "success";
    } elseif (!empty($_POST['external_url'])) {
        saveExternalVideo($conn, $movie_id, $quality, $_POST['external_url']);
        $message = "Video added successfully!";
        $messageType = "success";
    }
}

// Add Episode
if (isset($_POST['add_episode'])) {
    $movie_id = intval($_POST['movie_id']);
    $episode_title = mysqli_real_escape_string($conn, $_POST['episode_title']);
    $episode_number = intval($_POST['episode_number']);
    $quality = $_POST['quality'];
    $external_url = mysqli_real_escape_string($conn, $_POST['external_url']);
    
    if (!empty($external_url)) {
        $stmt = $conn->prepare("INSERT INTO movie_videos (movie_id, quality, external_url, file_path) VALUES (?, ?, ?, ?)");
        $episode_desc = "Episode $episode_number: $episode_title";
        $stmt->bind_param("isss", $movie_id, $quality, $external_url, $episode_desc);
        $stmt->execute();
        $stmt->close();
        $message = "Episode added successfully!";
        $messageType = "success";
    }
}

// Add Subtitle
if (isset($_POST['add_subtitle'])) {
    $movie_id = intval($_POST['movie_id']);
    $language = mysqli_real_escape_string($conn, $_POST['language']);
    
    if (isset($_FILES['subtitle_file']) && $_FILES['subtitle_file']['error'] == 0) {
        saveSubtitle($conn, $movie_id, $language, $_FILES['subtitle_file']['tmp_name'], $_FILES['subtitle_file']['name']);
        $message = "Subtitle added successfully!";
        $messageType = "success";
    }
}

// Helper functions
function saveVideoFile($conn, $movie_id, $quality, $file) {
    $target_dir = "../uploads/movies/videos/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $movie_id . '_' . $quality . '.' . $extension;
    $filepath = $target_dir . $filename;
    move_uploaded_file($file['tmp_name'], $filepath);
    $filepath_db = str_replace('../', '', $filepath);
    
    $stmt = $conn->prepare("INSERT INTO movie_videos (movie_id, quality, file_path, file_size) VALUES (?, ?, ?, ?)");
    $file_size = $file['size'];
    $stmt->bind_param("issi", $movie_id, $quality, $filepath_db, $file_size);
    $stmt->execute();
    $stmt->close();
}

function saveExternalVideo($conn, $movie_id, $quality, $url) {
    $stmt = $conn->prepare("INSERT INTO movie_videos (movie_id, quality, external_url) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $movie_id, $quality, $url);
    $stmt->execute();
    $stmt->close();
}

function saveSeriesEpisodes($conn, $movie_id, $episode_links, $episode_titles, $episode_qualities) {
    foreach ($episode_links as $index => $url) {
        if (!empty($url)) {
            $quality = isset($episode_qualities[$index]) ? $episode_qualities[$index] : '720p';
            $title = isset($episode_titles[$index]) ? $episode_titles[$index] : "Episode " . ($index + 1);
            $stmt = $conn->prepare("INSERT INTO movie_videos (movie_id, quality, external_url, file_path) VALUES (?, ?, ?, ?)");
            $episode_desc = $title;
            $stmt->bind_param("isss", $movie_id, $quality, $url, $episode_desc);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function saveSubtitle($conn, $movie_id, $language, $tmp_path, $filename) {
    $target_dir = "../uploads/movies/subtitles/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $new_filename = $movie_id . '_' . $language . '_' . $filename;
    $filepath = $target_dir . $new_filename;
    move_uploaded_file($tmp_path, $filepath);
    $filepath_db = str_replace('../', '', $filepath);
    
    $stmt = $conn->prepare("INSERT INTO subtitles (movie_id, language, file_path) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $movie_id, $language, $filepath_db);
    $stmt->execute();
    $stmt->close();
}

function logUserActivity($conn, $user_id, $action, $details, $ip) {
    $stmt = $conn->prepare("INSERT INTO user_activity (user_id, activity_type, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];
$types = "";

if ($search) {
    $where_conditions[] = "(title LIKE ? OR genre LIKE ? OR cast LIKE ?)";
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

if ($type_filter !== 'all') {
    $is_series = $type_filter === 'series' ? 1 : 0;
    $where_conditions[] = "is_series = ?";
    $params[] = $is_series;
    $types .= "i";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM movies $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_movies = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_movies / $limit);
$count_stmt->close();

// Get movies
$sql = "SELECT * FROM movies $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$movies = $stmt->get_result();

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
    SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived,
    SUM(CASE WHEN is_series = 1 THEN 1 ELSE 0 END) as series,
    SUM(CASE WHEN is_series = 0 THEN 1 ELSE 0 END) as movies,
    SUM(views) as total_views
    FROM movies";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get recent movies count
$recent_date = date('Y-m-d', strtotime('-30 days'));
$recent_sql = "SELECT COUNT(*) as recent_count FROM movies WHERE created_at > ?";
$recent_stmt = $conn->prepare($recent_sql);
$recent_stmt->bind_param("s", $recent_date);
$recent_stmt->execute();
$recent_count = $recent_stmt->get_result()->fetch_assoc()['recent_count'];
$recent_stmt->close();

// Get existing episodes for series
$series_episodes = [];
if (isset($_GET['get_episodes']) && isset($_GET['movie_id'])) {
    $movie_id = intval($_GET['movie_id']);
    $episode_stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ? ORDER BY id");
    $episode_stmt->bind_param("i", $movie_id);
    $episode_stmt->execute();
    $episode_result = $episode_stmt->get_result();
    while ($row = $episode_result->fetch_assoc()) {
        $series_episodes[] = $row;
    }
    $episode_stmt->close();
    header('Content-Type: application/json');
    echo json_encode($series_episodes);
    exit();
}
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>Movie Management</h1>
            <p>
                <i class="fas fa-film"></i> 
                Manage movies, series, and video content
                <i class="fas fa-moon"></i>
            </p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <form method="GET" action="" style="display: inline;">
                    <input type="text" name="search" placeholder="Search movies..." value="<?php echo htmlspecialchars($search); ?>">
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
                <i class="fas fa-film"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-label">Total Content</div>
                <div class="stat-trend">All content</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['published']); ?></div>
                <div class="stat-label">Published</div>
                <div class="stat-trend positive">Active content</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-pen-fancy"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['draft']); ?></div>
                <div class="stat-label">Draft</div>
                <div class="stat-trend warning">Needs review</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-archive"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['archived']); ?></div>
                <div class="stat-label">Archived</div>
                <div class="stat-trend danger">Hidden content</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-tv"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['series']); ?></div>
                <div class="stat-label">Series</div>
                <div class="stat-trend">TV Shows</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total_views']); ?></div>
                <div class="stat-label">Total Views</div>
                <div class="stat-trend positive"><i class="fas fa-arrow-up"></i> +<?php echo number_format($recent_count); ?> new</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
        <div class="filter-group">
            <label><i class="fas fa-filter"></i> Status:</label>
            <select id="statusFilter" onchange="window.location.href='?status='+this.value+'&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>'">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                <option value="published" <?php echo $status_filter == 'published' ? 'selected' : ''; ?>>Published</option>
                <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="archived" <?php echo $status_filter == 'archived' ? 'selected' : ''; ?>>Archived</option>
            </select>
        </div>
        <div class="filter-group">
            <label><i class="fas fa-tag"></i> Type:</label>
            <select id="typeFilter" onchange="window.location.href='?type='+this.value+'&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>'">
                <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Content</option>
                <option value="movie" <?php echo $type_filter == 'movie' ? 'selected' : ''; ?>>Movies Only</option>
                <option value="series" <?php echo $type_filter == 'series' ? 'selected' : ''; ?>>Series Only</option>
            </select>
        </div>
        <div class="filter-actions">
            <a href="movies.php" class="reset-btn"><i class="fas fa-sync-alt"></i> Reset Filters</a>
            <button class="add-movie-btn" id="addMovieBtn"><i class="fas fa-plus"></i> Add New Content</button>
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

    <!-- Movies Table -->
    <div class="movies-table-container">
        <table class="movies-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Movie/Series</th>
                    <th>Genre</th>
                    <th>Release Date</th>
                    <th>Duration</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Type</th>
                    <th>Views</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($movies->num_rows > 0): ?>
                    <?php while ($movie = $movies->fetch_assoc()): ?>
                        <tr data-movie-id="<?php echo $movie['id']; ?>">
                            <td class="movie-id">#<?php echo $movie['id']; ?></td>
                            <td class="movie-info-cell">
                                <div class="movie-thumbnail-small">
                                    <?php if ($movie['thumbnail']): ?>
                                        <img src="../<?php echo $movie['thumbnail']; ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-film"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="movie-details">
                                    <div class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                    <div class="movie-desc"><?php echo htmlspecialchars(substr($movie['description'], 0, 50)) . (strlen($movie['description']) > 50 ? '...' : ''); ?></div>
                                </div>
                            </td>
                            <td class="movie-genre"><?php echo htmlspecialchars($movie['genre']); ?></td>
                            <td class="release-date"><?php echo date('M d, Y', strtotime($movie['release_date'])); ?></td>
                            <td class="duration"><?php echo floor($movie['duration'] / 60) . 'h ' . ($movie['duration'] % 60) . 'm'; ?></td>
                            <td class="rating">
                                <span class="rating-badge">
                                    <i class="fas fa-star"></i>
                                    <?php echo number_format($movie['rating'], 1); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($movie['status'] == 'published'): ?>
                                    <span class="status-badge published"><i class="fas fa-check-circle"></i> Published</span>
                                <?php elseif ($movie['status'] == 'draft'): ?>
                                    <span class="status-badge draft"><i class="fas fa-pen-fancy"></i> Draft</span>
                                <?php else: ?>
                                    <span class="status-badge archived"><i class="fas fa-archive"></i> Archived</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="type-badge <?php echo $movie['is_series'] ? 'series' : 'movie'; ?>">
                                    <i class="fas fa-<?php echo $movie['is_series'] ? 'tv' : 'film'; ?>"></i>
                                    <?php echo $movie['is_series'] ? 'Series' : 'Movie'; ?>
                                </span>
                            </td>
                            <td class="views"><?php echo number_format($movie['views']); ?></td>
                            <td class="action-buttons">
                                <button class="action-icon view-details" data-id="<?php echo $movie['id']; ?>" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="action-icon edit-movie" data-id="<?php echo $movie['id']; ?>" data-title="<?php echo htmlspecialchars($movie['title']); ?>" data-description="<?php echo htmlspecialchars($movie['description']); ?>" data-genre="<?php echo htmlspecialchars($movie['genre']); ?>" data-cast="<?php echo htmlspecialchars($movie['cast']); ?>" data-director="<?php echo htmlspecialchars($movie['director']); ?>" data-release-date="<?php echo $movie['release_date']; ?>" data-duration="<?php echo $movie['duration']; ?>" data-rating="<?php echo $movie['rating']; ?>" data-trailer="<?php echo htmlspecialchars($movie['trailer_url']); ?>" data-download-enabled="<?php echo $movie['download_enabled']; ?>" data-status="<?php echo $movie['status']; ?>" data-is-series="<?php echo $movie['is_series']; ?>" title="Edit Content">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-icon manage-videos" data-id="<?php echo $movie['id']; ?>" data-title="<?php echo htmlspecialchars($movie['title']); ?>" data-is-series="<?php echo $movie['is_series']; ?>" title="Manage Videos/Episodes">
                                    <i class="fas fa-video"></i>
                                </button>
                                <button class="action-icon manage-subtitles" data-id="<?php echo $movie['id']; ?>" data-title="<?php echo htmlspecialchars($movie['title']); ?>" title="Manage Subtitles">
                                    <i class="fas fa-language"></i>
                                </button>
                                <button class="action-icon delete" onclick="showDeleteModal(<?php echo $movie['id']; ?>, '<?php echo htmlspecialchars($movie['title']); ?>')" title="Delete Content">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="no-data">
                            <i class="fas fa-film"></i>
                            <p>No content found</p>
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
            <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav"><i class="fas fa-chevron-left"></i> Previous</a>
        <?php endif; ?>
        
        <div class="page-numbers">
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-nav">Next <i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- View Details Modal (Full Movie Details with Edit & Delete) -->
    <div id="viewDetailsModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-film"></i> Content Details</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="movieDetailsContent">
                    <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading content details...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" id="closeDetailsModal">Close</button>
                <button type="button" class="btn-submit" id="editFromDetailsBtn"><i class="fas fa-edit"></i> Edit Content</button>
                <button type="button" class="btn-danger" id="deleteFromDetailsBtn"><i class="fas fa-trash-alt"></i> Delete Content</button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Movie Modal -->
    <div id="movieModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-film"></i> <span id="modalTitle">Add New Content</span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" id="movieForm">
                <input type="hidden" name="movie_id" id="movie_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-heading"></i> Title *</label>
                            <input type="text" name="title" id="title" required placeholder="Enter movie/series title">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Release Date *</label>
                            <div class="date-selector">
                                <select id="release_month" class="date-select" name="release_month">
                                    <option value="">Month</option>
                                    <option value="01">January</option>
                                    <option value="02">February</option>
                                    <option value="03">March</option>
                                    <option value="04">April</option>
                                    <option value="05">May</option>
                                    <option value="06">June</option>
                                    <option value="07">July</option>
                                    <option value="08">August</option>
                                    <option value="09">September</option>
                                    <option value="10">October</option>
                                    <option value="11">November</option>
                                    <option value="12">December</option>
                                </select>
                                <select id="release_day" class="date-select" name="release_day">
                                    <option value="">Day</option>
                                    <?php for($d = 1; $d <= 31; $d++): ?>
                                        <option value="<?php echo str_pad($d, 2, '0', STR_PAD_LEFT); ?>"><?php echo $d; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select id="release_year" class="date-select" name="release_year">
                                    <option value="">Year</option>
                                    <?php for($y = date('Y'); $y >= 1900; $y--): ?>
                                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <input type="hidden" name="release_date" id="release_date">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description</label>
                        <textarea name="description" id="description" rows="3" placeholder="Enter content description"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tags"></i> Genre</label>
                            <input type="text" name="genre" id="genre" placeholder="Action, Drama, Comedy">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Duration (minutes) *</label>
                            <input type="number" name="duration" id="duration" required placeholder="e.g., 120">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Cast</label>
                            <input type="text" name="cast" id="cast" placeholder="Actor 1, Actor 2, Actor 3">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user-tie"></i> Director</label>
                            <input type="text" name="director" id="director" placeholder="Director name">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Rating (0-10)</label>
                            <input type="number" name="rating" id="rating" step="0.1" min="0" max="10" placeholder="e.g., 8.5">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> Trailer URL</label>
                            <input type="url" name="trailer_url" id="trailer_url" placeholder="YouTube or Vimeo URL">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Thumbnail</label>
                            <input type="file" name="thumbnail" id="thumbnail" accept="image/*">
                            <small>Recommended: 300x450px</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-poster"></i> Poster</label>
                            <input type="file" name="poster" id="poster" accept="image/*">
                            <small>Recommended: 600x900px</small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-download"></i> Download Enabled</label>
                            <select name="download_enabled" id="download_enabled">
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status" id="status">
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tv"></i> Content Type</label>
                        <select name="is_series" id="is_series" onchange="toggleContentType()">
                            <option value="0">Movie</option>
                            <option value="1">Series</option>
                        </select>
                    </div>
                    
                    <!-- Movie Videos Section -->
                    <div id="movieVideosSection" class="video-section">
                        <h4><i class="fas fa-video"></i> Video Files / External Links</h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-hd"></i> 480p Video</label>
                                <input type="file" name="video_480p" accept="video/*">
                                <small>OR</small>
                                <input type="url" name="external_url_480p" placeholder="External video URL">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-hd"></i> 720p Video</label>
                                <input type="file" name="video_720p" accept="video/*">
                                <small>OR</small>
                                <input type="url" name="external_url_720p" placeholder="External video URL">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-hd"></i> 1080p Video</label>
                                <input type="file" name="video_1080p" accept="video/*">
                                <small>OR</small>
                                <input type="url" name="external_url_1080p" placeholder="External video URL">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Series Episodes Section -->
                    <div id="seriesEpisodesSection" class="video-section" style="display: none;">
                        <h4><i class="fas fa-tv"></i> Series Episodes</h4>
                        <div id="episode-fields">
                            <div class="episode-field">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Episode Title</label>
                                        <input type="text" name="episode_titles[]" placeholder="Episode 1" class="episode-title">
                                    </div>
                                    <div class="form-group">
                                        <label>Episode Number</label>
                                        <input type="number" name="episode_numbers[]" placeholder="1" class="episode-number" min="1" value="1">
                                    </div>
                                    <div class="form-group">
                                        <label>Quality</label>
                                        <select name="episode_qualities[]">
                                            <option value="480p">480p</option>
                                            <option value="720p" selected>720p</option>
                                            <option value="1080p">1080p</option>
                                            <option value="4K">4K</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>External Video URL *</label>
                                        <input type="url" name="episode_links[]" placeholder="https://example.com/episode1.mp4">
                                    </div>
                                </div>
                                <button type="button" class="btn-remove-episode" onclick="removeEpisodeField(this)" style="background: rgba(255,107,107,0.2); color: #ff6b6b; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; margin-top: 0.5rem; cursor: pointer;">Remove Episode</button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-episode" onclick="addEpisodeField()"><i class="fas fa-plus"></i> Add Another Episode</button>
                    </div>
                    
                    <div class="subtitles-section">
                        <h4><i class="fas fa-language"></i> Subtitles</h4>
                        <div id="subtitle-fields">
                            <div class="subtitle-field">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Language</label>
                                        <input type="text" name="subtitle_language[]" placeholder="e.g., English, Spanish">
                                    </div>
                                    <div class="form-group">
                                        <label>Subtitle File (.srt, .vtt)</label>
                                        <input type="file" name="subtitles[]" accept=".srt,.vtt">
                                    </div>
                                </div>
                                <button type="button" class="btn-remove-subtitle" onclick="removeSubtitleField(this)" style="background: rgba(255,107,107,0.2); color: #ff6b6b; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; margin-top: 0.5rem; cursor: pointer;">Remove</button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-subtitle" onclick="addSubtitleField()">+ Add Another Subtitle</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeAllModals()">Cancel</button>
                    <button type="submit" name="add_movie" id="submitBtn" class="btn-submit"><i class="fas fa-save"></i> Save Content</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Manage Videos/Episodes Modal -->
    <div id="videosModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-video"></i> Manage Content - <span id="videoMovieTitle"></span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="videosList"></div>
                <div id="seriesEpisodesList" style="margin-top: 20px;"></div>
                <form method="POST" action="" enctype="multipart/form-data" id="addVideoForm">
                    <input type="hidden" name="movie_id" id="video_movie_id">
                    <input type="hidden" id="isSeriesFlag" value="0">
                    <div id="movieVideoForm">
                        <div class="form-group">
                            <label><i class="fas fa-hd"></i> Quality</label>
                            <select name="quality">
                                <option value="480p">480p</option>
                                <option value="720p">720p</option>
                                <option value="1080p">1080p</option>
                                <option value="4K">4K</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-upload"></i> Upload Video File</label>
                            <input type="file" name="video_file" accept="video/*">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> OR External URL</label>
                            <input type="url" name="external_url" placeholder="https://example.com/video.mp4">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-download"></i> Allow Download</label>
                            <select name="is_downloadable">
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <button type="submit" name="add_video" class="btn-submit"><i class="fas fa-plus"></i> Add Video</button>
                    </div>
                    <div id="seriesEpisodeForm" style="display: none;">
                        <div class="form-group">
                            <label><i class="fas fa-heading"></i> Episode Title</label>
                            <input type="text" name="episode_title" required placeholder="e.g., Episode 1">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> Episode Number</label>
                            <input type="number" name="episode_number" required placeholder="1" min="1">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-hd"></i> Quality</label>
                            <select name="quality">
                                <option value="480p">480p</option>
                                <option value="720p" selected>720p</option>
                                <option value="1080p">1080p</option>
                                <option value="4K">4K</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-link"></i> External Video URL *</label>
                            <input type="url" name="external_url" required placeholder="https://example.com/episode.mp4">
                        </div>
                        <button type="submit" name="add_episode" class="btn-submit"><i class="fas fa-plus"></i> Add Episode</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Manage Subtitles Modal -->
    <div id="subtitlesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-language"></i> Manage Subtitles - <span id="subtitleMovieTitle"></span></h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="subtitlesList"></div>
                <form method="POST" action="" enctype="multipart/form-data" id="addSubtitleForm">
                    <input type="hidden" name="movie_id" id="subtitle_movie_id">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-language"></i> Language</label>
                            <input type="text" name="language" required placeholder="e.g., English, Spanish">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-file-alt"></i> Subtitle File</label>
                            <input type="file" name="subtitle_file" accept=".srt,.vtt" required>
                        </div>
                    </div>
                    <button type="submit" name="add_subtitle" class="btn-submit"><i class="fas fa-plus"></i> Add Subtitle</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Content Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash-alt"></i> Delete Content</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="deleteForm">
                <input type="hidden" name="movie_id" id="delete_movie_id">
                <div class="modal-body">
                    <div class="delete-movie-info" id="deleteMovieInfo"></div>
                    <p class="warning-text"><i class="fas fa-exclamation-triangle"></i> Warning: This action cannot be undone! All content data including videos, subtitles, and watch history will be permanently deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeAllModals()">Cancel</button>
                    <button type="submit" name="delete_movie" class="btn-danger"><i class="fas fa-trash-alt"></i> Permanently Delete</button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
/* ============================================
   MOVIE MANAGEMENT STYLES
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

/* Movies Table */
.movies-table-container {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow-x: auto;
    margin-bottom: 1.5rem;
}

.movies-table {
    width: 100%;
    border-collapse: collapse;
}

.movies-table th {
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

.movies-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    vertical-align: middle;
}

.movies-table tr:hover {
    background: rgba(192, 185, 255, 0.03);
}

.movie-info-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.movie-thumbnail-small {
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

.movie-thumbnail-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.movie-thumbnail-small i {
    font-size: 2rem;
    color: #c0b9ff;
}

.movie-details {
    flex: 1;
}

.movie-title {
    font-weight: 600;
    font-size: 0.95rem;
    margin-bottom: 4px;
}

.movie-desc {
    font-size: 0.7rem;
    color: #9ca3af;
    line-height: 1.3;
}

.movie-genre {
    font-size: 0.85rem;
}

.release-date, .duration, .views {
    font-size: 0.85rem;
    color: #edeef2;
}

.rating-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    background: rgba(255, 193, 7, 0.2);
    border-radius: 30px;
    color: #ffc107;
    font-size: 0.8rem;
    font-weight: 600;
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

.status-badge.published {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.draft {
    background: rgba(255, 152, 0, 0.2);
    color: #ff9800;
}

.status-badge.archived {
    background: rgba(156, 163, 175, 0.2);
    color: #9ca3af;
}

.type-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.type-badge.movie {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
}

.type-badge.series {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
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

/* Date Selector */
.date-selector {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.date-select {
    flex: 1;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
    cursor: pointer;
}

.date-select:focus {
    outline: none;
    border-color: #c0b9ff;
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
    max-width: 900px;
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
.btn-cancel, .btn-submit, .btn-danger, .btn-success, .btn-add-subtitle, .btn-add-episode {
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

.btn-add-subtitle, .btn-add-episode {
    background: rgba(192, 185, 255, 0.2);
    color: #c0b9ff;
    margin-top: 0.5rem;
}

.btn-add-subtitle:hover, .btn-add-episode:hover {
    background: rgba(192, 185, 255, 0.3);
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

.video-section, .subtitles-section {
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
}

.video-section h4, .subtitles-section h4 {
    margin-bottom: 1rem;
    color: #c0b9ff;
    font-size: 1rem;
}

.subtitle-field, .episode-field {
    margin-bottom: 1rem;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.video-list-item, .subtitle-list-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.8rem;
    margin-bottom: 0.5rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.video-info, .subtitle-info {
    flex: 1;
}

.video-quality {
    font-weight: 600;
    color: #c0b9ff;
    margin-bottom: 4px;
}

.video-url, .subtitle-lang {
    font-size: 0.8rem;
    color: #9ca3af;
    word-break: break-all;
}

.delete-video-btn, .delete-subtitle-btn {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
    border: none;
    padding: 0.4rem 0.8rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.delete-video-btn:hover, .delete-subtitle-btn:hover {
    background: rgba(255, 107, 107, 0.3);
}

/* Movie Details Styles */
.movie-details-container {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 1.5rem;
}

.movie-poster-large {
    width: 100%;
    border-radius: 12px;
    overflow: hidden;
    background: rgba(192, 185, 255, 0.1);
}

.movie-poster-large img {
    width: 100%;
    height: auto;
    display: block;
}

.movie-info-large h2 {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.movie-meta {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin: 1rem 0;
    padding: 1rem 0;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #9ca3af;
}

.meta-item i {
    color: #c0b9ff;
    width: 20px;
}

.movie-description {
    margin: 1rem 0;
    line-height: 1.6;
    color: #edeef2;
}

.movie-cast, .movie-director {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.movie-cast strong, .movie-director strong {
    color: #c0b9ff;
    min-width: 80px;
    display: inline-block;
}

.video-list-details {
    margin-top: 1rem;
    padding: 1rem;
    background: rgba(192, 185, 255, 0.05);
    border-radius: 12px;
}

.video-list-details h4 {
    margin-bottom: 0.5rem;
    color: #c0b9ff;
}

.video-item-details {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.video-quality-badge {
    background: rgba(192, 185, 255, 0.2);
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
}

@media (max-width: 768px) {
    .movie-details-container {
        grid-template-columns: 1fr;
    }
    .movie-poster-large {
        max-width: 250px;
        margin: 0 auto;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .date-selector {
        flex-direction: column;
    }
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

.loading {
    text-align: center;
    padding: 2rem;
    color: #9ca3af;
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

// Date Selector Functions
function updateReleaseDate() {
    const month = document.getElementById('release_month').value;
    const day = document.getElementById('release_day').value;
    const year = document.getElementById('release_year').value;
    
    if (month && day && year) {
        const date = `${year}-${month}-${day}`;
        document.getElementById('release_date').value = date;
    } else {
        document.getElementById('release_date').value = '';
    }
}

// Add event listeners for date selectors
const monthSelect = document.getElementById('release_month');
const daySelect = document.getElementById('release_day');
const yearSelect = document.getElementById('release_year');
if (monthSelect) monthSelect.addEventListener('change', updateReleaseDate);
if (daySelect) daySelect.addEventListener('change', updateReleaseDate);
if (yearSelect) yearSelect.addEventListener('change', updateReleaseDate);

function setReleaseDateFromValue(dateValue) {
    if (dateValue) {
        const [year, month, day] = dateValue.split('-');
        if (monthSelect) monthSelect.value = month;
        if (daySelect) daySelect.value = day;
        if (yearSelect) yearSelect.value = year;
        updateReleaseDate();
    }
}

// Toggle between Movie and Series forms
function toggleContentType() {
    const isSeries = document.getElementById('is_series').value === '1';
    const movieSection = document.getElementById('movieVideosSection');
    const seriesSection = document.getElementById('seriesEpisodesSection');
    
    if (isSeries) {
        if (movieSection) movieSection.style.display = 'none';
        if (seriesSection) seriesSection.style.display = 'block';
    } else {
        if (movieSection) movieSection.style.display = 'block';
        if (seriesSection) seriesSection.style.display = 'none';
    }
}

// Add Episode Field
let episodeCount = 1;

function addEpisodeField() {
    episodeCount++;
    const episodeFields = document.getElementById('episode-fields');
    if (!episodeFields) return;
    
    const newField = document.createElement('div');
    newField.className = 'episode-field';
    newField.innerHTML = `
        <div class="form-row">
            <div class="form-group">
                <label>Episode Title</label>
                <input type="text" name="episode_titles[]" placeholder="Episode ${episodeCount}" class="episode-title" value="Episode ${episodeCount}">
            </div>
            <div class="form-group">
                <label>Episode Number</label>
                <input type="number" name="episode_numbers[]" placeholder="${episodeCount}" class="episode-number" min="1" value="${episodeCount}">
            </div>
            <div class="form-group">
                <label>Quality</label>
                <select name="episode_qualities[]">
                    <option value="480p">480p</option>
                    <option value="720p" selected>720p</option>
                    <option value="1080p">1080p</option>
                    <option value="4K">4K</option>
                </select>
            </div>
            <div class="form-group">
                <label>External Video URL *</label>
                <input type="url" name="episode_links[]" placeholder="https://example.com/episode${episodeCount}.mp4">
            </div>
        </div>
        <button type="button" class="btn-remove-episode" onclick="removeEpisodeField(this)" style="background: rgba(255,107,107,0.2); color: #ff6b6b; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; margin-top: 0.5rem; cursor: pointer;">Remove Episode</button>
    `;
    episodeFields.appendChild(newField);
}

function removeEpisodeField(button) {
    button.parentElement.remove();
}

// Add Subtitle Field
let subtitleCount = 1;

function addSubtitleField() {
    subtitleCount++;
    const subtitleFields = document.getElementById('subtitle-fields');
    if (!subtitleFields) return;
    
    const newField = document.createElement('div');
    newField.className = 'subtitle-field';
    newField.innerHTML = `
        <div class="form-row">
            <div class="form-group">
                <label>Language</label>
                <input type="text" name="subtitle_language[]" placeholder="e.g., English, Spanish">
            </div>
            <div class="form-group">
                <label>Subtitle File (.srt, .vtt)</label>
                <input type="file" name="subtitles[]" accept=".srt,.vtt">
            </div>
        </div>
        <button type="button" class="btn-remove-subtitle" onclick="removeSubtitleField(this)" style="background: rgba(255,107,107,0.2); color: #ff6b6b; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; margin-top: 0.5rem; cursor: pointer;">Remove</button>
    `;
    subtitleFields.appendChild(newField);
}

function removeSubtitleField(button) {
    button.parentElement.remove();
}

// Add Movie Modal
document.getElementById('addMovieBtn')?.addEventListener('click', () => {
    document.getElementById('modalTitle').textContent = 'Add New Content';
    const form = document.getElementById('movieForm');
    if (form) form.reset();
    document.getElementById('movie_id').value = '';
    document.getElementById('submitBtn').name = 'add_movie';
    document.getElementById('movieModal').style.display = 'flex';
    
    // Clear subtitle fields except first
    const subtitleFields = document.getElementById('subtitle-fields');
    if (subtitleFields) {
        while (subtitleFields.children.length > 1) {
            subtitleFields.removeChild(subtitleFields.lastChild);
        }
    }
    
    // Clear episode fields except first
    const episodeFields = document.getElementById('episode-fields');
    if (episodeFields) {
        while (episodeFields.children.length > 1) {
            episodeFields.removeChild(episodeFields.lastChild);
        }
    }
    
    // Reset date selectors
    if (monthSelect) monthSelect.value = '';
    if (daySelect) daySelect.value = '';
    if (yearSelect) yearSelect.value = '';
    document.getElementById('release_date').value = '';
    
    // Reset content type visibility
    toggleContentType();
});

// Edit Movie Modal - Update this function
document.querySelectorAll('.edit-movie').forEach(btn => {
    btn.addEventListener('click', function() {
        const movieId = this.dataset.id;
        const title = this.dataset.title;
        const description = this.dataset.description;
        const genre = this.dataset.genre;
        const cast = this.dataset.cast;
        const director = this.dataset.director;
        const releaseDate = this.dataset.releaseDate;
        const duration = this.dataset.duration;
        const rating = this.dataset.rating;
        const trailer = this.dataset.trailer;
        const downloadEnabled = this.dataset.downloadEnabled; // This should be "0" or "1"
        const status = this.dataset.status;
        const isSeries = this.dataset.isSeries; // This should be "0" or "1"
        
        document.getElementById('modalTitle').textContent = 'Edit Content';
        document.getElementById('movie_id').value = movieId;
        document.getElementById('title').value = title;
        document.getElementById('description').value = description || '';
        document.getElementById('genre').value = genre || '';
        document.getElementById('cast').value = cast || '';
        document.getElementById('director').value = director || '';
        document.getElementById('duration').value = duration;
        document.getElementById('rating').value = rating;
        document.getElementById('trailer_url').value = trailer || '';
        
        // FIX: Set download enabled select value properly
        const downloadSelect = document.getElementById('download_enabled');
        if (downloadSelect) {
            downloadSelect.value = downloadEnabled;
        }
        
        // FIX: Set status select value properly
        const statusSelect = document.getElementById('status');
        if (statusSelect) {
            statusSelect.value = status;
        }
        
        // FIX: Set is_series select value properly
        const seriesSelect = document.getElementById('is_series');
        if (seriesSelect) {
            seriesSelect.value = isSeries;
        }
        
        document.getElementById('submitBtn').name = 'edit_movie';
        
        // Set release date in selectors
        setReleaseDateFromValue(releaseDate);
        
        // Toggle content type visibility
        toggleContentType();
        
        document.getElementById('movieModal').style.display = 'flex';
    });
});

// View Details Modal with Full Movie Info
document.querySelectorAll('.view-details').forEach(btn => {
    btn.addEventListener('click', async function() {
        const movieId = this.dataset.id;
        const detailsModal = document.getElementById('viewDetailsModal');
        const detailsContent = document.getElementById('movieDetailsContent');
        
        // Show loading
        detailsContent.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading content details...</div>';
        detailsModal.style.display = 'flex';
        
        // Fetch movie details
        try {
            const response = await fetch(`api/get_movie_details.php?id=${movieId}`);
            const movie = await response.json();
            
            if (movie.error) {
                detailsContent.innerHTML = `<div class="no-data"><i class="fas fa-exclamation-circle"></i><p>${movie.error}</p></div>`;
                return;
            }
            
            // Build videos HTML
            let videosHtml = '';
            if (movie.videos && movie.videos.length > 0) {
                videosHtml = `
                    <div class="video-list-details">
                        <h4><i class="fas fa-video"></i> ${movie.is_series ? 'Episodes:' : 'Available Qualities:'}</h4>
                        ${movie.videos.map(video => `
                            <div class="video-item-details">
                                <span class="video-quality-badge">${video.quality}</span>
                                <span style="flex:1;">${video.file_path || video.external_url || 'No file'}</span>
                                ${video.file_size ? `<span style="font-size:0.7rem;color:#9ca3af;">${(video.file_size / 1024 / 1024).toFixed(2)} MB</span>` : ''}
                            </div>
                        `).join('')}
                    </div>
                `;
            } else {
                videosHtml = '<div class="video-list-details"><p style="color:#9ca3af;">No videos/episodes uploaded yet</p></div>';
            }
            
            // Build subtitles HTML
            let subtitlesHtml = '';
            if (movie.subtitles && movie.subtitles.length > 0) {
                subtitlesHtml = `
                    <div class="video-list-details" style="margin-top:1rem;">
                        <h4><i class="fas fa-language"></i> Available Subtitles:</h4>
                        ${movie.subtitles.map(sub => `
                            <div class="video-item-details">
                                <i class="fas fa-file-alt"></i>
                                <span>${sub.language}</span>
                                <span style="flex:1;font-size:0.7rem;color:#9ca3af;">${sub.file_path}</span>
                            </div>
                        `).join('')}
                    </div>
                `;
            }
            
            // Build full details HTML
            detailsContent.innerHTML = `
                <div class="movie-details-container">
                    <div class="movie-poster-large">
                        ${movie.poster ? `<img src="../${movie.poster}" alt="${escapeHtml(movie.title)}">` : '<div style="background: rgba(192,185,255,0.1); padding: 100px 0; text-align: center;"><i class="fas fa-film" style="font-size: 3rem; color: #c0b9ff;"></i></div>'}
                    </div>
                    <div class="movie-info-large">
                        <h2>${escapeHtml(movie.title)}</h2>
                        <div class="movie-meta">
                            <div class="meta-item"><i class="fas fa-calendar-alt"></i> ${movie.release_date ? new Date(movie.release_date).toLocaleDateString() : 'N/A'}</div>
                            <div class="meta-item"><i class="fas fa-clock"></i> ${Math.floor(movie.duration / 60)}h ${movie.duration % 60}m</div>
                            <div class="meta-item"><i class="fas fa-star" style="color: #ffc107;"></i> ${movie.rating || 'N/A'}</div>
                            <div class="meta-item"><i class="fas fa-eye"></i> ${Number(movie.views).toLocaleString()} views</div>
                        </div>
                        <div class="movie-description">
                            ${escapeHtml(movie.description) || 'No description available.'}
                        </div>
                        <div class="movie-cast"><strong><i class="fas fa-users"></i> Cast:</strong> ${escapeHtml(movie.cast) || 'Not specified'}</div>
                        <div class="movie-director"><strong><i class="fas fa-user-tie"></i> Director:</strong> ${escapeHtml(movie.director) || 'Not specified'}</div>
                        <div class="movie-meta" style="border: none; padding: 0.5rem 0;">
                            <div class="meta-item"><i class="fas fa-tag"></i> ${escapeHtml(movie.genre) || 'Not specified'}</div>
                            <div class="meta-item"><i class="fas fa-download"></i> ${movie.download_enabled ? 'Downloads Enabled' : 'Downloads Disabled'}</div>
                            <div class="meta-item"><i class="fas fa-${movie.is_series ? 'tv' : 'film'}"></i> ${movie.is_series ? 'Series' : 'Movie'}</div>
                        </div>
                        ${movie.trailer_url ? `<div class="meta-item" style="margin-top:0.5rem;"><i class="fab fa-youtube"></i> <a href="${movie.trailer_url}" target="_blank" style="color:#c0b9ff;">Watch Trailer</a></div>` : ''}
                        ${videosHtml}
                        ${subtitlesHtml}
                    </div>
                </div>
            `;
            
            // Store current movie ID for edit/delete buttons
            detailsModal.dataset.currentMovieId = movieId;
            detailsModal.dataset.currentMovieTitle = movie.title;
            
        } catch (error) {
            console.error('Error loading movie details:', error);
            detailsContent.innerHTML = '<div class="no-data"><i class="fas fa-exclamation-circle"></i><p>Failed to load content details</p></div>';
        }
    });
});

// Edit from Details Modal
document.getElementById('editFromDetailsBtn')?.addEventListener('click', function() {
    const detailsModal = document.getElementById('viewDetailsModal');
    const movieId = detailsModal.dataset.currentMovieId;
    
    // Close details modal
    detailsModal.style.display = 'none';
    
    // Find and trigger edit button for this movie
    const editBtn = document.querySelector(`.edit-movie[data-id="${movieId}"]`);
    if (editBtn) {
        editBtn.click();
    }
});

// Delete from Details Modal
document.getElementById('deleteFromDetailsBtn')?.addEventListener('click', function() {
    const detailsModal = document.getElementById('viewDetailsModal');
    const movieId = detailsModal.dataset.currentMovieId;
    const movieTitle = detailsModal.dataset.currentMovieTitle;
    
    // Close details modal
    detailsModal.style.display = 'none';
    
    // Show delete confirmation modal
    showDeleteModal(movieId, movieTitle);
});

// Manage Videos/Episodes Modal
document.querySelectorAll('.manage-videos').forEach(btn => {
    btn.addEventListener('click', async function() {
        const movieId = this.dataset.id;
        const movieTitle = this.dataset.title;
        const isSeries = this.dataset.isSeries === '1';
        
        document.getElementById('videoMovieTitle').textContent = movieTitle;
        document.getElementById('video_movie_id').value = movieId;
        document.getElementById('isSeriesFlag').value = isSeries;
        
        // Show/hide appropriate forms
        if (isSeries) {
            document.getElementById('movieVideoForm').style.display = 'none';
            document.getElementById('seriesEpisodeForm').style.display = 'block';
        } else {
            document.getElementById('movieVideoForm').style.display = 'block';
            document.getElementById('seriesEpisodeForm').style.display = 'none';
        }
        
        // Load existing videos/episodes
        try {
            const response = await fetch(`api/get_movie_videos.php?movie_id=${movieId}`);
            const videos = await response.json();
            
            const videosList = document.getElementById('videosList');
            if (videos.length > 0) {
                videosList.innerHTML = videos.map(video => `
                    <div class="video-list-item">
                        <div class="video-info">
                            <div class="video-quality"><i class="fas fa-${isSeries ? 'tv' : 'hd'}"></i> ${video.quality}</div>
                            <div class="video-url">${video.file_path || video.external_url || 'No file'}</div>
                            ${video.file_size ? `<div class="video-size">Size: ${(video.file_size / 1024 / 1024).toFixed(2)} MB</div>` : ''}
                        </div>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="video_id" value="${video.id}">
                            <input type="hidden" name="movie_id" value="${movieId}">
                            <button type="submit" name="${isSeries ? 'delete_episode' : 'delete_video'}" class="delete-video-btn" onclick="return confirm('Are you sure you want to delete this ${isSeries ? 'episode' : 'video'}?')"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                `).join('');
            } else {
                videosList.innerHTML = `<div class="no-data"><i class="fas fa-${isSeries ? 'tv' : 'video'}"></i><p>No ${isSeries ? 'episodes' : 'videos'} uploaded yet</p></div>`;
            }
        } catch (error) {
            console.error('Error loading videos:', error);
        }
        
        document.getElementById('videosModal').style.display = 'flex';
    });
});

// Manage Subtitles Modal
document.querySelectorAll('.manage-subtitles').forEach(btn => {
    btn.addEventListener('click', async function() {
        const movieId = this.dataset.id;
        const movieTitle = this.dataset.title;
        
        document.getElementById('subtitleMovieTitle').textContent = movieTitle;
        document.getElementById('subtitle_movie_id').value = movieId;
        
        // Load existing subtitles
        try {
            const response = await fetch(`api/get_movie_subtitles.php?movie_id=${movieId}`);
            const subtitles = await response.json();
            
            const subtitlesList = document.getElementById('subtitlesList');
            if (subtitles.length > 0) {
                subtitlesList.innerHTML = subtitles.map(sub => `
                    <div class="subtitle-list-item">
                        <div class="subtitle-info">
                            <div class="subtitle-lang"><i class="fas fa-language"></i> ${sub.language}</div>
                            <div class="video-url">${sub.file_path}</div>
                        </div>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="subtitle_id" value="${sub.id}">
                            <button type="submit" name="delete_subtitle" class="delete-subtitle-btn" onclick="return confirm('Are you sure you want to delete this subtitle?')"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                `).join('');
            } else {
                subtitlesList.innerHTML = '<div class="no-data"><i class="fas fa-language"></i><p>No subtitles uploaded yet</p></div>';
            }
        } catch (error) {
            console.error('Error loading subtitles:', error);
        }
        
        document.getElementById('subtitlesModal').style.display = 'flex';
    });
});

// Delete Movie Modal
function showDeleteModal(movieId, movieTitle) {
    document.getElementById('delete_movie_id').value = movieId;
    document.getElementById('deleteMovieInfo').innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="movie-thumbnail-small" style="width: 50px; height: 70px; background: rgba(192,185,255,0.2);">
                <i class="fas fa-film"></i>
            </div>
            <div>
                <strong style="font-size: 1.1rem;">${escapeHtml(movieTitle)}</strong>
                <p style="color: #9ca3af; font-size: 0.8rem; margin-top: 4px;">Content ID: ${movieId}</p>
            </div>
        </div>
    `;
    document.getElementById('deleteModal').style.display = 'flex';
}

// Close modal functionality
document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', closeAllModals);
});

document.getElementById('closeDetailsModal')?.addEventListener('click', () => {
    document.getElementById('viewDetailsModal').style.display = 'none';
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