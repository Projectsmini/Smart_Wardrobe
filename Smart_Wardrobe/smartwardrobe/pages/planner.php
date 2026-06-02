<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $planner = new Planner();
 $outfitManager = new Outfit();

// Get current month/year
 $month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
 $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

 $calendarData = $planner->getCalendarData($month, $year);
 $upcoming = $planner->getUpcoming(5);
 $outfits = $outfitManager->getOutfits();

// Get today's date for validation
 $todayStr = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>Outfit Planner - SmartWardrobe AI</title>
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
        .btn-sm { padding: 6px 10px; font-size: 9px; border-width: 1px; }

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

        .dashboard-grid { display: grid; grid-template-columns: 1fr 350px; gap: 1.5rem; align-items: start; }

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
        .form-checkbox { display: flex; align-items: center; gap: 8px; font-family: 'IBM Plex Mono', monospace; font-size: 11px; cursor: pointer; }
        .form-checkbox input { accent-color: var(--orange); width: 14px; height: 14px; }

        /* Calendar Styles */
        .calendar-container { border-top: 3px solid var(--orange); }
        .calendar-header { display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-light); background: rgba(255,255,255,0.5); }
        .calendar-nav { display: flex; align-items: center; gap: 1rem; }
        .calendar-nav-btn {
            width: 28px; height: 28px; background: #fff; border: 1px solid #ddd; border-radius: 2px;
            display: grid; place-items: center; cursor: pointer; transition: all 0.2s; color: #111;
        }
        .calendar-nav-btn:hover { border-color: var(--orange); color: var(--orange); }
        .calendar-nav-btn svg { width: 12px; height: 12px; pointer-events: none; }
        .calendar-title { font-family: 'Share Tech Mono', monospace; font-size: 1.2rem; text-transform: uppercase; letter-spacing: 0.04em; }
        
        .calendar-body { padding: 1.25rem; }
        .calendar-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); margin-bottom: 0.75rem; }
        .calendar-weekday { text-align: center; font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #888; text-transform: uppercase; letter-spacing: 0.1em; padding: 0.25rem; }
        .calendar-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
        .calendar-day {
            aspect-ratio: 1; background: #fff; border: 1px solid #eee; border-radius: 2px;
            padding: 0.5rem; cursor: pointer; transition: all 0.2s; position: relative; display: flex; flex-direction: column;
        }
        .calendar-day:hover { border-color: var(--orange); }
        .calendar-day.other-month { opacity: 0.3; background: transparent; border-color: transparent; }
        .calendar-day.today { background: rgba(255,98,0,0.05); border-color: var(--orange); }
        .calendar-day.selected { border-color: #111; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .calendar-day.past { opacity: 0.5; cursor: not-allowed; }
        .calendar-day.past:hover { border-color: #eee; }
        .calendar-day-number { font-family: 'IBM Plex Mono', monospace; font-size: 11px; font-weight: 600; }
        .calendar-event-indicator { position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%); display: flex; gap: 2px; }
        .event-dot { width: 4px; height: 4px; border-radius: 50%; background: var(--orange); }

        /* Upcoming & Events */
        .upcoming-list { display: flex; flex-direction: column; gap: 0.75rem; padding: 1.25rem; }
        .upcoming-item { display: flex; gap: 1rem; padding: 0.75rem; background: rgba(255,255,255,0.5); border-radius: 2px; border-left: 3px solid var(--orange); }
        .upcoming-date { text-align: center; min-width: 40px; border-right: 1px solid #eee; padding-right: 0.75rem; }
        .upcoming-date-day { font-family: 'Share Tech Mono', monospace; font-size: 1.5rem; line-height: 1; color: #111; }
        .upcoming-date-month { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #888; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 2px; }
        .upcoming-details { flex: 1; }
        .upcoming-title { font-family: 'IBM Plex Mono', monospace; font-size: 12px; font-weight: 600; margin-bottom: 4px; }
        .upcoming-meta { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #888; display: flex; flex-direction: column; gap: 2px; }
        .upcoming-meta span { display: flex; align-items: center; gap: 4px; }
        .upcoming-meta svg { width: 10px; height: 10px; stroke: #aaa; }

        .empty-state { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #999; text-align: center; padding: 2rem; text-transform: uppercase; letter-spacing: 0.05em; }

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

        .spinner { display: inline-block; width: 12px; height: 12px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Outfit Visual Selector */
        .outfit-select-card {
            cursor: pointer; border: 2px solid transparent; border-radius: 2px; overflow: hidden;
            transition: all 0.2s; background: #fff; padding: 0.5rem;
        }
        .outfit-select-card:hover { border-color: #ddd; }
        .outfit-select-card.selected { border-color: var(--orange); box-shadow: 0 0 0 1px var(--orange); }
        .outfit-select-thumbs {
            display: grid; grid-template-columns: 1fr 1fr; gap: 2px; aspect-ratio: 1; background: #f0f0ef; margin-bottom: 0.5rem; border-radius: 2px; overflow: hidden;
        }
        .thumb-mini { width: 100%; aspect-ratio: 1; overflow: hidden; background: #f5f5f4; display: grid; place-items: center; }
        .thumb-mini img { width: 100%; height: 100%; object-fit: cover; }
        .thumb-placeholder { width: 100%; height: 100%; background: #eee; display: grid; place-items: center; color: #ccc; font-size: 10px; }
        .outfit-select-name {
            padding: 0.15rem; font-family: 'IBM Plex Mono', monospace; font-size: 8px; text-align: center;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; color: #666;
        }
        .ai-badge { font-family: 'IBM Plex Mono', monospace; font-size: 7px; background: var(--orange); color: #fff; padding: 1px 3px; border-radius: 2px; text-transform: uppercase; letter-spacing: 0.05em; margin-left: 4px; vertical-align: middle; }

        /* Toast Notifications */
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
        @keyframes toastIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .dashboard-grid { grid-template-columns: 1fr; }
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
                    <a href="wardrobe.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                        Wardrobe
                    </a>
                    <a href="outfits.php" class="nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M12 2v20M2 12h20"/></svg>
                        Outfits
                    </a>
                    <a href="planner.php" class="nav-link active">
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
                    <h1>Outfit Planner</h1>
                    <div class="page-header-sub">Schedule and log combinations</div>
                </div>
                <button class="btn-orange" onclick="openPlanModal()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Plan Outfit
                </button>
            </div>

            <div class="dashboard-grid">
                <!-- Calendar -->
                <div class="glass-card calendar-container corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="calendar-header">
                        <div class="calendar-nav">
                            <button class="calendar-nav-btn" onclick="navigateMonth(-1)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                            </button>
                            <h2 class="calendar-title"><?php echo date('F Y', strtotime("{$year}-{$month}-01")); ?></h2>
                            <button class="calendar-nav-btn" onclick="navigateMonth(1)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                            </button>
                        </div>
                        <button class="btn-ghost btn-sm" onclick="goToToday()">Today</button>
                    </div>
                    <div class="calendar-body">
                        <div class="calendar-weekdays">
                            <div class="calendar-weekday">Sun</div>
                            <div class="calendar-weekday">Mon</div>
                            <div class="calendar-weekday">Tue</div>
                            <div class="calendar-weekday">Wed</div>
                            <div class="calendar-weekday">Thu</div>
                            <div class="calendar-weekday">Fri</div>
                            <div class="calendar-weekday">Sat</div>
                        </div>
                        <div class="calendar-days">
                            <?php
                            $firstDay = strtotime("{$year}-{$month}-01");
                            $daysInMonth = date('t', $firstDay);
                            $startDayOfWeek = date('w', $firstDay);
                            
                            $prevMonth = $month - 1;
                            $prevYear = $year;
                            if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
                            $daysInPrevMonth = date('t', strtotime("{$prevYear}-{$prevMonth}-01"));
                            
                            for ($i = $startDayOfWeek - 1; $i >= 0; $i--) {
                                $day = $daysInPrevMonth - $i;
                                $dateStr = sprintf('%04d-%02d-%02d', $prevYear, $prevMonth, $day);
                                echo '<div class="calendar-day other-month" data-date="' . $dateStr . '">';
                                echo '<span class="calendar-day-number">' . $day . '</span>';
                                echo '</div>';
                            }
                            
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                $isToday = $dateStr === $todayStr;
                                $isPast = $dateStr < $todayStr;
                                $hasEvent = isset($calendarData[$dateStr]);
                                $eventCount = $hasEvent ? count($calendarData[$dateStr]) : 0;
                                
                                $classes = 'calendar-day';
                                if ($isToday) $classes .= ' today';
                                if ($isPast) $classes .= ' past';
                                if ($hasEvent) $classes .= ' has-event';
                                
                                echo '<div class="' . $classes . '" data-date="' . $dateStr . '" onclick="selectDate(\'' . $dateStr . '\')">';
                                echo '<span class="calendar-day-number">' . $day . '</span>';
                                
                                if ($hasEvent) {
                                    echo '<div class="calendar-event-indicator">';
                                    for ($e = 0; $e < min(3, $eventCount); $e++) {
                                        echo '<span class="event-dot"></span>';
                                    }
                                    echo '</div>';
                                }
                                echo '</div>';
                            }
                            
                            $nextMonth = $month + 1;
                            $nextYear = $year;
                            if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }
                            $totalCells = $startDayOfWeek + $daysInMonth;
                            $remainingCells = 42 - $totalCells;
                            
                            for ($day = 1; $day <= $remainingCells; $day++) {
                                $dateStr = sprintf('%04d-%02d-%02d', $nextYear, $nextMonth, $day);
                                echo '<div class="calendar-day other-month" data-date="' . $dateStr . '">';
                                echo '<span class="calendar-day-number">' . $day . '</span>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <!-- Upcoming Events -->
                    <div class="glass-card corner-box">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">Upcoming</h3>
                        </div>
                        <div class="upcoming-list">
                            <?php if (empty($upcoming)): ?>
                                <div class="empty-state">No upcoming plans</div>
                            <?php else: ?>
                                <?php foreach ($upcoming as $plan): ?>
                                    <div class="upcoming-item">
                                        <div class="upcoming-date">
                                            <div class="upcoming-date-day"><?php echo date('d', strtotime($plan['planned_date'])); ?></div>
                                            <div class="upcoming-date-month"><?php echo date('M', strtotime($plan['planned_date'])); ?></div>
                                        </div>
                                        <div class="upcoming-details">
                                            <div class="upcoming-title">
                                                <?php echo htmlspecialchars($plan['event_name'] ?: ($plan['outfit_name'] ?: 'Planned Outfit')); ?>
                                            </div>
                                            <div class="upcoming-meta">
                                                <?php if ($plan['location']): ?>
                                                    <span>
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                                        <?php echo htmlspecialchars($plan['location']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($plan['outfit_name']): ?>
                                                    <span>
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg>
                                                        <?php echo htmlspecialchars($plan['outfit_name']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Selected Date Details -->
                    <div class="glass-card corner-box" id="date-details">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title" id="selected-date-title">Select a Date</h3>
                        </div>
                        <div class="glass-card-body" id="date-events">
                            <div class="empty-state">Click on a date to inspect</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Plan Outfit Modal -->
    <div class="modal-backdrop" id="plan-modal">
        <div class="modal corner-box">
            <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
            <div class="modal-header">
                <h3 class="modal-title">Schedule Outfit</h3>
                <button class="modal-close" onclick="closePlanModal()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body">
                <form id="plan-form">
                    <input type="hidden" name="action" value="create_plan">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="outfit_id" id="selected-outfit-id" value="">
                    
                    <div class="form-group">
                        <label class="form-label">Date *</label>
                        <input type="date" name="planned_date" class="form-input" id="plan-date" required min="<?php echo $todayStr; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Event Name</label>
                        <input type="text" name="event_name" class="form-input" placeholder="e.g., Birthday Party, Meeting">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Select Outfit (Click to Choose)</label>
                        <div id="outfit-selector" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 0.75rem; max-height: 300px; overflow-y: auto; padding: 0.75rem; background: #fcfcfc; border: 1px solid #ddd; border-radius: 2px;">
                            <?php foreach ($outfits as $outfit): ?>
                                <div class="outfit-select-card" data-outfit-id="<?php echo $outfit['outfit_id']; ?>" onclick="selectOutfit(<?php echo $outfit['outfit_id']; ?>)">
                                    <div class="outfit-select-thumbs">
                                        <?php 
                                        $items = array_slice($outfit['items'], 0, 4);
                                        for ($i = 0; $i < 4; $i++): 
                                            if (isset($items[$i])): 
                                        ?>
                                            <div class="thumb-mini">
                                                <?php if ($items[$i]['image_url']): ?>
                                                    <img src="../<?php echo $items[$i]['image_url']; ?>" alt="">
                                                <?php else: ?>
                                                    <div class="thumb-placeholder">👔</div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="thumb-placeholder"></div>
                                        <?php endif; endfor; ?>
                                    </div>
                                    <div class="outfit-select-name">
                                        <?php echo htmlspecialchars($outfit['outfit_name']); ?>
                                        <?php if ($outfit['ai_generated']): ?>
                                            <span class="ai-badge">AI</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div id="outfit-selection-status" class="mono" style="font-size: 10px; color: #888; margin-top: 0.5rem;">No outfit selected</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-input" placeholder="e.g., Office, Restaurant">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-input form-textarea" placeholder="Additional notes..." rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-checkbox">
                            <input type="checkbox" name="reminder_enabled">
                            <span>Enable reminder</span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-ghost" onclick="closePlanModal()">Cancel</button>
                <button class="btn-orange" onclick="submitPlanForm()">Save Plan</button>
            </div>
        </div>
    </div>
    
    <div class="toast-container" id="toast-container"></div>

    <script src="../assets/js/app.js"></script>
    <script>
        const calendarData = <?php echo json_encode($calendarData); ?>;
        const todayStr = '<?php echo $todayStr; ?>';
        let currentMonth = <?php echo $month; ?>;
        let currentYear = <?php echo $year; ?>;
        let selectedDate = null;
        let selectedOutfitId = null;

        function navigateMonth(direction) {
            currentMonth += direction;
            if (currentMonth > 12) {
                currentMonth = 1;
                currentYear++;
            } else if (currentMonth < 1) {
                currentMonth = 12;
                currentYear--;
            }
            window.location.href = `?month=${currentMonth}&year=${currentYear}`;
        }

        function goToToday() {
            const today = new Date();
            window.location.href = `?month=${today.getMonth() + 1}&year=${today.getFullYear()}`;
        }

        function selectDate(dateStr) {
            selectedDate = dateStr;
            
            document.querySelectorAll('.calendar-day').forEach(day => {
                day.classList.remove('selected');
            });
            document.querySelector(`[data-date="${dateStr}"]`)?.classList.add('selected');
            
            const date = new Date(dateStr);
            const options = { weekday: 'long', month: 'long', day: 'numeric' };
            document.getElementById('selected-date-title').textContent = date.toLocaleDateString('en-US', options);
            
            const isPast = dateStr < todayStr;

            const events = calendarData[dateStr] || [];
            const container = document.getElementById('date-events');
            
            if (events.length === 0) {
                if (isPast) {
                    container.innerHTML = `
                        <div class="empty-state" style="padding: 1.5rem;">
                            <p style="color: #aaa;">Cannot schedule for past dates</p>
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <div class="empty-state" style="padding: 1.5rem;">
                            <p style="margin-bottom: 1rem;">No plans for this day</p>
                            <button class="btn-orange btn-sm" onclick="openPlanModal('${dateStr}')">Schedule Outfit</button>
                        </div>
                    `;
                }
            } else {
                let addAnotherBtn = '';
                if (!isPast) {
                    addAnotherBtn = `
                        <button class="btn-ghost btn-sm" style="width: 100%; margin-top: 1rem; justify-content: center;" onclick="openPlanModal('${dateStr}')">
                            + Add Another
                        </button>
                    `;
                }
                
                container.innerHTML = `
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        ${events.map(event => `
                            <div class="upcoming-item" style="border-left-color: #111;">
                                <div class="upcoming-details">
                                    <div class="upcoming-title">${event.event_name || 'Planned Outfit'}</div>
                                    <div class="upcoming-meta">
                                        ${event.outfit_name ? `<span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6m-7 8l7-5 7 5M5 20h14"/></svg> ${event.outfit_name}</span>` : ''}
                                        ${event.location ? `<span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> ${event.location}</span>` : ''}
                                    </div>
                                    ${event.notes ? `<p class="mono" style="font-size: 10px; color: #888; margin-top: 4px;">${event.notes}</p>` : ''}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    ${addAnotherBtn}
                `;
            }
        }

        function selectOutfit(outfitId) {
            selectedOutfitId = outfitId;
            document.getElementById('selected-outfit-id').value = outfitId;
            
            document.querySelectorAll('.outfit-select-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`.outfit-select-card[data-outfit-id="${outfitId}"]`)?.classList.add('selected');
            
            const card = document.querySelector(`.outfit-select-card[data-outfit-id="${outfitId}"]`);
            const name = card ? card.querySelector('.outfit-select-name').textContent.trim() : '';
            document.getElementById('outfit-selection-status').textContent = name ? `Selected: ${name}` : 'No outfit selected';
        }

        function openPlanModal(dateStr) {
            document.getElementById('plan-form').reset();
            selectedOutfitId = null;
            document.getElementById('selected-outfit-id').value = '';
            document.querySelectorAll('.outfit-select-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.getElementById('outfit-selection-status').textContent = 'No outfit selected';

            if (dateStr && dateStr >= todayStr) {
                document.getElementById('plan-date').value = dateStr;
            } else {
                document.getElementById('plan-date').value = '';
            }
            document.getElementById('plan-modal').classList.add('active');
        }

        function closePlanModal() {
            document.getElementById('plan-modal').classList.remove('active');
        }

        async function submitPlanForm() {
            const dateVal = document.getElementById('plan-date').value;
            if (dateVal < todayStr) {
                SmartWardrobe.Toast.error('Error', 'Cannot schedule outfits for past dates.');
                return;
            }
            
            if (!selectedOutfitId) {
                SmartWardrobe.Toast.warning('Selection', 'Please select an outfit to schedule.');
                return;
            }

            const form = document.getElementById('plan-form');
            const formData = new FormData(form);
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Saving...';
            
            try {
                const result = await SmartWardrobe.API.post('../api/planner.php?action=create_plan', Object.fromEntries(formData));
                
                if (result.success) {
                    SmartWardrobe.Toast.success('Success', result.message || 'Plan scheduled!');
                    closePlanModal();
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    throw new Error(result.message || 'Failed to schedule plan');
                }
            } catch (error) {
                SmartWardrobe.Toast.error('Error', error.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        document.getElementById('plan-modal').addEventListener('click', function(e) {
            if (e.target === this) closePlanModal();
        });
    </script>
</body>
</html>