<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$errors = [];

$ipePrice = (float) getSetting($pdo, 'IPE_PRICE');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $fullName     = sanitize($_POST['full_name'] ?? '');
        $phoneNumber  = sanitize($_POST['phone_number'] ?? '');
        $nin          = sanitize($_POST['nin'] ?? '');
        $trackingId   = sanitize($_POST['tracking_id'] ?? '');
        $oldTrackingId = sanitize($_POST['old_tracking_id'] ?? '');
        $note         = sanitize($_POST['note'] ?? '');

        if (empty($fullName)) $errors[] = 'Full name is required.';
        if (empty($phoneNumber)) $errors[] = 'Phone number is required.';
        if (empty($nin) || !preg_match('/^\d{11}$/', $nin)) $errors[] = 'Valid 11-digit NIN is required.';
        if (empty($trackingId)) $errors[] = 'Tracking ID is required.';

        if (empty($errors)) {
            if ((float) $wallet['balance'] < $ipePrice) {
                $errors[] = 'Insufficient wallet balance. You need ₦' . number_format($ipePrice, 2) . '. Please fund your wallet.';
            }
        }

        if (empty($errors)) {
            $reference = generateReference('IPE');
            $inputData = [
                'full_name'       => $fullName,
                'phone_number'    => $phoneNumber,
                'nin'             => $nin,
                'tracking_id'     => $trackingId,
                'old_tracking_id' => $oldTrackingId,
                'note'            => $note,
            ];
            $copiedText = "Reference: {$reference}\nJob Type: IPE\nFull Name: {$fullName}\nPhone: {$phoneNumber}\nNIN: {$nin}\nTracking ID: {$trackingId}\nOld Tracking ID: {$oldTrackingId}\nNote: {$note}";
            $debitRef = generateReference('DEB');
            $debited = debitWallet($pdo, $userId, $ipePrice, $debitRef, 'IPE Submission - ' . $reference);
            if ($debited) {
                createSubmission($pdo, $userId, 'IPE', $reference, $inputData, $copiedText, $ipePrice);
                redirectWithMessage('/dashboard/results.php', 'IPE job submitted successfully! Reference: ' . $reference, 'success');
            } else {
                $errors[] = 'Failed to debit wallet. Please try again.';
            }
        }
    }
}

$flash = getFlashMessage();
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Submit IPE — <?= SITE_NAME ?></title>
<?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
</head>
<body>
<div class="app">
  <?php witechSidebar(); ?>
  <main class="main">
    <?php witechTopbar($initials); ?>
    <?php witechAlerts($flash, $errors); ?>

    <h1 class="heading">Submit IPE Job</h1>

    <!-- Price & Balance Strip -->
    <div class="info-strip">
      <div class="info-strip-left">
        <div class="info-strip-icon green">
          <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
        <div>
          <div class="info-lbl">Service Price</div>
          <div class="info-val">&#8358;<?= number_format($ipePrice, 2) ?></div>
        </div>
      </div>
      <div style="text-align:right">
        <div class="info-lbl">Wallet Balance</div>
        <div class="info-val" style="color:#4aba7a">&#8358;<?= number_format((float)($wallet['balance'] ?? 0), 2) ?></div>
      </div>
    </div>

    <!-- Form -->
    <div class="form-card">
      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="form-group">
          <label class="form-label" for="full_name">Full Name *</label>
          <input class="form-input" type="text" id="full_name" name="full_name" value="<?= sanitize($_POST['full_name'] ?? '') ?>" required placeholder="John Doe">
        </div>

        <div class="form-group">
          <label class="form-label" for="phone_number">Phone Number *</label>
          <input class="form-input" type="tel" id="phone_number" name="phone_number" value="<?= sanitize($_POST['phone_number'] ?? '') ?>" required placeholder="08012345678">
        </div>

        <div class="form-group">
          <label class="form-label" for="nin">NIN (11 digits) *</label>
          <input class="form-input" type="text" id="nin" name="nin" value="<?= sanitize($_POST['nin'] ?? '') ?>" required maxlength="11" placeholder="12345678901" inputmode="numeric">
        </div>

        <div class="form-group">
          <label class="form-label" for="tracking_id">Tracking ID *</label>
          <input class="form-input" type="text" id="tracking_id" name="tracking_id" value="<?= sanitize($_POST['tracking_id'] ?? '') ?>" required placeholder="ABC12345">
        </div>

        <div class="form-group">
          <label class="form-label" for="old_tracking_id">Old Tracking ID</label>
          <input class="form-input" type="text" id="old_tracking_id" name="old_tracking_id" value="<?= sanitize($_POST['old_tracking_id'] ?? '') ?>" placeholder="OLD12345 (optional)">
        </div>

        <div class="form-group">
          <label class="form-label" for="note">Note</label>
          <textarea class="form-input" id="note" name="note" rows="3" placeholder="Any additional information..."><?= sanitize($_POST['note'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn-submit">Submit IPE Job &mdash; &#8358;<?= number_format($ipePrice, 2) ?></button>
      </form>
    </div>

  </main>
</div>
<?php witechFooterJS(); ?>
</body>
</html>
