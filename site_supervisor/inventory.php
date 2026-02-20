<?php
// site_supervisor/inventory.php
// View site inventory

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Site Supervisor');

$db = getDB();
$site_id = $_SESSION['site_id'];

// Get inventory
$inventory = [];
try {
    $stmt = $db->prepare("
        SELECT si.*, m.material_name, m.material_code, m.unit, m.min_stock_level, s.site_name
        FROM site_inventory si
        JOIN materials m ON si.material_id = m.id
        JOIN sites s ON si.site_id = s.id
        WHERE si.site_id = ?
        ORDER BY m.material_name
    ");
    $stmt->execute([$site_id]);
    $inventory = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('danger', 'Error loading inventory.');
}

$page_title = "Site Inventory";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-box-seam"></i> Site Inventory</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Material Code</th>
                            <th>Material Name</th>
                            <th>Available Quantity</th>
                            <th>Unit</th>
                            <th>Min Stock Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inventory)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No inventory data available</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($inventory as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['material_code']); ?></td>
                                <td><?php echo htmlspecialchars($item['material_name']); ?></td>
                                <td><strong><?php echo number_format($item['available_quantity'], 2); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                <td><?php echo number_format($item['min_stock_level'], 2); ?></td>
                                <td>
                                    <?php if ($item['available_quantity'] < $item['min_stock_level']): ?>
                                        <span class="badge bg-danger">Low Stock</span>
                                    <?php elseif ($item['available_quantity'] < $item['min_stock_level'] * 1.5): ?>
                                        <span class="badge bg-warning text-dark">Warning</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">OK</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
