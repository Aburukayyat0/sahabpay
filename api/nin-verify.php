<?php
/**
 * NIN Verification API Handler
 * Called via AJAX from the NIN submission page.
 * Connects to DataVerify API, returns the PDF slip.
 */

define('INSTANTIPE', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$slipType    = $input['slip_type'] ?? '';
$searchValue = $input['search_value'] ?? '';

// Validate CSRF
if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid form submission']);
    exit;
}

// Load DataVerify config
global $DATAVERIFY;

// Map slip types to endpoints and pricing
$slipMap = [
    'NIN_BASIC'          => ['endpoint' => 'nin',   'key' => 'basic',    'price_key' => 'NIN_BASIC_PRICE'],
    'NIN_REGULAR'        => ['endpoint' => 'nin',   'key' => 'regular',  'price_key' => 'NIN_REGULAR_PRICE'],
    'NIN_STANDARD'       => ['endpoint' => 'nin',   'key' => 'standard', 'price_key' => 'NIN_STANDARD_PRICE'],
    'NIN_PREMIUM'        => ['endpoint' => 'nin',   'key' => 'premium',  'price_key' => 'NIN_PREMIUM_PRICE'],
    'VNIN_SLIP'          => ['endpoint' => 'nin',   'key' => 'vnin',     'price_key' => 'VNIN_PRICE'],
    'NIN_REGULAR_PHONE'  => ['endpoint' => 'phone', 'key' => 'regular',  'price_key' => 'NIN_REGULAR_PHONE_PRICE'],
    'NIN_STANDARD_PHONE' => ['endpoint' => 'phone', 'key' => 'standard', 'price_key' => 'NIN_STANDARD_PHONE_PRICE'],
    'NIN_PREMIUM_PHONE'  => ['endpoint' => 'phone', 'key' => 'premium',  'price_key' => 'NIN_PREMIUM_PHONE_PRICE'],
    'NIN_REGULAR_DEMO'   => ['endpoint' => 'demo',  'key' => 'regular',  'price_key' => 'NIN_REGULAR_DEMO_PRICE'],
    'NIN_STANDARD_DEMO'  => ['endpoint' => 'demo',  'key' => 'standard', 'price_key' => 'NIN_STANDARD_DEMO_PRICE'],
    'NIN_PREMIUM_DEMO'   => ['endpoint' => 'demo',  'key' => 'premium',  'price_key' => 'NIN_PREMIUM_DEMO_PRICE'],
];

if (!isset($slipMap[$slipType])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid slip type']);
    exit;
}

$config = $slipMap[$slipType];
$isPhoneType = ($config['endpoint'] === 'phone');
$isDemoType  = ($config['endpoint'] === 'demo');

// Validate search value
if ($isDemoType) {
    $demoFirstName = trim($input['first_name'] ?? '');
    $demoSurname   = trim($input['surname'] ?? '');
    $demoGender    = trim($input['gender'] ?? '');
    $demoDob       = trim($input['dob'] ?? '');
    if (empty($demoFirstName) || empty($demoSurname) || empty($demoGender) || empty($demoDob)) {
        echo json_encode(['status' => 'error', 'message' => 'All demographic fields (first name, surname, gender, DOB) are required']);
        exit;
    }
} elseif ($isPhoneType) {
    if (!preg_match('/^0\d{10}$/', $searchValue)) {
        echo json_encode(['status' => 'error', 'message' => 'A valid 11-digit phone number is required']);
        exit;
    }
} else {
    if (!preg_match('/^\d{11}$/', $searchValue)) {
        echo json_encode(['status' => 'error', 'message' => 'A valid 11-digit NIN is required']);
        exit;
    }
}

// Get price and check balance
$price = (float) getSetting($pdo, $config['price_key']);
if ((float) $wallet['balance'] < $price) {
    echo json_encode(['status' => 'error', 'message' => 'Insufficient wallet balance. You need ₦' . number_format($price, 2)]);
    exit;
}

