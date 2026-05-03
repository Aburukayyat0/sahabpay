<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-ui.php';
requireAdmin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));

// Service groups with setting keys and labels
$serviceGroups = [
    'IPE Services' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'color' => 'emerald',
        'services' => [
            'SERVICE_IPE_ENABLED' => 'IPE Enrollment',
        ],
    ],
    'NIN Verification (By NIN)' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M7 15h0M7 11h0M7 7h0"/><path d="M11 15h6M11 11h6M11 7h6"/></svg>',
        'color' => 'blue',
        'services' => [
            'SERVICE_NIN_BASIC_ENABLED'    => 'NIN Basic Slip',
            'SERVICE_NIN_REGULAR_ENABLED'  => 'NIN Regular Slip',
            'SERVICE_NIN_STANDARD_ENABLED' => 'NIN Standard Slip',
            'SERVICE_NIN_PREMIUM_ENABLED'  => 'NIN Premium Slip',
            'SERVICE_VNIN_ENABLED'         => 'Virtual NIN (vNIN)',
        ],
    ],
    'NIN Verification (By Phone)' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>',
        'color' => 'purple',
        'services' => [
            'SERVICE_NIN_REGULAR_PHONE_ENABLED'  => 'NIN Regular (Phone)',
            'SERVICE_NIN_STANDARD_PHONE_ENABLED' => 'NIN Standard (Phone)',
            'SERVICE_NIN_PREMIUM_PHONE_ENABLED'  => 'NIN Premium (Phone)',
        ],
    ],
    'Validation Services' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        'color' => 'amber',
        'services' => [
            'SERVICE_VALIDATION_ENABLED' => 'NIN Validation',
        ],
    ],
    'BVN Services' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        'color' => 'teal',
        'services' => [
            'SERVICE_BVN_VERIFICATION_ENABLED'    => 'BVN Verification',
            'SERVICE_BVN_MODIFICATION_ENABLED'    => 'BVN Modification',
            'SERVICE_BVN_AGENT_ONBOARDING_ENABLED' => 'BVN Agent Onboarding',
        ],
    ],
    'Modification & Attestation' => [
        'icon' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
        'color' => 'rose',
        'services' => [
            'SERVICE_NIN_MODIFICATION_ENABLED' => 'NIN Modification',
            'SERVICE_DOB_ATTESTATION_ENABLED'  => 'DOB Attestation',
        ],
    ],
];

// Handle AJAX toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_toggle'])) {
    header('Content-Type: application/json');
    $token = $_POST['csrf_token'] ?? '';
    verifyCsrfToken($token);

    $key   = $_POST['service_key'] ?? '';
    $value = $_POST['enabled'] ?? '';

    // Validate key exists in our list
    $validKeys = [];
    foreach ($serviceGroups as $group) {
        foreach ($group['services'] as $k => $l) {
            $validKeys[] = $k;
        }
    }

    if (!in_array($key, $validKeys, true)) {
        echo json_encode(['success' => false, 'error' => 'Invalid service key.']);
        exit;
    }
    if (!in_array($value, ['0', '1'], true)) {
        echo json_encode(['success' => false, 'error' => 'Invalid value.']);
        exit;
    }

    updateSetting($pdo, $key, $value);
    echo json_encode(['success' => true, 'key' => $key, 'enabled' => (int)$value]);
    exit;
}

// Handle bulk toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    verifyCsrfToken($_POST['csrf_token'] ?? '');
    $action = $_POST['bulk_action'];
    $val = ($action === 'enable_all') ? '1' : '0';

    foreach ($serviceGroups as $group) {
        foreach ($group['services'] as $k => $l) {
            updateSetting($pdo, $k, $val);
        }
    }

    $msg = ($val === '1') ? 'All services enabled.' : 'All services disabled.';
    redirectWithMessage('/admin/services.php', $msg, 'success');
}

// Load current values
$serviceStates = [];
foreach ($serviceGroups as $group) {
    foreach ($group['services'] as $k => $l) {
        $serviceStates[$k] = (getSetting($pdo, $k) ?? '1') === '1';
    }
}

