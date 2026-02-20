<?php
// test_database.php - COMPREHENSIVE DATABASE DIAGNOSTIC TOOL
// Access at: http://localhost:8888/construction_ims/test_database.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<html><head><title>Database Diagnostic</title></head><body>";
echo "<h1>🔍 Construction IMS - Database Diagnostic Tool</h1>";
echo "<hr>";

// TEST 1: Config file exists
echo "<h2>TEST 1: Configuration Files</h2>";
if (file_exists('config/config.php')) {
    echo "✅ config/config.php exists<br>";
    require_once 'config/config.php';
    echo "✅ config/config.php loaded successfully<br>";
    echo "   - DB_HOST: " . DB_HOST . "<br>";
    echo "   - DB_NAME: " . DB_NAME . "<br>";
    echo "   - DB_USER: " . DB_USER . "<br>";
    echo "   - DB_PASS: " . (DB_PASS ? '***' : 'EMPTY') . "<br>";
} else {
    echo "❌ config/config.php NOT FOUND!<br>";
    die();
}
echo "<hr>";

// TEST 2: Database connection
echo "<h2>TEST 2: Database Connection</h2>";
try {
    // Parse host:port
    $host_parts = explode(':', DB_HOST);
    $host = $host_parts[0];
    $port = isset($host_parts[1]) ? ";port={$host_parts[1]}" : '';
    
    $dsn = "mysql:host={$host}{$port};dbname=" . DB_NAME . ";charset=utf8mb4";
    echo "DSN: {$dsn}<br>";
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "✅ <strong>Database connection SUCCESSFUL!</strong><br>";
} catch (PDOException $e) {
    echo "❌ <strong>Database connection FAILED!</strong><br>";
    echo "Error: " . $e->getMessage() . "<br>";
    echo "<br><strong>Common fixes:</strong><br>";
    echo "- Make sure MAMP MySQL is running (green light)<br>";
    echo "- Check DB_HOST is 'localhost:8889' for MAMP<br>";
    echo "- Check DB_USER is 'root' and DB_PASS is 'root'<br>";
    die();
}
echo "<hr>";

// TEST 3: Check if tables exist
echo "<h2>TEST 3: Database Tables</h2>";
$required_tables = ['roles', 'users', 'user_roles', 'sites', 'materials', 'site_inventory'];
$tables_ok = true;

foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM `{$table}`");
        $count = $stmt->fetchColumn();
        echo "✅ Table `{$table}` exists - {$count} rows<br>";
    } catch (PDOException $e) {
        echo "❌ Table `{$table}` MISSING or error: " . $e->getMessage() . "<br>";
        $tables_ok = false;
    }
}

if (!$tables_ok) {
    echo "<br><strong>⚠️ Some tables are missing. You need to import the SQL schema!</strong><br>";
}
echo "<hr>";

