<?php
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Get form data
$username = trim($_POST['username'] ?? '');

// Validate input
if (empty($username)) {
    header('Location: index.php?error=empty');
    exit();
}

// Load users from JSON file
$jsonFile = __DIR__ . '/data/users.json';

if (!file_exists($jsonFile)) {
    error_log("Users file not found: $jsonFile");
    header('Location: index.php?error=notfound');
    exit();
}

$jsonData = file_get_contents($jsonFile);
$users = json_decode($jsonData, true);

if ($users === null) {
    error_log("Invalid JSON in users file");
    header('Location: index.php?error=notfound');
    exit();
}

// Find user by username
$userFound = false;
foreach ($users as $user) {
    if ($user['username'] === $username && ($user['is_active'] ?? true)) {
        $userFound = true;
        break;
    }
}

if ($userFound) {
    // Store verified username in session
    $_SESSION['verified_username'] = $username;
    
    // Redirect to password verification page
    header('Location: verify_password.php');
    exit();
} else {
    // Username not found
    header('Location: index.php?error=notfound');
    exit();
}