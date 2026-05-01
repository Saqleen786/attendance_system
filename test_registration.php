<?php
// test_registration.php - Test if teacher_requests table exists
require_once 'config/database.php';

// Check if table exists
$stmt = $pdo->query("SHOW TABLES LIKE 'teacher_requests'");
if($stmt->rowCount() == 0) {
    echo "Creating teacher_requests table...<br>";
    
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
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "Table created successfully!<br>";
}

// Insert a test request
$test_username = 'test_teacher_' . time();
$test_password = password_hash('test123', PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO teacher_requests (username, password, email, full_name, phone, status) 
                           VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$test_username, $test_password, 'test@example.com', 'Test Teacher', '9876543210']);
    echo "Test registration created! Username: $test_username, Password: test123<br>";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

// Show all requests
$requests = $pdo->query("SELECT * FROM teacher_requests")->fetchAll();
echo "<h3>Current Requests:</h3>";
echo "<pre>";
print_r($requests);
echo "</pre>";

echo "<br><a href='admin/manage_requests.php'>Go to Manage Requests</a>";
?>