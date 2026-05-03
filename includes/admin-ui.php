<?php
/**
 * Admin Dashboard UI — Tailwind CSS + Indigo/Purple admin theme
 * Sidebar with icon tooltips, dark mode, responsive.
 */

function adminCSS() {
?>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
      colors: {
        adm: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
      },
      animation: {
        'fade-in': 'fadeIn .4s ease-out both',
        'slide-up': 'slideUp .5s cubic-bezier(.16,1,.3,1) both',
        'scale-in': 'scaleIn .35s cubic-bezier(.16,1,.3,1) both',
        'counter': 'counter 1s ease-out both',
      },
      keyframes: {
        fadeIn: { '0%': { opacity:'0' }, '100%': { opacity:'1' } },
        slideUp: { '0%': { opacity:'0', transform:'translateY(16px)' }, '100%': { opacity:'1', transform:'translateY(0)' } },
        scaleIn: { '0%': { opacity:'0', transform:'scale(.95)' }, '100%': { opacity:'1', transform:'scale(1)' } },
      },
    }
  }
}
</script>
<style>
  body { font-family: 'Inter', system-ui, sans-serif; }
  .admin-scroll::-webkit-scrollbar { width: 4px; }
  .admin-scroll::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 9px; opacity: .3; }
  .stagger > *:nth-child(1) { animation-delay: 0ms; }
  .stagger > *:nth-child(2) { animation-delay: 60ms; }
  .stagger > *:nth-child(3) { animation-delay: 80ms; }
  .stagger > *:nth-child(4) { animation-delay: 120ms; }
  .stagger > *:nth-child(5) { animation-delay: 160ms; }
  .stagger > *:nth-child(6) { animation-delay: 200ms; }
  .stagger > * { animation-fill-mode: both; }
  /* Tooltip */
  .s-tip { position: absolute; left: calc(100% + 12px); background: #1e1b4b; color: #fff;
    font-size: .65rem; font-weight: 600; padding: 5px 10px; border-radius: 8px;
    white-space: nowrap; opacity: 0; pointer-events: none;
    transform: translateX(-6px) scale(.96); transition: all .15s ease; z-index: 300; }
  .s-tip::before { content: ''; position: absolute; left: -4px; top: 50%; transform: translateY(-50%);
    border: 4px solid transparent; border-right-color: #1e1b4b; }
  .group:hover .s-tip { opacity: 1; transform: translateX(0) scale(1); }
  /* Dark mode transitions */
  .dark-transition { transition: background-color .3s, color .3s, border-color .3s; }
</style>
<?php
}

