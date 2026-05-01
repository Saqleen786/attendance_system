<?php
// direct_test.php - Test without AJAX
require_once 'config/database.php';

$phone = '9876543210'; // Change to your test number
$name = 'Test Student';
$status = 'present';
$date = date('d/m/Y');

$message = "Attendance Alert: Your child {$name} was {$status} on {$date}";

// Create logs directory
if(!is_dir('sms_logs')) {
    mkdir('sms_logs', 0777, true);
}

// Log SMS
$log_file = 'sms_logs/test_' . date('Y-m-d') . '.txt';
$log_entry = date('H:i:s') . " | To: {$phone} | Msg: {$message}\n";
file_put_contents($log_file, $log_entry, FILE_APPEND);

echo "<h2>SMS Test Results</h2>";
echo "<p><strong>Phone:</strong> {$phone}</p>";
echo "<p><strong>Message:</strong> {$message}</p>";
echo "<p><strong>Log file:</strong> {$log_file}</p>";
echo "<p><strong>Status:</strong> SMS logged successfully!</p>";
echo "<p><a href='mark_attendance.php'>Go back to Mark Attendance</a></p>";
?>