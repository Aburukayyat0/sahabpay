<?php
/**
 * WiTech Dashboard UI — Tailwind CSS + modern animations
 * Slide sidebar, soft blue/white fintech theme, floating WhatsApp.
 */

function witechCSS() {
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
        brand: { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a5f' },
      },
      animation: {
        'fade-in': 'fadeIn .4s ease-out',
        'slide-up': 'slideUp .5s cubic-bezier(.16,1,.3,1)',
        'slide-in-left': 'slideInLeft .3s cubic-bezier(.16,1,.3,1)',
        'scale-in': 'scaleIn .35s cubic-bezier(.16,1,.3,1)',
        'pulse-soft': 'pulseSoft 2s ease-in-out infinite',
      },
      keyframes: {
        fadeIn: { '0%': { opacity:'0' }, '100%': { opacity:'1' } },
        slideUp: { '0%': { opacity:'0', transform:'translateY(16px)' }, '100%': { opacity:'1', transform:'translateY(0)' } },
        slideInLeft: { '0%': { transform:'translateX(-100%)' }, '100%': { transform:'translateX(0)' } },
        scaleIn: { '0%': { opacity:'0', transform:'scale(.95)' }, '100%': { opacity:'1', transform:'scale(1)' } },
        pulseSoft: { '0%,100%': { opacity:'1' }, '50%': { opacity:'.7' } },
      },
    }
  }
}
</script>
<script>
// Apply dark mode before paint to prevent flash
(function(){if(localStorage.getItem('ipe-theme')==='dark')document.documentElement.classList.add('dark')})();
</script>
<style>
  body { font-family: 'Inter', system-ui, sans-serif; }
  .sidebar-scroll::-webkit-scrollbar { width: 4px; }
  .sidebar-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9px; }
  .dark .sidebar-scroll::-webkit-scrollbar-thumb { background: #475569; }
  .dark body, html.dark body { background-color: #020617; color: #e2e8f0; }
  .dark .dashboard-body { background-color: #020617; }
  /* Stagger children animations */
  .stagger > *:nth-child(1) { animation-delay: 0ms; }
  .stagger > *:nth-child(2) { animation-delay: 60ms; }
  .stagger > *:nth-child(3) { animation-delay: 120ms; }
  .stagger > *:nth-child(4) { animation-delay: 180ms; }
  .stagger > *:nth-child(5) { animation-delay: 240ms; }
  .stagger > *:nth-child(6) { animation-delay: 300ms; }
  .stagger > * { animation-fill-mode: both; }
</style>
<?php
}

function witechSidebar() {
?>
<!-- Sidebar Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/40 dark:bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity lg:hidden" onclick="document.getElementById('sidebar').classList.remove('open');this.classList.add('hidden');"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed top-0 left-0 w-64 h-screen bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-700/80 z-50 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-[cubic-bezier(.16,1,.3,1)] sidebar-scroll overflow-y-auto">

  <!-- Brand -->
  <div class="flex items-center gap-3 px-5 py-5 border-b border-slate-100 dark:border-slate-700/80">
    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white text-sm font-extrabold shadow-lg shadow-blue-500/20 flex-shrink-0">IP</div>
    <span class="text-base font-extrabold text-slate-800 dark:text-white tracking-tight">Instant<span class="text-blue-500">IPE</span></span>
  </div>

  <!-- Nav Sections -->
  <nav class="flex-1 px-3 py-4 space-y-5">
    <!-- Main -->
    <div>
      <p class="px-3 mb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Main</p>
      <a href="/dashboard/index.php" data-page="dashboard" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200 relative">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        <span>Dashboard</span>
      </a>
      <a href="/dashboard/wallet.php" data-page="wallet" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7H5a2 2 0 0 1 0-4h14"/><path d="M3 7v10a2 2 0 0 0 2 2h16V7"/><path d="M18 12a2 2 0 0 0 0 4h3v-4Z"/></svg>
        <span>Wallet</span>
      </a>
    </div>

    <!-- Services -->
    <div>
      <p class="px-3 mb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Services</p>
      <a href="/dashboard/nin-submission.php" data-page="nin" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
        <span>NIN Verification</span>
      </a>
      <a href="/dashboard/validation-submission.php" data-page="validation" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        <span>NIN Validation</span>
      </a>
      <a href="/dashboard/ipe-submission.php" data-page="ipe" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <span>IPE Clearance</span>
      </a>
      <a href="/dashboard/bvn-verification.php" data-page="bvn-verification" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>BVN Verification</span>
      </a>
      <a href="/dashboard/bvn-modification.php" data-page="bvn-modification" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
        <span>BVN Modification</span>
      </a>
      <a href="/dashboard/nin-modification.php" data-page="nin-modification" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
        <span>NIN Modification</span>
      </a>
      <a href="/dashboard/dob-attestation.php" data-page="dob-attestation" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/></svg>
        <span>DOB Attestation</span>
      </a>
      <a href="/dashboard/bvn-agent-onboarding.php" data-page="bvn-agent" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        <span>BVN Agent Onboarding</span>
      </a>
    </div>

    <!-- Account -->
    <div>
      <p class="px-3 mb-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Account</p>
      <a href="/dashboard/transactions.php" data-page="transactions" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
        <span>Transactions History</span>
      </a>
      <a href="/dashboard/results.php" data-page="results" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
        <span>Results</span>
      </a>
      <a href="/dashboard/profile.php" data-page="profile" class="nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200">
        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Profile</span>
      </a>
    </div>
  </nav>

  <!-- Footer -->
  <div class="px-3 py-3 border-t border-slate-100 dark:border-slate-700/80">
    <a href="/logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-slate-400 dark:text-slate-500 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 dark:hover:text-red-400 transition-all duration-200">
      <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span>Logout</span>
    </a>
  </div>
</aside>

<!-- Floating WhatsApp -->
<a href="https://wa.me/2349019991784" target="_blank" rel="noopener" title="WhatsApp Support"
   class="fixed bottom-6 right-6 z-[100] w-14 h-14 rounded-full bg-[#25d366] text-white flex items-center justify-center shadow-lg shadow-green-500/30 hover:scale-110 hover:shadow-xl hover:shadow-green-500/40 transition-all duration-300 animate-fade-in">
  <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor"><path d="M20.52 3.48A11.78 11.78 0 0 0 12.07 0C5.54 0 .2 5.34.2 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.32-1.73a11.82 11.82 0 0 0 5.75 1.46h.01c6.53 0 11.87-5.34 11.88-11.9a11.8 11.8 0 0 0-3.44-8.35Zm-8.45 18.26h-.01a9.8 9.8 0 0 1-5-1.37l-.36-.21-3.75 1.03 1-3.65-.23-.37a9.82 9.82 0 0 1-1.5-5.24C2.21 6.46 6.58 2.08 12.07 2.08a9.7 9.7 0 0 1 6.89 2.86 9.67 9.67 0 0 1 2.84 6.88c0 5.48-4.37 9.92-9.73 9.92Zm5.43-7.4c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.66.15-.2.3-.76.97-.93 1.17-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.37-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.44-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.66-1.58-.9-2.17-.24-.57-.48-.5-.66-.5h-.56c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.2 3.08c.15.2 2.1 3.2 5.08 4.48.71.3 1.27.49 1.7.63.72.23 1.38.2 1.9.12.58-.08 1.77-.72 2.02-1.41.25-.69.25-1.28.18-1.4-.08-.12-.27-.2-.57-.35Z"/></svg>
</a>
<?php
}

function witechTopbar($initials, $pageTitle = 'Dashboard') {
?>
<header class="sticky top-0 z-30 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-700/80">
  <div class="flex items-center justify-between px-4 lg:px-6 h-[60px]">
    <div class="flex items-center gap-3">
      <button id="menuBtn" class="lg:hidden w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 dark:text-slate-400 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 dark:hover:text-blue-400 transition-colors" title="Menu">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
      </button>
      <h1 class="text-base font-bold text-slate-800 dark:text-white"><?= htmlspecialchars($pageTitle) ?></h1>
    </div>
    <div class="flex items-center gap-2.5">
      <!-- Dark Mode Toggle -->
      <button id="themeToggle" class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-400 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-500 dark:hover:text-blue-400 hover:border-blue-200 dark:hover:border-blue-500/30 transition-all" title="Toggle dark mode">
        <!-- Sun icon (shown in dark mode) -->
        <svg class="w-[18px] h-[18px] hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <!-- Moon icon (shown in light mode) -->
        <svg class="w-[18px] h-[18px] block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      </button>
      <button class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-400 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-500 dark:hover:text-blue-400 hover:border-blue-200 dark:hover:border-blue-500/30 transition-all" title="Notifications">
        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a2 2 0 0 0 3.4 0"/></svg>
      </button>
      <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white text-xs font-bold shadow-md shadow-blue-500/20"><?= $initials ?></div>
    </div>
  </div>
</header>
<?php
}

function witechAlerts($flash, $errors = []) {
    if ($flash): ?>
    <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold animate-slide-up
      <?php if ($flash['type'] === 'error'): ?> bg-red-50 text-red-600 border border-red-100
      <?php elseif ($flash['type'] === 'success'): ?> bg-emerald-50 text-emerald-600 border border-emerald-100
      <?php elseif ($flash['type'] === 'warning'): ?> bg-amber-50 text-amber-600 border border-amber-100
      <?php else: ?> bg-blue-50 text-blue-600 border border-blue-100 <?php endif; ?>">
        <?= sanitize($flash['message']) ?>
    </div>
    <?php endif;
    if (!empty($errors)): foreach ($errors as $e): ?>
    <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold bg-red-50 text-red-600 border border-red-100 animate-slide-up"><?= sanitize($e) ?></div>
    <?php endforeach; endif;
}

function witechFooterJS() {
?>
<script>
(function(){
  var menuBtn = document.getElementById('menuBtn');
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebarOverlay');

  if (menuBtn) menuBtn.addEventListener('click', function() {
    sidebar.classList.toggle('open');
    sidebar.classList.toggle('translate-x-0');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
  });
  if (overlay) overlay.addEventListener('click', function() {
    sidebar.classList.remove('open','translate-x-0');
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
  });

  // Highlight active nav
  var path = window.location.pathname;
  function activateNav(el) {
    if (!el) return;
    el.classList.remove('text-slate-500','dark:text-slate-400');
    el.classList.add('bg-blue-50','dark:bg-blue-500/10','text-blue-600','dark:text-blue-400','font-semibold');
  }
  document.querySelectorAll('.nav-link[data-page]').forEach(function(item) {
    if (item.getAttribute('href') === path) activateNav(item);
  });
  if (!document.querySelector('.nav-link.bg-blue-50')) {
    activateNav(document.querySelector('.nav-link[href="/dashboard/index.php"]'));
  }

  // Close sidebar on nav click (mobile)
  document.querySelectorAll('.nav-link').forEach(function(item) {
    item.addEventListener('click', function() {
      if (window.innerWidth < 1024) {
        sidebar.classList.remove('open','translate-x-0');
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
      }
    });
  });

  // Auto-dismiss alerts
  document.querySelectorAll('[class*="alert"],.alert').forEach(function(a) {
    if (a.classList.contains('mb-4')) {
      setTimeout(function() {
        a.style.transition = 'opacity .4s, transform .4s';
        a.style.opacity = '0'; a.style.transform = 'translateY(-8px)';
        setTimeout(function() { a.remove(); }, 400);
      }, 5000);
    }
  });

  // Dark mode toggle
  var themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', function() {
      var html = document.documentElement;
      html.classList.toggle('dark');
      localStorage.setItem('ipe-theme', html.classList.contains('dark') ? 'dark' : 'light');
    });
  }
})();
</script>
<?php
}
