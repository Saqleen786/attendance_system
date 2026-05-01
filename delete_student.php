<?php
require_once 'includes/auth.php';
requireLogin();
requireAdmin(); // Only admin can delete students
require_once 'config/database.php';

$message = '';
$error = '';

if(isset($_GET['id']) && is_numeric($_GET['id'])) {
    $student_id = $_GET['id'];
    
    try {
        // First, get student name for message
        $stmt = $pdo->prepare("SELECT name, roll_number FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if($student) {
            // Begin transaction
            $pdo->beginTransaction();
            
            // Delete attendance records first (foreign key constraint)
            $stmt = $pdo->prepare("DELETE FROM attendance WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $attendance_deleted = $stmt->rowCount();
            
            // Delete student
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success_message'] = "Student '{$student['name']}' (Roll: {$student['roll_number']}) has been deleted successfully. 
                                            {$attendance_deleted} attendance record(s) were also removed.";
        } else {
            $_SESSION['error_message'] = "Student not found!";
        }
    } catch(PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        error_log("Delete Student Error: " . $e->getMessage());
        $_SESSION['error_message'] = "Error deleting student. Please try again.";
    }
} else {
    $_SESSION['error_message'] = "Invalid student ID!";
}

// Redirect back to appropriate page
$redirect_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'add_student.php';
header("Location: " . $redirect_page);
exit();
?>