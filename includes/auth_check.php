<?php
// includes/auth_check.php
// Check if user is authenticated and has required role

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('danger', 'Please log in to access this page.');
    redirect(BASE_URL . '/auth/login.php');
}

// Check if user must change password
if (isset($_SESSION['must_change_password']) && $_SESSION['must_change_password'] == 1) {
    // Allow access only to change password and logout pages
    $current_page = basename($_SERVER['PHP_SELF']);
    if ($current_page != 'change_password.php' && $current_page != 'logout.php') {
        redirect(BASE_URL . '/auth/change_password.php');
    }
}

/**
 * Verify user has required role for current page
 * Usage: requireRole('Site Supervisor'); or requireRole(['Operations Director', 'System Administrator']);
 */
function requireRole($required_roles) {
    $current_role = getCurrentRole();
    
    if (is_array($required_roles)) {
        if (!in_array($current_role, $required_roles)) {
            setFlashMessage('danger', 'You do not have permission to access this page.');
            redirect(BASE_URL . '/auth/login.php');
        }
    } else {
        if ($current_role !== $required_roles) {
            setFlashMessage('danger', 'You do not have permission to access this page.');
            redirect(BASE_URL . '/auth/login.php');
        }
    }
}