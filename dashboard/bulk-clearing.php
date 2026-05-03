<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$errors = [];
$successCount = 0;
$failCount    = 0;

$bulkPrice = (float) (getSetting($pdo, 'IPE_BULK_CLEARING_PRICE') ?: getSetting($pdo, 'IPE_PRICE') ?: 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $rawInput = $_POST['entries'] ?? '';
        $lines = array_values(array_filter(array_map('trim', explode("\n", $rawInput)), function($l){ return $l !== ''; }));

        if (empty($lines)) {
            $errors[] = 'Please enter at least one Tracking ID or NIN.';
        }

        $cleanEntries = [];
        if (empty($errors)) {
            foreach ($lines as $i => $line) {
                $sanitized = preg_replace('/[^a-zA-Z0-9]/', '', $line);
                if (strlen($sanitized) < 6 || strlen($sanitized) > 20) {
                    $errors[] = 'Line ' . ($i + 1) . ': "' . sanitize(mb_substr($line, 0, 30)) . '" is invalid (must be 6-20 alphanumeric characters).';
                } else {
                    $cleanEntries[] = $sanitized;
                }
            }
        }

        if (!empty($errors)) {
            // stop
        } elseif (empty($cleanEntries)) {
            $errors[] = 'No valid entries found after validation.';
        } else {
            $totalCost = $bulkPrice * count($cleanEntries);
            if ((float) $wallet['balance'] < $totalCost) {
                $errors[] = 'Insufficient wallet balance. You need ₦' . number_format($totalCost, 2) . ' for ' . count($cleanEntries) . ' entries. Your balance: ₦' . number_format((float) $wallet['balance'], 2) . '.';
            } else {
                foreach ($cleanEntries as $entry) {
                    $reference = generateReference('BLK');
                    $isNin = preg_match('/^\d{11}$/', $entry);
                    $inputData = [
                        'entry'            => $entry,
                        'entry_type'       => $isNin ? 'NIN' : 'TRACKING_ID',
                        'bulk_clearing'    => true,
                        'nin'              => $isNin ? $entry : '',
                        'tracking_id'      => !$isNin ? $entry : '',
                        'old_tracking_id'  => '',
                    ];
                    $copiedText = "Reference: {$reference}\nJob Type: IPE (Bulk Clearing)\nEntry: {$entry}\nType: " . ($isNin ? 'NIN' : 'Tracking Id');

                    $debitRef = generateReference('DEB');
                    $debited = debitWallet($pdo, $userId, $bulkPrice, $debitRef, 'Bulk Clearing - ' . $reference);

                    if ($debited) {
                        createSubmission($pdo, $userId, 'IPE', $reference, $inputData, $copiedText, $bulkPrice);
                        $successCount++;
                    } else {
                        $failCount++;
                    }
                }

                $wallet = getWalletByUserId($pdo, $userId);

                if ($failCount === 0) {
                    redirectWithMessage('/dashboard/bulk-clearing.php', $successCount . ' bulk clearing submission(s) sent successfully!', 'success');
                } else {
                    redirectWithMessage('/dashboard/bulk-clearing.php', $successCount . ' submitted, ' . $failCount . ' failed (insufficient balance).', 'warning');
                }
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT s.*, r.result_text, r.result_file, r.created_at AS result_date FROM submissions s LEFT JOIN results r ON r.submission_id = s.id WHERE s.user_id = ? AND s.job_type = 'IPE' AND s.full_input LIKE '%\"bulk_clearing\":true%' ORDER BY s.created_at DESC");
$stmt->execute([$userId]);
$submissions = $stmt->fetchAll();

$flash = getFlashMessage();
$nameParts = explode(' ', $user['full_name']);
$initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));

$totalSub = count($submissions);
$pendingSub = 0; $doneSub = 0; $failedSub = 0;
foreach ($submissions as $s) {
    if ($s['status'] === 'pending' || $s['status'] === 'processing') $pendingSub++;
    elseif ($s['status'] === 'done') $doneSub++;
    elseif ($s['status'] === 'failed') $failedSub++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPE Bulk Clearing - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Bulk Clearing'); ?>
    <div class="p-4 lg:p-6 max-w-[960px]">
    <?php witechAlerts($flash, $errors); ?>

    <!-- Hero Stats -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl p-5 mb-5 text-white shadow-lg shadow-blue-500/20 animate-slide-up">
        <h2 class="text-base font-bold mb-0.5">IPE Bulk Clearing</h2>
        <p class="text-blue-200 text-xs mb-4">Submit multiple Tracking IDs or NINs for bulk processing</p>
        <div class="flex flex-wrap gap-x-6 gap-y-3">
            <div><div class="text-xl font-extrabold"><?= $totalSub ?></div><div class="text-[10px] text-blue-200 uppercase tracking-wider font-semibold mt-0.5">Total</div></div>
            <div><div class="text-xl font-extrabold"><?= $pendingSub ?></div><div class="text-[10px] text-blue-200 uppercase tracking-wider font-semibold mt-0.5">Pending</div></div>
            <div><div class="text-xl font-extrabold"><?= $doneSub ?></div><div class="text-[10px] text-blue-200 uppercase tracking-wider font-semibold mt-0.5">Completed</div></div>
            <div><div class="text-xl font-extrabold"><?= $failedSub ?></div><div class="text-[10px] text-blue-200 uppercase tracking-wider font-semibold mt-0.5">Failed</div></div>
        </div>
    </div>

    <!-- Submit Form -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 mb-5 animate-slide-up" style="animation-delay:60ms;animation-fill-mode:both">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-800">Enter Tracking IDs / NINs</h3>
            <span class="px-3 py-1.5 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold">&#8358;<?= number_format($bulkPrice, 2) ?>/each</span>
        </div>
        <form method="POST" action="" id="bulkForm">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <textarea id="entries" name="entries" class="w-full min-h-[120px] max-h-[260px] px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 resize-y leading-relaxed placeholder-slate-400" placeholder="Enter Tracking IDs or NINs, one per line&#10;&#10;Example:&#10;NPC-F18-12345678&#10;12345678901"><?= sanitize($_POST['entries'] ?? '') ?></textarea>
            <div class="flex items-center justify-between mt-2 text-xs">
                <span class="text-slate-400 font-medium flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Entries: <span class="px-1.5 py-0.5 bg-blue-600 text-white rounded font-bold text-[10px]" id="entryCount">0</span>
                </span>
                <span class="text-slate-500 font-semibold">Total: <span class="text-emerald-600 font-bold" id="totalCost">&#8358;0.00</span></span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">One Tracking ID or 11-digit NIN per line. Empty lines are removed.</p>
            <div class="flex gap-2.5 mt-4">
                <button type="button" onclick="clearTextarea()" class="px-4 py-2.5 text-xs font-semibold text-slate-500 border border-slate-200 rounded-xl hover:border-red-300 hover:text-red-500 hover:bg-red-50 transition-all">Clear</button>
                <button type="submit" id="submitBtn" class="flex-1 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Submit All
                </button>
            </div>
        </form>
    </div>

    <!-- Results Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm animate-slide-up" style="animation-delay:120ms;animation-fill-mode:both">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-slate-800">Clearing Results</h3>
            <div class="flex gap-2">
                <input class="px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:border-blue-400 w-[140px] bg-white" type="text" id="tblSearch" placeholder="Search...">
                <select class="px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:border-blue-400 bg-white pr-7 appearance-none" id="tblFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="done">Completed</option>
                    <option value="failed">Failed</option>
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[800px]">
                <thead>
                    <tr class="text-left text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                        <th class="px-4 py-3">S/N</th>
                        <th class="px-3 py-3">Tracking ID</th>
                        <th class="px-3 py-3">Old Tracking</th>
                        <th class="px-3 py-3">NIN</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Reply</th>
                        <th class="px-3 py-3">Price</th>
                        <th class="px-3 py-3">View</th>
                        <th class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="bulkTableBody">
                    <?php if (empty($submissions)): ?>
                    <tr class="empty-row"><td colspan="9" class="px-5 py-12 text-center">
                        <div class="text-slate-300 mb-2">
                            <svg class="w-10 h-10 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </div>
                        <p class="text-sm text-slate-400">No bulk clearing submissions yet.</p>
                    </td></tr>
                    <?php else: $sn = 0; foreach ($submissions as $s):
                        $sn++;
                        $input = json_decode($s['full_input'], true) ?: [];
                        $trackingId     = $input['tracking_id'] ?? '';
                        $oldTrackingId  = $input['old_tracking_id'] ?? '';
                        $nin            = $input['nin'] ?? '';
                        $entry          = $input['entry'] ?? ($trackingId ?: $nin);
                        $displayTracking = $trackingId ?: ($input['entry_type'] === 'TRACKING_ID' ? $entry : '-');
                        $displayNin      = $nin ?: ($input['entry_type'] === 'NIN' ? $entry : '-');
                        $replyText       = $s['result_text'] ?? $s['admin_note'] ?? '';
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors" data-status="<?= sanitize($s['status']) ?>" data-search="<?= sanitize($s['reference'] . ' ' . $displayTracking . ' ' . $displayNin . ' ' . $oldTrackingId) ?>">
                        <td class="px-4 py-3 text-xs text-slate-400 font-semibold"><?= $sn ?></td>
                        <td class="px-3 py-3 text-xs font-semibold text-blue-600"><?= sanitize($displayTracking ?: '-') ?></td>
                        <td class="px-3 py-3 text-xs font-mono text-slate-600"><?= sanitize($oldTrackingId ?: '-') ?></td>
                        <td class="px-3 py-3 text-xs font-mono text-slate-600"><?= sanitize($displayNin ?: '-') ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold uppercase <?php
                            if ($s['status']==='done') echo 'bg-emerald-50 text-emerald-600';
                            elseif ($s['status']==='pending'||$s['status']==='processing') echo 'bg-amber-50 text-amber-600';
                            elseif ($s['status']==='failed') echo 'bg-red-50 text-red-600';
                            else echo 'bg-slate-100 text-slate-500';
                        ?>"><?= ucfirst(sanitize($s['status'])) ?></span></td>
                        <td class="px-3 py-3 text-xs text-slate-500 max-w-[140px] truncate"><?= $replyText ? sanitize(mb_substr($replyText, 0, 40)) : '<span class="text-slate-300 italic">Awaiting</span>' ?></td>
                        <td class="px-3 py-3 text-xs font-semibold text-slate-800">&#8358;<?= number_format((float)$s['amount'], 2) ?></td>
                        <td class="px-3 py-3">
                            <button class="view-btn px-2.5 py-1.5 bg-blue-600 text-white rounded-lg text-[10px] font-bold hover:bg-blue-700 transition-colors flex items-center gap-1"
                              data-sn="<?= $sn ?>" data-ref="<?= sanitize($s['reference']) ?>" data-tracking="<?= sanitize($displayTracking) ?>" data-old-tracking="<?= sanitize($oldTrackingId) ?>" data-nin="<?= sanitize($displayNin) ?>" data-status="<?= sanitize($s['status']) ?>" data-result="<?= htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8') ?>" data-file="<?= sanitize($s['result_file'] ?? '') ?>" data-price="<?= number_format((float)$s['amount'],2) ?>" data-date="<?= date('M d, Y H:i', strtotime($s['created_at'])) ?>" data-admin-result="<?= htmlspecialchars($s['admin_result'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                View
                            </button>
                        </td>
                        <td class="px-3 py-3 text-[11px] text-slate-400 whitespace-nowrap"><?= date('M d, Y H:i', strtotime($s['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($submissions)): ?>
        <div class="px-5 py-3 border-t border-slate-100 flex items-center justify-between flex-wrap gap-3">
            <span class="text-xs text-slate-400" id="tblShowing">Showing 1-<?= min(10, $totalSub) ?> of <?= $totalSub ?></span>
            <div class="flex gap-1" id="tblPages"></div>
        </div>
        <?php endif; ?>
    </div>

    </div>
  </main>
</div>

<!-- Detail Modal -->
<div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-[100] hidden items-center justify-center p-4 transition-opacity" id="detailModal">
    <div class="bg-white rounded-2xl w-full max-w-[440px] max-h-[85vh] overflow-y-auto shadow-2xl">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 sticky top-0 bg-white rounded-t-2xl z-10">
            <span class="text-sm font-bold text-slate-800">Clearing Details</span>
            <button onclick="closeModal()" class="w-8 h-8 rounded-full border border-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-50 transition-all">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="p-5" id="modalBody"></div>
        <div class="px-5 pb-5">
            <button onclick="closeModal()" class="w-full py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold hover:shadow-lg transition-all">Close</button>
        </div>
    </div>
</div>

<?php witechFooterJS(); ?>
<script>
(function(){
    var pricePerEntry = <?= $bulkPrice ?>;
    var textarea = document.getElementById('entries');
    var countEl  = document.getElementById('entryCount');
    var costEl   = document.getElementById('totalCost');

    function updateCount() {
        var lines = textarea.value.split('\n').filter(function(l){ return l.trim() !== ''; });
        countEl.textContent = lines.length;
        costEl.innerHTML = '\u20A6' + (lines.length * pricePerEntry).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    textarea.addEventListener('input', updateCount);
    textarea.addEventListener('paste', function(){ setTimeout(updateCount, 50); });
    updateCount();

    document.getElementById('bulkForm').addEventListener('submit', function(e) {
        var lines = textarea.value.split('\n').filter(function(l){ return l.trim() !== ''; });
        if (lines.length === 0) { e.preventDefault(); textarea.focus(); return; }
        if (lines.length > 1) {
            if (!confirm('Submit ' + lines.length + ' entries for \u20A6' + (lines.length * pricePerEntry).toFixed(2) + '?')) {
                e.preventDefault();
            }
        }
    });

    // Table search & filter
    var rows = document.querySelectorAll('#bulkTableBody tr:not(.empty-row)');
    var perPage = 10, currentPage = 1;

    function applyFilters() {
        var q = (document.getElementById('tblSearch').value || '').toLowerCase().trim();
        var s = document.getElementById('tblFilter').value;
        var visible = [];
        rows.forEach(function(r) {
            var ms = !q || (r.getAttribute('data-search')||'').toLowerCase().indexOf(q) !== -1;
            var mf = !s || r.getAttribute('data-status') === s;
            if (ms && mf) visible.push(r);
            r.style.display = 'none';
        });
        var tp = Math.max(1, Math.ceil(visible.length / perPage));
        if (currentPage > tp) currentPage = tp;
        var start = (currentPage - 1) * perPage;
        for (var i = start; i < start + perPage && i < visible.length; i++) visible[i].style.display = '';
        var el = document.getElementById('tblShowing');
        if (el) el.textContent = visible.length ? 'Showing ' + (start+1) + '-' + Math.min(start+perPage, visible.length) + ' of ' + visible.length : 'No results';
        var pg = document.getElementById('tblPages');
        if (pg) {
            pg.innerHTML = '';
            if (tp > 1) {
                addPg(pg, '\u2039', currentPage > 1, function(){ currentPage--; applyFilters(); });
                for (var p = 1; p <= tp; p++) (function(pp){ addPg(pg, pp, true, function(){ currentPage=pp; applyFilters(); }, pp===currentPage); })(p);
                addPg(pg, '\u203A', currentPage < tp, function(){ currentPage++; applyFilters(); });
            }
        }
    }
    function addPg(el, label, en, fn, active) {
        var b = document.createElement('button');
        b.className = 'w-7 h-7 rounded-lg border text-xs font-semibold flex items-center justify-center transition-all ' + (active ? 'bg-blue-600 border-blue-600 text-white' : 'border-slate-200 text-slate-400 hover:border-blue-400 hover:text-blue-500');
        b.textContent = label; b.disabled = !en;
        if (en) b.onclick = fn;
        el.appendChild(b);
    }

    document.getElementById('tblSearch').addEventListener('input', function(){ currentPage = 1; applyFilters(); });
    document.getElementById('tblFilter').addEventListener('change', function(){ currentPage = 1; applyFilters(); });
    applyFilters();

    document.querySelectorAll('.view-btn').forEach(function(btn){
        btn.addEventListener('click', function(){ var d = this.dataset; openModal(d.sn,d.ref,d.tracking,d.oldTracking,d.nin,d.status,d.result,d.file,d.price,d.date,d.adminResult); });
    });
})();

function clearTextarea() {
    var ta = document.getElementById('entries');
    if (ta.value.trim() && !confirm('Clear all entries?')) return;
    ta.value = ''; ta.dispatchEvent(new Event('input')); ta.focus();
}

function openModal(sn, ref, tracking, oldTracking, nin, status, resultText, resultFile, price, dateTime, adminResult) {
    var sc = {'done':'bg-emerald-50 text-emerald-600','pending':'bg-amber-50 text-amber-600','processing':'bg-amber-50 text-amber-600','failed':'bg-red-50 text-red-600'};
    var h = '';
    h += dr('S/N', sn);
    h += dr('Reference', '<span class="text-blue-600 font-semibold">' + esc(ref) + '</span>');
    h += dr('Tracking ID', esc(tracking || '-'));
    h += dr('Old Tracking', esc(oldTracking || '-'));
    h += dr('NIN', '<span class="font-mono tracking-wide">' + esc(nin || '-') + '</span>');
    h += dr('Status', '<span class="inline-block px-2 py-1 rounded-lg text-[10px] font-bold uppercase ' + (sc[status]||'bg-slate-100 text-slate-500') + '">' + esc(status) + '</span>');
    h += dr('Price', '\u20A6' + esc(price));
    h += dr('Date', esc(dateTime));
    var reply = resultText || adminResult || '';
    if (reply) {
        h += '<div class="mt-3"><p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Reply / Result</p><div class="p-3 bg-slate-50 rounded-xl text-xs text-slate-600 leading-relaxed max-h-[200px] overflow-y-auto whitespace-pre-wrap break-words">' + esc(reply) + '</div></div>';
    } else {
        h += dr('Reply', '<span class="text-slate-400 italic">Awaiting result...</span>');
    }
    if (resultFile) {
        h += '<div class="mt-3 text-center"><a href="/uploads/results/'+encodeURIComponent(resultFile)+'" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-500 text-white rounded-xl text-xs font-bold hover:bg-emerald-600 transition-colors" target="_blank" rel="noopener"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>Download</a></div>';
    }
    document.getElementById('modalBody').innerHTML = h;
    var m = document.getElementById('detailModal');
    m.classList.remove('hidden'); m.classList.add('flex');
    document.body.style.overflow = 'hidden';
}
function dr(l, v) { return '<div class="flex justify-between items-start py-2 border-b border-slate-100 last:border-0"><span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">' + l + '</span><span class="text-xs font-semibold text-slate-700 text-right break-all max-w-[60%]">' + v + '</span></div>'; }
function esc(s) { if (!s) return ''; var d = document.createElement('div'); d.appendChild(document.createTextNode(s)); return d.innerHTML; }
function closeModal() { var m = document.getElementById('detailModal'); m.classList.add('hidden'); m.classList.remove('flex'); document.body.style.overflow = ''; }
document.getElementById('detailModal').addEventListener('click', function(e){ if (e.target === this) closeModal(); });
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>
