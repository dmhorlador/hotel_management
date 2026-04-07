<?php
// ============================================================
// Hotel Reservation System - Configuration
// ============================================================

// ---- Database Configuration ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---- Application Settings ----
define('APP_NAME', 'Grand Horizon Hotel');
define('APP_URL', 'http://localhost/hotel');
define('APP_VERSION', '1.0.0');
define('TAX_RATE', 0.12); // 12% tax

// ---- Session Security ----
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'GHH_SESSION');

// ---- PayPal Configuration ----
// Set PAYPAL_MODE to 'sandbox' for testing, 'live' for production
define('PAYPAL_MODE', 'sandbox');
define('PAYPAL_CLIENT_ID', 'YOUR_PAYPAL_SANDBOX_CLIENT_ID');
define('PAYPAL_CLIENT_SECRET', 'YOUR_PAYPAL_SANDBOX_SECRET');
define('PAYPAL_CURRENCY', 'USD');

// PayPal API URLs
define('PAYPAL_API_BASE', PAYPAL_MODE === 'live'
    ? 'https://api-m.paypal.com'
    : 'https://api-m.sandbox.paypal.com');

// ---- Security Settings ----
define('BCRYPT_COST', 12);
define('CSRF_TOKEN_NAME', '_csrf_token');

// ---- File Paths ----
define('ROOT_PATH', dirname(__DIR__) . '/hotel');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// ---- Error Handling ----
// In production, set these to false / log to file
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ---- Timezone ----
date_default_timezone_set('Asia/Manila');

// ---- Start Secure Session ----
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();

        // Regenerate session ID periodically
        if (!isset($_SESSION['last_regenerated'])) {
            session_regenerate_id(true);
            $_SESSION['last_regenerated'] = time();
        } elseif (time() - $_SESSION['last_regenerated'] > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regenerated'] = time();
        }
    }
}
init_session();
