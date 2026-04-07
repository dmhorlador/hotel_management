<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$id = sanitize_int($_GET['id'] ?? 0);

$stmt = db()->prepare("
    SELECT res.*, rt.name as room_type_name, rt.image_url,
           r.room_number, r.floor,
           p.paypal_transaction_id, p.payer_email, p.payer_name, p.amount as paid_amount
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    LEFT JOIN payments p ON p.reservation_id = res.id AND p.status = 'completed'
    WHERE res.id = ? AND res.user_id = ? AND res.status = 'confirmed'
    LIMIT 1
");
$stmt->execute([$id, $_SESSION['user_id']]);
$res = $stmt->fetch();

if (!$res) {
    redirect(APP_URL . '/pages/my_reservations.php');
}

$pageTitle = 'Booking Confirmed!';
include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="ghh-card p-5 text-center fade-in-up">
                    <!-- Success Icon -->
                    <div class="mb-4" style="font-size: 4rem; color: var(--success);">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>

                    <h2 style="font-family: var(--font-serif); color: var(--navy); font-size: 2.2rem;">
                        Booking Confirmed!
                    </h2>
                    <p class="text-muted mb-4">
                        Your reservation has been successfully processed. A confirmation has been sent to
                        <strong><?= clean($res['payer_email'] ?: $_SESSION['user_email']) ?></strong>.
                    </p>

                    <!-- Reservation Code -->
                    <div class="p-3 rounded-3 mb-4 d-inline-block"
                         style="background: var(--navy); border: 1px solid rgba(201,168,76,.3);">
                        <div class="small text-muted mb-1" style="color: rgba(255,255,255,.5) !important;">
                            Reservation Code
                        </div>
                        <div style="font-family: var(--font-serif); font-size: 1.6rem; color: var(--gold-light); letter-spacing: .1em;">
                            <?= clean($res['reservation_code']) ?>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="row g-3 text-start mb-4">
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: var(--cream); border: 1px solid var(--cream-dark);">
                                <div class="small text-muted mb-1">Room</div>
                                <strong><?= clean($res['room_type_name']) ?></strong>
                                <div class="small text-muted">Room <?= clean($res['room_number']) ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: var(--cream); border: 1px solid var(--cream-dark);">
                                <div class="small text-muted mb-1">Duration</div>
                                <strong><?= $res['total_nights'] ?> Night<?= $res['total_nights']>1?'s':'' ?></strong>
                                <div class="small text-muted"><?= $res['adults'] ?> Adults, <?= $res['children'] ?> Children</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: var(--cream); border: 1px solid var(--cream-dark);">
                                <div class="small text-muted mb-1">Check-In</div>
                                <strong><?= format_date($res['check_in']) ?></strong>
                                <div class="small text-muted">From 2:00 PM</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: var(--cream); border: 1px solid var(--cream-dark);">
                                <div class="small text-muted mb-1">Check-Out</div>
                                <strong><?= format_date($res['check_out']) ?></strong>
                                <div class="small text-muted">Until 12:00 PM</div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Summary -->
                    <div class="p-3 rounded-3 mb-4 text-start"
                         style="background: rgba(39,174,96,.06); border: 1px solid rgba(39,174,96,.2);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-paypal me-2" style="color: #003087;"></i>Payment via PayPal</span>
                            <strong class="text-success"><?= format_currency($res['paid_amount'] ?? $res['total_amount']) ?></strong>
                        </div>
                        <?php if ($res['paypal_transaction_id']): ?>
                        <div class="small text-muted mt-1">
                            Transaction ID: <?= clean($res['paypal_transaction_id']) ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="<?= APP_URL ?>/pages/my_reservations.php" class="btn btn-gold px-4">
                            <i class="bi bi-calendar-check me-2"></i>View My Reservations
                        </a>
                        <a href="<?= APP_URL ?>/index.php" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-house me-2"></i>Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
