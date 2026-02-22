<?php
// admin/auth_check.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Check database connection
require_once '../config.php';

// Verify user still exists and is active
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = '$user_id' AND status = 1";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    // User not found or inactive
    session_destroy();
    header("Location: ../index.php?error=Account not found or inactive");
    exit();
}

$current_user = mysqli_fetch_assoc($result);
?>