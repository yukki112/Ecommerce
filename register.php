<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

// Month, Day, Year arrays for birthday dropdowns
$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$days = range(1, 31);
$years = range(date('Y') - 100, date('Y'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Personal Information
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birth_month = intval($_POST['birth_month'] ?? 0);
    $birth_day = intval($_POST['birth_day'] ?? 0);
    $birth_year = intval($_POST['birth_year'] ?? 0);
    $gender = $_POST['gender'] ?? 'prefer_not_to_say';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Format birthdate
    $birthdate = null;
    if ($birth_month && $birth_day && $birth_year) {
        $birthdate = sprintf('%04d-%02d-%02d', $birth_year, $birth_month, $birth_day);
    }
    
    // Validation array
    $errors = [];
    
    // ========== PERSONAL INFORMATION VALIDATION ==========
    if (empty($fullname)) $errors[] = 'Full name is required';
    if (strlen($fullname) < 2) $errors[] = 'Full name must be at least 2 characters';
    
    if (empty($username)) $errors[] = 'Username is required';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters';
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Username can only contain letters, numbers, and underscores';
    
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    
    if (empty($birthdate)) $errors[] = 'Complete birth date is required';
    else {
        $age = date('Y') - $birth_year;
        if ($age < 13) $errors[] = 'You must be at least 13 years old to register';
        if ($age > 120) $errors[] = 'Please enter a valid birth year';
    }
    
    if (empty($password)) $errors[] = 'Password is required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    
    // ========== DATABASE CHECKS ==========
    if (empty($errors)) {
        $conn = getConnection();
        
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username already taken';
        }
        $stmt->close();
        
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already registered';
        }
        $stmt->close();
        
        $conn->close();
    }
    
    // ========== INSERT USER ==========
    if (empty($errors)) {
        $conn = getConnection();
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $user_id = 'LM-' . strtoupper(uniqid());
        $role = 'users'; // Default role is 'users'
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (user_id, fullname, username, email, birthdate, gender, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $user_id, $fullname, $username, $email, $birthdate, $gender, $hashed_password, $role);
        
        if ($stmt->execute()) {
            $user_db_id = $stmt->insert_id;
            
            // Set session
            $_SESSION['user_id'] = $user_db_id;
            $_SESSION['user_uid'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['fullname'] = $fullname;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;
            
            $stmt->close();
            $conn->close();
            
            $success = "Registration successful! Welcome to LunarMovie, " . htmlspecialchars($fullname) . "! Redirecting to your dashboard...";
            header("refresh:2;url=customer/dashboard.php");
        } else {
            $errors[] = 'Registration failed. Please try again.';
            $conn->close();
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>LunarMovie | Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0a0c12;
            color: #edeef2;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 2rem 1rem;
        }

        /* Cosmic Background */
        .cosmic-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .moon-large {
            position: absolute;
            top: 5%;
            right: -2%;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(192,185,255,0.2) 0%, rgba(192,185,255,0.05) 40%, transparent 70%);
            border-radius: 50%;
            filter: blur(35px);
            animation: moonGlowSlow 8s ease-in-out infinite alternate;
        }
        .cloud-left {
            position: absolute;
            bottom: 10%;
            left: -5%;
            width: 300px;
            height: 180px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.08) 0%, transparent 70%);
            border-radius: 60% 40% 50% 50%;
            filter: blur(25px);
            animation: cloudFloat 20s ease-in-out infinite;
        }
        .cloud-right {
            position: absolute;
            top: 20%;
            left: 60%;
            width: 400px;
            height: 200px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.06) 0%, transparent 70%);
            border-radius: 50% 50% 40% 60%;
            filter: blur(30px);
            animation: cloudFloat 25s ease-in-out infinite reverse;
        }
        .stars {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(2px 2px at 20px 30px, #fff, rgba(0,0,0,0)),
                              radial-gradient(1px 1px at 80px 150px, #fff, rgba(0,0,0,0));
            background-size: 200px 200px, 150px 150px;
            background-repeat: repeat;
            opacity: 0.3;
            animation: twinkle 3s ease-in-out infinite alternate;
        }
        @keyframes moonGlowSlow {
            0% { opacity: 0.4; transform: scale(0.98); }
            100% { opacity: 0.8; transform: scale(1.02); }
        }
        @keyframes cloudFloat {
            0% { transform: translateX(0px) translateY(0px); }
            50% { transform: translateX(25px) translateY(-15px); }
            100% { transform: translateX(-10px) translateY(10px); }
        }
        @keyframes twinkle {
            0% { opacity: 0.2; }
            100% { opacity: 0.5; }
        }

        /* Theme Toggle Button */
        .theme-toggle-container {
            position: fixed;
            top: 25px;
            right: 30px;
            z-index: 100;
        }
        .theme-toggle-btn {
            background: rgba(18, 21, 30, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(192, 185, 255, 0.3);
            border-radius: 60px;
            padding: 8px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            font-weight: 500;
            color: #edeef2;
        }
        .theme-toggle-btn:hover {
            border-color: #c0b9ff;
            background: rgba(192, 185, 255, 0.15);
        }
        .toggle-track {
            width: 44px;
            height: 24px;
            background: rgba(255,255,255,0.2);
            border-radius: 30px;
            position: relative;
        }
        .toggle-thumb {
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border-radius: 50%;
            position: absolute;
            top: 2px;
            left: 3px;
            transition: transform 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .toggle-thumb i {
            font-size: 12px;
            color: #0a0c12;
            position: absolute;
        }
        .toggle-thumb .dream-icon-dark {
            opacity: 0;
        }
        body.light-theme .toggle-thumb {
            transform: translateX(20px);
        }
        body.light-theme .toggle-thumb .dream-icon-light {
            opacity: 0;
        }
        body.light-theme .toggle-thumb .dream-icon-dark {
            opacity: 1;
        }
        .theme-text {
            font-size: 0.8rem;
        }

        /* Auth Container */
        .auth-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 550px;
            margin: 0 auto;
        }
        .auth-card {
            background: rgba(18, 21, 30, 0.92);
            backdrop-filter: blur(16px);
            border-radius: 48px;
            border: 1px solid rgba(192, 185, 255, 0.25);
            padding: 2.5rem 2rem;
            box-shadow: 0 30px 50px -20px rgba(0,0,0,0.5);
            transition: all 0.3s ease;
        }
        body.light-theme .auth-card {
            background: rgba(255, 255, 255, 0.96);
            border-color: rgba(124, 58, 237, 0.2);
            box-shadow: 0 30px 50px -20px rgba(0,0,0,0.1);
        }
        body.light-theme {
            background: #fef5e8;
        }

        /* Brand Header */
        .brand-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .company-logo {
            margin-bottom: 0.5rem;
        }
        .logo-image {
            width: 70px;
            height: 70px;
            object-fit: contain;
            filter: drop-shadow(0 0 15px rgba(192,185,255,0.5));
        }
        .logo-mark {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 1rem;
            font-size: 1.8rem;
            color: #c0b9ff;
        }
        .brand-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.4rem;
            font-weight: 800;
            background: linear-gradient(135deg, #e8e2ff, #c0b9ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
        }
        body.light-theme .brand-header h1 {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .tagline {
            font-size: 0.8rem;
            color: #9ca3af;
            letter-spacing: 2px;
            font-family: 'Inter', sans-serif;
            margin-top: 4px;
        }
        body.light-theme .tagline {
            color: #6b5a48;
        }

        /* Form Header */
        .form-header {
            text-align: center;
            margin-bottom: 1.8rem;
        }
        .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #edeef2;
            text-transform: lowercase;
            letter-spacing: 1px;
        }
        body.light-theme .form-header h2 {
            color: #2c241a;
        }
        .decor-line {
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, #c0b9ff, transparent);
            margin: 12px auto 0;
        }
        body.light-theme .decor-line {
            background: linear-gradient(90deg, #7c3aed, transparent);
        }

        /* Messages */
        .error-message, .success-message {
            padding: 12px 18px;
            border-radius: 30px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            text-align: center;
            font-weight: 500;
        }
        .error-message {
            background: rgba(255, 85, 85, 0.15);
            border: 1px solid rgba(255, 85, 85, 0.4);
            color: #ff6b6b;
        }
        .success-message {
            background: rgba(100, 255, 150, 0.12);
            border: 1px solid rgba(100, 255, 150, 0.4);
            color: #a0ffb0;
        }
        body.light-theme .error-message {
            background: rgba(255, 85, 85, 0.1);
            color: #d14545;
        }
        body.light-theme .success-message {
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
        }

        /* Form Inputs */
        .input-group {
            margin-bottom: 1.5rem;
        }
        .input-group label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
            color: #9ca3af;
            margin-bottom: 8px;
        }
        body.light-theme .input-group label {
            color: #6b5a48;
        }
        .input-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon i:first-child {
            position: absolute;
            left: 16px;
            color: #c0b9ff;
            font-size: 1rem;
            z-index: 1;
        }
        .input-icon input, .input-icon select {
            width: 100%;
            padding: 14px 16px 14px 44px;
            background: rgba(26, 31, 42, 0.8);
            border: 1px solid rgba(192, 185, 255, 0.25);
            border-radius: 40px;
            font-size: 0.95rem;
            color: #edeef2;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        body.light-theme .input-icon input, 
        body.light-theme .input-icon select {
            background: rgba(255, 245, 235, 0.9);
            border-color: rgba(124, 58, 237, 0.25);
            color: #2c241a;
        }
        .input-icon select {
            appearance: none;
            cursor: pointer;
        }
        .input-icon select option {
            background: #1a1f2a;
            color: #edeef2;
        }
        body.light-theme .input-icon select option {
            background: #fff9f0;
            color: #2c241a;
        }
        .input-icon input:focus, .input-icon select:focus {
            outline: none;
            border-color: #c0b9ff;
            box-shadow: 0 0 0 3px rgba(192, 185, 255, 0.2);
        }
        body.light-theme .input-icon input:focus, 
        body.light-theme .input-icon select:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }
        .toggle-password {
            position: absolute;
            right: 16px;
            cursor: pointer;
            color: #9ca3af;
            font-size: 1rem;
            z-index: 2;
        }
        .toggle-password:hover {
            color: #c0b9ff;
        }

        /* Birthday Row */
        .birthday-row {
            display: flex;
            gap: 1rem;
        }
        .birthday-row .input-group {
            flex: 1;
            margin-bottom: 1.5rem;
        }
        .birthday-row .input-icon select {
            padding-right: 30px;
        }

        /* Gender Options */
        .gender-options {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        .gender-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .gender-option input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #c0b9ff;
        }
        .gender-option span {
            font-size: 0.9rem;
            color: #edeef2;
        }
        body.light-theme .gender-option span {
            color: #2c241a;
        }

        /* Terms */
        .terms-group {
            margin-top: 1.5rem;
        }
        .checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            color: #9ca3af;
            font-size: 0.8rem;
        }
        body.light-theme .checkbox-label {
            color: #6b5a48;
        }
        .checkbox-label input {
            width: 18px;
            height: 18px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: #c0b9ff;
        }
        .checkbox-label a {
            color: #c0b9ff;
            text-decoration: none;
        }
        .checkbox-label a:hover {
            text-decoration: underline;
        }
        body.light-theme .checkbox-label a {
            color: #7c3aed;
        }

        /* Auth Button */
        .auth-btn {
            width: 100%;
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            padding: 14px;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1rem;
            color: #0a0c12;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            margin-top: 1.5rem;
        }
        .auth-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -8px rgba(192, 185, 255, 0.4);
        }
        body.light-theme .auth-btn {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            color: white;
        }

        /* Footer */
        .auth-footer {
            text-align: center;
            margin-top: 1.8rem;
            padding-top: 1.2rem;
            border-top: 1px solid rgba(192, 185, 255, 0.15);
            font-size: 0.85rem;
            color: #9ca3af;
        }
        body.light-theme .auth-footer {
            border-top-color: rgba(124, 58, 237, 0.15);
            color: #6b5a48;
        }
        .auth-footer a {
            color: #c0b9ff;
            text-decoration: none;
            font-weight: 600;
            margin-left: 4px;
        }
        .auth-footer a:hover {
            text-decoration: underline;
        }
        body.light-theme .auth-footer a {
            color: #7c3aed;
        }

        .floral-border {
            margin-top: 1.8rem;
            text-align: center;
            font-size: 1rem;
            color: #c0b9ff;
            letter-spacing: 6px;
        }

        /* Toast */
        .toast-notification {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: rgba(18, 21, 30, 0.95);
            backdrop-filter: blur(12px);
            padding: 12px 28px;
            border-radius: 60px;
            border-left: 4px solid #c0b9ff;
            color: #edeef2;
            font-size: 0.85rem;
            font-weight: 500;
            z-index: 1000;
            transition: transform 0.3s ease;
            pointer-events: none;
            white-space: nowrap;
        }
        .toast-notification.show {
            transform: translateX(-50%) translateY(0);
        }
        body.light-theme .toast-notification {
            background: rgba(255, 255, 255, 0.95);
            color: #2c241a;
            border-left-color: #7c3aed;
        }

        @media (max-width: 550px) {
            .auth-card {
                padding: 1.8rem 1.5rem;
            }
            .brand-header h1 {
                font-size: 1.8rem;
            }
            .theme-toggle-container {
                top: 15px;
                right: 15px;
            }
            .theme-text {
                display: none;
            }
            .toast-notification {
                white-space: nowrap;
                font-size: 0.75rem;
                padding: 10px 20px;
            }
            .birthday-row {
                flex-direction: column;
                gap: 0;
            }
            .gender-options {
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="cosmic-bg">
        <div class="moon-large"></div>
        <div class="cloud-left"></div>
        <div class="cloud-right"></div>
        <div class="stars"></div>
    </div>

    <div class="theme-toggle-container">
        <button class="theme-toggle-btn" id="themeToggle">
            <div class="toggle-track">
                <div class="toggle-thumb">
                    <i class="fas fa-sun dream-icon-light"></i>
                    <i class="fas fa-moon dream-icon-dark"></i>
                </div>
            </div>
            <span class="theme-text">Moonlight</span>
        </button>
    </div>
    
    <div class="auth-container">
        <div class="auth-card">
            <div class="brand-header">
                <div class="company-logo">
                    <img src="assets/images/logo2.png" alt="LunarMovie" class="logo-image" onerror="this.src='https://placehold.co/70x70/c0b9ff/0a0c12?text=🌙'">
                </div>
                <div class="logo-mark">
                    <i class="fas fa-moon"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-film"></i>
                </div>
                <h1>LunarMovie</h1>
                <p class="tagline">cinema under moonlight</p>
            </div>
            
            <div class="auth-form-wrapper">
                <div class="form-header">
                    <h2>begin your journey</h2>
                    <div class="decor-line"></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form id="registerForm" method="POST">
                    <!-- Full Name -->
                    <div class="input-group">
                        <label for="regFullname">full name</label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" id="regFullname" name="fullname" placeholder="Luna Belle" value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <!-- Username -->
                    <div class="input-group">
                        <label for="regUsername">username</label>
                        <div class="input-icon">
                            <i class="fas fa-at"></i>
                            <input type="text" id="regUsername" name="username" placeholder="lunabelle" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <!-- Email -->
                    <div class="input-group">
                        <label for="regEmail">email address</label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="regEmail" name="email" placeholder="luna@lunarmovie.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <!-- Birthday with Month, Day, Year dropdowns -->
                    <div class="birthday-row">
                        <div class="input-group">
                            <label>birth month</label>
                            <div class="input-icon">
                                <i class="fas fa-calendar-alt"></i>
                                <select name="birth_month" required>
                                    <option value="">Month</option>
                                    <?php foreach ($months as $num => $name): ?>
                                        <option value="<?php echo $num; ?>" <?php echo (isset($_POST['birth_month']) && $_POST['birth_month'] == $num) ? 'selected' : ''; ?>><?php echo $name; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="input-group">
                            <label>birth day</label>
                            <div class="input-icon">
                                <i class="fas fa-calendar-day"></i>
                                <select name="birth_day" required>
                                    <option value="">Day</option>
                                    <?php foreach ($days as $day): ?>
                                        <option value="<?php echo $day; ?>" <?php echo (isset($_POST['birth_day']) && $_POST['birth_day'] == $day) ? 'selected' : ''; ?>><?php echo $day; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="input-group">
                            <label>birth year</label>
                            <div class="input-icon">
                                <i class="fas fa-calendar-week"></i>
                                <select name="birth_year" required>
                                    <option value="">Year</option>
                                    <?php foreach ($years as $year): ?>
                                        <option value="<?php echo $year; ?>" <?php echo (isset($_POST['birth_year']) && $_POST['birth_year'] == $year) ? 'selected' : ''; ?>><?php echo $year; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Gender -->
                    <div class="input-group">
                        <label>gender</label>
                        <div class="gender-options">
                            <label class="gender-option">
                                <input type="radio" name="gender" value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'checked' : ''; ?>>
                                <span>Male</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'checked' : ''; ?>>
                                <span>Female</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'checked' : ''; ?>>
                                <span>Other</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="prefer_not_to_say" <?php echo (!isset($_POST['gender']) || $_POST['gender'] == 'prefer_not_to_say') ? 'checked' : ''; ?>>
                                <span>Prefer not to say</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div class="input-group">
                        <label for="regPassword">password</label>
                        <div class="input-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="regPassword" name="password" placeholder="create your dream key" required>
                            <i class="fas fa-eye-slash toggle-password" data-target="regPassword"></i>
                        </div>
                    </div>
                    
                    <!-- Confirm Password -->
                    <div class="input-group">
                        <label for="regConfirmPassword">confirm password</label>
                        <div class="input-icon">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" id="regConfirmPassword" name="confirm_password" placeholder="confirm your dream key" required>
                            <i class="fas fa-eye-slash toggle-password" data-target="regConfirmPassword"></i>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="terms-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="acceptTerms" name="accept_terms" required> 
                            <span>I agree to the <a href="#" id="termsModalTrigger">terms & conditions</a> and wish to receive moonlight treasures</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="auth-btn">
                        <span>create account</span>
                        <i class="fas fa-star"></i>
                    </button>
                </form>
                
                <div class="auth-footer">
                    <p>already have an account? <a href="login.php">sign in →</a></p>
                </div>
            </div>
            <div class="floral-border">
                <i class="fas fa-star"></i> <i class="fas fa-moon"></i> <i class="fas fa-star"></i>
            </div>
        </div>
    </div>
    
    <div id="toastMessage" class="toast-notification"></div>
    
    <script>
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeText = document.querySelector('.theme-text');
        
        function setTheme(isLight) {
            if (isLight) {
                document.body.classList.add('light-theme');
                themeText.textContent = 'Lunar Light';
            } else {
                document.body.classList.remove('light-theme');
                themeText.textContent = 'Moonlight';
            }
            localStorage.setItem('lunar_theme', isLight ? 'light' : 'dark');
        }
        
        const savedTheme = localStorage.getItem('lunar_theme');
        if (savedTheme === 'light') {
            setTheme(true);
        } else if (savedTheme === 'dark') {
            setTheme(false);
        }
        
        themeToggle.addEventListener('click', () => {
            const isLight = document.body.classList.contains('light-theme');
            setTheme(!isLight);
        });
        
        // Password Toggle
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                if (input.type === 'password') {
                    input.type = 'text';
                    this.classList.remove('fa-eye-slash');
                    this.classList.add('fa-eye');
                } else {
                    input.type = 'password';
                    this.classList.remove('fa-eye');
                    this.classList.add('fa-eye-slash');
                }
            });
        });
        
        // Toast notification function
        function showToast(message, isError = false) {
            const toast = document.getElementById('toastMessage');
            toast.textContent = message;
            toast.style.borderLeftColor = isError ? '#ff6b6b' : '#c0b9ff';
            if (document.body.classList.contains('light-theme')) {
                toast.style.borderLeftColor = isError ? '#d14545' : '#7c3aed';
            }
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
        
        // Terms modal trigger
        document.getElementById('termsModalTrigger').addEventListener('click', (e) => {
            e.preventDefault();
            showToast('✨ By creating an account, you agree to our Terms of Service and Privacy Policy. Enjoy free streaming!', false);
        });
        
        // Form validation before submit
        document.getElementById('registerForm').addEventListener('submit', (e) => {
            const password = document.getElementById('regPassword').value;
            const confirm = document.getElementById('regConfirmPassword').value;
            const terms = document.getElementById('acceptTerms').checked;
            
            if (password !== confirm) {
                e.preventDefault();
                showToast('Passwords do not match', true);
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                showToast('Password must be at least 6 characters', true);
                return;
            }
            
            if (!terms) {
                e.preventDefault();
                showToast('Please agree to the terms and conditions', true);
                return;
            }
        });
        
        // Show any existing PHP messages as toasts
        <?php if ($error): ?>
        showToast('<?php echo addslashes($error); ?>', true);
        <?php elseif ($success): ?>
        showToast('<?php echo addslashes($success); ?>', false);
        <?php endif; ?>
    </script>
</body>
</html>