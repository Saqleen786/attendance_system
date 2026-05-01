<?php
// test_ajax.php - Debug file
header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'message' => 'AJAX is working correctly!',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => phpversion()
]);
?>