<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($fullName) || strlen($fullName) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (!empty($phone) && !preg_match('/^0[789]\d{9}$/', $phone)) {
            $errors[] = 'Invalid phone number format.';
        }

        if (!empty($newPassword)) {
            if (strlen($newPassword) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Passwords do not match.';
            }
        }

        if (empty($errors)) {
            if (!empty($phone) && $phone !== $user['phone']) {
                $existing = getUserByPhone($pdo, $phone);
                if ($existing) {
                    $errors[] = 'Phone number already in use by another account.';
                }
            }
        }

        if (empty($errors)) {
            if (!empty($newPassword)) {
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, password = ? WHERE id = ?');
                $stmt->execute([$fullName, $phone ?: $user['phone'], password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
                $stmt->execute([$fullName, $phone ?: $user['phone'], $userId]);
            }

            $_SESSION['full_name'] = $fullName;
            redirectWithMessage('/dashboard/profile.php', 'Profile updated successfully!', 'success');
        }
    }
}

$flash = getFlashMessage();
$nameParts = explode(' ', $user['full_name']);
$initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?= SITE_NAME ?></title>
    <?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body class="bg-slate-50 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Profile'); ?>
    <div class="p-4 lg:p-6 max-w-[920px]">
    <?php witechAlerts($flash, $errors); ?>

    <!-- Profile Header -->
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-2xl p-6 mb-6 text-white shadow-lg shadow-blue-500/20 animate-slide-up">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-white/20 backdrop-blur flex items-center justify-center text-2xl font-extrabold"><?= $initials ?></div>
            <div>
                <h2 class="text-lg font-bold"><?= sanitize($user['full_name']) ?></h2>
                <p class="text-blue-100 text-sm"><?= sanitize($user['email']) ?></p>
                <p class="text-blue-200 text-xs mt-0.5">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 animate-slide-up" style="animation-delay: 80ms; animation-fill-mode: both;">
        <h3 class="text-base font-bold text-slate-800 mb-5">Edit Profile</h3>
        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="full_name">Full Name</label>
                <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="text" id="full_name" name="full_name" value="<?= sanitize($user['full_name']) ?>" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="email">Email (cannot be changed)</label>
                <input class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-sm text-slate-500 cursor-not-allowed" type="email" id="email" value="<?= sanitize($user['email']) ?>" disabled>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="phone">Phone Number</label>
                <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="tel" id="phone" name="phone" value="<?= sanitize($user['phone']) ?>">
            </div>

            <div class="border-t border-slate-100 pt-4 mt-4">
                <p class="text-sm font-bold text-slate-700 mb-3">Change Password <span class="text-xs font-normal text-slate-400">(leave blank to keep current)</span></p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="new_password">New Password</label>
                        <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="password" id="new_password" name="new_password" placeholder="Min. 8 characters">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="confirm_password">Confirm New Password</label>
                        <input class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 outline-none transition-all focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-500/10" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password">
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-blue-500/25 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                Update Profile
            </button>
        </form>
    </div>

    </div>
  </main>
</div>
<?php witechFooterJS(); ?>
</body>
</html>
