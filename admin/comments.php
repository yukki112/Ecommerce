<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header("Location: ../login.php");
    exit();
}

include 'includes/header.php';
include 'includes/sidebar.php';

$conn = getConnection();

$message = '';
$messageType = '';

// Handle Add Update
if (isset($_POST['add_update'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = $_POST['content']; // Don't escape here, use prepared statement
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    $stmt = $conn->prepare("INSERT INTO community_updates (user_id, title, content, is_pinned, status) VALUES (?, ?, ?, ?, 'published')");
    $stmt->bind_param("issi", $_SESSION['user_id'], $title, $content, $is_pinned);
    
    if ($stmt->execute()) {
        $message = "Update published successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'add_update', "Added update: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to publish update: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Handle Edit Update
if (isset($_POST['edit_update'])) {
    $update_id = intval($_POST['update_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = $_POST['content']; // Don't escape here, use prepared statement
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE community_updates SET title = ?, content = ?, is_pinned = ? WHERE id = ?");
    $stmt->bind_param("ssii", $title, $content, $is_pinned, $update_id);
    
    if ($stmt->execute()) {
        $message = "Update edited successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'edit_update', "Edited update: $title", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to edit update: " . $conn->error;
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_update'])) {
    $update_id = intval($_POST['update_id']);
    
    $stmt = $conn->prepare("DELETE FROM community_updates WHERE id = ?");
    $stmt->bind_param("i", $update_id);
    
    if ($stmt->execute()) {
        $message = "Update deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_update', "Deleted update ID: $update_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete update.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['update_comment_status'])) {
    $comment_id = intval($_POST['comment_id']);
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE post_comments SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $comment_id);
    
    if ($stmt->execute()) {
        $message = "Comment status updated!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_comment', "Updated comment ID: $comment_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update comment.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_comment'])) {
    $comment_id = intval($_POST['comment_id']);
    
    $stmt = $conn->prepare("DELETE FROM post_comments WHERE id = ?");
    $stmt->bind_param("i", $comment_id);
    
    if ($stmt->execute()) {
        $message = "Comment deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_comment', "Deleted comment ID: $comment_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete comment.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['update_post_status'])) {
    $post_id = intval($_POST['post_id']);
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE community_posts SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $post_id);
    
    if ($stmt->execute()) {
        $message = "Post status updated!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_post', "Updated post ID: $post_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update post.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_post'])) {
    $post_id = intval($_POST['post_id']);
    
    $stmt = $conn->prepare("DELETE FROM community_posts WHERE id = ?");
    $stmt->bind_param("i", $post_id);
    
    if ($stmt->execute()) {
        $message = "Post deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_post', "Deleted post ID: $post_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete post.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['update_request_status'])) {
    $request_id = intval($_POST['request_id']);
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE user_requests SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $request_id);
    
    if ($stmt->execute()) {
        $message = "Request status updated!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_request', "Updated request ID: $request_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update request.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_request'])) {
    $request_id = intval($_POST['request_id']);
    
    $stmt = $conn->prepare("DELETE FROM user_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    
    if ($stmt->execute()) {
        $message = "Request deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_request', "Deleted request ID: $request_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete request.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['update_feedback_status'])) {
    $feedback_id = intval($_POST['feedback_id']);
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $feedback_id);
    
    if ($stmt->execute()) {
        $message = "Feedback status updated!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'update_feedback', "Updated feedback ID: $feedback_id to $status", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to update feedback.";
        $messageType = "error";
    }
    $stmt->close();
}

if (isset($_POST['delete_feedback'])) {
    $feedback_id = intval($_POST['feedback_id']);
    
    $stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
    $stmt->bind_param("i", $feedback_id);
    
    if ($stmt->execute()) {
        $message = "Feedback deleted successfully!";
        $messageType = "success";
        logUserActivity($conn, $_SESSION['user_id'], 'delete_feedback', "Deleted feedback ID: $feedback_id", $_SERVER['REMOTE_ADDR']);
    } else {
        $message = "Failed to delete feedback.";
        $messageType = "error";
    }
    $stmt->close();
}

// Get statistics
$stats = [];

// Comments stats
$comments_stmt = $conn->query("SELECT COUNT(*) as total, 
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM post_comments");
$stats['comments'] = $comments_stmt->fetch_assoc();

// Posts stats
$posts_stmt = $conn->query("SELECT COUNT(*) as total,
    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) as hidden
    FROM community_posts WHERE parent_post_id IS NULL");
$stats['posts'] = $posts_stmt->fetch_assoc();

// Updates stats
$updates_stmt = $conn->query("SELECT COUNT(*) as total,
    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
    SUM(CASE WHEN is_pinned = 1 THEN 1 ELSE 0 END) as pinned
    FROM community_updates");
$stats['updates'] = $updates_stmt->fetch_assoc();

// Requests stats
$requests_stmt = $conn->query("SELECT COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM user_requests");
$stats['requests'] = $requests_stmt->fetch_assoc();

// Feedback stats - fixed reserved keyword 'read'
$feedback_stmt = $conn->query("SELECT COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as `read`,
    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied,
    AVG(rating) as avg_rating
    FROM feedback");
$stats['feedback'] = $feedback_stmt->fetch_assoc();

// Get active tab from URL
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'comments';

// Get data for active tab
$comments = [];
$posts = [];
$updates = [];
$requests = [];
$feedback_list = [];

// Fetch Comments
$comments_query = "SELECT c.*, u.username, u.profile_image, p.title as post_title 
    FROM post_comments c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN community_posts p ON c.post_id = p.id
    ORDER BY c.created_at DESC LIMIT 50";
$comments_result = $conn->query($comments_query);
$comments = $comments_result->fetch_all(MYSQLI_ASSOC);

// Fetch Posts
$posts_query = "SELECT p.*, u.username, u.profile_image,
    (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comment_count,
    (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as like_count
    FROM community_posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.parent_post_id IS NULL
    ORDER BY p.created_at DESC LIMIT 50";
$posts_result = $conn->query($posts_query);
$posts = $posts_result->fetch_all(MYSQLI_ASSOC);

// Fetch Updates
$updates_query = "SELECT u.*, u2.username 
    FROM community_updates u
    LEFT JOIN users u2 ON u.user_id = u2.id
    ORDER BY u.is_pinned DESC, u.created_at DESC LIMIT 50";
$updates_result = $conn->query($updates_query);
$updates = $updates_result->fetch_all(MYSQLI_ASSOC);

// Fetch Requests
$requests_query = "SELECT r.*, u.username 
    FROM user_requests r
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC LIMIT 50";
$requests_result = $conn->query($requests_query);
$requests = $requests_result->fetch_all(MYSQLI_ASSOC);

// Fetch Feedback
$feedback_query = "SELECT f.*, u.username 
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    ORDER BY f.created_at DESC LIMIT 50";
$feedback_result = $conn->query($feedback_query);
$feedback_list = $feedback_result->fetch_all(MYSQLI_ASSOC);

function logUserActivity($conn, $user_id, $action, $details, $ip) {
    $stmt = $conn->prepare("INSERT INTO user_activity (user_id, activity_type, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

function getStarRating($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= '<i class="fas fa-star" style="color: #ffc107;"></i>';
        } else {
            $stars .= '<i class="far fa-star" style="color: #9ca3af;"></i>';
        }
    }
    return $stars;
}
?>

<main class="main-content">
    <div class="admin-header">
        <div class="header-title">
            <h1>Community Management</h1>
            <p><i class="fas fa-users"></i> Manage comments, posts, updates, requests and feedback</p>
        </div>
        <div class="header-actions">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search content...">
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
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['comments']['total']; ?></div>
                <div class="stat-label">Total Comments</div>
                <div class="stat-trend positive"><?php echo $stats['comments']['approved']; ?> approved</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-newspaper"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['posts']['total']; ?></div>
                <div class="stat-label">Community Posts</div>
                <div class="stat-trend"><?php echo $stats['posts']['published']; ?> published</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['updates']['total']; ?></div>
                <div class="stat-label">System Updates</div>
                <div class="stat-trend warning"><?php echo $stats['updates']['pinned']; ?> pinned</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-ticket-alt"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['requests']['total']; ?></div>
                <div class="stat-label">Movie Requests</div>
                <div class="stat-trend warning"><?php echo $stats['requests']['pending']; ?> pending</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['feedback']['total']; ?></div>
                <div class="stat-label">Feedbacks</div>
                <div class="stat-trend positive">⭐ <?php echo round($stats['feedback']['avg_rating'] ?? 0, 1); ?> avg rating</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper">
                <div class="stat-icon-bg"></div>
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['comments']['pending'] + $stats['requests']['pending'] + $stats['feedback']['pending']; ?></div>
                <div class="stat-label">Needs Attention</div>
                <div class="stat-trend danger">Pending items</div>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="tabs-navigation">
        <a href="?tab=comments" class="tab-link <?php echo $active_tab == 'comments' ? 'active' : ''; ?>">
            <i class="fas fa-comments"></i> Comments
            <?php if ($stats['comments']['pending'] > 0): ?>
                <span class="badge"><?php echo $stats['comments']['pending']; ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=posts" class="tab-link <?php echo $active_tab == 'posts' ? 'active' : ''; ?>">
            <i class="fas fa-newspaper"></i> Community Posts
        </a>
        <a href="?tab=updates" class="tab-link <?php echo $active_tab == 'updates' ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn"></i> System Updates
            <button class="quick-add" onclick="openAddUpdateModal()" title="Add New Update"><i class="fas fa-plus"></i></button>
        </a>
        <a href="?tab=requests" class="tab-link <?php echo $active_tab == 'requests' ? 'active' : ''; ?>">
            <i class="fas fa-ticket-alt"></i> Movie Requests
            <?php if ($stats['requests']['pending'] > 0): ?>
                <span class="badge"><?php echo $stats['requests']['pending']; ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=feedback" class="tab-link <?php echo $active_tab == 'feedback' ? 'active' : ''; ?>">
            <i class="fas fa-star"></i> Feedback
            <?php if ($stats['feedback']['pending'] > 0): ?>
                <span class="badge"><?php echo $stats['feedback']['pending']; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
    <div class="message-popup <?php echo $messageType; ?>">
        <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $message; ?>
        <button class="close-msg">&times;</button>
    </div>
    <?php endif; ?>

    <!-- Comments Tab -->
    <div class="tab-content-container <?php echo $active_tab == 'comments' ? 'active' : ''; ?>" id="commentsTab">
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-comments"></i> All Comments</h3>
                <div class="card-actions">
                    <select id="commentStatusFilter" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>
            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <div class="no-data"><i class="fas fa-comment-slash"></i><p>No comments found</p></div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item" data-status="<?php echo $comment['status']; ?>">
                            <div class="comment-avatar">
                                <?php if (!empty($comment['profile_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($comment['profile_image']); ?>" alt="">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div class="comment-content">
                                <div class="comment-header">
                                    <div class="comment-author">
                                        <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                        <span class="comment-time"><?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <div class="comment-status">
                                        <span class="status-badge <?php echo $comment['status']; ?>">
                                            <?php echo ucfirst($comment['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="comment-post">
                                    <small>On: <?php echo htmlspecialchars($comment['post_title'] ?? 'Unknown Post'); ?></small>
                                </div>
                                <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></div>
                                <div class="comment-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" name="update_comment_status" class="action-btn approve-comment" <?php echo $comment['status'] == 'approved' ? 'disabled' : ''; ?>>
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" name="update_comment_status" class="action-btn reject-comment" <?php echo $comment['status'] == 'rejected' ? 'disabled' : ''; ?>>
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                        <button type="submit" name="delete_comment" class="action-btn delete-comment" onclick="return confirm('Are you sure you want to delete this comment?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Posts Tab -->
    <div class="tab-content-container <?php echo $active_tab == 'posts' ? 'active' : ''; ?>" id="postsTab">
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-newspaper"></i> Community Posts</h3>
                <div class="card-actions">
                    <select id="postStatusFilter" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="published">Published</option>
                        <option value="pending">Pending</option>
                        <option value="hidden">Hidden</option>
                    </select>
                </div>
            </div>
            <div class="posts-list">
                <?php if (empty($posts)): ?>
                    <div class="no-data"><i class="fas fa-newspaper"></i><p>No posts found</p></div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <div class="post-item" data-status="<?php echo $post['status']; ?>">
                            <div class="post-header">
                                <div class="post-avatar">
                                    <?php if (!empty($post['profile_image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($post['profile_image']); ?>" alt="">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="post-info">
                                    <div class="post-author">
                                        <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                                        <span class="post-time"><?php echo date('M d, Y H:i', strtotime($post['created_at'])); ?></span>
                                    </div>
                                    <div class="post-category-badge">
                                        <span class="category-badge <?php echo $post['category']; ?>">
                                            <?php 
                                                $icons = ['general' => '💬', 'suggestion' => '✨', 'question' => '❓', 'feedback' => '📝', 'review' => '🎬'];
                                                echo ($icons[$post['category']] ?? '💬') . ' ' . ucfirst($post['category']);
                                            ?>
                                        </span>
                                        <span class="status-badge <?php echo $post['status']; ?>">
                                            <?php echo ucfirst($post['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php if (!empty($post['title'])): ?>
                                <div class="post-title"><?php echo htmlspecialchars($post['title']); ?></div>
                            <?php endif; ?>
                            <div class="post-content"><?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 300))); ?></div>
                            <div class="post-stats">
                                <span><i class="fas fa-thumbs-up"></i> <?php echo $post['like_count']; ?></span>
                                <span><i class="fas fa-comment"></i> <?php echo $post['comment_count']; ?> comments</span>
                                <span><i class="fas fa-eye"></i> <?php echo $post['views']; ?> views</span>
                            </div>
                            <div class="post-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <input type="hidden" name="status" value="hidden">
                                    <button type="submit" name="update_post_status" class="action-btn hide-post" <?php echo $post['status'] == 'hidden' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-eye-slash"></i> Hide
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit" name="update_post_status" class="action-btn publish-post" <?php echo $post['status'] == 'published' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-eye"></i> Publish
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <button type="submit" name="delete_post" class="action-btn delete-post" onclick="return confirm('Are you sure you want to delete this post?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Updates Tab -->
<div class="tab-content-container <?php echo $active_tab == 'updates' ? 'active' : ''; ?>" id="updatesTab">
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-bullhorn"></i> System Updates & Announcements</h3>
            <button class="add-btn" onclick="openAddUpdateModal()"><i class="fas fa-plus"></i> New Update</button>
        </div>
        <div class="updates-list">
            <?php if (empty($updates)): ?>
                <div class="no-data"><i class="fas fa-bullhorn"></i><p>No updates yet</p></div>
            <?php else: ?>
                <?php foreach ($updates as $update): ?>
                    <div class="update-item <?php echo $update['is_pinned'] ? 'pinned' : ''; ?>">
                        <div class="update-header">
                            <div class="update-icon">
                                <?php if ($update['is_pinned']): ?>
                                    <i class="fas fa-thumbtack"></i>
                                <?php else: ?>
                                    <i class="fas fa-bullhorn"></i>
                                <?php endif; ?>
                            </div>
                            <div class="update-info">
                                <div class="update-title"><?php echo htmlspecialchars($update['title']); ?></div>
                                <div class="update-meta">
                                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($update['username'] ?? 'LunarTeam'); ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($update['created_at'])); ?></span>
                                    <?php if ($update['is_pinned']): ?>
                                        <span class="pinned-badge"><i class="fas fa-thumbtack"></i> Pinned</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="update-stats">
                                <span><i class="fas fa-thumbs-up"></i> <?php echo $update['likes']; ?></span>
                                <span><i class="fas fa-thumbs-down"></i> <?php echo $update['dislikes']; ?></span>
                            </div>
                        </div>
                        <div class="update-content">
                            <?php 
                                // Convert content to proper HTML with line breaks
                                $content = htmlspecialchars($update['content']);
                                // Replace literal \r\n with actual line breaks
                                $content = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $content);
                                // Convert line breaks to <br> tags
                                echo nl2br($content);
                            ?>
                        </div>
                        <div class="update-actions">
                            <button class="action-btn edit-update" data-id="<?php echo $update['id']; ?>" data-title="<?php echo htmlspecialchars($update['title']); ?>" data-content="<?php echo htmlspecialchars($update['content']); ?>" data-pinned="<?php echo $update['is_pinned']; ?>">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="update_id" value="<?php echo $update['id']; ?>">
                                <button type="submit" name="delete_update" class="action-btn delete-update" onclick="return confirm('Are you sure you want to delete this update?')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

    <!-- Requests Tab -->
    <div class="tab-content-container <?php echo $active_tab == 'requests' ? 'active' : ''; ?>" id="requestsTab">
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-ticket-alt"></i> Movie Requests from Users</h3>
                <div class="card-actions">
                    <select id="requestStatusFilter" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>
            <div class="requests-list">
                <?php if (empty($requests)): ?>
                    <div class="no-data"><i class="fas fa-ticket-alt"></i><p>No requests found</p></div>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <div class="request-item" data-status="<?php echo $request['status']; ?>">
                            <div class="request-header">
                                <div class="request-icon">
                                    <i class="fas fa-film"></i>
                                </div>
                                <div class="request-info">
                                    <div class="request-title"><?php echo htmlspecialchars($request['title']); ?></div>
                                    <div class="request-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($request['username'] ?? 'Anonymous'); ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div class="request-status">
                                    <span class="status-badge <?php echo $request['status']; ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <?php if (!empty($request['description'])): ?>
                                <div class="request-description"><?php echo nl2br(htmlspecialchars($request['description'])); ?></div>
                            <?php endif; ?>
                            <div class="request-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" name="update_request_status" class="action-btn approve-request" <?php echo $request['status'] == 'approved' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" name="update_request_status" class="action-btn reject-request" <?php echo $request['status'] == 'rejected' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    <button type="submit" name="delete_request" class="action-btn delete-request" onclick="return confirm('Are you sure you want to delete this request?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Feedback Tab -->
    <div class="tab-content-container <?php echo $active_tab == 'feedback' ? 'active' : ''; ?>" id="feedbackTab">
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-star"></i> User Feedback & Reviews</h3>
                <div class="card-actions">
                    <select id="feedbackStatusFilter" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="read">Read</option>
                        <option value="replied">Replied</option>
                    </select>
                </div>
            </div>
            <div class="feedback-list">
                <?php if (empty($feedback_list)): ?>
                    <div class="no-data"><i class="fas fa-star"></i><p>No feedback found</p></div>
                <?php else: ?>
                    <?php foreach ($feedback_list as $feedback): ?>
                        <div class="feedback-item" data-status="<?php echo $feedback['status']; ?>">
                            <div class="feedback-header">
                                <div class="feedback-icon">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div class="feedback-info">
                                    <div class="feedback-subject"><?php echo htmlspecialchars($feedback['subject']); ?></div>
                                    <div class="feedback-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($feedback['username'] ?? $feedback['fullname'] ?? 'Anonymous'); ?></span>
                                        <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($feedback['email'] ?? 'No email'); ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y H:i', strtotime($feedback['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div class="feedback-rating">
                                    <?php echo getStarRating($feedback['rating']); ?>
                                </div>
                            </div>
                            <div class="feedback-message"><?php echo nl2br(htmlspecialchars($feedback['message'])); ?></div>
                            <div class="feedback-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                    <input type="hidden" name="status" value="read">
                                    <button type="submit" name="update_feedback_status" class="action-btn mark-read" <?php echo $feedback['status'] == 'read' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-check-circle"></i> Mark as Read
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                    <input type="hidden" name="status" value="replied">
                                    <button type="submit" name="update_feedback_status" class="action-btn mark-replied" <?php echo $feedback['status'] == 'replied' ? 'disabled' : ''; ?>>
                                        <i class="fas fa-reply"></i> Mark as Replied
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                    <button type="submit" name="delete_feedback" class="action-btn delete-feedback" onclick="return confirm('Are you sure you want to delete this feedback?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Add/Edit Update Modal -->
<div id="updateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-bullhorn"></i> Add New Update</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST" action="" id="updateForm">
            <input type="hidden" name="update_id" id="update_id">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Title *</label>
                    <input type="text" name="title" id="update_title" required placeholder="Enter update title">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Content *</label>
                    <textarea name="content" id="update_content" rows="10" required placeholder="Write your update content here..."></textarea>
                    <small>Use bullet points with • or - for lists. Line breaks will be preserved.</small>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="is_pinned" id="update_pinned" value="1">
                        <i class="fas fa-thumbtack"></i> Pin this update (appears at top)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel">Cancel</button>
                <button type="submit" name="add_update" id="submitUpdateBtn" class="btn-submit"><i class="fas fa-save"></i> Publish Update</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ============================================
   ADMIN COMMENTS PAGE STYLES
   ============================================ */

/* Main Content Area */
.main-content {
    margin-left: 280px;
    padding: 2rem;
    transition: all 0.3s;
}

/* Admin Header */
.admin-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.header-title h1 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 700;
    background: linear-gradient(135deg, #fff, #c0b9ff);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-bottom: 0.3rem;
}

.header-title p {
    color: var(--text-muted);
    font-size: 0.85rem;
}

.header-title p i {
    color: #c0b9ff;
    margin-right: 5px;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.header-search {
    position: relative;
}

.header-search i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: 0.9rem;
}

.header-search input {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.6rem 1rem 0.6rem 2.2rem;
    color: var(--text-light);
    font-size: 0.85rem;
    width: 250px;
    transition: all 0.3s;
}

.header-search input:focus {
    outline: none;
    border-color: #c0b9ff;
    width: 300px;
}

.notification-btn {
    position: relative;
    background: rgba(192, 185, 255, 0.1);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.6rem;
    cursor: pointer;
    transition: all 0.2s;
    color: var(--text-light);
}

.notification-btn:hover {
    background: rgba(192, 185, 255, 0.2);
    transform: translateY(-2px);
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff6b6b;
    color: white;
    font-size: 0.65rem;
    padding: 2px 6px;
    border-radius: 20px;
    font-weight: bold;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    cursor: pointer;
    position: relative;
    background: rgba(192, 185, 255, 0.1);
    padding: 0.4rem 1rem 0.4rem 0.6rem;
    border-radius: 50px;
    transition: all 0.2s;
}

.user-profile:hover {
    background: rgba(192, 185, 255, 0.2);
}

.user-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1rem;
    color: #0a0c12;
}

.user-info {
    line-height: 1.3;
}

.user-name {
    font-weight: 600;
    font-size: 0.85rem;
}

.user-role {
    font-size: 0.7rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 4px;
}

.user-role i {
    font-size: 0.65rem;
}

.dropdown-icon {
    font-size: 0.7rem;
    color: var(--text-muted);
}

.profile-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 0.5rem;
    background: var(--surface-elevated);
    backdrop-filter: blur(12px);
    border-radius: 16px;
    border: 1px solid rgba(192, 185, 255, 0.2);
    min-width: 200px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.2s;
    z-index: 100;
}

.user-profile.active .profile-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0.8rem 1rem;
    color: var(--text-light);
    text-decoration: none;
    transition: all 0.2s;
}

.dropdown-item:hover {
    background: rgba(192, 185, 255, 0.1);
}

.dropdown-divider {
    height: 1px;
    background: rgba(192, 185, 255, 0.1);
    margin: 0.3rem 0;
}

.logout-item {
    color: #ff6b6b;
}

/* Stats Grid */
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

/* Tabs Navigation */
.tabs-navigation {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    background: rgba(18, 21, 30, 0.6);
    padding: 0.5rem;
    border-radius: 60px;
    backdrop-filter: blur(8px);
}

.tab-link {
    padding: 0.7rem 1.5rem;
    border-radius: 40px;
    background: transparent;
    color: var(--text-muted);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    position: relative;
}

.tab-link.active {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.tab-link .badge {
    background: #ff6b6b;
    color: white;
    padding: 2px 6px;
    border-radius: 20px;
    font-size: 0.7rem;
}

.tab-link .quick-add {
    background: rgba(192, 185, 255, 0.2);
    border: none;
    border-radius: 30px;
    padding: 4px 8px;
    margin-left: 8px;
    cursor: pointer;
    color: var(--primary-glow);
    transition: all 0.2s;
}

.tab-link .quick-add:hover {
    background: rgba(192, 185, 255, 0.3);
    transform: scale(1.05);
}

/* Content Card */
.content-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    border: 1px solid rgba(192, 185, 255, 0.15);
    overflow: hidden;
    margin-bottom: 2rem;
}

.card-header {
    padding: 1.2rem 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.card-header h3 {
    font-family: 'Playfair Display', serif;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.2rem;
}

.card-actions {
    display: flex;
    gap: 0.8rem;
    align-items: center;
}

.filter-select {
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 40px;
    padding: 0.5rem 1rem;
    color: var(--text-light);
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
}

.filter-select:hover {
    border-color: #c0b9ff;
}

.filter-select:focus {
    outline: none;
    border-color: #c0b9ff;
}

.add-btn {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    font-weight: 500;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    color: #0a0c12;
}

.add-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

/* Tab Content */
.tab-content-container {
    display: none;
}

.tab-content-container.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Comment Items */
.comments-list, .posts-list, .updates-list, .requests-list, .feedback-list {
    max-height: 600px;
    overflow-y: auto;
}

.comment-item, .post-item, .update-item, .request-item, .feedback-item {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.08);
    transition: all 0.2s;
}

.comment-item:hover, .post-item:hover, .update-item:hover, .request-item:hover, .feedback-item:hover {
    background: rgba(192, 185, 255, 0.03);
}

/* Comment Item Specific */
.comment-item {
    display: flex;
    gap: 1rem;
}

.comment-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(192, 185, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}

.comment-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.comment-avatar i {
    font-size: 1.1rem;
    color: #c0b9ff;
}

.comment-content {
    flex: 1;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.comment-author {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.comment-author strong {
    font-size: 0.85rem;
}

.comment-time {
    font-size: 0.65rem;
    color: var(--text-muted);
}

.comment-post {
    font-size: 0.65rem;
    color: var(--text-muted);
    margin-bottom: 0.5rem;
}

.comment-post i {
    margin-right: 4px;
}

.comment-text {
    color: var(--text-light);
    line-height: 1.5;
    margin-bottom: 0.8rem;
    font-size: 0.85rem;
}

/* Post Item */
.post-header {
    display: flex;
    gap: 1rem;
    margin-bottom: 0.8rem;
}

.post-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(192, 185, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}

.post-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.post-avatar i {
    font-size: 1.1rem;
    color: #c0b9ff;
}

.post-info {
    flex: 1;
}

.post-author {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 0.3rem;
}

.post-author strong {
    font-size: 0.85rem;
}

.post-time {
    font-size: 0.65rem;
    color: var(--text-muted);
}

.post-category-badge {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    flex-wrap: wrap;
}

.category-badge {
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.65rem;
}

.category-badge.general { background: rgba(192, 185, 255, 0.2); color: #c0b9ff; }
.category-badge.suggestion { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
.category-badge.question { background: rgba(76, 175, 80, 0.2); color: #4caf50; }
.category-badge.feedback { background: rgba(33, 150, 243, 0.2); color: #2196f3; }
.category-badge.review { background: rgba(156, 39, 176, 0.2); color: #9c27b0; }

.post-title {
    font-size: 1rem;
    font-weight: 600;
    margin: 0.5rem 0;
}

.post-content {
    color: var(--text-muted);
    margin: 0.5rem 0;
    line-height: 1.5;
    font-size: 0.85rem;
}

.post-stats {
    display: flex;
    gap: 1rem;
    margin: 0.8rem 0;
    font-size: 0.75rem;
    color: var(--text-muted);
}

.post-stats span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

/* Update Item - FIXED TEXT SIZE */
.update-item {
    border-left: 3px solid var(--primary-glow);
}

.update-item.pinned {
    border-left-color: #ffc107;
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.05), transparent);
}

.update-header {
    display: flex;
    gap: 0.8rem;
    margin-bottom: 0.8rem;
}

.update-icon {
    width: 36px;
    height: 36px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}

.update-info {
    flex: 1;
}

.update-title {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.2rem;
    color: var(--text-light);
}

.update-meta {
    display: flex;
    gap: 0.8rem;
    font-size: 0.65rem;
    color: var(--text-muted);
    flex-wrap: wrap;
}

.update-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.pinned-badge {
    background: #ffc107;
    color: #0a0c12;
    padding: 2px 6px;
    border-radius: 20px;
    font-size: 0.6rem;
    font-weight: 500;
}

.update-stats {
    display: flex;
    gap: 0.5rem;
    font-size: 0.7rem;
    color: var(--text-muted);
    flex-shrink: 0;
}

.update-stats span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.update-content {
    color: var(--text-muted);
    line-height: 1.6;
    margin: 0.5rem 0;
    font-size: 0.85rem;
    white-space: pre-wrap;
    word-wrap: break-word;
}

.update-content p {
    margin-bottom: 0.3rem;
}

.update-content br {
    margin-bottom: 0.2rem;
}

.update-content ul, 
.update-content ol {
    margin: 0.3rem 0;
    padding-left: 1.2rem;
}

.update-content li {
    margin-bottom: 0.2rem;
    font-size: 0.85rem;
}

/* Request Item */
.request-header {
    display: flex;
    gap: 0.8rem;
    margin-bottom: 0.8rem;
}

.request-icon {
    width: 36px;
    height: 36px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}

.request-info {
    flex: 1;
}

.request-title {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.2rem;
}

.request-meta {
    display: flex;
    gap: 0.8rem;
    font-size: 0.65rem;
    color: var(--text-muted);
    flex-wrap: wrap;
}

.request-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.request-description {
    color: var(--text-muted);
    margin: 0.5rem 0;
    padding-left: 44px;
    line-height: 1.5;
    font-size: 0.85rem;
}

/* Feedback Item */
.feedback-header {
    display: flex;
    gap: 0.8rem;
    margin-bottom: 0.8rem;
}

.feedback-icon {
    width: 36px;
    height: 36px;
    background: rgba(255, 193, 7, 0.1);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    color: #ffc107;
    flex-shrink: 0;
}

.feedback-info {
    flex: 1;
}

.feedback-subject {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.2rem;
}

.feedback-meta {
    display: flex;
    gap: 0.8rem;
    font-size: 0.65rem;
    color: var(--text-muted);
    flex-wrap: wrap;
}

.feedback-meta span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.feedback-rating {
    display: flex;
    gap: 2px;
    align-items: center;
    flex-shrink: 0;
}

.feedback-rating i {
    font-size: 0.7rem;
}

.feedback-message {
    color: var(--text-muted);
    margin: 0.5rem 0;
    padding-left: 44px;
    line-height: 1.5;
    font-size: 0.85rem;
}

/* Action Buttons */
.comment-actions, .post-actions, .update-actions, .request-actions, .feedback-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-top: 0.5rem;
}

.action-btn {
    background: rgba(192, 185, 255, 0.1);
    border: none;
    padding: 0.25rem 0.7rem;
    border-radius: 20px;
    font-size: 0.65rem;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: var(--text-light);
}

.action-btn:hover:not(:disabled) {
    background: rgba(192, 185, 255, 0.2);
    transform: translateY(-1px);
}

.action-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.approve-comment, .publish-post, .approve-request, .mark-read {
    color: #4caf50;
}

.reject-comment, .reject-request {
    color: #ff6b6b;
}

.delete-comment, .delete-post, .delete-update, .delete-request, .delete-feedback {
    color: #ff6b6b;
}

.hide-post {
    color: #ff9800;
}

.mark-replied {
    color: #9c27b0;
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.65rem;
    font-weight: 500;
}

.status-badge.approved, .status-badge.published { 
    background: rgba(76, 175, 80, 0.2); 
    color: #4caf50; 
}

.status-badge.pending { 
    background: rgba(255, 152, 0, 0.2); 
    color: #ff9800; 
}

.status-badge.rejected, .status-badge.hidden { 
    background: rgba(255, 107, 107, 0.2); 
    color: #ff6b6b; 
}

.status-badge.read { 
    background: rgba(33, 150, 243, 0.2); 
    color: #2196f3; 
}

.status-badge.replied { 
    background: rgba(156, 39, 176, 0.2); 
    color: #9c27b0; 
}

/* No Data Message */
.no-data {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted);
}

.no-data i {
    font-size: 2.5rem;
    margin-bottom: 0.8rem;
    display: block;
    opacity: 0.5;
}

.no-data p {
    font-size: 0.85rem;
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
    border-radius: 28px;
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
    padding: 1rem 1.5rem;
    border-bottom: 1px solid rgba(192, 185, 255, 0.1);
}

.modal-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.3rem;
    cursor: pointer;
    color: #9ca3af;
    transition: all 0.2s;
}

.modal-close:hover {
    color: #ff6b6b;
}

.modal-body {
    padding: 1.2rem 1.5rem;
    max-height: 65vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 0.8rem 1.5rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    display: flex;
    justify-content: flex-end;
    gap: 0.8rem;
}

/* Form Styles */
.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.4rem;
    color: #c0b9ff;
    font-size: 0.8rem;
    font-weight: 500;
}

.form-group label i {
    margin-right: 6px;
}

.form-group input, 
.form-group select, 
.form-group textarea {
    width: 100%;
    padding: 0.6rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.85rem;
    transition: all 0.2s;
    font-family: inherit;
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
    min-height: 120px;
}

.checkbox-group {
    display: flex;
    align-items: center;
}

.checkbox-group label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    margin-bottom: 0;
}

.checkbox-group input {
    width: auto;
    margin: 0;
}

.form-group small {
    display: block;
    margin-top: 0.3rem;
    color: #9ca3af;
    font-size: 0.65rem;
}

/* Button Styles */
.btn-cancel, .btn-submit, .btn-danger {
    padding: 0.5rem 1.2rem;
    border-radius: 40px;
    font-size: 0.8rem;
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

/* Message Popup */
.message-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 0.8rem 1.2rem;
    border-radius: 12px;
    background: rgba(18, 21, 30, 0.95);
    backdrop-filter: blur(12px);
    border-left: 4px solid;
    z-index: 10001;
    animation: slideIn 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.85rem;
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
    font-size: 1rem;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: rgba(192, 185, 255, 0.05);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: rgba(192, 185, 255, 0.3);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: rgba(192, 185, 255, 0.5);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .admin-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .header-actions {
        justify-content: space-between;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }
    
    .tabs-navigation {
        border-radius: 20px;
        padding: 0.3rem;
    }
    
    .tab-link {
        padding: 0.4rem 1rem;
        font-size: 0.75rem;
    }
    
    .card-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .card-actions {
        justify-content: flex-start;
    }
    
    .comment-item, .post-header, .request-header, .feedback-header, .update-header {
        flex-direction: column;
    }
    
    .request-description, .feedback-message {
        padding-left: 0;
    }
    
    .update-stats {
        align-self: flex-start;
    }
    
    .modal-content {
        width: 95%;
        margin: 1rem;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .header-search input {
        width: 180px;
    }
    
    .header-search input:focus {
        width: 200px;
    }
    
    .comment-author {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .post-stats {
        flex-wrap: wrap;
    }
}
</style>

<script>
// Modal Management
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
}

// Add Update Modal
function openAddUpdateModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-bullhorn"></i> Add New Update';
    document.getElementById('update_id').value = '';
    document.getElementById('update_title').value = '';
    document.getElementById('update_content').value = '';
    document.getElementById('update_pinned').checked = false;
    document.getElementById('submitUpdateBtn').name = 'add_update';
    document.getElementById('updateModal').style.display = 'flex';
}

// Edit Update
document.querySelectorAll('.edit-update').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Update';
        document.getElementById('update_id').value = btn.dataset.id;
        document.getElementById('update_title').value = btn.dataset.title;
        document.getElementById('update_content').value = btn.dataset.content;
        document.getElementById('update_pinned').checked = btn.dataset.pinned == '1';
        document.getElementById('submitUpdateBtn').name = 'edit_update';
        document.getElementById('updateModal').style.display = 'flex';
    });
});

// Close modals
document.querySelectorAll('.modal-close, .btn-cancel').forEach(btn => {
    btn.addEventListener('click', closeAllModals);
});

window.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        closeAllModals();
    }
});

// Filter functionality
function filterItems(items, filterValue, statusAttr) {
    items.forEach(item => {
        if (filterValue === 'all' || item.dataset[statusAttr] === filterValue) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

// Comment filter
const commentStatusFilter = document.getElementById('commentStatusFilter');
if (commentStatusFilter) {
    const commentItems = document.querySelectorAll('.comment-item');
    commentStatusFilter.addEventListener('change', () => {
        filterItems(commentItems, commentStatusFilter.value, 'status');
    });
}

// Post filter
const postStatusFilter = document.getElementById('postStatusFilter');
if (postStatusFilter) {
    const postItems = document.querySelectorAll('.post-item');
    postStatusFilter.addEventListener('change', () => {
        filterItems(postItems, postStatusFilter.value, 'status');
    });
}

// Request filter
const requestStatusFilter = document.getElementById('requestStatusFilter');
if (requestStatusFilter) {
    const requestItems = document.querySelectorAll('.request-item');
    requestStatusFilter.addEventListener('change', () => {
        filterItems(requestItems, requestStatusFilter.value, 'status');
    });
}

// Feedback filter
const feedbackStatusFilter = document.getElementById('feedbackStatusFilter');
if (feedbackStatusFilter) {
    const feedbackItems = document.querySelectorAll('.feedback-item');
    feedbackStatusFilter.addEventListener('change', () => {
        filterItems(feedbackItems, feedbackStatusFilter.value, 'status');
    });
}

// Search functionality
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('keyup', () => {
        const searchTerm = searchInput.value.toLowerCase();
        const activeTab = document.querySelector('.tab-content-container.active');
        if (activeTab) {
            const items = activeTab.querySelectorAll('.comment-item, .post-item, .update-item, .request-item, .feedback-item');
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    });
}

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
</script>

<?php $conn->close(); ?>
</body>
</html>