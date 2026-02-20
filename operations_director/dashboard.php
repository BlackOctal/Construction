<?php
// operations_director/dashboard.php
// Operations Director Dashboard

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Operations Director');

$db = getDB();

// Get stats
$stats = [
    'total_sites' => 0,
    'active_materials' => 0,
    'pending_requests' => 0,
    'month_deliveries' => 0
];

try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM sites WHERE status = 'Active'");
    $stats['total_sites'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM materials");
    $stats['active_materials'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM material_requests WHERE status = 'Pending'");
    $stats['pending_requests'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM deliveries WHERE MONTH(delivery_date) = MONTH(CURDATE())");
    $stats['month_deliveries'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    error_log("Stats error: " . $e->getMessage());
}

// Get pending material requests
$requests = [];
try {
    $stmt = $db->query("
        SELECT mr.*, m.material_name, m.unit, s.site_name, u.full_name as requested_by_name
        FROM material_requests mr
        JOIN materials m ON mr.material_id = m.id
        JOIN sites s ON mr.site_id = s.id
        JOIN users u ON mr.requested_by = u.id
        WHERE mr.status = 'Pending'
        ORDER BY 
            CASE mr.priority 
                WHEN 'Urgent' THEN 1 
                WHEN 'High' THEN 2 
                ELSE 3 
            END,
            mr.created_at DESC
    ");
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Requests error: " . $e->getMessage());
}

$page_title = "Operations Director Dashboard";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="dashboard-header">
        <h3><i class="bi bi-diagram-3"></i> Operations Director Dashboard</h3>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    
    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label">Total Sites</div>
                <div class="number text-primary"><?php echo $stats['total_sites']; ?></div>
                <i class="bi bi-building icon text-primary"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label">Active Materials</div>
                <div class="number text-success"><?php echo $stats['active_materials']; ?></div>
                <i class="bi bi-box icon text-success"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label">Pending Requests</div>
                <div class="number text-warning"><?php echo $stats['pending_requests']; ?></div>
                <i class="bi bi-hourglass-split icon text-warning"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label">This Month Deliveries</div>
                <div class="number text-info"><?php echo $stats['month_deliveries']; ?></div>
                <i class="bi bi-truck icon text-info"></i>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#requests">
                Material Requests (<?php echo count($requests); ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#inventory">
                Inventory Overview
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#analytics">
                Analytics
            </button>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Material Requests Tab -->
        <div class="tab-pane fade show active" id="requests">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Material</th>
                            <th>Quantity</th>
                            <th>Site</th>
                            <th>Requested By</th>
                            <th>Priority</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($req['material_name']); ?></td>
                            <td><?php echo number_format($req['requested_quantity'], 2); ?> <?php echo $req['unit']; ?></td>
                            <td><?php echo htmlspecialchars($req['site_name']); ?></td>
                            <td><?php echo htmlspecialchars($req['requested_by_name']); ?></td>
                            <td>
                                <span class="badge badge-priority-<?php echo strtolower($req['priority']); ?>">
                                    <?php echo $req['priority']; ?>
                                </span>
                            </td>
                            <td><?php echo formatDate($req['created_at'], 'Y-m-d'); ?></td>
                            <td>
                                <form method="POST" action="approve_request.php" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check-circle"></i> Approve
                                    </button>
                                </form>
                                <form method="POST" action="approve_request.php" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-x-circle"></i> Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Inventory Overview Tab -->
        <div class="tab-pane fade" id="inventory">
            <?php include 'inventory_overview.php'; ?>
        </div>
        
        <!-- Analytics Tab -->
        <div class="tab-pane fade" id="analytics">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5>Material Requests by Status</h5>
                            <canvas id="requestsChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5>Daily Usage Trend (Last 7 Days)</h5>
                            <canvas id="usageChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Load charts when Analytics tab is shown
document.querySelector('button[data-bs-target="#analytics"]').addEventListener('shown.bs.tab', function() {
    loadCharts();
});

function loadCharts() {
    fetch('get_chart_data.php')
        .then(response => response.json())
        .then(data => {
            // Requests by status chart
            new Chart(document.getElementById('requestsChart'), {
                type: 'bar',
                data: {
                    labels: data.request_labels,
                    datasets: [{
                        label: 'Requests',
                        data: data.request_data,
                        backgroundColor: ['#ffc107', '#28a745', '#dc3545', '#6c757d']
                    }]
                }
            });
            
            // Usage trend chart
            new Chart(document.getElementById('usageChart'), {
                type: 'line',
                data: {
                    labels: data.usage_labels,
                    datasets: [{
                        label: 'Material Usage',
                        data: data.usage_data,
                        borderColor: '#004e89',
                        tension: 0.1
                    }]
                }
            });
        });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>