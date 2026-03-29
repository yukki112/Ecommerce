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
$response = ['success' => false, 'banners' => []];

try {
    $currentDate = date('Y-m-d');
    $sql = "SELECT id, title, subtitle, image, link_type, link_value, movie_id, button_text, position 
            FROM banners 
            WHERE status = 'active' 
            AND (start_date IS NULL OR start_date <= ?) 
            AND (end_date IS NULL OR end_date >= ?) 
            ORDER BY position ASC, created_at DESC 
            LIMIT 5";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $currentDate, $currentDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $response['banners'][] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'],
            'image' => $row['image'],
            'link_type' => $row['link_type'],
            'link_value' => $row['link_value'],
            'movie_id' => (int)$row['movie_id'],
            'button_text' => $row['button_text'],
            'position' => (int)$row['position']
        ];
    }
    
    $response['success'] = true;
    $stmt->close();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>