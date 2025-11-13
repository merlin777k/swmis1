<?php
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Check if username was verified in step 1
if (!isset($_SESSION['verified_username'])) {
    header('Location: index.php');
    exit();
}

// Get form data
$password = trim($_POST['password'] ?? '');
$username = $_SESSION['verified_username'];

// Validate input
if (empty($password)) {
    header('Location: verify_password.php?error=empty');
    exit();
}

// Load users from JSON file
$jsonFile = __DIR__ . '/data/users.json';

if (!file_exists($jsonFile)) {
    error_log("Users file not found: $jsonFile");
    header('Location: verify_password.php?error=invalid');
    exit();
}

$jsonData = file_get_contents($jsonFile);
$users = json_decode($jsonData, true);

if ($users === null) {
    error_log("Invalid JSON in users file");
    header('Location: verify_password.php?error=invalid');
    exit();
}

// Find user and verify password
$userFound = null;
foreach ($users as $user) {
    if ($user['username'] === $username && ($user['is_active'] ?? true)) {
        $userFound = $user;
        break;
    }
}

if ($userFound && password_verify($password, $userFound['password'])) {
    // Clear verified username from session
    unset($_SESSION['verified_username']);
    
    // Set session variables
    $_SESSION['user_id'] = $userFound['id'];
    $_SESSION['username'] = $userFound['username'];
    $_SESSION['full_name'] = $userFound['full_name'] ?? $userFound['username'];
    $_SESSION['role'] = $userFound['role'] ?? 'user';
    $_SESSION['login_time'] = time();

    // Update last login in JSON file
    foreach ($users as &$user) {
        if ($user['id'] === $userFound['id']) {
            $user['last_login'] = date('Y-m-d H:i:s');
            break;
        }
    }
    
    // Save updated users back to JSON
    file_put_contents($jsonFile, json_encode($users, JSON_PRETTY_PRINT));
    
    // Log activity
    logActivity($userFound['id'], 'login', $_SERVER['REMOTE_ADDR']);

    // Redirect to dashboard
    header('Location: dashboard.php');
    exit();
} else {
    // Invalid password
    header('Location: verify_password.php?error=invalid');
    exit();
}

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