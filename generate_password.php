<?php
/**
 * Password Hash Generator
 * Use this script to generate password hashes for your users.json file
 * 
 * Usage: Run this file in your browser or command line
 */

// Change this to the password you want to hash
$plainPassword = "password";

// Generate hash
$hash = password_hash($plainPassword, PASSWORD_DEFAULT);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator</title>
    <style>
        body {
            font-family: monospace;
            padding: 40px;
            background: #1e1e1e;
            color: #d4d4d4;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        h1 {
            color: #4ec9b0;
        }
        .info {
            background: #2d2d2d;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .hash {
            background: #1e1e1e;
            padding: 15px;
            border-radius: 5px;
            word-break: break-all;
            border: 1px solid #4ec9b0;
            color: #ce9178;
        }
        label {
            color: #569cd6;
            display: block;
            margin-top: 20px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Password Hash Generator</h1>
        
        <div class="info">
            <label>Plain Password:</label>
            <div class="hash"><?php echo htmlspecialchars($plainPassword); ?></div>
            
            <label>Generated Hash:</label>
            <div class="hash"><?php echo htmlspecialchars($hash); ?></div>
        </div>
        
        <div class="info">
            <h3>Instructions:</h3>
            <p>1. Edit the <code>$plainPassword</code> variable in this file</p>
            <p>2. Refresh this page to generate a new hash</p>
            <p>3. Copy the hash and use it in your users.json file</p>
            <p><br><strong>Note:</strong> All sample users in users.json use password: <code>password</code></p>
        </div>
    </div>
</body>
</html>