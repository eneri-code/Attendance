<?php
// admin/add_student.php
require_once 'auth_check.php';

// Check if user is admin
if ($current_user['user_type'] != 'admin') {
    header("Location: students.php?error=Unauthorized access");
    exit();
}

require_once '../config.php';

$success = $error = '';
$student_id = $name = $course = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    
    // Validation
    if (empty($student_id) || empty($name) || empty($course)) {
        $error = "All fields are required";
    } else {
        // Check if student ID already exists
        $check = mysqli_query($conn, "SELECT id FROM students WHERE student_id = '$student_id'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Student ID already exists";
        } else {
            $query = "INSERT INTO students (student_id, name, course) VALUES ('$student_id', '$name', '$course')";
            if (mysqli_query($conn, $query)) {
                $success = "Student added successfully!";
                // Clear form
                $student_id = $name = $course = '';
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
    <title>Add Student - Attendance System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --success: #28a745;
            --danger: #dc3545;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
        }

        .form-header h2 {
            font-size: 24px;
            font-weight: 600;
            margin: 0;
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

        /* Hint Text */
        .hint-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .btn-submit {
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
        }

        .btn-submit:hover {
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
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* Example Format */
        .example-format {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
        }

        .example-format p {
            color: #6c757d;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .example-format code {
            background: #e9ecef;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            color: var(--dark);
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

            .btn-submit, .btn-cancel {
                width: 100%;
            }
        }

        /* Animation */
        .form-card {
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <div class="form-card">
        <div class="form-header">
            <h2>Add New Student</h2>
        </div>
        
        <div class="form-body">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" class="form-control" 
                           value="<?php echo htmlspecialchars($student_id); ?>"
                           placeholder="e.g., NIT/BIT/2024/555" required>
                    <div class="hint-text">Format: Department/Course/Year/Number</div>
                </div>
                
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" 
                           value="<?php echo htmlspecialchars($name); ?>"
                           placeholder="Enter student's full name" required>
                </div>
                
                <div class="form-group">
                    <label for="course">Course</label>
                    <input type="text" id="course" name="course" class="form-control" 
                           value="<?php echo htmlspecialchars($course); ?>"
                           placeholder="e.g., BIT, BCS, BBA" required>
                </div>
                
                <div class="example-format">
                    <p>Example formats:</p>
                    <code>NIT/BIT/2024/555</code> - 
                    <code>NIT/BCS/2023/123</code> - 
                    <code>NIT/BBA/2024/789</code>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Save Student</button>
                    <a href="students.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>