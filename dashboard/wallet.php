<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$va     = getVirtualAccountByUserId($pdo, $userId);
$transactions = getWalletTransactions($pdo, $userId, 50);

$flash = getFlashMessage();
$nameParts = explode(' ', $user['full_name']);
$initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Wallet'); ?>
    <div class="p-4 lg:p-6 max-w-[920px]">
    <?php witechAlerts($flash); ?>

    <!-- Balance Card -->
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-2xl p-6 mb-5 text-white shadow-lg shadow-blue-500/20 animate-slide-up">
        <p class="text-blue-100 text-xs font-semibold uppercase tracking-wider mb-1">Current Balance</p>
        <h2 class="text-3xl font-extrabold tracking-tight">&#8358;<?= number_format((float)($wallet['balance'] ?? 0), 2) ?></h2>
    </div>

    <!-- Virtual Account Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 mb-5 animate-slide-up" style="animation-delay:60ms;animation-fill-mode:both">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-500">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </div>
            <h3 class="text-sm font-bold text-slate-800">PalmPay Virtual Account</h3>
        </div>
        <?php if ($va && $va['status'] === 'active'): ?>
        <div class="space-y-3">
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                <div><p class="text-[10px] font-semibold text-slate-400 uppercase">Account Name</p><p class="text-sm font-bold text-slate-800"><?= sanitize($va['account_name'] ?? 'N/A') ?></p></div>
                <button onclick="copyText('<?= sanitize($va['account_name'] ?? '') ?>')" class="px-3 py-1.5 text-xs font-semibold text-blue-500 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">Copy</button>
            </div>
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                <div><p class="text-[10px] font-semibold text-slate-400 uppercase">Account Number</p><p class="text-sm font-bold text-slate-800"><?= sanitize($va['account_number'] ?? 'N/A') ?></p></div>
                <button onclick="copyText('<?= sanitize($va['account_number'] ?? '') ?>')" class="px-3 py-1.5 text-xs font-semibold text-blue-500 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">Copy</button>
            </div>
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                <div><p class="text-[10px] font-semibold text-slate-400 uppercase">Bank</p><p class="text-sm font-bold text-slate-800"><?= sanitize($va['bank_name'] ?? 'PalmPay') ?></p></div>
            </div>
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                <div><p class="text-[10px] font-semibold text-slate-400 uppercase">Status</p><span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-600 text-xs font-bold"><?= ucfirst(sanitize($va['status'])) ?></span></div>
            </div>
        </div>
        <div class="mt-4 px-4 py-3 bg-blue-50 rounded-xl text-xs text-blue-600 font-medium">
            Transfer to this PalmPay account to fund your wallet automatically.
        </div>
        <?php else: ?>
        <div class="px-4 py-3 bg-amber-50 rounded-xl text-sm text-amber-600 font-medium border border-amber-100">
            Your virtual account is still being set up. Please check back shortly or contact support.
        </div>
        <?php endif; ?>
    </div>

    <!-- Transactions -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm animate-slide-up" style="animation-delay:120ms;animation-fill-mode:both">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Wallet Transactions</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Amount</th>
                        <th class="px-3 py-3 hidden sm:table-cell">Narration</th>
                        <th class="px-3 py-3 hidden md:table-cell">Balance After</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($transactions)): ?>
                    <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400 text-sm">No transactions yet.</td></tr>
                    <?php else: foreach ($transactions as $tx): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3 font-medium text-slate-700 text-xs"><?= sanitize($tx['reference']) ?></td>
                        <td class="px-3 py-3">
                            <span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold uppercase <?= $tx['type'] === 'credit' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?>"><?= ucfirst(sanitize($tx['type'])) ?></span>
                        </td>
                        <td class="px-3 py-3 font-semibold text-slate-800 text-xs">&#8358;<?= number_format((float)$tx['amount'], 2) ?></td>
                        <td class="px-3 py-3 text-slate-500 text-xs hidden sm:table-cell max-w-[150px] truncate"><?= sanitize($tx['narration'] ?? '-') ?></td>
                        <td class="px-3 py-3 text-slate-600 text-xs hidden md:table-cell">&#8358;<?= number_format((float)$tx['closing_balance'], 2) ?></td>
                        <td class="px-3 py-3">
                            <span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold <?= $tx['status'] === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' ?>"><?= ucfirst(sanitize($tx['status'])) ?></span>
                        </td>
                        <td class="px-3 py-3 text-slate-500 text-xs whitespace-nowrap"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    </div>
  </main>
</div>
<?php witechFooterJS(); ?>
<script>
function copyText(t){navigator.clipboard.writeText(t).then(function(){var b=event.target;b.textContent='Copied!';setTimeout(function(){b.textContent='Copy'},1500)})}
</script>
</body>
</html>
