<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$message = '';
$error = '';
$student_data = null;

// Handle edit mode
if(isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$edit_id]);
    $student_data = $stmt->fetch();
    
    if(!$student_data) {
        $error = "Student not found!";
    }
}

// Handle form submission for add/edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $roll_number = trim($_POST['roll_number']);
    $name = trim($_POST['name']);
    $class = trim($_POST['class']);
    $parent_name = trim($_POST['parent_name']);
    $parent_phone = trim($_POST['parent_phone']);
    $parent_email = trim($_POST['parent_email']);
    $sms_notification = isset($_POST['sms_notification']) ? 1 : 0;
    $edit_id = isset($_POST['edit_id']) ? $_POST['edit_id'] : null;
    
    // Validation
    $errors = [];
    if(empty($roll_number)) {
        $errors[] = "Roll number is required!";
    }
    if(empty($name)) {
        $errors[] = "Student name is required!";
    }
    if(empty($class)) {
        $errors[] = "Class is required!";
    }
    if(!empty($parent_phone) && !preg_match('/^[0-9]{10}$/', $parent_phone)) {
        $errors[] = "Please enter a valid 10-digit mobile number!";
    }
    if(!empty($parent_email) && !filter_var($parent_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address!";
    }
    
    if(empty($errors)) {
        try {
            if($edit_id) {
                // UPDATE existing student
                $stmt = $pdo->prepare("UPDATE students SET 
                    roll_number = ?, 
                    name = ?, 
                    class = ?, 
                    parent_name = ?, 
                    parent_phone = ?, 
                    parent_email = ?, 
                    sms_notification = ? 
                    WHERE id = ?");
                
                $stmt->execute([
                    $roll_number, 
                    $name, 
                    $class, 
                    $parent_name, 
                    $parent_phone, 
                    $parent_email, 
                    $sms_notification, 
                    $edit_id
                ]);
                
                $message = "Student updated successfully!";
                header("refresh:2; url=add_student.php");
            } else {
                // INSERT new student - THIS IS THE QUERY YOU ASKED FOR
                $stmt = $pdo->prepare("INSERT INTO students (roll_number, name, class, parent_name, parent_phone, parent_email, sms_notification) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $roll_number, 
                    $name, 
                    $class, 
                    $parent_name, 
                    $parent_phone, 
                    $parent_email, 
                    $sms_notification
                ]);
                
                $message = "Student added successfully! SMS notifications " . ($sms_notification ? "enabled" : "disabled");
                
                // Clear form after successful addition
                $roll_number = $name = $class = $parent_name = $parent_phone = $parent_email = '';
                $sms_notification = 1;
            }
        } catch(PDOException $e) {
            if($e->errorInfo[1] == 1062) {
                $error = "Roll number already exists! Please use a unique roll number.";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Fetch all students for listing
$students = $pdo->query("SELECT * FROM students ORDER BY roll_number")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($_GET['edit']) ? 'Edit' : 'Add'; ?> Student - Attendance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-card {
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
        }
        .student-table th {
            background-color: #343a40;
            color: white;
        }
        .required-field::after {
            content: " *";
            color: red;
        }
        .sms-badge {
            font-size: 12px;
            padding: 5px 10px;
        }
        .parent-info {
            font-size: 12px;
            color: #666;
        }
        .section-title {
            border-left: 4px solid;
            padding-left: 10px;
            margin-top: 20px;
            margin-bottom: 15px;
        }
        .section-title.student {
            border-left-color: #007bff;
            color: #007bff;
        }
        .section-title.parent {
            border-left-color: #28a745;
            color: #28a745;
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
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="add_student.php"><i class="fas fa-user-plus"></i> Add Student</a></li>
                    <li class="nav-item"><a class="nav-link" href="mark_attendance.php"><i class="fas fa-calendar-check"></i> Mark Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" href="view_attendance.php"><i class="fas fa-eye"></i> View Attendance</a></li>
                    <li class="nav-item"><a class="nav-link" href="sms_logs.php"><i class="fas fa-sms"></i> SMS Logs</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Success/Error Messages -->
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

        <div class="row">
            <!-- Add/Edit Student Form -->
            <div class="col-md-6 mb-4">
                <div class="card form-card">
                    <div class="form-header">
                        <h4 class="mb-0">
                            <i class="fas fa-<?php echo isset($_GET['edit']) ? 'edit' : 'user-plus'; ?>"></i> 
                            <?php echo isset($_GET['edit']) ? 'Edit Student' : 'Register New Student'; ?>
                        </h4>
                        <p class="mb-0 mt-2">Fill in the student and parent information below</p>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" id="studentForm">
                            <?php if(isset($_GET['edit'])): ?>
                                <input type="hidden" name="edit_id" value="<?php echo $_GET['edit']; ?>">
                            <?php endif; ?>
                            
                            <!-- Student Information Section -->
                            <div class="section-title student">
                                <i class="fas fa-user-graduate"></i> Student Information
                            </div>
                            
                            <div class="mb-3">
                                <label for="roll_number" class="form-label required-field">
                                    <i class="fas fa-id-card"></i> Roll Number
                                </label>
                                <input type="text" class="form-control" id="roll_number" name="roll_number" 
                                       value="<?php echo isset($student_data) ? htmlspecialchars($student_data['roll_number']) : (isset($roll_number) ? htmlspecialchars($roll_number) : ''); ?>" 
                                       required placeholder="Enter unique roll number">
                                <small class="text-muted">Example: STU-001, 2024001, etc. (Must be unique)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="name" class="form-label required-field">
                                    <i class="fas fa-user"></i> Student Name
                                </label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo isset($student_data) ? htmlspecialchars($student_data['name']) : (isset($name) ? htmlspecialchars($name) : ''); ?>" 
                                       required placeholder="Enter student's full name">
                            </div>
                            
                            <div class="mb-3">
                                <label for="class" class="form-label required-field">
                                    <i class="fas fa-school"></i> Class
                                </label>
                                <select class="form-control" id="class" name="class" required>
                                    <option value="">Select Class</option>
                                    <?php
                                    $classes = ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 
                                               'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10',
                                               'Class 11', 'Class 12'];
                                    foreach($classes as $class_option):
                                        $selected = (isset($student_data) && $student_data['class'] == $class_option) ? 'selected' : '';
                                        $selected = (!$selected && isset($class) && $class == $class_option) ? 'selected' : $selected;
                                    ?>
                                        <option value="<?php echo $class_option; ?>" <?php echo $selected; ?>>
                                            <?php echo $class_option; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Parent/Guardian Information Section -->
                            <div class="section-title parent mt-4">
                                <i class="fas fa-users"></i> Parent/Guardian Information
                                <small class="text-muted">(For SMS notifications)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="parent_name" class="form-label">
                                    <i class="fas fa-user-friends"></i> Parent/Guardian Name
                                </label>
                                <input type="text" class="form-control" id="parent_name" name="parent_name" 
                                       value="<?php echo isset($student_data) ? htmlspecialchars($student_data['parent_name']) : (isset($parent_name) ? htmlspecialchars($parent_name) : ''); ?>"
                                       placeholder="Enter parent's full name">
                                <small class="text-muted">Full name of parent or guardian</small>
                            </div>

                            <div class="mb-3">
                                <label for="parent_phone" class="form-label">
                                    <i class="fas fa-phone"></i> Parent Phone Number
                                </label>
                                <input type="tel" class="form-control" id="parent_phone" name="parent_phone" 
                                       value="<?php echo isset($student_data) ? htmlspecialchars($student_data['parent_phone']) : (isset($parent_phone) ? htmlspecialchars($parent_phone) : ''); ?>"
                                       placeholder="10-digit mobile number" pattern="[0-9]{10}" maxlength="10">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> Enter 10-digit mobile number for SMS alerts (e.g., 9876543210)
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="parent_email" class="form-label">
                                    <i class="fas fa-envelope"></i> Parent Email (Optional)
                                </label>
                                <input type="email" class="form-control" id="parent_email" name="parent_email" 
                                       value="<?php echo isset($student_data) ? htmlspecialchars($student_data['parent_email']) : (isset($parent_email) ? htmlspecialchars($parent_email) : ''); ?>"
                                       placeholder="parent@example.com">
                                <small class="text-muted">Optional: For email notifications</small>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="sms_notification" name="sms_notification" 
                                       <?php 
                                       if(isset($student_data)) {
                                           echo $student_data['sms_notification'] ? 'checked' : '';
                                       } elseif(isset($sms_notification)) {
                                           echo $sms_notification ? 'checked' : '';
                                       } else {
                                           echo 'checked';
                                       }
                                       ?>>
                                <label class="form-check-label" for="sms_notification">
                                    <i class="fas fa-sms text-primary"></i> Enable SMS Notifications
                                </label>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-bell"></i> Parents will receive SMS alerts for student attendance (Present/Absent/Late)
                                </small>
                            </div>
                            
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i>
                                <strong>SMS Notification Info:</strong>
                                <ul class="mb-0 mt-1">
                                    <li>Parents receive SMS when attendance is marked</li>
                                    <li>Messages are sent for Present, Absent, and Late status</li>
                                    <li>Make sure to enter correct 10-digit mobile number</li>
                                    <li>SMS will be sent to: <strong id="phonePreview"><?php echo isset($student_data) && $student_data['parent_phone'] ? $student_data['parent_phone'] : 'Not set'; ?></strong></li>
                                </ul>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-<?php echo isset($_GET['edit']) ? 'save' : 'plus-circle'; ?>"></i> 
                                    <?php echo isset($_GET['edit']) ? 'Update Student' : 'Register Student'; ?>
                                </button>
                                
                                <?php if(isset($_GET['edit'])): ?>
                                    <a href="add_student.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel Edit
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Students List -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Registered Students List
                            <span class="badge bg-light text-dark float-end">Total: <?php echo count($students); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="studentsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Roll Number</th>
                                        <th>Student Name</th>
                                        <th>Class</th>
                                        <th>Parent Contact</th>
                                        <th>SMS</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($students) > 0): ?>
                                        <?php foreach($students as $index => $student): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($student['roll_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['class']); ?></span></td>
                                            <td class="parent-info">
                                                <?php if($student['parent_name'] || $student['parent_phone']): ?>
                                                    <strong><?php echo htmlspecialchars($student['parent_name'] ?: 'No name'); ?></strong><br>
                                                    <small>
                                                        <i class="fas fa-phone"></i> <?php echo $student['parent_phone'] ?: 'No phone'; ?><br>
                                                        <?php if($student['parent_email']): ?>
                                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($student['parent_email']); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                             </strong>
                                            <td class="text-center">
                                                <?php if($student['sms_notification']): ?>
                                                    <span class="badge bg-success sms-badge">
                                                        <i class="fas fa-check"></i> Enabled
                                                    </span>
                                                    <?php if($student['parent_phone']): ?>
                                                        <br><small class="text-success">✓ SMS ready</small>
                                                    <?php else: ?>
                                                        <br><small class="text-warning">⚠ No phone</small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary sms-badge">
                                                        <i class="fas fa-ban"></i> Disabled
                                                    </span>
                                                <?php endif; ?>
                                             </strong>
                                            <td class="action-btns">
                                                <a href="add_student.php?edit=<?php echo $student['id']; ?>" 
                                                   class="btn btn-sm btn-warning" title="Edit Student">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button onclick="confirmDelete(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')" 
                                                        class="btn btn-sm btn-danger" title="Delete Student">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php if($student['parent_phone'] && $student['sms_notification']): ?>
                                                    <button onclick="testSMS(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>', '<?php echo $student['parent_phone']; ?>')" 
                                                            class="btn btn-sm btn-info" title="Test SMS">
                                                        <i class="fas fa-sms"></i>
                                                    </button>
                                                <?php endif; ?>
                                             </strong>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">
                                                <i class="fas fa-inbox fa-3x d-block my-3"></i>
                                                No students registered yet. Fill the form to add your first student.
                                            </strong>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete student: <strong id="studentName"></strong>?</p>
                    <p class="text-danger"><small>⚠️ This action will also delete all attendance records for this student and cannot be undone!</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Yes, Delete</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Test SMS Modal -->
    <div class="modal fade" id="testSMSModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-sms"></i> Test SMS Notification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Send a test SMS to:</p>
                    <div class="alert alert-info">
                        <strong id="testStudentName"></strong><br>
                        <strong id="testPhoneNumber"></strong>
                    </div>
                    <div class="mb-3">
                        <label for="testStatus" class="form-label">Select Attendance Status for Test</label>
                        <select class="form-control" id="testStatus">
                            <option value="present">✅ Present</option>
                            <option value="late">⏰ Late</option>
                            <option value="absent">❌ Absent</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-info" onclick="sendTestSMS()">Send Test SMS</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#studentsTable').DataTable({
                pageLength: 10,
                order: [[1, 'asc']],
                language: {
                    search: "Search students:",
                    lengthMenu: "Show _MENU_ entries per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ students",
                    emptyTable: "No students registered yet"
                }
            });
            
            // Parent phone validation - only numbers, max 10 digits
            $('#parent_phone').on('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
                
                // Update preview
                if(this.value.length === 10) {
                    $('#phonePreview').text(this.value);
                } else {
                    $('#phonePreview').text('Not set');
                }
            });
            
            // Preview phone number as user types
            $('#parent_phone').trigger('input');
        });
        
        let currentStudentId = null;
        let currentStudentName = null;
        let currentPhoneNumber = null;
        
        function confirmDelete(id, name) {
            document.getElementById('studentName').textContent = name;
            document.getElementById('confirmDeleteBtn').href = 'delete_student.php?id=' + id;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
        
        function testSMS(id, name, phone) {
            currentStudentId = id;
            currentStudentName = name;
            currentPhoneNumber = phone;
            document.getElementById('testStudentName').innerHTML = '<i class="fas fa-user"></i> ' + name;
            document.getElementById('testPhoneNumber').innerHTML = '<i class="fas fa-phone"></i> ' + phone;
            new bootstrap.Modal(document.getElementById('testSMSModal')).show();
        }
        
        function sendTestSMS() {
            const status = document.getElementById('testStatus').value;
            
            // Show loading
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            btn.disabled = true;
            
            $.ajax({
                url: 'send_test_sms.php',
                method: 'POST',
                data: {
                    student_id: currentStudentId,
                    student_name: currentStudentName,
                    parent_phone: currentPhoneNumber,
                    status: status
                },
                success: function(response) {
                    try {
                        const result = JSON.parse(response);
                        if(result.success) {
                            alert('✓ SMS sent successfully to ' + currentPhoneNumber);
                        } else {
                            alert('✗ Failed to send SMS: ' + result.message);
                        }
                    } catch(e) {
                        alert('Response: ' + response);
                    }
                    bootstrap.Modal.getInstance(document.getElementById('testSMSModal')).hide();
                },
                error: function(xhr, status, error) {
                    alert('Error sending SMS. Please check console for details.');
                    console.error('AJAX Error:', error);
                },
                complete: function() {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            });
        }
        
        // Form validation before submit
        document.getElementById('studentForm').addEventListener('submit', function(e) {
            const phone = document.getElementById('parent_phone').value;
            if(phone && phone.length !== 10) {
                e.preventDefault();
                alert('Please enter a valid 10-digit mobile number or leave it empty.');
                return false;
            }
        });
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    </script>
</body>
</html>