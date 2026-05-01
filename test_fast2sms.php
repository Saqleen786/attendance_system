<?php
require_once 'config/sms_config.php';

$result = null;
$phone = '';
$message = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $phone = $_POST['phone'];
    $message = $_POST['message'];
    
    if(empty($message)) {
        $message = "Test SMS from Attendance Management System - Your Fast2SMS API is working correctly! Time: " . date('Y-m-d H:i:s');
    }
    
    $smsConfig = new SMSConfig();
    $smsConfig->setGateway('fast2sms');
    $result = $smsConfig->sendSMS($phone, $message);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Fast2SMS API</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4>Test Fast2SMS API</h4>
                        <small>API Key: iBU37MNdAk5ywcSI1rnegRD694psVKCbHEaT8QGYhFPWuXxO2jtQu0Dqk5UmR4y286gcKWxLVi7CBvjI</small>
                    </div>
                    <div class="card-body">
                        <?php if($result): ?>
                            <div class="alert alert-<?php echo $result['success'] ? 'success' : 'danger'; ?>">
                                <strong><?php echo $result['success'] ? '✓ Success!' : '✗ Failed!'; ?></strong><br>
                                <?php echo $result['message']; ?>
                                <?php if(isset($result['response'])): ?>
                                    <br><small>Response: <?php echo htmlspecialchars($result['response']); ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label>Phone Number (10 digits):</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($phone); ?>" 
                                       placeholder="9876543210" required pattern="[0-9]{10}">
                            </div>
                            <div class="mb-3">
                                <label>Message (Optional):</label>
                                <textarea name="message" class="form-control" rows="3" 
                                          placeholder="Enter your message here..."><?php echo htmlspecialchars($message); ?></textarea>
                                <small class="text-muted">Leave empty for auto-generated test message</small>
                            </div>
                            <button type="submit" class="btn btn-primary">Send Test SMS</button>
                        </form>
                        
                        <hr>
                        <div class="alert alert-info">
                            <strong>Your Fast2SMS API Key is configured!</strong><br>
                            • Free limit: 100 SMS/day<br>
                            • Each SMS can be up to 160 characters<br>
                            • Make sure phone number has 10 digits
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>