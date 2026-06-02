<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $wardrobe = new Wardrobe();
 $outfitManager = new Outfit();
 $history = new History();

 $stats = $wardrobe->getStats();
 $activityStats = $history->getActivityStats(30);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>Analytics - SmartWardrobe AI</title>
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
        .page-header { margin-bottom: 2.5rem; }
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

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 2.5rem; }
        .stat-card {
            background: var(--card-bg); backdrop-filter: blur(8px); padding: 1.25rem;
            border: 1px solid var(--border-light); border-radius: 2px;
            border-top: 3px solid var(--orange); transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card-label { font-family: 'IBM Plex Mono', monospace; font-size: 9px; text-transform: uppercase; letter-spacing: 0.1em; color: #888; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 6px; }
        .stat-card-label svg { width: 12px; height: 12px; stroke: #aaa; }
        .stat-card-value { font-family: 'Share Tech Mono', monospace; font-size: 2.5rem; line-height: 1; color: #111; }

        /* Layouts */
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }
        .lists-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }

        /* List Components */
        .list-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; border-bottom: 1px solid #eee; }
        .list-item:last-child { border-bottom: none; }
        .list-thumb { width: 40px; height: 40px; background: #f5f5f4; border-radius: 2px; overflow: hidden; display: grid; place-items: center; flex-shrink: 0; border: 1px solid #eee; }
        .list-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .list-thumb svg { width: 16px; height: 16px; stroke: #ddd; }
        .list-details { flex: 1; min-width: 0; }
        .list-title { font-family: 'IBM Plex Mono', monospace; font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .list-meta { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #888; margin-top: 2px; display: flex; gap: 8px; }
        .list-rank { font-family: 'Share Tech Mono', monospace; font-size: 14px; color: #ccc; width: 20px; text-align: right; margin-right: 0.5rem; }
        .list-rank.top { color: var(--orange); }

        /* Heatmap */
        .heatmap-grid { display: grid; grid-template-columns: repeat(30, 1fr); gap: 3px; }
        .heatmap-cell { aspect-ratio: 1; background: #eee; border-radius: 2px; transition: transform 0.2s; }
        .heatmap-cell:hover { transform: scale(1.2); z-index: 1; }
        .heatmap-legend { display: flex; justify-content: space-between; margin-top: 0.75rem; }
        .heatmap-text { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #888; text-transform: uppercase; letter-spacing: 0.05em; }

        .empty-state { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #999; text-align: center; padding: 2rem; text-transform: uppercase; letter-spacing: 0.05em; }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .charts-grid, .lists-grid { grid-template-columns: 1fr; }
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
                    <a href="analytics.php" class="nav-link active">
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
                <h1>Wardrobe Analytics</h1>
                <div class="page-header-sub">Deep insights into your archive patterns</div>
            </div>

            <!-- Stats Overview -->
            <div class="stats-grid">
                <div class="stat-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="stat-card-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                        Total Items
                    </div>
                    <div class="stat-card-value"><?php echo $stats['total_items']; ?></div>
                </div>
                <div class="stat-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="stat-card-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M12 2v20M2 12h20"/></svg>
                        Total Outfits
                    </div>
                    <div class="stat-card-value"><?php echo $stats['total_outfits']; ?></div>
                </div>
                <div class="stat-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="stat-card-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                        Total Wears
                    </div>
                    <div class="stat-card-value"><?php echo $stats['total_wears']; ?></div>
                </div>
                <div class="stat-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="stat-card-label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        Avg Wears/Item
                    </div>
                    <div class="stat-card-value"><?php echo $stats['total_items'] > 0 ? round($stats['total_wears'] / $stats['total_items'], 1) : 0; ?></div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-grid">
                <!-- Category Breakdown -->
                <div class="glass-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="glass-card-header">
                        <h3 class="glass-card-title">Category Distribution</h3>
                    </div>
                    <div class="glass-card-body" style="height: 320px;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>

                <!-- Wear Frequency -->
                <div class="glass-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="glass-card-header">
                        <h3 class="glass-card-title">Wear Frequency</h3>
                    </div>
                    <div class="glass-card-body" style="height: 320px;">
                        <canvas id="wearChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Stats -->
            <div class="lists-grid">
                <!-- Most Worn Items -->
                <div class="glass-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="glass-card-header">
                        <h3 class="glass-card-title">Most Worn Items</h3>
                    </div>
                    <div class="glass-card-body" style="padding: 0;">
                        <?php 
                        $db = Database::getInstance();
                        $topItems = $db->query(
                            "SELECT ci.*, c.category_name FROM clothing_items ci
                             JOIN categories c ON ci.category_id = c.category_id
                             WHERE ci.user_id = ? AND ci.is_active = 1 AND ci.wear_count > 0
                             ORDER BY ci.wear_count DESC LIMIT 5",
                            [$auth->getUserId()]
                        )->fetchAll();
                        ?>
                        
                        <?php if (empty($topItems)): ?>
                            <div class="empty-state">No items have been logged as worn yet</div>
                        <?php else: ?>
                            <?php foreach ($topItems as $index => $item): ?>
                                <div class="list-item">
                                    <div class="list-rank <?php echo $index < 3 ? 'top' : ''; ?>"><?php echo $index + 1; ?></div>
                                    <div class="list-thumb">
                                        <?php if ($item['image_url']): ?>
                                            <img src="../<?php echo $item['image_url']; ?>" alt="">
                                        <?php else: ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="list-details">
                                        <div class="list-title"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <div class="list-meta">
                                            <span><?php echo htmlspecialchars($item['category_name']); ?></span>
                                            <span style="color: var(--orange);"><?php echo $item['wear_count']; ?>w</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Least Worn Items -->
                <div class="glass-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="glass-card-header">
                        <h3 class="glass-card-title">Underused Items</h3>
                    </div>
                    <div class="glass-card-body" style="padding: 0;">
                        <?php 
                        $underused = $wardrobe->getUnderusedItems(30);
                        ?>
                        
                        <?php if (empty($underused)): ?>
                            <div class="empty-state">Great! All items are being used regularly.</div>
                        <?php else: ?>
                            <?php foreach (array_slice($underused, 0, 6) as $item): ?>
                                <div class="list-item">
                                    <div class="list-thumb">
                                        <?php if ($item['image_url']): ?>
                                            <img src="../<?php echo $item['image_url']; ?>" alt="">
                                        <?php else: ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="list-details">
                                        <div class="list-title"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <div class="list-meta">
                                            <span><?php echo $item['wear_count']; ?> wears</span>
                                            <span><?php echo $item['days_since_worn'] ? $item['days_since_worn'] . 'd ago' : 'Never worn'; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (count($underused) > 6): ?>
                                <div class="empty-state" style="padding: 0.75rem; border-top: 1px solid #eee;">
                                    +<?php echo count($underused) - 6; ?> more items
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Activity Heatmap -->
            <div class="glass-card corner-box">
                <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                <div class="glass-card-header">
                    <h3 class="glass-card-title">Activity (Last 30 Days)</h3>
                </div>
                <div class="glass-card-body">
                    <div class="heatmap-grid">
                        <?php
                        $dailyActivity = [];
                        foreach ($activityStats['daily_activity'] as $day) {
                            $dailyActivity[$day['date']] = $day['count'];
                        }
                        
                        for ($i = 29; $i >= 0; $i--) {
                            $date = date('Y-m-d', strtotime("-$i days"));
                            $count = $dailyActivity[$date] ?? 0;
                            $opacity = $count > 0 ? min(0.3 + ($count * 0.15), 1) : 0;
                            $bg = $count > 0 ? "background: rgba(255, 98, 0, $opacity);" : "";
                            
                            echo '<div class="heatmap-cell" style="' . $bg . '" title="' . $date . ': ' . $count . ' activities"></div>';
                        }
                        ?>
                    </div>
                    <div class="heatmap-legend">
                        <span class="heatmap-text">30 days ago</span>
                        <span class="heatmap-text">Today</span>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/app.js"></script>
    <script>
        // Global Chart Config for Brutalist Theme
        Chart.defaults.font.family = "'IBM Plex Mono', monospace";
        Chart.defaults.color = '#666';
        
        // Category Distribution Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php 
            $labels = [];
            $values = [];
            foreach ($stats['category_breakdown'] as $cat) {
                $labels[] = $cat['category_name'];
                $values[] = $cat['count'];
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
        ?>;
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.labels,
                datasets: [{
                    data: categoryData.values,
                    backgroundColor: [
                        '#111', '#333', '#555', '#888', 
                        '#bbb', '#FF6200', '#FF8C42', '#EDECEB', 
                        '#ccc', '#444', '#FF620080', '#00000080'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { 
                            color: '#111',
                            font: { size: 11, family: "'IBM Plex Mono', monospace" },
                            padding: 12,
                            boxWidth: 12,
                            boxHeight: 12
                        }
                    }
                },
                cutout: '70%'
            }
        });

        // Wear Frequency Chart
        const wearCtx = document.getElementById('wearChart').getContext('2d');
        const wearData = <?php 
            $db = Database::getInstance();
            $wearBuckets = $db->query(
                "SELECT 
                    CASE 
                        WHEN wear_count = 0 THEN 'Never worn'
                        WHEN wear_count BETWEEN 1 AND 3 THEN '1-3 wears'
                        WHEN wear_count BETWEEN 4 AND 7 THEN '4-7 wears'
                        WHEN wear_count BETWEEN 8 AND 15 THEN '8-15 wears'
                        ELSE '15+ wears'
                    END as range_label,
                    COUNT(*) as count
                 FROM clothing_items 
                 WHERE user_id = ? AND is_active = 1
                 GROUP BY range_label
                 ORDER BY FIELD(range_label, 'Never worn', '1-3 wears', '4-7 wears', '8-15 wears', '15+ wears')",
                [$auth->getUserId()]
            )->fetchAll();
            
            $labels = [];
            $values = [];
            foreach ($wearBuckets as $bucket) {
                $labels[] = $bucket['range_label'];
                $values[] = $bucket['count'];
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
        ?>;
        
        new Chart(wearCtx, {
            type: 'bar',
            data: {
                labels: wearData.labels,
                datasets: [{
                    label: 'Items',
                    data: wearData.values,
                    backgroundColor: '#111',
                    borderRadius: 2,
                    barThickness: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0, 0, 0, 0.06)', drawBorder: false },
                        ticks: { color: '#888', padding: 8 }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#111', font: { size: 10 } }
                    }
                }
            }
        });
    </script>
</body>
</html>