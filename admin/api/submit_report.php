<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a report']);
    exit();
}

$conn = getConnection();

$data = json_decode(file_get_contents('php://input'), true);

$reporter_id = $_SESSION['user_id'];
$reported_type = $data['reported_type'] ?? '';
$reported_id = intval($data['reported_id'] ?? 0);
$reported_title = mysqli_real_escape_string($conn, $data['reported_title'] ?? '');
$reason = $data['reason'] ?? '';
$description = mysqli_real_escape_string($conn, $data['description'] ?? '');

// Validate
if (empty($reported_type) || $reported_id <= 0 || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Invalid report data']);
    exit();
}

// Valid report types
$valid_types = ['movie', 'comment', 'post', 'user'];
if (!in_array($reported_type, $valid_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid report type']);
    exit();
}

// Valid reasons
$valid_reasons = ['copyright', 'abuse', 'spam', 'harassment', 'inappropriate', 'other'];
if (!in_array($reason, $valid_reasons)) {
    echo json_encode(['success' => false, 'message' => 'Invalid reason']);
    exit();
}

// Check if user already reported this content
$check = $conn->prepare("SELECT id FROM user_reports WHERE reporter_id = ? AND reported_type = ? AND reported_id = ? AND status != 'dismissed'");
$check->bind_param("isi", $reporter_id, $reported_type, $reported_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'You have already reported this content']);
    $check->close();
    $conn->close();
    exit();
}
$check->close();

// Insert report
$stmt = $conn->prepare("INSERT INTO user_reports (reporter_id, reported_type, reported_id, reported_title, reason, description) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isiss", $reporter_id, $reported_type, $reported_id, $reported_title, $reason, $description);

if ($stmt->execute()) {
    // Log activity
    $log_stmt = $conn->prepare("INSERT INTO user_activity (user_id, activity_type, details, ip_address) VALUES (?, ?, ?, ?)");
    $details = "Reported $reported_type: $reported_title (Reason: $reason)";
    $ip = $_SERVER['REMOTE_ADDR'];
    $log_stmt->bind_param("isss", $_SESSION['user_id'], 'report', $details, $ip);
    $log_stmt->execute();
    $log_stmt->close();
    
    echo json_encode(['success' => true, 'message' => 'Report submitted successfully. Our team will review it.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
}

$stmt->close();
$conn->close();
?>