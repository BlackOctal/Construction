<?php
// site_supervisor/dashboard.php
// Site Supervisor Dashboard with large action tiles

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Site Supervisor');

$db = getDB();
$user_id = getCurrentUserId();
$site_id = $_SESSION['site_id'];

// Get dashboard statistics
$stats = [
    'todays_deliveries' => 0,
    'pending_requests' => 0,
    'low_stock_items' => 0
];

try {
    // Today's deliveries
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM deliveries 
        WHERE DATE(delivery_date) = CURDATE() AND delivered_by = ?
    ");
    $stmt->execute([$user_id]);
    $stats['todays_deliveries'] = $stmt->fetch()['count'];
    
    // Pending requests
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM material_requests 
        WHERE requested_by = ? AND status = 'Pending'
    ");
    $stmt->execute([$user_id]);
    $stats['pending_requests'] = $stmt->fetch()['count'];
    
    // Low stock items (below minimum level)
    if ($site_id) {
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM site_inventory si
            JOIN materials m ON si.material_id = m.id
            WHERE si.site_id = ? AND si.available_quantity < m.min_stock_level
        ");
        $stmt->execute([$site_id]);
        $stats['low_stock_items'] = $stmt->fetch()['count'];
    }
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

$page_title = "Site Supervisor Dashboard";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <!-- Welcome Header -->
    <div class="dashboard-header">
        <h3><i class="bi bi-speedometer2"></i> Site Supervisor Dashboard</h3>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    
    <!-- Action Tiles -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <a href="scan_qr.php" class="text-decoration-none">
                <div class="action-tile orange fade-in">
                    <i class="bi bi-qr-code-scan icon"></i>
                    <div class="title">Scan QR Code</div>
                    <small class="text-muted">Scan delivery QR</small>
                </div>
            </a>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <a href="daily_usage.php" class="text-decoration-none">
                <div class="action-tile blue fade-in">
                    <i class="bi bi-clipboard-data icon"></i>
                    <div class="title">Log Daily Usage</div>
                    <small class="text-muted">Record material consumption</small>
                </div>
            </a>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <a href="inventory.php" class="text-decoration-none">
                <div class="action-tile green fade-in">
                    <i class="bi bi-box-seam icon"></i>
                    <div class="title">View Inventory</div>
                    <small class="text-muted">Check available materials</small>
                </div>
            </a>
        </div>
        
        <div class="col-md-6 col-lg-3">
            <a href="material_request.php" class="text-decoration-none">
                <div class="action-tile purple fade-in">
                    <i class="bi bi-file-earmark-plus icon"></i>
                    <div class="title">Material Request</div>
                    <small class="text-muted">Submit new request</small>
                </div>
            </a>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row g-3">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="label">Today's Deliveries</div>
                        <div class="number text-primary"><?php echo $stats['todays_deliveries']; ?></div>
                    </div>
                    <i class="bi bi-truck icon text-primary"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="label">Pending Requests</div>
                        <div class="number text-warning"><?php echo $stats['pending_requests']; ?></div>
                    </div>
                    <i class="bi bi-hourglass-split icon text-warning"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="label">Low Stock Items</div>
                        <div class="number text-danger"><?php echo $stats['low_stock_items']; ?></div>
                    </div>
                    <i class="bi bi-exclamation-triangle icon text-danger"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>