<?php
/**
 * SahabData - Authentication & Helper Functions
 */

if (!defined('SAHABDATA')) define('SAHABDATA', true);
require_once __DIR__ . '/config.php';

// --- Database Connection ---
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection Failed: ' . $e->getMessage());
    die('Service temporarily unavailable.');
}

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

// --- CSRF ---
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    return $token !== null && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// --- Sanitize ---
function sanitize(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// --- Flash Messages ---
function setFlashMessage(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlashMessage(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirectWithMessage(string $url, string $message, string $type = 'success'): void {
    setFlashMessage($message, $type);
    header('Location: ' . $url);
    exit;
}

// --- Auth Helpers ---
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirectWithMessage('/login.php', 'Please log in to continue.', 'error');
    }
}

function requireGuest(): void {
    if (isLoggedIn()) {
        header('Location: /dashboard/index.php');
        exit;
    }
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function requireAdmin(): void {
    if (!isAdmin()) {
        redirectWithMessage('/admin/login.php', 'Admin access required.', 'error');
    }
}

function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];

    // Queue welcome notification
    require_once __DIR__ . '/notifications.php';
    $firstName = explode(' ', $user['full_name'])[0];
    queueNotification("Welcome back, {$firstName} 🎉", 'success', 5000);
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// --- User Queries ---
function getUserById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getUserByEmail(PDO $pdo, string $email): ?array {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

function getUserByPhone(PDO $pdo, string $phone): ?array {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE phone = ?');
    $stmt->execute([$phone]);
    return $stmt->fetch() ?: null;
}

// --- Wallet ---
function getWalletByUserId(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare('SELECT * FROM wallets WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function createWallet(PDO $pdo, int $userId): void {
    $stmt = $pdo->prepare('INSERT INTO wallets (user_id, balance) VALUES (?, 0.00)');
    $stmt->execute([$userId]);
}

function debitWallet(PDO $pdo, int $userId, float $amount, string $reference, string $narration): bool {
    $pdo->beginTransaction();
    try {
        $wallet = getWalletByUserId($pdo, $userId);
        if (!$wallet || (float) $wallet['balance'] < $amount) {
            $pdo->rollBack();
            return false;
        }

        $openBal = (float) $wallet['balance'];
        $closeBal = $openBal - $amount;

        $stmt = $pdo->prepare('UPDATE wallets SET balance = ? WHERE id = ? AND balance >= ?');
        $stmt->execute([$closeBal, $wallet['id'], $amount]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }

        $stmt = $pdo->prepare('INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, reference, narration, status, opening_balance, closing_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$wallet['id'], $userId, 'debit', $amount, $reference, $narration, 'success', $openBal, $closeBal]);

        $pdo->commit();
        return true;
    } catch (\Exception $e) {
        $pdo->rollBack();
        error_log('Debit wallet error: ' . $e->getMessage());
        return false;
    }
}

function creditWallet(PDO $pdo, int $userId, float $amount, string $reference, string $narration, ?string $provider = null, ?string $providerRef = null): bool {
    $pdo->beginTransaction();
    try {
        $wallet = getWalletByUserId($pdo, $userId);
        if (!$wallet) {
            $pdo->rollBack();
            return false;
        }

        $openBal = (float) $wallet['balance'];
        $closeBal = $openBal + $amount;

        $stmt = $pdo->prepare('UPDATE wallets SET balance = ? WHERE id = ?');
        $stmt->execute([$closeBal, $wallet['id']]);

        $stmt = $pdo->prepare('INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, reference, narration, status, provider, provider_reference, opening_balance, closing_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$wallet['id'], $userId, 'credit', $amount, $reference, $narration, 'success', $provider, $providerRef, $openBal, $closeBal]);

        $pdo->commit();
        return true;
    } catch (\Exception $e) {
        $pdo->rollBack();
        error_log('Credit wallet error: ' . $e->getMessage());
        return false;
    }
}

// --- Virtual Accounts ---
function getVirtualAccountByUserId(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare('SELECT * FROM virtual_accounts WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function getUserByVirtualAccountNumber(PDO $pdo, string $accountNumber): ?array {
    $stmt = $pdo->prepare('SELECT u.* FROM users u JOIN virtual_accounts va ON va.user_id = u.id WHERE va.account_number = ? AND va.status = ?');
    $stmt->execute([$accountNumber, 'active']);
    return $stmt->fetch() ?: null;
}

function createKatPayVirtualAccount(PDO $pdo, int $userId, string $name, string $email, string $phone): array {
    $headers = [
        'Authorization: Bearer ' . KATPAY_SECRET_KEY,
        'Content-Type: application/json',
        'api-key: ' . KATPAY_PUBLIC_KEY,
    ];

    $payload = json_encode([
        'email'      => $email,
        'name'       => $name,
        'phoneNumber' => $phone,
        'bankCode'   => ['PALMPAY'],
        'merchantID' => KATPAY_MERCHANT_ID,
    ]);

    $ch = curl_init(KATPAY_BASE_URL . '/virtual-accounts');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log('KatPay VA curl error: ' . $curlError);
        // Save as pending
        $stmt = $pdo->prepare('INSERT INTO virtual_accounts (user_id, provider, customer_email, customer_phone, status, raw_response) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, 'katpay', $email, $phone, 'failed', 'curl_error: ' . $curlError]);
        return ['success' => false, 'error' => 'Connection failed'];
    }

    $apiResponse = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && isset($apiResponse['data'])) {
        $vaData = $apiResponse['data'];
        $accountNumber = $vaData['account_number'] ?? $vaData['accountNumber'] ?? null;
        $accountName   = $vaData['account_name'] ?? $vaData['accountName'] ?? $name;
        $bankName      = $vaData['bank_name'] ?? $vaData['bankName'] ?? 'PalmPay';
        $providerRef   = $vaData['provider_reference'] ?? $vaData['reference'] ?? null;

        $stmt = $pdo->prepare('INSERT INTO virtual_accounts (user_id, provider, account_name, account_number, bank_name, provider_reference, customer_email, customer_phone, status, raw_response) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, 'katpay', $accountName, $accountNumber, $bankName, $providerRef, $email, $phone, 'active', $response]);

        return ['success' => true, 'data' => $vaData];
    } else {
        $errorMsg = $apiResponse['message'] ?? 'Unknown error';
        $stmt = $pdo->prepare('INSERT INTO virtual_accounts (user_id, provider, customer_email, customer_phone, status, raw_response) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, 'katpay', $email, $phone, 'failed', $response]);
        return ['success' => false, 'error' => $errorMsg];
    }
}

// --- Submissions ---
function createSubmission(PDO $pdo, int $userId, string $jobType, string $reference, array $inputData, string $copiedText, float $amount): int {
    $stmt = $pdo->prepare('INSERT INTO submissions (user_id, job_type, reference, full_input, copied_text, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $jobType, $reference, json_encode($inputData), $copiedText, $amount, 'pending']);
    return (int) $pdo->lastInsertId();
}

function getUserSubmissions(PDO $pdo, int $userId, int $limit = 10): array {
    $stmt = $pdo->prepare('SELECT * FROM submissions WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

function getUserResults(PDO $pdo, int $userId, int $limit = 10): array {
    $stmt = $pdo->prepare('SELECT r.*, s.reference, s.job_type FROM results r JOIN submissions s ON s.id = r.submission_id WHERE r.user_id = ? ORDER BY r.created_at DESC LIMIT ?');
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

// --- Transactions ---
function getWalletTransactions(PDO $pdo, int $userId, int $limit = 50): array {
    $stmt = $pdo->prepare('SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

// --- Settings ---
function getSetting(PDO $pdo, string $key): ?string {
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : null;
}

function updateSetting(PDO $pdo, string $key, string $value): bool {
    $stmt = $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
    return $stmt->execute([$value, $key]);
}

// --- Password Reset ---
function createPasswordResetToken(PDO $pdo, string $email): ?string {
    // Invalidate any existing tokens for this email
    $pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0')->execute([$email]);

    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $stmt = $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
    $stmt->execute([$email, $token, $expiresAt]);

    return $token;
}

function validatePasswordResetToken(PDO $pdo, string $token): ?array {
    $stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()');
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function resetPasswordWithToken(PDO $pdo, string $token, string $newPassword): bool {
    $reset = validatePasswordResetToken($pdo, $token);
    if (!$reset) return false;

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
    $stmt->execute([$hash, $reset['email']]);

    // Mark token as used
    $pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = ?')->execute([$reset['id']]);

    return true;
}

function sendPasswordResetEmail(string $email, string $token): bool {
    $resetUrl = BASE_URL . '/reset-password.php?token=' . urlencode($token);
    $subject  = 'Password Reset — ' . SITE_NAME;
    $headers  = "From: no-reply@instantipe.com.ng\r\n";
    $headers .= "Reply-To: support@instantipe.com.ng\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    $body = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Inter,Arial,sans-serif;background:#f1f5f9;padding:40px 0">'
        . '<div style="max-width:480px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.06)">'
        . '<div style="background:linear-gradient(135deg,#4338ca,#7c3aed);padding:32px 24px;text-align:center">'
        . '<div style="width:56px;height:56px;border-radius:14px;background:rgba(255,255,255,.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">'
        . '<span style="color:#fff;font-size:18px;font-weight:800">IP</span></div>'
        . '<h1 style="color:#fff;font-size:20px;font-weight:800;margin:0">Password Reset</h1>'
        . '<p style="color:rgba(255,255,255,.6);font-size:13px;margin:6px 0 0">Reset your ' . SITE_NAME . ' account password</p></div>'
        . '<div style="padding:28px 24px">'
        . '<p style="color:#334155;font-size:14px;line-height:1.6;margin:0 0 20px">You requested a password reset. Click the button below to create a new password. This link expires in <strong>1 hour</strong>.</p>'
        . '<div style="text-align:center;margin:24px 0">'
        . '<a href="' . htmlspecialchars($resetUrl) . '" style="display:inline-block;background:linear-gradient(135deg,#4338ca,#7c3aed);color:#fff;text-decoration:none;padding:14px 36px;border-radius:12px;font-size:14px;font-weight:700;box-shadow:0 4px 14px rgba(79,70,229,.25)">Reset Password</a></div>'
        . '<p style="color:#94a3b8;font-size:12px;line-height:1.5;margin:20px 0 0">If you didn\'t request this, you can safely ignore this email. Your password will remain unchanged.</p>'
        . '<div style="margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9">'
        . '<p style="color:#cbd5e1;font-size:11px;margin:0">Or copy this link:<br><span style="color:#6366f1;word-break:break-all">' . htmlspecialchars($resetUrl) . '</span></p></div>'
        . '</div></div></body></html>';

    return mail($email, $subject, $body, $headers);
}

// --- Reference Generator ---
function generateReference(string $prefix = 'REF'): string {
    return $prefix . '_' . strtoupper(bin2hex(random_bytes(4))) . '_' . time();
}
