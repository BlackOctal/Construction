<?php
// quantity_surveyor/dashboard.php
// Quantity Surveyor Dashboard with tabs

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Quantity Surveyor');

$db = getDB();

// Get recent PO uploads
$recent_pos = [];
try {
    $stmt = $db->query("
        SELECT po.*, u.full_name as uploaded_by_name 
        FROM purchase_orders po
        JOIN users u ON po.uploaded_by = u.id
        ORDER BY po.created_at DESC
        LIMIT 10
    ");
    $recent_pos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("PO fetch error: " . $e->getMessage());
}

// Get sites for assignment
$sites = [];
try {
    $stmt = $db->query("SELECT id, site_name, location FROM sites WHERE status = 'Active' ORDER BY site_name");
    $sites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Sites fetch error: " . $e->getMessage());
}

$page_title = "Quantity Surveyor Dashboard";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="dashboard-header">
        <h3><i class="bi bi-calculator"></i> Quantity Surveyor Dashboard</h3>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="upload-tab" data-bs-toggle="tab" 
                    data-bs-target="#upload" type="button">
                <i class="bi bi-cloud-upload"></i> Upload PO
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="generate-tab" data-bs-toggle="tab" 
                    data-bs-target="#generate" type="button">
                <i class="bi bi-qr-code"></i> Generate QR
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="assign-tab" data-bs-toggle="tab" 
                    data-bs-target="#assign" type="button">
                <i class="bi bi-geo-alt"></i> Assign to Site
            </button>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Upload PO Tab -->
        <div class="tab-pane fade show active" id="upload" role="tabpanel">
            <div class="card shadow">
                <div class="card-body">
                    <h5>Upload Purchase Order</h5>
                    <p class="text-muted">Supported formats: PDF, Excel, CSV</p>
                    
                    <form method="POST" action="upload_po.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="upload-area mb-3" onclick="document.getElementById('poFile').click()">
                            <i class="bi bi-cloud-upload icon"></i>
                            <p class="mb-0">Click to browse or drag & drop file here</p>
                        </div>
                        
                        <input type="file" id="poFile" name="po_file" class="d-none" 
                               accept=".pdf,.xlsx,.xls,.csv" required onchange="this.form.querySelector('.upload-area p').textContent = this.files[0].name">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="po_number" class="form-label">PO Number *</label>
                                <input type="text" class="form-control" id="po_number" name="po_number" required>
                            </div>
                            <div class="col-md-6">
                                <label for="supplier_name" class="form-label">Supplier Name *</label>
                                <input type="text" class="form-control" id="supplier_name" name="supplier_name" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Upload PO
                        </button>
                    </form>
                    
                    <hr class="my-4">
                    
                    <h6>Recent Uploads</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>PO Number</th>
                                    <th>Supplier</th>
                                    <th>Uploaded By</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_pos as $po): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($po['po_number']); ?></td>
                                    <td><?php echo htmlspecialchars($po['supplier_name']); ?></td>
                                    <td><?php echo htmlspecialchars($po['uploaded_by_name']); ?></td>
                                    <td><?php echo formatDate($po['created_at'], 'Y-m-d'); ?></td>
                                    <td><span class="badge badge-<?php echo strtolower($po['status']); ?>"><?php echo $po['status']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Generate QR Tab -->
        <div class="tab-pane fade" id="generate" role="tabpanel">
            <div class="card shadow">
                <div class="card-body">
                    <h5>Generate QR Code for PO</h5>
                    
                    <form method="POST" action="generate_qr.php">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="po_id_qr" class="form-label">Select Purchase Order *</label>
                            <select class="form-select" id="po_id_qr" name="po_id" required>
                                <option value="">-- Select PO --</option>
                                <?php foreach ($recent_pos as $po): ?>
                                <option value="<?php echo $po['id']; ?>">
                                    <?php echo htmlspecialchars($po['po_number']); ?> - <?php echo htmlspecialchars($po['supplier_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-qr-code"></i> Generate QR Code
                        </button>
                    </form>
                    
                    <div id="qr-result" class="mt-4"></div>
                </div>
            </div>
        </div>
        
        <!-- Assign to Site Tab -->
        <div class="tab-pane fade" id="assign" role="tabpanel">
            <div class="card shadow">
                <div class="card-body">
                    <h5>Assign PO to Construction Site</h5>
                    
                    <form method="POST" action="assign_site.php">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label for="po_id_assign" class="form-label">Select Purchase Order *</label>
                            <select class="form-select" id="po_id_assign" name="po_id" required>
                                <option value="">-- Select PO --</option>
                                <?php foreach ($recent_pos as $po): ?>
                                <option value="<?php echo $po['id']; ?>">
                                    <?php echo htmlspecialchars($po['po_number']); ?> - <?php echo htmlspecialchars($po['supplier_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="site_id" class="form-label">Assign to Site *</label>
                            <select class="form-select" id="site_id" name="site_id" required>
                                <option value="">-- Select Site --</option>
                                <?php foreach ($sites as $site): ?>
                                <option value="<?php echo $site['id']; ?>">
                                    <?php echo htmlspecialchars($site['site_name']); ?> - <?php echo htmlspecialchars($site['location']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-geo-alt"></i> Assign to Site
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>