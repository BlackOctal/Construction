<?php
// quantity_surveyor/generate_qr.php
// Generate QR code for PO

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Quantity Surveyor');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
        redirect('dashboard.php');
    }
    
    $po_id = intval($_POST['po_id'] ?? 0);
    
    if ($po_id <= 0) {
        setFlashMessage('danger', 'Please select a purchase order.');
        redirect('dashboard.php');
    }
    
    try {
        $stmt = $db->prepare("SELECT * FROM purchase_orders WHERE id = ?");
        $stmt->execute([$po_id]);
        $po = $stmt->fetch();
        
        if (!$po) {
            setFlashMessage('danger', 'Purchase order not found.');
            redirect('dashboard.php');
        }
        
        // Generate QR code data
        $qr_data = "PO-" . $po['id'];
        $qr_filename = QR_DIR . 'po_' . $po['id'] . '.png';
        
        if (generateQRCode($qr_data, $qr_filename)) {
            // Update PO with QR path
            $stmt = $db->prepare("UPDATE purchase_orders SET qr_code_path = ? WHERE id = ?");
            $stmt->execute(['po_' . $po['id'] . '.png', $po_id]);
            
            setFlashMessage('success', 'QR Code generated successfully!');
        } else {
            setFlashMessage('danger', 'Failed to generate QR code.');
        }
        
    } catch (PDOException $e) {
        setFlashMessage('danger', 'Database error.');
    }
}

redirect('dashboard.php');