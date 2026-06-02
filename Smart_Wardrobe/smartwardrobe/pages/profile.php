<?php
require_once __DIR__ . '/../includes/config.php';

 $auth = new Auth();
 $auth->requireLogin();

 $user = $auth->getSafeUser();
 $wardrobe = new Wardrobe();

 $stats = $wardrobe->getStats();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $result = $auth->updateProfile($_POST);
                if ($result['success']) {
                    $user = $result['user'];
                    $success = 'Profile updated successfully!';
                } else {
                    $error = $result['error'];
                }
                break;
                
            case 'change_password':
                $result = $auth->changePassword($_POST['current_password'], $_POST['new_password']);
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['error'];
                }
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title>Profile - SmartWardrobe AI</title>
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
            --danger: #ef4444;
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
        .btn-danger {
            background: #fff; color: var(--danger); border: 1px solid var(--danger);
            font-family: 'IBM Plex Mono', monospace; font-size: 11px;
            letter-spacing: 0.06em; padding: 10px 18px; border-radius: 2px;
            transition: all 0.2s; cursor: pointer; text-transform: uppercase;
            display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
        }
        .btn-danger:hover { background: var(--danger); color: #fff; }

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

        /* Layout */
        .profile-grid { display: grid; grid-template-columns: 320px 1fr; gap: 1.5rem; align-items: start; }

        /* Profile Card */
        .profile-id-card { text-align: center; padding: 2rem 1.5rem; }
        .profile-avatar-lg {
            width: 100px; height: 100px; margin: 0 auto 1.5rem; background: #111; border-radius: 2px;
            display: grid; place-items: center; font-family: 'Share Tech Mono', monospace;
            font-size: 2.5rem; color: var(--orange); border: 3px solid var(--orange); position: relative; overflow: hidden;
        }
        .profile-avatar-lg img { width: 100%; height: 100%; object-fit: cover; position: absolute; inset: 0; }
        .profile-name { font-family: 'Share Tech Mono', monospace; font-size: 1.2rem; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.25rem; }
        .profile-username { font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #888; margin-bottom: 1.5rem; }

        .profile-stats { text-align: left; border-top: 1px solid #eee; padding-top: 1.5rem; }
        .profile-stat-row { display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee; }
        .profile-stat-row:last-child { border-bottom: none; }
        .profile-stat-key { font-family: 'IBM Plex Mono', monospace; font-size: 10px; color: #888; text-transform: uppercase; letter-spacing: 0.05em; }
        .profile-stat-val { font-family: 'Share Tech Mono', monospace; font-size: 14px; color: #111; }

        .profile-meta { margin-top: 1.5rem; font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #aaa; text-transform: uppercase; letter-spacing: 0.08em; }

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
        .form-input:disabled { background: #f5f5f4; color: #aaa; cursor: not-allowed; border-style: dashed; }
        .form-textarea { resize: vertical; min-height: 80px; }
        .form-hint { font-family: 'IBM Plex Mono', monospace; font-size: 9px; color: #aaa; margin-top: 4px; }

        /* Alerts */
        .alert { padding: 0.75rem 1rem; border-radius: 2px; margin-bottom: 1.5rem; font-family: 'IBM Plex Mono', monospace; font-size: 11px; display: flex; align-items: center; gap: 8px; border-left: 3px solid; }
        .alert-success { background: rgba(16,185,129,0.1); border-color: #10b981; color: #065f46; }
        .alert-error { background: rgba(239,68,68,0.1); border-color: #ef4444; color: #991b1b; }

        /* Danger Zone */
        .danger-card { border-color: rgba(239, 68, 68, 0.3); }
        .danger-card .glass-card-header { border-color: rgba(239, 68, 68, 0.2); }
        .danger-card .glass-card-title { color: var(--danger); }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 1.5rem; padding-top: 4rem; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .profile-grid { grid-template-columns: 1fr; }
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
                <h1>Profile Settings</h1>
                <div class="page-header-sub">Manage your account parameters</div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="profile-grid">
                <!-- Profile Card -->
                <div class="glass-card corner-box">
                    <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                    <div class="profile-id-card">
                        <div class="profile-avatar-lg">
                            <?php if ($user['profile_pic_url'] && $user['profile_pic_url'] !== 'assets/uploads/profiles/default-avatar.svg'): ?>
                                <img src="../<?php echo $user['profile_pic_url']; ?>" alt="<?php echo $user['username']; ?>">
                            <?php else: ?>
                                <?php echo strtoupper(substr($user['first_name'] ?: $user['username'], 0, 2)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                        <div class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                        
                        <div class="profile-stats">
                            <div class="profile-stat-row">
                                <span class="profile-stat-key">Items</span>
                                <span class="profile-stat-val"><?php echo $stats['total_items']; ?></span>
                            </div>
                            <div class="profile-stat-row">
                                <span class="profile-stat-key">Outfits</span>
                                <span class="profile-stat-val"><?php echo $stats['total_outfits']; ?></span>
                            </div>
                            <div class="profile-stat-row">
                                <span class="profile-stat-key">Wears</span>
                                <span class="profile-stat-val"><?php echo $stats['total_wears']; ?></span>
                            </div>
                        </div>
                        
                        <div class="profile-meta">
                            Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                </div>

                <!-- Settings Forms -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <!-- Profile Form -->
                    <div class="glass-card corner-box">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Personal Information
                            </h3>
                        </div>
                        <div class="glass-card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div class="form-group">
                                        <label class="form-label">First Name</label>
                                        <input type="text" name="first_name" class="form-input" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" name="last_name" class="form-input" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <p class="form-hint">Username cannot be changed</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-input" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    <p class="form-hint">Contact support to change email</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Style Preference</label>
                                    <input type="text" name="style_preference" class="form-input" value="<?php echo htmlspecialchars($user['style_preference'] ?? ''); ?>" placeholder="e.g., Minimalist, Casual, Formal">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Bio</label>
                                    <textarea name="bio" class="form-input form-textarea" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn-orange">Save Changes</button>
                            </form>
                        </div>
                    </div>

                    <!-- Password Form -->
                    <div class="glass-card corner-box">
                        <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                Change Password
                            </h3>
                        </div>
                        <div class="glass-card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="change_password">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                
                                <div class="form-group">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-input" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-input" required minlength="6">
                                    <p class="form-hint">Minimum 6 characters</p>
                                </div>
                                
                                <button type="submit" class="btn-orange">Update Password</button>
                            </form>
                        </div>
                    </div>

                    <!-- Danger Zone -->
                    <div class="glass-card corner-box danger-card">
                        <div class="c-tl" style="border-color: var(--danger);"></div><div class="c-tr" style="border-color: var(--danger);"></div><div class="c-bl" style="border-color: var(--danger);"></div><div class="c-br" style="border-color: var(--danger);"></div>
                        <div class="glass-card-header">
                            <h3 class="glass-card-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                Danger Zone
                            </h3>
                        </div>
                        <div class="glass-card-body">
                            <p class="mono" style="font-size: 11px; color: #666; margin-bottom: 1rem;">Once you delete your account, there is no going back. All data will be permanently erased.</p>
                            <button class="btn-danger" onclick="confirmDeleteAccount()">Delete Account</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <script src="../assets/js/app.js"></script>
    <script>
        function confirmDeleteAccount() {
            SmartWardrobe.Modal.confirm({
                title: 'Delete Account',
                message: 'Are you sure you want to delete your account? This action cannot be undone and all your data will be permanently deleted.',
                confirmText: 'Delete My Account',
                onConfirm: () => {
                    SmartWardrobe.Toast.info('Account deletion', 'This feature is disabled for demo purposes.');
                }
            });
        }
    </script>
</body>
</html>