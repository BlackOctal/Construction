<?php
// auth/logout.php
// Destroy session and redirect to login

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login
redirect(BASE_URL . '/auth/login.php');