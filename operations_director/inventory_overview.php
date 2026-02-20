<?php
// operations_director/inventory_overview.php
// Display all site inventories (embedded in dashboard tab)

if (!defined('APP_NAME')) {
    die('Direct access not allowed');
}

try {
    $stmt = $db->query("
        SELECT si.*, m.material_name, m.unit, s.site_name
        FROM site_inventory si
        JOIN materials m ON si.material_id = m.id
        JOIN sites s ON si.site_id = s.id
        ORDER BY s.site_name, m.material_name
    ");
    $all_inventory = $stmt->fetchAll();
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error loading inventory.</div>';
    $all_inventory = [];
}
?>

<div class="table-responsive">
    <table class="table table-striped">
        <thead class="table-dark">
            <tr>
                <th>Site</th>
                <th>Material</th>
                <th>Available Quantity</th>
                <th>Unit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_inventory as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['site_name']); ?></td>
                <td><?php echo htmlspecialchars($item['material_name']); ?></td>
                <td><strong><?php echo number_format($item['available_quantity'], 2); ?></strong></td>
                <td><?php echo htmlspecialchars($item['unit']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>