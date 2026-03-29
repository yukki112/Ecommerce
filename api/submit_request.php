<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$title = isset($data['title']) ? trim($data['title']) : '';
$description = isset($data['description']) ? trim($data['description']) : '';

if (!$title) {
    echo json_encode(['success' => false, 'message' => 'Title required']);
    exit;
}

$conn = getConnection();
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

if ($user_id) {
    $stmt = $conn->prepare("INSERT INTO user_requests (user_id, title, description) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $title, $description);
} else {
    $stmt = $conn->prepare("INSERT INTO user_requests (user_id, title, description) VALUES (NULL, ?, ?)");
    $stmt->bind_param("ss", $title, $description);
}

$success = $stmt->execute();
$conn->close();

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Request submitted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit request']);
}
?>