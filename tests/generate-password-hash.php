<?php
/**
 * Generate Password Hash for Admin Restoration
 * Access via: /tests/generate-password-hash.php
 */

// Security: Only allow on localhost or specific IPs
$allowed_ips = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'], $allowed_ips)) {
    die('Access denied');
}

$password = 'freedom21';
$hash = password_hash($password, PASSWORD_BCRYPT);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #4CAF50;
            padding-bottom: 10px;
        }
        .hash-box {
            background: #f9f9f9;
            border: 2px solid #4CAF50;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            font-size: 14px;
        }
        .sql-box {
            background: #263238;
            color: #aed581;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
        }
        .success {
            color: #4CAF50;
            font-weight: bold;
        }
        .label {
            font-weight: bold;
            color: #666;
            margin-top: 15px;
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Admin Password Hash Generator</h1>
        
        <span class="label">Original Password:</span>
        <div class="hash-box">
            <strong>freedom21</strong>
        </div>

        <span class="label">Generated Bcrypt Hash:</span>
        <div class="hash-box">
            <?php echo htmlspecialchars($hash); ?>
        </div>

        <span class="label">SQL to Restore Admin Access:</span>
        <div class="sql-box">
UPDATE users <br>
SET <br>
&nbsp;&nbsp;password = '<?php echo htmlspecialchars($hash); ?>',<br>
&nbsp;&nbsp;role = 'super_admin',<br>
&nbsp;&nbsp;status = 'active',<br>
&nbsp;&nbsp;is_verified = 1,<br>
&nbsp;&nbsp;approval_status = 'approved'<br>
WHERE email = 'admin@itransfernamibia.com';<br><br>

-- Verify it worked:<br>
SELECT id, name, email, role, status FROM users WHERE email = 'admin@itransfernamibia.com';
        </div>

        <p class="success">✅ Copy the SQL above and run it in phpMyAdmin to restore your admin access with password 'freedom21'</p>
    </div>
</body>
</html>
