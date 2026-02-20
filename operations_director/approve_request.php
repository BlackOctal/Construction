<?php
// operations_director/approve_request.php
// Approve or reject material requests

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('Operations Director');

$db = getDB();
$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
        redirect('dashboard.php');
    }
    
    $request_id = intval($_POST['request_id'] ?? 0);
    $action = sanitize($_POST['action'] ?? '');
    
    if ($request_id <= 0 || !in_array($action, ['approve', 'reject'])) {
        setFlashMessage('danger', 'Invalid data.');
        redirect('dashboard.php');
    }
    
    $new_status = ($action === 'approve') ? 'Approved' : 'Rejected';
    
    try {
        $stmt = $db->prepare("
            UPDATE material_requests 
            SET status = ?, reviewed_by = ?, reviewed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $user_id, $request_id]);
        
        $message = ($action === 'approve') ? 'Request approved successfully!' : 'Request rejected.';
        setFlashMessage('success', $message);
    } catch (PDOException $e) {
        setFlashMessage('danger', 'Database error.');
    }
}

redirect('dashboard.php');