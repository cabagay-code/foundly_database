<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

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
        } catch (PDOException $e) {}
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
} catch (PDOException $e) {}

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

/* Layout */
.layout{display:flex;min-height:100vh;}

/* Sidebar */
.sidebar{width:260px;background:var(--surface);border-right:1px solid var(--border);padding:32px 20px;position:fixed;height:100vh;overflow-y:auto;transition:transform .3s ease;}
.sidebar::-webkit-scrollbar{width:4px;}
.sidebar::-webkit-scrollbar-thumb{background:var(--border);border-radius:4px;}

.logo{font-size:26px;font-weight:700;color:var(--p-light);display:flex;align-items:center;gap:10px;margin-bottom:40px;}

.nav-group{margin-bottom:32px;}
.nav-title{font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:12px;padding:0 14px;}
.nav-link{display:flex;align-items:center;gap:12px;color:var(--text);text-decoration:none;padding:12px 14px;border-radius:10px;margin-bottom:4px;transition:all .2s ease;font-weight:500;font-size:14px;}
.nav-link:hover{background:var(--hover);color:var(--p-light);}
.nav-link.active{background:linear-gradient(135deg,rgba(139,92,246,.15),rgba(124,58,237,.1));color:var(--p-light);border-left:3px solid var(--primary);}

.account-box{margin-top:auto;padding:16px;background:var(--card);border-radius:12px;border:1px solid var(--border);}
.account-name{font-weight:600;font-size:14px;}
.account-role{font-size:12px;color:var(--p-light);margin-top:4px;display:inline-block;padding:2px 8px;background:rgba(139,92,246,.15);border-radius:10px;}

/* Main Content */
.main-content{margin-left:260px;padding:36px 48px;width:calc(100% - 260px);}

/* Top Bar */
.page-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;margin-bottom:40px;}
.page-header h1{font-size:32px;font-weight:700;}
.page-header p{color:var(--muted);margin-top:4px;}
.primary-btn{background:linear-gradient(135deg,var(--primary),var(--p-dark));color:white;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:600;font-size:14px;display:inline-flex;align-items:center;gap:8px;transition:all .3s ease;box-shadow:0 4px 12px rgba(139,92,246,.2);}
.primary-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(139,92,246,.3);}

/* Alerts */
.alert{padding:14px 18px;border-radius:10px;margin-bottom:24px;display:flex;align-items:center;gap:10px;}
.alert.success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.2);color:#86efac;}
.alert.error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);color:#fca5a5;}

/* Stats */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:48px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:24px;transition:all .3s ease;}
.stat-card:hover{transform:translateY(-4px);border-color:var(--primary);box-shadow:0 12px 32px rgba(139,92,246,.08);}
.stat-label{font-size:13px;color:var(--muted);margin-bottom:8px;font-weight:500;}
.stat-value{font-size:36px;font-weight:700;}
.stat-card.total{border-top:3px solid var(--primary);}
.stat-card.active{border-top:3px solid var(--warning);}
.stat-card.reunited{border-top:3px solid var(--success);}
.stat-card.split{border-top:3px solid var(--p-light);}

/* Sections */
.section{background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:32px;margin-bottom:40px;}
.section-header{display:flex;align-items:center;gap:10px;margin-bottom:28px;}
.section h2{font-size:20px;font-weight:600;color:var(--p-light);}

/* Form */
.form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:20px;}
@media(max-width:768px){.form-grid{grid-template-columns:1fr;}}
.form-group{display:flex;flex-direction:column;gap:8px;}
.form-group.full{grid-column:1 / -1;}
.form-group label{font-size:14px;font-weight:500;color:var(--text);}
.form-group input,
.form-group select,
.form-group textarea{background:var(--card);border:1px solid var(--border);color:var(--text);padding:12px 16px;border-radius:10px;font-size:15px;font-family:inherit;transition:border-color .2s ease;}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{outline:none;border-color:var(--primary);}
.submit-btn{background:linear-gradient(135deg,var(--primary),var(--p-dark));color:white;border:none;padding:14px 32px;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;transition:all .3s ease;width:100%;}
.submit-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(139,92,246,.25);}

