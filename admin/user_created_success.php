<?php
// admin/user_created_success.php
// Display generated password after user creation

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('System Administrator');

// Get new user info from session
if (!isset($_SESSION['new_user_created'])) {
    redirect('dashboard.php');
}

$new_user = $_SESSION['new_user_created'];
unset($_SESSION['new_user_created']); // Clear it so page can't be refreshed

$page_title = "User Created Successfully";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="bi bi-check-circle"></i> User Created Successfully!</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <i class="bi bi-person-check"></i> 
                        The user account has been created successfully.
                    </div>
                    
                    <h5>User Details:</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">Username:</th>
                            <td><strong><?php echo htmlspecialchars($new_user['username']); ?></strong></td>
                        </tr>
                        <tr>
                            <th>Full Name:</th>
                            <td><?php echo htmlspecialchars($new_user['full_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td><?php echo htmlspecialchars($new_user['email']); ?></td>
                        </tr>
                    </table>
                    
                    <div class="alert alert-warning">
                        <h5><i class="bi bi-key"></i> Temporary Password</h5>
                        <p class="mb-2">Please provide the following temporary password to the user:</p>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control form-control-lg text-center" 
                                   id="tempPassword" 
                                   value="<?php echo htmlspecialchars($new_user['temp_password']); ?>" 
                                   readonly>
                            <button class="btn btn-outline-secondary" type="button" 
                                    onclick="copyPassword()">
                                <i class="bi bi-clipboard"></i> Copy
                            </button>
                        </div>
                        <p class="mb-0 small">
                            <i class="bi bi-info-circle"></i> 
                            The user will be required to change this password upon first login.
                        </p>
                    </div>
                    
                    <div class="alert alert-info">
                        <strong>Next Steps:</strong>
                        <ol class="mb-0">
                            <li>Copy the temporary password above</li>
                            <li>Share credentials with the user (via secure channel)</li>
                            <li>User should log in at: <code><?php echo BASE_URL; ?>/auth/login.php</code></li>
                            <li>User will be prompted to change password on first login</li>
                        </ol>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="dashboard.php" class="btn btn-primary btn-lg">
                            <i class="bi bi-arrow-left"></i> Back to Admin Dashboard
                        </a>
                        <button onclick="window.print()" class="btn btn-outline-secondary">
                            <i class="bi bi-printer"></i> Print This Page
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyPassword() {
    const passwordField = document.getElementById('tempPassword');
    passwordField.select();
    passwordField.setSelectionRange(0, 99999); // For mobile
    
    navigator.clipboard.writeText(passwordField.value).then(function() {
        showToast('Password copied to clipboard!', 'success');
    }, function() {
        // Fallback
        document.execCommand('copy');
        showToast('Password copied!', 'success');
    });
}

// Auto-copy on page load for convenience
window.addEventListener('load', function() {
    showToast('User created successfully! Temporary password is displayed below.', 'success');
});
</script>

<style>
@media print {
    .btn, nav, .alert-info { display: none; }
    .alert-warning { border: 2px solid #000; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>