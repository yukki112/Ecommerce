<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$movie_id = isset($data['movie_id']) ? (int)$data['movie_id'] : null;

if (!$movie_id) {
    echo json_encode(['success' => false, 'message' => 'Movie ID required']);
    exit;
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Check if exists
$checkStmt = $conn->prepare("SELECT id FROM watchlist WHERE user_id = ? AND movie_id = ?");
$checkStmt->bind_param("ii", $user_id, $movie_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    // Remove
    $deleteStmt = $conn->prepare("DELETE FROM watchlist WHERE user_id = ? AND movie_id = ?");
    $deleteStmt->bind_param("ii", $user_id, $movie_id);
    $deleteStmt->execute();
    $message = "Removed from watchlist 💔";
} else {
    // Add
    $insertStmt = $conn->prepare("INSERT INTO watchlist (user_id, movie_id) VALUES (?, ?)");
    $insertStmt->bind_param("ii", $user_id, $movie_id);
    $insertStmt->execute();
    $message = "Added to watchlist ❤️";
}

// Get updated watchlist
$listStmt = $conn->prepare("SELECT movie_id FROM watchlist WHERE user_id = ?");
$listStmt->bind_param("i", $user_id);
$listStmt->execute();
$listResult = $listStmt->get_result();
$watchlist = [];
while ($row = $listResult->fetch_assoc()) {
    $watchlist[] = $row['movie_id'];
}

$conn->close();

echo json_encode(['success' => true, 'message' => $message, 'watchlist' => $watchlist]);
?>