<?php
// emergency_login_all.php
// EMERGENCY LOGIN BYPASS - TEST ALL ROLES
// ⚠️ DELETE THIS FILE AFTER TESTING! MAJOR SECURITY RISK!

session_start();

// Handle role selection
if (isset($_GET['role'])) {
    $role = $_GET['role'];
    
    // Clear any existing session
    session_unset();
    
    switch ($role) {
        case 'admin':
            $_SESSION['user_id'] = 1;
            $_SESSION['username'] = 'admin';
            $_SESSION['full_name'] = 'System Administrator';
            $_SESSION['email'] = 'admin@constructionims.lk';
            $_SESSION['active_role'] = 'System Administrator';
            $_SESSION['site_id'] = null;
            $_SESSION['must_change_password'] = 0;
            header('Location: admin/dashboard.php');
            exit;
            
        case 'supervisor':
            $_SESSION['user_id'] = 2;
            $_SESSION['username'] = 'supervisor1';
            $_SESSION['full_name'] = 'Rajitha Perera';
            $_SESSION['email'] = 'supervisor@constructionims.lk';
            $_SESSION['active_role'] = 'Site Supervisor';
            $_SESSION['site_id'] = 1; // Colombo City Center
            $_SESSION['must_change_password'] = 0;
            header('Location: site_supervisor/dashboard.php');
            exit;
            
        case 'surveyor':
            $_SESSION['user_id'] = 3;
            $_SESSION['username'] = 'surveyor1';
            $_SESSION['full_name'] = 'Nimal Fernando';
            $_SESSION['email'] = 'surveyor@constructionims.lk';
            $_SESSION['active_role'] = 'Quantity Surveyor';
            $_SESSION['site_id'] = null;
            $_SESSION['must_change_password'] = 0;
            header('Location: quantity_surveyor/dashboard.php');
            exit;
            
        case 'director':
            $_SESSION['user_id'] = 4;
            $_SESSION['username'] = 'director1';
            $_SESSION['full_name'] = 'Kamal Silva';
            $_SESSION['email'] = 'director@constructionims.lk';
            $_SESSION['active_role'] = 'Operations Director';
            $_SESSION['site_id'] = null;
            $_SESSION['must_change_password'] = 0;
            header('Location: operations_director/dashboard.php');
            exit;
            
        case 'logout':
            session_unset();
            session_destroy();
            header('Location: emergency_login_all.php');
            exit;
            
        default:
            $error = "Invalid role selected!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Login Portal - Construction IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #004e89 0%, #ff6b35 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-portal {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 900px;
            width: 100%;
        }
        .warning-banner {
            background: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: bold;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .role-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px solid #dee2e6;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            display: block;
            color: inherit;
        }
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border-color: #ff6b35;
        }
        .role-card .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .role-card h3 {
            color: #004e89;
            margin-bottom: 10px;
        }
        .role-card p {
            color: #6c757d;
            margin-bottom: 0;
        }
        .role-card.admin { border-left: 5px solid #6f42c1; }
        .role-card.admin .icon { color: #6f42c1; }
        
        .role-card.supervisor { border-left: 5px solid #ff6b35; }
        .role-card.supervisor .icon { color: #ff6b35; }
        
        .role-card.surveyor { border-left: 5px solid #20c997; }
        .role-card.surveyor .icon { color: #20c997; }
        
        .role-card.director { border-left: 5px solid #004e89; }
        .role-card.director .icon { color: #004e89; }
    </style>
</head>
<body>
    <div class="login-portal">
        <div class="text-center mb-4">
            <i class="bi bi-building" style="font-size: 4rem; color: #004e89;"></i>
            <h1 class="mt-3">Construction IMS</h1>
            <p class="text-muted">Emergency Login Portal</p>
        </div>
        
        <div class="warning-banner">
            <i class="bi bi-exclamation-triangle-fill"></i>
            TESTING MODE - AUTHENTICATION BYPASSED<br>
            <small>DELETE THIS FILE BEFORE PRODUCTION!</small>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <a href="?role=admin" class="role-card admin">
                    <div class="text-center">
                        <i class="bi bi-shield-lock icon"></i>
                        <h3>System Administrator</h3>
                        <p>User Management & Configuration</p>
                        <hr>
                        <small class="text-muted">
                            <i class="bi bi-person"></i> admin<br>
                            <i class="bi bi-envelope"></i> admin@constructionims.lk
                        </small>
                    </div>
                </a>
            </div>
            
            <div class="col-md-6">
                <a href="?role=supervisor" class="role-card supervisor">
                    <div class="text-center">
                        <i class="bi bi-person-badge icon"></i>
                        <h3>Site Supervisor</h3>
                        <p>QR Scan, Inventory, Daily Usage</p>
                        <hr>
                        <small class="text-muted">
                            <i class="bi bi-person"></i> supervisor1<br>
                            <i class="bi bi-geo-alt"></i> Colombo City Center
                        </small>
                    </div>
                </a>
            </div>
            
            <div class="col-md-6">
                <a href="?role=surveyor" class="role-card surveyor">
                    <div class="text-center">
                        <i class="bi bi-calculator icon"></i>
                        <h3>Quantity Surveyor</h3>
                        <p>Upload PO, Generate QR, Assign Sites</p>
                        <hr>
                        <small class="text-muted">
                            <i class="bi bi-person"></i> surveyor1<br>
                            <i class="bi bi-envelope"></i> surveyor@constructionims.lk
                        </small>
                    </div>
                </a>
            </div>
            
            <div class="col-md-6">
                <a href="?role=director" class="role-card director">
                    <div class="text-center">
                        <i class="bi bi-diagram-3 icon"></i>
                        <h3>Operations Director</h3>
                        <p>Approve Requests, Analytics, Overview</p>
                        <hr>
                        <small class="text-muted">
                            <i class="bi bi-person"></i> director1<br>
                            <i class="bi bi-envelope"></i> director@constructionims.lk
                        </small>
                    </div>
                </a>
            </div>
        </div>
        
        <div class="alert alert-info mt-4">
            <h6><i class="bi bi-info-circle"></i> How to Use:</h6>
            <ol class="mb-0">
                <li>Click any role card above to instantly login as that user</li>
                <li>Test all features of that dashboard</li>
                <li>To switch roles, come back to this page</li>
                <li><strong>IMPORTANT:</strong> Delete this file when done testing!</li>
            </ol>
        </div>
        
        <div class="text-center mt-4">
            <a href="auth/login.php" class="btn btn-outline-primary">
                <i class="bi bi-box-arrow-in-right"></i> Go to Normal Login Page
            </a>
            <a href="test_database.php" class="btn btn-outline-secondary">
                <i class="bi bi-search"></i> Run Database Diagnostic
            </a>
        </div>
        
        <hr class="my-4">
        
        <div class="text-center">
            <h6>Quick Reference:</h6>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Key Features</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge" style="background: #6f42c1;">Admin</span></td>
                        <td>Add users, assign roles, activate/deactivate accounts</td>
                    </tr>
                    <tr>
                        <td><span class="badge" style="background: #ff6b35;">Supervisor</span></td>
                        <td>Scan QR, log daily usage, request materials, view inventory</td>
                    </tr>
                    <tr>
                        <td><span class="badge" style="background: #20c997;">Surveyor</span></td>
                        <td>Upload PO files, generate QR codes, assign to sites</td>
                    </tr>
                    <tr>
                        <td><span class="badge" style="background: #004e89;">Director</span></td>
                        <td>Approve/reject requests, view analytics, inventory overview</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>