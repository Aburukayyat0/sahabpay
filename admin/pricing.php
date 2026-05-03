<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-ui.php';
requireAdmin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));

// All pricing keys with labels and grouping
$priceGroups = [
    'IPE Services' => [
        'IPE_PRICE' => 'IPE Enrollment',
    ],
    'NIN Verification (By NIN)' => [
        'NIN_BASIC_PRICE'    => 'NIN Basic Slip',
        'NIN_REGULAR_PRICE'  => 'NIN Regular Slip',
        'NIN_STANDARD_PRICE' => 'NIN Standard Slip',
        'NIN_PREMIUM_PRICE'  => 'NIN Premium Slip',
        'VNIN_PRICE'         => 'Virtual NIN (vNIN)',
    ],
    'NIN Verification (By Phone)' => [
        'NIN_REGULAR_PHONE_PRICE'  => 'NIN Regular (Phone)',
        'NIN_STANDARD_PHONE_PRICE' => 'NIN Standard (Phone)',
        'NIN_PREMIUM_PHONE_PRICE'  => 'NIN Premium (Phone)',
    ],
    'Validation Services' => [
        'VALIDATION_PRICE' => 'NIN Validation',
    ],
    'BVN Services' => [
        'BVN_VERIFICATION_PRICE' => 'BVN Verification',
        'BVN_MODIFICATION_PRICE' => 'BVN Modification',
        'BVN_AGENT_ONBOARDING_PRICE' => 'BVN Agent Onboarding',
    ],
    'Modification & Attestation' => [
        'NIN_MODIFICATION_PRICE' => 'NIN Modification',
        'DOB_ATTESTATION_PRICE' => 'DOB Attestation',
    ],
];

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST['csrf_token'] ?? '');

    foreach ($priceGroups as $group => $keys) {
        foreach ($keys as $settingKey => $label) {
            $fieldName = 'price_' . $settingKey;
            if (isset($_POST[$fieldName])) {
                $val = trim($_POST[$fieldName]);
                if (!is_numeric($val) || (float)$val < 0) {
                    $errors[] = "$label must be a valid non-negative number.";
                } else {
                    $formatted = number_format((float)$val, 2, '.', '');
                    updateSetting($pdo, $settingKey, $formatted);
                }
            }
        }
    }

    if (empty($errors)) {
        redirectWithMessage('/admin/pricing.php', 'All prices updated successfully.', 'success');
    }
}

// Load current values
$currentPrices = [];
foreach ($priceGroups as $keys) {
    foreach ($keys as $settingKey => $label) {
        $currentPrices[$settingKey] = getSetting($pdo, $settingKey) ?? '0.00';
    }
}

$flash = getFlashMessage();

// Group icon colors
$groupColors = [
    'IPE Services' => 'text-green-500 bg-green-50 dark:bg-green-500/10',
    'NIN Verification (By NIN)' => 'text-blue-500 bg-blue-50 dark:bg-blue-500/10',
    'NIN Verification (By Phone)' => 'text-purple-500 bg-purple-50 dark:bg-purple-500/10',
    'Validation Services' => 'text-amber-500 bg-amber-50 dark:bg-amber-500/10',
    'BVN Services' => 'text-teal-500 bg-teal-50 dark:bg-teal-500/10',
    'Modification & Attestation' => 'text-rose-500 bg-rose-50 dark:bg-rose-500/10',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Service Pricing — <?= SITE_NAME ?></title>
<?php adminCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 min-h-screen flex">

<?php adminSidebar('pricing'); ?>

<!-- Main -->
<div class="flex-1 lg:ml-[72px] flex flex-col min-h-screen">
  <?php adminTopbar($initials, 'Service Pricing', 'Update prices for all services'); ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[700px] w-full mx-auto">
    <?php adminAlerts($flash, $errors); ?>

    <form method="POST" class="space-y-6">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <?php foreach ($priceGroups as $groupName => $keys):
        $color = $groupColors[$groupName] ?? 'text-adm-500 bg-adm-50 dark:bg-adm-500/10';
      ?>
      <div class="animate-slide-up">
        <!-- Group Header -->
        <div class="flex items-center gap-2 mb-3">
          <span class="text-[11px] font-bold text-adm-600 dark:text-adm-400 uppercase tracking-wider"><?= htmlspecialchars($groupName) ?></span>
          <div class="flex-1 h-px bg-slate-100 dark:bg-slate-800"></div>
        </div>

        <!-- Price Cards -->
        <div class="space-y-2">
          <?php foreach ($keys as $settingKey => $label): ?>
          <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center px-4 py-3 gap-3">
              <div class="w-10 h-10 rounded-xl <?= $color ?> flex items-center justify-center flex-shrink-0">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
              </div>
              <div class="flex-1 min-w-0">
                <div class="text-sm font-bold text-slate-700 dark:text-slate-300"><?= htmlspecialchars($label) ?></div>
                <div class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($settingKey) ?></div>
              </div>
              <div class="relative w-[120px] flex-shrink-0">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-300 pointer-events-none">₦</span>
                <input type="text" name="price_<?= $settingKey ?>" value="<?= htmlspecialchars($currentPrices[$settingKey]) ?>"
                       class="w-full pl-7 pr-3 py-2.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-bold text-slate-700 dark:text-slate-300 text-right outline-none focus:border-adm-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-[3px] focus:ring-adm-500/10 transition-all tabular-nums">
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="pt-2 animate-slide-up">
        <button type="submit"
                class="w-full py-3.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-sm font-extrabold shadow-lg shadow-indigo-500/20 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-500/30 active:translate-y-0 transition-all">
          Save All Prices
        </button>
      </div>
    </form>

    <div class="text-center py-6 mt-2">
      <span class="text-[11px] text-slate-300 dark:text-slate-600 font-medium">&copy; <?= date('Y') ?> <?= SITE_NAME ?></span>
    </div>
  </main>
</div>

<?php adminFooterJS(); ?>
</body>
</html>
