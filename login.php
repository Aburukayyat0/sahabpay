<?php
require_once __DIR__ . '/includes/auth.php';
requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }
        if (empty($password)) {
            $errors[] = 'Password is required.';
        }

        if (empty($errors)) {
            $user = getUserByEmail($pdo, $email);
            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $errors[] = 'Your account has been suspended. Please contact support.';
            } else {
                loginUser($user);
                header('Location: /dashboard/index.php');
                exit;
            }
        }
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
          animation: {
            'fade-up': 'fadeUp .6s cubic-bezier(.16,1,.3,1) forwards',
            'slide-down': 'slideDown .4s ease-out forwards',
          },
          keyframes: {
            fadeUp: { '0%': { opacity:'0', transform:'translateY(20px)' }, '100%': { opacity:'1', transform:'translateY(0)' } },
            slideDown: { '0%': { opacity:'0', transform:'translateY(-8px)' }, '100%': { opacity:'1', transform:'translateY(0)' } },
          }
        }
      }
    }
    </script>
    <style>body{font-family:'Inter',system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50/30 to-slate-100 flex items-center justify-center p-4">

<!-- Background decoration -->
<div class="fixed inset-0 overflow-hidden pointer-events-none">
  <div class="absolute -top-40 -right-40 w-80 h-80 bg-blue-400/10 rounded-full blur-3xl"></div>
  <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl"></div>
</div>

<div class="w-full max-w-[400px] relative z-10 animate-fade-up">
    <!-- Logo -->
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 text-white text-lg font-extrabold shadow-lg shadow-blue-500/25 mb-3">IP</div>
        <div class="text-xl font-extrabold text-slate-800 tracking-tight">Instant<span class="text-blue-500">IPE</span></div>
    </div>

    <!-- Card -->
    <div class="bg-white rounded-2xl p-7 shadow-xl shadow-black/5 border border-slate-200/60">
        <h1 class="text-lg font-bold text-slate-800 text-center mb-1">Welcome back</h1>
        <p class="text-sm text-slate-500 text-center mb-6">Sign in to your account to continue</p>

        <?php if ($flash): ?>
        <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold animate-slide-down
          <?php if ($flash['type'] === 'error'): ?> bg-red-50 text-red-600 border border-red-100
          <?php elseif ($flash['type'] === 'success'): ?> bg-emerald-50 text-emerald-600 border border-emerald-100
          <?php else: ?> bg-blue-50 text-blue-600 border border-blue-100 <?php endif; ?>">
            <?= sanitize($flash['message']) ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold bg-red-50 text-red-600 border border-red-100 animate-slide-down">
            <ul class="list-disc pl-4 space-y-1"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="email">Email address</label>
                <input class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="email" id="email" name="email" value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="you@example.com" required autofocus>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-slate-700" for="password">Password</label>
                    <a href="/forgot-password.php" class="text-xs text-blue-500 font-medium hover:text-blue-600 transition-colors">Forgot password?</a>
                </div>
                <div class="relative">
                    <input class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 pr-11" type="password" id="password" name="password" placeholder="Enter your password" required>
                    <button type="button" id="eyeBtn" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors" aria-label="Show password">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <input type="checkbox" id="remember" class="w-4 h-4 rounded border-slate-300 text-blue-500 focus:ring-blue-500/20 accent-blue-500">
                <label for="remember" class="text-xs text-slate-500 font-medium cursor-pointer">Remember me</label>
            </div>

            <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:shadow-blue-500/30 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                Sign In
            </button>
        </form>
    </div>

    <!-- Footer -->
    <p class="text-center mt-5 text-sm text-slate-500">
        Don't have an account? <a href="/register.php" class="text-blue-500 font-semibold hover:text-blue-600 transition-colors">Sign up</a>
    </p>

    <!-- Trust strip -->
    <div class="flex items-center justify-center gap-5 mt-5">
        <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium">
            <svg class="w-3.5 h-3.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Secured
        </div>
        <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium">
            <svg class="w-3.5 h-3.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Verified
        </div>
        <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium">
            <svg class="w-3.5 h-3.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Encrypted
        </div>
    </div>
</div>

<script>
(function(){
    var eye=document.getElementById('eyeBtn'),pw=document.getElementById('password');
    if(eye)eye.addEventListener('click',function(){pw.type=pw.type==='password'?'text':'password'});
    document.querySelectorAll('[class*="bg-red-50"],[class*="bg-emerald-50"],[class*="bg-blue-50"]').forEach(function(a){
        setTimeout(function(){a.style.transition='opacity .4s,transform .4s';a.style.opacity='0';a.style.transform='translateY(-8px)';setTimeout(function(){a.remove()},400)},5000);
    });
})();
</script>
</body>
</html>