/* Listings Grid */
.listings-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:24px;}
@media(max-width:480px){.listings-grid{grid-template-columns:1fr;}}

.listing-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;overflow:hidden;transition:all .3s ease;}
.listing-card:hover{transform:translateY(-6px);border-color:var(--primary);box-shadow:0 16px 40px rgba(0,0,0,.2);}

.listing-image{width:100%;height:200px;object-fit:cover;background:var(--card);display:flex;align-items:center;justify-content:center;font-size:56px;}

.listing-content{padding:24px;}

.badge-group{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;}
.badge{display:inline-flex;align-items:center;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;}
.badge.lost{background:rgba(239,68,68,.1);color:#fca5a5;}
.badge.found{background:rgba(34,197,94,.1);color:#86efac;}
.badge.Active{background:rgba(245,158,11,.15);color:#fcd34d;}
.badge.Reunited{background:rgba(34,197,94,.15);color:#86efac;}

.listing-title{font-size:18px;font-weight:600;margin-bottom:16px;color:var(--text);}

.listing-meta{display:flex;flex-direction:column;gap:6px;margin-bottom:20px;}
.meta-row{display:flex;align-items:flex-start;gap:8px;font-size:14px;}
.meta-row span:first-child{color:var(--muted);min-width:70px;}
.meta-row span:last-child{color:var(--text);}

/* Comments */
.comments-block{margin-top:24px;padding-top:24px;border-top:1px solid var(--border);}
.comments-header{font-size:14px;font-weight:600;color:var(--p-light);margin-bottom:16px;display:flex;align-items:center;gap:8px;}

.comment-item{padding:12px 0;border-bottom:1px solid var(--hover);}
.comment-item:last-child{border-bottom:none;}
.comment-author{font-size:13px;font-weight:600;color:var(--p-light);}
.comment-text{font-size:14px;color:var(--text);margin:4px 0;line-height:1.5;}
.comment-time{font-size:11px;color:var(--muted);}

.comment-form{margin-top:16px;display:flex;flex-direction:column;gap:10px;}
.comment-form input,
.comment-form textarea{background:var(--card);border:1px solid var(--border);color:var(--text);padding:10px 14px;border-radius:8px;font-size:14px;}
.comment-form input:focus,
.comment-form textarea:focus{outline:none;border-color:var(--primary);}
.comment-submit{align-self:flex-start;background:var(--primary);color:white;border:none;padding:8px 18px;border-radius:8px;font-size:14px;font-weight:500;cursor:pointer;transition:background .2s ease;}
.comment-submit:hover{background:var(--p-dark);}

.empty-state{text-align:center;padding:80px 20px;color:var(--muted);}
.empty-state-icon{font-size:64px;margin-bottom:16px;}
.empty-state h3{font-size:20px;margin-bottom:8px;color:var(--text);}
a{text-decoration:none;color:inherit;}
</style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">🔍 Foundly</div>
        
        <nav class="nav-group">
            <div class="nav-title">Menu</div>
            <a href="index.php" class="nav-link active">📊 Dashboard</a>
            <a href="#report" class="nav-link">📢 Report Item</a>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="nav-title">Management</div>
            <a href="admin.php" class="nav-link">⚙️ Admin Panel</a>
            <?php endif; ?>
        </nav>
        
        <div class="nav-group" style="margin-top:auto;">
            <div class="account-box">
                <div class="account-name"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></div>
                <div class="account-role"><?= ucfirst(htmlspecialchars($_SESSION['role'] ?? 'user')) ?></div>
            </div>
            <a href="logout.php" class="nav-link" style="margin-top:12px;">🚪 Logout</a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Welcome back! 👋</h1>
                <p>Here's what's happening with lost & found items today.</p>
            </div>
            <a href="#report" class="primary-btn">+ Report New Item</a>
        </div>

        <?php if(isset($_GET['success'])): ?>
        <div class="alert success">✅ <?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>
        <?php if(isset($_GET['error'])): ?>
        <div class="alert error">⚠️ <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-label">Total Listings</div>
                <div class="stat-value"><?= $totalListings ?></div>
            </div>
            <div class="stat-card active">
                <div class="stat-label">🔍 Active</div>
                <div class="stat-value"><?= $active ?></div>
            </div>
            <div class="stat-card reunited">
                <div class="stat-label">✅ Reunited</div>
                <div class="stat-value"><?= $reunited ?></div>
            </div>
            <div class="stat-card split">
                <div class="stat-label">Lost / Found</div>
                <div class="stat-value"><?= $lost ?> / <?= $found ?></div>
            </div>
        </div>

        <!-- REPORT FORM -->
        <div class="section" id="report">
            <div class="section-header">
                <h2>📝 Report a Lost or Found Item</h2>
            </div>
            <form method="POST" action="submit.php" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Item Type *</label>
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
                        <textarea name="description" rows="4" placeholder="Describe the item — color, brand, unique marks..." required></textarea>
                    </div>
                    <div class="form-group full">
                        <label>Photo (Optional)</label>
                        <input
<input type="file" name="image" accept="image/*">
                    </div>
                    <div class="form-group full">
                        <button type="submit" class="submit-btn">➕ Submit Report</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- LISTINGS -->
        <div class="section">
            <div class="section-header">
                <h2>📋 Recent Listings</h2>
            </div>
            
            <?php if (empty($listings)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>No listings yet</h3>
                    <p>Be the first to report a lost or found item above!</p>
                </div>
            <?php else: ?>
                <div class="listings-grid">
                    <?php foreach ($listings as $item): ?>
                    <div class="listing-card" id="item-<?= $item['id'] ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="listing-image">
                        <?php else: ?>
                            <div class="listing-image">📷</div>
                        <?php endif; ?>
                        
                        <div class="listing-content">
                            <div class="badge-group">
                                <span class="badge <?= strtolower($item['type']) ?>">
                                    <?= $item['type'] === 'Lost' ? '🔍 Lost' : '📦 Found' ?>
                                </span>
                                <span class="badge <?= $item['status'] ?>">
                                    <?= $item['status'] ?>
                                </span>
                            </div>
                            
                            <h3 class="listing-title"><?= htmlspecialchars($item['title']) ?></h3>
                            
                            <div class="listing-meta">
                                <div class="meta-row">
                                    <span>📍 Location:</span>
                                    <span><?= htmlspecialchars($item['location']) ?></span>
                                </div>
                                <div class="meta-row">
                                    <span>👤 Contact:</span>
                                    <span><?= htmlspecialchars($item['contact_name']) ?></span>
                                </div>
                                <div class="meta-row">
                                    <span>📞 Info:</span>
                                    <span><?= htmlspecialchars($item['contact_info']) ?></span>
                                </div>
                                <div class="meta-row">
                                    <span>🕐 Posted:</span>
                                    <span><?= date('M j, Y g:i A', strtotime($item['created_at'])) ?></span>
                                </div>
                            </div>
                            
                            <!-- COMMENTS -->
                            <div class="comments-block">
                                <div class="comments-header">💬 Messages & Updates</div>
                                
                                <?php if (!empty($commentsByListing[$item['id']])): ?>
                                    <?php foreach ($commentsByListing[$item['id']] as $c): ?>
                                    <div class="comment-item">
                                        <div class="comment-author"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="comment-text"><?= htmlspecialchars($c['comment']) ?></div>
                                        <div class="comment-time"><?= date('M j, g:i A', strtotime($c['created_at'])) ?></div>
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
                                    <button type="submit" class="comment-submit">✉️ Post Message</button>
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
