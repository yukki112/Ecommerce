<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$conn = getConnection();
$response = ['success' => false, 'message' => ''];

$input = json_decode(file_get_contents('php://input'), true);

// Get input data
$fullname = isset($input['fullname']) ? trim($input['fullname']) : '';
$username = isset($input['username']) ? trim($input['username']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$birthdate = isset($input['birthdate']) ? $input['birthdate'] : '';
$gender = isset($input['gender']) ? $input['gender'] : 'prefer_not_to_say';
$password = isset($input['password']) ? $input['password'] : '';

// Validation
$errors = [];

// Fullname validation
if (empty($fullname)) {
    $errors[] = 'Full name is required';
} elseif (strlen($fullname) < 2) {
    $errors[] = 'Full name must be at least 2 characters';
}

// Username validation
if (empty($username)) {
    $errors[] = 'Username is required';
} elseif (strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Username can only contain letters, numbers, and underscores';
}

// Email validation
if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format';
}

// Birthdate validation
if (empty($birthdate)) {
    $errors[] = 'Birth date is required';
} else {
    $birthDateObj = DateTime::createFromFormat('Y-m-d', $birthdate);
    if (!$birthDateObj) {
        $errors[] = 'Invalid birth date format';
    } else {
        $today = new DateTime();
        $age = $today->diff($birthDateObj)->y;
        if ($age < 13) {
            $errors[] = 'You must be at least 13 years old to register';
        }
        if ($age > 120) {
            $errors[] = 'Please enter a valid birth year';
        }
    }
}

// Password validation
if (empty($password)) {
    $errors[] = 'Password is required';
} elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters';
}

// If validation errors exist, return them
if (!empty($errors)) {
    $response['message'] = implode("\n", $errors);
    echo json_encode($response);
    exit;
}

try {
    // Check if username already exists
    $checkUsernameSql = "SELECT id FROM users WHERE username = ?";
    $checkStmt = $conn->prepare($checkUsernameSql);
    $checkStmt->bind_param("s", $username);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $response['message'] = 'Username already taken';
        echo json_encode($response);
        exit;
    }
    $checkStmt->close();
    
    // Check if email already exists
    $checkEmailSql = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $conn->prepare($checkEmailSql);
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $response['message'] = 'Email already registered';
        echo json_encode($response);
        exit;
    }
    $checkStmt->close();
    
    // Generate unique user ID
    $userId = 'LM-' . strtoupper(uniqid());
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Default role is 'users'
    $role = 'users';
    $status = 'active';
    
    // Insert user
    $insertSql = "INSERT INTO users (user_id, fullname, username, email, birthdate, gender, password, role, status, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("sssssssss", $userId, $fullname, $username, $email, $birthdate, $gender, $hashedPassword, $role, $status);
    
    if ($insertStmt->execute()) {
        $newUserId = $insertStmt->insert_id;
        
        // Auto-login after registration
        $_SESSION['user_id'] = $newUserId;
        $_SESSION['username'] = $username;
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $role;
        $_SESSION['logged_in'] = true;
        
        $response['success'] = true;
        $response['message'] = 'Registration successful! Welcome to LunarMovie!';
        $response['user'] = [
            'id' => (int)$newUserId,
            'user_id' => $userId,
            'fullname' => $fullname,
            'username' => $username,
            'email' => $email,
            'role' => $role
        ];
    } else {
        $response['message'] = 'Registration failed. Please try again.';
    }
    
    $insertStmt->close();
    
} catch (Exception $e) {
    $response['message'] = 'Server error: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>