<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db.php";

// Kung naka-login na, i-redirect nang tama
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'user') === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = "❌ Please enter your username and password";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'] ?? '';
            $_SESSION['name'] = $user['fullname'] ?? '';
            $_SESSION['role'] = $user['role'] ?? 'user';

            // ✅ Admin → Admin Panel | User → Homepage
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $error = "❌ Incorrect username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Foundly</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0c0a16; --panel:#171326; --border:#332747;
    --purple:#8b5cf6; --plight:#c4b5fd; --text:#f5f3ff;
    --muted:#a69ab9; --red:#fb7185;
}
body{
    font-family:"Segoe UI",Arial,sans-serif;
    background:radial-gradient(circle at top right,#241541 0%,transparent 35%),var(--bg);
    color:var(--text);
    min-height:100vh;
    display:flex;align-items:center;justify-content:center;
}
.login-card{
    background:linear-gradient(145deg,#1b162b,#151121);
    border:1px solid var(--border);
    border-radius:16px;
    padding:40px 30px;
    width:100%;max-width:400px;
    box-shadow:0 10px 40px rgba(0,0,0,.3);
}
.login-card h1{text-align:center;color:var(--plight);margin-bottom:10px;font-size:28px;}
.login-card p.subtitle{text-align:center;color:var(--muted);margin-bottom:30px;}
.error{background:rgba(251,113,133,.12);color:#fda4af;border:1px solid rgba(251,113,133,.2);padding:12px;border-radius:8px;margin-bottom:20px;}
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
<div class="login-card">
    <h1>🔐 Foundly</h1>
    <p class="subtitle">Sign in to your account</p>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Username or Email</label>
            <input type="text" name="username" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn-primary">Sign In</button>
    </form>
    
    <div class="link">
        Don't have an account? <a href="register.php">Register here</a>
    </div>
</div>
</body>
</html>
