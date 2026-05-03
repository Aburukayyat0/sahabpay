<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-ui.php';
requireAdmin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));

// ─── Stats Queries ──────────────────────────────────────────
$totalUsers       = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSubmissions = (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$pendingJobs      = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE status='pending'")->fetchColumn();
$completedJobs    = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE status='done'")->fetchColumn();
$totalRevenue     = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type='debit' AND status='success'")->fetchColumn();
$totalWalletBal   = (float)$pdo->query("SELECT COALESCE(SUM(balance),0) FROM wallets")->fetchColumn();
$todaySpent       = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type='debit' AND status='success' AND DATE(created_at)=CURDATE()")->fetchColumn();
$yesterdaySpent   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE type='debit' AND status='success' AND DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)")->fetchColumn();
$totalVerifications = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE job_type IN ('NIN_BASIC','NIN_REGULAR','NIN_STANDARD','NIN_PREMIUM','VNIN_SLIP','NIN_REGULAR_PHONE','NIN_STANDARD_PHONE','NIN_PREMIUM_PHONE')")->fetchColumn();

// Recent transactions
$recentTx = $pdo->query("SELECT t.*, u.full_name FROM wallet_transactions t LEFT JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC LIMIT 8")->fetchAll();

// Recent users
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Dashboard — <?= SITE_NAME ?></title>
<?php adminCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 min-h-screen flex">

<?php adminSidebar('dashboard'); ?>

