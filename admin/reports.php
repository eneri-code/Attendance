<?php
// admin/reports.php
require_once 'auth_check.php';
require_once '../config.php';

$isAdmin = ($current_user['user_type'] == 'admin');

// Get all courses for filter
$courses_query = mysqli_query($conn, "SELECT DISTINCT course FROM students ORDER BY course");
$courses = [];
while($c = mysqli_fetch_assoc($courses_query)) {
    $courses[] = $c['course'];
}

// Handle date range
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'); // Today
$selected_course = isset($_GET['course']) ? $_GET['course'] : '';

// Preset date ranges
if (isset($_GET['range'])) {
    switch($_GET['range']) {
        case 'today':
            $date_from = $date_to = date('Y-m-d');
            break;
        case 'week':
            $date_from = date('Y-m-d', strtotime('-7 days'));
            $date_to = date('Y-m-d');
            break;
        case 'month':
            $date_from = date('Y-m-01');
            $date_to = date('Y-m-d');
            break;
        case 'last_month':
            $date_from = date('Y-m-01', strtotime('first day of last month'));
            $date_to = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'year':
            $date_from = date('Y-01-01');
            $date_to = date('Y-12-31');
            break;
    }
}

// Build WHERE clause for attendance
$where_conditions = ["a.date BETWEEN '$date_from' AND '$date_to'"];

if (!empty($selected_course)) {
    $where_conditions[] = "s.course = '$selected_course'";
}

$where = "WHERE " . implode(" AND ", $where_conditions);

// Get overall statistics
$overall_query = mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT a.student_id) as total_students,
        COUNT(*) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    $where
");
$overall = mysqli_fetch_assoc($overall_query);

$total_records = $overall['total_records'] ?: 0;
$present_percentage = $total_records > 0 ? round(($overall['present_count'] / $total_records) * 100, 1) : 0;
$absent_percentage = $total_records > 0 ? round(($overall['absent_count'] / $total_records) * 100, 1) : 0;
$late_percentage = $total_records > 0 ? round(($overall['late_count'] / $total_records) * 100, 1) : 0;

