<?php
if (!defined('INSTANTIPE')) define('INSTANTIPE', true);
require_once __DIR__ . '/../includes/auth.php';

if (isAdmin()) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if (!$admin || !password_verify($password, $admin['password'])) {
                $error = 'Invalid credentials.';
            } elseif ($admin['status'] !== 'active') {
                $error = 'Account suspended. Contact support.';
            } else {
                loginUser($admin);
                header('Location: /admin/index.php');
                exit;
            }
        }
    }
}
$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Login — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
      animation: {
        'fade-up': 'fadeUp .5s ease both',
        'fade-up-d': 'fadeUp .5s ease .15s both',
        'pulse-ring': 'pulseRing 2.5s ease-in-out infinite',
      },
      keyframes: {
        fadeUp: { '0%': { opacity:'0', transform:'translateY(16px)' }, '100%': { opacity:'1', transform:'translateY(0)' } },
        pulseRing: { '0%,100%': { boxShadow:'0 0 0 0 rgba(255,255,255,.15)' }, '50%': { boxShadow:'0 0 0 16px rgba(255,255,255,0)' } },
        floatDot: { '0%,100%': { transform:'translateY(0) scale(1)', opacity:'.3' }, '50%': { transform:'translateY(-12px) scale(1.2)', opacity:'.7' } },
      },
    }
  }
}
</script>
<style>
  body { font-family: 'Inter', system-ui, sans-serif; }
  .dot { animation: floatDot var(--dur, 4s) ease-in-out infinite var(--del, 0s); }
  @keyframes floatDot { 0%,100%{transform:translateY(0) scale(1);opacity:.3} 50%{transform:translateY(-12px) scale(1.2);opacity:.7} }
</style>
</head>
<body class="min-h-screen bg-slate-50 flex flex-col">

<!-- Hero -->
<div class="relative overflow-hidden bg-gradient-to-br from-indigo-950 via-indigo-700 to-purple-500 px-6 pt-10 pb-20 text-center animate-fade-up flex-shrink-0">
  <!-- Decorative blobs -->
  <div class="absolute -top-20 -right-16 w-72 h-72 bg-white/[.06] rounded-full blur-2xl pointer-events-none"></div>
  <div class="absolute -bottom-16 -left-10 w-56 h-56 bg-white/[.04] rounded-full blur-2xl pointer-events-none"></div>
  <!-- Floating dots -->
  <div class="absolute w-1.5 h-1.5 bg-white/20 rounded-full top-[30%] left-[12%] dot" style="--dur:4s"></div>
  <div class="absolute w-2 h-2 bg-white/20 rounded-full top-[50%] right-[15%] dot" style="--dur:5s;--del:.5s"></div>
  <div class="absolute w-1 h-1 bg-white/20 rounded-full top-[65%] left-[25%] dot" style="--dur:3.5s;--del:1s"></div>
  <div class="absolute w-2.5 h-2.5 bg-white/20 rounded-full top-[25%] right-[30%] dot" style="--dur:6s;--del:1.5s"></div>

  <!-- Shield icon -->
  <div class="relative z-10 mb-5 inline-flex items-center justify-center w-[72px] h-[72px] rounded-full bg-white/[.12] backdrop-blur border-2 border-white/[.15] animate-pulse-ring">
    <svg class="w-8 h-8 text-white/90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
  </div>

  <!-- Logo -->
  <div class="relative z-10 inline-flex items-center gap-2.5 mb-5">
    <div class="w-11 h-11 rounded-[14px] bg-white/20 backdrop-blur border border-white/15 flex items-center justify-center">
      <span class="text-white text-xs font-extrabold">Wi</span>
    </div>
    <span class="text-white text-lg font-extrabold tracking-tight">InstantIPE</span>
  </div>

  <h1 class="relative z-10 text-white text-2xl font-extrabold tracking-tight mb-1">Admin Access</h1>
  <p class="relative z-10 text-white/50 text-sm font-medium">Sign in to manage your platform</p>
</div>

<!-- Login Card -->
<div class="flex-1 px-4 -mt-12 relative z-10 animate-fade-up-d">
  <div class="bg-white rounded-3xl p-7 shadow-xl shadow-indigo-900/10 max-w-[400px] mx-auto">
    <h2 class="text-center text-lg font-extrabold text-slate-800 mb-1 tracking-tight">Welcome Back</h2>
    <p class="text-center text-xs text-slate-400 font-medium mb-6">Enter your admin credentials</p>

    <?php if ($error): ?>
    <div class="flex items-center gap-2 bg-red-50 border border-red-100 rounded-xl px-3.5 py-3 mb-4 text-xs font-semibold text-red-500">
      <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off" id="loginForm">
      <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

      <div class="mb-3.5">
        <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Email Address</label>
        <div class="relative">
          <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-slate-300 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          <input type="email" name="email" required placeholder="admin@instantipe.com.ng"
                 class="w-full pl-11 pr-4 py-3.5 border-[1.5px] border-slate-200 rounded-xl bg-slate-50 text-sm font-medium text-slate-800 placeholder-slate-300 outline-none focus:border-indigo-500 focus:bg-white focus:ring-[3px] focus:ring-indigo-500/10 transition-all"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-5">
        <div class="flex items-center justify-between mb-1.5">
          <label class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Password</label>
          <a href="/forgot-password.php" class="text-[11px] font-semibold text-indigo-500 hover:text-indigo-600 transition-colors">Forgot password?</a>
        </div>
        <div class="relative">
          <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-slate-300 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input type="password" name="password" required id="passField" placeholder="••••••••"
                 class="w-full pl-11 pr-11 py-3.5 border-[1.5px] border-slate-200 rounded-xl bg-slate-50 text-sm font-medium text-slate-800 placeholder-slate-300 outline-none focus:border-indigo-500 focus:bg-white focus:ring-[3px] focus:ring-indigo-500/10 transition-all">
          <button type="button" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-300 hover:text-slate-500 transition-colors p-0.5" onclick="var f=document.getElementById('passField');f.type=f.type==='password'?'text':'password'">
            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" id="submitBtn"
              class="w-full py-3.5 rounded-[14px] bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-sm font-bold flex items-center justify-center gap-2 shadow-lg shadow-indigo-500/25 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-500/30 active:translate-y-0 transition-all">
        <span id="btnText">Sign In</span>
        <svg id="btnSpinner" class="hidden w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
      </button>
    </form>

    <p class="text-center mt-5">
      <a href="/dashboard/index.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 hover:underline transition-colors">&larr; Back to User Dashboard</a>
    </p>
  </div>
</div>

<div class="text-center py-5">
  <span class="text-[11px] text-slate-300 font-medium">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Admin Panel.</span>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function() {
  var btn = document.getElementById('submitBtn');
  btn.classList.add('opacity-80', 'pointer-events-none');
  document.getElementById('btnText').textContent = 'Signing in…';
  document.getElementById('btnSpinner').classList.remove('hidden');
});
</script>
</body>
</html>
