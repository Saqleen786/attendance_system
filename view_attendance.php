<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$search = isset($_GET['search']) ? $_GET['search'] : '';
$class_filter = isset($_GET['class']) ? $_GET['class'] : '';

// Build query
$query = "SELECT s.id, s.roll_number, s.name, s.class, a.status, a.date, u.full_name as marked_by
          FROM students s 
          LEFT JOIN attendance a ON s.id = a.student_id AND a.date = :date
          LEFT JOIN users u ON a.marked_by = u.id
          WHERE 1=1";
$params = [':date' => $selected_date];

if($search) {
    $query .= " AND (s.name LIKE :search OR s.roll_number LIKE :search)";
    $params[':search'] = "%$search%";
}

if($class_filter) {
    $query .= " AND s.class = :class";
    $params[':class'] = $class_filter;
}

$query .= " ORDER BY s.roll_number";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate percentage for each student
$percentage_query = "SELECT s.id, 
                     COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) as present_days,
                     COUNT(a.id) as total_days
                     FROM students s
                     LEFT JOIN attendance a ON s.id = a.student_id
                     GROUP BY s.id";
$percentages = $pdo->query($percentage_query)->fetchAll(PDO::FETCH_ASSOC);

$percentage_map = [];
foreach($percentages as $p) {
    $percentage = $p['total_days'] > 0 ? round(($p['present_days'] / $p['total_days']) * 100, 2) : 0;
    $percentage_map[$p['id']] = $percentage;
}

// Get unique classes for filter
$classes = $pdo->query("SELECT DISTINCT class FROM students ORDER BY class")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">📚 Attendance Management System</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="add_student.php">Add Student</a></li>
                    <li class="nav-item"><a class="nav-link" href="mark_attendance.php">Mark Attendance</a></li>
                    <li class="nav-item"><a class="nav-link active" href="view_attendance.php">View Attendance</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h4><i class="fas fa-eye"></i> View Attendance Records</h4>
            </div>
            <div class="card-body">
                <!-- Search and Filter Form -->
                <form method="GET" class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="date" class="form-label">Select Date</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo $selected_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="class" class="form-label">Filter by Class</label>
                            <select class="form-control" id="class" name="class">
                                <option value="">All Classes</option>
                                <?php foreach($classes as $class): ?>
                                    <option value="<?php echo $class; ?>" <?php echo $class_filter == $class ? 'selected' : ''; ?>>
                                        <?php echo $class; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search Student</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Name or Roll Number" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary d-block w-100">
                                <i class="fas fa-search"></i> Filter Results
                            </button>
                        </div>
                    </div>
                </form>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Showing attendance for: <?php echo date('F d, Y', strtotime($selected_date)); ?></strong>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="attendanceTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Roll Number</th>
                                <th>Student Name</th>
                                <th>Class</th>
                                <th>Status</th>
                                <th>Marked By</th>
                                <th>Attendance %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($attendance_data as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($record['name']); ?></td>
                                <td><?php echo htmlspecialchars($record['class']); ?></td>
                                <td>
                                    <?php if($record['status']): ?>
                                        <span class="badge bg-<?php echo $record['status'] == 'present' ? 'success' : ($record['status'] == 'late' ? 'warning' : 'danger'); ?>">
                                            <i class="fas fa-<?php echo $record['status'] == 'present' ? 'check' : ($record['status'] == 'late' ? 'clock' : 'times'); ?>"></i>
                                            <?php echo strtoupper($record['status']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-question"></i> NOT MARKED
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($record['marked_by']): ?>
                                        <small><i class="fas fa-user-check"></i> <?php echo htmlspecialchars($record['marked_by']); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $percentage = $percentage_map[$record['id']] ?? 0;
                                    $badge_color = $percentage >= 75 ? 'success' : ($percentage >= 60 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge bg-<?php echo $badge_color; ?>"><?php echo $percentage; ?>%</span>
                                    <div class="progress mt-1" style="height: 5px;">
                                        <div class="progress-bar bg-<?php echo $badge_color; ?>" 
                                             style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#attendanceTable').DataTable({
                pageLength: 25,
                order: [[0, 'asc']],
                language: {
                    search: "Search in table:",
                    lengthMenu: "Show _MENU_ entries per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>