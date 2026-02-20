<?php
// site_supervisor/material_request.php
// Submit material request

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Site Supervisor');

$db = getDB();
$user_id = getCurrentUserId();
$site_id = $_SESSION['site_id'];

// Get materials list
$materials = [];
try {
    $stmt = $db->query("SELECT id, material_name, material_code, unit FROM materials ORDER BY material_name");
    $materials = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('danger', 'Error loading materials.');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $material_id = intval($_POST['material_id'] ?? 0);
    $quantity = floatval($_POST['quantity'] ?? 0);
    $priority = sanitize($_POST['priority'] ?? 'Normal');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
    } elseif ($material_id <= 0 || $quantity <= 0) {
        setFlashMessage('danger', 'Please select a material and enter valid quantity.');
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO material_requests 
                (material_id, requested_by, site_id, requested_quantity, priority, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$material_id, $user_id, $site_id, $quantity, $priority, $notes]);
            
            setFlashMessage('success', 'Material request submitted successfully!');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            setFlashMessage('danger', 'Error submitting request.');
        }
    }
}

$page_title = "Material Request";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-file-earmark-plus"></i> Submit Material Request</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="material_id" class="form-label">Material *</label>
                            <select class="form-select" id="material_id" name="material_id" required>
                                <option value="">-- Select Material --</option>
                                <?php foreach ($materials as $material): ?>
                                <option value="<?php echo $material['id']; ?>">
                                    <?php echo htmlspecialchars($material['material_name']); ?> 
                                    (<?php echo htmlspecialchars($material['material_code']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Requested Quantity *</label>
                            <input type="number" step="0.01" class="form-control" id="quantity" 
                                   name="quantity" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="priority" class="form-label">Priority *</label>
                            <select class="form-select" id="priority" name="priority" required>
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="notes" class="form-label">Notes / Justification</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-send"></i> Submit Request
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