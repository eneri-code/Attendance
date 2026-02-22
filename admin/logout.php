<?php
// logout.php - Root directory
session_start();

// 1. Clear session variables from memory
$_SESSION = array();

// 2. If you want to kill the session cookie as well (highly recommended)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destroy the session on the server
session_destroy();

// 4. Prevent Browser Caching
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies

// 5. Redirect to login page
header("Location: ../index.php");
exit();
?>