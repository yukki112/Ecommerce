<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    http_response_code(403);
    exit();
}

$conn = getConnection();
$movie_id = intval($_GET['movie_id']);

$stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$videos = [];
while ($row = $result->fetch_assoc()) {
    $videos[] = $row;
}

header('Content-Type: application/json');
echo json_encode($videos);
$conn->close();
?>