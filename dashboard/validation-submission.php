<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$errors = [];

$valPrice = (float) getSetting($pdo, 'VALIDATION_PRICE');

// ─── Handle form submissions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $mode = $_POST['submission_mode'] ?? 'single';

        if ($mode === 'bulk_nin') {
            // Bulk NIN-only textarea mode
            $rawInput = $_POST['bulk_nins'] ?? '';
            $lines = array_values(array_filter(array_map('trim', explode("\n", $rawInput)), function($l){ return $l !== ''; }));

            if (empty($lines)) $errors[] = 'Please enter at least one NIN.';

            $cleanNins = [];
            if (empty($errors)) {
                foreach ($lines as $i => $line) {
                    $sanitized = preg_replace('/[^0-9]/', '', $line);
                    if (strlen($sanitized) !== 11) {
                        $errors[] = 'Line ' . ($i + 1) . ': "' . sanitize(mb_substr($line, 0, 20)) . '" is not a valid 11-digit NIN.';
                    } else {
                        $cleanNins[] = $sanitized;
                    }
                }
            }

            if (!empty($errors)) {
                // stop
            } elseif (empty($cleanNins)) {
                $errors[] = 'No valid NINs found.';
            } else {
                $totalCost = $valPrice * count($cleanNins);
                if ((float) $wallet['balance'] < $totalCost) {
                    $errors[] = 'Insufficient wallet balance. You need ₦' . number_format($totalCost, 2) . ' for ' . count($cleanNins) . ' entries. Balance: ₦' . number_format((float)$wallet['balance'], 2);
                } else {
                    $submitted = 0;
                    foreach ($cleanNins as $nin) {
                        $reference = generateReference('VAL');
                        $inputData = [
                            'full_name'       => '',
                            'phone_number'    => '',
                            'nin'             => $nin,
                            'validation_type' => 'full',
                            'slip_type'       => 'standard',
                            'note'            => 'Bulk NIN submission',
                        ];
                        $copiedText = "Reference: {$reference}\nJob Type: VALIDATION\nNIN: {$nin}";

                        $debitRef = generateReference('DEB');
                        $debited = debitWallet($pdo, $userId, $valPrice, $debitRef, 'Validation - ' . $reference);
                        if ($debited) {
                            createSubmission($pdo, $userId, 'VALIDATION', $reference, $inputData, $copiedText, $valPrice);
                            $submitted++;
                        } else {
                            $errors[] = "Wallet debit failed at entry " . ($submitted + 1) . ". Remaining skipped.";
                            break;
                        }
                        $wallet = getWalletByUserId($pdo, $userId);
                    }
                    if ($submitted > 0 && empty($errors)) {
                        redirectWithMessage('/dashboard/validation-submission.php', $submitted . ' NIN validation(s) submitted successfully!', 'success');
                    } elseif ($submitted > 0) {
                        redirectWithMessage('/dashboard/validation-submission.php', $submitted . ' submitted, some failed.', 'warning');
                    }
                }
            }

        } else {
            // Single detailed form
            $fullName       = sanitize($_POST['full_name'] ?? '');
            $phoneNumber    = sanitize($_POST['phone_number'] ?? '');
            $nin            = sanitize($_POST['nin'] ?? '');
            $validationType = sanitize($_POST['validation_type'] ?? '');
            $slipType       = sanitize($_POST['slip_type'] ?? '');
            $note           = sanitize($_POST['note'] ?? '');

            if (empty($fullName)) $errors[] = 'Full name is required.';
            if (empty($phoneNumber)) $errors[] = 'Phone number is required.';
            if (empty($nin) || !preg_match('/^\d{11}$/', $nin)) $errors[] = 'Valid 11-digit NIN is required.';
            if (empty($validationType)) $errors[] = 'Validation type is required.';
            if (empty($slipType)) $errors[] = 'Slip type is required.';

            if (empty($errors)) {
                if ((float) $wallet['balance'] < $valPrice) {
                    $errors[] = 'Insufficient wallet balance. You need ₦' . number_format($valPrice, 2) . '. Please fund your wallet.';
                }
            }

            if (empty($errors)) {
                $reference = generateReference('VAL');
                $inputData = [
                    'full_name'       => $fullName,
                    'phone_number'    => $phoneNumber,
                    'nin'             => $nin,
                    'validation_type' => $validationType,
                    'slip_type'       => $slipType,
                    'note'            => $note,
                ];
                $copiedText = "Reference: {$reference}\nJob Type: VALIDATION\nFull Name: {$fullName}\nPhone: {$phoneNumber}\nNIN: {$nin}\nValidation Type: {$validationType}\nSlip Type: {$slipType}\nNote: {$note}";

                $debitRef = generateReference('DEB');
                $debited = debitWallet($pdo, $userId, $valPrice, $debitRef, 'Validation - ' . $reference);

                if ($debited) {
                    createSubmission($pdo, $userId, 'VALIDATION', $reference, $inputData, $copiedText, $valPrice);
                    redirectWithMessage('/dashboard/validation-submission.php', 'Validation submitted! Reference: ' . $reference, 'success');
                } else {
                    $errors[] = 'Failed to debit wallet. Please try again.';
                }
            }
        }
    }
}

