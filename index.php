<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check kung naka-login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once "db.php";

if (empty($_SESSION['name']) && !empty($_SESSION['fullname'])) {
    $_SESSION['name'] = $_SESSION['fullname'];
}

// Handle comment submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_item_comment'])) {
    $listing_id = (int)($_POST['listing_id'] ?? 0);
    $name = trim($_POST['comment_name'] ?? '');
    $comment = trim($_POST['item_comment'] ?? '');

    if ($listing_id > 0 && $name !== "" && $comment !== "") {
        try {
            $stmt = $pdo->prepare("INSERT INTO item_comments (listing_id, name, comment, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$listing_id, $name, $comment]);
        } catch (PDOException $e) {
            // Silent fail
        }
    }
    header("Location: index.php#item-" . $listing_id);
    exit;
}

// Get all listings
try {
    $stmt = $pdo->query("SELECT * FROM listings ORDER BY created_at DESC");
    $listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $listings = [];
}

// Get all comments
$commentsByListing = [];
try {
    $commentStmt = $pdo->query("SELECT * FROM item_comments ORDER BY created_at ASC");
    $allComments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allComments as $c) {
        $commentsByListing[$c['listing_id']][] = $c;
    }
} catch (PDOException $e) {
    // No comments yet
}

// Count stats
$totalListings = count($listings);
$active = $reunited = $lost = $found = 0;
foreach ($listings as $item) {
    if (($item['status'] ?? '') === 'Active') $active++;
    if (($item['status'] ?? '') === 'Reunited') $reunited++;
    if (($item['type'] ?? '') === 'Lost') $lost++;
    if (($item['type'] ?? '') === 'Found') $found++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Foundly - Lost & Found</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#0c0a16; --panel:#171326; --border:#332747;
    --purple:#8b5cf6; --plight:#c4b5fd; --text:#f5f3ff;
    --muted:#a69ab9; --red:#fb7185; --green:#22c55e; --yellow:#fbbf24;
}
body{font-family:"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;}
.layout{display:flex;min-height:100vh;}
.sidebar{width:250px;background:var(--panel);border-right:1px solid var(--border);padding:28px 18px;position:fixed;height:100vh;overflow-y:auto;}
.logo{font-size:30px;font-weight:bold;color:var(--plight);margin-bottom:35px;}
.nav-title{color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:1px;margin:22px 0 12px;}
.nav-link{display:flex;align-items:center;gap:10px;color:#c9c1da;text-decoration:none;padding:12px 14px;margin-bottom:6px;border-radius:10px;transition:.25s;}
.nav-link:hover,.nav-link.active{background:linear-gradient(135deg,#49306d,#33234f);color:white;transform:translateX(3px);}
.account-box{margin-top:25px;padding:15px;background:rgba(139,92,246,.08);border-radius:10px;}
.account-name{font-weight:600;font-size:14px;}
.account-role{font-size:12px;color:var(--plight);margin-top:3px;}
.main-content{margin-left:250px;padding:30px 35px;width:calc(100% - 250px);}
.topbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:30px;gap:15px;}
.topbar h1{font-size:28px;}
.topbar p{color:var(--muted);margin-top:5px;}
.report-btn{background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:white;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:600;transition:.25s;}
.report-btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(139,92,246,.3);}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:25px;}
.alert.success{background:rgba(34,197,94,.12);color:#86efac;border:1px solid rgba(34,197,94,.2);}
.alert.error{background:rgba(251,113,133,.12);color:#fda4af;border:1px solid rgba(251,113,133,.2);}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:40px;}
.stat-card{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:25px;}
.stat-card h3{font-size:14px;color:var(--muted);margin-bottom:10px;}
.stat-value{font-size:32px;font-weight:bold;}
.stat-total{border-left:4px solid var(--purple);}
.stat-active{border-left:4px solid var(--yellow);}
.stat-reunited{border-left:4px solid var(--green);}
.section{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:30px;margin-bottom:40px;}
.section h2{font-size:20px;margin-bottom:25px;color:var(--plight);}
.form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;}
@media(max-width:600px){.form-grid{grid-template-columns:1fr;}}
.form-group{display:flex;flex-direction:column;gap:8px;}
.form-group.full{grid-column:1 / -1;}
.form-group label{font-size:14px;color:#ddd;}
.form-group input,.form-group select,.form-group textarea{background:#0f0d19;border:1px solid var(--border);color:white;padding:12px 15px;border-radius:8px;font-size:15px;outline:none;transition:.2s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--purple);}
.btn-primary{background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:white;border:none;padding:12px 30px;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;transition:.25s;}
.btn-primary:hover{transform:translateY(-2px);}
.listings-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:22px;}
.listing-card{background:var(--panel);border:1px solid var(--border);border-radius:16px;overflow:hidden;transition:.25s;}
.listing-card:hover{transform:translateY(-3px);box-shadow:0 8px 25px rgba(0,0,0,.2);}
.listing-img{width:100%;height:180px;object-fit:cover;background:#282138;display:flex;align-items:center;justify-content:center;font-size:60px;}
.listing-body{padding:20px;}
.badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;margin-bottom:10px;}
.badge.lost{background:rgba(251,113,133,.15);color:#fda4af;}
.badge.found{background:rgba(34,197,94,.15);color:#86efac;}
.badge.active{background:rgba(251,191,36,.15);color:#fcd34d;}
.badge.reunited{background:rgba(34,197,94,.15);color:#86efac;}
.listing-title{font-size:18px;margin-bottom:12px;}
.listing-meta{font-size:13px;color:var(--muted);line-height:1.8;}
.listing-meta p{margin-bottom:4px;}
.comments-section{margin-top:20px;padding-top:20px;border-top:1px solid var(--border);}
.comments-section h4{font-size:14px;color:var(--muted);margin-bottom:12px;}
.comment{padding:10px 0;border-bottom:1px solid var(--border);}
.comment strong{font-size:14px;}
.comment p{font-size:13px;color:#ccc;margin:4px 0;}
.comment small{font-size:11px;color:var(--muted);}
.comment-form{margin-top:15px;display:flex;flex-direction:column;gap:10px;}
.comment-form input,.comment-form textarea{background:#0f0d19;border:1px solid var(--border);color:white;padding:10px;border-radius:6px;font-size:14px;}
.comment-btn{align-self:flex-start;background:#49306d;color:white;border:none;padding:8px 14px;border-radius:6px;font-size:13px;cursor:pointer;transition:.2s;}
.comment-btn:hover{background:#5a4080;}
.empty-state{text-align:center;padding:60px 20px;color:var(--muted);}
.empty-state h3{margin-bottom:10px;}
a{text-decoration:none;color:inherit;}
</style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">🔍 Foundly</div>
        
        <div class="nav-title">Navigation</div>
        <a href="index.php" class="nav-link active">📊 Dashboard</a>
        <a href="#report" class="nav-link">📢 Report Item</a>
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <div class="nav-title">Admin</div>
        <a href="admin.php" class="nav-link">⚙️ Admin Panel</a>
        <?php endif; ?>
        
        <div class="nav-title">Account</div>
        <a href="logout.php" class="nav-link">🚪 Logout</a>
        
        <div class="account-box">
            <div class="account-name"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></div>
            <div class="account-role"><?= ucfirst(htmlspecialchars($_SESSION['role'] ?? 'user')) ?></div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Welcome back! 👋</h1>
                <p>Here's what's happening on Foundly</p>
            </div>
            <a href="#report" class="report-btn">+ Report New Item</a>
        </div>

        <?php if(isset($_GET['success'])): ?>
        <div class="alert success">✅ <?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>
        <?php if(isset($_GET['error'])): ?>
        <div class="alert error">⚠️ <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats">
            <div class="stat-card stat-total">
                <h3>Total Listings</h3>
                <div class="stat-value"><?= $totalListings ?></div>
            </div>
            <div class="stat-card stat-active">
                <h3>Active</h3>
                <div class="stat-value"><?= $active ?></div>
            </div>
            <div class="stat-card stat-reunited">
                <h3>Reunited</h3>
                <div class="stat-value"><?= $reunited ?></div>
            </div>
            <div class="stat-card">
                <h3>Lost / Found</h3>
                <div class="stat-value"><?= $lost ?> / <?= $found ?></div>
            </div>
        </div>

        <!-- REPORT FORM -->
        <div class="section" id="report">
            <h2>📝 Report a Lost or Found Item</h2>
            <form method="POST" action="submit.php" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Type *</label>
                        <select name="type" required>
                            <option value="">— Select —</option>
                            <option value="Lost">🔍 I Lost Something</option>
                            <option value="Found">📦 I Found Something</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active" selected>🟢 Active</option>
                            <option value="Reunited">✅ Reunited / Returned</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <input type="text" name="category" placeholder="e.g. Wallet, Phone, ID" required>
                    </div>
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" maxlength="100" placeholder="Short description" required>
                    </div>
                    <div class="form-group full">
                        <label>Location *</label>
                        <input type="text" name="location" placeholder="Where was it found or lost?" required>
                    </div>
                    <div class="form-group">
                        <label>Your Name *</label>
                        <input type="text" name="contact_name" placeholder="Your full name" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Info *</label>
                        <input type="text" name="contact_info" placeholder="Phone or Email" required>
                    </div>
                    <div class="form-group full">
                        <label>Description *</label>
                        <textarea name="description" rows="4" placeholder="Describe the item in detail — color, brand, unique marks..." required></textarea>
                    </div>
                    <div class="form-group full">
                        <label>Photo (Optional)</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <div class="form-group full">
                        <button type="submit" class="btn-primary">➕ Submit Report</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- LISTINGS -->
        <div class="section">
            <h2>📋 Recent Listings</h2>
            
            <?php if (empty($listings)): ?>
                <div class="empty-state">
                    <h3>No listings yet</h3>
                    <p>Be the first to report a lost or found item above!</p>
                </div>
            <?php else: ?>
                <div class="listings-grid">
                    <?php foreach ($listings as $item): ?>
                    <div class="listing-card" id="item-<?= $item['id'] ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="listing-img">
                        <?php else: ?>
                            <div class="listing-img">📷</div>
                        <?php endif; ?>
                        <div class="listing-body">
                            <span class="badge <?= strtolower($item['type']) ?>"><?= $item['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?></span>
                            <span class="badge <?= strtolower($item['status']) ?>"><?= $item['status'] ?></span>
                            
                            <h3 class="listing-title"><?= htmlspecialchars($item['title']) ?></h3>
                            
                            <div class="listing-meta">
                                <p><strong>📍 Location:</strong> <?= htmlspecialchars($item['location']) ?></p>
                                <p><strong>👤 Contact:</strong> <?= htmlspecialchars($item['contact_name']) ?></p>
                                <p><strong>📞 Info:</strong> <?= htmlspecialchars($item['contact_info']) ?></p>
                                <p><strong>🕐 Posted:</strong> <?= date('M j, Y g:i A', strtotime($item['created_at'])) ?></p>
                            </div>
                            
                            <!-- COMMENTS -->
                            <div class="comments-section">
                                <h4>💬 Messages & Updates</h4>
                                
                                <?php
if (!empty($commentsByListing[$item['id']])): ?>
                                    <?php foreach ($commentsByListing[$item['id']] as $c): ?>
                                        <div class="comment">
                                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                                            <p><?= htmlspecialchars($c['comment']) ?></p>
                                            <small><?= date('M j, g:i A', strtotime($c['created_at'])) ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="font-size:13px;color:var(--muted);">No messages yet. Be the first to leave one below!</p>
                                <?php endif; ?>

                                <!-- ADD COMMENT FORM -->
                                <form method="POST" class="comment-form">
                                    <input type="hidden" name="listing_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="submit_item_comment" value="1">
                                    
                                    <input type="text" name="comment_name" placeholder="Your name" required>
                                    <textarea name="item_comment" placeholder="Write a message or update..." required rows="2"></textarea>
                                    <button type="submit" class="comment-btn">✉️ Post Message</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>
