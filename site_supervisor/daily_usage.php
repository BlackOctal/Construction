<?php
// site_supervisor/daily_usage.php
// Log daily material usage

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Site Supervisor');

$db = getDB();
$user_id = getCurrentUserId();
$site_id = $_SESSION['site_id'];

// Get available materials at this site
$materials = [];
try {
    $stmt = $db->prepare("
        SELECT si.*, m.material_name, m.material_code, m.unit
        FROM site_inventory si
        JOIN materials m ON si.material_id = m.id
        WHERE si.site_id = ? AND si.available_quantity > 0
        ORDER BY m.material_name
    ");
    $stmt->execute([$site_id]);
    $materials = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('danger', 'Error loading materials.');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $material_id = intval($_POST['material_id'] ?? 0);
    $quantity = floatval($_POST['quantity'] ?? 0);
    $usage_date = sanitize($_POST['usage_date'] ?? date('Y-m-d'));
    $activity = sanitize($_POST['activity'] ?? '');
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
    } elseif ($material_id <= 0 || $quantity <= 0) {
        setFlashMessage('danger', 'Please select a material and enter valid quantity.');
    } else {
        try {
            $db->beginTransaction();
            
            // Check available quantity
            $stmt = $db->prepare("
                SELECT available_quantity FROM site_inventory 
                WHERE site_id = ? AND material_id = ?
            ");
            $stmt->execute([$site_id, $material_id]);
            $inventory = $stmt->fetch();
            
            if (!$inventory || $inventory['available_quantity'] < $quantity) {
                throw new Exception("Insufficient quantity in inventory.");
            }
            
            // Insert usage log
            $stmt = $db->prepare("
                INSERT INTO daily_usage_logs 
                (site_id, material_id, logged_by, quantity_used, usage_date, activity_description)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$site_id, $material_id, $user_id, $quantity, $usage_date, $activity]);
            
            // Update inventory
            $stmt = $db->prepare("
                UPDATE site_inventory 
                SET available_quantity = available_quantity - ? 
                WHERE site_id = ? AND material_id = ?
            ");
            $stmt->execute([$quantity, $site_id, $material_id]);
            
            // Insert transaction record
            $stmt = $db->prepare("
                INSERT INTO inventory_transactions 
                (site_id, material_id, transaction_type, quantity, reference_type, reference_id, performed_by, notes)
                VALUES (?, ?, 'OUT', ?, 'usage', LAST_INSERT_ID(), ?, ?)
            ");
            $stmt->execute([$site_id, $material_id, $quantity, $user_id, $activity]);
            
            $db->commit();
            
            setFlashMessage('success', 'Daily usage logged successfully!');
            redirect('dashboard.php');
            
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('danger', 'Error: ' . $e->getMessage());
        }
    }
}

$page_title = "Log Daily Usage";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-clipboard-data"></i> Log Daily Material Usage</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="usage_date" class="form-label">Date *</label>
                            <input type="date" class="form-control" id="usage_date" name="usage_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="material_id" class="form-label">Material *</label>
                            <select class="form-select" id="material_id" name="material_id" required>
                                <option value="">-- Select Material --</option>
                                <?php foreach ($materials as $material): ?>
                                <option value="<?php echo $material['material_id']; ?>">
                                    <?php echo htmlspecialchars($material['material_name']); ?> 
                                    (Available: <?php echo number_format($material['available_quantity'], 2); ?> <?php echo $material['unit']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity Used *</label>
                            <input type="number" step="0.01" class="form-control" id="quantity" 
                                   name="quantity" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="activity" class="form-label">Activity / Description</label>
                            <textarea class="form-control" id="activity" name="activity" 
                                      rows="3" placeholder="e.g., Foundation work, Column casting"></textarea>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> Log Usage
                            </button>
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>