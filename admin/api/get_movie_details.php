<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$conn = getConnection();
$movie_id = intval($_GET['id']);

// Get movie details
$stmt = $conn->prepare("SELECT * FROM movies WHERE id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$result = $stmt->get_result();
$movie = $result->fetch_assoc();

if (!$movie) {
    echo json_encode(['error' => 'Movie not found']);
    $conn->close();
    exit();
}

// Get videos
$videos_stmt = $conn->prepare("SELECT * FROM movie_videos WHERE movie_id = ?");
$videos_stmt->bind_param("i", $movie_id);
$videos_stmt->execute();
$videos_result = $videos_stmt->get_result();
$videos = [];
while ($row = $videos_result->fetch_assoc()) {
    $videos[] = $row;
}
$movie['videos'] = $videos;

// Get subtitles
$subtitles_stmt = $conn->prepare("SELECT * FROM subtitles WHERE movie_id = ?");
$subtitles_stmt->bind_param("i", $movie_id);
$subtitles_stmt->execute();
$subtitles_result = $subtitles_stmt->get_result();
$subtitles = [];
while ($row = $subtitles_result->fetch_assoc()) {
    $subtitles[] = $row;
}
$movie['subtitles'] = $subtitles;

header('Content-Type: application/json');
echo json_encode($movie);
$conn->close();
?>