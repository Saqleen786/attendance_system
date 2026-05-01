<?php
// check_ajax.php - Ultimate test
header('Content-Type: application/json');

// Test database connection
try {
    require_once 'config/database.php';
    $db_status = 'Connected';
} catch(Exception $e) {
    $db_status = 'Failed: ' . $e->getMessage();
}

// Test session
session_start();
$session_status = isset($_SESSION['user_id']) ? 'Logged in' : 'Not logged in';

// Return all info
echo json_encode([
    'php_version' => phpversion(),
    'database' => $db_status,
    'session' => $session_status,
    'method' => $_SERVER['REQUEST_METHOD'],
    'timestamp' => date('Y-m-d H:i:s')
]);
?>