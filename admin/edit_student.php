<?php
// admin/edit_student.php
require_once 'auth_check.php';

// Check if user is admin
if ($current_user['user_type'] != 'admin') {
    header("Location: students.php?error=Unauthorized access");
    exit();
}

require_once '../config.php';

$success = $error = '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get student data
$query = mysqli_query($conn, "SELECT * FROM students WHERE id = $id");
if (mysqli_num_rows($query) == 0) {
    header("Location: students.php?error=Student not found");
    exit();
}

$student = mysqli_fetch_assoc($query);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    
    // Validation
    if (empty($student_id) || empty($name) || empty($course)) {
        $error = "All fields are required";
    } else {
        // Check if student ID already exists (excluding current student)
        $check = mysqli_query($conn, "SELECT id FROM students WHERE student_id = '$student_id' AND id != $id");
        if (mysqli_num_rows($check) > 0) {
            $error = "Student ID already exists";
        } else {
            $query = "UPDATE students SET student_id = '$student_id', name = '$name', course = '$course' WHERE id = $id";
            if (mysqli_query($conn, $query)) {
                $success = "Student updated successfully!";
                // Refresh student data
                $student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM students WHERE id = $id"));
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - Attendance System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --light: #f8f9fa;
            --dark: #343a40;
            --border-radius: 10px;
            --box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .form-card {
            background: white;
            max-width: 600px;
            margin: 0 auto;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 25px 30px;
            position: relative;
        }

        .form-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            pointer-events: none;
        }

        .form-header h2 {
            font-size: 24px;
            font-weight: 600;
            margin: 0 0 5px 0;
        }

        .form-header p {
            font-size: 14px;
            opacity: 0.9;
            margin: 0;
        }

        .student-id-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 13px;
            margin-top: 10px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .form-body {
            padding: 30px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-size: 14px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control::placeholder {
            color: #aaa;
            font-size: 14px;
        }

        /* Readonly field style */
        .form-control[readonly] {
            background: #f8f9fa;
            border-color: #dee2e6;
            color: #6c757d;
            cursor: not-allowed;
        }

        /* Hint Text */
        .hint-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .hint-text i {
            font-style: normal;
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* Info Box */
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b8daff;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .info-icon {
            background: var(--primary);
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .info-content {
            flex: 1;
        }

        .info-content p {
            color: #004085;
            font-size: 14px;
            margin: 0 0 5px 0;
        }

        .info-content small {
            color: #6c757d;
            font-size: 12px;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .btn-update {
            flex: 1;
            padding: 14px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-cancel {
            flex: 1;
            padding: 14px 25px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-danger {
            padding: 14px 25px;
            background: var(--danger);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        /* Current Info */
        .current-info {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 25px;
            border: 1px solid #e9ecef;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }

        .info-item {
            background: white;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }

        .info-label {
            font-size: 11px;
            color: #6c757d;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 14px;
            color: var(--dark);
            font-weight: 500;
            word-break: break-word;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
            }

            .form-header {
                padding: 20px;
            }

            .form-header h2 {
                font-size: 20px;
            }

            .form-body {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-update, .btn-cancel, .btn-danger {
                width: 100%;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animation */
        .form-card {
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Loading state */
        .loading {
            position: relative;
            pointer-events: none;
            opacity: 0.7;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* Tooltip */
        [data-tooltip] {
            position: relative;
            cursor: help;
        }

        [data-tooltip]:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            padding: 5px 10px;
            background: var(--dark);
            color: white;
            font-size: 12px;
            border-radius: 4px;
            white-space: nowrap;
            margin-bottom: 5px;
            z-index: 10;
        }

        [data-tooltip]:hover::before {
            content: '';
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: var(--dark);
            margin-bottom: -5px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <div class="form-card">
        <div class="form-header">
            <h2>Edit Student</h2>
            <p>Update student information</p>
            <span class="student-id-badge">ID: <?php echo $student['id']; ?></span>
        </div>
        
        <div class="form-body">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Current Information -->
            <div class="current-info">
                <div style="font-size: 13px; color: #6c757d; margin-bottom: 10px;">CURRENT INFORMATION</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Student ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Course</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['course']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Registered</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Edit Form -->
            <form method="POST" action="" id="editForm">
                <div class="form-group">
                    <label for="student_id" data-tooltip="Format: Department/Course/Year/Number">Student ID</label>
                    <input type="text" id="student_id" name="student_id" class="form-control" 
                           value="<?php echo htmlspecialchars($student['student_id']); ?>"
                           placeholder="e.g., NIT/BIT/2024/555" required>
                    <div class="hint-text">
                        <i>Example: NIT/BIT/2024/555</i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" 
                           value="<?php echo htmlspecialchars($student['name']); ?>"
                           placeholder="Enter student's full name" required>
                </div>
                
                <div class="form-group">
                    <label for="course">Course</label>
                    <input type="text" id="course" name="course" class="form-control" 
                           value="<?php echo htmlspecialchars($student['course']); ?>"
                           placeholder="e.g., BIT, BCS, BBA" required>
                </div>
                
                <!-- Info Box -->
                <div class="info-box">
                    <div class="info-icon">i</div>
                    <div class="info-content">
                        <p>Make sure to verify the information before saving</p>
                        <small>Changes will be reflected immediately in attendance records</small>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="submit" class="btn-update" onclick="return confirmUpdate()">
                        Update Student
                    </button>
                    <a href="students.php" class="btn-cancel">
                        Cancel
                    </a>
                    <button type="button" class="btn-danger" onclick="confirmDelete()">
                        Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Confirm before update
function confirmUpdate() {
    return confirm('Are you sure you want to update this student\'s information?');
}

// Delete confirmation and redirect
function confirmDelete() {
    if (confirm('Delete this student? All attendance records will also be deleted. This action cannot be undone!')) {
        window.location.href = 'delete_student.php?id=<?php echo $student['id']; ?>';
    }
}

// Show loading state on form submit
document.getElementById('editForm').addEventListener('submit', function(e) {
    const btn = document.querySelector('.btn-update');
    btn.innerHTML = 'Updating...';
    btn.classList.add('loading');
});

// Real-time validation
document.getElementById('student_id').addEventListener('input', function(e) {
    const value = e.target.value;
    const hint = this.nextElementSibling;
    
    if (value.length > 0 && value.length < 5) {
        this.style.borderColor = '#ffc107';
        hint.innerHTML = '<i style="color:#ffc107">⚠️ Student ID should be descriptive</i>';
    } else if (value.length >= 5) {
        this.style.borderColor = '#28a745';
        hint.innerHTML = '<i style="color:#28a745">✓ Format looks good</i>';
    }
});

// Auto-capitalize name
document.getElementById('name').addEventListener('input', function(e) {
    let words = this.value.split(' ');
    for (let i = 0; i < words.length; i++) {
        if (words[i].length > 0) {
            words[i] = words[i].charAt(0).toUpperCase() + words[i].slice(1).toLowerCase();
        }
    }
    this.value = words.join(' ');
});

// Prevent accidental navigation
let formChanged = false;
const formInputs = document.querySelectorAll('input');
formInputs.forEach(input => {
    input.addEventListener('change', function() {
        formChanged = true;
    });
});

window.addEventListener('beforeunload', function(e) {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
    }
});

// Remove warning when form is submitted
document.getElementById('editForm').addEventListener('submit', function() {
    formChanged = false;
});
</script>

</body>
</html>