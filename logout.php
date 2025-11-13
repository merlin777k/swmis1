<?php
session_start();

// Log logout activity if user is logged in
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', $_SERVER['REMOTE_ADDR']);
}

// Destroy all session data
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: index.php');
exit();

// Function to log activity
function logActivity($userId, $action, $ipAddress) {
    $logFile = __DIR__ . '/data/activity_logs.json';
    
    // Load existing logs
    $logs = [];
    if (file_exists($logFile)) {
        $logData = file_get_contents($logFile);
        $logs = json_decode($logData, true) ?? [];
    }
    
    // Add new log entry
    $logs[] = [
        'user_id' => $userId,
        'action' => $action,
        'ip_address' => $ipAddress,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Save logs
    file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT));
}