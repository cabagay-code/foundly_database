<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if user is ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("❌ Access Denied: Only administrators can access this page.");
}

// Get logged-in user's name safely
$displayName = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Admin';

// Get total stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalListings = $pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
$activeListings = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'Active'")->fetchColumn();
$closedListings = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'Reunited'")->fetchColumn();

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get all listings
$listings = $pdo->query("SELECT * FROM listings ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - Foundly</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0c0a16; --panel:#171326; --border:#332747;
    --purple:#8b5cf6; --plight:#c4b5fd; --text:#f5f3ff;
    --muted:#a69ab9; --red:#fb7185; --green:#22c55e; --yellow:#fbbf24;
}
body{font-family:"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;}
.header{background:var(--panel);border-bottom:1px solid var(--border);padding:15px 30px;display:flex;justify-content:space-between;align-items:center;}
.header h1{font-size:22px;color:var(--plight);}
.nav-links a{color:var(--plight);text-decoration:none;margin-left:20px;}
.nav-links a:hover{text-decoration:underline;}
.container{max-width:1200px;margin:30px auto;padding:0 20px;}
.welcome{margin-bottom:30px;}
.welcome h2{font-size:24px;margin-bottom:5px;}
.welcome p{color:var(--muted);}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:40px;}
.card{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:25px;}
.card h3{font-size:14px;color:var(--muted);margin-bottom:10px;}
.card .num{font-size:32px;font-weight:bold;}
.card.total{border-left:4px solid var(--purple);}
.card.active{border-left:4px solid var(--yellow);}
.card.closed{border-left:4px solid var(--green);}
.card.users{border-left:4px solid var(--plight);}
.section{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:25px;margin-bottom:30px;}
.section h3{font-size:18px;margin-bottom:20px;color:var(--plight);}
table{width:100%;border-collapse:collapse;}
table th,table td{padding:12px;text-align:left;border-bottom:1px solid var(--border);font-size:14px;}
table th{color:var(--muted);font-weight:600;}
.badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:500;}
.badge.admin{background:rgba(139,92,246,.2);color:var(--plight);}
.badge.user{background:rgba(34,197,94,.2);color:var(--green);}
.badge.Active{background:rgba(251,191,36,.2);color:var(--yellow);}
.badge.Reunited{background:rgba(34,197,94,.2);color:var(--green);}
.back-link{display:inline-block;margin-bottom:20px;color:var(--plight);text-decoration:none;}
.back-link:hover{text-decoration:underline;}
.action-btn{padding:6px 12px;border-radius:6px;text-decoration:none;font-size:13px;margin-right:5px;}
.edit-btn{background:var(--purple);color:white;}
.delete-btn{background:var(--red);color:white;}
</style>
</head>
<body>

<div class="header">
    <h1>🔐 Foundly Admin Panel</h1>
    <div class="nav-links">
        <span>Welcome, <?= htmlspecialchars($displayName) ?></span>
        <a href="index.php">← Back to Site</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <a href="index.php" class="back-link">← Back to Main Site</a>
    
    <div class="welcome">
        <h2>Welcome to Admin Dashboard 👋</h2>
        <p>Manage all listings and users from here</p>
    </div>

    <!-- Stats Cards -->
    <div class="cards">
        <div class="card total">
            <h3>Total Listings</h3>
            <div class="num"><?= $totalListings ?></div>
        </div>
        <div class="card active">
            <h3>Active</h3>
            <div class="num"><?= $activeListings ?></div>
        </div>
        <div class="card closed">
            <h3>Reunited</h3>
            <div class="num"><?= $closedListings ?></div>
        </div>
        <div class="card users">
            <h3>Total Users</h3>
            <div class="num"><?= $totalUsers ?></div>
        </div>
    </div>

    <!-- Users Section -->
    <div class="section">
        <h3>👥 All Users</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
            </tr>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['fullname']) ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Listings Section -->
    <div class="section">
        <h3>📋 All Listings</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Location</th>
                <th>Posted By</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($listings as $l): ?>
            <tr>
                <td><?= $l['id'] ?></td>
                <td><?= htmlspecialchars($l['title']) ?></td>
                <td><?= $l['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?></td>
                <td><?= htmlspecialchars($l['location']) ?></td>
                <td><?= htmlspecialchars($l['username'] ?? '—') ?></td>
                <td><span class="badge <?= $l['status'] ?>"><?= $l['status'] ?></span></td>
                <td><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
                <td>
                    <a href="edit_listing.php?id=<?= $l['id'] ?>" class="action-btn edit-btn">✏️ Edit</a>
                    <a href="delete_listing.php?id=<?= $l['id'] ?>" class="action-btn delete-btn" onclick="return confirm('Delete this listing?')">🗑️ Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

</body>
</html>
