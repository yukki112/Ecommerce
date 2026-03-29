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
$response = ['success' => false, 'announcements' => []];

try {
    $currentDateTime = date('Y-m-d H:i:s');
    $sql = "SELECT id, title, content, type, is_pinned, start_date, end_date, status 
            FROM announcements 
            WHERE status = 'published' 
            AND (start_date IS NULL OR start_date <= ?) 
            AND (end_date IS NULL OR end_date >= ?) 
            ORDER BY is_pinned DESC, created_at DESC 
            LIMIT 5";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $currentDateTime, $currentDateTime);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $response['announcements'][] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'content' => $row['content'],
            'type' => $row['type'],
            'is_pinned' => (bool)$row['is_pinned']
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