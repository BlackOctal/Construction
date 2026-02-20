<?php
// admin/dashboard.php
// System Administrator Panel

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireRole('System Administrator');

$db = getDB();

// Get stats
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'site_supervisors' => 0,
    'total_roles' => 0
];

try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stats['active_users'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("
        SELECT COUNT(DISTINCT u.id) as count 
        FROM users u 
        JOIN user_roles ur ON u.id = ur.user_id 
        JOIN roles r ON ur.role_id = r.id 
        WHERE r.role_name = 'Site Supervisor'
    ");
    $stats['site_supervisors'] = $stmt->fetch()['count'];
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM roles");
    $stats['total_roles'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    error_log("Admin stats error: " . $e->getMessage());
}

// Get all users
$users = [];
try {
    $stmt = $db->query("
        SELECT u.*, 
            GROUP_CONCAT(r.role_name SEPARATOR ', ') as roles,
            s.site_name
        FROM users u
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r ON ur.role_id = r.id
        LEFT JOIN sites s ON u.site_id = s.id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Users fetch error: " . $e->getMessage());
}

// Get all roles and sites for Add User form
$roles = [];
$sites = [];
try {
    $stmt = $db->query("SELECT id, role_name FROM roles ORDER BY role_name");
    $roles = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT id, site_name FROM sites WHERE status = 'Active' ORDER BY site_name");
    $sites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Roles/Sites fetch error: " . $e->getMessage());
}

$page_title = "System Administrator Panel";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="dashboard-header">
        <h3><i class="bi bi-shield-lock"></i> System Administrator Panel</h3>
        <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['email']); ?></p>
    </div>
    
    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card" style="border-left: 4px solid #004e89;">
                <div class="label">Total Users</div>
                <div class="number"><?php echo $stats['total_users']; ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left: 4px solid #28a745;">
                <div class="label">Active Users</div>
                <div class="number text-success"><?php echo $stats['active_users']; ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left: 4px solid #ff6b35;">
                <div class="label">Site Supervisors</div>
                <div class="number" style="color: #ff6b35;"><?php echo $stats['site_supervisors']; ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="border-left: 4px solid #6f42c1;">
                <div class="label">Roles</div>
                <div class="number" style="color: #6f42c1;"><?php echo $stats['total_roles']; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#manage-users">
                <i class="bi bi-people"></i> Manage Users
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#add-user">
                <i class="bi bi-person-plus"></i> Add New User
            </button>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Manage Users Tab -->
        <div class="tab-pane fade show active" id="manage-users">
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Username</th>
                                    <th>Name</th>
                                    <th>Role(s)</th>
                                    <th>Site</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><small><?php echo htmlspecialchars($user['roles'] ?? 'No roles'); ?></small></td>
                                    <td><?php echo htmlspecialchars($user['site_name'] ?? 'N/A'); ?></td>
                                                                        <td>
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge badge-active">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="toggle_user_status.php" style="display:inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <?php if ($user['id'] != getCurrentUserId()): // Can't deactivate self ?>
                                                <?php if ($user['is_active']): ?>
                                                    <button type="submit" name="action" value="deactivate" 
                                                            class="btn btn-sm btn-danger btn-deactivate">
                                                        <i class="bi bi-x-circle"></i> Deactivate
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" name="action" value="activate" 
                                                            class="btn btn-sm btn-success btn-activate">
                                                        <i class="bi bi-check-circle"></i> Activate
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small">Current User</span>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Add New User Tab -->
        <div class="tab-pane fade" id="add-user">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person-plus"></i> Create New User</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="add_user.php" id="addUserForm">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="username" class="form-label">Username *</label>
                                        <input type="text" class="form-control" id="username" 
                                               name="username" required>
                                        <small class="text-muted">No spaces, lowercase recommended</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" 
                                               name="email" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="full_name" 
                                           name="full_name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role_ids" class="form-label">Assign Role(s) *</label>
                                    <div class="border rounded p-3">
                                        <?php foreach ($roles as $role): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="role_ids[]" value="<?php echo $role['id']; ?>" 
                                                   id="role_<?php echo $role['id']; ?>">
                                            <label class="form-check-label" for="role_<?php echo $role['id']; ?>">
                                                <?php echo htmlspecialchars($role['role_name']); ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <small class="text-muted">User can have multiple roles</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="site_input" class="form-label">Assign to Site (Optional)</label>
                                    <input type="text" class="form-control" id="site_input" 
                                           name="site_input" list="siteList" 
                                           placeholder="Type to search or add new site">
                                    <datalist id="siteList">
                                        <?php foreach ($sites as $site): ?>
                                        <option value="<?php echo htmlspecialchars($site['site_name']); ?>" 
                                                data-id="<?php echo $site['id']; ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                    <input type="hidden" name="site_id" id="site_id">
                                    <small class="text-muted">Select existing site or type new site name</small>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> 
                                    <strong>Default Password:</strong> A temporary password will be automatically generated. 
                                    The user will be required to change it on first login.
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-person-plus"></i> Create User
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card shadow">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bi bi-question-circle"></i> Help</h6>
                        </div>
                        <div class="card-body">
                            <h6>Password Policy:</h6>
                            <ul class="small">
                                <li>System generates secure random password</li>
                                <li>User must change on first login</li>
                                <li>Minimum 8 characters required</li>
                            </ul>
                            
                            <hr>
                            
                            <h6>Multi-Role Assignment:</h6>
                            <ul class="small">
                                <li>Users can have multiple roles</li>
                                <li>They select which role to use at login</li>
                                <li>Useful for cross-functional staff</li>
                            </ul>
                            
                            <hr>
                            
                            <h6>Site Assignment:</h6>
                            <ul class="small">
                                <li>Primary site for Site Supervisors</li>
                                <li>Can be changed later</li>
                                <li>New sites auto-created if typed</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Site input handler - match existing or flag as new
document.getElementById('site_input').addEventListener('change', function() {
    const input = this.value;
    const options = document.querySelectorAll('#siteList option');
    let found = false;
    
    options.forEach(option => {
        if (option.value === input) {
            document.getElementById('site_id').value = option.getAttribute('data-id');
            found = true;
        }
    });
    
    if (!found && input) {
        // New site - will be created on backend
        document.getElementById('site_id').value = 'new:' + input;
    }
});

// Form validation
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    const roleCheckboxes = document.querySelectorAll('input[name="role_ids[]"]:checked');
    if (roleCheckboxes.length === 0) {
        e.preventDefault();
        alert('Please select at least one role for the user.');
        return false;
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>