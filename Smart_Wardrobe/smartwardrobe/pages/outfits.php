<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $outfitManager = new Outfit();
 $wardrobe = new Wardrobe();

 $outfits = $outfitManager->getOutfits();
 $items = $wardrobe->getItems();
 $categories = $wardrobe->getCategories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>Outfits - SmartWardrobe AI</title>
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
        .btn-sm { padding: 6px 10px; font-size: 9px; border-width: 1px; }

        .tag {
            font-family: 'IBM Plex Mono', monospace; font-size: 9px;
            letter-spacing: 0.1em; text-transform: uppercase;
            background: #111; color: #fff; padding: 3px 6px; border-radius: 2px;
            display: inline-block;
        }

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
            border: 1px solid #333; border-radius: 2px; cursor: pointer; font-size: 16px;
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

        /* AI Panel */
        .ai-panel { border-top: 3px solid var(--orange); margin-bottom: 2rem; }
        .ai-panel-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); background: rgba(255,255,255,0.5); flex-wrap: wrap; gap: 1rem; }
        .ai-panel-title { display: flex; align-items: center; gap: 10px; }
        .ai-panel-title h3 { font-family: 'Share Tech Mono', monospace; font-size: 13px; text-transform: uppercase; letter-spacing: 0.04em; }
        .ai-panel-title p { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #666; }
        .ai-panel-body { padding: 1.25rem; position: relative; min-height: 180px; background: #fcfcfc; }
        
        @keyframes scanline { 0% { top: 0; opacity: 0.3; } 100% { top: 100%; opacity: 0; } }
        .scanline {
            position: absolute; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--orange), transparent);
            animation: scanline 4s linear infinite; pointer-events: none; opacity: 0.4;
        }

        /* Outfit Grid */
        .outfit-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem; }
        .outfit-card {
            background: #fff; border-radius: 2px; overflow: hidden; border: 1px solid #ddd;
            transition: all 0.2s; display: flex; flex-direction: column;
        }
        .outfit-card:hover { border-color: var(--orange); box-shadow: 0 4px 12px rgba(0,0,0,0.05); transform: translateY(-2px); }
        
        .outfit-card-header { padding: 1rem 1.25rem; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: flex-start; }
        .outfit-card-title { font-family: 'Share Tech Mono', monospace; font-size: 14px; text-transform: uppercase; letter-spacing: 0.02em; display: flex; align-items: center; gap: 8px; }
        .ai-badge { font-family: 'IBM Plex Mono', monospace; font-size: 8px; background: var(--orange); color: #fff; padding: 2px 5px; border-radius: 2px; text-transform: uppercase; letter-spacing: 0.05em; }
        .outfit-card-meta { display: flex; gap: 1rem; margin-top: 6px; }
        .outfit-card-meta span { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #888; display: flex; align-items: center; gap: 4px; }
        .outfit-card-meta svg { width: 12px; height: 12px; stroke: #aaa; }

        .outfit-card-items { display: flex; padding: 1rem 1.25rem; gap: 0.5rem; background: #fafafa; border-bottom: 1px solid #eee; }
        .outfit-item-thumb { width: 60px; height: 60px; flex-shrink: 0; background: #f0f0ef; border-radius: 2px; overflow: hidden; border: 1px solid #ddd; display: grid; place-items: center; }
        .outfit-item-thumb img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(20%); }
        .outfit-item-thumb svg { width: 20px; height: 20px; stroke: #ccc; }

        .ai-explanation-box { margin: 1rem 1.25rem; background: #111; color: #ccc; padding: 0.75rem; border-radius: 2px; font-family: 'IBM Plex Mono', monospace; font-size: 11px; line-height: 1.7; }
        .ai-explanation-title { font-family: 'Share Tech Mono', monospace; font-size: 11px; color: var(--orange); margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em; }

        .outfit-card-footer { padding: 0.75rem 1.25rem; display: flex; justify-content: space-between; align-items: center; margin-top: auto; }
        .status-indicator { display: flex; align-items: center; gap: 6px; font-family: 'IBM Plex Mono', monospace; font-size: 9px; text-transform: uppercase; letter-spacing: 0.04em; color: #666; }
        .status-dot { width: 6px; height: 6px; border-radius: 50%; background: #10b981; }
        .status-dot.today { background: #ef4444; }
        .status-dot.recent { background: #f59e0b; }
        .confidence-score { font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .confidence-high { color: #10b981; } .confidence-medium { color: #f59e0b; } .confidence-low { color: #ef4444; }

        /* Modal */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px);
            z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 1rem;
            opacity: 0; visibility: hidden; transition: opacity 0.3s, visibility 0.3s;
        }
        .modal-backdrop.active { opacity: 1; visibility: visible; }
        .modal {
            background: var(--bg); border: 1px solid var(--border-light); border-radius: 2px;
            width: 100%; max-width: 700px; max-height: 90vh; overflow-y: auto;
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

        .spinner { display: inline-block; width: 12px; height: 12px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Item selector */
        .item-select-card { cursor: pointer; border: 2px solid transparent; border-radius: 2px; overflow: hidden; transition: all 0.2s; background: #fff; }
        .item-select-card:hover { border-color: #ddd; }
        .item-select-card.selected { border-color: var(--orange); box-shadow: 0 0 0 1px var(--orange); }
        .item-select-thumb { aspect-ratio: 1; background: #f5f5f4; display: grid; place-items: center; }
        .item-select-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .item-select-thumb svg { width: 20px; height: 20px; stroke: #ddd; }
        .item-select-name { padding: 0.25rem; font-family: 'IBM Plex Mono', monospace; font-size: 8px; text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; color: #666; }

        /* Toast Notifications (Added CSS) */
        .toast-container {
            position: fixed; top: 1.5rem; right: 1.5rem;
            z-index: 2000;
            display: flex; flex-direction: column; gap: 0.5rem;
        }
        .toast {
            background: #111; color: #fff;
            padding: 12px 16px;
            border-radius: 4px;
            font-family: 'IBM Plex Mono', monospace;
            font-size: 12px;
            border-left: 3px solid var(--orange);
            animation: toastIn 0.3s ease;
            max-width: 360px;
            display: flex; align-items: center; gap: 10px;
        }
        .toast.success { border-left-color: #10b981; }
        .toast.error { border-left-color: #ef4444; }
        .toast.warning { border-left-color: #f59e0b; }
        .toast-icon { font-size: 14px; }
        .toast-content { flex: 1; }
        .toast-title { font-weight: 600; margin-bottom: 2px; }
        .toast-message { font-size: 11px; opacity: 0.8; }
        .toast-close { margin-left: auto; cursor: pointer; opacity: 0.6; font-size: 14px; }
        .toast-close:hover { opacity: 1; }
        @keyframes toastIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .ai-panel-header { flex-direction: column; align-items: flex-start; }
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
                    <a href="wardrobe.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                        Wardrobe
                    </a>
                    <a href="outfits.php" class="nav-link active">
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
                    <h1>My Outfits</h1>
                    <div class="page-header-sub"><?php echo count($outfits); ?> combinations logged</div>
                </div>
                <div style="display: flex; gap: 0.75rem;">
                    <button class="btn-ghost" onclick="generateAIOutfit()">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        AI Generate
                    </button>
                    <button class="btn-orange" onclick="openCreateOutfitModal()">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Create Outfit
                    </button>
                </div>
            </div>

            <!-- AI Generator Panel -->
            <div class="glass-card ai-panel corner-box">
                <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                <div class="ai-panel-header">
                    <div class="ai-panel-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--orange)" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        <div>
                            <h3>Neural Outfit Engine</h3>
                            <p style="font-family:'IBM Plex Mono',monospace; font-size:11px; color:#666;">Intelligent recommendations based on archive</p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 0.75rem; align-items: center;">
                        <select id="ai-occasion" class="form-input form-select" style="width: auto; padding: 6px 30px 6px 10px;">
                            <option value="casual">Casual</option>
                            <option value="formal">Formal</option>
                            <option value="business">Business</option>
                            <option value="party">Party</option>
                            <option value="sport">Sport</option>
                        </select>
                        <button class="btn-orange" id="generate-btn" onclick="generateAIOutfit()">Initiate</button>
                    </div>
                </div>
                <div class="ai-panel-body" id="ai-result">
                    <div class="scanline"></div>
                    <div class="empty-state" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1" style="margin-bottom: 1rem;"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                        Awaiting input parameters...<br>
                        <span style="font-size: 9px; color: #bbb; margin-top: 4px;">SELECT OCCASION AND INITIATE GENERATION</span>
                    </div>
                </div>
            </div>

            <!-- Outfits Grid -->
            <div class="outfit-grid" id="outfits-grid">
                <?php if (empty($outfits)): ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M12 2v20M2 12h20"/></svg>
                        <h3 style="font-family: 'Share Tech Mono', monospace; font-size: 1.2rem; color: #333; margin-bottom: 0.5rem;">No outfits generated</h3>
                        <p>Create your first outfit manually or let AI generate one for you</p>
                        <div style="display: flex; gap: 0.75rem; justify-content: center; margin-top: 1.5rem;">
                            <button class="btn-orange" onclick="openCreateOutfitModal()">Create Outfit</button>
                            <button class="btn-ghost" onclick="generateAIOutfit()">AI Generate</button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($outfits as $index => $outfit): ?>
                        <div class="outfit-card" data-outfit-id="<?php echo $outfit['outfit_id']; ?>">
                            <div class="outfit-card-header">
                                <div>
                                    <div class="outfit-card-title">
                                        <?php echo htmlspecialchars($outfit['outfit_name']); ?>
                                        <?php if ($outfit['ai_generated']): ?>
                                            <span class="ai-badge">AI Gen</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="outfit-card-meta">
                                        <span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            <?php echo date('M j, Y', strtotime($outfit['created_at'])); ?>
                                        </span>
                                        <span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="22" y1="12" x2="18" y2="12"/><line x1="6" y1="12" x2="2" y2="12"/><line x1="12" y1="6" x2="12" y2="2"/><line x1="12" y1="22" x2="12" y2="18"/></svg>
                                            <?php echo ucfirst($outfit['occasion']); ?>
                                        </span>
                                        <span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                                            <?php echo $outfit['wear_count']; ?>w
                                        </span>
                                    </div>
                                </div>
                                <button class="btn-icon" onclick="toggleFavorite(<?php echo $outfit['outfit_id']; ?>)" style="color: <?php echo $outfit['favorite_status'] ? 'var(--orange)' : '#111'; ?>; border: none; background: transparent;">
                                    <svg viewBox="0 0 24 24" fill="<?php echo $outfit['favorite_status'] ? 'var(--orange)' : 'none'; ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                </button>
                            </div>
                            
                            <div class="outfit-card-items">
                                <?php foreach ($outfit['items'] as $item): ?>
                                    <div class="outfit-item-thumb" title="<?php echo htmlspecialchars($item['item_name']); ?>">
                                        <?php if ($item['image_url']): ?>
                                            <img src="../<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                        <?php else: ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if ($outfit['ai_generated'] && $outfit['ai_explanation']): ?>
                                <div class="ai-explanation-box">
                                    <div class="ai-explanation-title">System Analysis</div>
                                    <?php echo htmlspecialchars($outfit['ai_explanation']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php 
                            $daysSince = $outfit['days_since_worn'];
                            $dotClass = '';
                            $statusText = '';
                            
                            if ($daysSince === 0) {
                                $dotClass = 'today';
                                $statusText = 'Worn today';
                            } elseif ($daysSince !== null && $daysSince <= 3) {
                                $dotClass = 'recent';
                                $statusText = "Worn $daysSince days ago";
                            } else {
                                $statusText = $daysSince ? "Last worn $daysSince days ago" : 'Never worn';
                            }
                            ?>
                            
                            <div class="outfit-card-footer">
                                <div>
                                    <?php if ($outfit['ai_confidence_score']): ?>
                                        <span class="confidence-score <?php 
                                            echo $outfit['ai_confidence_score'] >= 80 ? 'high' : 
                                                ($outfit['ai_confidence_score'] >= 60 ? 'medium' : 'low'); 
                                        ?>">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                            <?php echo $outfit['ai_confidence_score']; ?>% CONF
                                        </span>
                                    <?php else: ?>
                                        <span class="status-indicator">
                                            <span class="status-dot <?php echo $dotClass; ?>"></span>
                                            <?php echo $statusText; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn-ghost btn-sm" onclick="markOutfitWorn(<?php echo $outfit['outfit_id']; ?>)">Log Wear</button>
                                    <button class="btn-icon btn-sm btn-danger" onclick="deleteOutfit(<?php echo $outfit['outfit_id']; ?>)" style="width: 26px; height: 26px; border-width: 1px;">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Create Outfit Modal -->
    <div class="modal-backdrop" id="outfit-modal">
        <div class="modal corner-box">
            <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
            <div class="modal-header">
                <h3 class="modal-title">Assemble Outfit</h3>
                <button class="modal-close" onclick="closeOutfitModal()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body">
                <form id="outfit-form">
                    <input type="hidden" name="action" value="create_outfit">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="item_ids" id="selected-items" value="[]">
                    
                    <div class="form-group">
                        <label class="form-label">Outfit Name *</label>
                        <input type="text" name="outfit_name" class="form-input" placeholder="e.g., Weekend Casual" required>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Occasion</label>
                            <select name="occasion" class="form-input form-select">
                                <option value="casual">Casual</option>
                                <option value="formal">Formal</option>
                                <option value="business">Business</option>
                                <option value="party">Party</option>
                                <option value="sport">Sport</option>
                                <option value="date">Date Night</option>
                                <option value="travel">Travel</option>
                            </select>
                        </div>
                        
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
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="outfit_description" class="form-input form-textarea" placeholder="Add notes about this outfit..." rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Select Items (minimum 2) *</label>
                        <div id="item-selector" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(70px, 1fr)); gap: 0.5rem; max-height: 300px; overflow-y: auto; padding: 0.75rem; background: #fcfcfc; border: 1px solid #ddd; border-radius: 2px;">
                            <?php foreach ($items as $item): ?>
                                <div class="item-select-card" data-item-id="<?php echo $item['item_id']; ?>" onclick="toggleItemSelection(<?php echo $item['item_id']; ?>)">
                                    <div class="item-select-thumb">
                                        <?php if ($item['image_url']): ?>
                                            <img src="../<?php echo $item['image_url']; ?>" alt="...">
                                        <?php else: ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-select-name">
                                        <?php echo htmlspecialchars($item['item_name']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="selection-status" class="mono" style="font-size: 10px; color: #888; margin-top: 0.5rem;">0 items selected</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-ghost" onclick="closeOutfitModal()">Cancel</button>
                <button class="btn-orange" id="save-outfit-btn" onclick="submitOutfitForm()">Assemble</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        let selectedItems = [];
        
        async function generateAIOutfit() {
            const btn = document.getElementById('generate-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Processing...';
            
            const occasion = document.getElementById('ai-occasion').value;
            
            try {
                const result = await SmartWardrobe.OutfitManager.generateAI({
                    occasion: occasion,
                    season: 'all'
                });
                
                if (result) {
                    renderAIResult(result);
                    setTimeout(() => window.location.reload(), 2000);
                }
            } catch (error) {
                console.error(error);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
        
        function renderAIResult(data) {
            const container = document.getElementById('ai-result');
            const outfit = data.outfit;
            
            container.innerHTML = `
                <div class="scanline"></div>
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <h4 style="font-family: 'Share Tech Mono', monospace; font-size: 1.2rem; text-transform: uppercase; margin-bottom: 0.5rem;">${outfit.outfit_name}</h4>
                    <div class="confidence-score ${data.confidence_score >= 80 ? 'high' : data.confidence_score >= 60 ? 'medium' : 'low'}" style="justify-content: center;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        ${data.confidence_score}% confidence
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: center; margin-bottom: 1.5rem;">
                    ${outfit.items.map(item => `
                        <div class="outfit-item-thumb">
                            ${item.image_url ? 
                                `<img src="../${item.image_url}" alt="${item.item_name}">` :
                                `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>`
                            }
                        </div>
                    `).join('')}
                </div>
                <div class="ai-explanation-box">
                    <div class="ai-explanation-title">System Analysis</div>
                    ${data.explanation}
                </div>
                <div style="display: flex; gap: 0.75rem; justify-content: center; margin-top: 1.5rem;">
                    <button class="btn-orange" onclick="markOutfitWorn(${outfit.outfit_id})">Log Wear</button>
                </div>
            `;
        }
        
        function openCreateOutfitModal() {
            selectedItems = [];
            updateSelectionUI();
            document.querySelectorAll('.item-select-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.getElementById('outfit-modal').classList.add('active');
        }
        
        function closeOutfitModal() {
            document.getElementById('outfit-modal').classList.remove('active');
        }
        
        function toggleItemSelection(itemId) {
            const index = selectedItems.indexOf(itemId);
            if (index > -1) {
                selectedItems.splice(index, 1);
            } else {
                selectedItems.push(itemId);
            }
            
            const card = document.querySelector(`.item-select-card[data-item-id="${itemId}"]`);
            if (card) {
                card.classList.toggle('selected', selectedItems.includes(itemId));
            }
            
            updateSelectionUI();
        }
        
        function updateSelectionUI() {
            document.getElementById('selected-items').value = JSON.stringify(selectedItems);
            document.getElementById('selection-status').textContent = `${selectedItems.length} items selected`;
        }
        
        async function submitOutfitForm() {
            if (selectedItems.length < 2) {
                SmartWardrobe.Toast.warning('Selection', 'Select at least 2 items');
                return;
            }
            
            const form = document.getElementById('outfit-form');
            const formData = new FormData(form);
            
            const btn = document.getElementById('save-outfit-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Saving...';
            
            try {
                const result = await SmartWardrobe.API.post('outfits.php?action=create_outfit', Object.fromEntries(formData));
                
                if (result.success) {
                    SmartWardrobe.Toast.success('Success', result.message || 'Outfit assembled!');
                    closeOutfitModal();
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    throw new Error(result.message || 'Failed to save outfit');
                }
            } catch (error) {
                SmartWardrobe.Toast.error('Error', error.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
        
        async function toggleFavorite(outfitId) {
            const result = await SmartWardrobe.OutfitManager.toggleFavorite(outfitId);
            if (result !== undefined) {
                const card = document.querySelector(`[data-outfit-id="${outfitId}"]`);
                if (card) {
                    const btn = card.querySelector('.outfit-card-header .btn-icon');
                    const svg = btn.querySelector('svg');
                    if (result) {
                        svg.setAttribute('fill', 'var(--orange)');
                        btn.style.color = 'var(--orange)';
                    } else {
                        svg.setAttribute('fill', 'none');
                        btn.style.color = '#111';
                    }
                }
            }
        }
        
        async function markOutfitWorn(outfitId) {
            try {
                const result = await SmartWardrobe.OutfitManager.markAsWorn(outfitId);
                if (result) {
                    // Added delay so the Toast notification stays visible before page reload
                    setTimeout(() => window.location.reload(), 2000);
                }
            } catch (error) {
                SmartWardrobe.Toast.error('Error', 'Could not log wear');
            }
        }
        
        async function deleteOutfit(outfitId) {
            SmartWardrobe.Modal.confirm({
                title: 'Delete Outfit',
                message: 'Are you sure you want to delete this outfit?',
                confirmText: 'Delete',
                onConfirm: async () => {
                    try {
                        const result = await SmartWardrobe.API.post('outfits.php?action=delete_outfit', { outfit_id: outfitId });
                        if (result.success) {
                            SmartWardrobe.Toast.success('Deleted', 'Outfit removed');
                            const card = document.querySelector(`[data-outfit-id="${outfitId}"]`);
                            if (card) {
                                card.style.opacity = '0';
                                card.style.transform = 'scale(0.9)';
                                setTimeout(() => card.remove(), 300);
                            }
                        }
                    } catch (error) {
                        SmartWardrobe.Toast.error('Error', 'Failed to delete outfit');
                    }
                }
            });
        }

        document.getElementById('outfit-modal').addEventListener('click', function(e) {
            if (e.target === this) closeOutfitModal();
        });
    </script>
</body>
</html>