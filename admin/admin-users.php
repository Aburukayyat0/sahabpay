<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-ui.php';
requireAdmin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));

// ─── AJAX API ────────────────────────────────────────────────────────────
if (isset($_GET['api'])) {
    header('Content-Type: application/json');

    if (!verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token']);
        exit;
    }

    $action = $_GET['api'];

    // ── List users ──
    if ($action === 'list') {
        $search = trim($_GET['q'] ?? '');
        $role   = trim($_GET['role'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = (int)$search;
        }
        if (in_array($role, ['user', 'admin'])) {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        if (in_array($status, ['active', 'suspended', 'banned'])) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }

        $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$whereSQL}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at,
            COALESCE(w.balance, 0) AS balance
            FROM users u LEFT JOIN wallets w ON w.user_id = u.id
            {$whereSQL} ORDER BY u.id DESC LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        echo json_encode([
            'users' => $users,
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, ceil($total / $limit))
        ]);
        exit;
    }

    // ── Get single user ──
    if ($action === 'get' && isset($_GET['id'])) {
        $u = getUserById($pdo, (int)$_GET['id']);
        if (!$u) {
            echo json_encode(['error' => 'User not found']);
            exit;
        }
        $w = getWalletByUserId($pdo, $u['id']);
        $u['balance'] = $w ? (float)$w['balance'] : 0;
        unset($u['password']);
        echo json_encode(['user' => $u]);
        exit;
    }

    // ── Update user ──
    if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $editId    = (int)($data['id'] ?? 0);
        $fullName  = trim($data['full_name'] ?? '');
        $email     = trim($data['email'] ?? '');
        $phone     = trim($data['phone'] ?? '');
        $role      = trim($data['role'] ?? '');
        $status    = trim($data['status'] ?? '');
        $newPass   = $data['password'] ?? '';

        if ($editId < 1) {
            echo json_encode(['error' => 'Invalid user ID']);
            exit;
        }

        $target = getUserById($pdo, $editId);
        if (!$target) {
            echo json_encode(['error' => 'User not found']);
            exit;
        }

        $errors = [];

        if (empty($fullName) || mb_strlen($fullName) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        }
        if (empty($phone) || !preg_match('/^0[789]\d{9}$/', $phone)) {
            $errors[] = 'Valid Nigerian phone number required (e.g. 08012345678).';
        }
        if (!in_array($role, ['user', 'admin'])) {
            $errors[] = 'Invalid role.';
        }
        if (!in_array($status, ['active', 'suspended', 'banned'])) {
            $errors[] = 'Invalid status.';
        }
        if ($newPass !== '' && strlen($newPass) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }

        // Check unique email
        if (strtolower($email) !== strtolower($target['email'])) {
            $ex = getUserByEmail($pdo, $email);
            if ($ex) $errors[] = 'Email already in use by another account.';
        }
        // Check unique phone
        if ($phone !== $target['phone']) {
            $ex = getUserByPhone($pdo, $phone);
            if ($ex) $errors[] = 'Phone number already in use by another account.';
        }

        if (!empty($errors)) {
            echo json_encode(['error' => implode(' ', $errors)]);
            exit;
        }

        if ($newPass !== '') {
            $stmt = $pdo->prepare('UPDATE users SET full_name=?, email=?, phone=?, role=?, status=?, password=? WHERE id=?');
            $stmt->execute([$fullName, $email, $phone, $role, $status, password_hash($newPass, PASSWORD_DEFAULT), $editId]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET full_name=?, email=?, phone=?, role=?, status=? WHERE id=?');
            $stmt->execute([$fullName, $email, $phone, $role, $status, $editId]);
        }

        echo json_encode(['success' => true, 'message' => 'User updated successfully.']);
        exit;
    }

    // ── Delete user ──
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $delId = (int)($data['id'] ?? 0);

        if ($delId < 1) {
            echo json_encode(['error' => 'Invalid user ID']);
            exit;
        }

        if ($delId === $userId) {
            echo json_encode(['error' => 'You cannot delete your own account.']);
            exit;
        }

        $target = getUserById($pdo, $delId);
        if (!$target) {
            echo json_encode(['error' => 'User not found']);
            exit;
        }

        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$delId]);

        echo json_encode(['success' => true, 'message' => 'User #' . $delId . ' deleted successfully.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Users — <?= SITE_NAME ?></title>
<?php adminCSS(); ?>
<style>
  .tbl-scroll::-webkit-scrollbar { height: 6px; }
  .tbl-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9px; }
  .dark .tbl-scroll::-webkit-scrollbar-thumb { background: #334155; }
</style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 min-h-screen flex">

<?php adminSidebar('users'); ?>

<!-- Main -->
<div class="flex-1 lg:ml-[72px] flex flex-col min-h-screen">
  <?php adminTopbar($initials, 'Manage Users', 'View, search, and edit all users'); ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1200px] w-full mx-auto">
    <?php adminAlerts($flash); ?>

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-5 flex-wrap gap-3 animate-slide-up">
      <div>
        <h2 class="text-xl font-extrabold text-slate-800 dark:text-white tracking-tight">User Management</h2>
        <p class="text-sm text-slate-400 mt-0.5">Search, filter, and manage all registered users.</p>
      </div>
      <div id="totalPill" class="text-xs font-bold text-adm-600 dark:text-adm-400 bg-adm-50 dark:bg-adm-500/10 px-3 py-1.5 rounded-full">0 users</div>
    </div>

    <!-- Toolbar -->
    <div class="flex items-center gap-3 mb-4 flex-wrap animate-slide-up">
      <div class="relative flex-1 min-w-[200px] max-w-[380px]">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-300 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="searchInput" placeholder="Search by name, email, phone, or ID…"
               class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-700 dark:text-slate-300 placeholder-slate-300 dark:placeholder-slate-600 outline-none focus:border-adm-500 focus:ring-[3px] focus:ring-adm-500/10 transition-all">
      </div>
      <select id="roleFilter" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-700 dark:text-slate-300 outline-none focus:border-adm-500 cursor-pointer">
        <option value="">All Roles</option>
        <option value="user">Users</option>
        <option value="admin">Admins</option>
      </select>
      <select id="statusFilter" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-700 dark:text-slate-300 outline-none focus:border-adm-500 cursor-pointer">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="suspended">Suspended</option>
        <option value="banned">Banned</option>
      </select>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden animate-slide-up">
      <div class="tbl-scroll overflow-x-auto">
        <table class="w-full text-left min-w-[700px]">
          <thead class="bg-slate-50 dark:bg-slate-800/50">
            <tr>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">ID</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">User</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Phone</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Role</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Status</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Balance</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Joined</th>
              <th class="px-4 py-2.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Action</th>
            </tr>
          </thead>
          <tbody id="usersBody" class="divide-y divide-slate-50 dark:divide-slate-800">
            <tr><td colspan="8" class="px-4 py-8 text-center">
              <div class="inline-block w-5 h-5 border-2 border-slate-200 dark:border-slate-700 border-t-adm-500 rounded-full animate-spin"></div>
            </td></tr>
          </tbody>
        </table>
      </div>
      <div id="pagination" class="flex items-center justify-center gap-1.5 px-4 py-3 border-t border-slate-100 dark:border-slate-800"></div>
    </div>
  </main>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[500] hidden items-center justify-center p-4">
  <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-[520px] max-h-[90vh] overflow-y-auto shadow-2xl animate-scale-in">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 dark:border-slate-800">
      <h3 class="text-sm font-bold text-slate-800 dark:text-white">Edit User <span id="editUserId" class="text-slate-400"></span></h3>
      <button class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-400 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 transition-all" onclick="closeModal()">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="p-5">
      <div id="editAlert" class="mb-3"></div>
      <input type="hidden" id="editId">

      <div class="mb-3.5">
        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">Full Name</label>
        <input type="text" id="editName" placeholder="Full name"
               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 placeholder-slate-300 outline-none focus:border-adm-500 focus:ring-[3px] focus:ring-adm-500/10 transition-all">
      </div>
      <div class="mb-3.5">
        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">Email Address</label>
        <input type="email" id="editEmail" placeholder="email@example.com"
               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 placeholder-slate-300 outline-none focus:border-adm-500 focus:ring-[3px] focus:ring-adm-500/10 transition-all">
      </div>
      <div class="mb-3.5">
        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">Phone Number</label>
        <input type="tel" id="editPhone" placeholder="08012345678"
               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 placeholder-slate-300 outline-none focus:border-adm-500 focus:ring-[3px] focus:ring-adm-500/10 transition-all">
      </div>
      <div class="grid grid-cols-2 gap-3 mb-3.5">
        <div>
          <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">Role</label>
          <select id="editRole" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 outline-none focus:border-adm-500 cursor-pointer">
            <option value="user">User</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div>
          <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">Status</label>
          <select id="editStatus" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 outline-none focus:border-adm-500 cursor-pointer">
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="banned">Banned</option>
          </select>
        </div>
      </div>
      <div class="mb-4">
        <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1.5">New Password <span class="normal-case font-normal text-slate-300">(leave blank to keep current)</span></label>
        <input type="password" id="editPassword" placeholder="••••••••" autocomplete="new-password"
               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-300 placeholder-slate-300 outline-none focus:border-adm-500 focus:ring-[3px] focus:ring-adm-500/10 transition-all">
      </div>
    </div>
    <div class="flex items-center justify-end gap-2 px-5 py-3 border-t border-slate-100 dark:border-slate-800">
      <button onclick="closeModal()" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">Cancel</button>
      <button id="saveBtn" onclick="saveUser()" class="px-5 py-2 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-xs font-bold shadow-md shadow-indigo-500/20 hover:-translate-y-0.5 hover:shadow-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:translate-y-0">Save Changes</button>
    </div>
  </div>
</div>

<?php adminFooterJS(); ?>

<script>
var CSRF = '<?= csrfToken() ?>';
var currentPage = 1;
var debounceTimer;

function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

/* Load Users */
function loadUsers(page) {
  currentPage = page || 1;
  var q = document.getElementById('searchInput').value.trim();
  var role = document.getElementById('roleFilter').value;
  var status = document.getElementById('statusFilter').value;
  var params = new URLSearchParams({ page: currentPage });
  if (q) params.set('q', q);
  if (role) params.set('role', role);
  if (status) params.set('status', status);

  document.getElementById('usersBody').innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center"><div class="inline-block w-5 h-5 border-2 border-slate-200 dark:border-slate-700 border-t-adm-500 rounded-full animate-spin"></div></td></tr>';

  fetch('/admin/admin-users.php?api=list&' + params.toString(), {
    headers: { 'X-CSRF-TOKEN': CSRF }
  })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.error) { alert(d.error); return; }
    document.getElementById('totalPill').textContent = d.total + ' user' + (d.total !== 1 ? 's' : '');
    renderTable(d.users);
    renderPagination(d.page, d.pages);
  })
  .catch(function() {
    document.getElementById('usersBody').innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-xs text-red-500 font-semibold">Failed to load users.</td></tr>';
  });
}

