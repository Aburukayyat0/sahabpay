<?php
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?= SITE_NAME ?></title>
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
    <!-- Mobile hamburger -->
    <button id="mobileMenuBtn" class="sm:hidden w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 hover:bg-blue-50 hover:text-blue-600 transition-colors">
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
    </button>
    <!-- Desktop nav -->
    <div id="navLinks" class="hidden sm:flex items-center gap-4">
      <a href="/services.php" class="text-sm font-semibold text-blue-600">Services</a>
      <a href="/contact.php" class="text-sm font-medium text-slate-500 hover:text-blue-600 transition-colors">Contact</a>
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="/dashboard/index.php" class="text-sm font-medium text-slate-500 hover:text-blue-600 transition-colors">Dashboard</a>
      <?php else: ?>
        <a href="/login.php" class="px-4 py-2 text-sm font-semibold text-blue-600 border border-blue-200 rounded-xl hover:bg-blue-50 transition-all">Login</a>
        <a href="/register.php" class="px-4 py-2 text-sm font-semibold text-white bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg hover:-translate-y-0.5 transition-all">Register</a>
      <?php endif; ?>
    </div>
  </div>
  <!-- Mobile dropdown -->
  <div id="mobileMenu" class="hidden sm:hidden border-t border-slate-100 px-4 pb-3 pt-2 space-y-2">
    <a href="/services.php" class="block text-sm font-semibold text-blue-600 py-2">Services</a>
    <a href="/contact.php" class="block text-sm font-medium text-slate-500 hover:text-blue-600 py-2">Contact</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="/dashboard/index.php" class="block text-sm font-medium text-slate-500 hover:text-blue-600 py-2">Dashboard</a>
    <?php else: ?>
      <a href="/login.php" class="block text-sm font-semibold text-blue-600 py-2">Login</a>
      <a href="/register.php" class="block text-sm font-semibold text-white bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl text-center py-2.5">Register</a>
    <?php endif; ?>
  </div>
  </div>
</nav>

<!-- Hero -->
<div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white py-16">
  <div class="max-w-5xl mx-auto px-4 text-center">
    <h1 class="text-3xl font-extrabold mb-3">Our Services</h1>
    <p class="text-blue-100 text-base max-w-lg mx-auto">Fast, reliable identity verification and document processing services across Nigeria.</p>
  </div>
</div>

<div class="max-w-5xl mx-auto px-4 py-10 space-y-12">

    <!-- NIN by NIN -->
    <section>
        <div class="text-center mb-6">
            <h2 class="text-xl font-bold text-slate-800 mb-1">NIN Verification Services</h2>
            <p class="text-sm text-slate-500">Retrieve NIN slips instantly by NIN number or phone number.</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php
            $ninServices = [
                ['Basic NIN Slip', 'Basic NIN slip retrieval with essential identity information.', 500, 'NIN'],
                ['Regular NIN Slip', 'Regular NIN slip with detailed personal information and photo.', 1000, 'NIN'],
                ['Standard NIN Slip', 'Standard NIN slip with comprehensive identity details.', 1500, 'NIN'],
                ['Premium NIN Slip', 'Premium NIN slip with full details, photo, and complete data.', 2500, 'NIN'],
                ['vNIN Slip', 'Virtual NIN slip generation for digital verification.', 1500, 'NIN'],
            ];
            foreach ($ninServices as $s): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
                <span class="inline-block px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 text-[10px] font-bold uppercase tracking-wide mb-3">Search by <?= $s[3] ?></span>
                <h3 class="text-sm font-bold text-slate-800 mb-1.5"><?= $s[0] ?></h3>
                <p class="text-xs text-slate-500 mb-3 leading-relaxed"><?= $s[1] ?></p>
                <div class="text-lg font-extrabold text-slate-800 mb-3">&#8358;<?= number_format($s[2]) ?> <span class="text-xs font-medium text-slate-400">/ slip</span></div>
                <a href="/dashboard/nin-submission.php" class="block text-center py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-500/20 hover:shadow-lg transition-all">Get Slip</a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- NIN by Phone -->
    <section>
        <div class="text-center mb-6">
            <h2 class="text-xl font-bold text-slate-800 mb-1">NIN by Phone Number</h2>
            <p class="text-sm text-slate-500">Retrieve NIN slips using a phone number linked to the NIN.</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php
            $phoneServices = [
                ['Regular Slip (Phone)', 'Regular NIN slip retrieved via phone number lookup.', 1200],
                ['Standard Slip (Phone)', 'Standard NIN slip retrieved via phone number lookup.', 1800],
                ['Premium Slip (Phone)', 'Premium NIN slip with full details via phone number.', 3000],
            ];
            foreach ($phoneServices as $s): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
                <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-600 text-[10px] font-bold uppercase tracking-wide mb-3">Search by Phone</span>
                <h3 class="text-sm font-bold text-slate-800 mb-1.5"><?= $s[0] ?></h3>
                <p class="text-xs text-slate-500 mb-3 leading-relaxed"><?= $s[1] ?></p>
                <div class="text-lg font-extrabold text-slate-800 mb-3">&#8358;<?= number_format($s[2]) ?> <span class="text-xs font-medium text-slate-400">/ slip</span></div>
                <a href="/dashboard/nin-submission.php" class="block text-center py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-500/20 hover:shadow-lg transition-all">Get Slip</a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Other Services -->
    <section>
        <div class="text-center mb-6">
            <h2 class="text-xl font-bold text-slate-800 mb-1">Other Services</h2>
            <p class="text-sm text-slate-500">Additional identity verification and clearance services.</p>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center text-amber-500 mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1.5">IPE Clearance</h3>
                <p class="text-xs text-slate-500 mb-3 leading-relaxed">Individual Pre-Employment clearance processing. Submit NIN, tracking ID, and personal details for background clearance.</p>
                <div class="text-lg font-extrabold text-slate-800 mb-3">&#8358;1,500 <span class="text-xs font-medium text-slate-400">/ request</span></div>
                <a href="/dashboard/ipe-submission.php" class="block text-center py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-500/20 hover:shadow-lg transition-all">Submit IPE</a>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center text-purple-500 mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1.5">Document Validation</h3>
                <p class="text-xs text-slate-500 mb-3 leading-relaxed">Demographic, biometric, and full document validation services. Verify identity documents quickly and accurately.</p>
                <div class="text-lg font-extrabold text-slate-800 mb-3">&#8358;2,000 <span class="text-xs font-medium text-slate-400">/ request</span></div>
                <a href="/dashboard/validation-submission.php" class="block text-center py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-500/20 hover:shadow-lg transition-all">Submit Validation</a>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl p-8 text-center text-white shadow-xl shadow-blue-500/20">
        <h2 class="text-xl font-extrabold mb-2">Start Verifying Today</h2>
        <p class="text-blue-100 text-sm mb-5">Create your free account and get access to all verification services instantly.</p>
        <a href="/register.php" class="inline-block px-6 py-3 bg-white text-blue-600 rounded-xl text-sm font-bold shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all">Get Started</a>
    </section>
</div>

<!-- Footer -->
<footer class="border-t border-slate-200/80 mt-4 py-8">
  <div class="max-w-5xl mx-auto px-4 text-center">
    <p class="text-sm text-slate-400">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
  </div>
</footer>

<script>
document.getElementById('mobileMenuBtn').addEventListener('click', function() {
  document.getElementById('mobileMenu').classList.toggle('hidden');
});
</script>
</body>
</html>
