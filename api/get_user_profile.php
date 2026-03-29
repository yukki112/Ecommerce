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
$response = ['success' => false, 'user' => []];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $sql = "SELECT id, user_id, fullname, username, email, profile_image, created_at 
            FROM users 
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $response['success'] = true;
        $response['user'] = [
            'id' => (int)$row['id'],
            'user_id' => $row['user_id'],
            'fullname' => $row['fullname'],
            'username' => $row['username'],
            'email' => $row['email'],
            'profile_image' => $row['profile_image'],
            'member_since' => date('F Y', strtotime($row['created_at']))
        ];
    } else {
        $response['message'] = 'User not found';
    }
    $stmt->close();
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>