<?php
// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has admin access
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header("Location: ../login.php");
    exit();
}

// Get user profile image from database
$user_profile_image = null;
if (isset($_SESSION['user_id'])) {
    require_once '../config/database.php';
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_profile_image = $row['profile_image'];
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>LunarMovie | Admin Dashboard</title>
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
            overflow-x: hidden;
        }

        /* Cosmic Background - Enhanced */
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
            animation: moonGlowSlow 12s ease-in-out infinite alternate;
        }
        .moon-small {
            position: absolute;
            bottom: 10%;
            left: 5%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(192,185,255,0.12) 0%, rgba(192,185,255,0.03) 50%, transparent 70%);
            border-radius: 50%;
            filter: blur(40px);
            animation: moonGlowSlow 15s ease-in-out infinite alternate-reverse;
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
                              radial-gradient(1px 1px at 80px 150px, #fff, rgba(0,0,0,0)),
                              radial-gradient(1.5px 1.5px at 200px 400px, #fff, rgba(0,0,0,0));
            background-size: 200px 200px, 150px 150px, 180px 180px;
            background-repeat: repeat;
            opacity: 0.4;
            animation: twinkle 4s ease-in-out infinite alternate;
        }
        .shooting-star {
            position: absolute;
            width: 2px;
            height: 2px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(255,255,255,0.8);
            animation: shootingStar 8s linear infinite;
            opacity: 0;
        }
        @keyframes shootingStar {
            0% {
                transform: translateX(0) translateY(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            80% {
                opacity: 1;
            }
            100% {
                transform: translateX(-300px) translateY(300px);
                opacity: 0;
            }
        }
        @keyframes moonGlowSlow {
            0% { opacity: 0.4; transform: scale(0.98); }
            100% { opacity: 0.9; transform: scale(1.03); }
        }
        @keyframes cloudFloat {
            0% { transform: translateX(0px) translateY(0px); }
            50% { transform: translateX(25px) translateY(-15px); }
            100% { transform: translateX(-10px) translateY(10px); }
        }
        @keyframes twinkle {
            0% { opacity: 0.2; }
            100% { opacity: 0.6; }
        }

        /* Dashboard Layout */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
            position: relative;
            z-index: 2;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 300px;
            padding: 1.5rem 2rem 2rem;
            position: relative;
            z-index: 2;
        }

        /* ========== ENHANCED HEADER ========== */
        .admin-header {
            background: linear-gradient(135deg, rgba(18, 21, 30, 0.85), rgba(10, 12, 18, 0.9));
            backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 1.2rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(192, 185, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: visible;
            z-index: 100;
        }
        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(192, 185, 255, 0.05), transparent);
            animation: headerShine 8s infinite;
            pointer-events: none;
        }
        @keyframes headerShine {
            0% { left: -100%; }
            50% { left: 100%; }
            100% { left: 100%; }
        }
        
        .header-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #fff, #c0b9ff, #e8e2ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
            position: relative;
            display: inline-block;
        }
        .header-title h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 40%;
            height: 2px;
            background: linear-gradient(90deg, #c0b9ff, transparent);
            border-radius: 2px;
        }
        .header-title p {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-title p i {
            color: #c0b9ff;
            font-size: 0.7rem;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            position: relative;
            z-index: 101;
        }
        
        /* Search Bar */
        .header-search {
            position: relative;
        }
        .header-search input {
            background: rgba(26, 31, 42, 0.8);
            border: 1px solid rgba(192, 185, 255, 0.25);
            border-radius: 60px;
            padding: 0.7rem 1rem 0.7rem 2.5rem;
            font-size: 0.85rem;
            color: #edeef2;
            width: 240px;
            transition: all 0.3s ease;
        }
        .header-search input:focus {
            outline: none;
            border-color: #c0b9ff;
            width: 280px;
            box-shadow: 0 0 15px rgba(192, 185, 255, 0.2);
        }
        .header-search i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #c0b9ff;
            font-size: 0.85rem;
        }
        
        /* Notification Button */
        .notification-btn {
            background: rgba(26, 31, 42, 0.8);
            border: 1px solid rgba(192, 185, 255, 0.25);
            border-radius: 50%;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            color: #c0b9ff;
            font-size: 1.1rem;
        }
        .notification-btn:hover {
            background: rgba(192, 185, 255, 0.15);
            transform: translateY(-2px);
            border-color: #c0b9ff;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 30px;
            animation: badgePulse 1.5s infinite;
        }
        
        /* User Profile Dropdown */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 6px 16px 6px 12px;
            border-radius: 60px;
            background: rgba(26, 31, 42, 0.8);
            border: 1px solid rgba(192, 185, 255, 0.25);
            transition: all 0.3s ease;
            position: relative;
            z-index: 1000;
        }
        .user-profile:hover {
            background: rgba(192, 185, 255, 0.1);
            border-color: rgba(192, 185, 255, 0.5);
            transform: translateY(-2px);
        }
        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(192, 185, 255, 0.3);
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
        }
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .user-avatar .avatar-initial {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0a0c12;
        }
        .user-avatar::after {
            content: '';
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 10px;
            height: 10px;
            background: #4caf50;
            border-radius: 50%;
            border: 2px solid #1a1f2a;
            animation: statusPulse 2s infinite;
        }
        .user-info {
            text-align: right;
        }
        .user-name {
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: -0.2px;
        }
        .user-role {
            font-size: 0.7rem;
            color: #c0b9ff;
            display: flex;
            align-items: center;
            gap: 4px;
            justify-content: flex-end;
        }
        .user-role i {
            font-size: 0.65rem;
        }
        .dropdown-icon {
            color: #9ca3af;
            font-size: 0.7rem;
            transition: transform 0.3s;
        }
        .user-profile.active .dropdown-icon {
            transform: rotate(180deg);
        }
        
        /* Dropdown Menu */
        .profile-dropdown {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            background: linear-gradient(135deg, rgba(18, 21, 30, 0.98), rgba(10, 12, 18, 0.98));
            backdrop-filter: blur(24px);
            border: 1px solid rgba(192, 185, 255, 0.25);
            border-radius: 20px;
            width: 260px;
            padding: 0.75rem;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            z-index: 9999;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(192, 185, 255, 0.1);
        }
        .user-profile.active .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .profile-dropdown::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 20px;
            width: 16px;
            height: 16px;
            background: linear-gradient(135deg, rgba(18, 21, 30, 0.98), rgba(10, 12, 18, 0.98));
            border-left: 1px solid rgba(192, 185, 255, 0.25);
            border-top: 1px solid rgba(192, 185, 255, 0.25);
            transform: rotate(45deg);
            backdrop-filter: blur(24px);
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            color: #edeef2;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.85rem;
        }
        .dropdown-item:hover {
            background: rgba(192, 185, 255, 0.12);
            transform: translateX(4px);
        }
        .dropdown-item i {
            width: 22px;
            color: #c0b9ff;
            font-size: 1rem;
        }
        .dropdown-divider {
            height: 1px;
            background: rgba(192, 185, 255, 0.15);
            margin: 0.5rem 0;
        }
        .logout-item {
            color: #ff6b6b;
        }
        .logout-item i {
            color: #ff6b6b;
        }
        
        @keyframes badgePulse {
            0%, 100% { transform: scale(0.9); opacity: 0.8; }
            50% { transform: scale(1.1); opacity: 1; }
        }
        
        @keyframes statusPulse {
            0%, 100% { transform: scale(0.8); opacity: 0.7; }
            50% { transform: scale(1.1); opacity: 1; }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            .admin-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            .header-actions {
                justify-content: space-between;
            }
            .header-search input {
                width: 100%;
            }
            .header-search input:focus {
                width: 100%;
            }
            .profile-dropdown {
                right: -10px;
                width: 240px;
            }
            .profile-dropdown::before {
                right: 25px;
            }
        }
        
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(192, 185, 255, 0.05);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #c0b9ff, #a89eff);
            border-radius: 10px;
        }
    </style>
</head>
<body>
<div class="cosmic-bg">
    <div class="moon-large"></div>
    <div class="moon-small"></div>
    <div class="cloud-left"></div>
    <div class="cloud-right"></div>
    <div class="stars"></div>
    <div class="shooting-star" style="top: 10%; left: 90%; animation-delay: 0s;"></div>
    <div class="shooting-star" style="top: 20%; left: 85%; animation-delay: 2s;"></div>
    <div class="shooting-star" style="top: 60%; left: 95%; animation-delay: 5s;"></div>
</div>

<div class="dashboard-wrapper">