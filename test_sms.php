<?php
require_once 'config/database.php';
require_once 'includes/sms_helper.php';

echo "<h2>Testing SMS Helper</h2>";

// Test the SMS helper
try {
    $smsHelper = new SMSHelper($pdo);
    echo "✓ SMSHelper class loaded successfully<br>";
    
    // Test sending a test SMS (replace with your phone number)
    $test_phone = "9876543210"; // Change to your actual phone number
    $test_message = "Test SMS from Attendance System - Working correctly!";
    
    echo "Testing SMS to: $test_phone<br>";
    
    $result = $smsHelper->sendAttendanceNotification(1, "Test Student", $test_phone, "present", date('Y-m-d'));
    
    if($result['success']) {
        echo "<span style='color:green'>✓ SMS sent successfully!</span><br>";
        echo "Response: " . $result['message'];
    } else {
        echo "<span style='color:red'>✗ SMS failed: " . $result['message'] . "</span><br>";
    }
    
} catch(Exception $e) {
    echo "<span style='color:red'>Error: " . $e->getMessage() . "</span><br>";
}
?>