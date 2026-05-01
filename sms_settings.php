<?php
session_start();
require_once 'includes/auth.php';
requireAdmin();
require_once 'config/database.php';

$message = '';
$error = '';

// Your Fast2SMS API Key
$YOUR_FAST2SMS_API_KEY = 'e1U1aH5crHsRsJnjeJIxx9HswnBH4vXZkHsad2keQBJHVxGSQhHwLLU14q77';

// Create sms_settings table if not exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sms_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_name VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Check if settings exist, if not insert default
    $stmt = $pdo->query("SELECT COUNT(*) FROM sms_settings");
    if($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO sms_settings (setting_name, setting_value) VALUES 
            ('sms_gateway', 'fast2sms'),
            ('fast2sms_api_key', ?),
            ('textlocal_api_key', ''),
            ('sms_enabled', '1')
        ");
        $stmt->execute([$YOUR_FAST2SMS_API_KEY]);
    }
} catch(PDOException $e) {
    // Table might already exist
}

// Load current settings with default values
$settings = [];
$defaults = [
    'sms_gateway' => 'fast2sms',
    'fast2sms_api_key' => $YOUR_FAST2SMS_API_KEY,
    'textlocal_api_key' => '',
    'sms_enabled' => '1'
];

try {
    $stmt = $pdo->query("SELECT setting_name, setting_value FROM sms_settings");
    while($row = $stmt->fetch()) {
        $settings[$row['setting_name']] = $row['setting_value'];
    }
} catch(PDOException $e) {
    // Query failed, use defaults
}

// Merge with defaults to ensure all keys exist
$settings = array_merge($defaults, $settings);

$current_gateway = $settings['sms_gateway'];
$fast2sms_key = $settings['fast2sms_api_key'];
$textlocal_key = $settings['textlocal_api_key'];
$sms_enabled = $settings['sms_enabled'];

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['save_settings'])) {
        $gateway = $_POST['gateway'];
        $fast2sms_api_key = trim($_POST['fast2sms_api_key'] ?? '');
        $textlocal_api_key = trim($_POST['textlocal_api_key'] ?? '');
        $sms_enabled = isset($_POST['sms_enabled']) ? '1' : '0';
        
        try {
            $stmt = $pdo->prepare("INSERT INTO sms_settings (setting_name, setting_value) VALUES (?, ?) 
                                   ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute(['sms_gateway', $gateway, $gateway]);
            $stmt->execute(['fast2sms_api_key', $fast2sms_api_key, $fast2sms_api_key]);
            $stmt->execute(['textlocal_api_key', $textlocal_api_key, $textlocal_api_key]);
            $stmt->execute(['sms_enabled', $sms_enabled, $sms_enabled]);
            
            $message = "SMS settings saved successfully!";
            
            // Update current values
            $current_gateway = $gateway;
            $fast2sms_key = $fast2sms_api_key;
            $textlocal_key = $textlocal_api_key;
            
        } catch(PDOException $e) {
            $error = "Error saving settings: " . $e->getMessage();
        }
    }
    
    // Handle test SMS
    if(isset($_POST['send_test'])) {
        $test_phone = preg_replace('/[^0-9]/', '', $_POST['test_phone'] ?? '');
        $test_message = $_POST['test_message'] ?? '';
        
        if(empty($test_phone)) {
            $test_error = "Please enter a phone number";
        } elseif(strlen($test_phone) != 10) {
            $test_error = "Phone number must be 10 digits";
        } else {
            if(empty($test_message)) {
                $test_message = "Test SMS from Attendance Management System. Your settings are working correctly!";
            }
            
            if($current_gateway == 'test') {
                // Log test mode SMS
                $log_dir = __DIR__ . '/sms_logs';
                if(!is_dir($log_dir)) {
                    mkdir($log_dir, 0777, true);
                }
                $log_file = $log_dir . '/test_sms_' . date('Y-m-d') . '.log';
                $log_entry = date('H:i:s') . " | To: $test_phone | Message: $test_message\n";
                file_put_contents($log_file, $log_entry, FILE_APPEND);
                
                $test_result = [
                    'success' => true, 
                    'message' => "✓ TEST MODE: SMS would be sent to $test_phone\n✓ Message logged to: sms_logs/test_sms_" . date('Y-m-d') . ".log"
                ];
            }
            elseif($current_gateway == 'fast2sms') {
                if(empty($fast2sms_key)) {
                    $test_error = "Please configure Fast2SMS API key first";
                } else {
                    $test_result = sendFast2SMS($test_phone, $test_message, $fast2sms_key);
                }
            }
            elseif($current_gateway == 'textlocal') {
                if(empty($textlocal_key)) {
                    $test_error = "Please configure TextLocal API key first";
                } else {
                    $test_result = sendTextLocal($test_phone, $test_message, $textlocal_key);
                }
            }
        }
    }
}

