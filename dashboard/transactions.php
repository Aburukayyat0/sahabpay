<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$transactions = getWalletTransactions($pdo, $userId, 100);
$submissions  = getUserSubmissions($pdo, $userId, 100);

$flash = getFlashMessage();
$nameParts = explode(' ', $user['full_name']);
$initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Transactions'); ?>
    <div class="p-4 lg:p-6 max-w-[920px]">
    <?php witechAlerts($flash); ?>

    <!-- Wallet Transactions -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm mb-6 animate-slide-up">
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
                        <th class="px-3 py-3 hidden md:table-cell">Opening</th>
                        <th class="px-3 py-3 hidden md:table-cell">Closing</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($transactions)): ?>
                    <tr><td colspan="8" class="px-5 py-8 text-center text-slate-400 text-sm">No wallet transactions yet.</td></tr>
                    <?php else: foreach ($transactions as $tx): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3 font-medium text-slate-700 text-xs"><?= sanitize($tx['reference']) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold uppercase <?= $tx['type'] === 'credit' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?>"><?= ucfirst(sanitize($tx['type'])) ?></span></td>
                        <td class="px-3 py-3 font-semibold text-slate-800 text-xs">&#8358;<?= number_format((float)$tx['amount'], 2) ?></td>
                        <td class="px-3 py-3 text-slate-500 text-xs hidden sm:table-cell max-w-[150px] truncate"><?= sanitize($tx['narration'] ?? '-') ?></td>
                        <td class="px-3 py-3 text-slate-600 text-xs hidden md:table-cell">&#8358;<?= number_format((float)$tx['opening_balance'], 2) ?></td>
                        <td class="px-3 py-3 text-slate-600 text-xs hidden md:table-cell">&#8358;<?= number_format((float)$tx['closing_balance'], 2) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold <?= $tx['status'] === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' ?>"><?= ucfirst(sanitize($tx['status'])) ?></span></td>
                        <td class="px-3 py-3 text-slate-500 text-xs whitespace-nowrap"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Submission History -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm animate-slide-up" style="animation-delay:80ms;animation-fill-mode:both">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Submission History</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Amount</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($submissions)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400 text-sm">No submissions yet.</td></tr>
                    <?php else: foreach ($submissions as $sub): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3 font-medium text-slate-700 text-xs"><?= sanitize($sub['reference']) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-600 uppercase"><?= sanitize($sub['job_type']) ?></span></td>
                        <td class="px-3 py-3 font-semibold text-slate-800 text-xs">&#8358;<?= number_format((float)$sub['amount'], 2) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold <?php
                            if ($sub['status']==='done') echo 'bg-emerald-50 text-emerald-600';
                            elseif ($sub['status']==='pending'||$sub['status']==='processing') echo 'bg-amber-50 text-amber-600';
                            elseif ($sub['status']==='failed') echo 'bg-red-50 text-red-600';
                            else echo 'bg-slate-100 text-slate-500';
                        ?>"><?= ucfirst(sanitize($sub['status'])) ?></span></td>
                        <td class="px-3 py-3 text-slate-500 text-xs whitespace-nowrap"><?= date('M d, Y H:i', strtotime($sub['created_at'])) ?></td>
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
</body>
</html>
