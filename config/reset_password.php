<?php
// reset_passwords.php - ONE-TIME USE PASSWORD RESET TOOL
// Delete this file after use for security!

require_once 'config/config.php';
require_once 'config/db.php';

// Set new passwords here
$passwords = [
    'admin'       => 'Admin@123',
    'supervisor1' => 'Super@123',
    'surveyor1'   => 'Survey@123',
    'director1'   => 'Director@123'
];

echo "<html><head><title>Password Reset Tool</title></head><body>";
echo "<h2>🔐 Password Reset Tool</h2>";
echo "<p>Resetting passwords for demo users...</p><hr>";

try {
    $db = getDB();
    
    foreach ($passwords as $username => $password) {
        // Generate hash
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Update database
        $stmt = $db->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE username = ?");
        $result = $stmt->execute([$hash, $username]);
        
        if ($result) {
            echo "✅ <strong>{$username}</strong> → Password reset to: <code>{$password}</code><br>";
        } else {
            echo "❌ <strong>{$username}</strong> → FAILED (user not found?)<br>";
        }
    }
    
    echo "<hr><h3>✅ Done! You can now log in with:</h3>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Username</th><th>Password</th><th>Role</th></tr>";
    echo "<tr><td>admin</td><td>Admin@123</td><td>System Administrator</td></tr>";
    echo "<tr><td>supervisor1</td><td>Super@123</td><td>Site Supervisor</td></tr>";
    echo "<tr><td>surveyor1</td><td>Survey@123</td><td>Quantity Surveyor</td></tr>";
    echo "<tr><td>director1</td><td>Director@123</td><td>Operations Director</td></tr>";
    echo "</table>";
    
    echo "<hr><p style='color:red;'><strong>⚠️ IMPORTANT: DELETE THIS FILE NOW!</strong></p>";
    echo "<p>Run: <code>rm reset_passwords.php</code> or delete via file manager.</p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Check your database connection settings in config/config.php</p>";
}

echo "</body></html>";
?>