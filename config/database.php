<?php
// Database configuration file
$host = 'localhost';
$dbname = 'attendance_system';
$username = 'root';
$password = '';

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Set character set to UTF-8
    $pdo->exec("SET NAMES utf8mb4");
    
} catch(PDOException $e) {
    // Log error and show user-friendly message
    error_log("Database Connection Error: " . $e->getMessage());
    die("Sorry, we are experiencing technical difficulties. Please try again later.");
}

// Function to get total students count
function getTotalStudents($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM students");
    return $stmt->fetchColumn();
}

// Function to get today's attendance summary
function getTodayAttendanceSummary($pdo) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            COUNT(*) as total
        FROM attendance 
        WHERE date = ?
    ");
    $stmt->execute([$today]);
    return $stmt->fetch();
}

// Function to get student attendance percentage
function getStudentAttendancePercentage($pdo, $student_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(CASE WHEN status IN ('present', 'late') THEN 1 END) as present_days,
                COUNT(*) as total_days
            FROM attendance 
            WHERE student_id = ?
        ");
        $stmt->execute([$student_id]);
        $result = $stmt->fetch();
        
        if($result && $result['total_days'] > 0) {
            return round(($result['present_days'] / $result['total_days']) * 100, 2);
        }
        return 0;
    } catch(PDOException $e) {
        error_log("Error calculating attendance percentage: " . $e->getMessage());
        return 0;
    }
}

// Function to get all students with their attendance percentage
function getAllStudentsWithPercentage($pdo) {
    $students = $pdo->query("SELECT * FROM students ORDER BY roll_number")->fetchAll();
    
    foreach($students as &$student) {
        $student['percentage'] = getStudentAttendancePercentage($pdo, $student['id']);
    }
    
    return $students;
}
?>