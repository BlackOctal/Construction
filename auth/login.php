<?php
// auth/login.php
// Login page and authentication handler

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect(getRoleDashboard(getCurrentRole()));
}

$error = '';
$roles_list = [];

// Fetch available roles
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, role_name FROM roles ORDER BY role_name");
    $roles_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "System error. Please try again later.";
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_id = intval($_POST['role_id'] ?? 0);
    
    if (empty($username) || empty($password) || empty($role_id)) {
        $error = "All fields are required.";
    } else {
        try {
            // Get user by username
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if user is active
                if ($user['is_active'] != 1) {
                    $error = "Your account has been deactivated. Please contact the administrator.";
                } else {
                    // Verify user has the selected role
                    $stmt = $db->prepare("
                        SELECT r.role_name 
                        FROM user_roles ur 
                        JOIN roles r ON ur.role_id = r.id 
                        WHERE ur.user_id = ? AND ur.role_id = ?
                    ");
                    $stmt->execute([$user['id'], $role_id]);
                    $role = $stmt->fetch();
                    
                    if ($role) {
                        // Successful login
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['active_role'] = $role['role_name'];
                        $_SESSION['site_id'] = $user['site_id'];
                        $_SESSION['must_change_password'] = $user['must_change_password'];
                        
                        // Check if must change password
                        if ($user['must_change_password'] == 1) {
                            redirect(BASE_URL . '/auth/change_password.php');
                        } else {
                            redirect(getRoleDashboard($role['role_name']));
                        }
                    } else {
                        $error = "You do not have the selected role assigned to your account.";
                    }
                }
            } else {
                $error = "Invalid username or password.";
            }
        } catch (PDOException $e) {
            $error = "System error. Please try again later.";
            error_log("Login error: " . $e->getMessage());
        }
    }
}

$page_title = "Login - Construction IMS";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/styles.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <i class="bi bi-building" style="font-size: 3rem; color: var(--primary-blue);"></i>
            </div>
            
            <h2 class="text-center">Construction IMS</h2>
            <p class="text-center subtitle">Inventory Management System</p>
            
            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required autofocus>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <div class="mb-4">
                    <label for="role_id" class="form-label">Select Role</label>
                    <select class="form-select" id="role_id" name="role_id" required>
                        <option value="">-- Choose Role --</option>
                        <?php foreach ($roles_list as $role): ?>
                        <option value="<?php echo $role['id']; ?>" 
                            <?php echo (isset($_POST['role_id']) && $_POST['role_id'] == $role['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </button>
            </form>
            
            <div class="mt-4 text-center text-muted">
                <small>
                    <strong>Demo Credentials:</strong><br>
                    Admin: admin / Admin@123<br>
                    Supervisor: supervisor1 / Super@123
                </small>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>