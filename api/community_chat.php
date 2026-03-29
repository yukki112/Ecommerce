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
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    
    if ($action === 'send') {
        $message = trim($data['message'] ?? '');
        if (empty($message)) {
            echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO community_chat_messages (user_id, message) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $message);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
        exit;
    }
} else {
    $last_id = intval($_GET['last_id'] ?? 0);
    
    $stmt = $conn->prepare("
        SELECT cm.id, cm.message, cm.created_at, u.username, u.profile_image 
        FROM community_chat_messages cm
        JOIN users u ON cm.user_id = u.id
        WHERE cm.id > ?
        ORDER BY cm.id ASC
        LIMIT 50
    ");
    $stmt->bind_param("i", $last_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'id' => $row['id'],
            'username' => $row['username'],
            'message' => $row['message'],
            'avatar' => $row['profile_image'],
            'time' => date('H:i', strtotime($row['created_at']))
        ];
    }
    
    echo json_encode(['success' => true, 'messages' => $messages]);
}
?>