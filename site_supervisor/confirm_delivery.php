<?php
// site_supervisor/confirm_delivery.php
// Confirm delivery and update inventory

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Site Supervisor');

$db = getDB();
$user_id = getCurrentUserId();
$site_id = $_SESSION['site_id'];

// Handle QR scan (GET request - display form)
if (isset($_GET['qr'])) {
    $qr_data = sanitize($_GET['qr']);
    
    // Extract PO ID from QR (assuming format "PO-{id}")
    $po_id = str_replace('PO-', '', $qr_data);
    
    try {
        // Fetch PO details
        $stmt = $db->prepare("
            SELECT po.*, s.site_name 
            FROM purchase_orders po
            LEFT JOIN sites s ON po.site_id = s.id
            WHERE po.id = ? OR po.po_number = ?
        ");
        $stmt->execute([$po_id, $qr_data]);
        $po = $stmt->fetch();
        
        if (!$po) {
            echo '<div class="alert alert-danger">Purchase Order not found.</div>';
            exit;
        }
        
        // Fetch PO items
        $stmt = $db->prepare("
            SELECT poi.*, m.material_name, m.unit
            FROM purchase_order_items poi
            JOIN materials m ON poi.material_id = m.id
            WHERE poi.po_id = ?
        ");
        $stmt->execute([$po['id']]);
        $items = $stmt->fetchAll();
        
        ?>
        <div class="card">
            <div class="card-header bg-light">
                <h5>Purchase Order: <?php echo htmlspecialchars($po['po_number']); ?></h5>
            </div>
            <div class="card-body">
                <p><strong>Supplier:</strong> <?php echo htmlspecialchars($po['supplier_name']); ?></p>
                <p><strong>Site:</strong> <?php echo htmlspecialchars($po['site_name'] ?? 'Not assigned'); ?></p>
                
                <form method="POST" action="confirm_delivery.php" id="deliveryForm">
                    <input type="hidden" name="po_id" value="<?php echo $po['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <h6 class="mt-3">Materials:</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Ordered Qty</th>
                                <th>Received Qty</th>
                                <th>Damaged Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['material_name']); ?> (<?php echo $item['unit']; ?>)</td>
                                <td><?php echo $item['ordered_quantity']; ?></td>
                                <td>
                                    <input type="number" step="0.01" class="form-control" 
                                           name="received[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['ordered_quantity']; ?>" required>
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control" 
                                           name="damaged[<?php echo $item['id']; ?>]" 
                                           value="0" required>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Delivery Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="bi bi-check-circle"></i> Confirm Delivery
                    </button>
                </form>
            </div>
        </div>
        <?php
        
    } catch (PDOException $e) {
        echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    exit;
}

// Handle delivery confirmation (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $po_id = intval($_POST['po_id'] ?? 0);
    $received = $_POST['received'] ?? [];
    $damaged = $_POST['damaged'] ?? [];
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
        redirect('scan_qr.php');
    }
    
    if (empty($po_id) || empty($received)) {
        setFlashMessage('danger', 'Invalid data submitted.');
        redirect('scan_qr.php');
    }
    
    try {
        $db->beginTransaction();
        
        // Get PO details
        $stmt = $db->prepare("SELECT * FROM purchase_orders WHERE id = ?");
        $stmt->execute([$po_id]);
        $po = $stmt->fetch();
        
        if (!$po) {
            throw new Exception("Purchase order not found.");
        }
        
        $total_received = 0;
        $total_damaged = 0;
        
        // Process each item
        foreach ($received as $item_id => $qty_received) {
            $qty_received = floatval($qty_received);
            $qty_damaged = floatval($damaged[$item_id] ?? 0);
            $qty_actual = $qty_received - $qty_damaged;
            
            $total_received += $qty_received;
            $total_damaged += $qty_damaged;
            
            // Get material ID
            $stmt = $db->prepare("SELECT material_id FROM purchase_order_items WHERE id = ?");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch();
            
            if ($item && $qty_actual > 0) {
                // Update or insert site inventory
                $stmt = $db->prepare("
                    INSERT INTO site_inventory (site_id, material_id, available_quantity) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE available_quantity = available_quantity + ?
                ");
                $stmt->execute([$po['site_id'], $item['material_id'], $qty_actual, $qty_actual]);
                
                // Insert inventory transaction
                $stmt = $db->prepare("
                    INSERT INTO inventory_transactions 
                    (site_id, material_id, transaction_type, quantity, reference_type, reference_id, performed_by, notes)
                    VALUES (?, ?, 'IN', ?, 'delivery', ?, ?, ?)
                ");
                $stmt->execute([
                    $po['site_id'], 
                    $item['material_id'], 
                    $qty_actual, 
                    $po_id, 
                    $user_id, 
                    $notes
                ]);
            }
            
            // Update PO item delivered quantity
            $stmt = $db->prepare("
                UPDATE purchase_order_items 
                SET delivered_quantity = delivered_quantity + ? 
                WHERE id = ?
            ");
            $stmt->execute([$qty_received, $item_id]);
        }
        
        // Insert delivery record
        $stmt = $db->prepare("
            INSERT INTO deliveries (po_id, site_id, delivered_by, quantity_received, quantity_damaged, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $po_id, 
            $po['site_id'], 
            $user_id, 
            $total_received, 
            $total_damaged, 
            $notes
        ]);
        
        // Update PO status
        $stmt = $db->prepare("UPDATE purchase_orders SET status = 'Delivered' WHERE id = ?");
        $stmt->execute([$po_id]);
        
        $db->commit();
        
        setFlashMessage('success', 'Delivery confirmed successfully! Inventory updated.');
        redirect('dashboard.php');
        
    } catch (Exception $e) {
        $db->rollBack();
        setFlashMessage('danger', 'Error: ' . $e->getMessage());
        redirect('scan_qr.php');
    }
}