function adminSidebar($activePage = 'dashboard') {
?>
<!-- Sidebar Overlay (mobile) -->
<div id="adminOverlay" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40 hidden lg:hidden" onclick="toggleAdminSidebar()"></div>

<!-- Sidebar -->
<aside id="adminSidebar" class="fixed top-0 left-0 w-[72px] h-screen bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 z-50 flex flex-col items-center transform -translate-x-full lg:translate-x-0 transition-transform duration-300 admin-scroll overflow-y-auto overflow-x-hidden">

  <!-- Logo -->
  <a href="/admin/index.php" class="w-full h-[64px] flex items-center justify-center border-b border-slate-100 dark:border-slate-800 hover:bg-adm-50 dark:hover:bg-slate-800 transition-colors flex-shrink-0">
    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-purple-600 flex items-center justify-center shadow-lg shadow-indigo-500/25">
      <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    </div>
  </a>

  <!-- Nav -->
  <nav class="flex-1 w-full py-3 flex flex-col items-center gap-1 px-3">
    <!-- Dashboard -->
    <a href="/admin/index.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'dashboard' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      <span class="s-tip">Dashboard</span>
      <?php if ($activePage === 'dashboard'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <div class="w-8 h-px bg-slate-100 dark:bg-slate-800 my-1"></div>

    <!-- Users -->
    <a href="/admin/admin-users.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'users' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span class="s-tip">Users</span>
      <?php if ($activePage === 'users'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <!-- Pricing -->
    <a href="/admin/pricing.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'pricing' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
      <span class="s-tip">Pricing</span>
      <?php if ($activePage === 'pricing'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <!-- Services -->
    <a href="/admin/services.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'services' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h.01"/><path d="M10 12h.01"/><path d="M14 12h4"/></svg>
      <span class="s-tip">Services</span>
      <?php if ($activePage === 'services'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <div class="w-8 h-px bg-slate-100 dark:bg-slate-800 my-1"></div>

    <!-- Bulk Jobs -->
    <a href="/dashboard/admin-bulk.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'bulk' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      <span class="s-tip">Bulk Jobs</span>
      <?php if ($activePage === 'bulk'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <!-- Validation Requests -->
    <a href="/dashboard/admin-bulk-validation.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 <?= $activePage === 'validation' ? 'bg-adm-100 dark:bg-indigo-500/20 text-adm-600 dark:text-adm-400' : 'text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400' ?>">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      <span class="s-tip">Validation Requests</span>
      <?php if ($activePage === 'validation'): ?><span class="absolute right-0 top-1/2 -translate-y-1/2 w-[3px] h-5 rounded-l bg-adm-600 dark:bg-adm-400"></span><?php endif; ?>
    </a>

    <div class="w-8 h-px bg-slate-100 dark:bg-slate-800 my-1"></div>

    <!-- Transactions -->
    <a href="/dashboard/transactions.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
      <span class="s-tip">Transactions</span>
    </a>

    <!-- Results -->
    <a href="/dashboard/results.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center transition-all duration-200 text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-adm-600 dark:hover:text-adm-400">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
      <span class="s-tip">Reports</span>
    </a>
  </nav>

  <!-- Footer -->
  <div class="w-full flex flex-col items-center gap-2 py-3 border-t border-slate-100 dark:border-slate-800 flex-shrink-0">
    <!-- User Dashboard link -->
    <a href="/dashboard/index.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center text-slate-400 dark:text-slate-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition-all">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/></svg>
      <span class="s-tip">User Dashboard</span>
    </a>
    <!-- Logout -->
    <a href="/logout.php" class="group relative w-[46px] h-[46px] rounded-xl flex items-center justify-center text-slate-400 dark:text-slate-500 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 transition-all">
      <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span class="s-tip">Logout</span>
    </a>
  </div>
</aside>
<?php
}

function adminTopbar($initials, $pageTitle = 'Dashboard', $pageDesc = '') {
?>
<header class="sticky top-0 z-30 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800">
  <div class="flex items-center justify-between px-4 lg:px-6 h-[64px]">
    <div class="flex items-center gap-3">
      <button id="adminMenuBtn" class="lg:hidden w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 hover:bg-adm-50 hover:text-adm-600 transition-colors" onclick="toggleAdminSidebar()">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
      </button>
      <div>
        <h1 class="text-base font-bold text-slate-800 dark:text-white"><?= htmlspecialchars($pageTitle) ?></h1>
        <?php if ($pageDesc): ?><p class="text-xs text-slate-400 dark:text-slate-500 font-medium"><?= htmlspecialchars($pageDesc) ?></p><?php endif; ?>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <!-- Dark Mode Toggle -->
      <button id="dmToggle" class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-400 dark:text-slate-400 hover:text-amber-500 hover:border-amber-200 dark:hover:border-amber-800 transition-all" title="Toggle dark mode">
        <svg class="w-[18px] h-[18px] dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
        <svg class="w-[18px] h-[18px] hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
      </button>
      <!-- Avatar -->
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold shadow-md shadow-indigo-500/20"><?= $initials ?></div>
    </div>
  </div>
</header>
<?php
}

function adminAlerts($flash, $errors = []) {
    if ($flash): ?>
    <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold animate-slide-up
      <?php if ($flash['type'] === 'error'): ?> bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-500/20
      <?php elseif ($flash['type'] === 'success'): ?> bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-500/20
      <?php elseif ($flash['type'] === 'warning'): ?> bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-500/20
      <?php else: ?> bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-100 dark:border-blue-500/20 <?php endif; ?>">
        <?= sanitize($flash['message']) ?>
    </div>
    <?php endif;
    if (!empty($errors)): foreach ($errors as $e): ?>
    <div class="mb-3 px-4 py-3 rounded-xl text-sm font-semibold bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-500/20 animate-slide-up"><?= sanitize($e) ?></div>
    <?php endforeach; endif;
}

function adminFooterJS() {
?>
<script>
(function(){
  /* Sidebar toggle (mobile) */
  window.toggleAdminSidebar = function() {
    var sb = document.getElementById('adminSidebar');
    var ov = document.getElementById('adminOverlay');
    sb.classList.toggle('-translate-x-full');
    sb.classList.toggle('translate-x-0');
    ov.classList.toggle('hidden');
  };
  window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) {
      document.getElementById('adminSidebar').classList.remove('translate-x-0');
      document.getElementById('adminSidebar').classList.add('-translate-x-full');
      document.getElementById('adminOverlay').classList.add('hidden');
    }
  });

  /* Dark mode */
  var html = document.documentElement;
  var saved = localStorage.getItem('ipe-admin-theme');
  if (saved === 'dark') html.classList.add('dark');
  else if (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches) html.classList.add('dark');

  var dmBtn = document.getElementById('dmToggle');
  if (dmBtn) dmBtn.addEventListener('click', function() {
    html.classList.toggle('dark');
    localStorage.setItem('ipe-admin-theme', html.classList.contains('dark') ? 'dark' : 'light');
  });

  /* Auto-dismiss alerts */
  document.querySelectorAll('.animate-slide-up').forEach(function(a) {
    setTimeout(function() {
      a.style.transition = 'opacity .4s, transform .4s';
      a.style.opacity = '0'; a.style.transform = 'translateY(-8px)';
      setTimeout(function() { a.remove(); }, 400);
    }, 5000);
  });
})();
</script>
<?php
}
