<?php
// uploads/download_po.php
// Secure download handler for PO files with permission checking

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Only logged-in users with appropriate roles can download
requireRole(['Quantity Surveyor', 'Operations Director', 'System Administrator']);

$db = getDB();
$file_id = intval($_GET['id'] ?? 0);

if ($file_id <= 0) {
    die('Invalid file ID');
}

try {
    // Get file info from database
    $stmt = $db->prepare("SELECT * FROM purchase_orders WHERE id = ?");
    $stmt->execute([$file_id]);
    $po = $stmt->fetch();
    
    if (!$po || empty($po['file_path'])) {
        die('File not found');
    }
    
    $file_path = UPLOAD_DIR . $po['file_path'];
    
    if (!file_exists($file_path)) {
        die('File does not exist on server');
    }
    
    // Determine MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file_path);
    finfo_close($finfo);
    
    // Set headers for download
    header('Content-Type: ' . $mime_type);
    header('Content-Disposition: attachment; filename="' . basename($po['file_path']) . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // Output file
    readfile($file_path);
    exit;
    
} catch (PDOException $e) {
    error_log("Download error: " . $e->getMessage());
    die('Error downloading file');
}