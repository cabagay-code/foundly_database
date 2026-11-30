<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($fullname) || empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        try {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (fullname, username, email, password, role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->execute([$fullname, $username, $email, $hashed]);
            
            $success = "✅ Account created successfully! You can now log in.";
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'email')) {
                $error = "❌ The email '$email' is already registered — please use a different email";
            } elseif (str_contains($e->getMessage(), 'username')) {
                $error = "❌ The username '$username' is already taken — please choose another";
            } else {
                $error = "Error: " . $e->getMessage();
            }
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
body{font-family:"Segoe UI",Arial,sans-serif;background:#0c0a16;color:#f5f3ff;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.register-box{background:#171326;border:1px solid #332747;border-radius:16px;padding:40px;width:100%;max-width:420px;}
h1{text-align:center;color:#c4b5fd;margin-bottom:10px;}
.subtitle{text-align:center;color:#a69ab9;margin-bottom:30px;}
.error{background:rgba(251,113,133,.12);color:#fda4af;border:1px solid rgba(251,113,133,.2);padding:12px;border-radius:8px;margin-bottom:20px;}
.success{background:rgba(34,197,94,.12);color:#86efac;border:1px solid rgba(34,197,94,.2);padding:12px;border-radius:8px;margin-bottom:20px;}
.success a{color:#86efac;text-decoration:underline;}
.form-group{margin-bottom:18px;}
label{display:block;margin-bottom:8px;font-size:14px;color:#ddd;}
input{width:100%;padding:12px 15px;background:#0f0d19;border:1px solid #332747;color:white;border-radius:8px;font-size:15px;}
input:focus{outline:none;border-color:#8b5cf6;}
button{width:100%;padding:14px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:white;border:none;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;}
button:hover{transform:translateY(-2px);}
.login-link{text-align:center;margin-top:20px;font-size:14px;color:#a69ab9;}
.login-link a{color:#c4b5fd;text-decoration:none;}
</style>
</head>
<body>

<div class="register-box">
    <h1>✨ Foundly.</h1>
    <p class="subtitle">Create your account</p>

    <?php if($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if($success): ?>
    <div class="success">
        <?= htmlspecialchars($success) ?>
        <br><br>
        <a href="login.php">Go to Login →</a>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="fullname" required placeholder="Enter your full name">
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Choose a username">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required placeholder="Enter your email">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="At least 6 characters">
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required placeholder="Repeat your password">
        </div>
        <button type="submit">CREATE ACCOUNT</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Log in</a>
    </div>
</div>

</body>
</html>
