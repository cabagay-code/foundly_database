<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("❌ Access Denied");
}

$displayName = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Admin';

// Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalListings = $pdo->query("SELECT COUNT(*) FROM listings")->fetchColumn();
$activeListings = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'Active'")->fetchColumn();
$closedListings = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'Reunited'")->fetchColumn();

// Data
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$listings = $pdo->query("SELECT * FROM listings ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Edit Handler
$editing = false;
$listing = null;

if (isset($_GET['edit_id'])) {
    $editing = true;
    $stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $listing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_edit'])) {
        $stmt = $pdo->prepare("UPDATE listings SET title=?, type=?, location=?, description=?, status=? WHERE id=?");
        $stmt->execute([
            $_POST['title'],
            $_POST['type'],
            $_POST['location'],
            $_POST['description'],
            $_POST['status'],
            $_GET['edit_id']
        ]);
        header("Location: admin.php");
        exit;
    }
}

// Delete Handler
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM listings WHERE id = ?");
    $stmt->execute([$_GET['delete_id']]);
    header("Location: admin.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - Foundly</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0F0C19; --surface:#1A152B; --card:#241D3C; --hover:#2E254E;
    --primary:#8B5CF6; --p-light:#A78BFA; --p-dark:#7C3AED;
    --success:#22C55E; --warning:#F59E0B; --danger:#EF4444;
    --text:#F8F7FC; --muted:#A89FC7; --border:#382E56;
}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;line-height:1.6;}

/* Header */
.top-bar{background:var(--surface);border-bottom:1px solid var(--border);padding:18px 40px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100;}
.top-bar .logo{font-size:22px;font-weight:700;color:var(--p-light);display:flex;align-items:center;gap:10px;}
.top-bar .nav{display:flex;align-items:center;gap:24px;}
.top-bar .nav span{color:var(--muted);font-size:14px;}
.top-bar .nav a{color:var(--p-light);text-decoration:none;font-size:14px;font-weight:500;transition:opacity .2s;}
.top-bar .nav a:hover{opacity:.8;}

/* Container */
.container{max-width:1280px;margin:0 auto;padding:32px 40px;}
.back-link{display:inline-flex;align-items:center;color:var(--muted);text-decoration:none;font-size:14px;margin-bottom:24px;transition:color .2s;}
.back-link:hover{color:var(--p-light);}

/* Welcome */
.welcome{margin-bottom:40px;}
.welcome h1{font-size:28px;margin-bottom:6px;}
.welcome p{color:var(--muted);font-size:15px;}

/* Stats Cards */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:40px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:24px;transition:transform .2s,box-shadow .2s;}
.stat-card:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(139,92,246,.08);}
.stat-card .label{font-size:13px;color:var(--muted);margin-bottom:8px;font-weight:500;}
.stat-card .value{font-size:36px;font-weight:700;}
.stat-card.total{border-top:3px solid var(--primary);}
.stat-card.active{border-top:3px solid var(--warning);}
.stat-card.closed{border-top:3px solid var(--success);}
.stat-card.users{border-top:3px solid var(--p-light);}

/* Section */
.section{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:28px;}
.section-title{font-size:18px;font-weight:600;margin-bottom:20px;color:var(--p-light);display:flex;align-items:center;gap:10px;}

/* Edit Form */
.edit-form{max-width:620px;margin:0 auto;}
.edit-form h2{font-size:22px;margin-bottom:24px;color:var(--p-light);text-align:center;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;margin-bottom:8px;font-size:14px;font-weight:500;color:var(--text);}
.form-group input,
.form-group select,
.form-group textarea{width:100%;padding:12px 16px;background:var(--card);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:15px;font-family:inherit;transition:border-color .2s;}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{outline:none;border-color:var(--primary);}
.form-actions{display:flex;gap:12px;margin-top:24px;}
.btn{padding:10px 24px;border-radius:8px;font-size:14px;font-weight:600;border:none;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;transition:all .2s;}
.btn-cancel{background:transparent;color:var(--p-light);border:1px solid var(--border);}
.btn-cancel:hover{background:var(--hover);border-color:var(--primary);}
.btn-save{background:linear-gradient(135deg,var(--primary),var(--p-dark));color:white;}
.btn-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(139,92,246,.3);}

/* Tables */
.table-wrapper{overflow-x:auto;}
table{width:100%;border-collapse:separate;border-spacing:0;}
table th,
table td{padding:14px 16px;text-align:left;font-size:14px;border-bottom:1px solid var(--border);}
table th{color:var(--muted);font-weight:600;font-size:13px;text-transform:uppercase;letter-spacing:.5px;background:var(--card);}
table tr:hover td{background:var(--hover);}
table tr:last-child td{border-bottom:none;}

