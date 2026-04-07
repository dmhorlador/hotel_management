<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = 'Our Rooms';

// Sanitize inputs
$typeId   = sanitize_int($_GET['type_id']  ?? 0);
$checkIn  = $_GET['check_in']  ?? '';
$checkOut = $_GET['check_out'] ?? '';
$adults   = sanitize_int($_GET['adults']   ?? 1);
$children = sanitize_int($_GET['children'] ?? 0);

// Validate dates
$validDates = false;
if ($checkIn && $checkOut) {
    $d1 = DateTime::createFromFormat('Y-m-d', $checkIn);
    $d2 = DateTime::createFromFormat('Y-m-d', $checkOut);
    if ($d1 && $d2 && $d2 > $d1 && $d1 >= new DateTime('today')) {
        $validDates = true;
    }
}

// Build rooms query – show available room types and count available rooms
$sql = "
    SELECT rt.*,
           COUNT(r.id) as available_rooms
    FROM room_types rt
    JOIN rooms r ON r.room_type_id = rt.id AND r.status = 'available'
";

$params = [];

if ($validDates) {
    // Exclude rooms already booked for the requested dates
    $sql .= "
    AND r.id NOT IN (
        SELECT res.room_id FROM reservations res
        WHERE res.status NOT IN ('cancelled','checked_out')
          AND res.check_in < ? AND res.check_out > ?
    )
    ";
    $params[] = $checkOut;
    $params[] = $checkIn;
}

if ($typeId) {
    $sql .= " AND rt.id = ? ";
    $params[] = $typeId;
}

if ($adults) {
    $sql .= " AND rt.max_occupancy >= ? ";
    $params[] = $adults;
}

$sql .= " GROUP BY rt.id HAVING available_rooms > 0 ORDER BY rt.base_price";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$roomTypes = $stmt->fetchAll();

// All room types for filter dropdown
$allTypes = db()->query("SELECT id, name FROM room_types ORDER BY base_price")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Hero -->
<section class="py-5" style="background: linear-gradient(135deg, var(--navy), var(--navy-light)); border-bottom: 1px solid rgba(201,168,76,.2);">
    <div class="container text-center py-3">
        <p class="section-eyebrow" style="color: var(--gold);">Accommodations</p>
        <h1 class="display-5 text-white" style="font-family: var(--font-serif); font-weight: 300;">
            Our Rooms &amp; Suites
        </h1>
        <div class="gold-line mx-auto"></div>
    </div>
</section>

