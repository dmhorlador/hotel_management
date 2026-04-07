<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$pageTitle = 'My Reservations';

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    verify_csrf();
    $cancelId = sanitize_int($_POST['cancel_id']);
    $reason   = clean($_POST['cancel_reason'] ?? 'Cancelled by guest');

    $stmt = db()->prepare("
        SELECT * FROM reservations
        WHERE id = ? AND user_id = ? AND status IN ('pending','confirmed')
        LIMIT 1
    ");
    $stmt->execute([$cancelId, $_SESSION['user_id']]);
    $toCancel = $stmt->fetch();

    if ($toCancel) {
        // Only allow cancellation if check-in is > 48 hours away
        $checkIn   = new DateTime($toCancel['check_in']);
        $now       = new DateTime();
        $hoursLeft = ($checkIn->getTimestamp() - $now->getTimestamp()) / 3600;

        if ($hoursLeft >= 48) {
            $stmt2 = db()->prepare("
                UPDATE reservations
                SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt2->execute([$reason, $cancelId]);
            set_flash('success', 'Reservation ' . $toCancel['reservation_code'] . ' cancelled successfully.');
        } else {
            set_flash('error', 'Cancellations must be made at least 48 hours before check-in.');
        }
    }
    header('Location: ' . APP_URL . '/pages/my_reservations.php');
    exit;
}

// Fetch all reservations for the user
$stmt = db()->prepare("
    SELECT res.*,
           rt.name  AS room_type_name,
           rt.image_url,
           r.room_number, r.floor,
           p.paypal_transaction_id, p.status AS payment_status, p.amount AS paid_amount
    FROM reservations res
    JOIN rooms r       ON r.id  = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    LEFT JOIN payments p ON p.reservation_id = res.id AND p.status = 'completed'
    WHERE res.user_id = ?
    ORDER BY res.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$reservations = $stmt->fetchAll();

// Group by status for stats
$stats = ['total' => count($reservations), 'confirmed' => 0, 'pending' => 0, 'upcoming' => 0];
foreach ($reservations as $r) {
    if ($r['status'] === 'confirmed')  $stats['confirmed']++;
    if ($r['status'] === 'pending')    $stats['pending']++;
    if (in_array($r['status'], ['confirmed','checked_in']) && $r['check_in'] >= date('Y-m-d')) $stats['upcoming']++;
}

include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">

        <!-- Page Header -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
            <div>
                <p class="section-eyebrow mb-1">Guest Portal</p>
                <h2 class="section-title mb-0">My Reservations</h2>
            </div>
            <a href="<?= APP_URL ?>/pages/rooms.php" class="btn btn-gold">
                <i class="bi bi-plus-lg me-2"></i>New Reservation
            </a>
        </div>

        <!-- Stats Row -->
        <div class="row g-3 mb-5">
            <?php
            $statItems = [
                ['Total Bookings',    $stats['total'],     'bi-calendar2-check', '#6C757D'],
                ['Confirmed',         $stats['confirmed'], 'bi-check-circle',    '#27AE60'],
                ['Pending Payment',   $stats['pending'],   'bi-clock-history',   '#F39C12'],
                ['Upcoming Stays',    $stats['upcoming'],  'bi-airplane',        '#2980B9'],
            ];
            foreach ($statItems as $s): ?>
            <div class="col-6 col-md-3">
                <div class="dashboard-stat">
                    <div class="d-flex align-items-center gap-3">
                        <div style="font-size: 1.8rem; color: <?= $s[3] ?>;">
                            <i class="bi <?= $s[0] ?>"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= $s[1] ?></div>
                            <div class="stat-title"><?= $s[0] ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($reservations)): ?>
        <div class="ghh-card p-5 text-center">
            <i class="bi bi-calendar-x" style="font-size: 3.5rem; color: var(--text-light);"></i>
            <h5 class="mt-3" style="color: var(--text-mid);">No Reservations Yet</h5>
            <p class="text-muted">Start planning your perfect stay at <?= APP_NAME ?>.</p>
            <a href="<?= APP_URL ?>/pages/rooms.php" class="btn btn-gold px-4">
                <i class="bi bi-search me-2"></i>Browse Rooms
            </a>
        </div>
        <?php else: ?>

        <!-- Reservation Cards -->
        <div class="d-flex flex-column gap-4">
            <?php foreach ($reservations as $res):
                $canCancel = in_array($res['status'], ['pending','confirmed']);
                $checkIn   = new DateTime($res['check_in']);
                $now       = new DateTime();
                $hoursLeft = ($checkIn->getTimestamp() - $now->getTimestamp()) / 3600;
                if ($hoursLeft < 48) $canCancel = false;
            ?>
            <div class="ghh-card overflow-hidden fade-in-up">
                <div class="row g-0">
                    <!-- Room Image -->
                    <div class="col-md-3 position-relative" style="min-height: 180px;">
                        <img src="<?= clean($res['image_url']) ?>"
                             style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;"
                             alt="<?= clean($res['room_type_name']) ?>">
                        <div style="position:absolute;bottom:.75rem;left:.75rem;">
                            <span class="status-badge status-<?= clean($res['status']) ?>">
                                <?= ucfirst(str_replace('_',' ', $res['status'])) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="col-md-9">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <h5 class="mb-1" style="font-family: var(--font-serif);">
                                        <?= clean($res['room_type_name']) ?>
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        Room <?= clean($res['room_number']) ?> · Floor <?= $res['floor'] ?>
                                        &nbsp;·&nbsp;
                                        <code style="color: var(--gold-dark); background: rgba(201,168,76,.08); padding: 2px 6px; border-radius: 4px;">
                                            <?= clean($res['reservation_code']) ?>
                                        </code>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="price-tag"><?= format_currency($res['total_amount']) ?></div>
                                    <div class="small text-muted">
                                        <?= $res['total_nights'] ?> night<?= $res['total_nights']>1?'s':'' ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Stay Dates -->
                            <div class="row g-2 mb-3">
                                <div class="col-auto">
                                    <span class="amenity-badge">
                                        <i class="bi bi-box-arrow-in-right text-success"></i>
                                        Check-In: <?= format_date($res['check_in']) ?>
                                    </span>
                                </div>
                                <div class="col-auto">
                                    <span class="amenity-badge">
                                        <i class="bi bi-box-arrow-right text-danger"></i>
                                        Check-Out: <?= format_date($res['check_out']) ?>
                                    </span>
                                </div>
                                <div class="col-auto">
                                    <span class="amenity-badge">
                                        <i class="bi bi-people"></i>
                                        <?= $res['adults'] ?> Adults<?= $res['children'] ? ', ' . $res['children'] . ' Children' : '' ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Payment Info -->
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="small">
                                    <?php if ($res['payment_status'] === 'completed'): ?>
                                        <span class="text-success">
                                            <i class="bi bi-paypal me-1"></i>
                                            Paid via PayPal
                                            <?php if ($res['paypal_transaction_id']): ?>
                                                · <span class="text-muted"><?= clean(substr($res['paypal_transaction_id'], 0, 16)) ?>...</span>
                                            <?php endif; ?>
                                        </span>
                                    <?php elseif ($res['status'] === 'pending'): ?>
                                        <span class="text-warning">
                                            <i class="bi bi-clock me-1"></i>Awaiting Payment
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            <i class="bi bi-info-circle me-1"></i><?= ucfirst($res['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex gap-2">
                                    <?php if ($res['status'] === 'pending'): ?>
                                        <a href="<?= APP_URL ?>/pages/payment.php?id=<?= $res['id'] ?>"
                                           class="btn btn-gold btn-sm">
                                            <i class="bi bi-credit-card me-1"></i>Pay Now
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($canCancel): ?>
                                        <button class="btn btn-outline-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelModal"
                                                data-id="<?= $res['id'] ?>"
                                                data-code="<?= clean($res['reservation_code']) ?>">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </button>
                                    <?php elseif ($res['status'] === 'confirmed' && $hoursLeft < 48 && $hoursLeft > 0): ?>
                                        <span class="small text-muted fst-italic">
                                            <i class="bi bi-lock me-1"></i>Check-in within 48h
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: 1px solid rgba(201,168,76,.2);">
            <div class="modal-header" style="background: var(--navy); border-bottom: 1px solid rgba(201,168,76,.15);">
                <h5 class="modal-title text-white" style="font-family: var(--font-serif);">
                    <i class="bi bi-exclamation-triangle text-warning me-2"></i>Cancel Reservation
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="cancel_id" id="cancelId">
                <div class="modal-body p-4">
                    <p class="mb-3">
                        You are about to cancel reservation
                        <strong id="cancelCode" style="color: var(--gold-dark);"></strong>.
                    </p>
                    <div class="alert alert-warning">
                        <i class="bi bi-info-circle me-2"></i>
                        Cancellations made more than 48 hours before check-in receive a full refund.
                    </div>
                    <div>
                        <label class="form-label">Reason for Cancellation</label>
                        <textarea name="cancel_reason" class="form-control" rows="3"
                                  placeholder="Optional reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Keep Reservation
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle me-1"></i>Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('cancelModal').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('cancelId').value   = btn.dataset.id;
    document.getElementById('cancelCode').textContent = btn.dataset.code;
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
