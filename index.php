<?php
// index.php
// Landing page - redirects to login or dashboard

require_once 'config/config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    $role = getCurrentRole();
    redirect(getRoleDashboard($role));
} else {
    redirect(BASE_URL . '/auth/login.php');
}