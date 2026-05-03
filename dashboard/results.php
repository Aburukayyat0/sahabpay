<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);

$stmt = $pdo->prepare('SELECT s.*, r.result_text, r.result_file, r.created_at AS result_date FROM submissions s LEFT JOIN results r ON r.submission_id = s.id WHERE s.user_id = ? ORDER BY s.created_at DESC');
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$flash = getFlashMessage();
$nameParts = explode(' ', $user['full_name']);
$initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Results'); ?>
    <div class="p-4 lg:p-6 max-w-[920px]">
    <?php witechAlerts($flash); ?>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm animate-slide-up">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">My Results</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-3 py-3">Job Type</th>
                        <th class="px-3 py-3">Submitted</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Result</th>
                        <th class="px-3 py-3">File</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400 text-sm">No submissions yet.</td></tr>
                    <?php else: foreach ($rows as $row): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3 font-medium text-slate-700 text-xs"><?= sanitize($row['reference']) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-600 uppercase"><?= sanitize($row['job_type']) ?></span></td>
                        <td class="px-3 py-3 text-slate-500 text-xs whitespace-nowrap"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold <?php
                            if ($row['status']==='done') echo 'bg-emerald-50 text-emerald-600';
                            elseif ($row['status']==='pending'||$row['status']==='processing') echo 'bg-amber-50 text-amber-600';
                            elseif ($row['status']==='failed') echo 'bg-red-50 text-red-600';
                            else echo 'bg-slate-100 text-slate-500';
                        ?>"><?= ucfirst(sanitize($row['status'])) ?></span></td>
                        <td class="px-3 py-3 text-xs text-slate-600 max-w-[200px]">
                            <?php if ($row['result_text']): ?>
                                <div class="truncate"><?= sanitize(mb_substr($row['result_text'], 0, 200)) ?><?= strlen($row['result_text']) > 200 ? '...' : '' ?></div>
                            <?php else: ?>
                                <span class="text-slate-400 italic">Awaiting result</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-3">
                            <?php if ($row['result_file']): ?>
                                <a href="/uploads/results/<?= sanitize($row['result_file']) ?>" class="inline-block px-3 py-1.5 text-xs font-semibold text-blue-500 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors" target="_blank" rel="noopener">Download</a>
                            <?php else: ?>
                                <span class="text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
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
