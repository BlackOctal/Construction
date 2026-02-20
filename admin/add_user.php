<?php
// admin/add_user.php
// Handle new user creation with auto-generated password

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('System Administrator');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid request. Please try again.');
        redirect('dashboard.php');
    }
    
    // Get and sanitize inputs
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $full_name = sanitize($_POST['full_name'] ?? '');
    $role_ids = $_POST['role_ids'] ?? [];
    $site_input = sanitize($_POST['site_input'] ?? '');
    $site_id = sanitize($_POST['site_id'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($username) || strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    
    if (empty($full_name)) {
        $errors[] = "Full name is required.";
    }
    
    if (empty($role_ids) || !is_array($role_ids)) {
        $errors[] = "Please select at least one role.";
    }
    
    // Username pattern validation (alphanumeric and underscore only)
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores.";
    }
    
    if (!empty($errors)) {
        setFlashMessage('danger', implode('<br>', $errors));
        redirect('dashboard.php');
    }
    
    try {
        $db->beginTransaction();
        
        // Check if username or email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            throw new Exception("Username or email already exists.");
        }
        
        // Handle site assignment
        $final_site_id = null;
        if (!empty($site_id)) {
            if (strpos($site_id, 'new:') === 0) {
                // Create new site
                $new_site_name = substr($site_id, 4);
                $stmt = $db->prepare("INSERT INTO sites (site_name, status) VALUES (?, 'Active')");
                $stmt->execute([$new_site_name]);
                $final_site_id = $db->lastInsertId();
            } else {
                // Existing site
                $final_site_id = intval($site_id);
            }
        }
        
        // Generate random secure password
        $temp_password = generateRandomPassword(12);
        $password_hash = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $db->prepare("
            INSERT INTO users (username, email, full_name, password_hash, site_id, is_active, must_change_password)
            VALUES (?, ?, ?, ?, ?, 1, 1)
        ");
        $stmt->execute([$username, $email, $full_name, $password_hash, $final_site_id]);
        $user_id = $db->lastInsertId();
        
        // Assign roles
        $stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
        foreach ($role_ids as $role_id) {
            $stmt->execute([$user_id, intval($role_id)]);
        }
        
        $db->commit();
        
        // Store temp password in session to display
        $_SESSION['new_user_created'] = [
            'username' => $username,
            'email' => $email,
            'full_name' => $full_name,
            'temp_password' => $temp_password
        ];
        
        redirect('user_created_success.php');
        
    } catch (Exception $e) {
        $db->rollBack();
        setFlashMessage('danger', 'Error creating user: ' . htmlspecialchars($e->getMessage()));
        redirect('dashboard.php');
    }
} else {
    redirect('dashboard.php');
}