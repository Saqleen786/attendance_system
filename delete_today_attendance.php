<?php
require_once 'includes/auth.php';
requireAdmin();
require_once 'config/database.php';

$today = date('Y-m-d');

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM attendance WHERE date = ?");
        $stmt->execute([$today]);
        $deleted = $stmt->rowCount();
        
        $_SESSION['success_message'] = "Today's attendance has been deleted successfully! ($deleted records)";
        header("Location: mark_attendance.php");
        exit();
    } catch(Exception $e) {
        $error = "Error deleting attendance: " . $e->getMessage();
    }
}

// Check if attendance exists
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date = ?");
$stmt->execute([$today]);
$exists = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Today's Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h4>Delete Today's Attendance</h4>
            </div>
            <div class="card-body">
                <?php if($exists): ?>
                    <div class="alert alert-warning">
                        <h5>Warning!</h5>
                        <p>You are about to delete attendance for <strong><?php echo date('F d, Y'); ?></strong></p>
                        <p>This action cannot be undone!</p>
                    </div>
                    <form method="POST">
                        <button type="submit" name="confirm_delete" class="btn btn-danger" onclick="return confirm('Are you absolutely sure? This will delete all attendance records for today!')">
                            Yes, Delete Today's Attendance
                        </button>
                        <a href="mark_attendance.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        No attendance records found for today.
                    </div>
                    <a href="mark_attendance.php" class="btn btn-primary">Go to Mark Attendance</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>