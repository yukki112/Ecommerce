<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        $title = trim($data['title'] ?? '');
        $content = trim($data['content'] ?? '');
        $category = $data['category'] ?? 'general';
        
        if (empty($content)) {
            echo json_encode(['success' => false, 'message' => 'Content cannot be empty']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO community_posts (user_id, title, content, category) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $title, $content, $category);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'post_id' => $stmt->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
        break;
        
    case 'react':
        $post_id = intval($data['post_id'] ?? 0);
        $reaction_type = $data['reaction_type'] ?? '';
        
        if (!in_array($reaction_type, ['like', 'dislike'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid reaction']);
            exit;
        }
        
        // Check if user already reacted
        $checkStmt = $conn->prepare("SELECT type FROM post_likes WHERE post_id = ? AND user_id = ?");
        $checkStmt->bind_param("ii", $post_id, $user_id);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            if ($existing['type'] === $reaction_type) {
                // Remove reaction
                $deleteStmt = $conn->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
                $deleteStmt->bind_param("ii", $post_id, $user_id);
                $deleteStmt->execute();
            } else {
                // Update reaction
                $updateStmt = $conn->prepare("UPDATE post_likes SET type = ? WHERE post_id = ? AND user_id = ?");
                $updateStmt->bind_param("sii", $reaction_type, $post_id, $user_id);
                $updateStmt->execute();
            }
        } else {
            // Add new reaction
            $insertStmt = $conn->prepare("INSERT INTO post_likes (post_id, user_id, type) VALUES (?, ?, ?)");
            $insertStmt->bind_param("iis", $post_id, $user_id, $reaction_type);
            $insertStmt->execute();
        }
        
        // Get updated counts
        $countStmt = $conn->prepare("
            SELECT 
                SUM(CASE WHEN type = 'like' THEN 1 ELSE 0 END) as likes,
                SUM(CASE WHEN type = 'dislike' THEN 1 ELSE 0 END) as dislikes
            FROM post_likes WHERE post_id = ?
        ");
        $countStmt->bind_param("i", $post_id);
        $countStmt->execute();
        $counts = $countStmt->get_result()->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'likes' => $counts['likes'] ?? 0,
            'dislikes' => $counts['dislikes'] ?? 0,
            'user_reaction' => $existing && $existing['type'] !== $reaction_type ? $reaction_type : ($existing ? null : $reaction_type)
        ]);
        break;
        
    case 'comment':
        $post_id = intval($data['post_id'] ?? 0);
        $content = trim($data['content'] ?? '');
        
        if (empty($content)) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $content);
        
        if ($stmt->execute()) {
            // Update post stats
            $updateStmt = $conn->prepare("UPDATE community_posts SET updated_at = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $post_id);
            $updateStmt->execute();
            
            // Get updated comment count
            $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM post_comments WHERE post_id = ? AND status = 'approved'");
            $countStmt->bind_param("i", $post_id);
            $countStmt->execute();
            $count = $countStmt->get_result()->fetch_assoc();
            
            echo json_encode(['success' => true, 'comment_count' => $count['count']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
        break;
        
    case 'get_comments':
        $post_id = intval($_GET['post_id'] ?? 0);
        
        $stmt = $conn->prepare("
            SELECT pc.id, pc.content, pc.created_at, u.username, u.profile_image,
                   (SELECT COUNT(*) FROM comment_likes WHERE comment_id = pc.id) as like_count
            FROM post_comments pc
            JOIN users u ON pc.user_id = u.id
            WHERE pc.post_id = ? AND pc.status = 'approved'
            ORDER BY pc.created_at ASC
            LIMIT 50
        ");
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $comments = [];
        while ($row = $result->fetch_assoc()) {
            $comments[] = [
                'id' => $row['id'],
                'username' => $row['username'],
                'content' => $row['content'],
                'avatar' => $row['profile_image'],
                'time' => date('M d, H:i', strtotime($row['created_at'])),
                'likes' => $row['like_count']
            ];
        }
        
        echo json_encode(['success' => true, 'comments' => $comments]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>