<!-- Search / Filter Bar -->
<section class="py-4 shadow-sm" style="background: var(--white); border-bottom: 1px solid var(--cream-dark);">
    <div class="container">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Room Type</label>
                <select name="type_id" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <?php foreach ($allTypes as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $typeId == $t['id'] ? 'selected' : '' ?>>
                            <?= clean($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Check-In</label>
                <input type="date" id="check_in" name="check_in" class="form-control form-control-sm"
                       value="<?= clean($checkIn) ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Check-Out</label>
                <input type="date" id="check_out" name="check_out" class="form-control form-control-sm"
                       value="<?= clean($checkOut) ?>" required>
            </div>
            <div class="col-md-1">
                <label class="form-label">Adults</label>
                <select name="adults" class="form-select form-select-sm">
                    <?php for ($i=1; $i<=4; $i++): ?>
                        <option <?= $adults == $i ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">Children</label>
                <select name="children" class="form-select form-select-sm">
                    <?php for ($i=0; $i<=3; $i++): ?>
                        <option <?= $children == $i ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-gold btn-sm w-100">
                    <i class="bi bi-search me-1"></i>Search
                </button>
            </div>
            <?php if ($validDates || $typeId): ?>
            <div class="col-md-2">
                <a href="/hotel/pages/rooms.php" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-x me-1"></i>Clear
                </a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</section>

<!-- Results -->
<section class="py-5" style="background: var(--cream);">
    <div class="container">
        <?php if ($validDates): ?>
        <div class="alert alert-info mb-4 fade-in-up" style="border-left: 4px solid var(--gold); background: rgba(201,168,76,.08); border-color: var(--gold); color: var(--navy);">
            <i class="bi bi-calendar-check me-2 text-gold"></i>
            Showing available rooms for
            <strong><?= format_date($checkIn) ?></strong> → <strong><?= format_date($checkOut) ?></strong>
            (<?= nights_between($checkIn, $checkOut) ?> night<?= nights_between($checkIn, $checkOut) > 1 ? 's' : '' ?>)
        </div>
        <?php endif; ?>

        <?php if (empty($roomTypes)): ?>
        <div class="text-center py-5">
            <i class="bi bi-calendar-x" style="font-size: 3rem; color: var(--text-light);"></i>
            <h4 class="mt-3" style="color: var(--text-mid);">No Rooms Available</h4>
            <p class="text-muted">Try different dates or room type filters.</p>
            <a href="/hotel/pages/rooms.php" class="btn btn-outline-gold">View All Rooms</a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($roomTypes as $room):
                $amenities = json_decode($room['amenities'], true) ?? [];
                $nights    = $validDates ? nights_between($checkIn, $checkOut) : 1;
                $subtotal  = $room['base_price'] * $nights;
                $tax       = $subtotal * TAX_RATE;
                $total     = $subtotal + $tax;
            ?>
            <div class="col-lg-6 animate-on-scroll">
                <div class="ghh-card h-100 d-flex flex-column flex-md-row">
                    <div class="position-relative overflow-hidden flex-shrink-0" style="width: 100%; max-width: 240px;">
                        <img src="<?= clean($room['image_url']) ?>"
                             style="width:100%; height:100%; min-height:220px; object-fit:cover;"
                             alt="<?= clean($room['name']) ?>">
                        <span class="room-type-badge"><?= clean($room['available_rooms']) ?> Left</span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column">
                        <h5 style="font-family: var(--font-serif); font-size: 1.3rem; font-weight: 400;">
                            <?= clean($room['name']) ?>
                        </h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6; flex-grow: 1;">
                            <?= clean($room['description']) ?>
                        </p>

                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach (array_slice($amenities, 0, 4) as $a): ?>
                                <span class="amenity-badge">
                                    <i class="bi bi-check2 text-success"></i><?= clean($a) ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (count($amenities) > 4): ?>
                                <span class="amenity-badge text-gold">+<?= count($amenities)-4 ?> more</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="bi bi-people text-muted small"></i>
                            <span class="small text-muted">Up to <?= $room['max_occupancy'] ?> guests</span>
                        </div>

                        <div class="d-flex align-items-end justify-content-between mt-3">
                            <div>
                                <?php if ($validDates): ?>
                                    <div class="small text-muted mb-1">
                                        <?= $nights ?> night<?= $nights > 1 ? 's' : '' ?> + <?= round(TAX_RATE*100) ?>% tax
                                    </div>
                                    <span class="price-tag"><?= format_currency($total) ?></span>
                                    <small class="text-muted"> total</small>
                                <?php else: ?>
                                    <span class="price-tag"><?= format_currency($room['base_price']) ?></span>
                                    <small class="text-muted"> / night</small>
                                <?php endif; ?>
                            </div>
                            <?php
                            $bookUrl = APP_URL . '/pages/book.php?type_id=' . $room['id'];
                            if ($validDates) {
                                $bookUrl .= '&check_in=' . urlencode($checkIn)
                                         . '&check_out=' . urlencode($checkOut)
                                         . '&adults=' . $adults
                                         . '&children=' . $children;
                            }
                            ?>
                            <a href="<?= $bookUrl ?>" class="btn btn-gold px-3">
                                <?= $validDates ? 'Book Now' : 'Check Dates' ?>
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