$totalServices = count($serviceStates);
$enabledCount  = count(array_filter($serviceStates));
$disabledCount = $totalServices - $enabledCount;

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Service Management — InstantIPE Admin</title>
<?php adminCSS(); ?>
<style>
  .toggle-switch { position: relative; width: 44px; height: 24px; cursor: pointer; }
  .toggle-switch input { opacity: 0; width: 0; height: 0; }
  .toggle-track { position: absolute; inset: 0; border-radius: 12px; background: #cbd5e1; transition: background .25s; }
  .dark .toggle-track { background: #475569; }
  .toggle-switch input:checked + .toggle-track { background: #6366f1; }
  .dark .toggle-switch input:checked + .toggle-track { background: #818cf8; }
  .toggle-knob { position: absolute; top: 2px; left: 2px; width: 20px; height: 20px; border-radius: 50%; background: white; box-shadow: 0 1px 3px rgba(0,0,0,.15); transition: transform .25s; }
  .toggle-switch input:checked ~ .toggle-knob { transform: translateX(20px); }
  .svc-card { transition: all .2s; }
  .svc-card.disabled { opacity: .55; }
  @keyframes statusPulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.5); } }
  .status-pulse { animation: statusPulse .4s ease; }
</style>
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200">

<?php adminSidebar('services'); ?>

<div class="lg:pl-[72px] min-h-screen flex flex-col">
  <?php adminTopbar($initials, 'Service Management', 'Enable or disable services'); ?>

  <main class="flex-1 p-4 lg:p-6 max-w-5xl mx-auto w-full">
    <?php adminAlerts($flash); ?>

    <!-- Summary Stats -->
    <div class="grid grid-cols-3 gap-3 mb-6">
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-center">
        <div class="text-2xl font-bold text-slate-800 dark:text-white"><?= $totalServices ?></div>
        <div class="text-xs font-medium text-slate-400 dark:text-slate-500 mt-1">Total Services</div>
      </div>
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-emerald-200 dark:border-emerald-500/20 p-4 text-center">
        <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400" id="enabledCount"><?= $enabledCount ?></div>
        <div class="text-xs font-medium text-slate-400 dark:text-slate-500 mt-1">Enabled</div>
      </div>
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-red-200 dark:border-red-500/20 p-4 text-center">
        <div class="text-2xl font-bold text-red-500 dark:text-red-400" id="disabledCount"><?= $disabledCount ?></div>
        <div class="text-xs font-medium text-slate-400 dark:text-slate-500 mt-1">Disabled</div>
      </div>
    </div>

    <!-- Bulk Actions -->
    <div class="flex flex-wrap items-center gap-2 mb-6">
      <form method="post" class="inline">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="bulk_action" value="enable_all">
        <button type="submit" class="px-4 py-2 text-sm font-semibold rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition-colors">
          <svg class="w-4 h-4 inline mr-1 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>Enable All
        </button>
      </form>
      <form method="post" class="inline">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="bulk_action" value="disable_all">
        <button type="submit" onclick="return confirm('Disable all services? Users won\'t be able to access any service.')" class="px-4 py-2 text-sm font-semibold rounded-lg bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 border border-red-200 dark:border-red-500/20 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors">
          <svg class="w-4 h-4 inline mr-1 -mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>Disable All
        </button>
      </form>
    </div>

    <!-- Service Groups -->
    <div class="space-y-6">
      <?php
      $colorMap = [
          'emerald' => ['bg' => 'bg-emerald-50 dark:bg-emerald-500/10', 'text' => 'text-emerald-600 dark:text-emerald-400', 'border' => 'border-emerald-200 dark:border-emerald-500/20', 'icon' => 'text-emerald-500 dark:text-emerald-400'],
          'blue'    => ['bg' => 'bg-blue-50 dark:bg-blue-500/10', 'text' => 'text-blue-600 dark:text-blue-400', 'border' => 'border-blue-200 dark:border-blue-500/20', 'icon' => 'text-blue-500 dark:text-blue-400'],
          'purple'  => ['bg' => 'bg-purple-50 dark:bg-purple-500/10', 'text' => 'text-purple-600 dark:text-purple-400', 'border' => 'border-purple-200 dark:border-purple-500/20', 'icon' => 'text-purple-500 dark:text-purple-400'],
          'amber'   => ['bg' => 'bg-amber-50 dark:bg-amber-500/10', 'text' => 'text-amber-600 dark:text-amber-400', 'border' => 'border-amber-200 dark:border-amber-500/20', 'icon' => 'text-amber-500 dark:text-amber-400'],
          'teal'    => ['bg' => 'bg-teal-50 dark:bg-teal-500/10', 'text' => 'text-teal-600 dark:text-teal-400', 'border' => 'border-teal-200 dark:border-teal-500/20', 'icon' => 'text-teal-500 dark:text-teal-400'],
          'rose'    => ['bg' => 'bg-rose-50 dark:bg-rose-500/10', 'text' => 'text-rose-600 dark:text-rose-400', 'border' => 'border-rose-200 dark:border-rose-500/20', 'icon' => 'text-rose-500 dark:text-rose-400'],
      ];
      foreach ($serviceGroups as $groupName => $groupData):
          $c = $colorMap[$groupData['color']];
      ?>
      <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <!-- Group Header -->
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg <?= $c['bg'] ?> flex items-center justify-center <?= $c['icon'] ?>">
            <?= $groupData['icon'] ?>
          </div>
          <div>
            <h3 class="text-sm font-bold text-slate-800 dark:text-white"><?= htmlspecialchars($groupName) ?></h3>
            <p class="text-xs text-slate-400 dark:text-slate-500"><?= count($groupData['services']) ?> service<?= count($groupData['services']) > 1 ? 's' : '' ?></p>
          </div>
        </div>
        <!-- Service Items -->
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
          <?php foreach ($groupData['services'] as $settingKey => $label):
              $isEnabled = $serviceStates[$settingKey];
          ?>
          <div class="svc-card flex items-center justify-between px-5 py-4 <?= !$isEnabled ? 'disabled' : '' ?>" data-key="<?= htmlspecialchars($settingKey) ?>">
            <div class="flex items-center gap-3">
              <span class="w-2 h-2 rounded-full <?= $isEnabled ? 'bg-emerald-400' : 'bg-slate-300 dark:bg-slate-600' ?>" id="dot-<?= htmlspecialchars($settingKey) ?>"></span>
              <div>
                <span class="text-sm font-semibold text-slate-700 dark:text-slate-200"><?= htmlspecialchars($label) ?></span>
                <span class="ml-2 text-[11px] font-medium px-2 py-0.5 rounded-full <?= $isEnabled ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400' ?>" id="badge-<?= htmlspecialchars($settingKey) ?>"><?= $isEnabled ? 'Active' : 'Disabled' ?></span>
              </div>
            </div>
            <label class="toggle-switch">
              <input type="checkbox" <?= $isEnabled ? 'checked' : '' ?> data-key="<?= htmlspecialchars($settingKey) ?>" onchange="toggleService(this)">
              <span class="toggle-track"></span>
              <span class="toggle-knob"></span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </main>
</div>

<?php adminFooterJS(); ?>
<script>
function toggleService(el) {
  var key = el.getAttribute('data-key');
  var enabled = el.checked ? '1' : '0';
  var card = el.closest('.svc-card');
  var dot = document.getElementById('dot-' + key);
  var badge = document.getElementById('badge-' + key);

  // Optimistic UI update
  if (el.checked) {
    card.classList.remove('disabled');
    dot.className = 'w-2 h-2 rounded-full bg-emerald-400 status-pulse';
    badge.className = 'ml-2 text-[11px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    badge.textContent = 'Active';
  } else {
    card.classList.add('disabled');
    dot.className = 'w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600 status-pulse';
    badge.className = 'ml-2 text-[11px] font-medium px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400';
    badge.textContent = 'Disabled';
  }

  // Update counts
  var allChecks = document.querySelectorAll('.toggle-switch input[type=checkbox]');
  var en = 0;
  allChecks.forEach(function(c) { if (c.checked) en++; });
  document.getElementById('enabledCount').textContent = en;
  document.getElementById('disabledCount').textContent = allChecks.length - en;

  // AJAX save
  var fd = new FormData();
  fd.append('ajax_toggle', '1');
  fd.append('csrf_token', '<?= csrfToken() ?>');
  fd.append('service_key', key);
  fd.append('enabled', enabled);

  fetch('/admin/services.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.success) {
        // Revert on failure
        el.checked = !el.checked;
        alert('Failed to update: ' + (data.error || 'Unknown error'));
        location.reload();
      }
    })
    .catch(function() {
      el.checked = !el.checked;
      alert('Network error. Please try again.');
      location.reload();
    });

  // Remove pulse animation
  setTimeout(function() {
    dot.classList.remove('status-pulse');
  }, 500);
}
</script>
</body>
</html>
