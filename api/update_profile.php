<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$conn = getConnection();
$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$fullname = isset($input['fullname']) ? trim($input['fullname']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';

if (empty($fullname) || empty($email)) {
    $response['message'] = 'Full name and email are required';
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Check if email is taken by another user
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $checkStmt->bind_param("si", $email, $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $response['message'] = 'Email is already used by another account';
        echo json_encode($response);
        exit;
    }
    $checkStmt->close();
    
    // Update user
    $updateStmt = $conn->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
    $updateStmt->bind_param("ssi", $fullname, $email, $userId);
    
    if ($updateStmt->execute()) {
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        
        $response['success'] = true;
        $response['message'] = 'Profile updated successfully';
    } else {
        $response['message'] = 'Failed to update profile';
    }
    $updateStmt->close();
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>