// ─── Load validation history ─────────────────────────────────────────
$stmt = $pdo->prepare("SELECT s.*, r.result_text, r.result_file, r.created_at AS result_date FROM submissions s LEFT JOIN results r ON r.submission_id = s.id WHERE s.user_id = ? AND s.job_type = 'VALIDATION' ORDER BY s.created_at DESC");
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

$ic = 'w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NIN Validation - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'NIN Validation'); ?>
    <div class="p-4 lg:p-6 max-w-[1100px]">
    <?php witechAlerts($flash, $errors); ?>

    <!-- Top Bar: Create + Search -->
    <div class="flex flex-wrap items-center gap-3 mb-5 animate-slide-up">
        <button type="button" onclick="toggleNewValidation()" id="createBtn" class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-emerald-500/20 hover:shadow-xl hover:-translate-y-0.5 transition-all">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create New Validation
        </button>
        <div class="flex-1 min-w-[200px] max-w-sm ml-auto flex gap-2">
            <div class="relative flex-1">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="globalSearch" placeholder="Search NIN..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-700 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-500/10 transition-all">
            </div>
            <button type="button" onclick="applySearch()" class="px-4 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 transition-all">Search</button>
        </div>
    </div>

    <!-- ══════════════ NEW VALIDATION PANEL (toggleable) ══════════════ -->
    <div id="newValidationPanel" class="hidden mb-5">

        <!-- Mode Tabs -->
        <div class="flex mb-4 bg-white rounded-xl border border-slate-200/80 p-1">
            <button type="button" id="tabNin" onclick="switchMode('nin')" class="flex-1 py-2.5 rounded-lg text-xs font-bold transition-all bg-blue-500 text-white shadow-md">Quick NIN Entry</button>
            <button type="button" id="tabDetailed" onclick="switchMode('detailed')" class="flex-1 py-2.5 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-700">Detailed Entry</button>
        </div>

        <!-- NIN Textarea Form -->
        <div id="ninForm" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden animate-scale-in">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Enter NINs <span class="text-slate-400 font-medium">(One per line)</span></h3>
                    <p class="text-xs text-slate-400 mt-0.5">Submit multiple 11-digit NINs for bulk validation</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1.5 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold">&#8358;<?= number_format($valPrice, 2) ?>/each</span>
                    <span class="px-3 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-xs font-bold">Balance: &#8358;<?= number_format((float)($wallet['balance'] ?? 0), 2) ?></span>
                </div>
            </div>
            <form method="POST" action="" id="ninBulkForm" class="p-5">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="submission_mode" value="bulk_nin">
                <div class="relative">
                    <div class="absolute top-3 left-3 text-slate-300 pointer-events-none">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
                    </div>
                    <textarea id="ninTextarea" name="bulk_nins" class="w-full min-h-[180px] max-h-[340px] pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 resize-y leading-relaxed placeholder-slate-400" placeholder="Enter 11-digit NINs, one per line&#10;&#10;Example:&#10;12345678901&#10;98765432101&#10;11223344556"><?= sanitize($_POST['bulk_nins'] ?? '') ?></textarea>
                </div>
                <div class="flex items-center justify-between mt-3">
                    <div class="flex items-center gap-3 text-xs text-slate-400 font-medium">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            NINs: <span class="px-1.5 py-0.5 bg-blue-600 text-white rounded font-bold text-[10px]" id="ninCount">0</span>
                        </span>
                        <span class="text-slate-500 font-semibold">Cost: <span class="text-emerald-600 font-bold" id="ninCost">&#8358;0.00</span></span>
                    </div>
                    <button type="button" onclick="clearNinArea()" class="text-xs font-semibold text-slate-400 hover:text-red-500 transition-colors">Clear All</button>
                </div>
                <button type="submit" id="submitNinBtn" class="w-full mt-4 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Submit NINs
                </button>
            </form>
        </div>

        <!-- Detailed Single Form -->
        <div id="detailedForm" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 hidden animate-scale-in">
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="submission_mode" value="single">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name *</label><input class="<?= $ic ?>" type="text" name="full_name" value="<?= sanitize($_POST['full_name'] ?? '') ?>" required placeholder="John Doe"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">Phone Number *</label><input class="<?= $ic ?>" type="tel" name="phone_number" value="<?= sanitize($_POST['phone_number'] ?? '') ?>" required placeholder="08012345678"></div>
                </div>
                <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">NIN (11 digits) *</label><input class="<?= $ic ?>" type="text" name="nin" value="<?= sanitize($_POST['nin'] ?? '') ?>" required maxlength="11" placeholder="12345678901"></div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">Validation Type *</label>
                        <select class="<?= $ic ?>" name="validation_type" required>
                            <option value="">-- Select --</option>
                            <option value="demographic" <?= ($_POST['validation_type'] ?? '') === 'demographic' ? 'selected' : '' ?>>Demographic</option>
                            <option value="biometric" <?= ($_POST['validation_type'] ?? '') === 'biometric' ? 'selected' : '' ?>>Biometric</option>
                            <option value="full" <?= ($_POST['validation_type'] ?? '') === 'full' ? 'selected' : '' ?>>Full Validation</option>
                        </select></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">Slip Type *</label>
                        <select class="<?= $ic ?>" name="slip_type" required>
                            <option value="">-- Select --</option>
                            <option value="basic" <?= ($_POST['slip_type'] ?? '') === 'basic' ? 'selected' : '' ?>>Basic</option>
                            <option value="regular" <?= ($_POST['slip_type'] ?? '') === 'regular' ? 'selected' : '' ?>>Regular</option>
                            <option value="standard" <?= ($_POST['slip_type'] ?? '') === 'standard' ? 'selected' : '' ?>>Standard</option>
                            <option value="premium" <?= ($_POST['slip_type'] ?? '') === 'premium' ? 'selected' : '' ?>>Premium</option>
                        </select></div>
                </div>
                <div><label class="block text-xs font-semibold text-slate-700 mb-1.5">Note</label><textarea class="<?= $ic ?> resize-none" name="note" rows="2" placeholder="Optional note..."><?= sanitize($_POST['note'] ?? '') ?></textarea></div>
                <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Submit Validation (&#8358;<?= number_format($valPrice, 2) ?>)
                </button>
            </form>
        </div>
    </div>

    <!-- ══════════════ VALIDATION HISTORY ══════════════ -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm animate-slide-up" style="animation-delay:100ms;animation-fill-mode:both">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h3 class="text-sm font-bold text-slate-800">Validation History</h3>
                <div class="flex gap-1.5">
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded text-[10px] font-bold"><?= $totalSub ?> total</span>
                    <span class="px-2 py-0.5 bg-amber-50 text-amber-600 rounded text-[10px] font-bold"><?= $pendingSub ?> pending</span>
                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-600 rounded text-[10px] font-bold"><?= $doneSub ?> done</span>
                </div>
            </div>
            <div class="flex gap-2">
                <select class="px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:border-blue-400 bg-white pr-7 appearance-none" id="histFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="done">Completed</option>
                    <option value="failed">Failed</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[900px]">
                <thead>
                    <tr class="text-left text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
                        <th class="px-4 py-3">S/N</th>
                        <th class="px-3 py-3">Tracking ID</th>
                        <th class="px-3 py-3">Photo</th>
                        <th class="px-3 py-3">Batch</th>
                        <th class="px-3 py-3">NIN</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Reply</th>
                        <th class="px-3 py-3">Price</th>
                        <th class="px-3 py-3">View</th>
                        <th class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="histBody">
<?php if (empty($submissions)): ?>
                    <tr class="empty-row"><td colspan="10" class="px-5 py-16 text-center">
                        <div class="text-slate-300 mb-2"><svg class="w-12 h-12 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div>
                        <p class="text-sm font-medium text-slate-400">No validation submissions yet</p>
                        <p class="text-xs text-slate-300 mt-1">Click "Create New Validation" to get started</p>
                    </td></tr>
<?php else: $sn = 0; foreach ($submissions as $s):
    $sn++;
    $input = json_decode($s['full_input'], true) ?: [];
    $nin   = $input['nin'] ?? '-';
    $adminResult = json_decode($s['admin_result'] ?? '', true) ?: [];
    $photoBatch = $adminResult['photo_batch'] ?? '';
    $replyText  = $s['result_text'] ?? $s['admin_note'] ?? '';
    $resultFile = $s['result_file'] ?? '';
?>
                    <tr class="hover:bg-slate-50/50 transition-colors" data-status="<?= sanitize($s['status']) ?>" data-search="<?= sanitize(strtolower($s['reference'] . ' ' . $nin . ' ' . $replyText . ' ' . $photoBatch)) ?>">
                        <td class="px-4 py-3 text-xs text-slate-400 font-semibold"><?= $sn ?></td>
                        <td class="px-3 py-3 text-xs font-semibold text-blue-600"><?= sanitize($s['reference']) ?></td>
                        <td class="px-3 py-3">
<?php if ($resultFile): ?>
                            <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center"><svg class="w-4 h-4 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
<?php else: ?>
                            <span class="text-slate-300 text-xs">—</span>
<?php endif; ?>
                        </td>
                        <td class="px-3 py-3 text-xs font-mono text-slate-600"><?= $photoBatch ? sanitize($photoBatch) : '<span class="text-slate-300">—</span>' ?></td>
                        <td class="px-3 py-3 text-xs font-mono text-slate-700 font-semibold"><?= sanitize($nin) ?></td>
                        <td class="px-3 py-3"><span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase <?php
                            if ($s['status']==='done') echo 'bg-emerald-50 text-emerald-600';
                            elseif ($s['status']==='pending'||$s['status']==='processing') echo 'bg-amber-50 text-amber-600';
                            elseif ($s['status']==='failed') echo 'bg-red-50 text-red-600';
                            else echo 'bg-slate-100 text-slate-500';
                        ?>"><?= ucfirst(sanitize($s['status'])) ?></span></td>
                        <td class="px-3 py-3 text-xs text-slate-500 max-w-[160px] truncate"><?= $replyText ? sanitize(mb_substr($replyText, 0, 45)) : '<span class="text-slate-300 italic">Awaiting...</span>' ?></td>
                        <td class="px-3 py-3 text-xs font-semibold text-slate-800">&#8358;<?= number_format((float)$s['amount'], 2) ?></td>
                        <td class="px-3 py-3">
                            <button class="view-btn px-3 py-1.5 bg-blue-600 text-white rounded-lg text-[10px] font-bold hover:bg-blue-700 transition-colors inline-flex items-center gap-1"
                              data-sn="<?= $sn ?>" data-ref="<?= sanitize($s['reference']) ?>" data-nin="<?= sanitize($nin) ?>" data-name="<?= sanitize($input['full_name'] ?? '') ?>" data-phone="<?= sanitize($input['phone_number'] ?? '') ?>" data-vtype="<?= sanitize($input['validation_type'] ?? '') ?>" data-stype="<?= sanitize($input['slip_type'] ?? '') ?>" data-status="<?= sanitize($s['status']) ?>" data-result="<?= htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8') ?>" data-file="<?= sanitize($resultFile) ?>" data-batch="<?= sanitize($photoBatch) ?>" data-price="<?= number_format((float)$s['amount'],2) ?>" data-date="<?= date('M d, Y H:i', strtotime($s['created_at'])) ?>">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                View
                            </button>
                        </td>
                        <td class="px-3 py-3 text-[11px] text-slate-400 whitespace-nowrap"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                    </tr>
<?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

<?php if (!empty($submissions)): ?>
        <div class="px-5 py-3 border-t border-slate-100 flex items-center justify-between flex-wrap gap-3">
            <span class="text-xs text-slate-400" id="histShowing">Showing 1-<?= min(15, $totalSub) ?> of <?= $totalSub ?></span>
            <div class="flex gap-1" id="histPages"></div>
        </div>
<?php endif; ?>
    </div>

    </div>
  </main>
</div>

<!-- Detail Modal -->
<div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-[100] hidden items-center justify-center p-4 transition-opacity" id="detailModal">
    <div class="bg-white rounded-2xl w-full max-w-[460px] max-h-[85vh] overflow-y-auto shadow-2xl">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 sticky top-0 bg-white rounded-t-2xl z-10">
            <span class="text-sm font-bold text-slate-800">Validation Details</span>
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
    var valPrice = <?= $valPrice ?>;

    // ── NIN Textarea counter ──
    var ta = document.getElementById('ninTextarea');
    var countEl = document.getElementById('ninCount');
    var costEl = document.getElementById('ninCost');
    function updateNinCount() {
        var lines = ta.value.split('\n').filter(function(l){return l.trim()!=='';});
        countEl.textContent = lines.length;
        costEl.innerHTML = '\u20A6' + (lines.length * valPrice).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    ta.addEventListener('input', updateNinCount);
    ta.addEventListener('paste', function(){ setTimeout(updateNinCount, 50); });
    updateNinCount();

    document.getElementById('ninBulkForm').addEventListener('submit', function(e) {
        var lines = ta.value.split('\n').filter(function(l){return l.trim()!=='';});
        if (lines.length === 0) { e.preventDefault(); ta.focus(); return; }
        if (lines.length > 1 && !confirm('Submit ' + lines.length + ' NINs for \u20A6' + (lines.length * valPrice).toFixed(2) + '?')) {
            e.preventDefault();
        }
    });

    // ── Table search / filter / pagination ──
    var rows = document.querySelectorAll('#histBody tr:not(.empty-row)');
    var perPage = 15, currentPage = 1;

    function applyFilters() {
        var q = (document.getElementById('globalSearch').value || '').toLowerCase().trim();
        var s = document.getElementById('histFilter').value;
        var visible = [];
        rows.forEach(function(r) {
            var ms = !q || (r.getAttribute('data-search')||'').indexOf(q) !== -1;
            var mf = !s || r.getAttribute('data-status') === s;
            if (ms && mf) visible.push(r);
            r.style.display = 'none';
        });
        var tp = Math.max(1, Math.ceil(visible.length / perPage));
        if (currentPage > tp) currentPage = tp;
        var start = (currentPage - 1) * perPage;
        for (var i = start; i < start + perPage && i < visible.length; i++) visible[i].style.display = '';
        var el = document.getElementById('histShowing');
        if (el) el.textContent = visible.length ? 'Showing ' + (start+1) + '-' + Math.min(start+perPage, visible.length) + ' of ' + visible.length : 'No results';
        var pg = document.getElementById('histPages');
        if (pg) {
            pg.innerHTML = '';
            if (tp > 1) {
                mkPg(pg, '\u2039', currentPage > 1, function(){ currentPage--; applyFilters(); });
                for (var p = 1; p <= tp; p++) (function(pp){ mkPg(pg, pp, true, function(){ currentPage=pp; applyFilters(); }, pp===currentPage); })(p);
                mkPg(pg, '\u203A', currentPage < tp, function(){ currentPage++; applyFilters(); });
            }
        }
    }
    function mkPg(el, label, en, fn, active) {
        var b = document.createElement('button');
        b.className = 'w-7 h-7 rounded-lg border text-xs font-semibold flex items-center justify-center transition-all ' + (active ? 'bg-blue-600 border-blue-600 text-white' : 'border-slate-200 text-slate-400 hover:border-blue-400 hover:text-blue-500');
        b.textContent = label; b.disabled = !en;
        if (en) b.onclick = fn;
        el.appendChild(b);
    }

    document.getElementById('globalSearch').addEventListener('input', function(){ currentPage = 1; applyFilters(); });
    document.getElementById('histFilter').addEventListener('change', function(){ currentPage = 1; applyFilters(); });
    applyFilters();

    // ── View buttons ──
    document.querySelectorAll('.view-btn').forEach(function(btn){
        btn.addEventListener('click', function(){ var d = this.dataset; openModal(d); });
    });
})();

