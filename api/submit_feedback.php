<?php
header('Content-Type: application/json');
require_once '../config/database.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$rating = intval($data['rating'] ?? 0);
$subject = trim($data['subject'] ?? '');
$message = trim($data['message'] ?? '');

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid rating']);
    exit;
}

if (!$subject || !$message) {
    echo json_encode(['success' => false, 'message' => 'Subject and message are required']);
    exit;
}

$userId = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT fullname, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("INSERT INTO feedback (user_id, fullname, email, rating, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([$userId, $user['fullname'], $user['email'], $rating, $subject, $message]);

echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully']);