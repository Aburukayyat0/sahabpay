<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$errors = [];

$ninServices = [
    'nin'   => [
        'label' => 'Search by NIN',
        'types' => [
            'NIN_BASIC'    => ['label' => 'Basic',    'setting' => 'NIN_BASIC_PRICE'],
            'NIN_REGULAR'  => ['label' => 'Regular',  'setting' => 'NIN_REGULAR_PRICE'],
            'NIN_STANDARD' => ['label' => 'Standard', 'setting' => 'NIN_STANDARD_PRICE'],
            'NIN_PREMIUM'  => ['label' => 'Premium',  'setting' => 'NIN_PREMIUM_PRICE'],
            'VNIN_SLIP'    => ['label' => 'vNIN Slip', 'setting' => 'VNIN_PRICE'],
        ],
    ],
    'phone' => [
        'label' => 'Search by Phone Number',
        'types' => [
            'NIN_REGULAR_PHONE'  => ['label' => 'Regular',  'setting' => 'NIN_REGULAR_PHONE_PRICE'],
            'NIN_STANDARD_PHONE' => ['label' => 'Standard', 'setting' => 'NIN_STANDARD_PHONE_PRICE'],
            'NIN_PREMIUM_PHONE'  => ['label' => 'Premium',  'setting' => 'NIN_PREMIUM_PHONE_PRICE'],
        ],
    ],
    'demo' => [
        'label' => 'Search by Demo Data',
        'types' => [
            'NIN_REGULAR_DEMO'  => ['label' => 'Regular',  'setting' => 'NIN_REGULAR_DEMO_PRICE'],
            'NIN_STANDARD_DEMO' => ['label' => 'Standard', 'setting' => 'NIN_STANDARD_DEMO_PRICE'],
            'NIN_PREMIUM_DEMO'  => ['label' => 'Premium',  'setting' => 'NIN_PREMIUM_DEMO_PRICE'],
        ],
    ],
];

