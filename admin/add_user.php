<?php
session_start();
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$message = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    
    // Validation
    $errors = [];
    if(empty($username)) {
        $errors[] = "Username is required";
    }
    if(empty($password)) {
        $errors[] = "Password is required";
    }
    if($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    if(strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    if(empty($full_name)) {
        $errors[] = "Full name is required";
    }
    if(empty($email)) {
        $errors[] = "Email is required";
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if(empty($errors)) {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if($stmt->rowCount() > 0) {
                $error = "Username or email already exists!";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role, status) 
                                       VALUES (?, ?, ?, ?, ?, 'active')");
                $stmt->execute([$username, $password_hash, $email, $full_name, $role]);
                $message = "User created successfully!";
                header("refresh:2; url=manage_users.php");
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 50px 0;
        }
        .form-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .form-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .form-body {
            padding: 30px;
            background: white;
        }
        .btn-create {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            padding: 12px;
            font-weight: bold;
        }
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="form-card">
                    <div class="form-header">
                        <i class="fas fa-user-plus fa-3x mb-3"></i>
                        <h3>Add New User</h3>
                        <p class="mb-0">Create a new teacher or admin account</p>
                    </div>
                    <div class="form-body">
                        <?php if($message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user"></i> Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <small class="text-muted">Unique username for login</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">
                                    <i class="fas fa-user-tie"></i> Full Name
                                </label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    <i class="fas fa-lock"></i> Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">
                                    <i class="fas fa-check-circle"></i> Confirm Password
                                </label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div id="passwordMatch" class="small mt-1"></div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="role" class="form-label">
                                    <i class="fas fa-shield-alt"></i> User Role
                                </label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value="teacher">👨‍🏫 Teacher</option>
                                    <option value="admin">👑 Administrator</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-create w-100">
                                <i class="fas fa-save"></i> Create User
                            </button>
                            
                            <a href="manage_users.php" class="btn btn-secondary w-100 mt-2">
                                <i class="fas fa-arrow-left"></i> Back to Users List
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password match validation
        document.getElementById('confirm_password').addEventListener('keyup', function() {
            var password = document.getElementById('password').value;
            var confirm = this.value;
            var matchDiv = document.getElementById('passwordMatch');
            
            if(confirm.length > 0) {
                if(password === confirm) {
                    matchDiv.innerHTML = '<i class="fas fa-check-circle text-success"></i> Passwords match!';
                    matchDiv.style.color = 'green';
                } else {
                    matchDiv.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Passwords do not match!';
                    matchDiv.style.color = 'red';
                }
            } else {
                matchDiv.innerHTML = '';
            }
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>