<!-- Main -->
<div class="flex-1 lg:ml-[72px] flex flex-col min-h-screen">
  <?php adminTopbar($initials, 'Admin Dashboard', 'Platform overview & management'); ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1200px] w-full mx-auto">
    <?php adminAlerts($flash); ?>

    <!-- Welcome -->
    <div class="mb-6 animate-slide-up">
      <h2 class="text-xl font-extrabold text-slate-800 dark:text-white tracking-tight">Welcome back, <?= htmlspecialchars($firstName) ?>! 👋</h2>
      <p class="text-sm text-slate-400 dark:text-slate-500 mt-1">Here's what's happening on your platform today.</p>
    </div>

    <!-- Wallet + Revenue Banner -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 stagger">
      <!-- Total Wallet Balance -->
      <div class="relative overflow-hidden bg-gradient-to-br from-indigo-600 to-purple-600 rounded-2xl p-5 text-white shadow-lg shadow-indigo-500/20 animate-slide-up">
        <div class="absolute -top-8 -right-8 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
        <div class="relative z-10">
          <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
              <div class="w-9 h-9 rounded-xl bg-white/15 backdrop-blur flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
              </div>
              <span class="text-xs font-semibold text-white/70">Wallet Control</span>
            </div>
            <a href="/dashboard/wallet.php" class="text-[11px] font-bold text-white/50 hover:text-white transition-colors">View →</a>
          </div>
          <div class="text-2xl font-extrabold tracking-tight" data-counter="<?= $totalWalletBal ?>" data-prefix="₦" data-decimals="2">₦0.00</div>
          <p class="text-xs text-white/50 mt-1">Total users' wallet balance</p>
          <div class="flex gap-4 mt-4 pt-3 border-t border-white/10">
            <div>
              <div class="text-lg font-bold" data-counter="<?= $totalUsers ?>">0</div>
              <div class="text-[10px] text-white/50 font-medium">Users</div>
            </div>
            <div>
              <div class="text-lg font-bold" data-counter="<?= $totalSubmissions ?>">0</div>
              <div class="text-[10px] text-white/50 font-medium">Transactions</div>
            </div>
            <div>
              <div class="text-lg font-bold" data-counter="<?= $totalVerifications ?>">0</div>
              <div class="text-[10px] text-white/50 font-medium">Verifications</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Revenue Card -->
      <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm animate-slide-up">
        <div class="flex items-center justify-between mb-4">
          <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Revenue</span>
          <span class="text-[10px] font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 px-2 py-0.5 rounded-full">All Time</span>
        </div>
        <div class="text-2xl font-extrabold text-slate-800 dark:text-white tracking-tight" data-counter="<?= $totalRevenue ?>" data-prefix="₦" data-decimals="2">₦0.00</div>
        <p class="text-xs text-slate-400 mt-1"><span data-counter="<?= $totalVerifications ?>">0</span> total verifications</p>

        <div class="grid grid-cols-2 gap-3 mt-4">
          <div class="bg-amber-50 dark:bg-amber-500/10 rounded-xl px-3 py-2.5">
            <div class="text-sm font-bold text-amber-600 dark:text-amber-400" data-counter="<?= $todaySpent ?>" data-prefix="₦" data-decimals="2">₦0.00</div>
            <div class="text-[10px] text-amber-500/70 font-medium">Today's Spend</div>
          </div>
          <div class="bg-blue-50 dark:bg-blue-500/10 rounded-xl px-3 py-2.5">
            <div class="text-sm font-bold text-blue-600 dark:text-blue-400" data-counter="<?= $yesterdaySpent ?>" data-prefix="₦" data-decimals="2">₦0.00</div>
            <div class="text-[10px] text-blue-500/70 font-medium">Yesterday</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6 stagger">
      <!-- Users -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm animate-slide-up">
        <div class="flex items-center justify-between mb-2">
          <div class="w-9 h-9 rounded-lg bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center text-purple-500">
            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          </div>
          <span class="text-[10px] font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 px-1.5 py-0.5 rounded">Active</span>
        </div>
        <div class="text-xl font-extrabold text-slate-800 dark:text-white" data-counter="<?= $totalUsers ?>">0</div>
        <div class="text-[11px] text-slate-400 font-medium mt-0.5">Total Users</div>
      </div>

      <!-- Completed -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm animate-slide-up">
        <div class="flex items-center justify-between mb-2">
          <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-500">
            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </div>
          <span class="text-[10px] font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 px-1.5 py-0.5 rounded">Done</span>
        </div>
        <div class="text-xl font-extrabold text-slate-800 dark:text-white" data-counter="<?= $completedJobs ?>">0</div>
        <div class="text-[11px] text-slate-400 font-medium mt-0.5">Completed Jobs</div>
      </div>

      <!-- Pending -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm animate-slide-up">
        <div class="flex items-center justify-between mb-2">
          <div class="w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-500">
            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </div>
          <span class="text-[10px] font-bold text-amber-500 bg-amber-50 dark:bg-amber-500/10 px-1.5 py-0.5 rounded">Queue</span>
        </div>
        <div class="text-xl font-extrabold text-slate-800 dark:text-white" data-counter="<?= $pendingJobs ?>">0</div>
        <div class="text-[11px] text-slate-400 font-medium mt-0.5">Pending Jobs</div>
      </div>

      <!-- All Submissions -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm animate-slide-up">
        <div class="flex items-center justify-between mb-2">
          <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-500">
            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
          </div>
          <span class="text-[10px] font-bold text-blue-500 bg-blue-50 dark:bg-blue-500/10 px-1.5 py-0.5 rounded">All</span>
        </div>
        <div class="text-xl font-extrabold text-slate-800 dark:text-white" data-counter="<?= $totalSubmissions ?>">0</div>
        <div class="text-[11px] text-slate-400 font-medium mt-0.5">Total Submissions</div>
      </div>
    </div>

    <!-- Admin Services Grid -->
    <div class="mb-6 animate-slide-up">
      <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Admin Services</h3>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
        <a href="/admin/admin-users.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center mx-auto mb-2 text-blue-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Users</span>
        </a>

        <a href="/admin/pricing.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-cyan-50 dark:bg-cyan-500/10 flex items-center justify-center mx-auto mb-2 text-cyan-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Pricing</span>
        </a>

        <a href="/dashboard/admin-bulk.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 flex items-center justify-center mx-auto mb-2 text-indigo-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Bulk Jobs</span>
        </a>

        <a href="/dashboard/admin-bulk-validation.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center mx-auto mb-2 text-emerald-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Validation</span>
        </a>

        <a href="/dashboard/transactions.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center mx-auto mb-2 text-violet-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Transactions</span>
        </a>

        <a href="/dashboard/results.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-green-50 dark:bg-green-500/10 flex items-center justify-center mx-auto mb-2 text-green-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Reports</span>
        </a>

        <a href="/dashboard/ipe-submission.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-orange-50 dark:bg-orange-500/10 flex items-center justify-center mx-auto mb-2 text-orange-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Enroll</span>
        </a>

        <a href="/dashboard/wallet.php" class="group bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center shadow-sm hover:shadow-md hover:border-adm-200 dark:hover:border-adm-500/30 hover:-translate-y-0.5 transition-all">
          <div class="w-11 h-11 rounded-xl bg-pink-50 dark:bg-pink-500/10 flex items-center justify-center mx-auto mb-2 text-pink-500 group-hover:scale-110 transition-transform">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
          </div>
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Wallets</span>
        </a>
      </div>
    </div>

    <!-- Recent Activity Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 animate-slide-up">

      <!-- Recent Transactions (3/5 width) -->
      <div class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-800">
          <h3 class="text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Recent Transactions</h3>
          <a href="/dashboard/transactions.php" class="text-[11px] font-semibold text-adm-500 hover:text-adm-600 transition-colors">View All →</a>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-50 dark:bg-slate-800/50">
              <tr>
                <th class="px-4 py-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">User</th>
                <th class="px-4 py-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Type</th>
                <th class="px-4 py-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Amount</th>
                <th class="px-4 py-2 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Date</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
              <?php if (empty($recentTx)): ?>
              <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">No transactions yet.</td></tr>
              <?php else: foreach ($recentTx as $tx): ?>
              <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                <td class="px-4 py-2.5 text-xs font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap"><?= htmlspecialchars($tx['full_name'] ?? 'N/A') ?></td>
                <td class="px-4 py-2.5">
                  <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider
                    <?= $tx['type'] === 'credit' ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400' ?>">
                    <?= htmlspecialchars($tx['type']) ?>
                  </span>
                </td>
                <td class="px-4 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-300 tabular-nums">₦<?= number_format((float)$tx['amount'], 2) ?></td>
                <td class="px-4 py-2.5 text-[11px] text-slate-400"><?= date('M j, g:ia', strtotime($tx['created_at'])) ?></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Users (2/5 width) -->
      <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 dark:border-slate-800">
          <h3 class="text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">New Users</h3>
          <a href="/admin/admin-users.php" class="text-[11px] font-semibold text-adm-500 hover:text-adm-600 transition-colors">View All →</a>
        </div>
        <div class="divide-y divide-slate-50 dark:divide-slate-800">
          <?php if (empty($recentUsers)): ?>
          <div class="px-4 py-6 text-center text-xs text-slate-400">No users yet.</div>
          <?php else: foreach ($recentUsers as $ru):
            $ruInit = strtoupper(mb_substr($ru['full_name'], 0, 1));
          ?>
          <div class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0"><?= $ruInit ?></div>
            <div class="flex-1 min-w-0">
              <div class="text-xs font-semibold text-slate-700 dark:text-slate-300 truncate"><?= htmlspecialchars($ru['full_name']) ?></div>
              <div class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($ru['email']) ?></div>
            </div>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded
              <?= $ru['status'] === 'active' ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-500/10 text-red-500' ?>">
              <?= htmlspecialchars($ru['status']) ?>
            </span>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="text-center py-6 mt-4">
      <span class="text-[11px] text-slate-300 dark:text-slate-600 font-medium">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Admin Panel v1.0</span>
    </div>
  </main>
</div>

<?php adminFooterJS(); ?>

<script>
/* Animated counters */
(function(){
  var els = document.querySelectorAll('[data-counter]');
  function fmt(n, dec, prefix) {
    prefix = prefix || '';
    var d = parseInt(dec) || 0;
    var parts = n.toFixed(d).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return prefix + parts.join('.');
  }
  function animate(el) {
    var target = parseFloat(el.dataset.counter) || 0;
    var dec = el.dataset.decimals || '0';
    var prefix = el.dataset.prefix || '';
    var dur = 1000, start = null;
    function ease(t) { return t < .5 ? 4*t*t*t : 1 - Math.pow(-2*t+2,3)/2; }
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      el.textContent = fmt(target * ease(p), dec, prefix);
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var obs = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
      if (e.isIntersecting) { animate(e.target); obs.unobserve(e.target); }
    });
  }, { threshold: .2 });
  els.forEach(function(el) { obs.observe(el); });
})();
</script>
</body>
</html>