// ── Toggle new validation panel ──
function toggleNewValidation() {
    var p = document.getElementById('newValidationPanel');
    var b = document.getElementById('createBtn');
    if (p.classList.contains('hidden')) {
        p.classList.remove('hidden');
        b.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Close';
        b.className = b.className.replace('from-emerald-500 to-emerald-600 shadow-emerald-500/20', 'from-slate-500 to-slate-600 shadow-slate-500/20');
    } else {
        p.classList.add('hidden');
        b.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Create New Validation';
        b.className = b.className.replace('from-slate-500 to-slate-600 shadow-slate-500/20', 'from-emerald-500 to-emerald-600 shadow-emerald-500/20');
    }
}

// ── Mode switch ──
function switchMode(mode) {
    var nf = document.getElementById('ninForm');
    var df = document.getElementById('detailedForm');
    var tn = document.getElementById('tabNin');
    var td = document.getElementById('tabDetailed');
    if (mode === 'detailed') {
        nf.classList.add('hidden'); df.classList.remove('hidden');
        td.className = 'flex-1 py-2.5 rounded-lg text-xs font-bold transition-all bg-blue-500 text-white shadow-md';
        tn.className = 'flex-1 py-2.5 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-700';
    } else {
        nf.classList.remove('hidden'); df.classList.add('hidden');
        tn.className = 'flex-1 py-2.5 rounded-lg text-xs font-bold transition-all bg-blue-500 text-white shadow-md';
        td.className = 'flex-1 py-2.5 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-700';
    }
}

