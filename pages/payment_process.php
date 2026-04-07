<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Not authenticated.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    json_response(['success' => false, 'message' => 'Invalid request body.'], 400);
}

// Verify CSRF from JSON body
if (!hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $input['csrf'] ?? '')) {
    json_response(['success' => false, 'message' => 'CSRF token mismatch.'], 403);
}

$reservationId = sanitize_int($input['reservation_id'] ?? 0);
$orderId       = clean($input['order_id']  ?? '');
$details       = $input['details'] ?? [];

if (!$reservationId || !$orderId) {
    json_response(['success' => false, 'message' => 'Missing required fields.'], 400);
}

// Verify reservation belongs to user and is still pending
$stmt = db()->prepare("
    SELECT * FROM reservations
    WHERE id = ? AND user_id = ? AND status = 'pending'
    LIMIT 1
");
$stmt->execute([$reservationId, $_SESSION['user_id']]);
$reservation = $stmt->fetch();

if (!$reservation) {
    json_response(['success' => false, 'message' => 'Reservation not found or already processed.'], 404);
}

// Extract PayPal details
$captureId   = $details['purchase_units'][0]['payments']['captures'][0]['id']     ?? null;
$captureStatus = $details['purchase_units'][0]['payments']['captures'][0]['status'] ?? '';
$payerEmail  = $details['payer']['email_address'] ?? '';
$payerName   = ($details['payer']['name']['given_name'] ?? '') . ' ' . ($details['payer']['name']['surname'] ?? '');
$amount      = $details['purchase_units'][0]['payments']['captures'][0]['amount']['value'] ?? 0;

if ($captureStatus !== 'COMPLETED') {
    json_response(['success' => false, 'message' => 'Payment not completed. Status: ' . $captureStatus]);
}

// Verify amount matches
if (abs((float)$amount - (float)$reservation['total_amount']) > 0.01) {
    error_log("Payment amount mismatch: expected {$reservation['total_amount']}, got {$amount}");
    json_response(['success' => false, 'message' => 'Payment amount mismatch. Contact support.'], 400);
}

// Record payment and confirm reservation
db()->beginTransaction();
try {
    // Insert payment record
    $stmt2 = db()->prepare("
        INSERT INTO payments
        (reservation_id, paypal_order_id, paypal_transaction_id, amount, currency,
         status, payment_method, payer_email, payer_name, raw_response)
        VALUES (?, ?, ?, ?, ?, 'completed', 'paypal', ?, ?, ?)
    ");
    $stmt2->execute([
        $reservationId,
        $orderId,
        $captureId,
        $amount,
        PAYPAL_CURRENCY,
        $payerEmail,
        trim($payerName),
        json_encode($details)
    ]);

    // Confirm reservation
    $stmt3 = db()->prepare("
        UPDATE reservations SET status = 'confirmed', updated_at = NOW()
        WHERE id = ?
    ");
    $stmt3->execute([$reservationId]);

    db()->commit();
    json_response(['success' => true, 'message' => 'Payment recorded successfully.']);

} catch (Exception $e) {
    db()->rollBack();
    error_log('Payment recording error: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Failed to record payment. Contact support with order ID: ' . $orderId], 500);
}
