<?php
// includes/auth.php - Fixed version with session check
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: dashboard.php");
        exit();
    }
}

function getCurrentUser() {
    return $_SESSION['username'] ?? null;
}

function getUserName() {
    return $_SESSION['user_name'] ?? 'Guest';
}

function getUserRole() {
    return $_SESSION['user_role'] ?? 'guest';
}

function getUserEmail() {
    return $_SESSION['user_email'] ?? '';
}
?>