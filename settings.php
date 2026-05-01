<?php
session_start();
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$message = '';
$error = '';

// Get user preferences
$stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$settings = $stmt->fetch();

if(!$settings) {
    $settings = [
        'theme' => 'light',
        'notifications' => 1,
        'email_alerts' => 1,
        'items_per_page' => 10
    ];
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $theme = $_POST['theme'];
    $notifications = isset($_POST['notifications']) ? 1 : 0;
    $email_alerts = isset($_POST['email_alerts']) ? 1 : 0;
    $items_per_page = $_POST['items_per_page'];
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM user_settings WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        if($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare("UPDATE user_settings SET theme = ?, notifications = ?, email_alerts = ?, items_per_page = ? WHERE user_id = ?");
            $stmt->execute([$theme, $notifications, $email_alerts, $items_per_page, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO user_settings (user_id, theme, notifications, email_alerts, items_per_page) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $theme, $notifications, $email_alerts, $items_per_page]);
        }
        
        $message = "Settings saved successfully!";
    } catch(PDOException $e) {
        $error = "Error saving settings: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h4><i class="fas fa-cog"></i> Application Settings</h4>
                    </div>
                    <div class="card-body">
                        <?php if($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label>Theme Preference</label>
                                <select name="theme" class="form-control">
                                    <option value="light" <?php echo $settings['theme'] == 'light' ? 'selected' : ''; ?>>Light Theme</option>
                                    <option value="dark" <?php echo $settings['theme'] == 'dark' ? 'selected' : ''; ?>>Dark Theme</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label>Items Per Page</label>
                                <select name="items_per_page" class="form-control">
                                    <option value="10" <?php echo $settings['items_per_page'] == 10 ? 'selected' : ''; ?>>10 items</option>
                                    <option value="25" <?php echo $settings['items_per_page'] == 25 ? 'selected' : ''; ?>>25 items</option>
                                    <option value="50" <?php echo $settings['items_per_page'] == 50 ? 'selected' : ''; ?>>50 items</option>
                                    <option value="100" <?php echo $settings['items_per_page'] == 100 ? 'selected' : ''; ?>>100 items</option>
                                </select>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="notifications" name="notifications" 
                                       <?php echo $settings['notifications'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="notifications">Enable system notifications</label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="email_alerts" name="email_alerts" 
                                       <?php echo $settings['email_alerts'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="email_alerts">Receive email alerts</label>
                            </div>
                            
                            <button type="submit" class="btn btn-info w-100">Save Settings</button>
                            <a href="profile.php" class="btn btn-secondary w-100 mt-2">Back to Profile</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>