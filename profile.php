<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get database connection
$conn = getConnection();

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle profile update
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $gender = $_POST['gender'] ?? 'prefer_not_to_say';
    
    // Validate
    if (empty($fullname) || empty($email)) {
        $error = 'Full name and email are required';
    } else {
        // Check if email is taken by another user
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkStmt->bind_param("si", $email, $user_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $error = 'Email is already used by another account';
        } else {
            // Update user info
            $updateStmt = $conn->prepare("UPDATE users SET fullname = ?, email = ?, birthdate = ?, gender = ? WHERE id = ?");
            $updateStmt->bind_param("ssssi", $fullname, $email, $birthdate, $gender, $user_id);
            
            if ($updateStmt->execute()) {
                // Handle profile image upload
                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = 'uploads/profiles/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $extension;
                    $uploadPath = $uploadDir . $filename;
                    
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadPath)) {
                        // Delete old profile image if exists
                        if ($user['profile_image'] && file_exists($user['profile_image'])) {
                            unlink($user['profile_image']);
                        }
                        
                        $imgStmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                        $imgStmt->bind_param("si", $uploadPath, $user_id);
                        $imgStmt->execute();
                        $user['profile_image'] = $uploadPath;
                    }
                }
                
                // Refresh user data
                $refreshStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $refreshStmt->bind_param("i", $user_id);
                $refreshStmt->execute();
                $refreshResult = $refreshStmt->get_result();
                $user = $refreshResult->fetch_assoc();
                
                $message = 'Profile updated successfully!';
            } else {
                $error = 'Failed to update profile';
            }
        }
    }
}

// Get watchlist count
$watchlistStmt = $conn->prepare("SELECT COUNT(*) FROM watchlist WHERE user_id = ?");
$watchlistStmt->bind_param("i", $user_id);
$watchlistStmt->execute();
$watchlistResult = $watchlistStmt->get_result();
$watchlistCount = $watchlistResult->fetch_row()[0];

// Get activity stats - watch count from watch_history
$watchedStmt = $conn->prepare("SELECT COUNT(*) FROM watch_history WHERE user_id = ?");
$watchedStmt->bind_param("i", $user_id);
$watchedStmt->execute();
$watchedResult = $watchedStmt->get_result();
$watchedCount = $watchedResult->fetch_row()[0];

// Get download count
$downloadStmt = $conn->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?");
$downloadStmt->bind_param("i", $user_id);
$downloadStmt->execute();
$downloadResult = $downloadStmt->get_result();
$downloadCount = $downloadResult->fetch_row()[0];

// Get total watches across all movies for footer
$totalWatchesStmt = $conn->prepare("SELECT SUM(total_watches) as total_watches FROM movies");
$totalWatchesStmt->execute();
$totalWatchesResult = $totalWatchesStmt->get_result();
$totalWatches = $totalWatchesResult->fetch_assoc()['total_watches'] ?? 0;

$conn->close();