function clearNinArea() {
    var ta = document.getElementById('ninTextarea');
    if (ta.value.trim() && !confirm('Clear all NINs?')) return;
    ta.value = ''; ta.dispatchEvent(new Event('input')); ta.focus();
}

function applySearch() { /* search already applied via input event */ }

// ── Modal ──
function openModal(d) {
    var sc = {'done':'bg-emerald-50 text-emerald-600','pending':'bg-amber-50 text-amber-600','processing':'bg-amber-50 text-amber-600','failed':'bg-red-50 text-red-600'};
    var h = '';
    h += mRow('S/N', d.sn);
    h += mRow('Reference', '<span class="text-blue-600 font-semibold">' + esc(d.ref) + '</span>');
    h += mRow('NIN', '<span class="font-mono tracking-wide">' + esc(d.nin) + '</span>');
    if (d.name) h += mRow('Full Name', esc(d.name));
    if (d.phone) h += mRow('Phone', esc(d.phone));
    if (d.vtype) h += mRow('Validation Type', esc(d.vtype));
    if (d.stype) h += mRow('Slip Type', esc(d.stype));
    if (d.batch) h += mRow('Photo Batch', '<span class="font-mono">' + esc(d.batch) + '</span>');
    h += mRow('Status', '<span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase ' + (sc[d.status]||'bg-slate-100 text-slate-500') + '">' + esc(d.status) + '</span>');
    h += mRow('Price', '\u20A6' + esc(d.price));
    h += mRow('Date', esc(d.date));
    if (d.result) {
        h += '<div class="mt-3"><p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Reply / Result</p><div class="p-3 bg-slate-50 rounded-xl text-xs text-slate-600 leading-relaxed max-h-[200px] overflow-y-auto whitespace-pre-wrap break-words">' + esc(d.result) + '</div></div>';
    }
    if (d.file) {
        h += '<div class="mt-3 text-center"><a href="/uploads/results/'+encodeURIComponent(d.file)+'" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-500 text-white rounded-xl text-xs font-bold hover:bg-emerald-600 transition-colors" target="_blank" rel="noopener"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>Download Result</a></div>';
    }
    document.getElementById('modalBody').innerHTML = h;
    var m = document.getElementById('detailModal');
    m.classList.remove('hidden'); m.classList.add('flex');
    document.body.style.overflow = 'hidden';
}
function mRow(l,v){return '<div class="flex justify-between items-start py-2 border-b border-slate-100 last:border-0"><span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">'+l+'</span><span class="text-xs font-semibold text-slate-700 text-right break-all max-w-[60%]">'+v+'</span></div>';}
function esc(s){if(!s)return'';var d=document.createElement('div');d.appendChild(document.createTextNode(s));return d.innerHTML;}
function closeModal(){var m=document.getElementById('detailModal');m.classList.add('hidden');m.classList.remove('flex');document.body.style.overflow='';}
document.getElementById('detailModal').addEventListener('click',function(e){if(e.target===this)closeModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal();});
</script>
</body>
</html>
