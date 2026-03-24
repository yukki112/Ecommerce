<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$conn = getConnection();
$action = $_GET['action'] ?? '';

switch($action) {
    case 'get_regions':
        $result = $conn->query("SELECT region_code, region_name FROM regions ORDER BY region_name");
        $regions = [];
        while($row = $result->fetch_assoc()) {
            $regions[] = $row;
        }
        echo json_encode($regions);
        break;
        
    case 'get_provinces':
        $region_code = $_GET['region_code'] ?? '';
        $stmt = $conn->prepare("SELECT province_code, province_name FROM provinces WHERE region_code = ? ORDER BY province_name");
        $stmt->bind_param("s", $region_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $provinces = [];
        while($row = $result->fetch_assoc()) {
            $provinces[] = $row;
        }
        echo json_encode($provinces);
        break;
        
    case 'get_cities':
        $province_code = $_GET['province_code'] ?? '';
        $stmt = $conn->prepare("SELECT city_code, city_name FROM cities WHERE province_code = ? ORDER BY city_name");
        $stmt->bind_param("s", $province_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $cities = [];
        while($row = $result->fetch_assoc()) {
            $cities[] = $row;
        }
        echo json_encode($cities);
        break;
        
    case 'get_barangays':
        $city_code = $_GET['city_code'] ?? '';
        $stmt = $conn->prepare("SELECT barangay_name FROM barangays WHERE city_code = ? ORDER BY barangay_name");
        $stmt->bind_param("s", $city_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $barangays = [];
        while($row = $result->fetch_assoc()) {
            $barangays[] = $row['barangay_name'];
        }
        echo json_encode($barangays);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}

$conn->close();
?>