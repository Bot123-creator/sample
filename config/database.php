<?php
// ============================================
// Database Configuration
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'paw_pos');

// App Settings
define('APP_NAME', 'PetPOS');
define('APP_VERSION', '1.0.0');
define('STORE_NAME', 'PetHome Supplies');
define('STORE_ADDRESS', '123 Pet Street, Animal City');
define('STORE_PHONE', '+855 16 44 12 17');
define('STORE_EMAIL', 'sonpheaktrabot168@gmail.com');
define('TAX_RATE', 0); // VAT percentage
define('CURRENCY', '$');
define('CURRENCY_R', 'KHR');
define('USD_TO_RIEL', 4000);
define('CURRENCY_CODE', 'PHP');
define('LOW_STOCK_DEFAULT', 10);

define('BASE_URL', 
    (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" .
    $_SERVER['HTTP_HOST'] . "/paw-pos/"
);

// define('BASE_URL', 'http://localhost/paw-pos');
define('UPLOAD_PATH', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_URL . '/uploads/products/');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB

// Session settings
define('SESSION_TIMEOUT', 3600); // 1 hour

// Connect to database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die(json_encode(['error' => 'Database connection failed: ' . mysqli_connect_error()]));
}

mysqli_set_charset($conn, 'utf8mb4');

// Helper: safe escape
function esc($conn, $val) {
    return mysqli_real_escape_string($conn, trim($val));
}

// Helper: generate invoice number
function generateInvoice() {
    return 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// Helper: format currency
function formatCurrency($amount) {
    return CURRENCY . number_format($amount, 2);
}

 /* Convert USD amount to Riel
 */
function to_riel($usd_amount) {
    return $usd_amount * USD_TO_RIEL;
}

/**
 * Format amount in Riel
 */
function format_riel($usd_amount) {
    $riel = to_riel($usd_amount);
    return CURRENCY_R . number_format($riel, 0, '.', ',');
}


// Helper: sanitize output
function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