// Helper for format numbers
function formatNumber($num) {
    if($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if($num >= 1000) return round($num / 1000, 1) . 'K';
    return (string)$num;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>My Profile - LunarMovie</title>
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
            transition: background 0.3s ease, color 0.2s ease;
            overflow-x: hidden;
        }

        :root {
            --bg-dark: #0a0c12;
            --surface: #12151e;
            --surface-elevated: #1a1f2a;
            --primary-glow: #c0b9ff;
            --moon-accent: #e2ddf5;
            --moon-gold: #f3e5ab;
            --moon-silver: #b9b3e6;
            --text-light: #f0f2fa;
            --text-muted: #9ca3af;
            --border-dim: #2a2e3a;
            --card-bg: rgba(18, 21, 30, 0.95);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        body.light-theme {
            --bg-dark: #fef5e8;
            --surface: #ffffff;
            --surface-elevated: #fff9f0;
            --primary-glow: #7c3aed;
            --moon-gold: #b87c4f;
            --moon-silver: #8b5e3c;
            --text-light: #2c241a;
            --text-muted: #6b5a48;
            --border-dim: #e8ddd0;
            --card-bg: rgba(255, 255, 255, 0.96);
        }
        body {
            background: var(--bg-dark);
            color: var(--text-light);
        }

        /* Cosmic background */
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
        body.light-theme .stars { opacity: 0.15; }
        body.light-theme .moon-large { background: radial-gradient(circle, rgba(124,58,237,0.12) 0%, rgba(124,58,237,0.03) 50%, transparent 70%); }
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

        .container {
            max-width: 1500px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(10, 12, 18, 0.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(192,185,255,0.25);
            padding: 0.8rem 0;
        }
        body.light-theme .header {
            background: rgba(254, 245, 232, 0.94);
            border-bottom-color: rgba(124, 58, 237, 0.2);
        }
        .nav-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.2rem;
        }
        .logo-area {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .logo-img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(192,185,255,0.6));
            transition: all 0.3s;
        }
        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 800;
            background: linear-gradient(135deg, #e8e2ff, #c0b9ff, #d9c8ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .action-buttons {
            display: flex;
            gap: 0.8rem;
            align-items: center;
        }
        .theme-toggle, .watchlist-btn, .dashboard-btn, .logout-btn {
            background: transparent;
            border: 1px solid rgba(192,185,255,0.4);
            padding: 0.55rem 1.2rem;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.25s;
            color: var(--text-light);
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .watchlist-btn {
            position: relative;
        }
        .watchlist-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff5e7e;
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 20px;
            font-weight: bold;
        }
        .logout-btn {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            color: #0a0c12;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        body.light-theme .logout-btn {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            color: white;
        }
        .theme-toggle {
            cursor: pointer;
        }

        /* Profile Page Specific Styles */
        .profile-header {
            margin: 2rem 0 2rem;
        }
        .profile-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--text-light), var(--moon-silver));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .profile-header h1 i {
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
            color: var(--primary-glow);
        }

        .profile-container {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 2rem;
            margin: 1.5rem 0 3rem;
        }
        
        .profile-sidebar {
            background: var(--card-bg);
            border-radius: 32px;
            padding: 2rem;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(192,185,255,0.2);
            height: fit-content;
            transition: all 0.3s;
        }
        
        .profile-avatar {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1.2rem;
            border: 4px solid var(--primary-glow);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        
        .profile-avatar-placeholder {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-glow), #a89eff);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.2rem;
            border: 4px solid var(--primary-glow);
        }
        
        .profile-avatar-placeholder i {
            font-size: 4.5rem;
            color: #0a0c12;
        }
        
        .profile-name {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-family: 'Playfair Display', serif;
        }
        
        .profile-username {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        
        .profile-stats {
            display: flex;
            justify-content: space-around;
            margin: 1.5rem 0;
            padding: 1rem 0;
            border-top: 1px solid rgba(192,185,255,0.2);
            border-bottom: 1px solid rgba(192,185,255,0.2);
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-glow);
            font-family: 'Playfair Display', serif;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }
        
        .member-since {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .profile-main {
            background: var(--card-bg);
            border-radius: 32px;
            padding: 2rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(192,185,255,0.2);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.6rem;
            font-weight: 600;
            color: var(--primary-glow);
            font-size: 0.9rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 20px;
            border: 1px solid rgba(192,185,255,0.3);
            background: var(--surface);
            color: var(--text-light);
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-glow);
            box-shadow: 0 0 0 3px rgba(192,185,255,0.1);
        }
        
        .form-group input:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: var(--surface-elevated);
        }
        
        .form-group small {
            display: block;
            margin-top: 0.4rem;
            color: var(--text-muted);
            font-size: 0.7rem;
        }
        
        .btn {
            padding: 0.75rem 1.8rem;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            color: #0a0c12;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(192,185,255,0.4);
        }
        
        .btn-secondary {
            background: transparent;
            border: 1px solid rgba(192,185,255,0.4);
            color: var(--text-light);
        }
        
        .btn-secondary:hover {
            background: rgba(192,185,255,0.1);
            transform: translateY(-2px);
        }
        
        .image-upload {
            position: relative;
            display: inline-block;
        }
        
        .image-upload input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 20px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid var(--success);
            color: var(--success);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        
        /* Donation Section */
        .donation-section {
            margin: 3rem 0;
            background: linear-gradient(135deg, rgba(192,185,255,0.1), rgba(192,185,255,0.05));
            border-radius: 32px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(192,185,255,0.3);
        }
        .donation-buttons {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            flex-wrap: wrap;
            margin: 1.5rem 0;
        }
        .donate-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: transform 0.3s;
        }
        .donate-btn:hover {
            transform: translateY(-3px);
        }
        .paypal-btn {
            background: #0070ba;
            color: white;
        }
        .gcash-btn {
            background: #0077b6;
            color: white;
        }
        
        /* Footer */
        .footer {
            margin-top: 5rem;
            padding: 3rem 0 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1rem;
        }
        .footer-logo img {
            width: 45px;
            height: 45px;
            object-fit: contain;
        }
        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--primary-glow);
        }
        .footer-section p {
            color: var(--text-muted);
            line-height: 1.6;
            font-size: 0.9rem;
        }
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        .social-links a {
            color: var(--text-muted);
            font-size: 1.5rem;
            transition: color 0.3s;
        }
        .social-links a:hover {
            color: var(--primary-glow);
        }
        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(192,185,255,0.1);
            color: var(--text-muted);
            font-size: 0.8rem;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.92);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal-card {
            background: var(--surface);
            max-width: 500px;
            width: 90%;
            padding: 2rem;
            border-radius: 40px;
            border: 1px solid var(--primary-glow);
        }
        .modal-card input, .modal-card textarea {
            width: 100%;
            margin: 12px 0;
            padding: 12px;
            border-radius: 30px;
            background: var(--surface-elevated);
            border: 1px solid var(--border-dim);
            color: var(--text-light);
        }
        .star-rating {
            display: flex;
            gap: 8px;
            margin: 12px 0;
            justify-content: center;
        }
        .star-rating i {
            font-size: 2rem;
            cursor: pointer;
            color: #d1d5db;
            transition: color 0.2s;
        }
        
        @media (max-width: 900px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            .container {
                padding: 0 1rem;
            }
            .profile-header h1 {
                font-size: 1.8rem;
            }
        }
        @media (max-width: 480px) {
            .button-group {
                flex-direction: column;
            }
            .btn {
                justify-content: center;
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

<div class="header">
    <div class="container nav-flex">
        <a href="index.php" class="logo-area" style="text-decoration: none;">
            <img src="assets/images/logo2.png" alt="LunarMovie" class="logo-img" onerror="this.src='https://placehold.co/52x52/c0b9ff/0a0c12?text=🌙'">
            <span class="logo-text">LunarMovie</span>
        </a>
        <div class="action-buttons">
            <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i> Moonlight</button>
            <a href="watchlist.php" class="watchlist-btn">
                <i class="fas fa-heart"></i> Watchlist
                <?php if($watchlistCount > 0): ?>
                    <span class="watchlist-badge"><?php echo $watchlistCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="index.php" class="watchlist-btn" style="background: transparent;">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<main class="container">
    <div class="profile-header">
        <h1>
           My Profile
        </h1>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <div class="profile-container">
        <div class="profile-sidebar">
            <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile" class="profile-avatar" id="profileAvatar">
            <?php else: ?>
                <div class="profile-avatar-placeholder" id="profileAvatarPlaceholder">
                    <i class="fas fa-user-astronaut"></i>
                </div>
            <?php endif; ?>
            
            <div class="profile-name"><?php echo htmlspecialchars($user['fullname']); ?></div>
            <div class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $watchlistCount; ?></div>
                    <div class="stat-label">Watchlist</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $watchedCount; ?></div>
                    <div class="stat-label">Watched</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $downloadCount; ?></div>
                    <div class="stat-label">Downloads</div>
                </div>
            </div>
            
            <div class="member-since">
                <i class="fas fa-calendar-alt"></i> Member since <?php echo date('F Y', strtotime($user['created_at'])); ?>
            </div>
        </div>
        
        <div class="profile-main">
            <form method="POST" enctype="multipart/form-data" id="profileForm">
                <div class="form-group">
                    <label><i class="fas fa-camera"></i> Profile Image</label>
                    <div class="image-upload">
                        <input type="file" name="profile_image" accept="image/*" id="profileImageInput">
                        <button type="button" class="btn btn-secondary" onclick="document.getElementById('profileImageInput').click()">
                            <i class="fas fa-upload"></i> Change Photo
                        </button>
                    </div>
                    <small>Recommended: Square image, at least 200x200px</small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Full Name</label>
                    <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-at"></i> Username</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    <small>Username cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-birthday-cake"></i> Birth Date</label>
                    <input type="date" name="birthdate" value="<?php echo htmlspecialchars($user['birthdate']); ?>">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-venus-mars"></i> Gender</label>
                    <select name="gender">
                        <option value="prefer_not_to_say" <?php echo $user['gender'] == 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        <option value="male" <?php echo $user['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo $user['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo $user['gender'] == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <div class="button-group">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                    <a href="change_password.php" class="btn btn-secondary"><i class="fas fa-key"></i> Change Password</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Donation Section (matching reference) -->
    <div class="donation-section">
        <i class="fas fa-heart" style="font-size: 3rem; color: var(--primary-glow);"></i>
        <h3 style="font-family: 'Playfair Display', serif; margin: 1rem 0;">Support LunarMovie</h3>
        <p>Help us keep the service free for everyone. Your donations help us maintain servers and bring you more content!</p>
        <div class="donation-buttons">
            <a href="#" class="donate-btn paypal-btn" id="paypalDonate">
                <i class="fab fa-paypal"></i> Donate via PayPal
            </a>
            <a href="#" class="donate-btn gcash-btn" id="gcashDonate">
                <i class="fas fa-mobile-alt"></i> Donate via GCash
            </a>
        </div>
        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 1rem;">Every donation helps us grow and provide more free movies!</p>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <img src="assets/images/logo2.png" alt="LunarMovie" onerror="this.src='https://placehold.co/45x45/c0b9ff/0a0c12?text=🌙'">
                    <span style="font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 800;">LunarMovie</span>
                </div>
                <p>Your ultimate destination for free movie streaming. Watch the latest movies and series without any subscription fees. Experience cinema like never before with our high-quality streaming service.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <p><a href="index.php" style="color: var(--text-muted); text-decoration: none;">All Movies</a></p>
                <p><a href="watchlist.php" style="color: var(--text-muted); text-decoration: none;">My Watchlist</a></p>
                <p><a href="#" id="footerRequestBtn" style="color: var(--text-muted); text-decoration: none;">Request Movie</a></p>
                <p><a href="#" id="footerFeedbackBtn" style="color: var(--text-muted); text-decoration: none;">Leave Feedback</a></p>
            </div>
            <div class="footer-section">
                <h3>Connect With Us</h3>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-discord"></i></a>
                </div>
                <p style="margin-top: 1rem;">Email: support@lunarmovie.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 LunarMovie — Free cinema for everyone. No subscriptions, no hidden fees.</p>
            <p style="margin-top: 0.5rem;">❤️ <?php echo formatNumber($totalWatches); ?> total watches and counting! Add movies to your watchlist and enjoy unlimited free streaming</p>
        </div>
    </div>
</footer>

<!-- Request Modal -->
<div id="requestModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-moon"></i> Request a Movie / Drama</h3>
        <input type="text" id="dramaTitle" placeholder="Movie/Series title *">
        <textarea rows="3" id="dramaDesc" placeholder="Why should we add this? (optional)"></textarea>
        <button id="submitRequestBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Send Free Request 🌙</button>
        <button id="closeModalBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-star"></i> Share Your Feedback</h3>
        <div class="star-rating" id="starRating">
            <i class="far fa-star" data-rating="1"></i>
            <i class="far fa-star" data-rating="2"></i>
            <i class="far fa-star" data-rating="3"></i>
            <i class="far fa-star" data-rating="4"></i>
            <i class="far fa-star" data-rating="5"></i>
        </div>
        <input type="text" id="feedbackSubject" placeholder="Subject *">
        <textarea rows="4" id="feedbackMessage" placeholder="Your feedback helps us improve! *"></textarea>
        <button id="submitFeedbackBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Submit Feedback 🌙</button>
        <button id="closeFeedbackBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<!-- Donation Modal -->
<div id="donationModal" class="modal">
    <div class="modal-card">
        <h3 style="font-family:Playfair Display"><i class="fas fa-heart"></i> Support LunarMovie</h3>
        <div style="text-align: center; margin: 1rem 0;">
            <img src="assets/images/gcash_qr.png" alt="GCash QR Code" id="gcashQr" style="max-width: 200px; border-radius: 20px; display: none;" onerror="this.style.display='none'">
            <p id="donationInfo" style="margin-top: 1rem;"></p>
        </div>
        <input type="text" id="donorName" placeholder="Your Name (optional)">
        <input type="number" id="donationAmount" placeholder="Amount (PHP)" step="0.01">
        <textarea rows="3" id="donationMessage" placeholder="Message (optional)"></textarea>
        <button id="processDonationBtn" style="background:linear-gradient(135deg,#c0b9ff,#a89eff); border:none; padding:12px; border-radius:40px; width:100%; font-weight:bold; cursor: pointer;">Proceed to Payment</button>
        <button id="closeDonationBtn" style="margin-top: 12px; background:transparent; border:1px solid var(--border-dim); width:100%; padding:10px; border-radius:40px; color:white; cursor: pointer;">Close</button>
    </div>
</div>

<script>
    // Current user data
    const currentUser = <?php echo json_encode(['id' => $user_id, 'username' => $user['username']]); ?>;
    
    // Theme Toggle
    const themeToggle = document.getElementById('themeToggle');
    if(themeToggle) {
        themeToggle.addEventListener('click', () => { 
            document.body.classList.toggle('light-theme'); 
            const icon = themeToggle.querySelector('i'); 
            if(document.body.classList.contains('light-theme')) { 
                icon.className = 'fas fa-sun'; 
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light'; 
            } else { 
                icon.className = 'fas fa-moon'; 
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight'; 
            } 
        });
    }
    
    // Preview image before upload
    const profileImageInput = document.getElementById('profileImageInput');
    if(profileImageInput) {
        profileImageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const avatar = document.getElementById('profileAvatar');
                    const placeholder = document.getElementById('profileAvatarPlaceholder');
                    if (avatar) {
                        avatar.src = event.target.result;
                    } else if (placeholder) {
                        const img = document.createElement('img');
                        img.src = event.target.result;
                        img.className = 'profile-avatar';
                        img.id = 'profileAvatar';
                        img.alt = 'Profile';
                        placeholder.parentNode.replaceChild(img, placeholder);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.innerHTML = message;
        toast.style.cssText = 'position:fixed; bottom:30px; left:50%; transform:translateX(-50%); background:var(--surface-elevated); backdrop-filter:blur(12px); padding:12px 28px; border-radius:60px; z-index:1000; border-left:5px solid var(--primary-glow); font-weight:500; box-shadow:0 10px 25px rgba(0,0,0,0.3); color:var(--text-light); animation:slideUp 0.3s ease;';
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
    
    // Request Modal Logic
    const requestModal = document.getElementById('requestModal');
    const openRequestBtns = [document.getElementById('footerRequestBtn')];
    openRequestBtns.forEach(btn => {
        if(btn) btn.onclick = (e) => { e.preventDefault(); if(requestModal) requestModal.style.display = 'flex'; };
    });
    const closeModalBtn = document.getElementById('closeModalBtn');
    if(closeModalBtn) closeModalBtn.onclick = () => { if(requestModal) requestModal.style.display = 'none'; };
    const submitRequestBtn = document.getElementById('submitRequestBtn');
    if(submitRequestBtn) {
        submitRequestBtn.onclick = async () => { 
            const title = document.getElementById('dramaTitle')?.value.trim(); 
            if(!title) { alert("Enter a movie title."); return; } 
            try {
                const response = await fetch('api/submit_request.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ title: title, description: document.getElementById('dramaDesc')?.value || '' })
                });
                const data = await response.json();
                if (data.success) {
                    showToast(`🌙 Request received: "${title}"`);
                    if(requestModal) requestModal.style.display = 'none';
                    if(document.getElementById('dramaTitle')) document.getElementById('dramaTitle').value = '';
                    if(document.getElementById('dramaDesc')) document.getElementById('dramaDesc').value = '';
                } else {
                    alert("Error submitting request");
                }
            } catch(e) {
                alert("Error submitting request");
            }
        };
    }
    
    // Feedback Modal Logic
    const feedbackModal = document.getElementById('feedbackModal');
    const openFeedbackBtns = [document.getElementById('footerFeedbackBtn')];
    openFeedbackBtns.forEach(btn => {
        if(btn) btn.onclick = (e) => { e.preventDefault(); if(feedbackModal) feedbackModal.style.display = 'flex'; };
    });
    const closeFeedbackBtn = document.getElementById('closeFeedbackBtn');
    if(closeFeedbackBtn) closeFeedbackBtn.onclick = () => { if(feedbackModal) feedbackModal.style.display = 'none'; };
    
    let selectedRating = 0;
    const stars = document.querySelectorAll('#starRating i');
    stars.forEach(star => {
        star.addEventListener('click', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            selectedRating = rating;
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
        star.addEventListener('mouseenter', () => {
            const rating = parseInt(star.getAttribute('data-rating'));
            stars.forEach((s, index) => {
                if(index < rating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
        star.addEventListener('mouseleave', () => {
            stars.forEach((s, index) => {
                if(index < selectedRating) {
                    s.className = 'fas fa-star';
                    s.style.color = '#ffc107';
                } else {
                    s.className = 'far fa-star';
                    s.style.color = '#d1d5db';
                }
            });
        });
    });
    
    const submitFeedbackBtn = document.getElementById('submitFeedbackBtn');
    if(submitFeedbackBtn) {
        submitFeedbackBtn.onclick = async () => {
            const subject = document.getElementById('feedbackSubject')?.value.trim();
            const message = document.getElementById('feedbackMessage')?.value.trim();
            if(!subject || !message) { alert("Please fill in all fields."); return; }
            if(selectedRating === 0) { alert("Please select a rating."); return; }
            try {
                const response = await fetch('api/submit_feedback.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ rating: selectedRating, subject: subject, message: message })
                });
                const data = await response.json();
                if (data.success) {
                    showToast("Thank you for your feedback! 🌙");
                    if(feedbackModal) feedbackModal.style.display = 'none';
                    if(document.getElementById('feedbackSubject')) document.getElementById('feedbackSubject').value = '';
                    if(document.getElementById('feedbackMessage')) document.getElementById('feedbackMessage').value = '';
                    selectedRating = 0;
                    stars.forEach(s => { s.className = 'far fa-star'; s.style.color = '#d1d5db'; });
                } else {
                    alert("Error submitting feedback");
                }
            } catch(e) { alert("Error submitting feedback"); }
        };
    }
    
    // Donation Modal Logic
    const donationModal = document.getElementById('donationModal');
    let currentDonationMethod = '';
    const paypalBtn = document.getElementById('paypalDonate');
    const gcashBtn = document.getElementById('gcashDonate');
    if(paypalBtn) {
        paypalBtn.onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'paypal';
            const infoDiv = document.getElementById('donationInfo');
            if(infoDiv) infoDiv.innerHTML = '<strong>PayPal Donation</strong><br>Send to: support@lunarmovie.com';
            const qrImg = document.getElementById('gcashQr');
            if(qrImg) qrImg.style.display = 'none';
            if(donationModal) donationModal.style.display = 'flex';
        };
    }
    if(gcashBtn) {
        gcashBtn.onclick = (e) => {
            e.preventDefault();
            currentDonationMethod = 'gcash';
            const infoDiv = document.getElementById('donationInfo');
            if(infoDiv) infoDiv.innerHTML = '<strong>GCash Donation</strong><br>Scan QR Code or send to: 09123456789';
            const qrImg = document.getElementById('gcashQr');
            if(qrImg) { qrImg.style.display = 'block'; qrImg.src = 'assets/images/gcash_qr.png'; }
            if(donationModal) donationModal.style.display = 'flex';
        };
    }
    const closeDonationBtn = document.getElementById('closeDonationBtn');
    if(closeDonationBtn) closeDonationBtn.onclick = () => { if(donationModal) donationModal.style.display = 'none'; };
    const processDonationBtn = document.getElementById('processDonationBtn');
    if(processDonationBtn) {
        processDonationBtn.onclick = async () => {
            const name = document.getElementById('donorName')?.value.trim();
            const amount = parseFloat(document.getElementById('donationAmount')?.value);
            const message = document.getElementById('donationMessage')?.value.trim();
            if(!amount || amount <= 0) { alert("Please enter a valid donation amount."); return; }
            try {
                const response = await fetch('api/process_donation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ method: currentDonationMethod, amount: amount, donor_name: name, message: message })
                });
                const data = await response.json();
                if (data.success) {
                    showToast(`Thank you for your donation of ₱${amount}! 🌙`);
                    if(donationModal) donationModal.style.display = 'none';
                    if(document.getElementById('donorName')) document.getElementById('donorName').value = '';
                    if(document.getElementById('donationAmount')) document.getElementById('donationAmount').value = '';
                    if(document.getElementById('donationMessage')) document.getElementById('donationMessage').value = '';
                } else { alert("Error processing donation"); }
            } catch(e) { alert("Error processing donation"); }
        };
    }
    
    window.onclick = (e) => { 
        if(requestModal && e.target === requestModal) requestModal.style.display = 'none';
        if(feedbackModal && e.target === feedbackModal) feedbackModal.style.display = 'none';
        if(donationModal && e.target === donationModal) donationModal.style.display = 'none';
    };
</script>
</body>
</html>