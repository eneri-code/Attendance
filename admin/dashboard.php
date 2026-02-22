<?php
// admin/dashboard.php
require_once 'auth_check.php';
require_once '../config.php';

// Get statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM students"))['total'];

$today = date('Y-m-d');
$today_attendance = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM attendance WHERE date = '$today'"))['total'];

$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];

// Get recent attendance
$recent_attendance = mysqli_query($conn, "
    SELECT a.*, s.name, s.student_id 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    ORDER BY a.date DESC 
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Attendance System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Modern Dashboard CSS */
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --warning-color: #f8961e;
            --dark-color: #1e1e2f;
            --light-color: #f8f9fa;
            --gray-color: #6c757d;
            --border-radius: 12px;
            --box-shadow: 0 8px 30px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f6fa;
            color: #2d3436;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }

        /* Welcome Section */
        .welcome-section {
            margin-bottom: 40px;
            padding: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: var(--border-radius);
            color: white;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.25);
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }

        .welcome-section p {
            font-size: 1.1rem;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        .date-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 50px;
            margin-top: 15px;
            font-size: 0.9rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        /* Statistics Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-card h3 {
            font-size: 1rem;
            color: var(--gray-color);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 2.8rem;
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .stat-card .btn-small {
            display: inline-block;
            padding: 8px 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .stat-card .btn-small:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Card Styles */
        .card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 2px solid #f0f2f5;
            font-weight: 600;
            font-size: 1.2rem;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        }

        .card-header::before {
            content: '📊';
            font-size: 1.3rem;
        }

        /* Quick Actions Row */
        .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            padding: 25px;
        }

        .row .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .row .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        /* Table Styles */
        .table-container {
            padding: 25px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        }

        table th {
            background: #f8f9fa;
            color: #2d3436;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            color: #4a5568;
        }

        table tr:hover {
            background: #f8f9fa;
        }

        /* Badge Styles */
        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
            min-width: 80px;
        }

        .badge-present {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #1e7e34;
        }

        .badge-late {
            background: linear-gradient(135deg, #fad0c4 0%, #ffd1ff 100%);
            color: #b45f06;
        }

        .badge-absent {
            background: linear-gradient(135deg, #fbc2eb 0%, #a6c1ee 100%);
            color: #b71c1c;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--gray-color);
            font-style: italic;
        }

        .empty-state::before {
            content: '📭';
            display: block;
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
                margin: 15px auto;
            }

            .welcome-section h1 {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .row {
                grid-template-columns: 1fr;
            }

            .card-header {
                padding: 15px 20px;
            }

            .table-container {
                padding: 15px;
            }

            table {
                font-size: 0.85rem;
            }

            table th, table td {
                padding: 12px 8px;
            }

            .badge {
                padding: 4px 8px;
                min-width: 60px;
                font-size: 0.75rem;
            }
        }

        /* Loading Animation */
        .loading {
            position: relative;
            overflow: hidden;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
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
            background: #2d3436;
            color: white;
            font-size: 0.8rem;
            border-radius: 5px;
            white-space: nowrap;
            z-index: 1000;
            margin-bottom: 5px;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46a1 100%);
        }

        /* Animations */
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

        .stat-card, .card {
            animation: fadeInUp 0.6s ease;
        }

        .stat-card:nth-child(2) {
            animation-delay: 0.1s;
        }

        .stat-card:nth-child(3) {
            animation-delay: 0.2s;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <h1>👋 Welcome back, <?php echo htmlspecialchars($current_user['full_name']); ?>!</h1>
        <p>Here's what's happening with your attendance system today.</p>
        <div class="date-badge">
            📅 <?php echo date('l, F j, Y'); ?>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card" data-tooltip="Total registered students">
            <div class="icon">👥</div>
            <h3>Total Students</h3>
            <div class="number"><?php echo $total_students; ?></div>
            <a href="students.php" class="btn-small">View All →</a>
        </div>
        
        <div class="stat-card" data-tooltip="Attendance marked today">
            <div class="icon">📝</div>
            <h3>Today's Attendance</h3>
            <div class="number"><?php echo $today_attendance; ?></div>
            <a href="attendance.php" class="btn-small">View Details →</a>
        </div>
        
        <?php if ($current_user['user_type'] == 'admin'): ?>
        <div class="stat-card" data-tooltip="System users">
            <div class="icon">👤</div>
            <h3>System Users</h3>
            <div class="number"><?php echo $total_users; ?></div>
            <a href="users.php" class="btn-small">Manage Users →</a>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">Quick Actions</div>
        <div class="row">
            <a href="add_student.php" class="btn">
                <span>➕</span> Add New Student
            </a>
            <a href="add_attendance.php" class="btn">
                <span>📝</span> Mark Attendance
            </a>
            <a href="reports.php" class="btn">
                <span>📊</span> Generate Report
            </a>
        </div>
    </div>
    
    <!-- Recent Attendance -->
    <div class="card">
        <div class="card-header">Recent Attendance Records</div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($recent_attendance) > 0): ?>
                        <?php while($att = mysqli_fetch_assoc($recent_attendance)): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($att['date'])); ?></td>
                            <td><code><?php echo $att['student_id']; ?></code></td>
                            <td><?php echo htmlspecialchars($att['name']); ?></td>
                            <td>
                                <span class="badge <?php 
                                    echo $att['status'] == 'Present' ? 'badge-present' : 
                                        ($att['status'] == 'Late' ? 'badge-late' : 'badge-absent'); 
                                ?>">
                                    <?php echo $att['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    No attendance records found<br>
                                    <small>Start by marking attendance</small>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Optional: Add JavaScript for interactive features -->
<script>
    // Add loading animation to cards when content is loading
    document.addEventListener('DOMContentLoaded', function() {
        // Smooth hover effects
        const cards = document.querySelectorAll('.stat-card, .btn');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });

        // Add tooltip functionality (if needed)
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(tooltip => {
            tooltip.addEventListener('mouseenter', function(e) {
                const tooltipText = this.getAttribute('data-tooltip');
                if (tooltipText) {
                    const tooltipEl = document.createElement('div');
                    tooltipEl.className = 'custom-tooltip';
                    tooltipEl.textContent = tooltipText;
                    document.body.appendChild(tooltipEl);
                    
                    const rect = this.getBoundingClientRect();
                    tooltipEl.style.left = rect.left + (rect.width / 2) - (tooltipEl.offsetWidth / 2) + 'px';
                    tooltipEl.style.top = rect.top - tooltipEl.offsetHeight - 10 + 'px';
                    
                    this.addEventListener('mouseleave', function() {
                        tooltipEl.remove();
                    });
                }
            });
        });
    });
</script>

<style>
    /* Additional tooltip styles */
    .custom-tooltip {
        position: fixed;
        background: #2d3436;
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 0.85rem;
        z-index: 9999;
        pointer-events: none;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        animation: fadeIn 0.2s ease;
    }

    .custom-tooltip::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border-width: 6px;
        border-style: solid;
        border-color: #2d3436 transparent transparent transparent;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Print styles */
    @media print {
        .navbar, .btn, .btn-small {
            display: none;
        }
        
        .welcome-section {
            background: none;
            color: black;
        }
        
        .stat-card {
            border: 1px solid #ddd;
            box-shadow: none;
        }
    }
</style>

</body>
</html>