<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $wardrobe = new Wardrobe();

// ==========================================
// API ROUTING (Handle AJAX requests)
// ==========================================
if (isset($_REQUEST['action'])) {
    header('Content-Type: application/json');
    $action = $_REQUEST['action'];
    
    try {
        // Verify CSRF for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
        }

        switch ($action) {
            case 'add_item':
                $imagePath = null;
                if (!empty($_FILES['image']['name'])) {
                    $imageResult = uploadImage($_FILES['image'], 'clothes');
                    if ($imageResult['success']) {
                        $imagePath = $imageResult['path'];
                    }
                }
                
                $db = Database::getInstance();
                $db->query(
                    "INSERT INTO clothing_items (user_id, category_id, item_name, color_primary, color_secondary, material, brand, season, occasion_type, item_description, favorite_status, image_url, is_active, wear_count, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, NOW())",
                    [
                        $auth->getUserId(),
                        $_POST['category_id'],
                        $_POST['item_name'],
                        $_POST['color_primary'],
                        $_POST['color_secondary'] ?? null,
                        $_POST['material'] ?? null,
                        $_POST['brand'] ?? null,
                        $_POST['season'] ?? 'all',
                        $_POST['occasion_type'] ?? 'all',
                        $_POST['item_description'] ?? null,
                        isset($_POST['favorite_status']) ? 1 : 0,
                        $imagePath
                    ]
                );
                
                echo json_encode(['success' => true, 'message' => 'Item added to archive!']);
                break;

            case 'update_item':
                $itemId = (int)($_POST['item_id'] ?? 0);
                
                // Get existing image if no new one is uploaded
                $existingItem = $db->query("SELECT image_url FROM clothing_items WHERE item_id = ? AND user_id = ?", [$itemId, $auth->getUserId()])->fetch();
                $imagePath = $existingItem['image_url'] ?? null;
                
                if (!empty($_FILES['image']['name'])) {
                    $imageResult = uploadImage($_FILES['image'], 'clothes');
                    if ($imageResult['success']) {
                        $imagePath = $imageResult['path'];
                    }
                }
                
                $db = Database::getInstance();
                $db->query(
                    "UPDATE clothing_items SET category_id=?, item_name=?, color_primary=?, color_secondary=?, material=?, brand=?, season=?, occasion_type=?, item_description=?, favorite_status=?, image_url=? WHERE item_id=? AND user_id=?",
                    [
                        $_POST['category_id'],
                        $_POST['item_name'],
                        $_POST['color_primary'],
                        $_POST['color_secondary'] ?? null,
                        $_POST['material'] ?? null,
                        $_POST['brand'] ?? null,
                        $_POST['season'] ?? 'all',
                        $_POST['occasion_type'] ?? 'all',
                        $_POST['item_description'] ?? null,
                        isset($_POST['favorite_status']) ? 1 : 0,
                        $imagePath,
                        $itemId,
                        $auth->getUserId()
                    ]
                );
                
                echo json_encode(['success' => true, 'message' => 'Item updated!']);
                break;

            case 'get_item':
                $itemId = (int)($_GET['item_id'] ?? 0);
                $db = Database::getInstance();
                $item = $db->query("SELECT * FROM clothing_items WHERE item_id = ? AND user_id = ?", [$itemId, $auth->getUserId()])->fetch();
                if ($item) {
                    echo json_encode(['success' => true, 'data' => ['item' => $item]]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Item not found']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        // Log the actual error to your PHP error log
        error_log("Wardrobe API Error: " . $e->getMessage());
        // Return a clean JSON error to the frontend
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Check PHP logs.']);
    }
    exit; // CRITICAL: Stop executing, don't render HTML below
}

// ==========================================
// PAGE RENDERING
// ==========================================
 $categories = $wardrobe->getCategories();
 $items = $wardrobe->getItems();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>My Wardrobe - SmartWardrobe AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Rajdhani:wght@500;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --orange: #FF6200;
            --orange-light: #FF8C42;
            --bg: #EDECEB;
            --grid-color: rgba(0,0,0,0.06);
            --sidebar-bg: #0a0a0a;
            --card-bg: rgba(255,255,255,0.85);
            --text-primary: #111;
            --text-muted: #666;
            --border-light: rgba(0,0,0,0.08);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg); font-family: 'Rajdhani', sans-serif; overflow-x: hidden; color: var(--text-primary); }
        
        .grid-bg {
            background-image:
                linear-gradient(var(--grid-color) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        .mono { font-family: 'IBM Plex Mono', monospace; }
        .tech-mono { font-family: 'Share Tech Mono', monospace; }

        .corner-box { position: relative; }
        .corner-box .c-tl, .corner-box .c-tr,
        .corner-box .c-bl, .corner-box .c-br {
            position: absolute; width: 10px; height: 10px;
            border-color: var(--orange); border-style: solid; z-index: 2;
        }
        .corner-box .c-tl { top: -1px; left: -1px; border-width: 2px 0 0 2px; }
        .corner-box .c-tr { top: -1px; right: -1px; border-width: 2px 2px 0 0; }
        .corner-box .c-bl { bottom: -1px; left: -1px; border-width: 0 0 2px 2px; }
        .corner-box .c-br { bottom: -1px; right: -1px; border-width: 0 2px 2px 0; }

        .btn-orange {
            background: var(--orange); color: #fff;
            font-family: 'IBM Plex Mono', monospace; font-size: 11px;
            letter-spacing: 0.06em; padding: 10px 18px; border-radius: 2px;
            transition: background 0.2s, transform 0.15s; cursor: pointer;
            text-transform: uppercase; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; border: none;
        }
        .btn-orange:hover { background: var(--orange-light); transform: translateY(-1px); }
        .btn-ghost {
            border: 1px solid var(--border-light); color: var(--text-primary); background: transparent;
            font-family: 'IBM Plex Mono', monospace; font-size: 11px;
            letter-spacing: 0.06em; padding: 10px 18px; border-radius: 2px;
            transition: all 0.2s; cursor: pointer; text-transform: uppercase;
            display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
        }
        .btn-ghost:hover { border-color: var(--orange); color: var(--orange); }
        .btn-icon {
            width: 32px; height: 32px; display: grid; place-items: center; background: rgba(255,255,255,0.9);
            border: 1px solid rgba(0,0,0,0.1); border-radius: 2px; cursor: pointer; transition: all 0.2s;
        }
        .btn-icon:hover { border-color: var(--orange); color: var(--orange); }
        .btn-icon svg { width: 14px; height: 14px; pointer-events: none; }
        .btn-danger:hover { border-color: #ef4444; color: #ef4444; }

        .app-container { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar {
            width: 250px; background: var(--sidebar-bg); color: #888;
            display: flex; flex-direction: column; border-right: 1px solid #222;
            position: fixed; top: 0; left: 0; bottom: 0; z-index: 30;
        }
        .sidebar-header { padding: 1.5rem 1.25rem; border-bottom: 1px solid #222; }
        .sidebar-logo { display: flex; align-items: center; gap: 10px; }
        .sidebar-logo-icon {
            width: 28px; height: 28px; background: #000; border-radius: 2px;
            display: grid; place-items: center; border: 1px solid #333;
        }
        .sidebar-logo-icon span { font-family: 'Share Tech Mono', monospace; color: var(--orange); font-size: 11px; font-weight: 700; }
        .sidebar-logo-text { font-family: 'Share Tech Mono', monospace; font-size: 15px; color: #fff; letter-spacing: -0.02em; }
        .sidebar-logo-text span { color: var(--orange); }

        .sidebar-nav { flex: 1; padding: 1.5rem 0; overflow-y: auto; }
        .nav-section { margin-bottom: 2rem; }
        .nav-section-title {
            font-family: 'IBM Plex Mono', monospace; font-size: 9px; text-transform: uppercase;
            letter-spacing: 0.15em; color: #444; padding: 0 1.25rem; margin-bottom: 0.75rem;
        }
        .nav-link {
            display: flex; align-items: center; gap: 12px; padding: 0.6rem 1.25rem;
            font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #666;
            text-decoration: none; transition: all 0.2s; border-left: 2px solid transparent;
        }
        .nav-link:hover { color: #ccc; background: rgba(255,255,255,0.03); }
        .nav-link.active { color: var(--orange); border-left-color: var(--orange); background: rgba(255,98,0,0.05); }
        .nav-link svg { width: 16px; height: 16px; stroke-width: 1.5; opacity: 0.7; }
        .nav-link.active svg { opacity: 1; }

        .sidebar-footer { padding: 1rem 1.25rem; border-top: 1px solid #222; }
        .user-profile { display: flex; align-items: center; gap: 10px; cursor: pointer; transition: opacity 0.2s; }
        .user-profile:hover { opacity: 0.7; }
        .user-avatar {
            width: 32px; height: 32px; background: #111; border-radius: 2px;
            display: grid; place-items: center; font-family: 'Share Tech Mono', monospace;
            font-size: 11px; color: var(--orange); overflow: hidden; border: 1px solid #333;
        }
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .user-info { min-width: 0; }
        .user-name { font-family: 'IBM Plex Mono', monospace; font-size: 11px; font-weight: 600; color: #ddd; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-email { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #555; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .main-content { flex: 1; margin-left: 250px; padding: 2.5rem 3rem; position: relative; }

        .sidebar-toggle {
            display: none; position: fixed; top: 1rem; left: 1rem; z-index: 40;
            width: 36px; height: 36px; background: var(--sidebar-bg); color: #fff;
            border: 1px solid #333; border-radius: 2px; cursor: pointer;
        }

        /* Page Components */
        .page-header { margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-header h1 { font-family: 'Share Tech Mono', monospace; font-size: 2rem; margin-bottom: 0.25rem; letter-spacing: -0.02em; }
        .page-header-sub { font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
        .page-header-sub::before { content: ''; display: block; width: 8px; height: 8px; background: var(--orange); border-radius: 50%; }

        .glass-card {
            background: var(--card-bg); backdrop-filter: blur(8px); border: 1px solid var(--border-light);
            border-radius: 2px; overflow: hidden;
        }
        .glass-card-header { 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); background: rgba(255,255,255,0.5);
        }
        .glass-card-title { font-family: 'Share Tech Mono', monospace; font-size: 13px; display: flex; align-items: center; gap: 8px; }
        .glass-card-body { padding: 1.25rem; }

        /* Forms */
        .form-group { margin-bottom: 1rem; }
        .form-label {
            display: block; font-family: 'IBM Plex Mono', monospace; font-size: 9px;
            text-transform: uppercase; letter-spacing: 0.1em; color: #888; margin-bottom: 6px;
        }
        .form-input, .form-select {
            width: 100%; padding: 8px 10px; background: #fff; border: 1px solid #ddd; border-radius: 2px;
            font-family: 'IBM Plex Mono', monospace; font-size: 12px; transition: border-color 0.2s; appearance: none;
        }
        .form-input:focus, .form-select:focus { outline: none; border-color: var(--orange); }
        .form-select { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 10px center; padding-right: 30px; }
        .form-textarea { resize: vertical; min-height: 80px; }
        
        /* Wardrobe Grid */
        .wardrobe-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.25rem; }
        .clothing-card {
            background: #fff; border-radius: 2px; overflow: hidden; border: 1px solid #ddd;
            transition: all 0.2s; display: flex; flex-direction: column;
        }
        .clothing-card:hover { border-color: var(--orange); box-shadow: 0 4px 12px rgba(0,0,0,0.05); transform: translateY(-2px); }
        .clothing-card-image { width: 100%; aspect-ratio: 4/5; background: #f5f5f4; overflow: hidden; position: relative; display: grid; place-items: center; }
        .clothing-card-image img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(10%); transition: filter 0.2s; }
        .clothing-card:hover .clothing-card-image img { filter: grayscale(0%); }
        .clothing-card-image svg { width: 40px; height: 40px; stroke: #ddd; }
        
        .clothing-card-badges { position: absolute; top: 8px; left: 8px; display: flex; flex-direction: column; gap: 4px; z-index: 2; }
        .badge { font-family: 'IBM Plex Mono', monospace; font-size: 8px; text-transform: uppercase; letter-spacing: 0.05em; padding: 2px 6px; border-radius: 2px; background: rgba(0,0,0,0.7); color: #fff; backdrop-filter: blur(4px); }
        .badge-favorite { background: rgba(255,98,0,0.9); }
        .badge-new { background: rgba(16,185,129,0.9); }
        .badge-recent { background: rgba(0,0,0,0.6); }

        .clothing-card-actions { position: absolute; top: 8px; right: 8px; display: flex; flex-direction: column; gap: 4px; opacity: 0; transition: opacity 0.2s; z-index: 2; }
        .clothing-card:hover .clothing-card-actions { opacity: 1; }

        .clothing-card-body { padding: 0.75rem 1rem; border-bottom: 1px solid #eee; flex: 1; }
        .clothing-card-name { font-family: 'Share Tech Mono', monospace; font-size: 13px; font-weight: 600; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.02em; }
        .clothing-card-meta { display: flex; gap: 1rem; }
        .clothing-card-meta span { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #888; display: flex; align-items: center; gap: 4px; }
        .clothing-card-meta svg { width: 12px; height: 12px; stroke: #aaa; }

        .clothing-card-footer { padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; background: #fafafa; }
        .status-indicator { display: flex; align-items: center; gap: 6px; font-family: 'IBM Plex Mono', monospace; font-size: 9px; text-transform: uppercase; letter-spacing: 0.04em; color: #666; }
        .status-dot { width: 6px; height: 6px; border-radius: 50%; background: #10b981; }
        .status-dot.today { background: #ef4444; }
        .status-dot.recent { background: #f59e0b; }
        
        .btn-sm { padding: 4px 8px; font-size: 9px; border-width: 1px; }

        /* Upload Zone */
        .upload-zone { border: 1px dashed #ccc; background: #fcfcfc; border-radius: 2px; padding: 2rem; text-align: center; cursor: pointer; transition: all 0.3s; display: block; }
        .upload-zone:hover { border-color: var(--orange); background: #fff; }
        .upload-zone svg { margin-bottom: 0.5rem; stroke: #bbb; }

        /* Modal */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px);
            z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 1rem;
            opacity: 0; visibility: hidden; transition: opacity 0.3s, visibility 0.3s;
        }
        .modal-backdrop.active { opacity: 1; visibility: visible; }
        .modal {
            background: var(--bg); border: 1px solid var(--border-light); border-radius: 2px;
            width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;
            transform: scale(0.95); transition: transform 0.3s; border-top: 3px solid var(--orange);
        }
        .modal-backdrop.active .modal { transform: scale(1); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); }
        .modal-title { font-family: 'Share Tech Mono', monospace; font-size: 14px; text-transform: uppercase; letter-spacing: 0.04em; }
        .modal-close { width: 28px; height: 28px; display: grid; place-items: center; border: 1px solid #ddd; border-radius: 2px; cursor: pointer; background: #fff; transition: all 0.2s; }
        .modal-close:hover { border-color: #111; }
        .modal-body { padding: 1.5rem 1.25rem; }
        .modal-footer { padding: 1rem 1.25rem; border-top: 1px solid var(--border-light); display: flex; justify-content: flex-end; gap: 0.75rem; }

        .empty-state { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #999; text-align: center; padding: 4rem 2rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .empty-state svg { margin-bottom: 1rem; stroke: #ccc; }

        /* Spinner */
        .spinner { display: inline-block; width: 12px; height: 12px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Checkbox */
        .form-checkbox { display: flex; align-items: center; gap: 8px; font-family: 'IBM Plex Mono', monospace; font-size: 11px; cursor: pointer; }
        .form-checkbox input { accent-color: var(--orange); width: 14px; height: 14px; }

        /* Mobile */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .wardrobe-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
        }
    </style>
</head>
<body class="grid-bg">
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon"><span>SW</span></div>
                    <span class="sidebar-logo-text">SMART<span>WARDROBE</span></span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="dashboard.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                        Dashboard
                    </a>
                    <a href="wardrobe.php" class="nav-link active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                        Wardrobe
                    </a>
                    <a href="outfits.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M12 2v20M2 12h20"/></svg>
                        Outfits
                    </a>
                    <a href="planner.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Planner
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Insights</div>
                    <a href="history.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        History
                    </a>
                    <a href="analytics.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        Analytics
                    </a>
                </div>
            </nav>
            
                            <div class="sidebar-footer">
                <div class="user-profile" onclick="window.location.href='profile.php'">
                    <div class="user-avatar">
                        <?php if ($user['profile_pic_url'] && $user['profile_pic_url'] !== 'assets/uploads/profiles/default-avatar.svg'): ?>
                            <img src="../<?php echo $user['profile_pic_url']; ?>" alt="<?php echo $user['username']; ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['first_name'] ?: $user['username'], 0, 2)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($user['first_name'] ?: $user['username']); ?></div>
                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                </div>
                
                <button onclick="handleLogout()" style="
                    width: 100%;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    padding: 0.5rem 0;
                    margin-top: 0.75rem; 
                    padding-top: 0.75rem; 
                    border-top: 1px solid #222;
                    background: transparent;
                    border: none;
                    color: #666;
                    cursor: pointer;
                    font-family: 'IBM Plex Mono', monospace;
                    font-size: 11px;
                    transition: color 0.2s;
                " onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#666'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Log Out
                </button>
                
                <script>
                    async function handleLogout() {
                        try {
                            const result = await SmartWardrobe.API.post('auth.php?action=logout');
                            if (result.success && result.data && result.data.redirect) {
                                window.location.href = result.data.redirect;
                            } else {
                                window.location.href = '../index.php';
                            }
                        } catch (error) {
                            // If API fails, fallback to direct navigation
                            window.location.href = '../index.php?action=logout';
                        }
                    }
                </script>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <button class="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('active')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1>My Wardrobe</h1>
                    <div class="page-header-sub"><?php echo count($items); ?> items archived</div>
                </div>
                <button class="btn-orange" onclick="openAddItemModal()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Add Item
                </button>
            </div>

            <!-- Filters -->
            <div class="glass-card corner-box" style="margin-bottom: 1.5rem;">
                <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                <div class="glass-card-body" style="display: flex; gap: 1rem; flex-wrap: wrap; padding: 1rem;">
                    <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                        <input type="text" id="search-input" class="form-input" placeholder="Search archive..." data-search="#wardrobe-grid">
                    </div>
                    <div class="form-group" style="min-width: 150px; margin-bottom: 0;">
                        <select id="filter-category" class="form-input form-select" onchange="filterItems()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="min-width: 120px; margin-bottom: 0;">
                        <select id="filter-season" class="form-input form-select" onchange="filterItems()">
                            <option value="">All Seasons</option>
                            <option value="spring">Spring</option>
                            <option value="summer">Summer</option>
                            <option value="fall">Fall</option>
                            <option value="winter">Winter</option>
                            <option value="all">All Season</option>
                        </select>
                    </div>
                    <div class="form-group" style="min-width: 120px; margin-bottom: 0;">
                        <select id="filter-sort" class="form-input form-select" onchange="filterItems()">
                            <option value="newest">Newest First</option>
                            <option value="name">Name A-Z</option>
                            <option value="wear_count">Most Worn</option>
                            <option value="least_worn">Least Worn</option>
                            <option value="recently_worn">Recently Worn</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Wardrobe Grid -->
            <div class="wardrobe-grid" id="wardrobe-grid">
                <?php if (empty($items)): ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                        <h3 style="font-family: 'Share Tech Mono', monospace; font-size: 1.2rem; color: #333; margin-bottom: 0.5rem;">Archive Empty</h3>
                        <p>Start building your digital wardrobe by adding your first item</p>
                        <button class="btn-orange" style="margin-top: 1.5rem;" onclick="openAddItemModal()">Add First Item</button>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $index => $item): ?>
                        <div class="clothing-card" data-item-id="<?php echo $item['item_id']; ?>">
                            <div class="clothing-card-image">
                                <?php if ($item['image_url']): ?>
                                    <img src="../<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" loading="lazy">
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                <?php endif; ?>
                                
                                <div class="clothing-card-badges">
                                    <?php if ($item['favorite_status']): ?>
                                        <span class="badge badge-favorite">Favorite</span>
                                    <?php endif; ?>
                                    <?php if ($item['wear_count'] == 0): ?>
                                        <span class="badge badge-new">New</span>
                                    <?php endif; ?>
                                    <?php if ($item['days_since_worn'] === 0): ?>
                                        <span class="badge badge-recent">Worn Today</span>
                                    <?php elseif ($item['days_since_worn'] !== null && $item['days_since_worn'] <= 3): ?>
                                        <span class="badge badge-recent">Recent</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="clothing-card-actions">
                                    <button class="btn-icon" onclick="toggleFavorite(<?php echo $item['item_id']; ?>)" title="Toggle Favorite" style="color: <?php echo $item['favorite_status'] ? 'var(--orange)' : '#111'; ?>">
                                        <svg viewBox="0 0 24 24" fill="<?php echo $item['favorite_status'] ? 'var(--orange)' : 'none'; ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                    </button>
                                    <button class="btn-icon" onclick="openEditItemModal(<?php echo $item['item_id']; ?>)" title="Edit">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button class="btn-icon btn-danger" onclick="deleteItem(<?php echo $item['item_id']; ?>)" title="Delete">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="clothing-card-body">
                                <div class="clothing-card-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                <div class="clothing-card-meta">
                                    <span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                                        <?php echo htmlspecialchars($item['category_name']); ?>
                                    </span>
                                    <span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                                        <?php echo $item['wear_count']; ?>w
                                    </span>
                                </div>
                            </div>
                            
                            <div class="clothing-card-footer">
                                <span class="status-indicator">
                                    <span class="status-dot <?php 
                                        echo $item['days_since_worn'] === 0 ? 'today' : 
                                            ($item['days_since_worn'] !== null && $item['days_since_worn'] <= 7 ? 'recent' : ''); 
                                    ?>"></span>
                                    <?php if ($item['days_since_worn'] === 0): ?>
                                        Today
                                    <?php elseif ($item['days_since_worn'] !== null && $item['days_since_worn'] <= 7): ?>
                                        <?php echo $item['days_since_worn']; ?>d ago
                                    <?php elseif ($item['last_worn_date']): ?>
                                        <?php 
                                            $time = strtotime($item['last_worn_date']);
                                            $diff = floor((time() - $time) / 86400);
                                            echo $diff . 'd ago';
                                        ?>
                                    <?php else: ?>
                                        Never worn
                                    <?php endif; ?>
                                </span>
                                <button class="btn-ghost btn-sm" onclick="markAsWorn(<?php echo $item['item_id']; ?>)">Log Wear</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add/Edit Item Modal -->
    <div class="modal-backdrop" id="item-modal">
        <div class="modal corner-box">
            <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
            <div class="modal-header">
                <h3 class="modal-title" id="item-modal-title">Archive Item</h3>
                <button class="modal-close" type="button" onclick="closeItemModal()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body">
                <form id="item-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_item">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="item_id" id="item-id" value="">
                    
                    <!-- Image Upload -->
                    <div class="form-group">
                        <label class="form-label">Item Image</label>
                        <input type="file" name="image" accept="image/*" id="item-image-input" style="display:none;">
                        <label for="item-image-input" class="upload-zone">
                            <div class="upload-preview" id="image-preview">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                <p class="mono" style="font-size: 10px; color: #888; margin-top: 0.5rem;">CLICK TO UPLOAD</p>
                            </div>
                        </label>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Item Name *</label>
                            <input type="text" name="item_name" class="form-input" placeholder="e.g., Blue Denim Jacket" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Category *</label>
                            <select name="category_id" class="form-input form-select" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Primary Color *</label>
                            <input type="text" name="color_primary" class="form-input" placeholder="e.g., Navy Blue" required list="colors-list">
                            <datalist id="colors-list">
                                <option value="Black"><option value="White"><option value="Navy"><option value="Gray">
                                <option value="Beige"><option value="Red"><option value="Blue"><option value="Green">
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Color</label>
                            <input type="text" name="color_secondary" class="form-input" placeholder="Optional">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Material</label>
                            <input type="text" name="material" class="form-input" placeholder="e.g., Cotton">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-input" placeholder="e.g., Zara">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Season</label>
                            <select name="season" class="form-input form-select">
                                <option value="all">All Seasons</option>
                                <option value="spring">Spring</option>
                                <option value="summer">Summer</option>
                                <option value="fall">Fall</option>
                                <option value="winter">Winter</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Occasion</label>
                            <select name="occasion_type" class="form-input form-select">
                                <option value="all">All Occasions</option>
                                <option value="casual">Casual</option>
                                <option value="formal">Formal</option>
                                <option value="business">Business</option>
                                <option value="party">Party</option>
                                <option value="sport">Sport</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="item_description" class="form-input form-textarea" placeholder="Add notes..." rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-checkbox">
                            <input type="checkbox" name="favorite_status">
                            <span>Mark as Favorite</span>
                        </label>
                    </div>

                    <!-- Moved buttons inside the form -->
                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                        <button type="button" class="btn-ghost" onclick="closeItemModal()">Cancel</button>
                        <button type="button" id="save-item-btn" class="btn-orange">Save Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        const categories = <?php echo json_encode($categories); ?>;
        
        const itemForm = document.getElementById('item-form');
        const saveItemBtn = document.getElementById('save-item-btn');
        const imageInput = document.getElementById('item-image-input');
        const imagePreview = document.getElementById('image-preview');
        
        // 1. Image Preview Updater
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    imagePreview.innerHTML = `<img src="${event.target.result}" style="max-height: 200px; border-radius: 2px; width: 100%; object-fit: contain;">`;
                }
                reader.readAsDataURL(file);
            }
        });

        // 2. Open Add Modal
        function openAddItemModal() {
            document.getElementById('item-modal-title').textContent = 'Archive Item';
            itemForm.reset();
            imageInput.value = ''; 
            document.querySelector('[name="action"]').value = 'add_item';
            document.getElementById('item-id').value = '';
            imagePreview.innerHTML = `
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                <p class="mono" style="font-size: 10px; color: #888; margin-top: 0.5rem;">CLICK TO UPLOAD</p>
            `;
            document.getElementById('item-modal').classList.add('active');
        }
        
        // 3. Open Edit Modal
        async function openEditItemModal(itemId) {
            try {
                const response = await fetch('wardrobe.php?action=get_item&item_id=' + itemId);
                const result = await response.json();
                
                if (result.success) {
                    const item = result.data.item;
                    document.getElementById('item-modal-title').textContent = 'Update Item';
                    document.querySelector('[name="action"]').value = 'update_item';
                    document.getElementById('item-id').value = item.item_id;
                    document.querySelector('[name="item_name"]').value = item.item_name;
                    document.querySelector('[name="category_id"]').value = item.category_id;
                    document.querySelector('[name="color_primary"]').value = item.color_primary;
                    document.querySelector('[name="color_secondary"]').value = item.color_secondary || '';
                    document.querySelector('[name="material"]').value = item.material || '';
                    document.querySelector('[name="brand"]').value = item.brand || '';
                    document.querySelector('[name="season"]').value = item.season;
                    document.querySelector('[name="occasion_type"]').value = item.occasion_type;
                    document.querySelector('[name="item_description"]').value = item.item_description || '';
                    document.querySelector('[name="favorite_status"]').checked = item.favorite_status == 1;
                    
                    imageInput.value = '';
                    if (item.image_url) {
                        imagePreview.innerHTML = `<img src="../${item.image_url}" style="max-height: 200px; border-radius: 2px; width: 100%; object-fit: contain;">`;
                    } else {
                        imagePreview.innerHTML = `
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            <p class="mono" style="font-size: 10px; color: #888; margin-top: 0.5rem;">CLICK TO UPLOAD</p>
                        `;
                    }
                    document.getElementById('item-modal').classList.add('active');
                }
            } catch (error) {
                console.error('Edit modal error:', error);
            }
        }
        
        // 4. Close Modal
        function closeItemModal() {
            document.getElementById('item-modal').classList.remove('active');
        }
        
        // 5. SAVE ITEM - Bulletproof Fetch Logic
        saveItemBtn.addEventListener('click', async function() {
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner"></span> Saving...';

            const formData = new FormData(itemForm);
            const action = formData.get('action');
            
            // Explicitly attach file if selected
            if (imageInput.files.length > 0) {
                formData.set('image', imageInput.files[0]);
            }

            try {
                const response = await fetch('wardrobe.php?action=' + action, {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }

                const result = await response.json();

                if (result.success) {
                    if (typeof SmartWardrobe !== 'undefined' && SmartWardrobe.Toast) {
                        SmartWardrobe.Toast.success(result.message || 'Item archived!');
                    } else {
                        alert(result.message || 'Item archived!');
                    }
                    closeItemModal();
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    throw new Error(result.message || 'Failed to save item');
                }
            } catch (error) {
                console.error('Save Error:', error);
                if (typeof SmartWardrobe !== 'undefined' && SmartWrobe.Toast) {
                    SmartWardrobe.Toast.error('Error', error.message);
                } else {
                    alert('Error: ' + error.message);
                }
                this.disabled = false;
                this.innerHTML = originalText;
            }
        });
        
        // 6. Toggle Favorite
        async function toggleFavorite(itemId) {
            const result = await SmartWardrobe.WardrobeManager.toggleFavorite(itemId);
            if (result !== undefined) {
                const card = document.querySelector(`[data-item-id="${itemId}"]`);
                if (card) {
                    const badgeContainer = card.querySelector('.clothing-card-badges');
                    const btn = card.querySelector('.clothing-card-actions button:first-child');
                    const svg = btn.querySelector('svg');
                    if (result) {
                        if (!badgeContainer.querySelector('.badge-favorite')) {
                            const badge = document.createElement('span');
                            badge.className = 'badge badge-favorite';
                            badge.textContent = 'Favorite';
                            badgeContainer.prepend(badge);
                        }
                        svg.setAttribute('fill', 'var(--orange)');
                        btn.style.color = 'var(--orange)';
                    } else {
                        badgeContainer.querySelector('.badge-favorite')?.remove();
                        svg.setAttribute('fill', 'none');
                        btn.style.color = '#111';
                    }
                }
            }
        }
        
        // 7. Mark as Worn
        async function markAsWorn(itemId) {
            const result = await SmartWardrobe.WardrobeManager.markAsWorn(itemId);
            if (result) {
                setTimeout(() => window.location.reload(), 500);
            }
        }
        
        // 8. Delete Item
        async function deleteItem(itemId) {
            const confirmed = await SmartWardrobe.WardrobeManager.deleteItem(itemId);
            if (confirmed) {
                const card = document.querySelector(`[data-item-id="${itemId}"]`);
                if (card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    setTimeout(() => card.remove(), 300);
                }
            }
        }
        
        // 9. Filter Items
        async function filterItems() {
            const categoryId = document.getElementById('filter-category').value;
            const season = document.getElementById('filter-season').value;
            const sort = document.getElementById('filter-sort').value;
            const search = document.getElementById('search-input').value;
            
            const filters = {};
            if (categoryId) filters.category_id = categoryId;
            if (season) filters.season = season;
            if (sort) filters.sort = sort;
            if (search) filters.search = search;
            
            try {
                const items = await SmartWardrobe.WardrobeManager.loadItems(filters);
                SmartWardrobe.WardrobeManager.renderItems(document.getElementById('wardrobe-grid'), items);
            } catch (error) {
                console.error(error);
            }
        }
        
        // Search debounce
        const searchInput = document.getElementById('search-input');
        let searchTimeout;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterItems, 300);
        });

        // Close modal on backdrop click
        document.getElementById('item-modal').addEventListener('click', function(e) {
            if (e.target === this) closeItemModal();
        });
    </script>
</body>
</html>