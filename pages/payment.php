<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/paypal.php';

require_login();

$id = sanitize_int($_GET['id'] ?? 0);

// Fetch reservation (must belong to current user)
$stmt = db()->prepare("
    SELECT res.*, rt.name as room_type_name, rt.image_url,
           r.room_number, r.floor
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    WHERE res.id = ? AND res.user_id = ? AND res.status = 'pending'
    LIMIT 1
");
$stmt->execute([$id, $_SESSION['user_id']]);
$reservation = $stmt->fetch();

if (!$reservation) {
    redirect(APP_URL . '/pages/my_reservations.php', 'error', 'Reservation not found or already paid.');
}

// Check if already paid
$paidCheck = db()->prepare("SELECT id FROM payments WHERE reservation_id = ? AND status = 'completed'");
$paidCheck->execute([$id]);
if ($paidCheck->fetch()) {
    redirect(APP_URL . '/pages/my_reservations.php', 'info', 'This reservation is already paid.');
}

$pageTitle = 'Secure Payment';
include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">
        <div class="row justify-content-center g-4">
            <div class="col-lg-5 order-lg-2">
                <div class="payment-summary-card">
                    <div class="d-flex gap-3 mb-4 pb-3" style="border-bottom: 1px solid rgba(255,255,255,.1);">
                        <img src="<?= clean($reservation['image_url']) ?>"
                             style="width:80px;height:80px;border-radius:8px;object-fit:cover;" alt="">
                        <div>
                            <h6 style="color: var(--gold-light); font-family: var(--font-serif);">
                                <?= clean($reservation['room_type_name']) ?>
                            </h6>
                            <p class="small mb-0" style="color: rgba(255,255,255,.5);">
                                Room <?= clean($reservation['room_number']) ?> · Floor <?= $reservation['floor'] ?>
                            </p>
                            <p class="small mb-0" style="color: rgba(255,255,255,.5);">
                                Code: <code style="color: var(--gold);"><?= clean($reservation['reservation_code']) ?></code>
                            </p>
                        </div>
                    </div>
                    <div class="payment-row">
                        <span>Check-In</span><span><?= format_date($reservation['check_in']) ?></span>
                    </div>
                    <div class="payment-row">
                        <span>Check-Out</span><span><?= format_date($reservation['check_out']) ?></span>
                    </div>
                    <div class="payment-row">
                        <span>Duration</span>
                        <span><?= $reservation['total_nights'] ?> night<?= $reservation['total_nights']>1?'s':'' ?></span>
                    </div>
                    <div class="payment-row">
                        <span>Guests</span>
                        <span><?= $reservation['adults'] ?> Adults, <?= $reservation['children'] ?> Children</span>
                    </div>
                    <div class="payment-row mt-2 pt-2" style="border-top: 1px solid rgba(201,168,76,.2);">
                        <span>Subtotal</span>
                        <span><?= format_currency($reservation['subtotal']) ?></span>
                    </div>
                    <div class="payment-row">
                        <span>Tax</span>
                        <span><?= format_currency($reservation['tax_amount']) ?></span>
                    </div>
                    <div class="payment-row mt-1">
                        <span style="color: var(--gold-light); font-size: 1.1rem;">Total</span>
                        <span class="payment-total"><?= format_currency($reservation['total_amount']) ?></span>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3 small text-muted"
                     style="background: rgba(39,174,96,.06); border: 1px solid rgba(39,174,96,.2);">
                    <i class="bi bi-shield-check text-success me-1"></i>
                    <strong class="text-success">Secure Payment</strong> — Processed by PayPal.
                    Your card details are never shared with us.
                </div>
            </div>

            <div class="col-lg-5 order-lg-1">
                <div class="ghh-card p-4 p-lg-5">
                    <h4 style="font-family: var(--font-serif); color: var(--navy);" class="mb-1">
                        <i class="bi bi-lock-fill text-gold me-2"></i>Secure Checkout
                    </h4>
                    <p class="text-muted small mb-4">
                        Complete your payment via PayPal to confirm your reservation.
                    </p>

                    <div id="paypal-message" class="mb-3" style="display:none;"></div>

                    <div id="paypal-button-container"></div>

                    <div id="payment-loading" class="text-center py-4">
                        <div class="ghh-spinner mx-auto mb-3"></div>
                        <p class="text-muted small">Loading payment options...</p>
                    </div>

                    <div class="mt-4 text-center">
                        <a href="<?= APP_URL ?>/pages/my_reservations.php"
                           class="small text-muted"
                           data-confirm="Cancel this payment? Your reservation will remain as pending.">
                            <i class="bi bi-arrow-left me-1"></i>Cancel and pay later
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PayPal JS SDK -->
<script src="https://www.paypal.com/sdk/js?client-id=<?= PAYPAL_CLIENT_ID ?>&currency=<?= PAYPAL_CURRENCY ?>"></script>
<script>
const RESERVATION_ID  = <?= (int)$reservation['id'] ?>;
const TOTAL_AMOUNT    = '<?= number_format($reservation['total_amount'], 2, '.', '') ?>';
const RESERVATION_CODE = '<?= clean($reservation['reservation_code']) ?>';
const API_URL         = '<?= APP_URL ?>/pages/payment_process.php';
const SUCCESS_URL     = '<?= APP_URL ?>/pages/payment_success.php';

function showMessage(type, msg) {
    const el = document.getElementById('paypal-message');
    el.style.display = 'block';
    el.className = 'alert alert-' + (type === 'error' ? 'danger' : type);
    el.innerHTML = '<i class="bi bi-' + (type === 'success' ? 'check-circle' : 'exclamation-triangle') + ' me-2"></i>' + msg;
}

paypal.Buttons({
    style: {
        layout: 'vertical',
        color:  'gold',
        shape:  'rect',
        label:  'pay',
    },

    createOrder: function (data, actions) {
        document.getElementById('payment-loading').style.display = 'none';
        return actions.order.create({
            purchase_units: [{
                reference_id: RESERVATION_CODE,
                description:  '<?= APP_NAME ?> - <?= clean($reservation['room_type_name']) ?>',
                amount: {
                    currency_code: '<?= PAYPAL_CURRENCY ?>',
                    value: TOTAL_AMOUNT
                }
            }],
            application_context: {
                brand_name: '<?= APP_NAME ?>',
                user_action: 'PAY_NOW',
            }
        });
    },

    onApprove: function (data, actions) {
        showMessage('info', 'Processing your payment, please wait...');
        return actions.order.capture().then(function (details) {
            // Send to our server to record and confirm
            fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    reservation_id: RESERVATION_ID,
                    order_id:       data.orderID,
                    details:        details,
                    csrf:           '<?= csrf_token() ?>'
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    window.location.href = SUCCESS_URL + '?id=' + RESERVATION_ID;
                } else {
                    showMessage('error', 'Payment recorded but confirmation failed: ' + res.message);
                }
            })
            .catch(() => showMessage('error', 'Network error. Please contact support.'));
        });
    },

    onError: function (err) {
        console.error(err);
        showMessage('error', 'Payment failed. Please try again or use a different payment method.');
    },

    onCancel: function () {
        showMessage('warning', 'Payment cancelled. Your reservation is still pending.');
    }

}).render('#paypal-button-container').then(function () {
    document.getElementById('payment-loading').style.display = 'none';
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