// TEST 4: Check users exist
echo "<h2>TEST 4: User Data</h2>";
try {
    $stmt = $pdo->query("SELECT id, username, email, is_active, LENGTH(password_hash) as hash_len FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) == 0) {
        echo "❌ <strong>NO USERS FOUND!</strong> Database is empty.<br>";
        echo "You need to import the SQL with INSERT statements.<br>";
    } else {
        echo "✅ Found " . count($users) . " users:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Active</th><th>Password Hash Length</th></tr>";
        foreach ($users as $user) {
            $active_color = $user['is_active'] ? 'green' : 'red';
            $hash_color = $user['hash_len'] > 50 ? 'green' : 'red';
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td><strong>{$user['username']}</strong></td>";
            echo "<td>{$user['email']}</td>";
            echo "<td style='color:{$active_color}'>{$user['is_active']}</td>";
            echo "<td style='color:{$hash_color}'>{$user['hash_len']} chars</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "❌ Error checking users: " . $e->getMessage() . "<br>";
}
echo "<hr>";

// TEST 5: Check user_roles
echo "<h2>TEST 5: User Role Assignments</h2>";
try {
    $stmt = $pdo->query("
        SELECT ur.user_id, u.username, r.role_name 
        FROM user_roles ur
        JOIN users u ON ur.user_id = u.id
        JOIN roles r ON ur.role_id = r.id
    ");
    $user_roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($user_roles) == 0) {
        echo "❌ <strong>NO ROLE ASSIGNMENTS!</strong> Users have no roles.<br>";
    } else {
        echo "✅ Found " . count($user_roles) . " role assignments:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>User ID</th><th>Username</th><th>Role</th></tr>";
        foreach ($user_roles as $ur) {
            echo "<tr><td>{$ur['user_id']}</td><td>{$ur['username']}</td><td>{$ur['role_name']}</td></tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
echo "<hr>";

// TEST 6: Password verification test
echo "<h2>TEST 6: Password Verification Test</h2>";
try {
    $test_password = 'Admin@123';
    $stmt = $pdo->query("SELECT username, password_hash FROM users WHERE username = 'admin'");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin user found<br>";
        echo "Username: {$admin['username']}<br>";
        echo "Password hash: " . substr($admin['password_hash'], 0, 20) . "...<br>";
        
        // Test password_verify
        $verify_result = password_verify($test_password, $admin['password_hash']);
        
        if ($verify_result) {
            echo "✅ <strong style='color:green'>PASSWORD VERIFICATION WORKS! 'Admin@123' is correct.</strong><br>";
        } else {
            echo "❌ <strong style='color:red'>PASSWORD VERIFICATION FAILED!</strong><br>";
            echo "The password 'Admin@123' does NOT match the hash in database.<br>";
            echo "<br><strong>FIX:</strong> Run this SQL in phpMyAdmin:<br>";
            echo "<textarea rows='3' cols='80' style='font-family:monospace;'>";
            echo "UPDATE users SET password_hash = '\$2y\$10\$e0MYzXyjpJS7Pd0RVvHwHeFXKDZZH8PQF5nLXq9dUJBqHpPa6r6bq' WHERE username = 'admin';";
            echo "</textarea><br>";
        }
    } else {
        echo "❌ Admin user NOT FOUND in database!<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
echo "<hr>";

// TEST 7: Simulate login process
echo "<h2>TEST 7: Simulate Login Process</h2>";
try {
    $test_username = 'admin';
    $test_password = 'Admin@123';
    $test_role_id = 4; // System Administrator
    
    // Step 1: Get user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$test_username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "Step 1: Query user by username '{$test_username}'<br>";
    if ($user) {
        echo "✅ User found: {$user['full_name']}<br>";
    } else {
        echo "❌ User NOT found!<br>";
        die();
    }
    
    // Step 2: Verify password
    echo "<br>Step 2: Verify password '{$test_password}'<br>";
    if (password_verify($test_password, $user['password_hash'])) {
        echo "✅ Password matches!<br>";
    } else {
        echo "❌ Password does NOT match!<br>";
        echo "<strong>This is why login fails!</strong><br>";
        die();
    }
    
    // Step 3: Check if active
    echo "<br>Step 3: Check if user is active<br>";
    if ($user['is_active'] == 1) {
        echo "✅ User is active<br>";
    } else {
        echo "❌ User is INACTIVE!<br>";
        die();
    }
    
    // Step 4: Check role assignment
    echo "<br>Step 4: Verify role assignment (role_id = {$test_role_id})<br>";
    $stmt = $pdo->prepare("
        SELECT r.role_name 
        FROM user_roles ur 
        JOIN roles r ON ur.role_id = r.id 
        WHERE ur.user_id = ? AND ur.role_id = ?
    ");
    $stmt->execute([$user['id'], $test_role_id]);
    $role = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($role) {
        echo "✅ Role assigned: {$role['role_name']}<br>";
        echo "<br><h3 style='color:green'>🎉 LOGIN SHOULD WORK!</h3>";
        echo "All checks passed. Try logging in at:<br>";
        echo "<a href='auth/login.php' target='_blank'>auth/login.php</a><br>";
    } else {
        echo "❌ Role NOT assigned to user!<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "<p>If all tests show ✅, login should work.</p>";
echo "<p>If any show ❌, that's your problem - see the fix suggestions above.</p>";
echo "<br><p><a href='auth/login.php'>Go to Login Page</a></p>";

echo "</body></html>";
?>