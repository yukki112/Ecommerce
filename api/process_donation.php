<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Database configuration
$host = 'localhost:3307';
$dbname = 'lunarmovie';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to donate']);
    exit;
}

// Get POST data
$method = $_POST['method'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$donorName = trim($_POST['donor_name'] ?? '');
$message = trim($_POST['message'] ?? '');
$isAnonymous = isset($_POST['is_anonymous']) && $_POST['is_anonymous'] == '1';
$userId = $_SESSION['user_id'];

// Validate
if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid donation amount']);
    exit;
}

if (!in_array($method, ['paypal', 'gcash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
    exit;
}

// Handle receipt upload for GCash
$receiptPath = null;
if ($method === 'gcash') {
    // Check if file was uploaded
    if (!isset($_FILES['receipt']) || $_FILES['receipt']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Please upload your GCash payment receipt']);
        exit;
    }
    
    // Create upload directory if it doesn't exist
    $uploadDir = '../uploads/donations/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
            exit;
        }
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $fileType = $_FILES['receipt']['type'];
    if (!in_array($fileType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload JPG, PNG, or GIF images only.']);
        exit;
    }
    
    // Validate file size (max 5MB)
    if ($_FILES['receipt']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
        exit;
    }
    
    $fileExt = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
    $fileName = 'donation_' . $userId . '_' . time() . '.' . $fileExt;
    $uploadPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadPath)) {
        $receiptPath = 'uploads/donations/' . $fileName;
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload receipt. Please try again.']);
        exit;
    }
}

// Generate transaction ID
$transactionId = strtoupper(uniqid('DON_'));

// Prepare donor name
$donorNameToSave = $donorName;
if ($isAnonymous) {
    $donorNameToSave = 'Anonymous';
} elseif (empty($donorNameToSave)) {
    // Get user's fullname from database if name not provided
    $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $donorNameToSave = $user['fullname'] ?? 'Anonymous';
}

$messageToSave = !empty($message) ? $message : null;

// Insert donation record
try {
    // First, check if the columns exist in donations table
    $stmt = $pdo->prepare("SHOW COLUMNS FROM donations LIKE 'receipt_image'");
    $receiptColumnExists = $stmt->fetch();
    
    $stmt = $pdo->prepare("SHOW COLUMNS FROM donations LIKE 'is_anonymous'");
    $anonymousColumnExists = $stmt->fetch();
    
    // Build query based on existing columns
    if ($receiptColumnExists && $anonymousColumnExists) {
        $sql = "INSERT INTO donations (user_id, donor_name, amount, payment_method, transaction_id, message, receipt_image, is_anonymous, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $params = [$userId, $donorNameToSave, $amount, $method, $transactionId, $messageToSave, $receiptPath, $isAnonymous ? 1 : 0];
    } elseif ($receiptColumnExists) {
        $sql = "INSERT INTO donations (user_id, donor_name, amount, payment_method, transaction_id, message, receipt_image, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
        $params = [$userId, $donorNameToSave, $amount, $method, $transactionId, $messageToSave, $receiptPath];
    } else {
        $sql = "INSERT INTO donations (user_id, donor_name, amount, payment_method, transaction_id, message, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        $params = [$userId, $donorNameToSave, $amount, $method, $transactionId, $messageToSave];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for your donation! Our team will verify your payment and update the status within 24 hours. 🌙'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>