$prices = [];
foreach ($ninServices as $group) {
    foreach ($group['types'] as $code => $info) {
        $prices[$code] = (float) getSetting($pdo, $info['setting']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $slipType    = sanitize($_POST['slip_type'] ?? '');
        $searchValue = sanitize($_POST['search_value'] ?? '');

        if (empty($slipType) || !isset($prices[$slipType])) {
            $errors[] = 'Please select a valid slip type.';
        }

        $isDemoType  = str_contains($slipType, '_DEMO');
        $isPhoneType = str_contains($slipType, '_PHONE');

        if ($isDemoType) {
            $demoFirstName = sanitize($_POST['demo_first_name'] ?? '');
            $demoSurname   = sanitize($_POST['demo_surname'] ?? '');
            $demoGender    = sanitize($_POST['demo_gender'] ?? '');
            $demoDob       = sanitize($_POST['demo_dob'] ?? '');
            if (empty($demoFirstName)) $errors[] = 'First name is required.';
            if (empty($demoSurname))   $errors[] = 'Surname is required.';
            if (empty($demoGender))    $errors[] = 'Gender is required.';
            if (empty($demoDob))       $errors[] = 'Date of birth is required.';
            $searchValue = $demoFirstName . '|' . $demoSurname . '|' . $demoGender . '|' . $demoDob;
        } else {
            if (empty($searchValue)) $errors[] = 'NIN or Phone number is required.';
            if (!empty($slipType) && isset($prices[$slipType])) {
                if (!$isPhoneType && !preg_match('/^\d{11}$/', $searchValue))
                    $errors[] = 'A valid 11-digit NIN is required.';
                if ($isPhoneType && !preg_match('/^0\d{10}$/', $searchValue))
                    $errors[] = 'A valid 11-digit phone number is required (e.g. 08012345678).';
            }
        }

        if (empty($errors)) {
            $price = $prices[$slipType];
            if ((float) $wallet['balance'] < $price)
                $errors[] = 'Insufficient wallet balance. You need ₦' . number_format($price, 2) . '. Please fund your wallet.';
        }

        if (empty($errors)) {
            $reference = generateReference('NIN');
            if ($isDemoType) {
                $inputData = ['slip_type'=>$slipType,'search_method'=>'demo','first_name'=>$demoFirstName,'surname'=>$demoSurname,'gender'=>$demoGender,'dob'=>$demoDob];
                $copiedText = "Reference: {$reference}\nJob Type: {$slipType}\nFirst Name: {$demoFirstName}\nSurname: {$demoSurname}\nGender: {$demoGender}\nDOB: {$demoDob}";
            } else {
                $searchMethod = $isPhoneType ? 'phone' : 'nin';
                $inputData = ['slip_type'=>$slipType,'search_value'=>$searchValue,'search_method'=>$searchMethod];
                $copiedText = "Reference: {$reference}\nJob Type: {$slipType}\nSearch Value: {$searchValue}";
            }
            $debitRef = generateReference('DEB');
            $debited = debitWallet($pdo, $userId, $price, $debitRef, 'NIN Slip - ' . $slipType . ' - ' . $reference);
            if ($debited) {
                createSubmission($pdo, $userId, $slipType, $reference, $inputData, $copiedText, $price);
                redirectWithMessage('/dashboard/results.php', 'NIN slip request submitted! Reference: ' . $reference, 'success');
            } else {
                $errors[] = 'Failed to debit wallet. Please try again.';
            }
        }
    }
}

$flash = getFlashMessage();
$firstName = explode(' ', $user['full_name'])[0];
$nameParts = explode(' ', $user['full_name']);
$initials  = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>NIN Verification — <?= SITE_NAME ?></title>
<?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'NIN Verification'); ?>
    <div class="p-4 lg:p-6 max-w-[960px]">
    <?php witechAlerts($flash, $errors); ?>

    <!-- Welcome -->
    <div class="mb-6 animate-slide-up">
        <h1 class="text-lg font-extrabold text-slate-800">Welcome to WiTech, <?= sanitize($firstName) ?>!</h1>
        <p class="text-sm text-slate-400 mt-0.5">Verify NIN identities quickly and securely</p>
    </div>

    <!-- Balance Strip -->
    <div class="flex items-center gap-3 px-4 py-3 bg-blue-50 rounded-xl mb-5 text-sm font-medium text-blue-700 animate-slide-up" style="animation-delay:50ms;animation-fill-mode:both">
        <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 7H5a2 2 0 0 1 0-4h14"/><path d="M3 7v10a2 2 0 0 0 2 2h16V7"/><path d="M18 12a2 2 0 0 0 0 4h3v-4Z"/></svg>
        Wallet Balance: <strong>&#8358;<?= number_format((float)($wallet['balance'] ?? 0), 2) ?></strong>
        <a href="/dashboard/wallet.php" class="ml-auto text-xs text-blue-500 font-semibold hover:text-blue-700 transition-colors">Fund Wallet &rarr;</a>
    </div>

    <!-- Result Area (AJAX) -->
    <div id="resultArea" class="hidden mb-5"></div>

    <!-- ══════════════ MAIN CARD ══════════════ -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden animate-slide-up" style="animation-delay:100ms;animation-fill-mode:both">

        <!-- Card Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white shadow-lg shadow-blue-500/20">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-800">NIN Verification</h2>
                <p class="text-xs text-slate-400">Select a slip type, enter ID number, and verify</p>
            </div>
        </div>

        <form method="POST" action="" id="ninForm" class="p-5">
            <input type="hidden" name="csrf_token" id="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="slip_type" id="slip_type_hidden" value="">

            <!-- Step Indicator -->
            <div class="flex items-center gap-2 mb-6">
                <div class="flex items-center gap-1.5">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center" id="stepBadge1">1</span>
                    <span class="text-xs font-semibold text-blue-600" id="stepLabel1">Search Method</span>
                </div>
                <div class="flex-1 h-px bg-slate-200"></div>
                <div class="flex items-center gap-1.5">
                    <span class="w-6 h-6 rounded-full bg-slate-200 text-slate-400 text-[10px] font-bold flex items-center justify-center" id="stepBadge2">2</span>
                    <span class="text-xs font-semibold text-slate-400" id="stepLabel2">Slip Type</span>
                </div>
                <div class="flex-1 h-px bg-slate-200"></div>
                <div class="flex items-center gap-1.5">
                    <span class="w-6 h-6 rounded-full bg-slate-200 text-slate-400 text-[10px] font-bold flex items-center justify-center" id="stepBadge3">3</span>
                    <span class="text-xs font-semibold text-slate-400" id="stepLabel3">Verify</span>
                </div>
            </div>

            <!-- Step 1: Search Method -->
            <div id="step1Section">
                <label class="block text-xs font-bold text-slate-700 mb-3">Step 1 — Choose Search Method</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-1" id="methodCards">
                    <button type="button" data-method="nin"
                        class="method-card group relative flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200 bg-slate-50/50 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer text-center">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/></svg>
                        </div>
                        <span class="text-xs font-bold text-slate-700">By NIN</span>
                        <span class="text-[10px] text-slate-400">11-digit NIN number</span>
                    </button>
                    <button type="button" data-method="phone"
                        class="method-card group relative flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200 bg-slate-50/50 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer text-center">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-200 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </div>
                        <span class="text-xs font-bold text-slate-700">By Phone</span>
                        <span class="text-[10px] text-slate-400">Phone number</span>
                    </button>
                    <button type="button" data-method="demo"
                        class="method-card group relative flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200 bg-slate-50/50 hover:border-blue-400 hover:bg-blue-50/50 transition-all cursor-pointer text-center">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center group-hover:bg-amber-200 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <span class="text-xs font-bold text-slate-700">By Demo Data</span>
                        <span class="text-[10px] text-slate-400">Name, Gender, DOB</span>
                    </button>
                </div>
            </div>

            <!-- Step 2: Slip Type Cards -->
            <div id="step2Section" class="hidden mt-5">
                <div class="flex items-center justify-between mb-3">
                    <label class="text-xs font-bold text-slate-700">Step 2 — Choose Slip Layout</label>
                    <button type="button" onclick="resetToStep(1)" class="text-[10px] font-semibold text-blue-500 hover:text-blue-700 transition-colors">&larr; Change method</button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3" id="slipCardContainer"></div>
            </div>

            <!-- Step 3: ID Input -->
            <div id="step3Section" class="hidden mt-5">
                <div class="flex items-center justify-between mb-3">
                    <label class="text-xs font-bold text-slate-700" id="inputStepLabel">Step 3 — Supply ID Number</label>
                    <button type="button" onclick="resetToStep(2)" class="text-[10px] font-semibold text-blue-500 hover:text-blue-700 transition-colors">&larr; Change slip</button>
                </div>

                <!-- NIN / Phone input -->
                <div id="inputNinPhone">
                    <div class="relative">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/></svg>
                        </div>
                        <input type="text" id="search_value" name="search_value" maxlength="11" inputmode="numeric"
                            class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 transition-all tracking-wider"
                            placeholder="NIN NUMBER">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5 ml-1" id="inputHelper">We'll never share your details with anyone else.</p>
                </div>

                <!-- Demo Fields -->
                <div id="inputDemo" class="hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                        <input type="text" id="demo_first_name" name="demo_first_name" placeholder="First Name *"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 transition-all">
                        <input type="text" id="demo_surname" name="demo_surname" placeholder="Surname *"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <select id="demo_gender" name="demo_gender"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 transition-all">
                            <option value="">Select Gender...</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                        <input type="date" id="demo_dob" name="demo_dob"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10 transition-all">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5 ml-1">All demographic fields are required for this search method.</p>
                </div>

                <!-- Selected Slip Info -->
                <div class="flex items-center gap-3 mt-4 px-4 py-3 bg-emerald-50 rounded-xl" id="selectedSlipInfo">
                    <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span class="text-xs font-semibold text-emerald-700" id="selectedSlipText">Selected: —</span>
                </div>

                <!-- Consent Checkbox -->
                <label class="flex items-start gap-3 mt-4 p-3 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:border-blue-300 hover:bg-blue-50/30 transition-all">
                    <input type="checkbox" id="consentBox" class="mt-0.5 w-4 h-4 rounded accent-blue-600 flex-shrink-0">
                    <span class="text-xs text-slate-600 leading-relaxed">By checking this box, you agreed that the owner of the ID has granted you consent to verify his/her identity.</span>
                </label>

                <!-- Verify Button -->
                <button type="submit" id="submitBtn" disabled
                    class="w-full mt-5 py-3.5 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-600/25 hover:shadow-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2.5 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-lg">
                    <!-- Fingerprint Icon -->
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12c0-3.3 2.7-6 6-6 1.8 0 3.4.8 4.5 2"/><path d="M12 10c-1.1 0-2 .9-2 2 0 4.2-1.3 7-3 8.5"/><path d="M12 10c1.1 0 2 .9 2 2 0 3-1 5.5-2.5 7.5"/><path d="M14 14c0 2-1 4-2.5 5.5"/><path d="M18 12c0 4-2 8-5 10"/>
                    </svg>
                    Verify
                </button>
            </div>
        </form>
    </div>

    </div>
  </main>
