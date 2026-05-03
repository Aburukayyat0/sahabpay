<?php
require_once __DIR__ . '/includes/auth.php';

$contactErrors = [];
$contactSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $contactErrors[] = 'Invalid form submission.';
    } else {
        $name    = sanitize($_POST['name'] ?? '');
        $email   = sanitize($_POST['email'] ?? '');
        $subject = sanitize($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name)) $contactErrors[] = 'Name is required.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $contactErrors[] = 'Valid email is required.';
        if (empty($subject)) $contactErrors[] = 'Subject is required.';
        if (empty($message)) $contactErrors[] = 'Message is required.';

        if (empty($contactErrors)) {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $subject, $message]);
            $contactSuccess = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
      theme: { extend: { fontFamily: { sans: ['Inter','system-ui','sans-serif'] } } }
    }
    </script>
    <style>body{font-family:'Inter',system-ui,sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-50">

<!-- Navbar -->
<nav class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200/80">
  <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="text-lg font-extrabold text-slate-800 tracking-tight">Instant<span class="text-blue-500">IPE</span></a>
    <div class="flex items-center gap-4">
      <a href="/services.php" class="text-sm font-medium text-slate-500 hover:text-blue-600 transition-colors">Services</a>
      <a href="/contact.php" class="text-sm font-semibold text-blue-600">Contact</a>
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="/dashboard/index.php" class="text-sm font-medium text-slate-500 hover:text-blue-600 transition-colors">Dashboard</a>
      <?php else: ?>
        <a href="/login.php" class="px-4 py-2 text-sm font-semibold text-blue-600 border border-blue-200 rounded-xl hover:bg-blue-50 transition-all">Login</a>
        <a href="/register.php" class="px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg hover:-translate-y-0.5 transition-all">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Hero -->
<div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white py-16">
  <div class="max-w-5xl mx-auto px-4 text-center">
    <h1 class="text-3xl font-extrabold mb-3">Contact Us</h1>
    <p class="text-blue-100 text-base max-w-md mx-auto">We'd love to hear from you. Reach out with any questions or feedback.</p>
  </div>
</div>

<div class="max-w-5xl mx-auto px-4 py-10">
    <?php if ($contactSuccess): ?>
    <div class="mb-6 px-5 py-4 rounded-xl text-sm font-semibold bg-emerald-50 text-emerald-600 border border-emerald-100">Thank you! Your message has been sent. We will respond shortly.</div>
    <?php endif; ?>
    <?php if (!empty($contactErrors)): ?>
    <div class="mb-6 px-5 py-4 rounded-xl text-sm font-semibold bg-red-50 text-red-600 border border-red-100">
        <ul class="list-disc pl-4 space-y-1"><?php foreach ($contactErrors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-5 gap-8">
        <!-- Form -->
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800 mb-5">Send Us a Message</h2>
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="name">Full Name</label>
                    <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/10 transition-all" type="text" id="name" name="name" value="<?= sanitize($_POST['name'] ?? '') ?>" placeholder="Your name" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="email">Email</label>
                    <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/10 transition-all" type="email" id="email" name="email" value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="you@example.com" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="subject">Subject</label>
                    <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/10 transition-all" type="text" id="subject" name="subject" value="<?= sanitize($_POST['subject'] ?? '') ?>" placeholder="Subject" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="message">Message</label>
                    <textarea class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/10 transition-all resize-none" id="message" name="message" rows="5" placeholder="Type your message..." required><?= sanitize($_POST['message'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all">Send Message</button>
            </form>
        </div>

        <!-- Info -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400">Email</p>
                        <p class="text-sm font-bold text-slate-800">support@instantipe.com.ng</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400">Phone</p>
                        <p class="text-sm font-bold text-slate-800">+234 901 999 1784</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400">Address</p>
                        <p class="text-sm font-bold text-slate-800">Lagos, Nigeria</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400">Business Hours</p>
                        <p class="text-sm font-bold text-slate-800">Mon-Fri: 8AM-6PM</p>
                        <p class="text-xs text-slate-500">Sat: 9AM-2PM</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="border-t border-slate-200/80 mt-10 py-8">
  <div class="max-w-5xl mx-auto px-4 text-center">
    <p class="text-sm text-slate-400">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
  </div>
</footer>

</body>
</html>
