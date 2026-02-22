<?php
// config.php - Root directory
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'attendance_system';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set timezone
date_default_timezone_set('Africa/Dar_es_Salaam');

// Base URL - change this according to your setup
define('BASE_URL', 'http://localhost/Attendance/');
define('ADMIN_URL', BASE_URL . 'admin/');
?>