<?php
session_start();
require_once 'config/database.php';

$message = '';
$error = '';
$success = '';

// Check if admin_settings table exists, if not create it
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin_settings'");
    if($stmt->rowCount() == 0) {
        // Create tables if they don't exist
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            );
            
            INSERT IGNORE INTO admin_settings (setting_key, setting_value) VALUES 
            ('registration_enabled', '1'),
            ('auto_approve_teachers', '0'),
            ('require_email_verification', '0');
        ");
    }
    
    // Check if registration is enabled
    $stmt = $pdo->prepare("SELECT setting_value FROM admin_settings WHERE setting_key = 'registration_enabled'");
    $stmt->execute();
    $registration_enabled = $stmt->fetchColumn();
    
    if($registration_enabled != '1') {
        header("Location: index.php?msg=registration_closed");
        exit();
    }
} catch(PDOException $e) {
    // If table doesn't exist, assume registration is enabled
    $registration_enabled = '1';
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $qualification = trim($_POST['qualification']);
    $experience = (int)$_POST['experience'];
    
    // Validation
    if(empty($username) || empty($password) || empty($full_name) || empty($email)) {
        $error = "All required fields must be filled!";
    } elseif(strlen($username) < 4) {
        $error = "Username must be at least 4 characters!";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address!";
    } else {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            $user_exists = $stmt->rowCount();
            
            $stmt = $pdo->prepare("SELECT id FROM teacher_requests WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            $request_exists = $stmt->rowCount();
            
            if($user_exists > 0 || $request_exists > 0) {
                $error = "Username or email already exists! Please use different credentials.";
            } else {
                // Generate verification token
                $verification_token = bin2hex(random_bytes(32));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                // Hash password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert into teacher_requests
                $stmt = $pdo->prepare("INSERT INTO teacher_requests 
                                       (username, password, email, full_name, phone, address, qualification, experience, 
                                        verification_token, token_expiry, status) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$username, $password_hash, $email, $full_name, $address, $phone, $qualification, $experience, 
                               $verification_token, $token_expiry]);
                
                $success = "Registration submitted successfully! Please wait for admin approval.";
                
                // Clear form data
                $username = $full_name = $email = $phone = $address = $qualification = '';
                $experience = 0;
            }
        } catch(PDOException $e) {
            $error = "Registration error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration - Attendance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1235d1 0%, #0d0218 100%);
            min-height: 100vh;
            padding: 50px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-card {
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        .register-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .register-body {
            padding: 40px;
            background: white;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            transform: translateY(-2px);
        }
        .btn-register {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(40, 167, 69, 0.5);
        }
        .password-strength {
            height: 5px;
            margin-top: 8px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .requirements {
            font-size: 12px;
            margin-top: 5px;
        }
        .requirements i {
            margin-right: 5px;
        }
        .requirements .valid {
            color: #28a745;
        }
        .requirements .invalid {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-7">
                <div class="register-card">
                    <div class="register-header">
                        <i class="fas fa-chalkboard-teacher fa-4x mb-3"></i>
                        <h2>Teacher Registration</h2>
                        <p class="mb-0">Join our Attendance Management System</p>
                    </div>
                    <div class="register-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($success): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="registerForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-user"></i> Username <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" name="username" required 
                                           value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>"
                                           pattern="[a-zA-Z0-9_]{4,20}" 
                                           title="4-20 characters, letters, numbers, underscore only">
                                    <small class="text-muted">4-20 characters, letters and numbers only</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-user-tie"></i> Full Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" name="full_name" required
                                           value="<?php echo isset($full_name) ? htmlspecialchars($full_name) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-envelope"></i> Email Address <span class="text-danger">*</span>
                                    </label>
                                    <input type="email" class="form-control" name="email" required
                                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-phone"></i> Phone Number
                                    </label>
                                    <input type="tel" class="form-control" name="phone"
                                           value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i> Password <span class="text-danger">*</span>
                                    </label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="progress password-strength">
                                        <div class="progress-bar" id="strengthBar" style="width: 0%"></div>
                                    </div>
                                    <div class="requirements" id="passwordRequirements">
                                        <small><i class="fas fa-circle" id="lengthReq"></i> At least 6 characters</small><br>
                                        <small><i class="fas fa-circle" id="numberReq"></i> At least 1 number</small><br>
                                        <small><i class="fas fa-circle" id="letterReq"></i> At least 1 letter</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-check-circle"></i> Confirm Password <span class="text-danger">*</span>
                                    </label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <div id="passwordMatch" class="small mt-1"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-graduation-cap"></i> Qualification
                                </label>
                                <input type="text" class="form-control" name="qualification" 
                                       placeholder="e.g., B.Ed, M.Sc Computer Science"
                                       value="<?php echo isset($qualification) ? htmlspecialchars($qualification) : ''; ?>">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-briefcase"></i> Years of Experience
                                    </label>
                                    <input type="number" class="form-control" name="experience" min="0" max="50"
                                           value="<?php echo isset($experience) ? $experience : 0; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> Address
                                </label>
                                <textarea class="form-control" name="address" rows="2"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-register w-100">
                                <i class="fas fa-paper-plane"></i> Submit Registration
                            </button>
                            
                            <div class="text-center mt-3">
                                <a href="index.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left"></i> Back to Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Account Responsibility</h6>
                    <p>You are responsible for maintaining the confidentiality of your account credentials.</p>
                    
                    <h6>2. Acceptable Use</h6>
                    <p>You agree to use the system only for legitimate attendance management purposes.</p>
                    
                    <h6>3. Data Accuracy</h6>
                    <p>You are responsible for ensuring all attendance records are accurate and truthful.</p>
                    
                    <h6>4. Account Approval</h6>
                    <p>All registrations require admin approval before account activation.</p>
                    
                    <h6>5. Termination</h6>
                    <p>The admin reserves the right to suspend or terminate accounts violating these terms.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength meter
        $('#password').on('keyup', function() {
            var password = $(this).val();
            var strength = 0;
            
            // Length check
            if(password.length >= 6) {
                strength += 33;
                $('#lengthReq').removeClass('fa-circle').addClass('fa-check-circle text-success');
            } else {
                $('#lengthReq').removeClass('fa-check-circle').addClass('fa-circle text-danger');
            }
            
            // Number check
            if(password.match(/[0-9]+/)) {
                strength += 33;
                $('#numberReq').removeClass('fa-circle').addClass('fa-check-circle text-success');
            } else {
                $('#numberReq').removeClass('fa-check-circle').addClass('fa-circle text-danger');
            }
            
            // Letter check
            if(password.match(/[a-zA-Z]+/)) {
                strength += 34;
                $('#letterReq').removeClass('fa-circle').addClass('fa-check-circle text-success');
            } else {
                $('#letterReq').removeClass('fa-check-circle').addClass('fa-circle text-danger');
            }
            
            $('#strengthBar').css('width', strength + '%');
            
            if(strength < 34) {
                $('#strengthBar').removeClass('bg-success bg-warning').addClass('bg-danger');
            } else if(strength < 67) {
                $('#strengthBar').removeClass('bg-success bg-danger').addClass('bg-warning');
            } else {
                $('#strengthBar').removeClass('bg-danger bg-warning').addClass('bg-success');
            }
        });
        
        // Password match validation
        $('#confirm_password, #password').on('keyup', function() {
            var password = $('#password').val();
            var confirm = $('#confirm_password').val();
            
            if(confirm.length > 0) {
                if(password === confirm) {
                    $('#passwordMatch').html('<i class="fas fa-check-circle text-success"></i> Passwords match!').css('color', 'green');
                } else {
                    $('#passwordMatch').html('<i class="fas fa-times-circle text-danger"></i> Passwords do not match!').css('color', 'red');
                }
            } else {
                $('#passwordMatch').html('');
            }
        });
        
        // Form validation
        $('#registerForm').on('submit', function(e) {
            var password = $('#password').val();
            var confirm = $('#confirm_password').val();
            
            if(password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
            } else if(password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
            }
        });
    </script>
</body>
</html>