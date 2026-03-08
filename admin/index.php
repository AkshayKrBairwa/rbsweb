<?php
require_once '../app/config.php';
require_once '../app/auth.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect(ADMIN_URL . '/dashboard.php');
} else {
    // If not logged in, redirect to login
    redirect(ADMIN_URL . '/login.php');
}
?>
