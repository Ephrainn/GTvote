<?php
session_start();
session_unset();
session_destroy();

// Clear any cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Logged Out</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; text-align: center; }
        .container { max-width: 400px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        .success { color: #4CAF50; }
        .btn { background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class='container'>
        <h2 class='success'>✅ Successfully Logged Out</h2>
        <p>Your admin session has been cleared.</p>
        <p>You can now login with your new password.</p>
        <br>
        <a href='login.php' class='btn'>Login Again</a>
    </div>
</body>
</html>";
?>
