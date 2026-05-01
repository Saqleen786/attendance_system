<?php
// Simple working version first
require_once '../config/database.php';
session_start();

// Simple authentication check
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SESSION['user_role'] != 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$message = '';
$error = '';

// Handle approve
if(isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM teacher_requests WHERE id = ?");
        $stmt->execute([$id]);
        $request = $stmt->fetch();
        
        if($request) {
            // Insert into users
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, phone, address, role) 
                                   VALUES (?, ?, ?, ?, ?, ?, 'teacher')");
            $stmt->execute([
                $request['username'],
                $request['password'],
                $request['email'],
                $request['full_name'],
                $request['phone'],
                $request['address']
            ]);
            
            // Update request
            $stmt = $pdo->prepare("UPDATE teacher_requests SET status = 'approved' WHERE id = ?");
            $stmt->execute([$id]);
            
            $message = "Teacher approved successfully!";
        }
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle reject
if(isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $stmt = $pdo->prepare("UPDATE teacher_requests SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Request rejected!";
}

// Get all requests
$requests = $pdo->query("SELECT * FROM teacher_requests ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Teacher Requests</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>Teacher Registration Requests</h4>
            </div>
            <div class="card-body">
                <?php if($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($requests as $req): ?>
                        <tr>
                            <td><?php echo $req['id']; ?></td>
                            <td><?php echo htmlspecialchars($req['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($req['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($req['email']); ?></strong></td>
                            <td>
                                <?php if($req['status'] == 'pending'): ?>
                                    <span class="badge bg-warning">Pending</span>
                                <?php elseif($req['status'] == 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                            <td>
                                <?php if($req['status'] == 'pending'): ?>
                                    <a href="?approve=<?php echo $req['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Approve?')">Approve</a>
                                    <a href="?reject=<?php echo $req['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject?')">Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <a href="../dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>