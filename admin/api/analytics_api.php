<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

// Check if user is logged in and has admin access
if (!isset($_SESSION['logged_in']) || !in_array($_SESSION['role'], ['superadmin', 'admin', 'staff'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once '../../config/database.php';

$conn = getConnection();
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';

// Get Python ML results
function getMLResults() {
    $command = 'python ml_analytics.py 2>&1';
    $output = shell_exec($command);
    return json_decode($output, true);
}

switch($action) {
    case 'dashboard':
        // Get basic statistics
        $stats = [];
        
        // Total users
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role NOT IN ('superadmin', 'admin', 'staff')");
        $stats['total_users'] = $result->fetch_assoc()['total'];
        
        // Active users (last 30 days)
        $result = $conn->query("SELECT COUNT(DISTINCT user_id) as active FROM user_activity WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stats['active_users'] = $result->fetch_assoc()['active'];
        
        // New users this month
        $result = $conn->query("SELECT COUNT(*) as new FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $stats['new_users'] = $result->fetch_assoc()['new'];
        
        // Total movies
        $result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE status = 'published'");
        $stats['total_movies'] = $result->fetch_assoc()['total'];
        
        // Total series
        $result = $conn->query("SELECT COUNT(*) as total FROM movies WHERE status = 'published' AND is_series = 1");
        $stats['total_series'] = $result->fetch_assoc()['total'];
        
        // Total views
        $result = $conn->query("SELECT SUM(views) as total FROM movies");
        $stats['total_views'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Total watches
        $result = $conn->query("SELECT COUNT(*) as total FROM watch_history");
        $stats['total_watches'] = $result->fetch_assoc()['total'];
        
        // Total downloads
        $result = $conn->query("SELECT COUNT(*) as total FROM download_logs WHERE status = 'success'");
        $stats['total_downloads'] = $result->fetch_assoc()['total'];
        
        // Today's stats
        $result = $conn->query("SELECT COUNT(*) as today_views FROM user_activity WHERE activity_type = 'watch' AND DATE(created_at) = CURDATE()");
        $stats['today_views'] = $result->fetch_assoc()['today_views'];
        
        $result = $conn->query("SELECT COUNT(*) as today_users FROM user_activity WHERE DATE(created_at) = CURDATE() GROUP BY user_id");
        $stats['today_active_users'] = $result->num_rows;
        
        // Get daily traffic for last 30 days
        $traffic = [];
        $result = $conn->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as views,
                COUNT(DISTINCT user_id) as unique_users
            FROM user_activity 
            WHERE activity_type = 'watch' 
                AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        while ($row = $result->fetch_assoc()) {
            $traffic[] = $row;
        }
        
        // Get most popular movies
        $popular_movies = [];
        $result = $conn->query("
            SELECT 
                id, title, views, total_watches, total_downloads, rating, poster
            FROM movies 
            WHERE status = 'published'
            ORDER BY views DESC, total_watches DESC
            LIMIT 10
        ");
        while ($row = $result->fetch_assoc()) {
            $popular_movies[] = $row;
        }
        
        // Get category distribution
        $categories = [];
        $result = $conn->query("
            SELECT c.name, COUNT(m.id) as count
            FROM categories c
            LEFT JOIN movies m ON c.id = m.category_id AND m.status = 'published'
            WHERE c.status = 'active'
            GROUP BY c.id
            ORDER BY count DESC
        ");
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        
        // Get user activity by hour
        $hourly_activity = [];
        $result = $conn->query("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as activity_count
            FROM user_activity
            WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY HOUR(created_at)
            ORDER BY hour ASC
        ");
        while ($row = $result->fetch_assoc()) {
            $hourly_activity[] = $row;
        }
        
        // Get daily active users trend
        $daily_active = [];
        $result = $conn->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(DISTINCT user_id) as active_users
            FROM user_activity
            WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        while ($row = $result->fetch_assoc()) {
            $daily_active[] = $row;
        }
        
        // Get ML insights
        $ml_results = getMLResults();
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'traffic' => $traffic,
            'popular_movies' => $popular_movies,
            'categories' => $categories,
            'hourly_activity' => $hourly_activity,
            'daily_active' => $daily_active,
            'ml_insights' => $ml_results ?: []
        ]);
        break;
        
    case 'predictions':
        $ml_results = getMLResults();
        echo json_encode([
            'success' => true,
            'predictions' => $ml_results['predictions'] ?? [],
            'trends' => $ml_results['trends'] ?? [],
            'user_segments' => $ml_results['user_segments'] ?? [],
            'recommendations' => $ml_results['recommendations'] ?? [],
            'ai_insights' => $ml_results['ai_insights'] ?? []
        ]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}

$conn->close();
?>