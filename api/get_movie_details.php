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
$response = ['success' => false];

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $response['message'] = 'Movie ID is required';
    echo json_encode($response);
    exit;
}

$movieId = (int)$_GET['id'];

try {
    $sql = "SELECT id, title, description, genre, release_date, duration, rating, poster, thumbnail, views, is_series 
            FROM movies 
            WHERE id = ? AND status = 'published'";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $movieId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Get video links for this movie
        $videoSql = "SELECT quality, external_url, file_path, duration 
                     FROM movie_videos 
                     WHERE movie_id = ?";
        $videoStmt = $conn->prepare($videoSql);
        $videoStmt->bind_param("i", $movieId);
        $videoStmt->execute();
        $videoResult = $videoStmt->get_result();
        
        $videos = [];
        while ($video = $videoResult->fetch_assoc()) {
            $videos[] = [
                'quality' => $video['quality'],
                'url' => $video['external_url'] ?: $video['file_path'],
                'duration' => $video['duration']
            ];
        }
        $videoStmt->close();
        
        $response['movie'] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'genre' => $row['genre'],
            'release_date' => $row['release_date'],
            'duration' => $row['duration'],
            'rating' => (float)$row['rating'],
            'poster' => $row['poster'],
            'thumbnail' => $row['thumbnail'],
            'views' => (int)$row['views'],
            'is_series' => (bool)$row['is_series'],
            'videos' => $videos
        ];
        
        $response['success'] = true;
    } else {
        $response['message'] = 'Movie not found';
    }
    
    $stmt->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>