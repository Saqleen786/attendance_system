<?php
require_once 'includes/auth.php';
requireLogin();
requireAdmin(); // Only admin can edit attendance
require_once 'config/database.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'] ?? null;
    $date = $_POST['date'] ?? null;
    $status = $_POST['status'] ?? null;
    
    if($student_id && $date && $status) {
        try {
            $stmt = $pdo->prepare("UPDATE attendance SET status = ?, marked_by = ? WHERE student_id = ? AND date = ?");
            $stmt->execute([$status, $_SESSION['user_id'], $student_id, $date]);
            
            $_SESSION['success_message'] = "Attendance status updated successfully!";
        } catch(PDOException $e) {
            $_SESSION['error_message'] = "Error updating attendance: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Invalid data provided!";
    }
}

header("Location: view_attendance.php?date=" . urlencode($date));
exit();
?>