</div>

<?php witechFooterJS(); ?>
<script>
(function(){
    var prices = <?= json_encode($prices) ?>;
    var slipTypes = <?= json_encode($ninServices) ?>;
    var currentMethod = '';
    var currentSlip = '';
    var currentStep = 1;

    // Elements
    var form = document.getElementById('ninForm');
    var slipHidden = document.getElementById('slip_type_hidden');
    var step2Section = document.getElementById('step2Section');
    var step3Section = document.getElementById('step3Section');
    var slipContainer = document.getElementById('slipCardContainer');
    var searchInput = document.getElementById('search_value');
    var inputNinPhone = document.getElementById('inputNinPhone');
    var inputDemo = document.getElementById('inputDemo');
    var inputHelper = document.getElementById('inputHelper');
    var inputStepLabel = document.getElementById('inputStepLabel');
    var consentBox = document.getElementById('consentBox');
    var submitBtn = document.getElementById('submitBtn');
    var selectedSlipText = document.getElementById('selectedSlipText');
    var resultArea = document.getElementById('resultArea');

    // Slip card preview colors
    var slipColors = {
        'Basic': {bg:'bg-blue-50',border:'border-blue-200',text:'text-blue-700',icon:'text-blue-500',activeBg:'bg-blue-100',activeBorder:'border-blue-500'},
        'Regular': {bg:'bg-emerald-50',border:'border-emerald-200',text:'text-emerald-700',icon:'text-emerald-500',activeBg:'bg-emerald-100',activeBorder:'border-emerald-500'},
        'Standard': {bg:'bg-amber-50',border:'border-amber-200',text:'text-amber-700',icon:'text-amber-500',activeBg:'bg-amber-100',activeBorder:'border-amber-500'},
        'Premium': {bg:'bg-purple-50',border:'border-purple-200',text:'text-purple-700',icon:'text-purple-500',activeBg:'bg-purple-100',activeBorder:'border-purple-500'},
        'vNIN Slip': {bg:'bg-rose-50',border:'border-rose-200',text:'text-rose-700',icon:'text-rose-500',activeBg:'bg-rose-100',activeBorder:'border-rose-500'},
    };
    var defaultColor = {bg:'bg-slate-50',border:'border-slate-200',text:'text-slate-700',icon:'text-slate-500',activeBg:'bg-slate-100',activeBorder:'border-blue-500'};

    function updateStepUI(step) {
        currentStep = step;
        for (var i = 1; i <= 3; i++) {
            var badge = document.getElementById('stepBadge' + i);
            var label = document.getElementById('stepLabel' + i);
            if (i < step) {
                badge.className = 'w-6 h-6 rounded-full bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center';
                badge.innerHTML = '<svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
                label.className = 'text-xs font-semibold text-emerald-600';
            } else if (i === step) {
                badge.className = 'w-6 h-6 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center';
                badge.textContent = i;
                label.className = 'text-xs font-semibold text-blue-600';
            } else {
                badge.className = 'w-6 h-6 rounded-full bg-slate-200 text-slate-400 text-[10px] font-bold flex items-center justify-center';
                badge.textContent = i;
                label.className = 'text-xs font-semibold text-slate-400';
            }
        }
    }

    // Step 1: Method selection
    document.querySelectorAll('.method-card').forEach(function(card) {
        card.addEventListener('click', function() {
            var method = this.getAttribute('data-method');
            currentMethod = method;

            // Highlight active
            document.querySelectorAll('.method-card').forEach(function(c) {
                c.classList.remove('border-blue-500','bg-blue-50/50','ring-2','ring-blue-500/20');
                c.classList.add('border-slate-200','bg-slate-50/50');
            });
            this.classList.remove('border-slate-200','bg-slate-50/50');
            this.classList.add('border-blue-500','bg-blue-50/50','ring-2','ring-blue-500/20');

            // Build slip cards
            var types = slipTypes[method].types;
            slipContainer.innerHTML = '';
            for (var code in types) {
                var info = types[code];
                var p = prices[code] || 0;
                var cl = slipColors[info.label] || defaultColor;
                var card = document.createElement('button');
                card.type = 'button';
                card.setAttribute('data-code', code);
                card.setAttribute('data-label', info.label);
                card.setAttribute('data-price', p);
                card.className = 'slip-card group flex flex-col items-center gap-2 p-4 rounded-xl border-2 ' + cl.border + ' ' + cl.bg + ' hover:shadow-md transition-all cursor-pointer text-center relative';
                card.innerHTML =
                    '<span class="text-[11px] font-bold ' + cl.text + '">\u20A6' + p.toLocaleString('en-NG',{minimumFractionDigits:2}) + '</span>' +
                    '<div class="w-14 h-18 rounded-lg border ' + cl.border + ' bg-white flex items-center justify-center shadow-sm">' +
                        '<svg class="w-7 h-9 ' + cl.icon + '" viewBox="0 0 28 36" fill="none" stroke="currentColor" stroke-width="1.5">' +
                            '<rect x="2" y="2" width="24" height="32" rx="2"/>' +
                            '<circle cx="14" cy="12" r="4" fill="none"/>' +
                            '<path d="M7 26c0-4 3-6 7-6s7 2 7 6"/>' +
                            '<line x1="8" y1="30" x2="20" y2="30"/>' +
                        '</svg>' +
                    '</div>' +
                    '<span class="text-xs font-bold text-slate-700">' + info.label + ' Slip</span>' +
                    '<div class="w-3.5 h-3.5 rounded-full border-2 border-slate-300 bg-white absolute top-2 right-2 transition-all" data-radio></div>';
                card.addEventListener('click', selectSlip);
                slipContainer.appendChild(card);
            }

            step2Section.classList.remove('hidden');
            step3Section.classList.add('hidden');
            updateStepUI(2);
        });
    });

    function selectSlip() {
        var code = this.getAttribute('data-code');
        var label = this.getAttribute('data-label');
        var price = parseFloat(this.getAttribute('data-price'));
        currentSlip = code;
        slipHidden.value = code;

        // Radio highlight
        document.querySelectorAll('.slip-card').forEach(function(c) {
            var radio = c.querySelector('[data-radio]');
            radio.className = 'w-3.5 h-3.5 rounded-full border-2 border-slate-300 bg-white absolute top-2 right-2 transition-all';
            c.classList.remove('ring-2','ring-blue-500/20','shadow-md');
        });
        var radio = this.querySelector('[data-radio]');
        radio.className = 'w-3.5 h-3.5 rounded-full border-2 border-blue-500 bg-blue-500 absolute top-2 right-2 transition-all shadow-sm';
        this.classList.add('ring-2','ring-blue-500/20','shadow-md');

        // Setup step 3
        var isDemo = code.indexOf('_DEMO') !== -1;
        var isPhone = code.indexOf('_PHONE') !== -1;

        if (isDemo) {
            inputNinPhone.classList.add('hidden');
            inputDemo.classList.remove('hidden');
            inputStepLabel.textContent = 'Step 3 — Supply Demographic Details';
        } else if (isPhone) {
            inputDemo.classList.add('hidden');
            inputNinPhone.classList.remove('hidden');
            searchInput.placeholder = 'PHONE NUMBER (e.g. 08012345678)';
            inputHelper.textContent = "Enter the phone number linked to the NIN.";
            inputStepLabel.textContent = 'Step 3 — Supply Phone Number';
        } else {
            inputDemo.classList.add('hidden');
            inputNinPhone.classList.remove('hidden');
            searchInput.placeholder = 'NIN NUMBER';
            inputHelper.textContent = "We'll never share your details with anyone else.";
            inputStepLabel.textContent = 'Step 3 — Supply ID Number';
        }

        selectedSlipText.textContent = 'Selected: ' + label + ' Slip — \u20A6' + price.toLocaleString('en-NG',{minimumFractionDigits:2});
        step3Section.classList.remove('hidden');
        consentBox.checked = false;
        submitBtn.disabled = true;
        updateStepUI(3);
    }

    window.resetToStep = function(step) {
        if (step <= 1) {
            step2Section.classList.add('hidden');
            step3Section.classList.add('hidden');
            currentMethod = '';
            currentSlip = '';
            document.querySelectorAll('.method-card').forEach(function(c) {
                c.classList.remove('border-blue-500','bg-blue-50/50','ring-2','ring-blue-500/20');
                c.classList.add('border-slate-200','bg-slate-50/50');
            });
            updateStepUI(1);
        } else if (step <= 2) {
            step3Section.classList.add('hidden');
            currentSlip = '';
            slipHidden.value = '';
            document.querySelectorAll('.slip-card').forEach(function(c) {
                var r = c.querySelector('[data-radio]');
                r.className = 'w-3.5 h-3.5 rounded-full border-2 border-slate-300 bg-white absolute top-2 right-2 transition-all';
                c.classList.remove('ring-2','ring-blue-500/20','shadow-md');
            });
            updateStepUI(2);
        }
    };

    // Consent toggles submit
    consentBox.addEventListener('change', function() { submitBtn.disabled = !this.checked; });

    // Form submission (AJAX)
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (!consentBox.checked) return;
        var slipType = slipHidden.value;
        if (!slipType) return;
        var csrf = document.getElementById('csrf_token').value;
        var bodyData = { slip_type: slipType, csrf_token: csrf };

        if (currentMethod === 'demo') {
            var fn = document.getElementById('demo_first_name').value.trim();
            var sn = document.getElementById('demo_surname').value.trim();
            var gn = document.getElementById('demo_gender').value;
            var db = document.getElementById('demo_dob').value;
            if (!fn||!sn||!gn||!db) { alert('Please fill all demographic fields.'); return; }
            bodyData.first_name = fn; bodyData.surname = sn; bodyData.gender = gn; bodyData.dob = db; bodyData.search_value = '';
        } else {
            var sv = searchInput.value.trim();
            if (!sv) { searchInput.focus(); return; }
            bodyData.search_value = sv;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" stroke-dasharray="31.4 31.4" stroke-linecap="round"/></svg> Processing...';
        resultArea.classList.add('hidden');

        fetch('/api/nin-verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(bodyData)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            resetSubmitBtn();
            if (data.status === 'success') {
                resultArea.innerHTML = '<div class="px-4 py-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-700 font-medium">' +
                    '<strong>Success!</strong> ' + esc(data.message) + '<br>Reference: <strong>' + esc(data.reference) + '</strong>' +
                    (data.download ? '<br><a href="'+data.download+'" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-2 px-3 py-1.5 bg-emerald-500 text-white rounded-lg text-xs font-bold hover:bg-emerald-600 transition-colors"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Download PDF</a>' : '') +
                    '</div>';
                resultArea.classList.remove('hidden');
                if (data.download) { var a=document.createElement('a');a.href=data.download;a.download='';a.click(); }
                setTimeout(function(){ location.reload(); }, 2000);
            } else {
                resultArea.innerHTML = '<div class="px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 font-medium">' +
                    '<strong>Error:</strong> ' + esc(data.message) + (data.reference ? '<br>Ref: '+esc(data.reference) : '') + '</div>';
                resultArea.classList.remove('hidden');
            }
        })
        .catch(function() {
            resetSubmitBtn();
            resultArea.innerHTML = '<div class="px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 font-medium">Network error. Please try again.</div>';
            resultArea.classList.remove('hidden');
        });
    });

    function resetSubmitBtn() {
        submitBtn.disabled = !consentBox.checked;
        submitBtn.innerHTML = '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12c0-3.3 2.7-6 6-6 1.8 0 3.4.8 4.5 2"/><path d="M12 10c-1.1 0-2 .9-2 2 0 4.2-1.3 7-3 8.5"/><path d="M12 10c1.1 0 2 .9 2 2 0 3-1 5.5-2.5 7.5"/><path d="M14 14c0 2-1 4-2.5 5.5"/><path d="M18 12c0 4-2 8-5 10"/></svg> Verify';
    }

    function esc(s) { if(!s)return''; var d=document.createElement('div'); d.appendChild(document.createTextNode(s)); return d.innerHTML; }
})();
</script>
</body>
</html>
