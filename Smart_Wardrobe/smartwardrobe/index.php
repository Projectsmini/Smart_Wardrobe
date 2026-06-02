<?php
/**
 * SmartWardrobe AI - Tech-Editorial Fashion Landing Page
 */
require_once __DIR__ . '/includes/config.php';
 $auth = new Auth();

if ($auth->isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
  <title>SmartWardrobe — Curating Tomorrow</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Rajdhani:wght@500;600;700&family=IBM+Plex+Plex+Mono:wght@400;600&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --orange: #FF6200;
      --orange-light: #FF8C42;
      --bg: #EDECEB;
      --grid-color: rgba(0,0,0,0.06);
    }
    body { background: var(--bg); font-family: 'Rajdhani', sans-serif; overflow-x: hidden; }

    .grid-bg {
      background-image:
        linear-gradient(var(--grid-color) 1px, transparent 1px),
        linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
      background-size: 40px 40px;
    }

    .mono { font-family: 'IBM Plex Mono', monospace; }
    .tech-mono { font-family: 'Share Tech Mono', monospace; }

    .hero-text {
      font-family: 'Share Tech Mono', monospace;
      font-size: clamp(3rem, 10vw, 7.5rem);
      line-height: 0.9;
      letter-spacing: -0.02em;
      color: #111;
      user-select: none;
    }

    .corner-box { position: relative; }
    .corner-box .c-tl, .corner-box .c-tr,
    .corner-box .c-bl, .corner-box .c-br {
      position: absolute;
      width: 12px; height: 12px;
      border-color: var(--orange);
      border-style: solid;
    }
    .corner-box .c-tl { top: 0; left: 0;  border-width: 2px 0 0 2px; }
    .corner-box .c-tr { top: 0; right: 0; border-width: 2px 2px 0 0; }
    .corner-box .c-bl { bottom: 0; left: 0; border-width: 0 0 2px 2px; }
    .corner-box .c-br { bottom: 0; right: 0; border-width: 0 2px 2px 0; }

    /* Digital Mannequin */
    .mannequin { position: relative; display: flex; flex-direction: column; align-items: center; }
    .mannequin-torso {
      width: clamp(90px, 15vw, 140px);
      height: clamp(120px, 20vw, 190px);
      background: #f0f0ef;
      border-radius: 45px 45px 15px 15px;
      border: 3px solid #ddd;
      position: relative;
      box-shadow: inset 0 0 0 8px rgba(255,98,0,0.12), 0 10px 30px rgba(0,0,0,0.05);
    }
    .mannequin-neck {
      width: 30%; height: 16%;
      background: #e0dede;
      border: 2px solid #ccc;
      border-radius: 10px 10px 0 0;
      position: absolute;
      top: -16%; left: 50%;
      transform: translateX(-50%);
    }
    .mannequin-stand {
      width: 8px; height: 50px;
      background: #ccc;
      border: 2px solid #bbb;
      margin-top: -2px;
    }
    .mannequin-base {
      width: 70px; height: 12px;
      background: #ccc;
      border-radius: 4px;
      margin-top: -2px;
    }
    .mannequin-grid {
      position: absolute; inset: 0;
      background-image:
        linear-gradient(rgba(255,98,0,0.08) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,98,0,0.08) 1px, transparent 1px);
      background-size: 18px 18px;
      border-radius: 45px 45px 15px 15px;
    }

    .shape-card {
      width: 80px; height: 80px;
      background: #1a1a1a;
      border-radius: 10px;
      display: grid; place-items: center;
      box-shadow: 0 10px 20px rgba(0,0,0,0.3);
    }

    nav a { font-family: 'IBM Plex Mono', monospace; font-size: 12px; letter-spacing: 0.04em; color: #444; transition: color 0.2s; text-decoration: none; }
    nav a:hover { color: var(--orange); }

    .btn-orange {
      background: var(--orange); color: #fff;
      font-family: 'IBM Plex Mono', monospace; font-size: 11px;
      letter-spacing: 0.06em; padding: 10px 18px; border-radius: 4px;
      transition: all 0.2s; cursor: pointer;
      text-transform: uppercase; display: inline-block; text-decoration: none;
      border: none; font-weight: 600;
    }
    .btn-orange:hover { background: var(--orange-light); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(255,98,0,0.3); }

    .btn-orange-outline {
      border: 1.5px solid var(--orange); color: var(--orange);
      font-family: 'IBM Plex Mono', monospace; font-size: 11px;
      letter-spacing: 0.06em; padding: 10px 18px; border-radius: 4px;
      transition: all 0.2s; cursor: pointer; text-transform: uppercase;
      display: inline-block; text-decoration: none; background: transparent;
      font-weight: 600;
    }
    .btn-orange-outline:hover { background: rgba(255,98,0,0.08); transform: translateY(-2px); }

    .tag {
      font-family: 'IBM Plex Mono', monospace; font-size: 10px;
      letter-spacing: 0.1em; text-transform: uppercase;
      background: var(--orange); color: #fff; padding: 3px 8px; border-radius: 2px;
      display: inline-block;
    }

    @keyframes scanline { 0% { top: 0; opacity: 0.3; } 100% { top: 100%; opacity: 0; } }
    .scanline {
      position: absolute; left: 0; right: 0; height: 2px;
      background: linear-gradient(90deg, transparent, var(--orange), transparent);
      animation: scanline 3s linear infinite; pointer-events: none;
    }

    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0} }
    .cursor { display: inline-block; width: 3px; height: 1em; background: var(--orange); margin-left: 4px; vertical-align: middle; animation: blink 1s step-end infinite; }

    @keyframes ticker { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }
    .ticker-inner { display: flex; animation: ticker 20s linear infinite; }
    .ticker-inner:hover { animation-play-state: paused; }

    /* Mobile Menu */
    .mobile-menu {
      position: fixed;
      top: 52px; left: 0; right: 0;
      background: rgba(237, 236, 235, 0.98);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(0,0,0,0.1);
      padding: 1.5rem;
      display: none;
      flex-direction: column;
      gap: 1rem;
      z-index: 40;
    }
    .mobile-menu.active { display: flex; }
    .mobile-menu a, .mobile-menu button { width: 100%; text-align: left; }

    /* Modal & Overlay Base */
    .overlay-base {
      position: fixed; inset: 0;
      backdrop-filter: blur(12px);
      z-index: 1000;
      display: flex; align-items: center; justify-content: center;
      padding: 1rem;
      opacity: 0; visibility: hidden;
      transition: opacity 0.3s, visibility 0.3s;
    }
    .overlay-base.active { opacity: 1; visibility: visible; }
    
    .modal {
      background: var(--bg);
      border: 1px solid rgba(0,0,0,0.1);
      border-radius: 8px;
      width: 100%; max-width: 420px;
      max-height: 90vh; overflow-y: auto;
      transform: scale(0.95); transition: transform 0.3s;
    }
    .overlay-base.active .modal { transform: scale(1); }

    .form-input {
      width: 100%;
      padding: 10px 12px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-family: 'IBM Plex Mono', monospace;
      font-size: 13px;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-input:focus { outline: none; border-color: var(--orange); box-shadow: 0 0 0 3px rgba(255,98,0,0.1); }

    .form-label {
      display: block;
      font-family: 'IBM Plex Mono', monospace;
      font-size: 10px;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      color: #666;
      margin-bottom: 6px;
    }

    /* Toast */
    .toast-container {
      position: fixed; top: 1rem; right: 1rem;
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
      animation: slideIn 0.3s ease-out;
      max-width: 320px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .toast.success { border-left-color: #10b981; }
    .toast.error { border-left-color: #ef4444; }
    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    /* Access Archive Overlay */
    .access-overlay { background: rgba(0,0,0,0.75); }
    .access-card {
      background: var(--bg);
      border: 1px solid rgba(0,0,0,0.1);
      border-radius: 8px;
      width: 100%; max-width: 460px;
      padding: 2.5rem 2rem;
      text-align: center;
      transform: scale(0.95);
      transition: transform 0.3s;
      position: relative;
    }
    .access-overlay.active .access-card { transform: scale(1); }

    /* Auth Overlay */
    .auth-overlay { background: rgba(0,0,0,0.7); }

    @media (max-width: 768px) {
      .hero-text { font-size: clamp(2.5rem, 12vw, 4rem); }
      .side-marker { display: none; }
      .shape-card { width: 60px; height: 60px; }
    }
  </style>
</head>
<body class="min-h-screen grid-bg relative">

  <!-- NAVBAR -->
  <nav class="flex items-center justify-between px-4 md:px-6 py-3 border-b border-black/10 bg-[#EDECEB]/90 backdrop-blur-sm sticky top-0 z-50">
    <div class="flex items-center gap-2">
      <div class="w-7 h-7 bg-[#111] rounded-sm flex items-center justify-center">
        <span style="font-family:'Share Tech Mono',monospace; color:var(--orange); font-size:11px; font-weight:700;">SW</span>
      </div>
      <div>
        <span style="font-family:'Share Tech Mono',monospace; font-size:16px; font-weight:700; color:#111; letter-spacing:-0.02em;">SMART<span style="color:var(--orange)">WARDROBE</span></span>
      </div>
    </div>

    <!-- Desktop Nav -->
    <div class="hidden md:flex items-center gap-7">
      <a href="#" onclick="showAuthModal('login'); return false;">Login</a>
      <span class="w-px h-4 bg-black/20"></span>
      <a href="#" style="color:var(--orange)" onclick="showAccessOverlay(); return false;">Access Archive</a>
    </div>

    <button class="btn-orange text-xs hidden md:inline-block" onclick="showAccessOverlay()">REGISTER</button>

    <!-- Mobile Menu Toggle -->
    <button class="md:hidden w-10 h-10 flex items-center justify-center border border-black/20 rounded" onclick="toggleMobileMenu()" aria-label="Menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="3" y1="6" x2="21" y2="6"/>
        <line x1="3" y1="12" x2="21" y2="12"/>
        <line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
  </nav>

  <!-- Mobile Menu -->
  <div class="mobile-menu" id="mobileMenu">
    <a href="#" onclick="showAuthModal('login'); closeMobileMenu(); return false;">Login</a>
    <button class="btn-orange" onclick="showAccessOverlay(); closeMobileMenu();">Access Archive</button>
  </div>

  <!-- HERO SECTION -->
  <!-- Flex column forces the ticker to the bottom -->
  <div class="relative flex flex-col" style="min-height: calc(100vh - 52px);">

    <!-- Side marker (hidden on mobile) -->
    <div class="side-marker absolute left-3 top-1/2 -translate-y-1/2 flex-col gap-4 z-10 hidden md:flex">
      <div class="w-3 h-3 border border-black/30 rounded-sm flex items-center justify-center">
        <div class="w-1.5 h-1.5 bg-[var(--orange)] rounded-sm"></div>
      </div>
      <div style="writing-mode:vertical-rl; font-family:'IBM Plex Mono',monospace; font-size:9px; color:#aaa; letter-spacing:0.15em; text-transform:uppercase; transform:rotate(180deg)">SMARTWARDROBE 2025</div>
    </div>

    <!-- Main Hero Content - Flex 1 pushes ticker down -->
    <div class="flex-1 flex items-center px-4 md:px-12 pt-8 pb-4 relative">

      <div class="absolute top-6 left-4 md:left-10 w-2 h-2 bg-[var(--orange)]"></div>

      <div class="w-full">
        <div class="corner-box relative py-4 pl-4 md:pl-6 mb-6" style="border-left: 2px solid rgba(0,0,0,0.06);">
          <div class="c-tl"></div>
          <div class="c-tr"></div>

          <h1 class="hero-text">
            CURATING<br/>
            <span style="color: #111; -webkit-text-stroke: 2px #111; color: transparent;">TOMORROW</span><span class="cursor"></span>
          </h1>
        </div>

        <div class="flex items-center gap-3 mb-8 pl-4 md:pl-6">
          <div class="w-2 h-2 bg-[var(--orange)]"></div>
          <span class="tag">ARCHIVE</span>
          <span class="tag" style="background:#111">01</span>
        </div>

        <div class="grid grid-cols-12 gap-8 md:gap-12 pl-4 md:pl-6 items-center">

          <!-- Body text + CTA -->
          <div class="col-span-12 md:col-span-3 flex flex-col justify-center gap-5 md:gap-6 order-2 md:order-none">
            <p class="text-sm md:text-base leading-relaxed" style="font-family:'IBM Plex Mono',monospace; color: #444;">
              Curating the very<br/>
              best digital archives —<br/>
              transforming<br/>
              daily routines into<br/>
              intentional elegance.
            </p>
            <div class="flex flex-col gap-3">
              <button class="btn-orange text-center w-fit" onclick="showAccessOverlay()">ACCESS ARCHIVE</button>
              <button class="btn-orange-outline text-center w-fit" onclick="showAuthModal('login')">CLIENT LOGIN</button>
            </div>
            <div class="mt-2" style="font-family:'IBM Plex Mono',monospace; font-size:10px; color:#888; text-transform:uppercase; letter-spacing:0.1em;">
              EST. 2024 — GLOBAL
            </div>
          </div>

          <!-- Digital Mannequin -->
          <div class="col-span-12 md:col-span-5 flex items-center justify-center order-1 md:order-none py-4 md:py-0">
            <div class="mannequin">
              <div class="mannequin-torso">
                <div class="mannequin-grid"></div>
                <div class="scanline"></div>
                <div class="mannequin-neck"></div>
                <div style="position:absolute; inset:-4px; border:2px solid var(--orange); border-radius:47px 47px 17px 17px; opacity:0.3; pointer-events:none; box-shadow: 0 0 15px rgba(255,98,0,0.2);"></div>
              </div>
              <div class="mannequin-stand"></div>
              <div class="mannequin-base"></div>
            </div>
          </div>

          <!-- Right: shape card -->
          <div class="col-span-12 md:col-span-4 flex flex-col items-end gap-4 order-3">
            <div class="corner-box relative" style="padding: 6px;">
              <div class="c-tl"></div><div class="c-tr"></div><div class="c-bl"></div><div class="c-br"></div>
              <div class="shape-card">
                <svg width="40" height="40" viewBox="0 0 60 60" fill="none" stroke="#fff" stroke-width="2">
                  <path d="M30 20 C30 10, 42 10, 42 18 C42 24, 30 24, 30 32" />
                  <path d="M30 32 L8 48 L52 48 Z" />
                </svg>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Ticker - Sticks to bottom via Flex column -->
    <div class="mt-auto border-t border-black/10 bg-white/40 backdrop-blur-sm overflow-hidden z-10">
      <div class="ticker-inner py-3">
        <div class="flex items-center" style="gap: 0;">
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>PARIS</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>MILAN</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>TOKYO</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>NEW YORK</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>LONDON</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>ANTWERP</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 whitespace-nowrap"><span>SEOUL</span></div>
        </div>
        <div class="flex items-center" style="gap: 0;" aria-hidden="true">
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>PARIS</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>MILAN</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>TOKYO</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>NEW YORK</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>LONDON</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 border-r border-black/10 whitespace-nowrap"><span>ANTWERP</span></div>
          <div class="flex items-center gap-2 partner px-6 md:px-8 whitespace-nowrap"><span>SEOUL</span></div>
        </div>
      </div>
    </div>

  </div>

  <!-- ACCESS ARCHIVE OVERLAY -->
  <div class="overlay-base access-overlay" id="access-overlay">
    <div class="access-card">
      <!-- Corner decorations -->
      <div style="position:absolute; top:12px; left:12px; width:20px; height:20px; border-top:2px solid var(--orange); border-left:2px solid var(--orange);"></div>
      <div style="position:absolute; top:12px; right:12px; width:20px; height:20px; border-top:2px solid var(--orange); border-right:2px solid var(--orange);"></div>
      <div style="position:absolute; bottom:12px; left:12px; width:20px; height:20px; border-bottom:2px solid var(--orange); border-left:2px solid var(--orange);"></div>
      <div style="position:absolute; bottom:12px; right:12px; width:20px; height:20px; border-bottom:2px solid var(--orange); border-right:2px solid var(--orange);"></div>

      <button class="absolute top-3 right-3 w-8 h-8 flex items-center justify-center hover:bg-black/5 rounded text-gray-500 z-10" onclick="closeAccessOverlay()">✕</button>

      <div class="mb-4">
        <div class="w-12 h-12 mx-auto bg-[#111] rounded-sm flex items-center justify-center mb-4">
          <span style="font-family:'Share Tech Mono',monospace; color:var(--orange); font-size:14px; font-weight:700;">SW</span>
        </div>
      </div>

      <h2 class="tech-mono text-2xl font-bold mb-2" style="color:#111;">THE ARCHIVE AWAITS</h2>
      <p style="font-family:'IBM Plex Mono',monospace; font-size:12px; color:#666; line-height:1.7; max-width:320px; margin:0 auto 1.5rem;">
        Login to experience the best of AI-powered wardrobe intelligence. Your curated future starts here.
      </p>

      <div class="flex flex-col gap-3 items-center">
        <button class="btn-orange w-full max-w-[260px]" onclick="closeAccessOverlay(); showAuthModal('login');">SIGN IN</button>
        <button class="btn-orange-outline w-full max-w-[260px]" onclick="closeAccessOverlay(); showAuthModal('register');">CREATE ACCOUNT</button>
      </div>

      <div class="mt-5" style="font-family:'IBM Plex Mono',monospace; font-size:9px; color:#aaa; text-transform:uppercase; letter-spacing:0.12em;">
        Exclusive Access — By Invitation
      </div>
    </div>
  </div>

  <!-- AUTH MODAL -->
  <div class="overlay-base auth-overlay" id="auth-modal">
    <div class="modal">
      <div class="flex items-center justify-between p-4 md:p-6 border-b border-black/10">
        <h3 class="tech-mono text-lg font-bold" id="auth-modal-title">Login</h3>
        <button class="w-8 h-8 flex items-center justify-center hover:bg-black/5 rounded" onclick="closeAuthModal()">✕</button>
      </div>

      <div class="p-4 md:p-6">
        <!-- LOGIN FORM -->
        <form id="login-form" style="display:none;">
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

          <div class="mb-4">
            <label class="form-label">Username or Email</label>
            <input type="text" name="username" class="form-input" placeholder="Enter username" required>
          </div>

          <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" placeholder="Enter password" required>
          </div>

          <button type="submit" class="btn-orange w-full">Sign In</button>

          <button type="button" class="btn-orange-outline w-full mt-2" onclick="showForgotPassword()">Forgot Password?</button>
        </form>

        <!-- REGISTER FORM -->
        <form id="register-form" style="display:none;">
          <input type="hidden" name="action" value="register">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

          <div class="mb-4">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-input" placeholder="Choose username" required>
          </div>

          <div class="mb-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-input" placeholder="Enter email" required>
          </div>

          <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" placeholder="Create password" required>
          </div>

          <div class="grid grid-cols-2 gap-3 mb-4">
            <div>
              <label class="form-label">First Name</label>
              <input type="text" name="first_name" class="form-input" placeholder="First name">
            </div>
            <div>
              <label class="form-label">Last Name</label>
              <input type="text" name="last_name" class="form-input" placeholder="Last name">
            </div>
          </div>

          <button type="submit" class="btn-orange w-full">Create Account</button>
        </form>

        <!-- FORGOT FORM -->
        <form id="forgot-form" style="display:none;">
          <input type="hidden" name="action" value="forgot_password">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

          <p class="mono text-xs text-gray-600 mb-4">Enter your email and we'll send you a reset link.</p>

          <div class="mb-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-input" placeholder="Enter email" required>
          </div>

          <button type="submit" class="btn-orange w-full">Send Reset Link</button>
        </form>
      </div>
    </div>
  </div>

  <!-- TOAST -->
  <div class="toast-container" id="toast-container"></div>

  <script>
    // Mobile Menu
    function toggleMobileMenu() {
      document.getElementById('mobileMenu').classList.toggle('active');
    }
    function closeMobileMenu() {
      document.getElementById('mobileMenu').classList.remove('active');
    }

    // Access Archive Overlay
    function showAccessOverlay() {
      document.getElementById('access-overlay').classList.add('active');
    }
    function closeAccessOverlay() {
      document.getElementById('access-overlay').classList.remove('active');
    }
    document.getElementById('access-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeAccessOverlay();
    });

    // Auth Modal
    function showAuthModal(type) {
      const modal = document.getElementById('auth-modal');
      const title = document.getElementById('auth-modal-title');
      const forms = ['login-form', 'register-form', 'forgot-form'];
      forms.forEach(f => document.getElementById(f).style.display = 'none');

      if(type === 'login') {
        title.textContent = 'Login';
        document.getElementById('login-form').style.display = 'block';
      } else {
        title.textContent = 'Create Account';
        document.getElementById('register-form').style.display = 'block';
      }
      modal.classList.add('active');
    }

    function closeAuthModal() {
      document.getElementById('auth-modal').classList.remove('active');
    }

    function showForgotPassword() {
      document.getElementById('login-form').style.display = 'none';
      document.getElementById('register-form').style.display = 'none';
      document.getElementById('forgot-form').style.display = 'block';
      document.getElementById('auth-modal-title').textContent = 'Reset Password';
    }

    // Close modal on backdrop click
    document.getElementById('auth-modal').addEventListener('click', function(e) {
      if (e.target === this) closeAuthModal();
    });

    // Toast
    function showToast(message, type = 'info') {
      const container = document.getElementById('toast-container');
      const toast = document.createElement('div');
      toast.className = `toast ${type}`;
      toast.textContent = message;
      container.appendChild(toast);
      setTimeout(() => toast.remove(), 4000);
    }

    // Form Submission
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const action = formData.get('action');
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Processing...';
        submitBtn.disabled = true;

        try {
          const response = await fetch('api/auth.php', {
            method: 'POST',
            body: formData
          });
          const data = await response.json();

          if (data.success) {
            showToast(data.message || 'Success!', 'success');
            if (action === 'login' || action === 'register') {
              setTimeout(() => {
                window.location.href = 'pages/dashboard.php';
              }, 800);
            } else {
              closeAuthModal();
              this.reset();
            }
          } else {
            showToast(data.message || 'An error occurred', 'error');
          }
        } catch (error) {
          showToast('Network error. Please try again.', 'error');
        } finally {
          submitBtn.textContent = originalText;
          submitBtn.disabled = false;
        }
      });
    });
  </script>

</body>
</html>