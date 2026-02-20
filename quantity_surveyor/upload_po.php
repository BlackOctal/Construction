<?php
// quantity_surveyor/upload_po.php
// Handle PO file upload

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Quantity Surveyor');

$db = getDB();
$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
        redirect('dashboard.php');
    }
    
    $po_number = sanitize($_POST['po_number'] ?? '');
    $supplier_name = sanitize($_POST['supplier_name'] ?? '');
    
    if (empty($po_number) || empty($supplier_name) || !isset($_FILES['po_file'])) {
        setFlashMessage('danger', 'All fields are required.');
        redirect('dashboard.php');
    }
    
    $file = $_FILES['po_file'];
    $allowed_types = ['application/pdf', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        setFlashMessage('danger', 'File upload error.');
        redirect('dashboard.php');
    }
    
    if (!in_array($file['type'], $allowed_types)) {
        setFlashMessage('danger', 'Invalid file type. Only PDF, Excel, and CSV allowed.');
        redirect('dashboard.php');
    }
    
    // Generate unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'PO_' . time() . '_' . uniqid() . '.' . $ext;
    $filepath = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO purchase_orders (po_number, supplier_name, uploaded_by, file_path, status)
                VALUES (?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$po_number, $supplier_name, $user_id, $filename]);
            
            setFlashMessage('success', 'Purchase Order uploaded successfully!');
        } catch (PDOException $e) {
            unlink($filepath);
            setFlashMessage('danger', 'Database error: PO number may already exist.');
        }
    } else {
        setFlashMessage('danger', 'Failed to save file.');
    }
}

redirect('dashboard.php');