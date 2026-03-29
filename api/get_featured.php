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
$response = ['success' => false, 'featured' => []];

try {
    $sections = ['featured', 'trending', 'popular', 'recommended'];
    
    foreach ($sections as $section) {
        $sql = "SELECT m.id, m.title, m.description, m.rating, m.poster, m.thumbnail, m.views, fm.display_order 
                FROM featured_movies fm 
                JOIN movies m ON fm.movie_id = m.id 
                WHERE fm.section = ? AND m.status = 'published'
                ORDER BY fm.display_order ASC, m.created_at DESC 
                LIMIT 12";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $section);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $movies = [];
        while ($row = $result->fetch_assoc()) {
            $movies[] = [
                'id' => (int)$row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'rating' => (float)$row['rating'],
                'poster' => $row['poster'],
                'thumbnail' => $row['thumbnail'],
                'views' => (int)$row['views'],
                'display_order' => (int)$row['display_order']
            ];
        }
        $response['featured'][$section] = $movies;
        $stmt->close();
    }
    
    $response['success'] = true;
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>