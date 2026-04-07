<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

// Get & validate inputs
$typeId   = sanitize_int($_GET['type_id']  ?? 0);
$checkIn  = clean($_GET['check_in']  ?? '');
$checkOut = clean($_GET['check_out'] ?? '');
$adults   = sanitize_int($_GET['adults']   ?? 1);
$children = sanitize_int($_GET['children'] ?? 0);

// Validate dates
if (!$checkIn || !$checkOut) {
    redirect(APP_URL . '/pages/rooms.php', 'error', 'Please select check-in and check-out dates.');
}

$d1 = DateTime::createFromFormat('Y-m-d', $checkIn);
$d2 = DateTime::createFromFormat('Y-m-d', $checkOut);
if (!$d1 || !$d2 || $d2 <= $d1 || $d1 < new DateTime('today')) {
    redirect(APP_URL . '/pages/rooms.php', 'error', 'Invalid dates selected.');
}

$nights = nights_between($checkIn, $checkOut);

// Fetch room type
$stmt = db()->prepare("SELECT * FROM room_types WHERE id = ?");
$stmt->execute([$typeId]);
$roomType = $stmt->fetch();
if (!$roomType) redirect(APP_URL . '/pages/rooms.php', 'error', 'Room type not found.');

// Find an available room
$stmt = db()->prepare("
    SELECT r.* FROM rooms r
    WHERE r.room_type_id = ? AND r.status = 'available'
      AND r.id NOT IN (
          SELECT res.room_id FROM reservations res
          WHERE res.status NOT IN ('cancelled','checked_out')
            AND res.check_in < ? AND res.check_out > ?
      )
    LIMIT 1
");
$stmt->execute([$typeId, $checkOut, $checkIn]);
$room = $stmt->fetch();
if (!$room) {
    redirect(APP_URL . '/pages/rooms.php?type_id=' . $typeId
             . '&check_in=' . $checkIn . '&check_out=' . $checkOut,
             'error', 'No rooms available for the selected dates.');
}

$pricePerNight = $roomType['base_price'];
$subtotal      = $pricePerNight * $nights;
$taxAmount     = $subtotal * TAX_RATE;
$totalAmount   = $subtotal + $taxAmount;
$amenities     = json_decode($roomType['amenities'], true) ?? [];

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $specialRequests = clean($_POST['special_requests'] ?? '');

    // Re-validate availability
    $stmt2 = db()->prepare("
        SELECT id FROM reservations
        WHERE room_id = ? AND status NOT IN ('cancelled','checked_out')
          AND check_in < ? AND check_out > ?
    ");
    $stmt2->execute([$room['id'], $checkOut, $checkIn]);
    if ($stmt2->fetch()) {
        $errors[] = 'This room was just booked. Please select different dates.';
    }

    if (empty($errors)) {
        $resCode = generate_reservation_code();

        db()->beginTransaction();
        try {
            $stmt3 = db()->prepare("
                INSERT INTO reservations
                (reservation_code, user_id, room_id, check_in, check_out, adults, children,
                 total_nights, price_per_night, subtotal, tax_amount, total_amount,
                 special_requests, status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')
            ");
            $stmt3->execute([
                $resCode,
                $_SESSION['user_id'],
                $room['id'],
                $checkIn, $checkOut,
                $adults, $children,
                $nights,
                $pricePerNight,
                $subtotal,
                $taxAmount,
                $totalAmount,
                $specialRequests
            ]);
            $reservationId = db()->lastInsertId();
            db()->commit();

            redirect(APP_URL . '/pages/payment.php?id=' . $reservationId);
        } catch (Exception $e) {
            db()->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Booking failed. Please try again.';
        }
    }
}

$pageTitle = 'Complete Your Booking';
include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">
        <div class="row g-4">
            <!-- Booking Form -->
            <div class="col-lg-7">
                <div class="ghh-card p-4 p-lg-5">
                    <h4 style="font-family: var(--font-serif); color: var(--navy);">
                        <i class="bi bi-calendar-plus me-2 text-gold"></i>Complete Your Booking
                    </h4>
                    <p class="text-muted small mb-4">Review your stay details and confirm your reservation.</p>

                    <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?><div><?= clean($e) ?></div><?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Stay Overview -->
                    <div class="p-3 rounded-3 mb-4" style="background: var(--cream); border: 1px solid var(--cream-dark);">
                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div class="small text-muted mb-1">Check-In</div>
                                <strong><?= format_date($checkIn) ?></strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted mb-1">Duration</div>
                                <strong id="nights-display"><?= $nights ?> Night<?= $nights>1?'s':'' ?></strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted mb-1">Check-Out</div>
                                <strong><?= format_date($checkOut) ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Guest Info (read-only from account) -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Guest Name</label>
                            <input type="text" class="form-control" value="<?= clean($_SESSION['user_name']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?= clean($_SESSION['user_email']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Adults</label>
                            <input type="text" class="form-control" value="<?= $adults ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Children</label>
                            <input type="text" class="form-control" value="<?= $children ?>" readonly>
                        </div>
                    </div>

                    <form method="POST" data-validate>
                        <?= csrf_field() ?>
                        <div class="mb-4">
                            <label class="form-label">Special Requests <span class="text-muted fw-normal">(Optional)</span></label>
                            <textarea name="special_requests" class="form-control" rows="3"
                                      placeholder="Early check-in, high floor, dietary requirements..."></textarea>
                        </div>

                        <div class="d-flex gap-3">
                            <a href="/hotel/pages/rooms.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </a>
                            <button type="submit" class="btn btn-gold flex-grow-1 py-2">
                                <i class="bi bi-credit-card me-2"></i>Proceed to Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Sidebar -->
            <div class="col-lg-5">
                <div class="ghh-card overflow-hidden">
                    <img src="<?= clean($roomType['image_url']) ?>" class="w-100" style="height:200px;object-fit:cover;" alt="">
                    <div class="p-4">
                        <h5 style="font-family: var(--font-serif);"><?= clean($roomType['name']) ?></h5>
                        <p class="text-muted small">Room <?= clean($room['room_number']) ?> · Floor <?= $room['floor'] ?></p>

                        <div class="d-flex flex-wrap gap-1 mb-4">
                            <?php foreach ($amenities as $a): ?>
                                <span class="amenity-badge"><i class="bi bi-check2 text-success"></i><?= clean($a) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="payment-summary-card">
                            <h6 style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1rem; margin-bottom: 1rem;">
                                Price Summary
                            </h6>
                            <div class="payment-row">
                                <span><?= format_currency($pricePerNight) ?> × <?= $nights ?> night<?= $nights>1?'s':'' ?></span>
                                <span><?= format_currency($subtotal) ?></span>
                            </div>
                            <div class="payment-row">
                                <span>Tax (<?= round(TAX_RATE*100) ?>%)</span>
                                <span><?= format_currency($taxAmount) ?></span>
                            </div>
                            <div class="payment-row mt-2">
                                <span style="color: var(--gold-light); font-weight: 600;">Total</span>
                                <span class="payment-total"><?= format_currency($totalAmount) ?></span>
                            </div>
                        </div>

                        <div class="mt-3 small text-muted">
                            <i class="bi bi-shield-check text-success me-1"></i>
                            Secured by PayPal. Your payment info is never stored on our servers.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
