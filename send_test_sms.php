<?php
// send_test_sms.php - Simplified working version
session_start();

// Simple response function
function sendResponse($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit();
}

// Check login
if(!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Please login first');
}

// Check POST request
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    sendResponse(false, 'Invalid request method');
}

// Get data
$student_name = isset($_POST['student_name']) ? trim($_POST['student_name']) : '';
$parent_phone = isset($_POST['parent_phone']) ? trim($_POST['parent_phone']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : 'present';

// Validate
if(empty($student_name)) {
    sendResponse(false, 'Student name is missing');
}

if(empty($parent_phone)) {
    sendResponse(false, 'Phone number is missing');
}

// Clean phone
$parent_phone = preg_replace('/[^0-9]/', '', $parent_phone);

if(strlen($parent_phone) != 10) {
    sendResponse(false, 'Phone number must be 10 digits');
}

// Create message
$date = date('d/m/Y');
$status_text = ucfirst($status);
$message = "Attendance Alert: Your child {$student_name} was {$status_text} on {$date}";

// Create logs directory
$log_dir = __DIR__ . '/sms_logs';
if(!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
}

// Log SMS
$log_file = $log_dir . '/sms_' . date('Y-m-d') . '.txt';
$log_entry = date('H:i:s') . " | To: {$parent_phone} | Status: {$status} | Msg: {$message}\n";
file_put_contents($log_file, $log_entry, FILE_APPEND);

// Return success
sendResponse(true, "✓ SMS logged successfully! (Test Mode) Would send to: {$parent_phone}");
?>