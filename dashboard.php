<?php
// dashboard.php - General dashboard that redirects based on user role
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Check if user is logged in
requireLogin();

// Redirect based on user role
switch (getCurrentUserRole()) {
    case 'admin':
        header("Location: dashboard_admin.php");
        break;
    case 'support':
        header("Location: dashboard_support.php");
        break;
    case 'field':
        header("Location: dashboard_engineer.php");
        break;
    default:
        // If no valid role, logout
        header("Location: logout.php");
        break;
}
exit;
?>