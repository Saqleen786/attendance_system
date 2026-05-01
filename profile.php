<?php
session_start();
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

// Get user details
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get statistics for the user
$attendance_count = 0;
$students_marked = 0;

if($user['role'] == 'teacher') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE marked_by = ?");
    $stmt->execute([$user_id]);
    $attendance_count = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM attendance WHERE marked_by = ?");
    $stmt->execute([$user_id]);
    $students_marked = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Attendance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-bottom: 50px;
        }
        .profile-header {
            background: white;
            color: #333;
            padding: 40px 0;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 48px;
            color: white;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .info-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .info-label {
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Attendance Management System
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="add_student.php">Add Student</a></li>
                    <li class="nav-item"><a class="nav-link" href="mark_attendance.php">Mark Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" href="view_attendance.php">View Attendance</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar mx-auto">
                <i class="fas fa-user-circle fa-4x"></i>
            </div>
            <h2 class="mt-3"><?php echo htmlspecialchars($user['full_name']); ?></h2>
            <div class="mt-2">
                <span class="badge bg-primary px-3 py-2">
                    <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : 'chalkboard-teacher'; ?>"></i>
                    <?php echo ucfirst($user['role']); ?>
                </span>
                <span class="badge bg-secondary px-3 py-2 ms-2">
                    <i class="fas fa-calendar-alt"></i> Member since <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                </span>
            </div>
        </div>

        <div class="row">
            <!-- Left Column -->
            <div class="col-md-4">
                <div class="stat-card">
                    <i class="fas fa-clock fa-3x text-primary mb-2"></i>
                    <h3><?php echo $attendance_count; ?></h3>
                    <p class="text-muted mb-0">Attendance Records</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-users fa-3x text-success mb-2"></i>
                    <h3><?php echo $students_marked; ?></h3>
                    <p class="text-muted mb-0">Students Marked</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-calendar-check fa-3x text-info mb-2"></i>
                    <h3><?php echo date('d/m/Y'); ?></h3>
                    <p class="text-muted mb-0">Today's Date</p>
                </div>
                
                <div class="d-grid gap-2 mt-3">
                    <a href="edit_profile.php" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                    <a href="change_password.php" class="btn btn-warning">
                        <i class="fas fa-key"></i> Change Password
                    </a>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-md-8">
                <div class="info-card">
                    <h5 class="mb-3"><i class="fas fa-info-circle text-primary"></i> Profile Information</h5>
                    <hr>
                    <table class="table table-borderless">
                        <tr>
                            <td width="30%" class="info-label"><i class="fas fa-user"></i> Full Name:</td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        </tr>
                        <tr>
                            <td class="info-label"><i class="fas fa-user-tag"></i> Username:</td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                        </tr>
                        <tr>
                            <td class="info-label"><i class="fas fa-envelope"></i> Email:</td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                        </tr>
                        <tr>
                            <td class="info-label"><i class="fas fa-phone"></i> Phone:</td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></td>
                        </tr>
                        <tr>
                            <td class="info-label"><i class="fas fa-shield-alt"></i> Role:</td>
                            <td>
                                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'info'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label"><i class="fas fa-calendar-plus"></i> Joined:</td>
                            <td><?php echo date('F d, Y h:i A', strtotime($user['created_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>