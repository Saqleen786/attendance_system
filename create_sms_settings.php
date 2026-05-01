<?php
// Run this file once to create sms_settings.php
$content = '<?php
session_start();
require_once "includes/auth.php";
requireAdmin();
require_once "config/database.php";

$message = "";
$error = "";

// Create sms_settings table if not exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sms_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO sms_settings (setting_key, setting_value) VALUES 
        (\'sms_gateway\', \'test\'),
        (\'fast2sms_api_key\', \'\'),
        (\'textlocal_api_key\', \'\'),
        (\'sms_enabled\', \'1\')
    ");
    $stmt->execute();
} catch(PDOException $e) {}

// Load current settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM sms_settings");
while($row = $stmt->fetch()) {
    $settings[$row[\'setting_key\']] = $row[\'setting_value\'];
}

$current_gateway = $settings[\'sms_gateway\'] ?? \'test\';
$fast2sms_key = $settings[\'fast2sms_api_key\'] ?? \'\';
$textlocal_key = $settings[\'textlocal_api_key\'] ?? \'\';
$sms_enabled = $settings[\'sms_enabled\'] ?? \'1\';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $gateway = $_POST["gateway"];
    $fast2sms_api_key = trim($_POST["fast2sms_api_key"]);
    $textlocal_api_key = trim($_POST["textlocal_api_key"]);
    $sms_enabled = isset($_POST["sms_enabled"]) ? "1" : "0";
    
    try {
        $stmt = $pdo->prepare("INSERT INTO sms_settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute(["sms_gateway", $gateway, $gateway]);
        $stmt->execute(["fast2sms_api_key", $fast2sms_api_key, $fast2sms_api_key]);
        $stmt->execute(["textlocal_api_key", $textlocal_api_key, $textlocal_api_key]);
        $stmt->execute(["sms_enabled", $sms_enabled, $sms_enabled]);
        
        $message = "SMS settings saved successfully!";
    } catch(PDOException $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>SMS Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>SMS Settings</h4>
            </div>
            <div class="card-body">
                <p>SMS settings page created successfully!</p>
                <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>';
?>

<?php
$file_path = __DIR__ . '/sms_settings.php';
if(file_put_contents($file_path, $content)) {
    echo "✓ sms_settings.php created successfully!<br>";
    echo "File size: " . filesize($file_path) . " bytes<br>";
    echo "<a href='sms_settings.php'>Click here to access SMS Settings</a>";
} else {
    echo "✗ Failed to create file!";
}
?>