<?php
// admin/attendance.php
require_once 'auth_check.php';
require_once '../config.php';

$isAdmin = ($current_user['user_type'] == 'admin');

// Get all unique courses for filter
$courses_query = mysqli_query($conn, "SELECT DISTINCT course FROM students ORDER BY course");
$courses = [];
while($c = mysqli_fetch_assoc($courses_query)) {
    $courses[] = $c['course'];
}

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

// Filters
$search = "";
$course_filter = "";
$where_conditions = [];

if (isset($_GET['search']) && $_GET['search'] != "") {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where_conditions[] = "(name LIKE '%$search%' OR student_id LIKE '%$search%')";
}

if (isset($_GET['course']) && $_GET['course'] != "") {
    $course_filter = mysqli_real_escape_string($conn, $_GET['course']);
    $where_conditions[] = "course = '$course_filter'";
}

// Build WHERE clause
$where = "";
if (!empty($where_conditions)) {
    $where = "WHERE " . implode(" AND ", $where_conditions);
}

// Get selected date or use today
$selected_date = isset($_POST['date']) ? $_POST['date'] : (isset($_GET['date']) ? $_GET['date'] : date('Y-m-d'));

// Total records for pagination
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM students $where");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);

if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

// Get students with filters
$students = mysqli_query($conn, "SELECT * FROM students $where ORDER BY course, name LIMIT $start, $limit");

// Calculate overall attendance percentage for all students
$overall_query = mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT student_id) as total_students,
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count
    FROM attendance
");
$overall_stats = mysqli_fetch_assoc($overall_query);
$overall_total = $overall_stats['total_records'] ?: 0;
$overall_percentage = $overall_total > 0 ? round(($overall_stats['present_count'] / $overall_total) * 100, 1) : 0;

// Handle attendance submission
if(isset($_POST['submit'])){
    $date = mysqli_real_escape_string($conn, $_POST['date']);
    $success_count = 0;
    $error_count = 0;

    // Begin transaction
    mysqli_begin_transaction($conn);

    try {
        foreach($_POST['status'] as $student_id => $status){
            $student_id = mysqli_real_escape_string($conn, $student_id);
            $status = mysqli_real_escape_string($conn, $status);
            $remarks = isset($_POST['remarks'][$student_id]) ? mysqli_real_escape_string($conn, $_POST['remarks'][$student_id]) : '';
            
            // Check if attendance already exists for this date
            $check = mysqli_query($conn, "SELECT id FROM attendance WHERE student_id = '$student_id' AND date = '$date'");
            
            if(mysqli_num_rows($check) > 0) {
                // Update existing attendance
                $query = "UPDATE attendance SET status = '$status', remarks = '$remarks' WHERE student_id = '$student_id' AND date = '$date'";
            } else {
                // Insert new attendance
                $query = "INSERT INTO attendance (student_id, date, status, remarks) VALUES ('$student_id', '$date', '$status', '$remarks')";
            }
            
            if(mysqli_query($conn, $query)) {
                $success_count++;
            } else {
                $error_count++;
            }
        }

        mysqli_commit($conn);
        echo "<script>
            alert('✅ Attendance saved successfully!\\n$success_count records processed.\\n" . ($error_count > 0 ? "⚠️ $error_count errors." : "") . "');
            window.location.href = 'attendance.php?date=$date&course=$course_filter&search=$search';
        </script>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "<script>alert('❌ Error saving attendance: " . $e->getMessage() . "');</script>";
    }
}

// Get attendance summary for selected date
$summary_query = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count
    FROM attendance 
    WHERE date = '$selected_date'
