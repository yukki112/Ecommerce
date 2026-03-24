<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    header('Location: ../login.php');
    exit;
}

$conn = getConnection();
$role = $_SESSION['role'];
$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];

// Get statistics
$stats = [];

// Total customers
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$stats['customers'] = $result->fetch_assoc()['total'];

// Total orders (if orders table exists)
$result = $conn->query("SELECT COUNT(*) as total FROM orders WHERE 1=1");
$stats['orders'] = $result->fetch_assoc()['total'] ?? 0;

// Total products (if products table exists)
$result = $conn->query("SELECT COUNT(*) as total FROM products WHERE 1=1");
$stats['products'] = $result->fetch_assoc()['total'] ?? 0;

// Recent users
$recent_users = $conn->query("SELECT id, fullname, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Clair de lune</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Quicksand:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Quicksand", sans-serif;
            background: #550000;
            color: #2c1810;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .admin-header {
            background: #fffaf5;
            border-radius: 32px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .admin-header h1 {
            font-family: "Playfair Display", serif;
            color: #550000;
            font-size: 1.8rem;
        }
        
        .admin-header .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .role-badge {
            padding: 0.25rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .role-superadmin { background: #ffd700; color: #550000; }
        .role-admin { background: #1fc0da; color: white; }
        .role-staff { background: #d4a5a5; color: #2c1810; }
        
        .logout-btn {
            background: #550000;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #1fc0da;
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: #fffaf5;
            border-radius: 24px;
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2.5rem;
            color: #1fc0da;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: #550000;
        }
        
        .stat-card .label {
            color: #8b6b6b;
            font-size: 0.9rem;
        }
        
        .recent-section {
            background: #fffaf5;
            border-radius: 24px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .recent-section h2 {
            font-family: "Playfair Display", serif;
            color: #550000;
            margin-bottom: 1rem;
        }
        
        .user-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .user-table th,
        .user-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #f0e0e0;
        }
        
        .user-table th {
            background: #f5ecec;
            font-weight: 600;
            color: #550000;
        }
        
        .user-table tr:hover {
            background: #fef5f0;
        }
        
        .role-customer {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }
            
            .admin-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div>
                <h1>Clair de lune Admin Panel</h1>
                <p>Welcome back, <?php echo htmlspecialchars($fullname); ?></p>
            </div>
            <div class="user-info">
                <span class="role-badge role-<?php echo $role; ?>"><?php echo ucfirst($role); ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="number"><?php echo number_format($stats['customers']); ?></div>
                <div class="label">Total Customers</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-shopping-cart"></i>
                <div class="number"><?php echo number_format($stats['orders']); ?></div>
                <div class="label">Total Orders</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-box"></i>
                <div class="number"><?php echo number_format($stats['products']); ?></div>
                <div class="label">Total Products</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar"></i>
                <div class="number"><?php echo date('M d, Y'); ?></div>
                <div class="label">Today's Date</div>
            </div>
        </div>
        
        <div class="recent-section">
            <h2>Recent Users</h2>
            <table class="user-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($user = $recent_users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="role-customer"><?php echo ucfirst($user['role']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>