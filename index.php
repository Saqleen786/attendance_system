<?php
session_start();
require_once 'config/database.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if(empty($username) || empty($password)) {
        $error = "Please enter username and password";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            
            session_regenerate_id(true);
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Attendance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* PREMIUM BACKGROUND OPTION 1: Animated Gradient */
        body.option1 {
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* PREMIUM BACKGROUND OPTION 2: Particles Effect */
        body.option2 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }

        body.option2::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: particleMove 20s linear infinite;
        }

        @keyframes particleMove {
            0% { transform: translateY(0); }
            100% { transform: translateY(-50px); }
        }

        /* PREMIUM BACKGROUND OPTION 3: Waves Pattern */
        body.option3 {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }

        body.option3::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.1)" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') repeat-x;
            background-size: cover;
            animation: wave 10s linear infinite;
        }

        @keyframes wave {
            0% { background-position-x: 0; }
            100% { background-position-x: 1440px; }
        }

        /* PREMIUM BACKGROUND OPTION 4: Glass Morphism Premium */
        body.option4 {
            background: url('https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=1920&h=1080&fit=crop') center/cover fixed;
            position: relative;
        }

        body.option4::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8));
        }

        /* PREMIUM BACKGROUND OPTION 5: Tech Circuit */
        body.option5 {
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            position: relative;
        }

        body.option5::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.1"><path fill="none" stroke="white" stroke-width="0.5" d="M10,10 L30,10 L30,30 L10,30 Z M50,50 L70,50 L70,70 L50,70 Z M80,20 L90,20 L90,30 L80,30 Z M20,80 L40,80 L40,90 L20,90 Z"/><circle cx="20" cy="20" r="2" fill="white"/><circle cx="60" cy="60" r="2" fill="white"/><circle cx="85" cy="25" r="2" fill="white"/><circle cx="30" cy="85" r="2" fill="white"/></svg>');
            background-repeat: repeat;
            animation: rotate 60s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Premium Login Card Styles */
        .login-card {
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            width: 100%;
            max-width: 480px;
            backdrop-filter: blur(10px);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.95), rgba(118, 75, 162, 0.95));
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 50px 50px;
            animation: shimmer 20s linear infinite;
        }

        @keyframes shimmer {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .login-header h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .login-body {
            padding: 40px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
        }

        .form-control {
            border-radius: 12px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            transform: translateY(-2px);
        }

        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(102, 126, 234, 0.5);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .demo-credentials {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 12px;
            padding: 15px;
            font-size: 13px;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }

        .floating-shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 8s infinite;
            z-index: 0;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        /* Background selector */
        .bg-selector {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(0,0,0,0.7);
            padding: 10px;
            border-radius: 50px;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .bg-selector button {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: 2px solid white;
            margin: 0 5px;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .bg-selector button:hover {
            transform: scale(1.1);
        }

        .bg-selector .active {
            transform: scale(1.1);
            border: 3px solid gold;
        }
    </style>
</head>
<body class="option1">
    <!-- Floating Shapes for Premium Look -->
    <div class="floating-shape" style="width: 150px; height: 150px; top: 10%; left: 5%; animation-delay: 0s;"></div>
    <div class="floating-shape" style="width: 100px; height: 100px; bottom: 15%; right: 8%; animation-delay: 2s;"></div>
    <div class="floating-shape" style="width: 80px; height: 80px; top: 60%; left: 15%; animation-delay: 4s;"></div>
    <div class="floating-shape" style="width: 200px; height: 200px; bottom: 5%; left: 20%; animation-delay: 1s;"></div>

    <!-- Background Selector -->
    <div class="bg-selector">
        <button style="background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);" onclick="changeBackground(1)" title="Animated Gradient"></button>
        <button style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);" onclick="changeBackground(2)" title="Particles Effect"></button>
        <button style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);" onclick="changeBackground(3)" title="Wave Pattern"></button>
        <button style="background: url('https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=50&h=50&fit=crop') center/cover;" onclick="changeBackground(4)" title="Glass Morphism"></button>
        <button style="background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);" onclick="changeBackground(5)" title="Tech Circuit"></button>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="login-card">
                    <div class="login-header">
                        <i class="fas fa-graduation-cap fa-4x mb-3"></i>
                        <h3>Attendance Management System</h3>
                        <p class="mb-0">Secure access to manage student attendance</p>
                    </div>
                    <div class="login-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'loggedout'): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> You have been logged out successfully!
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user"></i> Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="Enter your username" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    <i class="fas fa-lock"></i> Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Enter your password" required>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-login w-100">
                                <i class="fas fa-sign-in-alt"></i> Login to Dashboard
                            </button>
                        </form>
                        <div class="text-center mt-3">
    <a href="register.php">New Teacher? Register Here</a>
</div>
                        
                        <hr class="my-4">
                        
                        <div class="demo-credentials text-center">
                            <strong><i class="fas fa-info-circle"></i> Demo Credentials:</strong><br>
                            <div class="row mt-2">
                                <div class="col-6">
                                    <span class="badge bg-primary">Admin</span><br>
                                    <code>admin</code> / <code>admin123</code>
                                </div>
                                <div class="col-6">
                                    <span class="badge bg-success">Teacher</span><br>
                                    <code>teacher</code> / <code>teacher123</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="text-center mt-3">
    <a href="register.php" class="text-decoration-none">
        <i class="fas fa-user-plus"></i> New Teacher? Register Here
    </a>
</div>
                
                <div class="text-center mt-4">
                    <small class="text-white" style="text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">
                        <i class="fas fa-shield-alt"></i> Secure System | 
                        <i class="fas fa-clock"></i> Real-time Tracking | 
                        <i class="fas fa-chart-line"></i> Analytics Dashboard
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Remember me functionality
        if(localStorage.getItem('remembered_username')) {
            document.getElementById('username').value = localStorage.getItem('remembered_username');
            document.getElementById('remember').checked = true;
        }
        
        document.getElementById('remember').addEventListener('change', function(e) {
            if(e.target.checked) {
                localStorage.setItem('remembered_username', document.getElementById('username').value);
            } else {
                localStorage.removeItem('remembered_username');
            }
        });
        
        document.getElementById('username').addEventListener('change', function() {
            if(document.getElementById('remember').checked) {
                localStorage.setItem('remembered_username', this.value);
            }
        });

        // Premium Background Switcher
        function changeBackground(option) {
            const body = document.body;
            // Remove all option classes
            body.classList.remove('option1', 'option2', 'option3', 'option4', 'option5');
            // Add selected option class
            body.classList.add('option' + option);
            
            // Update active button
            document.querySelectorAll('.bg-selector button').forEach((btn, index) => {
                if(index + 1 === option) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
            
            // Save preference in localStorage
            localStorage.setItem('preferred_background', option);
        }
        
        // Load saved background preference
        const savedBg = localStorage.getItem('preferred_background');
        if(savedBg) {
            changeBackground(parseInt(savedBg));
        }

        // Animated placeholder effect
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });
        
        // Add ripple effect to button
        const buttons = document.querySelectorAll('.btn-login');
        buttons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                let ripple = document.createElement('span');
                ripple.classList.add('ripple');
                this.appendChild(ripple);
                let x = e.clientX - e.target.offsetLeft;
                let y = e.clientY - e.target.offsetTop;
                ripple.style.left = `${x}px`;
                ripple.style.top = `${y}px`;
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
        
        // Add style for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            .btn-login {
                position: relative;
                overflow: hidden;
            }
            .ripple {
                position: absolute;
                border-radius: 50%;
                background-color: rgba(255, 255, 255, 0.7);
                width: 100px;
                height: 100px;
                margin-top: -50px;
                margin-left: -50px;
                animation: ripple-animation 0.6s linear;
                pointer-events: none;
            }
            @keyframes ripple-animation {
                from {
                    transform: scale(0);
                    opacity: 0.7;
                }
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Particle effect for option2
        function createParticles() {
            if(document.body.classList.contains('option2')) {
                for(let i = 0; i < 50; i++) {
                    let particle = document.createElement('div');
                    particle.style.position = 'absolute';
                    particle.style.width = '2px';
                    particle.style.height = '2px';
                    particle.style.backgroundColor = 'rgba(255,255,255,0.5)';
                    particle.style.borderRadius = '50%';
                    particle.style.left = Math.random() * 100 + '%';
                    particle.style.top = Math.random() * 100 + '%';
                    particle.style.animation = `floatParticle ${5 + Math.random() * 10}s linear infinite`;
                    document.body.appendChild(particle);
                }
            }
        }
        
        const particleStyle = document.createElement('style');
        particleStyle.textContent = `
            @keyframes floatParticle {
                from {
                    transform: translateY(100vh) rotate(0deg);
                    opacity: 0;
                }
                to {
                    transform: translateY(-100vh) rotate(360deg);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(particleStyle);
    </script>
</body>
</html>