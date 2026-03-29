<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$conn = getConnection();
$response = ['success' => false, 'watchlist' => []];

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];
$response['debug_user_id'] = $userId; // For debugging

try {
    // First, check if user has any watchlist items
    $checkSql = "SELECT COUNT(*) as count FROM watchlist WHERE user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $count = $checkResult->fetch_assoc()['count'];
    $response['debug_count'] = $count;
    $checkStmt->close();
    
    if ($count == 0) {
        $response['success'] = true;
        $response['watchlist'] = [];
        $response['message'] = 'No movies in watchlist';
        echo json_encode($response);
        $conn->close();
        exit;
    }
    
    // Get full watchlist with movie details
    $sql = "SELECT m.id, m.title, m.description, m.genre, m.release_date, m.duration, m.rating, 
                   m.poster, m.thumbnail, m.views, w.added_at 
            FROM watchlist w 
            JOIN movies m ON w.movie_id = m.id 
            WHERE w.user_id = ? 
            ORDER BY w.added_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $watchlist = [];
    while ($row = $result->fetch_assoc()) {
        $posterUrl = !empty($row['poster']) ? $row['poster'] : $row['thumbnail'];
        
        $watchlist[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'genre' => $row['genre'],
            'release_date' => $row['release_date'],
            'duration' => $row['duration'],
            'rating' => (float)$row['rating'],
            'poster' => $posterUrl,
            'thumbnail' => $row['thumbnail'],
            'views' => (int)$row['views']
        ];
    }
    
    $response['success'] = true;
    $response['watchlist'] = $watchlist;
    $response['message'] = 'Watchlist loaded successfully';
    $stmt->close();
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>