<?php
// test_sms_debug.php - Debug SMS functionality
require_once 'config/database.php';
require_once 'config/sms_config.php';

$result = null;
$test_phone = '9876543210'; // Change to your test number
$test_message = 'Test SMS from Attendance System';

if(isset($_GET['send'])) {
    $smsConfig = new SMSConfig();
    $result = $smsConfig->sendSMS($test_phone, $test_message);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SMS Debug Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>SMS Debug Test</h4>
            </div>
            <div class="card-body">
                <?php if($result): ?>
                    <div class="alert alert-<?php echo $result['success'] ? 'success' : 'danger'; ?>">
                        <strong>Result:</strong><br>
                        Success: <?php echo $result['success'] ? 'Yes' : 'No'; ?><br>
                        Message: <?php echo $result['message']; ?>
                    </div>
                <?php endif; ?>
                
                <form method="get">
                    <div class="mb-3">
                        <label>Test Phone Number:</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo $test_phone; ?>">
                    </div>
                    <div class="mb-3">
                        <label>Test Message:</label>
                        <textarea name="message" class="form-control" rows="3"><?php echo $test_message; ?></textarea>
                    </div>
                    <button type="submit" name="send" class="btn btn-primary">Send Test SMS</button>
                </form>
                
                <hr>
                
                <h5>Debug Information:</h5>
                <ul>
                    <li>PHP Version: <?php echo phpversion(); ?></li>
                    <li>CURL Enabled: <?php echo extension_loaded('curl') ? 'Yes' : 'No'; ?></li>
                    <li>JSON Enabled: <?php echo extension_loaded('json') ? 'Yes' : 'No'; ?></li>
                    <li>Config File: <?php echo file_exists('config/sms_config.php') ? 'Exists' : 'Missing'; ?></li>
                    <li>Logs Directory: <?php echo is_dir('sms_logs') ? 'Exists' : 'Missing'; ?></li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>