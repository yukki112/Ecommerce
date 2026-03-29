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

if ($action === 'react') {
    $update_id = intval($data['update_id'] ?? 0);
    $reaction_type = $data['reaction_type'] ?? '';
    
    if (!in_array($reaction_type, ['like', 'dislike'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid reaction']);
        exit;
    }
    
    // Check if user already reacted
    $checkStmt = $conn->prepare("SELECT type FROM update_reactions WHERE update_id = ? AND user_id = ?");
    $checkStmt->bind_param("ii", $update_id, $user_id);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    
    if ($existing) {
        if ($existing['type'] === $reaction_type) {
            // Remove reaction
            $deleteStmt = $conn->prepare("DELETE FROM update_reactions WHERE update_id = ? AND user_id = ?");
            $deleteStmt->bind_param("ii", $update_id, $user_id);
            $deleteStmt->execute();
        } else {
            // Update reaction
            $updateStmt = $conn->prepare("UPDATE update_reactions SET type = ? WHERE update_id = ? AND user_id = ?");
            $updateStmt->bind_param("sii", $reaction_type, $update_id, $user_id);
            $updateStmt->execute();
        }
    } else {
        // Add new reaction
        $insertStmt = $conn->prepare("INSERT INTO update_reactions (update_id, user_id, type) VALUES (?, ?, ?)");
        $insertStmt->bind_param("iis", $update_id, $user_id, $reaction_type);
        $insertStmt->execute();
    }
    
    // Update counts in community_updates table
    $countStmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN type = 'like' THEN 1 ELSE 0 END) as likes,
            SUM(CASE WHEN type = 'dislike' THEN 1 ELSE 0 END) as dislikes
        FROM update_reactions WHERE update_id = ?
    ");
    $countStmt->bind_param("i", $update_id);
    $countStmt->execute();
    $counts = $countStmt->get_result()->fetch_assoc();
    
    $updateStmt = $conn->prepare("UPDATE community_updates SET likes = ?, dislikes = ? WHERE id = ?");
    $updateStmt->bind_param("iii", $counts['likes'], $counts['dislikes'], $update_id);
    $updateStmt->execute();
    
    echo json_encode([
        'success' => true,
        'likes' => $counts['likes'],
        'dislikes' => $counts['dislikes']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>