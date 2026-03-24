<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$role = $_SESSION['role'];

// Get user address
$stmt = $conn->prepare("SELECT * FROM addresses WHERE user_id = ? AND address_type = 'billing' LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$address = $stmt->get_result()->fetch_assoc();

// Get user payment methods
$stmt = $conn->prepare("SELECT * FROM payment_methods WHERE user_id = ? AND is_default = 1 LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | Clair de lune</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Quicksand:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .dashboard-header {
            background: #fffaf5;
            border-radius: 32px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .dashboard-header h1 {
            font-family: "Playfair Display", serif;
            color: #550000;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }
        
        .dashboard-card {
            background: #fffaf5;
            border-radius: 24px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .dashboard-card h3 {
            font-family: "Playfair Display", serif;
            color: #550000;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #d4a5a5;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 0.75rem;
        }
        
        .info-label {
            font-weight: 600;
            color: #8b6b6b;
            width: 120px;
        }
        
        .info-value {
            color: #2c1810;
            flex: 1;
        }
        
        .role-badge {
            display: inline-block;
            padding: 0.25rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            background: #1fc0da;
            color: white;
        }
        
        .logout-btn {
            background: #550000;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
        }
        
        .logout-btn:hover {
            background: #1fc0da;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-label {
                width: auto;
                margin-bottom: 0.25rem;
            }
        }
    </style>
</head>
<body class="auth-page">
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($fullname); ?>!</h1>
            <p>Your moonlight journey begins here 🌙</p>
            <span class="role-badge"><?php echo ucfirst($role); ?></span>
            <div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3><i class="fas fa-user"></i> Personal Information</h3>
                <div class="info-row">
                    <div class="info-label">Full Name:</div>
                    <div class="info-value"><?php echo htmlspecialchars($fullname); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Username:</div>
                    <div class="info-value"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Email:</div>
                    <div class="info-value"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                </div>
            </div>
            
            <div class="dashboard-card">
                <h3><i class="fas fa-map-marker-alt"></i> Billing Address</h3>
                <?php if ($address): ?>
                <div class="info-row">
                    <div class="info-label">Address:</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($address['street_address']); ?><br>
                        <?php echo htmlspecialchars($address['barangay']); ?>,<br>
                        <?php echo htmlspecialchars($address['city_name']); ?>,<br>
                        <?php echo htmlspecialchars($address['province_name']); ?><br>
                        <?php echo htmlspecialchars($address['region_name']); ?><br>
                        Zip Code: <?php echo htmlspecialchars($address['zip_code']); ?>
                    </div>
                </div>
                <?php else: ?>
                <p>No address found. Please update your profile.</p>
                <?php endif; ?>
            </div>
            
            <div class="dashboard-card">
                <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                <?php if ($payment): ?>
                <div class="info-row">
                    <div class="info-label">Method:</div>
                    <div class="info-value"><?php echo strtoupper($payment['payment_type']); ?></div>
                </div>
                <?php if ($payment['account_details']): ?>
                <div class="info-row">
                    <div class="info-label">Details:</div>
                    <div class="info-value"><?php echo htmlspecialchars($payment['account_details']); ?></div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p>No payment method saved.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>