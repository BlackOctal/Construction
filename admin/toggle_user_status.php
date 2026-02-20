<?php
// admin/toggle_user_status.php
// Activate or deactivate user accounts

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('System Administrator');

$db = getDB();
$current_user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request.');
        redirect('dashboard.php');
    }
    
    $user_id = intval($_POST['user_id'] ?? 0);
    $action = sanitize($_POST['action'] ?? '');
    
    // Validation
    if ($user_id <= 0) {
        setFlashMessage('danger', 'Invalid user ID.');
        redirect('dashboard.php');
    }
    
    if (!in_array($action, ['activate', 'deactivate'])) {
        setFlashMessage('danger', 'Invalid action.');
        redirect('dashboard.php');
    }
    
    // Prevent self-deactivation
    if ($user_id == $current_user_id) {
        setFlashMessage('danger', 'You cannot deactivate your own account.');
        redirect('dashboard.php');
    }
    
    try {
        // Check if user exists
        $stmt = $db->prepare("SELECT username, is_active FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            setFlashMessage('danger', 'User not found.');
            redirect('dashboard.php');
        }
        
        // Update user status
        $new_status = ($action === 'activate') ? 1 : 0;
        
        $stmt = $db->prepare("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        
        $action_text = ($action === 'activate') ? 'activated' : 'deactivated';
        setFlashMessage('success', "User '{$user['username']}' has been {$action_text} successfully.");
        
        // Log the action (optional - you could add an audit log table)
        error_log("Admin {$_SESSION['username']} {$action_text} user {$user['username']} (ID: {$user_id})");
        
    } catch (PDOException $e) {
        setFlashMessage('danger', 'Database error occurred.');
        error_log("Toggle user status error: " . $e->getMessage());
    }
} else {
    setFlashMessage('danger', 'Invalid request method.');
}

redirect('dashboard.php');