<?php
/**
 * SahabData Platform — Configuration File
 * Environment-based configuration for security and flexibility
 */

// Prevent direct access
if (!defined('SAHABDATA')) {
    die('Direct access not permitted.');
}

// --- Load .env file ---
$dotenv_path = __DIR__ . '/../.env';
if (file_exists($dotenv_path)) {
    $env_lines = file($dotenv_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \"\n\r");
            putenv("$key=$value");
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
            }
        }
    }
}

// --- Helper function for env variables ---
function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key) ?? $default;
    if ($value === 'true') return true;
    if ($value === 'false') return false;
    if ($value === 'null') return null;
    return $value;
}

// --- Database ---
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'ipey'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// --- Site Configuration ---
define('SITE_NAME', env('SITE_NAME', 'SahabData'));
define('SITE_DOMAIN', env('SITE_DOMAIN', 'sahabdata.com.ng'));
define('BASE_URL', env('BASE_URL', 'https://sahabdata.com.ng'));

// --- Theme Configuration ---
define('THEME_PRIMARY', env('THEME_PRIMARY', '#1E3A5F'));
define('THEME_ACCENT', env('THEME_ACCENT', '#F59E0B'));

// --- DataVerify ---
$DATAVERIFY = [
    'api_key' => env('DATAVERIFY_API_KEY', 'YOUR_DATAVERIFY_API_KEY_HERE'),
    'endpoints' => [
        'nin' => [
            'basic'    => 'https://dataverify.com.ng/developers/nin_slips/nin_basic_slip',
            'regular'  => 'https://dataverify.com.ng/developers/nin_slips/nin_regular',
            'standard' => 'https://dataverify.com.ng/developers/nin_slips/nin_standard',
            'premium'  => 'https://dataverify.com.ng/developers/nin_slips/nin_premium',
            'vnin'     => 'https://dataverify.com.ng/developers/nin_slips/vnin_slip',
        ],
        'phone' => [
            'regular'  => 'https://dataverify.com.ng/developers/nin_slips/nin_regular_phone',
            'standard' => 'https://dataverify.com.ng/developers/nin_slips/nin_standard_phone',
            'premium'  => 'https://dataverify.com.ng/developers/nin_slips/nin_premium_phone',
        ],
        'demo' => [
            'regular'  => 'https://dataverify.com.ng/developers/nin_slips/nin_regular_demo',
            'standard' => 'https://dataverify.com.ng/developers/nin_slips/nin_standard_demo',
            'premium'  => 'https://dataverify.com.ng/developers/nin_slips/nin_premium_demo',
        ],
    ],
];

// --- Paystack (Phase 2) ---
define('PAYSTACK_PUBLIC_KEY', env('PAYSTACK_PUBLIC_KEY', 'pk_test_placeholder'));
define('PAYSTACK_SECRET_KEY', env('PAYSTACK_SECRET_KEY', 'sk_test_placeholder'));
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');

// --- KatPay (Legacy/Backup) ---
define('KATPAY_BASE_URL', env('KATPAY_BASE_URL', 'https://api.katpay.co/v1'));
define('KATPAY_PUBLIC_KEY', env('KATPAY_PUBLIC_KEY', 'pk_live_placeholder'));
define('KATPAY_SECRET_KEY', env('KATPAY_SECRET_KEY', 'secret_placeholder'));
define('KATPAY_MERCHANT_ID', env('KATPAY_MERCHANT_ID', 'KAT_PLACEHOLDER'));
define('KATPAY_WEBHOOK_URL', BASE_URL . '/api/katpay-webhook.php');

// --- File uploads ---
define('UPLOAD_DIR', __DIR__ . '/../uploads/results/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);