function renderTable(users) {
  var tb = document.getElementById('usersBody');
  if (!users.length) {
    tb.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-xs text-slate-400">No users found.</td></tr>';
    return;
  }
  var html = '';
  users.forEach(function(u) {
    var date = new Date(u.created_at);
    var dateStr = date.toLocaleDateString('en-NG', { day:'numeric', month:'short', year:'numeric' });
    var bal = parseFloat(u.balance || 0).toLocaleString('en-NG', { minimumFractionDigits:2, maximumFractionDigits:2 });

    var statusCls = u.status === 'active' ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : u.status === 'suspended' ? 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400'
                  : 'bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400';

    var roleCls = u.role === 'admin' ? 'bg-purple-50 dark:bg-purple-500/10 text-purple-600 dark:text-purple-400'
                : 'bg-blue-50 dark:bg-blue-500/10 text-blue-500 dark:text-blue-400';

    html += '<tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">';
    html += '<td class="px-4 py-2.5 text-xs font-semibold text-slate-400">#' + u.id + '</td>';
    html += '<td class="px-4 py-2.5"><span class="block text-xs font-semibold text-slate-700 dark:text-slate-300">' + esc(u.full_name) + '</span><span class="block text-[10px] text-slate-400">' + esc(u.email) + '</span></td>';
    html += '<td class="px-4 py-2.5 text-xs text-slate-500">' + esc(u.phone) + '</td>';
    html += '<td class="px-4 py-2.5"><span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase ' + roleCls + '">' + esc(u.role) + '</span></td>';
    html += '<td class="px-4 py-2.5"><span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase ' + statusCls + '">' + esc(u.status) + '</span></td>';
    html += '<td class="px-4 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-300 tabular-nums">\u20A6' + bal + '</td>';
    html += '<td class="px-4 py-2.5 text-[11px] text-slate-400">' + dateStr + '</td>';
    html += '<td class="px-4 py-2.5"><div class="flex gap-1">';
    html += '<button onclick="editUser(' + u.id + ')" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-400 hover:bg-adm-50 dark:hover:bg-adm-500/10 hover:text-adm-500 transition-all" title="Edit"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></button>';
    html += '<button onclick="deleteUser(' + u.id + ',\'' + esc(u.full_name).replace(/'/g, "\\'") + '\')" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-400 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-500 transition-all" title="Delete"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg></button>';
    html += '</div></td>';
    html += '</tr>';
  });
  tb.innerHTML = html;
}

function renderPagination(page, pages) {
  var pg = document.getElementById('pagination');
  if (pages <= 1) { pg.innerHTML = ''; return; }
  var html = '';
  var cls = 'min-w-[34px] h-[34px] rounded-lg border text-xs font-semibold flex items-center justify-center transition-all';
  var defCls = cls + ' border-slate-200 dark:border-slate-700 text-slate-400 hover:bg-adm-50 dark:hover:bg-adm-500/10 hover:text-adm-500 cursor-pointer';
  var actCls = cls + ' bg-adm-600 text-white border-adm-600 cursor-default';
  var disCls = cls + ' border-slate-100 dark:border-slate-800 text-slate-200 dark:text-slate-700 cursor-not-allowed';

  html += '<button class="' + (page <= 1 ? disCls : defCls) + '" ' + (page <= 1 ? 'disabled' : 'onclick="loadUsers(' + (page-1) + ')"') + '><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg></button>';

  var start = Math.max(1, page-2), end = Math.min(pages, page+2);
  if (start > 1) { html += '<button class="' + defCls + '" onclick="loadUsers(1)">1</button>'; if (start > 2) html += '<span class="text-xs text-slate-300 px-1">…</span>'; }
  for (var i = start; i <= end; i++) {
    html += '<button class="' + (i === page ? actCls : defCls) + '" ' + (i !== page ? 'onclick="loadUsers(' + i + ')"' : '') + '>' + i + '</button>';
  }
  if (end < pages) { if (end < pages-1) html += '<span class="text-xs text-slate-300 px-1">…</span>'; html += '<button class="' + defCls + '" onclick="loadUsers(' + pages + ')">' + pages + '</button>'; }

  html += '<button class="' + (page >= pages ? disCls : defCls) + '" ' + (page >= pages ? 'disabled' : 'onclick="loadUsers(' + (page+1) + ')"') + '><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg></button>';
  pg.innerHTML = html;
}

/* Edit User */
function editUser(id) {
  document.getElementById('editAlert').innerHTML = '';
  document.getElementById('editModal').classList.remove('hidden');
  document.getElementById('editModal').classList.add('flex');
  document.getElementById('saveBtn').disabled = true;
  document.getElementById('editUserId').textContent = '#' + id;

  fetch('/admin/admin-users.php?api=get&id=' + id, { headers: { 'X-CSRF-TOKEN': CSRF } })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.error) { document.getElementById('editAlert').innerHTML = '<div class="px-3 py-2 rounded-lg bg-red-50 text-xs text-red-500 font-semibold">' + esc(d.error) + '</div>'; return; }
    var u = d.user;
    document.getElementById('editId').value = u.id;
    document.getElementById('editName').value = u.full_name;
    document.getElementById('editEmail').value = u.email;
    document.getElementById('editPhone').value = u.phone;
    document.getElementById('editRole').value = u.role;
    document.getElementById('editStatus').value = u.status;
    document.getElementById('editPassword').value = '';
    document.getElementById('saveBtn').disabled = false;
  });
}

