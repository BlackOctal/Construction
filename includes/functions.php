<?php
// includes/functions.php
// Helper Functions

/**
 * Generate a random secure password
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

/**
 * Sanitize input string
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['active_role']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentRole() {
    return $_SESSION['active_role'] ?? null;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i') {
    return date($format, strtotime($date));
}

/**
 * Get role dashboard URL
 */
function getRoleDashboard($role) {
    $dashboards = [
        'Site Supervisor' => BASE_URL . '/site_supervisor/dashboard.php',
        'Quantity Surveyor' => BASE_URL . '/quantity_surveyor/dashboard.php',
        'Operations Director' => BASE_URL . '/operations_director/dashboard.php',
        'System Administrator' => BASE_URL . '/admin/dashboard.php',
    ];
    return $dashboards[$role] ?? BASE_URL . '/auth/login.php';
}

/**
 * Display flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

/**
 * Generate QR Code using external API
 */
function generateQRCode($data, $filename) {
    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($data);
    $qrImage = file_get_contents($qrUrl);
    if ($qrImage !== false) {
        file_put_contents($filename, $qrImage);
        return true;
    }
    return false;
}