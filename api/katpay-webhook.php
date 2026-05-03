<?php
/**
 * InstantIPE.com.ng - KatPay Webhook Receiver
 * Handles PalmPay virtual account payment notifications
 */

// Prevent auth.php from re-defining INSTANTIPE
if (!defined('INSTANTIPE')) {
    define('INSTANTIPE', true);
}

require_once __DIR__ . '/../includes/config.php';

// --- Database Connection (standalone, no session needed) ---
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
    error_log('Webhook DB Connection Failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Service unavailable']);
    exit;
}

// --- Helper functions for webhook ---
function verifyKatPaySignature(string $timestamp, string $payload, string $signature): bool {
    $computed = hash_hmac('sha256', $timestamp . '.' . $payload, KATPAY_SECRET_KEY);
    return hash_equals($computed, $signature);
}

function logWebhook(PDO $pdo, string $eventType, ?string $eventId, ?string $reference, string $signature, string $timestamp, string $payload, string $status): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO katpay_webhook_logs (event_type, event_id, reference, signature, timestamp_header, payload, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$eventType, $eventId, $reference, $signature, $timestamp, $payload, $status]);
    } catch (\Exception $e) {
        error_log('logWebhook error: ' . $e->getMessage());
    }
}

function hasWalletReferenceBeenUsed(PDO $pdo, string $reference): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM wallet_transactions WHERE reference = ?');
    $stmt->execute([$reference]);
    return (int) $stmt->fetchColumn() > 0;
}

function getWalletByUserId(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare('SELECT * FROM wallets WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function getUserByVirtualAccountNumber(PDO $pdo, string $accountNumber): ?array {
    $stmt = $pdo->prepare('SELECT u.* FROM users u JOIN virtual_accounts va ON va.user_id = u.id WHERE va.account_number = ? AND va.status = ?');
    $stmt->execute([$accountNumber, 'active']);
    return $stmt->fetch() ?: null;
}

function creditWallet(PDO $pdo, int $userId, float $amount, string $reference, string $narration, ?string $provider = null, ?string $providerRef = null, ?string $rawResponse = null): bool {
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

        $stmt = $pdo->prepare('INSERT INTO wallet_transactions (wallet_id, user_id, type, amount, reference, narration, status, provider, provider_reference, opening_balance, closing_balance, raw_response) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$wallet['id'], $userId, 'credit', $amount, $reference, $narration, 'success', $provider, $providerRef, $openBal, $closeBal, $rawResponse]);

        $pdo->commit();
        return true;
    } catch (\Exception $e) {
        $pdo->rollBack();
        error_log('Credit wallet error: ' . $e->getMessage());
        return false;
    }
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Read raw payload
$payload = file_get_contents('php://input');
if (empty($payload)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Empty payload']);
    exit;
}

// Read headers
$signature = $_SERVER['HTTP_X_KATPAY_SIGNATURE'] ?? '';
$timestamp = $_SERVER['HTTP_X_KATPAY_TIMESTAMP'] ?? '';

// Verify signature
if (empty($signature) || empty($timestamp)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Missing signature or timestamp']);
    exit;
}

if (!verifyKatPaySignature($timestamp, $payload, $signature)) {
    // Log failed attempt
    logWebhook($pdo, 'signature_failed', null, null, $signature, $timestamp, $payload, 'failed');
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    exit;
}

// Decode payload
$data = json_decode($payload, true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
    exit;
}

$eventType = $data['event'] ?? $data['event_type'] ?? '';
$eventId   = $data['event_id'] ?? $data['id'] ?? null;

// Only process virtual account payment events
if ($eventType !== 'virtual_account.payment_received') {
    logWebhook($pdo, $eventType, $eventId, null, $signature, $timestamp, $payload, 'ignored');
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'message' => 'Event ignored']);
    exit;
}

// Extract payment details
$paymentData    = $data['data'] ?? $data;
$accountNumber  = $paymentData['account_number'] ?? $paymentData['accountNumber'] ?? '';
$amount         = (float) ($paymentData['amount'] ?? 0);
$reference      = $paymentData['reference'] ?? $paymentData['order_no'] ?? $paymentData['session_id'] ?? '';

if (empty($accountNumber) || $amount <= 0 || empty($reference)) {
    logWebhook($pdo, $eventType, $eventId, $reference, $signature, $timestamp, $payload, 'failed');
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing payment details']);
    exit;
}

// Prevent duplicate credit
if (hasWalletReferenceBeenUsed($pdo, $reference)) {
    logWebhook($pdo, $eventType, $eventId, $reference, $signature, $timestamp, $payload, 'ignored');
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'message' => 'Already processed']);
    exit;
}

// Find user by virtual account
$user = getUserByVirtualAccountNumber($pdo, $accountNumber);
if (!$user) {
    logWebhook($pdo, $eventType, $eventId, $reference, $signature, $timestamp, $payload, 'failed');
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'User not found for account']);
    exit;
}

// Credit wallet
$credited = creditWallet(
    $pdo,
    $user['id'],
    $amount,
    $reference,
    'Wallet funding via PalmPay',
    'katpay',
    $reference,
    $payload
);

if ($credited) {
    logWebhook($pdo, $eventType, $eventId, $reference, $signature, $timestamp, $payload, 'processed');
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Payment processed']);
} else {
    logWebhook($pdo, $eventType, $eventId, $reference, $signature, $timestamp, $payload, 'failed');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to credit wallet']);
}

exit;
