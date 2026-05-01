<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$student_id = $_GET['id'] ?? null;
if(!$student_id) {
    header("Location: view_attendance.php");
    exit();
}

// Get student info
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if(!$student) {
    header("Location: view_attendance.php");
    exit();
}

// Get attendance history
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as marked_by_name 
    FROM attendance a 
    LEFT JOIN users u ON a.marked_by = u.id 
    WHERE a.student_id = ? 
    ORDER BY a.date DESC
");
$stmt->execute([$student_id]);
$attendance_history = $stmt->fetchAll();

// Calculate statistics
$total_days = count($attendance_history);
$present_days = 0;
$late_days = 0;
$absent_days = 0;

foreach($attendance_history as $record) {
    if($record['status'] == 'present') $present_days++;
    if($record['status'] == 'late') $late_days++;
    if($record['status'] == 'absent') $absent_days++;
}

$percentage = $total_days > 0 ? round((($present_days + $late_days) / $total_days) * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Attendance History - <?php echo htmlspecialchars($student['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>Attendance History: <?php echo htmlspecialchars($student['name']); ?></h4>
                <p class="mb-0">Roll Number: <?php echo htmlspecialchars($student['roll_number']); ?> | Class: <?php echo htmlspecialchars($student['class']); ?></p>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="alert alert-info">
                            <h5>Total Days</h5>
                            <h3><?php echo $total_days; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="alert alert-success">
                            <h5>Present</h5>
                            <h3><?php echo $present_days; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="alert alert-warning">
                            <h5>Late</h5>
                            <h3><?php echo $late_days; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="alert alert-danger">
                            <h5>Absent</h5>
                            <h3><?php echo $absent_days; ?></h3>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-success">
                    <h5>Overall Attendance Percentage: <?php echo $percentage; ?>%</h5>
                    <div class="progress">
                        <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%"></div>
                    </div>
                </div>
                
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Marked By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($attendance_history as $record): ?>
                        <tr>
                            <td><?php echo date('F d, Y', strtotime($record['date'])); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $record['status'] == 'present' ? 'success' : ($record['status'] == 'late' ? 'warning' : 'danger'); ?>">
                                    <?php echo strtoupper($record['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($record['marked_by_name'] ?? 'System'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <a href="view_attendance.php" class="btn btn-secondary">Back to Attendance</a>
            </div>
        </div>
    </div>
</body>
</html>