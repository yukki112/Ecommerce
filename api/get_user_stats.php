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
$response = ['success' => false, 'stats' => []];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Not logged in';
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Get watchlist count
    $watchlistStmt = $conn->prepare("SELECT COUNT(*) as count FROM watchlist WHERE user_id = ?");
    $watchlistStmt->bind_param("i", $userId);
    $watchlistStmt->execute();
    $watchlistResult = $watchlistStmt->get_result();
    $watchlistCount = $watchlistResult->fetch_assoc()['count'];
    $watchlistStmt->close();
    
    // Get watched count from watch_history
    $watchedStmt = $conn->prepare("SELECT COUNT(*) as count FROM watch_history WHERE user_id = ?");
    $watchedStmt->bind_param("i", $userId);
    $watchedStmt->execute();
    $watchedResult = $watchedStmt->get_result();
    $watchedCount = $watchedResult->fetch_assoc()['count'];
    $watchedStmt->close();
    
    // Get download count
    $downloadStmt = $conn->prepare("SELECT COUNT(*) as count FROM downloads WHERE user_id = ?");
    $downloadStmt->bind_param("i", $userId);
    $downloadStmt->execute();
    $downloadResult = $downloadStmt->get_result();
    $downloadCount = $downloadResult->fetch_assoc()['count'];
    $downloadStmt->close();
    
    // Get member since
    $userStmt = $conn->prepare("SELECT created_at FROM users WHERE id = ?");
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $user = $userResult->fetch_assoc();
    $memberSince = date('F Y', strtotime($user['created_at']));
    $userStmt->close();
    
    $response['success'] = true;
    $response['stats'] = [
        'watchlist_count' => (int)$watchlistCount,
        'watched_count' => (int)$watchedCount,
        'download_count' => (int)$downloadCount,
        'member_since' => $memberSince
    ];
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>