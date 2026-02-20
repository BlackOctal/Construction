<?php
// operations_director/get_chart_data.php
// Return JSON data for charts

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Operations Director');

$db = getDB();

header('Content-Type: application/json');

$data = [
    'request_labels' => [],
    'request_data' => [],
    'usage_labels' => [],
    'usage_data' => []
];

try {
    // Requests by status
    $stmt = $db->query("
        SELECT status, COUNT(*) as count 
        FROM material_requests 
        GROUP BY status
    ");
    while ($row = $stmt->fetch()) {
        $data['request_labels'][] = $row['status'];
        $data['request_data'][] = $row['count'];
    }
    
    // Usage trend (last 7 days)
    $stmt = $db->query("
        SELECT usage_date, SUM(quantity_used) as total
        FROM daily_usage_logs
        WHERE usage_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY usage_date
        ORDER BY usage_date
    ");
    while ($row = $stmt->fetch()) {
        $data['usage_labels'][] = $row['usage_date'];
        $data['usage_data'][] = floatval($row['total']);
    }
} catch (PDOException $e) {
    error_log("Chart data error: " . $e->getMessage());
}

echo json_encode($data);