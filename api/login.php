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

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];

try {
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
        $watchlist[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'genre' => $row['genre'],
            'release_date' => $row['release_date'],
            'duration' => $row['duration'],
            'rating' => (float)$row['rating'],
            'poster' => $row['poster'],
            'thumbnail' => $row['thumbnail'],
            'views' => (int)$row['views']
        ];
    }
    
    $response['success'] = true;
    $response['watchlist'] = $watchlist;
    $stmt->close();
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>