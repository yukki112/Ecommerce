<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$conn = getConnection();
$response = ['success' => false, 'movies' => []];

try {
    $sql = "SELECT id, title, description, genre, release_date, duration, rating, poster, thumbnail, views 
            FROM movies 
            WHERE status = 'published' 
            ORDER BY created_at DESC";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $response['movies'][] = [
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
    } else {
        $response['message'] = 'No movies found';
        $response['success'] = true; // Still success, just empty
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>