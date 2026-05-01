<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $registration_enabled = isset($_POST['registration_enabled']) ? '1' : '0';
    $auto_approve = isset($_POST['auto_approve']) ? '1' : '0';
    $email_verification = isset($_POST['email_verification']) ? '1' : '0';
    
    try {
        $stmt = $pdo->prepare("UPDATE admin_settings SET setting_value = ? WHERE setting_key = 'registration_enabled'");
        $stmt->execute([$registration_enabled]);
        
        $stmt = $pdo->prepare("UPDATE admin_settings SET setting_value = ? WHERE setting_key = 'auto_approve_teachers'");
        $stmt->execute([$auto_approve]);
        
        $stmt = $pdo->prepare("UPDATE admin_settings SET setting_value = ? WHERE setting_key = 'require_email_verification'");
        $stmt->execute([$email_verification]);
        
        $_SESSION['message'] = "Settings updated successfully!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error updating settings!";
    }
}

header("Location: manage_requests.php");
exit();
?>