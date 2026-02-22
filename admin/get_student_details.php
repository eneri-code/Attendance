<?php
// admin/get_student_details.php
require_once 'auth_check.php';
require_once '../config.php';

// Define $isAdmin from session
$isAdmin = ($_SESSION['user_type'] == 'admin');

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get student information
$student_query = mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id");
$student = mysqli_fetch_assoc($student_query);

if (!$student) {
    echo "<p>Student not found</p>";
    exit();
}

// Get attendance statistics
$stats_query = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count
    FROM attendance 
    WHERE student_id = $student_id
");
$stats = mysqli_fetch_assoc($stats_query);

$total = $stats['total_records'] ?: 0;
$present = $stats['present_count'] ?: 0;
$absent = $stats['absent_count'] ?: 0;
$late = $stats['late_count'] ?: 0;

$present_percentage = $total > 0 ? round(($present / $total) * 100, 1) : 0;
$absent_percentage = $total > 0 ? round(($absent / $total) * 100, 1) : 0;
$late_percentage = $total > 0 ? round(($late / $total) * 100, 1) : 0;

// Get attendance history
$history_query = mysqli_query($conn, "
    SELECT * FROM attendance 
    WHERE student_id = $student_id 
    ORDER BY date DESC 
    LIMIT 20
");
?>

<!-- Modal Header -->
<div class="modal-header">
    <h2>Student Attendance Details</h2>
</div>

<!-- Student Information -->
<div class="student-info" data-student-id="<?php echo $student_id; ?>">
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

<!-- Attendance Statistics -->
<div class="attendance-stats">
    <div class="stat-card">
        <h4>Total Records</h4>
        <div class="number"><?php echo $total; ?></div>
    </div>
    <div class="stat-card" style="border-top: 3px solid #28a745;">
        <h4>Present</h4>
        <div class="number"><?php echo $present; ?></div>
        <div class="percentage"><?php echo $present_percentage; ?>%</div>
    </div>
    <div class="stat-card" style="border-top: 3px solid #dc3545;">
        <h4>Absent</h4>
        <div class="number"><?php echo $absent; ?></div>
        <div class="percentage"><?php echo $absent_percentage; ?>%</div>
    </div>
    <div class="stat-card" style="border-top: 3px solid #ffc107;">
        <h4>Late</h4>
        <div class="number"><?php echo $late; ?></div>
        <div class="percentage"><?php echo $late_percentage; ?>%</div>
    </div>
</div>

<!-- Overall Attendance Progress -->
<div style="margin: 20px 0;">
    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
        <span>Overall Attendance Rate</span>
        <span style="font-weight: bold; color: <?php 
            echo $present_percentage >= 75 ? '#28a745' : ($present_percentage >= 50 ? '#ffc107' : '#dc3545'); 
        ?>;">
            <?php echo $present_percentage; ?>%
        </span>
    </div>
    <div class="progress-bar">
        <div class="progress-fill" style="width: <?php echo $present_percentage; ?>%;"></div>
    </div>
    <div style="display: flex; justify-content: space-between; margin-top: 5px;">
        <small style="color: #6c757d;">0%</small>
        <small style="color: #6c757d;">50%</small>
        <small style="color: #6c757d;">100%</small>
    </div>
</div>

<!-- Attendance History -->
<div class="attendance-history">
    <h3>Recent Attendance History</h3>
    
    <?php if(mysqli_num_rows($history_query) > 0): ?>
        <table class="history-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php while($record = mysqli_fetch_assoc($history_query)): ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo strtolower($record['status']); ?>">
                            <?php echo $record['status']; ?>
                        </span>
                    </td>
                    <td class="remark-text" title="<?php echo htmlspecialchars($record['remarks']); ?>">
                        <?php echo $record['remarks'] ? htmlspecialchars($record['remarks']) : '-'; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <!-- Summary Row -->
        <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 4px; font-size: 13px;">
            <strong>Summary:</strong> 
            Present: <?php echo $present; ?> (<?php echo $present_percentage; ?>%) | 
            Absent: <?php echo $absent; ?> (<?php echo $absent_percentage; ?>%) | 
            Late: <?php echo $late; ?> (<?php echo $late_percentage; ?>%)
        </div>
        
    <?php else: ?>
        <div style="text-align: center; color: #6c757d; padding: 30px;">
            <p style="font-size: 16px; margin-bottom: 10px;">No attendance records found</p>
            <small>This student has no attendance history yet</small>
        </div>
    <?php endif; ?>
</div>

<!-- Action Buttons -->
<div style="display: flex; gap: 10px; margin-top: 25px; padding-top: 20px; border-top: 2px solid #f0f0f0;">
    <a href="attendance.php?search=<?php echo urlencode($student['name']); ?>" class="btn" style="flex: 1; text-align: center;">
        Mark Attendance
    </a>
    <?php if($isAdmin): ?>
    <a href="edit_student.php?id=<?php echo $student_id; ?>" class="btn" style="flex: 1; text-align: center; background: #17a2b8;">
        Edit Student
    </a>
    <?php endif; ?>
</div>