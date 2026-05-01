<?php
session_start();
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$today = date('Y-m-d');
$message = '';
$error = '';

// Check if attendance already marked
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date = ?");
$stmt->execute([$today]);
$attendance_exists = $stmt->fetchColumn();

// Process form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
    if($attendance_exists) {
        $error = "Attendance already marked for today!";
    } else {
        $students = $_POST['students'] ?? [];
        $statuses = $_POST['status'] ?? [];
        $user_id = $_SESSION['user_id'];
        
        try {
            $pdo->beginTransaction();
            foreach($students as $student_id) {
                $status = $statuses[$student_id] ?? 'absent';
                $stmt = $pdo->prepare("INSERT INTO attendance (student_id, date, status, marked_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$student_id, $today, $status, $user_id]);
            }
            $pdo->commit();
            $message = "Attendance marked successfully for " . date('F d, Y');
            $attendance_exists = true;
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get students
$students = $pdo->query("SELECT * FROM students ORDER BY roll_number")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mark Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <nav class="navbar navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Attendance Management System</a>
            <a href="dashboard.php" class="btn btn-light">Dashboard</a>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-success text-white">
                <h4>Mark Attendance - <?php echo date('F d, Y'); ?></h4>
            </div>
            <div class="card-body">
                <?php if($attendance_exists): ?>
                    <div class="alert alert-warning">
                        Attendance already marked for today!
                        <a href="view_attendance.php" class="alert-link">View today's attendance</a>
                    </div>
                <?php else: ?>
                    <form method="POST" id="attendanceForm">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="studentsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Roll No</th>
                                        <th>Student Name</th>
                                        <th>Class</th>
                                        <th>Parent Phone</th>
                                        <th>Status</th>
                                        <th>Test SMS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($students as $index => $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td>
                                            <input type="hidden" name="students[]" value="<?php echo $student['id']; ?>">
                                            <?php 
                                            $phone = $student['parent_phone'] ?? '';
                                            if($phone):
                                            ?>
                                                <span class="badge bg-success"><?php echo $phone; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No phone</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <select name="status[<?php echo $student['id']; ?>]" class="form-select status-select">
                                                <option value="present">✅ Present</option>
                                                <option value="late">⏰ Late</option>
                                                <option value="absent">❌ Absent</option>
                                            </select>
                                        </td>
                                        <td>
                                            <?php if($phone): ?>
                                                <button type="button" class="btn btn-sm btn-info test-sms-btn" 
                                                        data-id="<?php echo $student['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($student['name']); ?>"
                                                        data-phone="<?php echo $phone; ?>">
                                                    <i class="fas fa-sms"></i> Test SMS
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>No Phone</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" name="save_attendance" class="btn btn-success btn-lg">Save Attendance</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- SMS Test Modal -->
    <div class="modal fade" id="smsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-sms"></i> Test SMS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Sending test SMS to:</p>
                    <div id="modalStudentInfo"></div>
                    <hr>
                    <div id="modalResult" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#studentsTable').DataTable({
            pageLength: 10,
            order: [[0, 'asc']]
        });
        
        // Test SMS button click
        $('.test-sms-btn').click(function() {
            var studentId = $(this).data('id');
            var studentName = $(this).data('name');
            var phone = $(this).data('phone');
            
            // Show modal
            $('#modalStudentInfo').html(`
                <strong>Student:</strong> ${studentName}<br>
                <strong>Phone:</strong> ${phone}
            `);
            $('#modalResult').html('<div class="alert alert-info">Sending SMS...</div>');
            
            var modal = new bootstrap.Modal(document.getElementById('smsModal'));
            modal.show();
            
            // Send AJAX
            $.ajax({
                url: 'send_test_sms.php',
                type: 'POST',
                data: {
                    student_name: studentName,
                    parent_phone: phone,
                    status: 'present'
                },
                dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        $('#modalResult').html('<div class="alert alert-success">✓ ' + response.message + '</div>');
                    } else {
                        $('#modalResult').html('<div class="alert alert-danger">✗ ' + response.message + '</div>');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Error:', xhr.responseText);
                    $('#modalResult').html('<div class="alert alert-danger">Error: Could not connect to server. Check console for details.</div>');
                }
            });
        });
    });
    </script>

    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>