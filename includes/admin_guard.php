<?php
// admin_guard.php
// Protect admin-only pages
// REQUIREMENTS:
// - config/db.php must be included before this file
// - user session must exist
// - user role must be 'admin'

if (!isset($_SESSION['user'])) {
    // Not logged in → go to login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'admin/dashboard.php';
    header("Location: ../auth.php");
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    // Logged in but not admin → redirect to home
    header("Location: ../index.php");
    exit;
}
