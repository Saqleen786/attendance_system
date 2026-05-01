<?php
// RUN THIS FILE ONCE TO FIX PASSWORD ISSUES
// After running, DELETE this file for security

require_once 'config/database.php';

// Hash passwords properly
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$teacher_password = password_hash('teacher123', PASSWORD_DEFAULT);

try {
    // Update or insert admin user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->execute([$admin_password]);
        echo "Admin password updated successfully!<br>";
    } else {
        // Insert new admin
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', $admin_password, 'admin@example.com', 'Administrator', 'admin']);
        echo "Admin user created successfully!<br>";
    }
    
    // Update or insert teacher user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'teacher'");
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        // Update existing teacher
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'teacher'");
        $stmt->execute([$teacher_password]);
        echo "Teacher password updated successfully!<br>";
    } else {
        // Insert new teacher
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['teacher', $teacher_password, 'teacher@example.com', 'Demo Teacher', 'teacher']);
        echo "Teacher user created successfully!<br>";
    }
    
    echo "<br><strong>Now you can login with:</strong><br>";
    echo "Admin - Username: admin, Password: admin123<br>";
    echo "Teacher - Username: teacher, Password: teacher123<br>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>