// Get statistics by course
$course_stats = mysqli_query($conn, "
    SELECT 
        s.course,
        COUNT(DISTINCT s.id) as total_students,
        COUNT(a.id) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
        ROUND(SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_rate
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.date BETWEEN '$date_from' AND '$date_to'
    " . (!empty($selected_course) ? "WHERE s.course = '$selected_course'" : "") . "
    GROUP BY s.course
    ORDER BY attendance_rate DESC
");

// Get detailed student attendance
$student_details = mysqli_query($conn, "
    SELECT 
        s.id,
        s.student_id,
        s.name,
        s.course,
        COUNT(a.id) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
        ROUND(SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_rate
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.date BETWEEN '$date_from' AND '$date_to'
    " . (!empty($selected_course) ? "WHERE s.course = '$selected_course'" : "") . "
    GROUP BY s.id
    ORDER BY attendance_rate DESC, s.course, s.name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports - Attendance System</title>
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
            --border-radius: 10px;
            --box-shadow: 0 5px 20px rgba(0,0,0,0.1);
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

        /* Report Controls */
        .report-controls {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .date-presets {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .preset-btn {
            padding: 8px 16px;
            background: #e9ecef;
            color: var(--dark);
            text-decoration: none;
            border-radius: 50px;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .preset-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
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
            padding: 12px;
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

        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
        }

        .summary-card h3 {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .summary-card .number {
            font-size: 36px;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .summary-card .percentage {
            font-size: 16px;
            color: #6c757d;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        /* Course Cards */
        .course-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .course-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-5px);
        }

        .course-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .course-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .course-header p {
            font-size: 13px;
            opacity: 0.9;
        }

        .course-body {
            padding: 20px;
        }

        .course-stat {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .course-stat .label {
            color: #6c757d;
        }

        .course-stat .value {
            font-weight: 600;
        }

        .rating-bar {
            width: 100%;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            margin: 15px 0;
            overflow: hidden;
        }

        .rating-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success), var(--info));
            border-radius: 3px;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow-x: auto;
            margin-bottom: 30px;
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
        }

        table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-good { background: #d4edda; color: #155724; }
        .status-warning { background: #fff3cd; color: #856404; }
        .status-bad { background: #f8d7da; color: #721c24; }

        /* Print Styles */
        @media print {
            .no-print, .navbar, .report-controls, .action-buttons {
                display: none !important;
            }
            
            body {
                background: white;
                padding: 20px;
            }
            
            .container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            
            .summary-card, .course-card, .table-container {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }
            
            table th {
                background: #f0f0f0 !important;
                color: black !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .course-header {
                background: #f0f0f0 !important;
                color: black !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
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

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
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
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <h2>Attendance Reports</h2>
    
    <!-- Report Controls -->
    <div class="report-controls fade-in">
        <div class="date-presets">
            <a href="?range=today&course=<?php echo $selected_course; ?>" class="preset-btn">Today</a>
            <a href="?range=week&course=<?php echo $selected_course; ?>" class="preset-btn">Last 7 Days</a>
            <a href="?range=month&course=<?php echo $selected_course; ?>" class="preset-btn">This Month</a>
            <a href="?range=last_month&course=<?php echo $selected_course; ?>" class="preset-btn">Last Month</a>
            <a href="?range=year&course=<?php echo $selected_course; ?>" class="preset-btn">This Year</a>
            <a href="reports.php" class="preset-btn">All Time</a>
        </div>
        
        <form method="GET" id="reportForm">
            <div class="filter-grid">
                <div class="filter-item">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="filter-input" 
                           value="<?php echo $date_from; ?>" required>
                </div>
                
                <div class="filter-item">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="filter-input" 
                           value="<?php echo $date_to; ?>" required>
                </div>
                
                <div class="filter-item">
                    <label>Course</label>
                    <select name="course" class="filter-input">
                        <option value="">All Courses</option>
                        <?php foreach($courses as $course): ?>
                            <option value="<?php echo htmlspecialchars($course); ?>" 
                                <?php echo $selected_course == $course ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="action-buttons">
                <!-- <button type="submit" class="btn btn-primary">Generate Report</button> -->
                <a href="export_pdf.php?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&course=<?php echo $selected_course; ?>" 
                   class="btn btn-success" target="_blank">
                    Export to PDF
                </a>
                <!-- <button type="button" class="btn btn-warning" onclick="window.print()">
                    Print Report
                </button> -->
            </div>
        </form>
    </div>
    
    <!-- Date Range Info -->
    <div style="margin-bottom: 20px; color: #6c757d;">
        <strong>Report Period:</strong> 
        <?php echo date('F j, Y', strtotime($date_from)); ?> - 
        <?php echo date('F j, Y', strtotime($date_to)); ?>
        <?php if(!empty($selected_course)): ?>
            | <strong>Course:</strong> <?php echo htmlspecialchars($selected_course); ?>
        <?php endif; ?>
    </div>
    
    <!-- Summary Cards -->
    <div class="summary-cards fade-in">
        <div class="summary-card">
            <h3>Total Records</h3>
            <div class="number"><?php echo $total_records; ?></div>
            <div class="percentage">Attendance records</div>
        </div>
        
        <div class="summary-card">
            <h3>Present</h3>
            <div class="number"><?php echo $overall['present_count'] ?: 0; ?></div>
            <div class="percentage"><?php echo $present_percentage; ?>% of total</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $present_percentage; ?>%; background: #28a745;"></div>
            </div>
        </div>
        
        <div class="summary-card">
            <h3>Absent</h3>
            <div class="number"><?php echo $overall['absent_count'] ?: 0; ?></div>
            <div class="percentage"><?php echo $absent_percentage; ?>% of total</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $absent_percentage; ?>%; background: #dc3545;"></div>
            </div>
        </div>
        
        <div class="summary-card">
            <h3>Late</h3>
            <div class="number"><?php echo $overall['late_count'] ?: 0; ?></div>
            <div class="percentage"><?php echo $late_percentage; ?>% of total</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $late_percentage; ?>%; background: #ffc107;"></div>
            </div>
        </div>
    </div>
    
    <!-- Course Statistics -->
    <h3 style="margin-bottom: 20px;">Course-wise Attendance</h3>
    <div class="course-grid fade-in">
        <?php if(mysqli_num_rows($course_stats) > 0): ?>
            <?php while($course = mysqli_fetch_assoc($course_stats)): 
                $rate_color = $course['attendance_rate'] >= 75 ? 'success' : ($course['attendance_rate'] >= 50 ? 'warning' : 'danger');
            ?>
                <div class="course-card">
                    <div class="course-header">
                        <h3><?php echo htmlspecialchars($course['course']); ?></h3>
                        <p><?php echo $course['total_students']; ?> Students</p>
                    </div>
                    <div class="course-body">
                        <div class="course-stat">
                            <span class="label">Total Records:</span>
                            <span class="value"><?php echo $course['total_records']; ?></span>
                        </div>
                        <div class="course-stat">
                            <span class="label">Present:</span>
                            <span class="value" style="color: #28a745;"><?php echo $course['present_count']; ?></span>
                        </div>
                        <div class="course-stat">
                            <span class="label">Absent:</span>
                            <span class="value" style="color: #dc3545;"><?php echo $course['absent_count']; ?></span>
                        </div>
                        <div class="course-stat">
                            <span class="label">Late:</span>
                            <span class="value" style="color: #ffc107;"><?php echo $course['late_count']; ?></span>
                        </div>
                        
                        <div class="rating-bar">
                            <div class="rating-fill" style="width: <?php echo $course['attendance_rate']; ?>%;"></div>
                        </div>
                        
                        <div class="course-stat">
                            <span class="label">Attendance Rate:</span>
                            <span class="value" style="color: <?php echo $rate_color == 'success' ? '#28a745' : ($rate_color == 'warning' ? '#ffc107' : '#dc3545'); ?>;">
                                <?php echo $course['attendance_rate']; ?>%
                            </span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 40px; background: white; border-radius: var(--border-radius);">
                <p>No course data available for the selected period</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Detailed Student Report -->
    <h3 style="margin: 30px 0 20px;">Detailed Student Attendance</h3>
    <div class="table-container fade-in">
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Total Days</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Late</th>
                    <th>Attendance Rate</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($student_details) > 0): ?>
                    <?php while($student = mysqli_fetch_assoc($student_details)): 
                        $rate = $student['attendance_rate'] ?: 0;
                        $status_class = $rate >= 75 ? 'status-good' : ($rate >= 50 ? 'status-warning' : 'status-bad');
                        $status_text = $rate >= 75 ? 'Good' : ($rate >= 50 ? 'Average' : 'Poor');
                    ?>
                        <tr>
                            <td><code><?php echo $student['student_id']; ?></code></td>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td><?php echo $student['total_records']; ?></td>
                            <td style="color: #28a745;"><?php echo $student['present_count']; ?></td>
                            <td style="color: #dc3545;"><?php echo $student['absent_count']; ?></td>
                            <td style="color: #ffc107;"><?php echo $student['late_count']; ?></td>
                            <td><strong><?php echo $rate; ?>%</strong></td>
                            <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px;">
                            No attendance records found for the selected period
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Report Summary -->
    <div style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--box-shadow); margin-top: 20px;">
        <h4 style="margin-bottom: 15px;">Report Summary</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <div>
                <strong>Period:</strong><br>
                <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?>
            </div>
            <div>
                <strong>Total Students:</strong><br>
                <?php echo $overall['total_students'] ?: 0; ?>
            </div>
            <div>
                <strong>Overall Attendance:</strong><br>
                <span style="color: <?php echo $present_percentage >= 75 ? '#28a745' : ($present_percentage >= 50 ? '#ffc107' : '#dc3545'); ?>;">
                    <?php echo $present_percentage; ?>%
                </span>
            </div>
            <div>
                <strong>Generated On:</strong><br>
                <?php echo date('F j, Y g:i a'); ?>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-submit form when course changes
document.querySelector('select[name="course"]').addEventListener('change', function() {
    document.getElementById('reportForm').submit();
});

// Validate date range
document.getElementById('reportForm').addEventListener('submit', function(e) {
    const dateFrom = new Date(document.querySelector('input[name="date_from"]').value);
    const dateTo = new Date(document.querySelector('input[name="date_to"]').value);
    
    if (dateFrom > dateTo) {
        e.preventDefault();
        alert('"Date From" cannot be later than "Date To"');
    }
});

// Keyboard shortcut: Ctrl+P to print
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.print();
    }
});

// Add tooltips
const exportBtn = document.querySelector('.btn-success');
if (exportBtn) {
    exportBtn.setAttribute('title', 'Export as PDF');
}

const printBtn = document.querySelector('.btn-warning');
if (printBtn) {
    printBtn.setAttribute('title', 'Print Report (Ctrl+P)');
}
</script>

</body>
</html>