/* Badges */
.badge{display:inline-flex;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.badge.admin{background:rgba(139,92,246,.15);color:var(--p-light);}
.badge.user{background:rgba(34,197,94,.15);color:var(--success);}
.badge.Active{background:rgba(245,158,11,.15);color:var(--warning);}
.badge.Reunited{background:rgba(34,197,94,.15);color:var(--success);}

/* Action Buttons */
.action-group{display:flex;gap:6px;}
.btn-sm{padding:6px 12px;border-radius:6px;font-size:12px;font-weight:600;border:none;cursor:pointer;text-decoration:none;transition:opacity .2s;}
.btn-sm:hover{opacity:.85;}
.btn-edit{background:var(--primary);color:white;}
.btn-delete{background:var(--danger);color:white;}

.empty{text-align:center;padding:40px;color:var(--muted);font-size:15px;}
</style>
</head>
<body>

<!-- Top Bar -->
<div class="top-bar">
    <div class="logo">✨ Foundly</div>
    <div class="nav">
        <span>Welcome, <?= htmlspecialchars($displayName) ?></span>
        <a href="index.php">← Back to Site</a>
        <a href="logout.php" style="color:var(--danger);">Logout</a>
    </div>
</div>

<div class="container">
    <a href="admin.php" class="back-link">← Back to Dashboard</a>

    <?php if ($editing && $listing): ?>
    <!-- Edit Form -->
    <div class="section">
        <div class="edit-form">
            <h2>✏️ Edit Listing</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($listing['title']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="Lost" <?= $listing['type'] === 'Lost' ? 'selected' : '' ?>>🔍 Lost Item</option>
                        <option value="Found" <?= $listing['type'] === 'Found' ? 'selected' : '' ?>>📦 Found Item</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($listing['location']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?= htmlspecialchars($listing['description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active" <?= $listing['status'] === 'Active' ? 'selected' : '' ?>>🟡 Active — Still looking</option>
                        <option value="Reunited" <?= $listing['status'] === 'Reunited' ? 'selected' : '' ?>>🟢 Reunited — Item returned</option>
                    </select>
                </div>

                <div class="form-actions">
                    <a href="admin.php" class="btn btn-cancel">Cancel</a>
                    <button type="submit" name="save_edit" class="btn btn-save">💾 Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>

    <!-- Welcome -->
    <div class="welcome">
        <h1>Admin Dashboard 👋</h1>
        <p>Manage listings and users from one place</p>
    </div>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card total">
            <div class="label">Total Listings</div>
            <div class="value"><?= $totalListings ?></div>
        </div>
        <div class="stat-card active">
            <div class="label">🔍 Active</div>
            <div class="value"><?= $activeListings ?></div>
        </div>
        <div class="stat-card closed">
            <div class="label">✅ Reunited</div>
            <div class="value"><?= $closedListings ?></div>
        </div>
        <div class="stat-card users">
            <div class="label">👥 Total Users</div>
            <div class="value"><?= $totalUsers ?></div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="section">
        <h3 class="section-title">👥 All Users</h3>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr><td colspan="5" class="empty">No users yet</td></tr>
                    <?php else: foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['fullname']) ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Listings Table -->
    <div class="section">
        <h3 class="section-title">📋 All Listings</h3>
        <div class="table-wrapper">
            <table>
                <thead>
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
                </thead>
                <tbody>
                    <?php if (empty($listings)): ?>
                    <tr><td colspan="8" class="empty">No listings yet — be the first to post!</td></tr>
                    <?php else: foreach ($listings as $l): ?>
                    <tr>
                        <td>#<?= $l['id'] ?></td>
                        <td><strong><?= htmlspecialchars($l['title']) ?></strong></td>
                        <td><?= $l['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?></td>
                        <td><?= htmlspecialchars($l['location']) ?></td>
                        <td><?= htmlspecialchars($l['username'] ?? '—') ?></td>
                        <td><span class="badge <?= $l['status'] ?>"><?= $l['status'] ?></span></td>
                        <td style="color:var(--muted);font-size:13px;"><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
                        <td>
                            <div class="action-group">
                                <a href="admin.php?edit_id=<?= $l['id'] ?>" class="btn-sm btn-edit">✏️ Edit</a>
                                <a href="admin.php?delete_id=<?= $l['id'] ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this listing? This cannot be undone.')">🗑️ Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
