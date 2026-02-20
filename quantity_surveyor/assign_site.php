<?php
// quantity_surveyor/assign_site.php
// Assign PO to construction site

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
    $site_id = intval($_POST['site_id'] ?? 0);
    
    if ($po_id <= 0 || $site_id <= 0) {
        setFlashMessage('danger', 'Please select both PO and site.');
        redirect('dashboard.php');
    }
    
    try {
        $stmt = $db->prepare("UPDATE purchase_orders SET site_id = ?, status = 'Assigned' WHERE id = ?");
        $stmt->execute([$site_id, $po_id]);
        
        setFlashMessage('success', 'PO assigned to site successfully!');
    } catch (PDOException $e) {
        setFlashMessage('danger', 'Database error.');
    }
}

redirect('dashboard.php');