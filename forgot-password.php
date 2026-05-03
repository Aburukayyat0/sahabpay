<?php
require_once __DIR__ . '/includes/auth.php';
requireGuest();

$errors  = [];
$success = '';
$email   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($errors)) {
            $user = getUserByEmail($pdo, $email);
            if ($user) {
                $token = createPasswordResetToken($pdo, $email);
                sendPasswordResetEmail($email, $token);
            }
            // Always show success to prevent email enumeration
            $success = 'If an account with that email exists, we\'ve sent a password reset link. Please check your inbox and spam folder.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?= SITE_NAME ?></title>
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
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-blue-200/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-indigo-200/20 rounded-full blur-3xl"></div>
</div>

<div class="w-full max-w-md relative z-10 opacity-0 animate-fade-up">

    <!-- Card -->
    <div class="bg-white/80 backdrop-blur-xl rounded-3xl shadow-xl shadow-slate-200/50 border border-white/60 p-8 relative overflow-hidden">

        <!-- Blue accent line -->
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-500 via-blue-400 to-indigo-500"></div>

        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/25 mb-4">
                <svg class="w-7 h-7 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/><circle cx="12" cy="16" r="1"/></svg>
            </div>
            <h1 class="text-xl font-extrabold text-slate-800 tracking-tight">Forgot Password?</h1>
            <p class="mt-1.5 text-sm text-slate-400 font-medium">Enter your email and we'll send you a reset link</p>
        </div>

        <!-- Success Message -->
        <?php if ($success): ?>
        <div class="mb-5 flex items-start gap-2.5 bg-emerald-50 border border-emerald-100 rounded-xl px-4 py-3 animate-slide-down">
            <svg class="w-5 h-5 text-emerald-500 flex-shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span class="text-sm font-semibold text-emerald-700"><?= htmlspecialchars($success) ?></span>
        </div>
        <?php endif; ?>

        <!-- Error Messages -->
        <?php foreach ($errors as $error): ?>
        <div class="mb-3 flex items-start gap-2.5 bg-red-50 border border-red-100 rounded-xl px-4 py-3 animate-slide-down">
            <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span class="text-sm font-semibold text-red-600"><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endforeach; ?>

        <!-- Form -->
        <form method="POST" action="" class="space-y-4" id="forgotForm">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="email">Email address</label>
                <div class="relative">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-slate-300 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <input class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10"
                           type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="you@example.com" required autofocus>
                </div>
            </div>

            <button type="submit" id="submitBtn"
                    class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-xl hover:shadow-blue-500/30 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                <span id="btnText">Send Reset Link</span>
                <svg id="btnSpinner" class="hidden w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </button>
        </form>

        <!-- Back to login -->
        <div class="mt-6 text-center">
            <a href="/login.php" class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-500 hover:text-blue-600 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>
                Back to Login
            </a>
        </div>
    </div>

    <!-- Footer -->
    <p class="text-center text-xs text-slate-400 mt-6">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
</div>

<script>
document.getElementById('forgotForm').addEventListener('submit', function() {
    var btn = document.getElementById('submitBtn');
    btn.classList.add('opacity-80', 'pointer-events-none');
    document.getElementById('btnText').textContent = 'Sending…';
    document.getElementById('btnSpinner').classList.remove('hidden');
});
</script>
</body>
</html>
