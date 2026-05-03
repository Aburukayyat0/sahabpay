<?php
require_once __DIR__ . '/includes/auth.php';
requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($fullName) || strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
        if (empty($phone) || !preg_match('/^0[789]\d{9}$/', $phone)) $errors[] = 'A valid Nigerian phone number is required (e.g. 08012345678).';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            if (getUserByEmail($pdo, $email)) $errors[] = 'An account with this email already exists.';
            if (getUserByPhone($pdo, $phone)) $errors[] = 'An account with this phone number already exists.';
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)');
                $stmt->execute([$fullName, $email, $phone, $hashedPassword]);
                $userId = (int) $pdo->lastInsertId();
                createWallet($pdo, $userId);
                $pdo->commit();
                createKatPayVirtualAccount($pdo, $userId, $fullName, $email, $phone);
                $user = getUserById($pdo, $userId);
                loginUser($user);
                redirectWithMessage('/dashboard/index.php', 'Welcome to InstantIPE! Your account has been created successfully.', 'success');
            } catch (\Exception $e) {
                $pdo->rollBack();
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= SITE_NAME ?></title>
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
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50/30 to-slate-100 flex items-center justify-center p-4 py-8">

<div class="fixed inset-0 overflow-hidden pointer-events-none">
  <div class="absolute -top-40 -right-40 w-80 h-80 bg-blue-400/10 rounded-full blur-3xl"></div>
  <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl"></div>
</div>

<div class="w-full max-w-[420px] relative z-10 animate-fade-up">
    <div class="text-center mb-5">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 text-white text-lg font-extrabold shadow-lg shadow-blue-500/25 mb-3">IP</div>
        <div class="text-xl font-extrabold text-slate-800 tracking-tight">Instant<span class="text-blue-500">IPE</span></div>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-xl shadow-black/5 border border-slate-200/60">
        <h1 class="text-lg font-bold text-slate-800 text-center mb-1">Create your account</h1>
        <p class="text-sm text-slate-500 text-center mb-5">Get started with identity verification</p>

        <?php if (!empty($errors)): ?>
        <div class="mb-4 px-4 py-3 rounded-xl text-sm font-semibold bg-red-50 text-red-600 border border-red-100 animate-slide-down">
            <ul class="list-disc pl-4 space-y-1"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-3.5">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="full_name">Full Name</label>
                <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="text" id="full_name" name="full_name" value="<?= sanitize($_POST['full_name'] ?? '') ?>" placeholder="John Doe" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="email">Email Address</label>
                <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="email" id="email" name="email" value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="you@example.com" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="phone">Phone Number</label>
                <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="tel" id="phone" name="phone" value="<?= sanitize($_POST['phone'] ?? '') ?>" placeholder="08012345678" maxlength="11" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="password">Password</label>
                    <div class="relative">
                        <input class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 pr-9" type="password" id="password" name="password" placeholder="Min 8 chars" required>
                        <button type="button" onclick="togglePw('password')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="flex gap-1 mt-1.5" id="strengthBar"><span class="flex-1 h-[3px] rounded bg-slate-200 transition-colors"></span><span class="flex-1 h-[3px] rounded bg-slate-200 transition-colors"></span><span class="flex-1 h-[3px] rounded bg-slate-200 transition-colors"></span><span class="flex-1 h-[3px] rounded bg-slate-200 transition-colors"></span></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="confirm_password">Confirm</label>
                    <div class="relative">
                        <input class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 pr-9" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter" required>
                        <button type="button" onclick="togglePw('confirm_password')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-start gap-2.5 pt-1">
                <input type="checkbox" id="terms" required class="w-4 h-4 mt-0.5 rounded border-slate-300 text-blue-500 accent-blue-500 flex-shrink-0">
                <label for="terms" class="text-xs text-slate-500 leading-relaxed">I agree to the <a href="#" class="text-blue-500 font-semibold hover:text-blue-600">Terms of Service</a> and <a href="#" class="text-blue-500 font-semibold hover:text-blue-600">Privacy Policy</a></label>
            </div>

            <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:shadow-blue-500/30 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                Create Account
            </button>
        </form>
    </div>

    <p class="text-center mt-5 text-sm text-slate-500">
        Already have an account? <a href="/login.php" class="text-blue-500 font-semibold hover:text-blue-600 transition-colors">Sign in</a>
    </p>
</div>

<script>
function togglePw(id){var i=document.getElementById(id);i.type=i.type==='password'?'text':'password'}
(function(){
    var pw=document.getElementById('password'),bars=document.querySelectorAll('#strengthBar span');
    var colors=['#EF4444','#F59E0B','#3B82F6','#10B981'];
    pw.addEventListener('input',function(){
        var v=this.value,s=0;
        if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
        bars.forEach(function(b,i){b.style.background=i<s?colors[Math.min(s-1,3)]:'#e2e8f0'});
    });
})();
</script>
</body>
</html>
