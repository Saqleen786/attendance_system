<?php
// fix_db.php - RUN ONCE
require_once 'config/database.php';

try {
    // Check and create admin_settings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Insert default settings
    $pdo->exec("
        INSERT IGNORE INTO admin_settings (setting_key, setting_value) VALUES 
        ('registration_enabled', '1'),
        ('auto_approve_teachers', '0'),
        ('require_email_verification', '0')
    ");
    
    // Create teacher_requests table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teacher_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            phone VARCHAR(20),
            address TEXT,
            qualification VARCHAR(255),
            experience INT DEFAULT 0,
            verification_token VARCHAR(100),
            token_expiry DATETIME,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            admin_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Add missing columns to users table
    $pdo->exec("
        ALTER TABLE users 
        ADD COLUMN IF NOT EXISTS status ENUM('pending', 'active', 'suspended') DEFAULT 'active',
        ADD COLUMN IF NOT EXISTS phone VARCHAR(20),
        ADD COLUMN IF NOT EXISTS address TEXT
    ");
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 10px; margin: 50px auto; max-width: 600px; text-align: center;'>";
    echo "<h2>✓ Database Fixed Successfully!</h2>";
    echo "<p>All required tables and columns have been created.</p>";
    echo "<hr>";
    echo "<p><strong>Admin Panel:</strong> <a href='admin/manage_requests.php'>Click here to manage teacher requests</a></p>";
    echo "<p><strong>Registration Page:</strong> <a href='register.php'>Click here to test registration</a></p>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; border-radius: 10px; margin: 50px auto; max-width: 600px;'>";
    echo "<h2>Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>