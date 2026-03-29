<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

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

$userId = $_SESSION['user_id'];

if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'No image uploaded';
    echo json_encode($response);
    exit;
}

$uploadDir = '../uploads/profiles/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
$filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
$uploadPath = $uploadDir . $filename;
$dbPath = 'uploads/profiles/' . $filename;

if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadPath)) {
    // Delete old profile image
    $oldStmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
    $oldStmt->bind_param("i", $userId);
    $oldStmt->execute();
    $oldResult = $oldStmt->get_result();
    $oldUser = $oldResult->fetch_assoc();
    if ($oldUser['profile_image'] && file_exists('../' . $oldUser['profile_image'])) {
        unlink('../' . $oldUser['profile_image']);
    }
    $oldStmt->close();
    
    // Update database
    $updateStmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
    $updateStmt->bind_param("si", $dbPath, $userId);
    
    if ($updateStmt->execute()) {
        $response['success'] = true;
        $response['image_url'] = $dbPath;
        $response['message'] = 'Profile image updated';
    } else {
        $response['message'] = 'Database update failed';
    }
    $updateStmt->close();
} else {
    $response['message'] = 'Failed to upload image';
}

$conn->close();
echo json_encode($response);
?>