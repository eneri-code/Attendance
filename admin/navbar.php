<?php
// admin/navbar.php
if (!isset($current_user)) {
    require_once 'auth_check.php';
}
?>
<link rel="stylesheet" href="../style.css">

<nav class="admin-navbar">
    <div class="nav-brand">
        <a href="dashboard.php">📋 Attendance System</a>
    </div>
    
    <div class="nav-menu">
        <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            📊 Dashboard
        </a>
        
        <a href="students.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>">
            👥 Students
        </a>
        
        <a href="attendance.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active' : ''; ?>">
            📝 Attendance
        </a>
        
        <a href="reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
            📊 Reports
        </a>
        
        <?php if ($current_user['user_type'] == 'admin'): ?>
            <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                👤 Users
            </a>
        <?php endif; ?>
    </div>
    
    <div class="nav-user">
        <div class="user-dropdown">
            <span class="user-info">
                👋 <?php echo htmlspecialchars($current_user['full_name']); ?>
                <small>(<?php echo $current_user['user_type'] == 'admin' ? 'Admin' : 'User'; ?>)</small>
                <span class="dropdown-icon">▼</span>
            </span>
            
            <div class="dropdown-content">
                <hr>
                <a href="logout.php" class="text-danger">🚪 Logout</a>
            </div>
        </div>
    </div>
</nav>

<style>
.admin-navbar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 1rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.nav-brand a {
    color: white;
    text-decoration: none;
    font-size: 1.3rem;
    font-weight: bold;
}

.nav-menu {
    display: flex;
    gap: 0.5rem;
}

.nav-link {
    color: white;
    text-decoration: none;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    transition: all 0.3s ease;
    font-size: 0.95rem;
}

.nav-link:hover {
    background: rgba(255,255,255,0.2);
}

.nav-link.active {
    background: rgba(255,255,255,0.3);
    font-weight: 500;
}

.nav-user {
    position: relative;
}

.user-dropdown {
    position: relative;
    display: inline-block;
}

.user-info {
    background: rgba(255,255,255,0.2);
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
    transition: background 0.3s ease;
}

.user-info:hover {
    background: rgba(255,255,255,0.3);
}

.dropdown-icon {
    font-size: 12px;
}

.dropdown-content {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    min-width: 200px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
    border-radius: 5px;
    margin-top: 5px;
    z-index: 1001;
}

.user-dropdown:hover .dropdown-content {
    display: block;
}

.dropdown-content a {
    color: #333;
    padding: 12px 16px;
    text-decoration: none;
    display: block;
    transition: background 0.3s ease;
    font-size: 0.9rem;
}

.dropdown-content a:hover {
    background: #f5f5f5;
}

.dropdown-content hr {
    margin: 5px 0;
    border: none;
    border-top: 1px solid #eee;
}

.dropdown-content .text-danger {
    color: #dc3545;
}

.dropdown-content .text-danger:hover {
    background: #fff5f5;
}

@media (max-width: 768px) {
    .admin-navbar {
        flex-direction: column;
        padding: 1rem;
    }
    
    .nav-menu {
        flex-wrap: wrap;
        justify-content: center;
        margin: 1rem 0;
    }
    
    .nav-link {
        padding: 0.3rem 0.8rem;
        font-size: 0.85rem;
    }
}
</style>