<?php
// ============================================================
// Security & Helper Functions
// ============================================================

// ---- CSRF Protection ----
function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function verify_csrf(): void {
    $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $token)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'CSRF token mismatch.']));
    }
}

// ---- Input Sanitization ----
function clean(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function sanitize_int($val): int {
    return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

function sanitize_float($val): float {
    return (float) filter_var($val, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

function sanitize_email(string $email): string {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

// ---- Authentication ----
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

function is_admin(): bool {
    return is_logged_in() && $_SESSION['user_role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . APP_URL . '/pages/login.php?msg=login_required');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        header('Location: ' . APP_URL . '/index.php?msg=unauthorized');
        exit;
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']        = $user['id'];
    $_SESSION['user_name']      = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_email']     = $user['email'];
    $_SESSION['user_role']      = $user['role'];
    $_SESSION['last_regenerated'] = time();
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ---- Rate Limiting (simple in-session) ----
function check_rate_limit(string $action, int $max = 5, int $window = 300): bool {
    $key = 'rate_' . $action;
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'start' => time()];
    }
    if (time() - $_SESSION[$key]['start'] > $window) {
        $_SESSION[$key] = ['count' => 0, 'start' => time()];
    }
    if ($_SESSION[$key]['count'] >= $max) return false;
    $_SESSION[$key]['count']++;
    return true;
}

// ---- Reservation Code Generator ----
function generate_reservation_code(): string {
    return 'GHH-' . strtoupper(bin2hex(random_bytes(4))) . '-' . date('Y');
}

// ---- Flash Messages ----
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---- Formatting Helpers ----
function format_currency(float $amount, string $symbol = '$'): string {
    return $symbol . number_format($amount, 2);
}

function format_date(string $date): string {
    return date('F j, Y', strtotime($date));
}

function nights_between(string $checkin, string $checkout): int {
    $d1 = new DateTime($checkin);
    $d2 = new DateTime($checkout);
    return max(1, $d1->diff($d2)->days);
}

// ---- JSON Response ----
function json_response(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ---- Redirect with message ----
function redirect(string $url, string $type = '', string $msg = ''): never {
    if ($type && $msg) set_flash($type, $msg);
    header('Location: ' . $url);
    exit;
}
