<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $wardrobe = new Wardrobe();
 $outfit = new Outfit();
 $history = new History();
 $ai = new AIRecommendation();

 $stats = $wardrobe->getStats();
 $recentlyWorn = $wardrobe->getRecentlyWorn(7);
 $underused = $wardrobe->getUnderusedItems(30);
 $suggestions = $ai->getSmartSuggestions();
 $recentActivity = $history->getDashboardFeed(5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>Dashboard - SmartWardrobe AI</title>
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

        /* Typography */
        .mono { font-family: 'IBM Plex Mono', monospace; }
        .tech-mono { font-family: 'Share Tech Mono', monospace; }

        /* Corner Box Utility */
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

        /* Buttons */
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

        .tag {
            font-family: 'IBM Plex Mono', monospace; font-size: 9px;
            letter-spacing: 0.1em; text-transform: uppercase;
            background: #111; color: #fff; padding: 3px 6px; border-radius: 2px;
            display: inline-block;
        }

        /* Layout */
        .app-container { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar {
            width: 250px; background: var(--sidebar-bg); color: #888;
            display: flex; flex-direction: column; border-right: 1px solid #222;
            position: fixed; top: 0; left: 0; bottom: 0; z-index: 30;
        }
        .sidebar-header { padding: 1.5rem 1.25rem; border-bottom: 1px solid #222; display: flex; align-items: center; justify-content: space-between; }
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
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(0.2); }
        .user-info { min-width: 0; }
        .user-name { font-family: 'IBM Plex Mono', monospace; font-size: 11px; font-weight: 600; color: #ddd; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-email { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #555; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* Main Content */
        .main-content { flex: 1; margin-left: 250px; padding: 2.5rem 3rem; position: relative; }

        .sidebar-toggle {
            display: none; position: fixed; top: 1rem; left: 1rem; z-index: 40;
            width: 36px; height: 36px; background: var(--sidebar-bg); color: #fff;
            border: 1px solid #333; border-radius: 2px; cursor: pointer; font-size: 16px;
        }

        /* Dashboard Components */
        .page-header { margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-header h1 { font-family: 'Share Tech Mono', monospace; font-size: 2rem; margin-bottom: 0.25rem; letter-spacing: -0.02em; }
        .page-header-sub { font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
        .page-header-sub::before { content: ''; display: block; width: 8px; height: 8px; background: var(--orange); border-radius: 50%; }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem; margin-bottom: 2.5rem; }
        .stat-card {
            background: var(--card-bg); backdrop-filter: blur(8px); padding: 1.25rem;
            border: 1px solid var(--border-light); border-radius: 2px;
            border-top: 3px solid var(--orange); transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card-label { font-family: 'IBM Plex Mono', monospace; font-size: 9px; text-transform: uppercase; letter-spacing: 0.1em; color: #888; margin-bottom: 0.5rem; }
        .stat-card-value { font-family: 'Share Tech Mono', monospace; font-size: 2.5rem; line-height: 1; color: #111; }

        .dashboard-grid { display: grid; grid-template-columns: 5fr 3fr; gap: 1.5rem; align-items: start; }
        
        .glass-card {
            background: var(--card-bg); backdrop-filter: blur(8px); border: 1px solid var(--border-light);
            border-radius: 2px; margin-bottom: 1.5rem; overflow: hidden;
        }
        .glass-card-header { 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); background: rgba(255,255,255,0.5);
        }
        .glass-card-title { font-family: 'Share Tech Mono', monospace; font-size: 13px; display: flex; align-items: center; gap: 8px; }
        .glass-card-title::before { content: ''; width: 6px; height: 6px; background: #111; }
        .glass-card a { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: var(--orange); text-decoration: none; text-transform: uppercase; letter-spacing: 0.05em; }
        .glass-card-body { padding: 1.25rem; }

        /* AI Panel */
        .ai-panel { border-top: 3px solid var(--orange); }
        .ai-panel-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); background: rgba(255,255,255,0.5); }
        .ai-panel-title { display: flex; align-items: center; gap: 10px; }
        .ai-panel-title h3 { font-family: 'Share Tech Mono', monospace; font-size: 13px; text-transform: uppercase; letter-spacing: 0.04em; }
        .ai-panel-body { padding: 1.25rem; position: relative; min-height: 180px; background: #fcfcfc; }
        
        @keyframes scanline { 0% { top: 0; opacity: 0.3; } 100% { top: 100%; opacity: 0; } }
        .scanline {
            position: absolute; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--orange), transparent);
            animation: scanline 4s linear infinite; pointer-events: none; opacity: 0.4;
        }

        .wardrobe-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 1rem; }
        .clothing-card {
            background: #fff; border-radius: 2px; overflow: hidden; border: 1px solid #ddd;
            transition: all 0.2s; cursor: pointer;
        }
        .clothing-card:hover { border-color: var(--orange); box-shadow: 0 4px 12px rgba(0,0,0,0.05); transform: translateY(-2px); }
        .clothing-card-image { width: 100%; aspect-ratio: 1; background: #f5f5f4; overflow: hidden; position: relative; display: grid; place-items: center; }
        .clothing-card-image img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(10%); transition: filter 0.2s; }
        .clothing-card:hover .clothing-card-image img { filter: grayscale(0%); }
        .clothing-card-image svg { width: 32px; height: 32px; stroke: #ddd; }
        .clothing-card-body { padding: 0.5rem; border-top: 1px solid #eee; }
        .clothing-card-name { font-family: 'IBM Plex Mono', monospace; font-size: 10px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; letter-spacing: 0.02em; }
        .text-xs { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #999; margin-top: 2px; }

        /* Right column items */
        .activity-item {
            display: flex; align-items: flex-start; gap: 12px; padding: 0.75rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.04);
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon { width: 24px; height: 24px; background: #f5f5f5; border-radius: 2px; display: grid; place-items: center; flex-shrink: 0; }
        .activity-icon svg { width: 12px; height: 12px; stroke: #666; }
        .activity-text { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #333; line-height: 1.4; }
        .activity-time { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #999; margin-top: 2px; text-transform: uppercase; }

        .suggestion-item {
            padding: 0.75rem; background: #fff; border: 1px solid rgba(0,0,0,0.06);
            border-left: 3px solid var(--orange); border-radius: 2px;
        }
        .suggestion-title { font-family: 'Share Tech Mono', monospace; font-size: 12px; margin-bottom: 4px; text-transform: uppercase; }
        .suggestion-msg { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #666; line-height: 1.5; }

        /* Spinner */
        .spinner { display: inline-block; width: 12px; height: 12px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* AI Result */
        .ai-outfit-preview { display: flex; gap: 0.5rem; margin-bottom: 1rem; overflow-x: auto; padding-bottom: 0.5rem; }
        .ai-outfit-item { width: 80px; height: 80px; flex-shrink: 0; background: #f5f5f4; border-radius: 2px; overflow: hidden; border: 1px solid #ddd; display: grid; place-items: center; }
        .ai-outfit-item img { width: 100%; height: 100%; object-fit: cover; }
        .confidence-high { color: #10b981; } .confidence-medium { color: #f59e0b; } .confidence-low { color: #ef4444; }
        .ai-explanation { background: #111; color: #ccc; padding: 1rem; border-radius: 2px; font-family: 'IBM Plex Mono', monospace; font-size: 11px; line-height: 1.7; }
        .ai-explanation-title { font-family: 'Share Tech Mono', monospace; font-size: 11px; color: var(--orange); margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em; }

        .empty-state { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #999; text-align: center; padding: 2rem; text-transform: uppercase; letter-spacing: 0.05em; }

        /* Mobile */
        @media (max-width: 1024px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 0.75rem; }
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
                    <a href="dashboard.php" class="nav-link active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                        Dashboard
                    </a>
                    <a href="wardrobe.php" class="nav-link">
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
                    <h1>Welcome back, <?php echo htmlspecialchars($user['first_name'] ?: $user['username']); ?></h1>
                    <div class="page-header-sub">System online — Archive synced</div>
                </div>
                <div style="display: flex; gap: 0.75rem;">
                    <a href="wardrobe.php" class="btn-ghost">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add Item
                    </a>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-label">Total Items</div>
                    <div class="stat-card-value"><?php echo $stats['total_items']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-label">Outfits Created</div>
                    <div class="stat-card-value"><?php echo $stats['total_outfits']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-label">Favorites</div>
                    <div class="stat-card-value"><?php echo $stats['favorite_items']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-label">Total Wears</div>
                    <div class="stat-card-value"><?php echo $stats['total_wears']; ?></div>
                </div>
            </div>

            <!-- Main Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Left Column -->
                <div>
                    <!-- AI Panel -->
                    <div class="glass-card ai-panel corner-box">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="ai-panel-header">
                            <div class="ai-panel-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--orange)" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                                <h3>Neural Outfit Engine</h3>
                            </div>
                            <button class="btn-orange" onclick="generateAIOutfit()">
                                Initiate Generation
                            </button>
                        </div>
                        <div class="ai-panel-body" id="ai-result">
                            <div class="scanline"></div>
                            <div class="empty-state" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1" style="margin-bottom: 1rem;"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                                Awaiting input parameters...<br>
                                <span style="font-size: 9px; color: #bbb; margin-top: 4px;">CLICK INITIATE TO GENERATE COMBINATIONS</span>
                            </div>
                        </div>
                    </div>

                    <!-- Recently Worn -->
                    <div class="glass-card corner-box">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">Recently Worn (7d)</h3>
                            <a href="wardrobe.php">View Archive →</a>
                        </div>
                        <div class="glass-card-body">
                            <div class="wardrobe-grid">
                                <?php if (empty($recentlyWorn)): ?>
                                    <div class="empty-state" style="grid-column: 1/-1;">
                                        No items logged in the past week
                                    </div>
                                <?php else: ?>
                                    <?php foreach (array_slice($recentlyWorn, 0, 6) as $item): ?>
                                        <div class="clothing-card">
                                            <div class="clothing-card-image">
                                                <?php if ($item['image_url']): ?>
                                                    <img src="../<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                                <?php else: ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                                <?php endif; ?>
                                            </div>
                                            <div class="clothing-card-body">
                                                <div class="clothing-card-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                                <div class="text-xs">
                                                    <?php 
                                                    $days = $item['days_since_worn'];
                                                    echo $days == 0 ? 'Today' : ($days == 1 ? 'Yesterday' : "{$days}d ago");
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Smart Suggestions -->
                    <?php if (!empty($suggestions)): ?>
                        <div class="glass-card">
                            <div class="glass-card-header">
                                <h3 class="glass-card-title">Suggestions</h3>
                            </div>
                            <div class="glass-card-body" style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <?php foreach ($suggestions as $suggestion): ?>
                                    <div class="suggestion-item">
                                        <div class="suggestion-title"><?php echo htmlspecialchars($suggestion['title']); ?></div>
                                        <p class="suggestion-msg"><?php echo htmlspecialchars($suggestion['message']); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Underused Items Alert -->
                    <?php if (!empty($underused)): ?>
                        <div class="glass-card">
                            <div class="glass-card-header">
                                <h3 class="glass-card-title">Underused Items</h3>
                            </div>
                            <div class="glass-card-body" style="display: flex; flex-direction: column; gap: 0.5rem;">
                                <?php foreach (array_slice($underused, 0, 4) as $item): ?>
                                    <div class="activity-item">
                                        <div style="width: 32px; height: 32px; border-radius: 2px; overflow: hidden; background: #f5f5f4; flex-shrink: 0; display: grid; place-items: center;">
                                            <?php if ($item['image_url']): ?>
                                                <img src="../<?php echo $item['image_url']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div style="flex: 1; min-width: 0;">
                                            <div class="clothing-card-name">
                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                            </div>
                                            <div class="text-xs">
                                                <?php echo $item['wear_count']; ?> wears • 
                                                <?php echo $item['days_since_worn'] ? $item['days_since_worn'] . 'd ago' : 'Never'; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Activity -->
                    <div class="glass-card">
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">Activity Log</h3>
                        </div>
                        <div class="glass-card-body">
                            <?php if (empty($recentActivity)): ?>
                                <div class="empty-state">No system logs</div>
                            <?php else: ?>
                                <?php foreach ($recentActivity as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <?php 
                                            $svg_paths = [
                                                'uploaded_item' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
                                                'created_outfit' => '<rect x="2" y="2" width="20" height="20" rx="2"/><path d="M12 2v20M2 12h20"/>',
                                                'wore_outfit' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
                                                'ai_generated_outfit' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
                                                'edited_item' => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
                                                'deleted_item' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
                                                'favorited' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
                                                'planned_outfit' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>'
                                            ];
                                            echo '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2">' . ($svg_paths[$activity['activity_type']] ?? '<circle cx="12" cy="12" r="10"/>') . '</svg>';
                                            ?>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="activity-text">
                                                <?php 
                                                $descriptions = [
                                                    'uploaded_item' => "Added {$activity['item_name']}",
                                                    'created_outfit' => "Created: {$activity['outfit_name']}",
                                                    'wore_outfit' => "Wore {$activity['outfit_name']}",
                                                    'ai_generated_outfit' => "AI Gen: {$activity['outfit_name']}",
                                                    'edited_item' => "Updated {$activity['item_name']}",
                                                    'deleted_item' => "Removed an item",
                                                    'favorited' => "Updated favorites",
                                                    'planned_outfit' => "Planned outfit"
                                                ];
                                                echo htmlspecialchars($descriptions[$activity['activity_type']] ?? 'Activity recorded');
                                                ?>
                                            </div>
                                            <div class="activity-time">
                                                <?php 
                                                $time = strtotime($activity['timestamp']);
                                                $diff = time() - $time;
                                                if ($diff < 3600) {
                                                    echo floor($diff / 60) . ' min ago';
                                                } elseif ($diff < 86400) {
                                                    echo floor($diff / 3600) . ' hrs ago';
                                                } else {
                                                    echo floor($diff / 86400) . 'd ago';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        // Generate AI Outfit
        async function generateAIOutfit() {
            const btn = event.target.closest('button');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Processing...';
            
            try {
                const result = await SmartWardrobe.OutfitManager.generateAI({
                    occasion: 'casual',
                    season: 'all'
                });
                
                if (result) {
                    renderAIResult(result);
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
                <div style="font-family:'IBM Plex Mono',monospace; font-size:9px; color:#999; text-transform:uppercase; letter-spacing:0.1em; margin-bottom:1rem;">Generated Combination</div>
                <div class="ai-outfit-preview">
                    ${outfit.items.map(item => `
                        <div class="ai-outfit-item">
                            ${item.image_url ? 
                                `<img src="../${item.image_url}" alt="${item.item_name}">` :
                                `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>`
                            }
                        </div>
                    `).join('')}
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid rgba(0,0,0,0.06); padding-bottom: 0.75rem;">
                    <h4 style="font-family:'Share Tech Mono',monospace; font-size:1rem; text-transform:uppercase; letter-spacing:0.02em;">${outfit.outfit_name}</h4>
                    <div class="mono text-xs confidence-${data.confidence_score >= 80 ? 'high' : data.confidence_score >= 60 ? 'medium' : 'low'}" style="display:flex;align-items:center;gap:4px; font-weight:600;">
                        ${data.confidence_score}% CONF
                    </div>
                </div>
                <div class="ai-explanation">
                    <div class="ai-explanation-title">System Analysis</div>
                    ${data.explanation}
                </div>
                <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                    <button class="btn-orange" onclick="markOutfitWorn(${outfit.outfit_id})">
                        Log Wear
                    </button>
                    <button class="btn-ghost" onclick="window.location.href='outfits.php?outfit=${outfit.outfit_id}'">
                        Inspect
                    </button>
                </div>
            `;
        }

        async function markOutfitWorn(outfitId) {
            const result = await SmartWardrobe.OutfitManager.markAsWorn(outfitId);
            if (result) {
                SmartWardrobe.Toast.success('Outfit logged successfully');
            }
        }

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.stat-card, .glass-card').forEach((el, i) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(15px)';
                el.style.transition = `opacity 0.4s ease ${i * 0.05}s, transform 0.4s ease ${i * 0.05}s`;
                observer.observe(el);
            });
        });
    </script>
</body>
</html>