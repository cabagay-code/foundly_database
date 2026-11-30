<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db.php";

// Kung naka-login na, diretso sa index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (empty($fullname) || empty($username) || empty($email) || empty($password)) {
        $error = "❌ Please fill in all fields";
    } elseif ($password !== $confirm_password) {
        $error = "❌ Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "❌ Password must be at least 6 characters";
    } else {
        // Check kung may kaparehong username o email
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->rowCount() > 0) {
                $error = "❌ Username or email already exists";
            } else {
                // Hash ang password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $pdo->prepare("INSERT INTO users (fullname, username, email, password, role) VALUES (?, ?, ?, ?, 'user')");
                $stmt->execute([$fullname, $username, $email, $hashed_password]);
                
                $success = "✅ Account created successfully! You can now <a href='login.php'>Login</a>";
            }
        } catch (PDOException $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Foundly</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0c0a16; --panel:#171326; --border:#332747;
    --purple:#8b5cf6; --plight:#c4b5fd; --text:#f5f3ff;
    --muted:#a69ab9; --red:#fb7185; --green:#22c55e;
}
body{
    font-family:"Segoe UI",Arial,sans-serif;
    background:radial-gradient(circle at top right,#241541 0%,transparent 35%),var(--bg);
    color:var(--text);
    min-height:100vh;
    display:flex;align-items:center;justify-content:center;
    padding:20px;
}
.register-card{
    background:linear-gradient(145deg,#1b162b,#151121);
    border:1px solid var(--border);
    border-radius:16px;
    padding:40px 30px;
    width:100%;max-width:420px;
    box-shadow:0 10px 40px rgba(0,0,0,.3);
}
.register-card h1{text-align:center;color:var(--plight);margin-bottom:10px;font-size:28px;}
.register-card p.subtitle{text-align:center;color:var(--muted);margin-bottom:30px;}
.error{background:rgba(251,113,133,.12);color:#fda4af;border:1px solid rgba(251,113,133,.2);padding:12px;border-radius:8px;margin-bottom:20px;}
.success{background:rgba(34,197,94,.12);color:#86efac;border:1px solid rgba(34,197,94,.2);padding:12px;border-radius:8px;margin-bottom:20px;}
.success a{color:var(--plight);text-decoration:underline;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;margin-bottom:8px;font-size:14px;color:#ddd;}
.form-group input{
    width:100%;padding:12px 15px;
    background:#0f0d19;border:1px solid var(--border);
    color:white;border-radius:8px;font-size:15px;outline:none;
}
.form-group input:focus{border-color:var(--purple);}
.btn-primary{
    width:100%;padding:12px;
    background:linear-gradient(135deg,#8b5cf6,#6d28d9);
    color:white;border:none;border-radius:8px;
    font-size:16px;font-weight:600;cursor:pointer;
    transition:.2s;
}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(139,92,246,.3);}
.link{text-align:center;margin-top:20px;font-size:14px;color:var(--muted);}
.link a{color:var(--plight);text-decoration:none;}
</style>
</head>
<body>
<div class="register-card">
    <h1>✨ Create Account</h1>
    <p class="subtitle">Join Foundly today</p>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= $success ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="fullname" required autofocus>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn-primary">Create Account</button>
    </form>
    
    <div class="link">
        Already have an account? <a href="login.php">Sign In</a>
    </div>
</div>
</body>
</html>
