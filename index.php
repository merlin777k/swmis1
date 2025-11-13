<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Get error message if any
$error = $_GET['error'] ?? '';
$errorMessage = '';

if ($error === 'empty') {
    $errorMessage = 'Please enter a username.';
} elseif ($error === 'notfound') {
    $errorMessage = 'Username not found.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Barangay Tiniwisan, Butuan City</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #1a5490 0%, #2d7db8 50%, #87a96b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 50%, rgba(135, 169, 107, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.25);
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo-container img {
            width: 250px;
            height: 250px;
            object-fit: contain;
            margin-bottom: 15px;
            filter: drop-shadow(0 2px 8px rgba(0,0,0,0.1));
        }
        .header-text {
            text-align: center;
            margin-bottom: 30px;
        }
        .location-badge {
            display: inline-block;
            background: linear-gradient(135deg, #1a5490 0%, #2d7db8 100%);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
            text-transform: uppercase;
        }
        h1 {
            color: #1a5490;
            margin-bottom: 8px;
            font-size: 28px;
            font-weight: 700;
        }
        .subtitle {
            color: #666;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .step-indicator {
            color: #87a96b;
            font-size: 13px;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
        }
        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: #2d7db8;
            box-shadow: 0 0 0 3px rgba(45, 125, 184, 0.1);
        }
        .error-message {
            background: #fff0f0;
            color: #d32f2f;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #d32f2f;
            display: flex;
            align-items: center;
        }
        .error-message::before {
            content: '⚠️';
            margin-right: 8px;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #1a5490 0%, #2d7db8 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 84, 144, 0.3);
            background: linear-gradient(135deg, #2d7db8 0%, #1a5490 100%);
        }
        .btn:active {
            transform: translateY(0);
        }
        .footer-note {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e1e8ed;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-container">
            <!-- Replace 'logo1.jpg' with your actual logo file path -->
            <img src="logo1.jpg" alt="Barangay Tiniwisan Logo" width="300" height="300">
        </div>
        
        <div class="header-text">
            <div class="location-badge">Barangay Tiniwisan</div>
            <h1>Welcome Back</h1>
            <p class="subtitle">Butuan City, Philippines</p>
            <p class="step-indicator">Step 1 of 2: Enter your username</p>
        </div>
        
        <?php if ($errorMessage): ?>
            <div class="error-message"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="verify_username.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    required 
                    autofocus
                    autocomplete="username"
                    placeholder="Enter your username"
                >
            </div>
            <button type="submit" class="btn">Continue</button>
        </form>
        
        <div class="footer-note">
            Barangay Solid Waste Management Information System (BSWMIS) 2025
        </div>
    </div>
</body>
</html>