<?php
// config/config.php - MAMP Configuration

defined('APP_NAME') or define('APP_NAME', 'Construction IMS');

// MAMP Database Configuration
define('DB_HOST', 'localhost:8889');  // MAMP MySQL port (change if different)
define('DB_NAME', 'construction_ims');
define('DB_USER', 'root');
define('DB_PASS', 'root');  // MAMP default password is 'root'
define('DB_CHARSET', 'utf8mb4');

// MAMP Paths - IMPORTANT: Update these!
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost:8888/construction_ims');  // Include MAMP port

// Upload Directories
define('UPLOAD_DIR', BASE_PATH . '/uploads/po_files/');
define('QR_DIR', BASE_PATH . '/qrcodes/');

// Create directories if they don't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
if (!file_exists(QR_DIR)) {
    mkdir(QR_DIR, 0755, true);
}

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Colombo');

// Error Reporting - Enable for development
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/error.log');