");
$summary = mysqli_fetch_assoc($summary_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Attendance System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
            --border-radius: 8px;
            --box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        h2 {
            font-size: 28px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary);
            display: inline-block;
        }

        /* Overall Stats Card */
        .overall-stats {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: var(--box-shadow);
        }

        .overall-stats h3 {
            font-size: 18px;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .percentage-circle {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: bold;
            border: 3px solid white;
        }

        .stats-grid-small {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 10px 20px;
            background: rgba(255,255,255,0.1);
            border-radius: var(--border-radius);
        }

        .stat-item .number {
            font-size: 24px;
            font-weight: bold;
        }

        .stat-item .label {
            font-size: 12px;
            opacity: 0.9;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 25px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-item label {
            font-size: 13px;
            font-weight: 500;
            color: var(--dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-input {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .filter-actions .btn {
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .filter-actions .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .filter-actions .btn-clear {
            background: #6c757d;
        }

        .filter-actions .btn-clear:hover {
            background: #5a6268;
        }

        /* Date and Summary Bar */
        .date-summary-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 25px;
            background: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .date-picker {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .date-picker label {
            font-weight: 500;
            color: var(--dark);
        }

        .date-input {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
        }

        .summary-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .stat-badge {
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stat-badge.total { background: #e9ecef; color: #495057; }
        .stat-badge.present { background: #d4edda; color: #155724; }
        .stat-badge.absent { background: #f8d7da; color: #721c24; }
        .stat-badge.late { background: #fff3cd; color: #856404; }

        /* Table */
        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow-x: auto;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            white-space: nowrap;
        }

        table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        table tr:hover {
            background: #f8f9fa;
        }

        /* View Button */
        .view-btn {
            padding: 6px 12px;
            background: var(--info);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .view-btn:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            min-width: 70px;
            text-align: center;
        }

        .status-present { background: #d4edda; color: #155724; }
        .status-absent { background: #f8d7da; color: #721c24; }
        .status-late { background: #fff3cd; color: #856404; }
        .status-none { background: #e9ecef; color: #6c757d; }

        /* Status Select */
        .status-select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 100px;
        }

        .status-select:focus {
            border-color: var(--primary);
            outline: none;
        }

        .status-select.present { border-color: #28a745; }
        .status-select.absent { border-color: #dc3545; }
        .status-select.late { border-color: #ffc107; }

        /* Remark Input */
        .remark-input {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 13px;
            width: 100%;
            min-width: 150px;
            transition: all 0.3s ease;
        }

        .remark-input:focus {
            border-color: var(--info);
            outline: none;
        }

        /* Save Button */
        .save-section {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-top: 25px;
            text-align: center;
        }

        .save-btn {
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .save-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        /* Course Badge */
        .course-badge {
            background: #e9ecef;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            color: var(--dark);
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }

        .pagination {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .page-btn {
            padding: 8px 15px;
            background: white;
            color: var(--primary);
            text-decoration: none;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .page-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .page-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .quick-btn {
            padding: 10px 20px;
            background: white;
            color: var(--dark);
            text-decoration: none;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .quick-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            animation: slideIn 0.3s ease;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close-modal {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            color: #666;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-modal:hover {
            color: var(--danger);
        }

        .modal-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            border: none;
            font-size: 24px;
            color: var(--dark);
        }

        .student-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item {
            background: rgba(255,255,255,0.1);
            padding: 12px;
            border-radius: 6px;
        }

        .info-label {
            font-size: 12px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
        }

        .attendance-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e9ecef;
        }

        .stat-card h4 {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: var(--dark);
        }

        .stat-card .percentage {
            font-size: 14px;
            color: #6c757d;
            margin-top: 5px;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: #e9ecef;
            border-radius: 5px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success), var(--info));
            border-radius: 5px;
            transition: width 0.3s ease;
        }

        .attendance-history {
            margin-top: 25px;
        }

        .attendance-history h3 {
            margin-bottom: 15px;
            color: var(--dark);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .history-table th {
            background: #f8f9fa;
            padding: 10px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
        }

        .history-table td {
            padding: 10px;
            border-bottom: 1px solid #e9ecef;
        }

        .remark-text {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #6c757d;
            font-style: italic;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
                margin: 20px auto;
            }

            h2 {
                font-size: 24px;
            }

            .overall-stats {
                flex-direction: column;
                text-align: center;
            }

            .stats-grid-small {
                grid-template-columns: 1fr;
                width: 100%;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .date-summary-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .summary-stats {
                width: 100%;
                justify-content: space-between;
            }

            .stat-badge {
                padding: 6px 10px;
                font-size: 12px;
            }

            table {
                font-size: 13px;
            }

            table th, table td {
                padding: 10px;
            }

            .status-select, .remark-input {
                min-width: auto;
            }

            .modal-content {
                margin: 10% auto;
                padding: 20px;
                width: 95%;
            }

            .student-info {
                grid-template-columns: 1fr;
            }

            .attendance-stats {
                grid-template-columns: 1fr;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Loading overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <h2>Record Attendance</h2>

    <!-- Overall Attendance Stats with Percentage -->
    <div class="overall-stats fade-in">
        <div>
            <h3>Overall Attendance Statistics</h3>
            <p>All time attendance records across all students</p>
        </div>
        
        <div class="percentage-circle">
            <?php echo $overall_percentage; ?>%
        </div>
        
        <div class="stats-grid-small">
            <div class="stat-item">
                <div class="number"><?php echo $overall_stats['present_count'] ?? 0; ?></div>
                <div class="label">Present</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $overall_stats['absent_count'] ?? 0; ?></div>
                <div class="label">Absent</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $overall_stats['late_count'] ?? 0; ?></div>
                <div class="label">Late</div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section fade-in">
        <form method="GET" id="filterForm">
            <div class="filter-grid">
                <div class="filter-item">
                    <label>Search Student</label>
                    <input type="text" name="search" class="filter-input" 
                           placeholder="Name or ID..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-item">
                    <label>Select Course</label>
                    <select name="course" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Courses</option>
                        <?php foreach($courses as $course): ?>
                            <option value="<?php echo htmlspecialchars($course); ?>" 
                                <?php echo $course_filter == $course ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn">Apply Filters</button>
                    <a href="attendance.php" class="btn btn-clear">Clear All</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Quick Course Actions -->
    <div class="quick-actions">
        <span style="font-weight: 500; color: var(--dark);">Quick Courses:</span>
        <a href="?course=" class="quick-btn">All</a>
        <?php 
        $display_courses = array_slice($courses, 0, 5);
        foreach($display_courses as $course): 
        ?>
            <a href="?course=<?php echo urlencode($course); ?>" class="quick-btn">
                <?php echo htmlspecialchars($course); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Date and Summary Bar -->
    <div class="date-summary-bar fade-in">
        <div class="date-picker">
            <label>Select Date:</label>
            <input type="date" name="date" form="attendanceForm" 
                   value="<?php echo $selected_date; ?>" 
                   class="date-input" required>
        </div>
        
        <div class="summary-stats">
            <span class="stat-badge total">Total: <?php echo $summary['total'] ?? 0; ?></span>
            <span class="stat-badge present">Present: <?php echo $summary['present_count'] ?? 0; ?></span>
            <span class="stat-badge absent">Absent: <?php echo $summary['absent_count'] ?? 0; ?></span>
            <span class="stat-badge late">Late: <?php echo $summary['late_count'] ?? 0; ?></span>
        </div>
    </div>

    <!-- Attendance Form -->
    <form method="POST" id="attendanceForm" onsubmit="return confirmSave()">
        <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Last Status</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($students) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($students)): 
                            $student_id = $row['id'];

                            // Get last attendance
                            $last = mysqli_query($conn, "SELECT status, date, remarks FROM attendance
                                                         WHERE student_id = $student_id
                                                         ORDER BY date DESC LIMIT 1");
                            $lastStatus = mysqli_fetch_assoc($last);
                            
                            // Get today's status if exists
                            $today = mysqli_query($conn, "SELECT status, remarks FROM attendance
                                                          WHERE student_id = $student_id 
                                                          AND date = '$selected_date'");
                            $todayStatus = mysqli_fetch_assoc($today);
                            
                            // Calculate student's attendance percentage
                            $stats = mysqli_query($conn, "
                                SELECT 
                                    COUNT(*) as total,
                                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present
                                FROM attendance 
                                WHERE student_id = $student_id
                            ");
                            $student_stats = mysqli_fetch_assoc($stats);
                            $attendance_percentage = $student_stats['total'] > 0 ? round(($student_stats['present'] / $student_stats['total']) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><code><?php echo $row['student_id']; ?></code></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>
                                <span class="course-badge">
                                    <?php echo htmlspecialchars($row['course']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if($lastStatus): ?>
                                    <span class="status-badge status-<?php echo strtolower($lastStatus['status']); ?>">
                                        <?php echo $lastStatus['status']; ?>
                                    </span>
                                    <br>
                                    <small style="color: #6c757d; font-size: 11px;">
                                        <?php echo date('M d', strtotime($lastStatus['date'])); ?>
                                    </small>
                                <?php else: ?>
                                    <span class="status-badge status-none">No Record</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <select name="status[<?php echo $student_id; ?>]" 
                                        class="status-select <?php echo $todayStatus ? strtolower($todayStatus['status']) : ''; ?>"
                                        onchange="highlightSelect(this)">
                                    <option value="Present" <?php echo ($todayStatus && $todayStatus['status'] == 'Present') ? 'selected' : ''; ?>>Present</option>
                                    <option value="Absent" <?php echo ($todayStatus && $todayStatus['status'] == 'Absent') ? 'selected' : ''; ?>>Absent</option>
                                    <option value="Late" <?php echo ($todayStatus && $todayStatus['status'] == 'Late') ? 'selected' : ''; ?>>Late</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="remarks[<?php echo $student_id; ?>]" 
                                       class="remark-input" 
                                       placeholder="Optional remark..."
                                       value="<?php echo $todayStatus ? htmlspecialchars($todayStatus['remarks']) : ''; ?>">
                            </td>
                            <td>
                                <button type="button" class="view-btn" onclick="viewStudent(<?php echo $student_id; ?>)">
                                    View Details
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px;">
                                <div style="color: #6c757d;">
                                    <p style="font-size: 16px; margin-bottom: 10px;">No students found</p>
                                    <small>Try adjusting your filters or add new students</small>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Save Section -->
        <div class="save-section">
            <button type="submit" name="submit" class="save-btn" 
                    <?php echo mysqli_num_rows($students) == 0 ? 'disabled' : ''; ?>>
                Save Attendance for <?php echo date('M d, Y', strtotime($selected_date)); ?>
            </button>
        </div>
    </form>

    <!-- Pagination -->
    <?php if($totalPages > 1): ?>
    <div class="pagination-container">
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&course=<?php echo $course_filter; ?>" 
                   class="page-btn">Previous</a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&course=<?php echo $course_filter; ?>" 
                   class="page-btn <?php echo $page == $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&course=<?php echo $course_filter; ?>" 
                   class="page-btn">Next</a>
            <?php endif; ?>
        </div>
        
        <div class="info-text" style="color: #6c757d; font-size: 14px;">
            Showing <?php echo $start + 1; ?> to <?php echo min($start + $limit, $totalRecords); ?> 
            of <?php echo $totalRecords; ?> students
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Student Details Modal -->
<div id="studentModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div id="modalContent">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
</div>

<script>
// Function to view student details
function viewStudent(studentId) {
    document.getElementById('loadingOverlay').style.display = 'flex';
    
    // Fetch student details via AJAX
    fetch('get_student_details.php?id=' + studentId)
        .then(response => response.text())
        .then(data => {
            document.getElementById('modalContent').innerHTML = data;
            document.getElementById('studentModal').style.display = 'block';
            document.getElementById('loadingOverlay').style.display = 'none';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading student details');
            document.getElementById('loadingOverlay').style.display = 'none';
        });
}

// Close modal
function closeModal() {
    document.getElementById('studentModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('studentModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Confirm before saving
function confirmSave() {
    const studentCount = <?php echo mysqli_num_rows($students); ?>;
    if(studentCount === 0) {
        alert('No students to save attendance for!');
        return false;
    }
    
    document.getElementById('loadingOverlay').style.display = 'flex';
    return confirm('Save attendance for ' + studentCount + ' students?');
}

// Highlight select based on selection
function highlightSelect(select) {
    select.className = 'status-select ' + select.value.toLowerCase();
}

// Auto-submit when course changes
document.getElementById('course').addEventListener('change', function() {
    document.getElementById('filterForm').submit();
});

// Prevent double submission
document.getElementById('attendanceForm').addEventListener('submit', function() {
    const submitBtn = document.querySelector('.save-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Saving...';
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + S to save
    if((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        document.getElementById('attendanceForm').submit();
    }
    
    // Escape to close modal
    if(e.key === 'Escape') {
        closeModal();
    }
});

// Show tooltip for keyboard shortcuts
const saveBtn = document.querySelector('.save-btn');
if(saveBtn) {
    saveBtn.setAttribute('title', 'Shortcut: Ctrl+S');
}

// Live search with debounce
let searchTimeout;
const searchInput = document.querySelector('input[name="search"]');
if(searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.getElementById('filterForm').submit();
        }, 500);
    });
}

// Highlight rows with existing attendance
document.querySelectorAll('tr').forEach(row => {
    const select = row.querySelector('.status-select');
    if(select && select.value) {
        row.style.backgroundColor = 'rgba(40, 167, 69, 0.05)';
    }
});

// Refresh modal data when needed
document.addEventListener('keydown', function(e) {
    // Ctrl+R to refresh modal data
    if(e.ctrlKey && e.key === 'r' && document.getElementById('studentModal').style.display === 'block') {
        e.preventDefault();
        const studentId = document.querySelector('[data-student-id]')?.getAttribute('data-student-id');
        if(studentId) {
            viewStudent(studentId);
        }
    }
});
</script>

</body>
</html>