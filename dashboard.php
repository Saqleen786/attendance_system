<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

// Get statistics
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'present'");
$stmt->execute([$today]);
$total_present_today = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'absent'");
$stmt->execute([$today]);
$total_absent_today = $stmt->fetchColumn();

// Get recent attendance
$recent_attendance = $pdo->query("
    SELECT a.*, s.name, s.roll_number, u.full_name as marked_by_name 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    LEFT JOIN users u ON a.marked_by = u.id
    ORDER BY a.date DESC, a.created_at DESC LIMIT 10
")->fetchAll();

// Get pending teacher requests for admin
$pending_requests = [];
$total_pending = 0;
if($user_role == 'admin') {
    $stmt = $pdo->query("SELECT * FROM teacher_requests WHERE status = 'pending' ORDER BY created_at DESC");
    $pending_requests = $stmt->fetchAll();
    $total_pending = count($pending_requests);
    
    // Get other statistics for admin
    $total_teachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Attendance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-card {
            border-radius: 15px;
            transition: transform 0.3s;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            cursor: pointer;
        }
        .pending-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 5px 10px;
            font-size: 12px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        .request-item {
            transition: background 0.3s;
            cursor: pointer;
        }
        .request-item:hover {
            background: #f8f9fa;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Attendance Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="add_student.php"><i class="fas fa-user-plus"></i> Add Student</a></li>
                    <li class="nav-item"><a class="nav-link" href="mark_attendance.php"><i class="fas fa-calendar-check"></i> Mark Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" href="view_attendance.php"><i class="fas fa-eye"></i> View Attendance</a></li>
                    <?php if($user_role == 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="admin/manage_users.php"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                        <li class="nav-item"><a class="nav-link" href="sms_settings.php"><i class="fas fa-sms"></i> SMS Settings</a></li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($user_name); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                            <li><a class="dropdown-item" href="change_password.php"><i class="fas fa-key"></i> Change Password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3><i class="fas fa-hand-peace"></i> Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h3>
                    <p class="mb-0">Today is <?php echo date('l, F d, Y'); ?> | Role: <strong><?php echo ucfirst($user_role); ?></strong></p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-calendar-alt fa-3x"></i>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card stat-card bg-primary text-white" onclick="window.location.href='add_student.php'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Students</h6>
                                <h2 class="mb-0"><?php echo $total_students; ?></h2>
                            </div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                        <small>Registered students</small>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card stat-card bg-success text-white" onclick="window.location.href='view_attendance.php?date=<?php echo $today; ?>'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Present Today</h6>
                                <h2 class="mb-0"><?php echo $total_present_today; ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-3x opacity-50"></i>
                        </div>
                        <small><?php echo date('F d, Y'); ?></small>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card stat-card bg-danger text-white" onclick="window.location.href='view_attendance.php?date=<?php echo $today; ?>'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Absent Today</h6>
                                <h2 class="mb-0"><?php echo $total_absent_today; ?></h2>
                            </div>
                            <i class="fas fa-times-circle fa-3x opacity-50"></i>
                        </div>
                        <small><?php echo date('F d, Y'); ?></small>
                    </div>
                </div>
            </div>
            
            <?php if($user_role == 'admin'): ?>
            <div class="col-md-3 mb-3">
                <div class="card dashboard-card stat-card bg-info text-white" onclick="window.location.href='admin/manage_requests.php'">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Teachers</h6>
                                <h2 class="mb-0"><?php echo $total_teachers; ?></h2>
                            </div>
                            <i class="fas fa-chalkboard-teacher fa-3x opacity-50"></i>
                        </div>
                        <small>Active teachers</small>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Admin Specific Section: Pending Approvals -->
        <?php if($user_role == 'admin' && $total_pending > 0): ?>
        <div class="card mb-4 border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="fas fa-user-clock"></i> Pending Teacher Approvals
                    <span class="badge bg-danger float-end"><?php echo $total_pending; ?> Pending</span>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Qualification</th>
                                <th>Experience</th>
                                <th>Request Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pending_requests as $request): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($request['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($request['username']); ?></td>
                                <td><?php echo htmlspecialchars($request['email']); ?></td>
                                <td><?php echo htmlspecialchars($request['qualification'] ?: '-'); ?></td>
                                <td><?php echo $request['experience'] ?: 0; ?> years</span></td>
                                <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                                <td>
                                    <a href="admin/manage_requests.php?approve=<?php echo $request['id']; ?>" 
                                       class="btn btn-sm btn-success" onclick="return confirm('Approve this teacher?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="admin/manage_requests.php?reject=<?php echo $request['id']; ?>" 
                                       class="btn btn-sm btn-danger" onclick="return confirm('Reject this request?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                            data-bs-target="#viewRequestModal<?php echo $request['id']; ?>">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                 </strong>
                            </tr>
                            
                            <!-- View Request Modal -->
                            <div class="modal fade" id="viewRequestModal<?php echo $request['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title">Teacher Application Details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <table class="table table-borderless">
                                                <tr><th width="35%">Full Name:</th><td><?php echo htmlspecialchars($request['full_name']); ?></td></tr>
                                                <tr><th>Username:</th><td><?php echo htmlspecialchars($request['username']); ?></td></tr>
                                                <tr><th>Email:</th><td><?php echo htmlspecialchars($request['email']); ?></td></tr>
                                                <tr><th>Phone:</th><td><?php echo htmlspecialchars($request['phone'] ?: 'Not provided'); ?></td></tr>
                                                <tr><th>Qualification:</th><td><?php echo htmlspecialchars($request['qualification'] ?: 'Not provided'); ?></td></tr>
                                                <tr><th>Experience:</th><td><?php echo $request['experience']; ?> years</td></tr>
                                                <tr><th>Address:</th><td><?php echo nl2br(htmlspecialchars($request['address'] ?: 'Not provided')); ?></td></tr>
                                                <tr><th>Request Date:</th><td><?php echo date('F d, Y h:i A', strtotime($request['created_at'])); ?></td></tr>
                                            </table>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <a href="admin/manage_requests.php?approve=<?php echo $request['id']; ?>" class="btn btn-success">Approve</a>
                                            <a href="admin/manage_requests.php?reject=<?php echo $request['id']; ?>" class="btn btn-danger">Reject</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-3">
                    <a href="admin/manage_requests.php" class="btn btn-outline-warning">
                        <i class="fas fa-list"></i> View All Requests
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Two Column Layout -->
        <div class="row">
            <!-- Quick Actions Column -->
            <div class="col-md-6 mb-4">
                <div class="card dashboard-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="mark_attendance.php" class="btn btn-success btn-lg">
                                <i class="fas fa-calendar-check"></i> Mark Today's Attendance
                            </a>
                            <a href="add_student.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus"></i> Add New Student
                            </a>
                            <?php if($user_role == 'admin'): ?>
                                <a href="admin/manage_users.php" class="btn btn-info btn-lg">
                                    <i class="fas fa-users-cog"></i> Manage Users
                                </a>
                                <a href="register.php" class="btn btn-warning btn-lg">
                                    <i class="fas fa-user-plus"></i> Register New Teacher
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity Column -->
            <div class="col-md-6 mb-4">
                <div class="card dashboard-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Recent Attendance Activity</h5>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if(count($recent_attendance) > 0): ?>
                            <?php foreach($recent_attendance as $record): ?>
                                <div class="alert alert-info alert-sm mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($record['name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($record['roll_number']); ?></small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?php echo $record['status'] == 'present' ? 'success' : ($record['status'] == 'late' ? 'warning' : 'danger'); ?>">
                                                <?php echo strtoupper($record['status']); ?>
                                            </span><br>
                                            <small><?php echo date('M d, Y', strtotime($record['date'])); ?></small>
                                        </div>
                                    </div>
                                    <?php if($record['marked_by_name']): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-user-check"></i> Marked by: <?php echo htmlspecialchars($record['marked_by_name']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No attendance records yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Admin Summary Cards -->
        <?php if($user_role == 'admin'): ?>
        <div class="row">
            <div class="col-md-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line"></i> System Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h6>Total Students</h6>
                                    <h3><?php echo $total_students; ?></h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h6>Total Teachers</h6>
                                    <h3><?php echo $total_teachers; ?></h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h6>Total Users</h6>
                                    <h3><?php echo $total_users; ?></h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h6>Pending Approvals</h6>
                                    <h3 class="text-warning"><?php echo $total_pending; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <footer class="mt-5 py-3 bg-dark text-white text-center">
        <div class="container">
            <small>&copy; <?php echo date('Y'); ?> Attendance Management System. All rights reserved.</small>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh pending requests count every 30 seconds (admin only)
        <?php if($user_role == 'admin'): ?>
        setInterval(function() {
            $.ajax({
                url: 'check_pending_requests.php',
                method: 'GET',
                success: function(response) {
                    var data = JSON.parse(response);
                    if(data.pending > 0) {
                        // Update the badge if needed
                        $('.pending-badge').text(data.pending);
                    }
                }
            });
        }, 30000);
        <?php endif; ?>
        
        // Add animation to cards
        $('.stat-card').click(function() {
            $(this).css('transform', 'scale(0.98)');
            setTimeout(() => {
                $(this).css('transform', '');
            }, 200);
        });
    </script>
</body>
</html>