// Get the DataVerify endpoint URL
$endpointUrl = $DATAVERIFY['endpoints'][$config['endpoint']][$config['key']] ?? null;
if (!$endpointUrl) {
    echo json_encode(['status' => 'error', 'message' => 'Service endpoint not configured']);
    exit;
}

// Generate reference
$reference = generateReference('NIN');

// Debit the wallet first
$debitRef = generateReference('DEB');
$debited = debitWallet($pdo, $userId, $price, $debitRef, 'NIN Slip - ' . $slipType . ' - ' . $reference);
if (!$debited) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to debit wallet. Please try again.']);
    exit;
}

// Create submission record
if ($isDemoType) {
    $inputData = [
        'slip_type'     => $slipType,
        'search_method' => 'demo',
        'first_name'    => $demoFirstName,
        'surname'       => $demoSurname,
        'gender'        => $demoGender,
        'dob'           => $demoDob,
    ];
    $copiedText = "Reference: {$reference}\nSlip Type: {$slipType}\nFirst Name: {$demoFirstName}\nSurname: {$demoSurname}\nGender: {$demoGender}\nDOB: {$demoDob}";
} else {
    $inputData = [
        'slip_type'     => $slipType,
        'search_value'  => $searchValue,
        'search_method' => $isPhoneType ? 'phone' : 'nin',
    ];
    $copiedText = "Reference: {$reference}\nSlip Type: {$slipType}\nSearch Value: {$searchValue}";
}
$submissionId = createSubmission($pdo, $userId, $slipType, $reference, $inputData, $copiedText, $price);

// Call DataVerify API
$apiKey = $DATAVERIFY['api_key'];
if ($isDemoType) {
    $payload = json_encode([
        'api_key'    => $apiKey,
        'first_name' => $demoFirstName,
        'surname'    => $demoSurname,
        'gender'     => $demoGender,
        'dob'        => $demoDob,
    ]);
} else {
    $payload = json_encode([
        'api_key' => $apiKey,
        'nin'     => $searchValue,
    ]);
}

$ch = curl_init($endpointUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload),
    ],
    CURLOPT_TIMEOUT        => 60,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    // Update submission to failed
    $pdo->prepare("UPDATE submissions SET status = 'failed', admin_note = ? WHERE id = ?")->execute(['API connection failed: ' . $curlError, $submissionId]);
    echo json_encode(['status' => 'error', 'message' => 'API connection failed. Your wallet has been debited — please contact support with reference: ' . $reference]);
    exit;
}

$apiResponse = json_decode($response, true);

if (isset($apiResponse['status']) && $apiResponse['status'] === 'success' && !empty($apiResponse['pdf_base64'])) {
    // Save result file
    $uploadsDir = __DIR__ . '/../uploads/results/';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0750, true);
    }

    $fileName = 'nin_slip_' . $reference . '.pdf';
    $filePath = $uploadsDir . $fileName;
    $pdfData = base64_decode($apiResponse['pdf_base64']);
    file_put_contents($filePath, $pdfData);

    // Update submission and create result
    $pdo->prepare("UPDATE submissions SET status = 'done' WHERE id = ?")->execute([$submissionId]);
    $pdo->prepare('INSERT INTO results (submission_id, user_id, result_text, result_file, status) VALUES (?, ?, ?, ?, ?)')->execute([
        $submissionId, $userId, 'NIN Slip generated successfully', $fileName, 'delivered'
    ]);

    echo json_encode([
        'status'    => 'success',
        'message'   => 'NIN slip generated successfully!',
        'reference' => $reference,
        'download'  => '/uploads/results/' . $fileName,
        'pdf_base64' => $apiResponse['pdf_base64'],
    ]);
    exit;

} else {
    $errorMsg = $apiResponse['message'] ?? 'Unknown error from verification API';
    $pdo->prepare("UPDATE submissions SET status = 'failed', admin_note = ? WHERE id = ?")->execute([$errorMsg, $submissionId]);

    echo json_encode([
        'status'    => 'error',
        'message'   => $errorMsg,
        'reference' => $reference,
    ]);
    exit;
}
