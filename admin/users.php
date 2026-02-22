<?php
// admin/users.php
require_once 'auth_check.php';

// Check if user is admin
if ($current_user['user_type'] != 'admin') {
    header("Location: dashboard.php?error=Unauthorized access");
    exit();
}

require_once '../config.php';

$success = '';
$error = '';

// Handle user deletion
if (isset($_GET['delete'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete']);
    if ($delete_id != $current_user['id']) { // Don't allow deleting yourself
        if (mysqli_query($conn, "DELETE FROM users WHERE id = $delete_id")) {
            $success = "User deleted successfully!";
        } else {
            $error = "Error deleting user: " . mysqli_error($conn);
        }
    } else {
        $error = "You cannot delete your own account!";
    }
    // Use header with success/error message
    header("Location: users.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

// Handle status toggle
if (isset($_GET['toggle_status'])) {
    $toggle_id = mysqli_real_escape_string($conn, $_GET['toggle_status']);
    if ($toggle_id != $current_user['id']) { // Don't allow toggling yourself
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM users WHERE id = $toggle_id"));
        $new_status = $user['status'] == 1 ? 0 : 1;
        mysqli_query($conn, "UPDATE users SET status = $new_status WHERE id = $toggle_id");
    }
    header("Location: users.php");
    exit();
}

// Get success/error messages from URL
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

// Search
$search = "";
$where = "";
if (isset($_GET['search']) && $_GET['search'] != "") {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "WHERE username LIKE '%$search%' OR full_name LIKE '%$search%' OR email LIKE '%$search%'";
}

// Total records
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM users $where");
$totalRow = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];
$totalPages = ceil($totalRecords / $limit);

// Get users with pagination
$users = mysqli_query($conn, "SELECT * FROM users $where ORDER BY id DESC LIMIT $start, $limit");

// Get statistics
$stats_query = mysqli_query($conn, "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN user_type = 'user' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active
    FROM users");
$stats = mysqli_fetch_assoc($stats_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Attendance System</title>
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
            max-width: 1200px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }

        .stat-info h3 {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .stat-info .number {
            font-size: 24px;
            font-weight: bold;
            color: var(--dark);
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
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

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Action Bar */
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 25px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 500px;
        }

        .search-input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: var(--border-radius);
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .search-btn {
            padding: 12px 25px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            background: var(--primary-dark);
        }

        .add-btn {
            padding: 12px 25px;
            background: var(--success);
            color: white;
            text-decoration: none;
            border-radius: var(--border-radius);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .add-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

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

        /* Badges */
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            min-width: 70px;
            text-align: center;
        }

        .badge-admin {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .badge-user {
            background: #6c757d;
            color: white;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-edit {
            background: var(--primary);
            color: white;
        }

        .btn-edit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-toggle {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-toggle:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-disabled {
            background: #6c757d;
            color: white;
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Current User Badge */
        .current-user-badge {
            background: #e9ecef;
            padding: 2px 8px;
            border-radius: 50px;
            font-size: 11px;
            color: var(--dark);
            margin-left: 8px;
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

        .info-text {
            color: #6c757d;
            font-size: 14px;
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

            .action-bar {
                flex-direction: column;
            }

            .search-form {
                max-width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 13px;
            }

            table th, table td {
                padding: 10px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-small {
                width: 100%;
                text-align: center;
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
    <h2>Manage System Users</h2>
    
    <!-- Statistics Cards -->
    <div class="stats-grid fade-in">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3>Total Users</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👑</div>
            <div class="stat-info">
                <h3>Admins</h3>
                <div class="number"><?php echo $stats['admins']; ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👤</div>
            <div class="stat-info">
                <h3>Regular Users</h3>
                <div class="number"><?php echo $stats['regular_users']; ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-info">
                <h3>Active Users</h3>
                <div class="number"><?php echo $stats['active']; ?></div>
            </div>
        </div>
    </div>
    
    <!-- Alert Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success fade-in">
            <span>✅</span> <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger fade-in">
            <span>❌</span> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <!-- Action Bar -->
    <div class="action-bar">
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input" 
                   placeholder="Search by username, name or email..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">Search</button>
            <?php if ($search != ""): ?>
                <a href="users.php" class="btn-small btn-toggle" style="padding: 12px 20px;">Clear</a>
            <?php endif; ?>
        </form>
        
        <a href="add_user.php" class="add-btn">
            + Add New User
        </a>
    </div>
    
    <!-- Users Table -->
    <div class="table-container fade-in">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>User Type</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($users) > 0): ?>
                    <?php while($user = mysqli_fetch_assoc($users)): ?>
                    <tr>
                        <td>
                            #<?php echo $user['id']; ?>
                            <?php if($user['id'] == $current_user['id']): ?>
                                <span class="current-user-badge">You</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td>
                            <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" style="color: var(--primary);">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['user_type'] == 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                <?php echo ucfirst($user['user_type']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['status'] == 1 ? 'badge-active' : 'badge-inactive'; ?>">
                                <?php echo $user['status'] == 1 ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td>
                            <span title="<?php echo date('F j, Y g:i a', strtotime($user['created_at'])); ?>">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>" 
                                   class="btn-small btn-edit"
                                   title="Edit user">
                                    Edit
                                </a>
                                
                                <?php if($user['id'] != $current_user['id']): ?>
                                    <a href="?toggle_status=<?php echo $user['id']; ?>" 
                                       class="btn-small btn-toggle"
                                       title="<?php echo $user['status'] == 1 ? 'Deactivate' : 'Activate'; ?> user"
                                       onclick="return confirm('<?php echo $user['status'] == 1 ? 'Deactivate' : 'Activate'; ?> this user?')">
                                        <?php echo $user['status'] == 1 ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    
                                    <a href="?delete=<?php echo $user['id']; ?>" 
                                       class="btn-small btn-delete"
                                       title="Delete user"
                                       onclick="return confirm('Are you sure you want to delete this user?\nThis action cannot be undone!')">
                                        Delete
                                    </a>
                                <?php else: ?>
                                    <span class="btn-small btn-disabled" title="You cannot modify your own account">
                                        Current
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px;">
                            <div style="color: #6c757d;">
                                <p style="font-size: 16px; margin-bottom: 10px;">No users found</p>
                                <small>Try adjusting your search or add a new user</small>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination-container">
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>" class="page-btn">Previous</a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>" 
                   class="page-btn <?php echo $page == $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>" class="page-btn">Next</a>
            <?php endif; ?>
        </div>
        
        <div class="info-text">
            Showing <?php echo $start + 1; ?> to <?php echo min($start + $limit, $totalRecords); ?> 
            of <?php echo $totalRecords; ?> users
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Auto-hide alerts after 5 seconds -->
<script>
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // Keyboard shortcut: Alt+A to add new user
    document.addEventListener('keydown', function(e) {
        if (e.altKey && e.key === 'a') {
            e.preventDefault();
            window.location.href = 'add_user.php';
        }
    });

    // Add tooltip for keyboard shortcut
    const addBtn = document.querySelector('.add-btn');
    if (addBtn) {
        addBtn.setAttribute('title', 'Shortcut: Alt+A');
    }
</script>

</body>
</html>