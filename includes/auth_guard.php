<?php
// auth_guard.php
// Use this at the top of any page that must require login.
// Make sure config/db.php is included BEFORE this file.

if (!isset($_SESSION['user'])) {
    // Save the current URL so we can redirect back after login (optional feature)
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'profile.php';

    header("Location: auth.php");
    exit;
}
