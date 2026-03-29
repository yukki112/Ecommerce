<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    die(json_encode(['error' => 'Unauthorized']));
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if (!$user_id) {
    die(json_encode(['error' => 'Invalid user ID']));
}

$conn = getConnection();

// Get watch history
$watch_history = [];
$stmt = $conn->prepare("SELECT movie_title, watch_duration, completed, watched_at FROM watch_history WHERE user_id = ? ORDER BY watched_at DESC LIMIT 20");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $watch_history[] = $row;
}
$stmt->close();

// Get downloads
$downloads = [];
$stmt = $conn->prepare("SELECT movie_title, quality, downloaded_at FROM downloads WHERE user_id = ? ORDER BY downloaded_at DESC LIMIT 20");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $downloads[] = $row;
}
$stmt->close();

// Get user activity
$activities = [];
$stmt = $conn->prepare("SELECT activity_type, details, created_at FROM user_activity WHERE user_id = ? ORDER BY created_at DESC LIMIT 30");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activities[] = $row;
}
$stmt->close();

$conn->close();

echo json_encode([
    'watch_history' => $watch_history,
    'downloads' => $downloads,
    'activities' => $activities
]);
?>