function closeModal() {
  document.getElementById('editModal').classList.add('hidden');
  document.getElementById('editModal').classList.remove('flex');
}

function saveUser() {
  var btn = document.getElementById('saveBtn');
  btn.disabled = true;
  btn.textContent = 'Saving…';

  var data = {
    id: parseInt(document.getElementById('editId').value),
    full_name: document.getElementById('editName').value,
    email: document.getElementById('editEmail').value,
    phone: document.getElementById('editPhone').value,
    role: document.getElementById('editRole').value,
    status: document.getElementById('editStatus').value,
    password: document.getElementById('editPassword').value
  };

  fetch('/admin/admin-users.php?api=update', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: JSON.stringify(data)
  })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.error) {
      document.getElementById('editAlert').innerHTML = '<div class="px-3 py-2 rounded-lg bg-red-50 dark:bg-red-500/10 text-xs text-red-500 font-semibold">' + esc(d.error) + '</div>';
      btn.disabled = false;
      btn.textContent = 'Save Changes';
      return;
    }
    closeModal();
    loadUsers(currentPage);
  })
  .catch(function() {
    document.getElementById('editAlert').innerHTML = '<div class="px-3 py-2 rounded-lg bg-red-50 text-xs text-red-500 font-semibold">Network error. Try again.</div>';
    btn.disabled = false;
    btn.textContent = 'Save Changes';
  });
}

/* Delete User */
function deleteUser(id, name) {
  if (!confirm('Delete user "' + name + '" (#' + id + ')? This cannot be undone.')) return;

  fetch('/admin/admin-users.php?api=delete', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: JSON.stringify({ id: id })
  })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.error) { alert(d.error); return; }
    loadUsers(currentPage);
  });
}

/* Event Listeners */
document.getElementById('searchInput').addEventListener('input', function() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(function() { loadUsers(1); }, 350);
});
document.getElementById('roleFilter').addEventListener('change', function() { loadUsers(1); });
document.getElementById('statusFilter').addEventListener('change', function() { loadUsers(1); });

// Close modal on overlay click
document.getElementById('editModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

// Initial load
loadUsers(1);
</script>
</body>
</html>
