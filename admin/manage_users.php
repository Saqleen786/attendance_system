<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$message = '';
$error = '';

// Handle user deletion
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    // Prevent admin from deleting themselves
    if($delete_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        try {
            // First check if user exists
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$delete_id]);
            $user = $stmt->fetch();
            
            if($user) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$delete_id]);
                $message = "User '" . htmlspecialchars($user['username']) . "' has been deleted successfully!";
            } else {
                $error = "User not found!";
            }
        } catch(PDOException $e) {
            $error = "Error deleting user: " . $e->getMessage();
        }
    }
}

// Handle role update
if(isset($_POST['update_role'])) {
    $user_id = (int)$_POST['user_id'];
    $new_role = $_POST['role'];
    
    if($user_id == $_SESSION['user_id']) {
        $error = "You cannot change your own role!";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $user_id]);
            $message = "User role updated successfully!";
        } catch(PDOException $e) {
            $error = "Error updating role: " . $e->getMessage();
        }
    }
}

// Handle status update (activate/suspend)
if(isset($_POST['update_status'])) {
    $user_id = (int)$_POST['user_id'];
    $new_status = $_POST['status'];
    
    if($user_id == $_SESSION['user_id']) {
        $error = "You cannot change your own status!";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);
            $message = "User status updated successfully!";
        } catch(PDOException $e) {
            $error = "Error updating status: " . $e->getMessage();
        }
    }
}

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Get statistics
$total_users = count($users);
$total_admins = 0;
$total_teachers = 0;
$active_users = 0;

foreach($users as $user) {
    if($user['role'] == 'admin') $total_admins++;
    if($user['role'] == 'teacher') $total_teachers++;
    if($user['status'] == 'active') $active_users++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .stats-card {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            color: white;
        }
        .stats-card.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stats-card.admins { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stats-card.teachers { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stats-card.active { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../dashboard.php">
                <i class="fas fa-graduation-cap"></i> Attendance Management System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="../dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="manage_requests.php"><i class="fas fa-user-plus"></i> Teacher Requests</a></li>
                    <li class="nav-item"><a class="nav-link" href="manage_users.php"><i class="fas fa-users-cog"></i> Manage Users</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Messages -->
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card total">
                    <h6>Total Users</h6>
                    <h2 class="mb-0"><?php echo $total_users; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card admins">
                    <h6>Administrators</h6>
                    <h2 class="mb-0"><?php echo $total_admins; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card teachers">
                    <h6>Teachers</h6>
                    <h2 class="mb-0"><?php echo $total_teachers; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card active">
                    <h6>Active Users</h6>
                    <h2 class="mb-0"><?php echo $active_users; ?></h2>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-header bg-dark text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-users"></i> System Users</h5>
                    <a href="add_user.php" class="btn btn-success btn-sm">
                        <i class="fas fa-user-plus"></i> Add New User
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="usersTable">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if($user['role'] == 'admin'): ?>
                                        <span class="badge bg-danger">
                                            <i class="fas fa-crown"></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-info">
                                            <i class="fas fa-chalkboard-teacher"></i> Teacher
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($user['status'] == 'active'): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check-circle"></i> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-ban"></i> Suspended
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <!-- Edit Button -->
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                                            data-bs-target="#editModal<?php echo $user['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- Delete Button (prevent self-deletion) -->
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Delete this user? This action cannot be undone!')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Edit Modal for each user -->
                            <div class="modal fade" id="editModal<?php echo $user['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title">
                                                <i class="fas fa-edit"></i> Edit User: <?php echo htmlspecialchars($user['username']); ?>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <!-- Update Role Form -->
                                            <form method="POST" class="mb-3">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Change Role</label>
                                                    <select name="role" class="form-control">
                                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                                        <option value="teacher" <?php echo $user['role'] == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                                    </select>
                                                </div>
                                                <button type="submit" name="update_role" class="btn btn-primary w-100">
                                                    <i class="fas fa-save"></i> Update Role
                                                </button>
                                            </form>
                                            
                                            <hr>
                                            
                                            <!-- Update Status Form -->
                                            <form method="POST">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Change Status</label>
                                                    <select name="status" class="form-control">
                                                        <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                        <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                    </select>
                                                </div>
                                                <button type="submit" name="update_status" class="btn btn-info w-100">
                                                    <i class="fas fa-sync"></i> Update Status
                                                </button>
                                            </form>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add User Button at Bottom -->
        <div class="text-center mt-4">
            <a href="add_user.php" class="btn btn-success btn-lg">
                <i class="fas fa-user-plus"></i> Add New User
            </a>
            <a href="../dashboard.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#usersTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                language: {
                    search: "Search users:",
                    lengthMenu: "Show _MENU_ entries per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ users",
                    emptyTable: "No users found"
                }
            });
        });
    </script>
</body>
</html>