// Helper function for Fast2SMS
function sendFast2SMS($phone, $message, $api_key) {
    if(empty($api_key) || strlen($api_key) < 20) {
        return ['success' => false, 'message' => 'Invalid API key format. Please check your Fast2SMS API key.'];
    }
    
    $url = "https://www.fast2sms.com/dev/bulkV2";
    
    $data = [
        'authorization' => $api_key,
        'route' => 'q',
        'message' => $message,
        'numbers' => $phone,
        'sender_id' => 'FSTSMS',
        'language' => 'english',
        'flash' => 0
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded',
        'Cache-Control: no-cache'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if($curl_error) {
        return ['success' => false, 'message' => "Connection Error: $curl_error"];
    }
    
    if($httpCode == 401) {
        return ['success' => false, 'message' => "❌ Invalid API Key (Error 401). Please check your Fast2SMS API key."];
    }
    
    if($httpCode == 402) {
        return ['success' => false, 'message' => "❌ Insufficient Balance. Please recharge your Fast2SMS account."];
    }
    
    if($httpCode == 200) {
        $result = json_decode($response, true);
        if(isset($result['return']) && $result['return'] == true) {
            return [
                'success' => true, 
                'message' => "✓ SMS sent successfully to $phone!",
                'response' => $response
            ];
        } else {
            $error_msg = isset($result['message']) ? $result['message'] : 'Unknown error';
            return ['success' => false, 'message' => "Fast2SMS Error: $error_msg"];
        }
    }
    
    return ['success' => false, 'message' => "Failed to connect to Fast2SMS API. Please check your internet connection."];
}

// Helper function for TextLocal
function sendTextLocal($phone, $message, $api_key) {
    $fullNumber = '91' . $phone;
    $url = "https://api.textlocal.in/send/";
    $data = [
        'apikey' => $api_key,
        'numbers' => $fullNumber,
        'sender' => 'ATTEND',
        'message' => $message
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if($curl_error) {
        return ['success' => false, 'message' => "CURL Error: $curl_error"];
    }
    
    if($httpCode == 200) {
        $result = json_decode($response, true);
        if(isset($result['status']) && $result['status'] == 'success') {
            return ['success' => true, 'message' => '✓ Test SMS sent successfully via TextLocal!'];
        } else {
            $error_msg = isset($result['errors'][0]['message']) ? $result['errors'][0]['message'] : 'Unknown error';
            return ['success' => false, 'message' => "TextLocal Error: $error_msg"];
        }
    }
    
    return ['success' => false, 'message' => "Failed to connect to TextLocal API (HTTP $httpCode)"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Settings - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px 0;
        }
        .settings-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            margin-bottom: 30px;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
        }
        .gateway-option {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            margin-bottom: 15px;
        }
        .gateway-option:hover {
            transform: translateY(-5px);
        }
        .gateway-option.selected {
            border-color: #28a745;
            background-color: #f0fff4;
        }
        .api-key-display {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            word-break: break-all;
        }
        .success-badge {
            background: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="text-center mb-4">
                    <a href="dashboard.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <div class="settings-card">
                    <div class="card-header-custom">
                        <h4 class="mb-0">
                            <i class="fas fa-sms"></i> SMS Gateway Settings
                        </h4>
                        <p class="mb-0 mt-2">Configure SMS notifications for attendance alerts</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <!-- API Key Status -->
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <strong>API Key Configured!</strong> Your Fast2SMS API key has been automatically added.
                            <div class="api-key-display mt-2">
                                <i class="fas fa-key"></i> API Key: <?php echo substr($fast2sms_key, 0, 20); ?>...<?php echo substr($fast2sms_key, -10); ?>
                            </div>
                        </div>

                        <form method="POST">
                            <!-- SMS Enable/Disable -->
                            <div class="mb-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="sms_enabled" name="sms_enabled" 
                                           <?php echo $sms_enabled == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_enabled">
                                        <strong><i class="fas fa-power-off"></i> Enable SMS Notifications</strong>
                                    </label>
                                </div>
                                <small class="text-muted">Turn on/off all SMS notifications</small>
                            </div>

                            <!-- Gateway Selection -->
                            <h6 class="mb-3">Select SMS Gateway:</h6>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="gateway-option card text-center p-3 <?php echo $current_gateway == 'fast2sms' ? 'selected' : ''; ?>" 
                                         onclick="selectGateway('fast2sms')">
                                        <i class="fas fa-bolt fa-3x text-success mb-2"></i>
                                        <h6>⚡ Fast2SMS (Active)</h6>
                                        <small>100 free SMS/day - Your API key is set</small>
                                        <div class="mt-2">
                                            <input type="radio" name="gateway" value="fast2sms" <?php echo $current_gateway == 'fast2sms' ? 'checked' : ''; ?>>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="gateway-option card text-center p-3 <?php echo $current_gateway == 'test' ? 'selected' : ''; ?>" 
                                         onclick="selectGateway('test')">
                                        <i class="fas fa-flask fa-3x text-warning mb-2"></i>
                                        <h6>📝 Test Mode</h6>
                                        <small>No real SMS (Logs only)</small>
                                        <div class="mt-2">
                                            <input type="radio" name="gateway" value="test" <?php echo $current_gateway == 'test' ? 'checked' : ''; ?>>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Fast2SMS Settings -->
                            <div id="fast2sms_settings" class="gateway-settings mb-3">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Fast2SMS API Key Status:</strong>
                                    <div class="mt-2">
                                        <span class="success-badge">
                                            <i class="fas fa-check"></i> API Key Configured
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label>Fast2SMS API Key:</label>
                                    <input type="text" name="fast2sms_api_key" class="form-control" 
                                           value="<?php echo htmlspecialchars($fast2sms_key); ?>"
                                           placeholder="Your Fast2SMS API key">
                                    <small class="text-muted">Your API key is already added. Edit if needed.</small>
                                </div>
                            </div>
                            
                            <button type="submit" name="save_settings" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                        </form>

                        <hr class="my-4">

                        <!-- Test SMS Section -->
                        <h6><i class="fas fa-flask"></i> Test SMS</h6>
                        <form method="POST" class="mt-3">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <input type="text" name="test_phone" class="form-control" placeholder="10-digit phone number" required>
                                    <small class="text-muted">Enter Indian phone number (e.g., 9876543210)</small>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <input type="text" name="test_message" class="form-control" placeholder="Test message" 
                                           value="Test SMS from Attendance System">
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="send_test" class="btn btn-success w-100">
                                        <i class="fas fa-paper-plane"></i> Send Test SMS via Fast2SMS
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php if(isset($test_error)): ?>
                            <div class="alert alert-danger mt-3">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $test_error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(isset($test_result)): ?>
                            <div class="alert alert-<?php echo $test_result['success'] ? 'success' : 'danger'; ?> mt-3">
                                <i class="fas fa-<?php echo $test_result['success'] ? 'check-circle' : 'times-circle'; ?>"></i>
                                <?php echo nl2br($test_result['message']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Information Card -->
                <div class="card mt-3">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle"></i> Fast2SMS Information</h6>
                    </div>
                    <div class="card-body small">
                        <ul class="mb-0">
                            <li><strong>API Key Status:</strong> ✓ Configured</li>
                            <li><strong>Free SMS Limit:</strong> 100 SMS/day</li>
                            <li><strong>Works with:</strong> Indian mobile numbers only</li>
                            <li><strong>Sender ID:</strong> FSTSMS (Default)</li>
                            <li><strong>Test with:</strong> A valid 10-digit Indian mobile number</li>
                            <li class="text-success mt-2"><i class="fas fa-check"></i> Your API key has been updated!</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectGateway(gateway) {
            document.querySelectorAll('input[name="gateway"]').forEach(radio => {
                radio.checked = (radio.value === gateway);
            });
            
            document.querySelectorAll('.gateway-option').forEach(card => {
                card.classList.remove('selected');
                if(card.querySelector('input[value="' + gateway + '"]')) {
                    card.classList.add('selected');
                }
            });
            
            var fast2smsDiv = document.getElementById('fast2sms_settings');
            if(fast2smsDiv) {
                fast2smsDiv.style.display = gateway === 'fast2sms' ? 'block' : 'none';
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            var selectedGateway = document.querySelector('input[name="gateway"]:checked');
            if(selectedGateway) {
                selectGateway(selectedGateway.value);
            } else {
                selectGateway('fast2sms');
            }
        });
    </script>
</body>
</html>