<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Luxury Hotel Reservations';

// Fetch featured room types
$stmt = db()->query("SELECT * FROM room_types ORDER BY base_price LIMIT 4");
$rooms = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="ghh-hero">
    <div class="container">
        <div class="row align-items-center min-vh-85 py-5">
            <div class="col-lg-6 hero-content">
                <p class="hero-eyebrow mb-3">Welcome to Grand Horizon</p>
                <h1 class="hero-title mb-4">
                    Where Luxury<br>
                    <span>Meets Comfort</span>
                </h1>
                <p class="hero-subtitle mb-5">
                    Discover an unparalleled experience of elegance and world-class hospitality in the heart of Metro Manila.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="/hotel/pages/rooms.php" class="btn btn-gold btn-lg px-4">
                        <i class="bi bi-building me-2"></i>View Rooms
                    </a>
                    <a href="#booking" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-calendar-check me-2"></i>Book Now
                    </a>
                </div>
            </div>

            <!-- Quick Booking Form -->
            <div class="col-lg-5 offset-lg-1 mt-5 mt-lg-0" id="booking">
                <div class="booking-form-card">
                    <div class="card-header">
                        <i class="bi bi-calendar-check me-2"></i>Quick Reservation
                    </div>
                    <div class="card-body p-4">
                        <form action="/hotel/pages/rooms.php" method="GET" data-validate>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Room Type</label>
                                    <select name="type_id" class="form-select">
                                        <option value="">— Any Room Type —</option>
                                        <?php foreach ($rooms as $r): ?>
                                            <option value="<?= $r['id'] ?>">
                                                <?= clean($r['name']) ?> — <?= format_currency($r['base_price']) ?>/night
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Check-In</label>
                                    <input type="date" id="check_in" name="check_in" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Check-Out</label>
                                    <input type="date" id="check_out" name="check_out" class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Adults</label>
                                    <select name="adults" class="form-select">
                                        <option>1</option><option>2</option>
                                        <option>3</option><option>4</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Children</label>
                                    <select name="children" class="form-select">
                                        <option>0</option><option>1</option>
                                        <option>2</option><option>3</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-gold w-100 py-2">
                                        <i class="bi bi-search me-2"></i>Check Availability
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Banner -->
<section class="availability-section py-4">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-3 stat-box"><div class="stat-number">150+</div><div class="stat-label">Luxury Rooms</div></div>
            <div class="col-md-3 stat-box"><div class="stat-number">20+</div><div class="stat-label">Years Excellence</div></div>
            <div class="col-md-3 stat-box"><div class="stat-number">4.9<span style="font-size:1.5rem">★</span></div><div class="stat-label">Guest Rating</div></div>
            <div class="col-md-3 stat-box"><div class="stat-number">24/7</div><div class="stat-label">Concierge Service</div></div>
        </div>
    </div>
</section>

<!-- Featured Rooms -->
<section class="py-6 py-5" style="background: var(--cream);">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-eyebrow">Our Accommodations</p>
            <h2 class="section-title">Curated Room Experiences</h2>
            <div class="gold-line mx-auto"></div>
        </div>

        <div class="row g-4">
            <?php foreach ($rooms as $room): ?>
            <div class="col-lg-3 col-md-6 animate-on-scroll">
                <div class="ghh-card h-100">
                    <div class="position-relative overflow-hidden">
                        <img src="<?= clean($room['image_url']) ?>"
                             class="room-card-img w-100" alt="<?= clean($room['name']) ?>">
                        <span class="room-type-badge"><?= clean($room['name']) ?></span>
                    </div>
                    <div class="card-body p-4">
                        <h5 class="fw-normal mb-1" style="font-family: var(--font-serif); font-size: 1.25rem;">
                            <?= clean($room['name']) ?>
                        </h5>
                        <p class="text-muted small mb-3" style="line-height: 1.6;">
                            <?= clean(substr($room['description'], 0, 80)) ?>...
                        </p>

                        <?php
                        $amenities = json_decode($room['amenities'], true) ?? [];
                        $shown = array_slice($amenities, 0, 3);
                        ?>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($shown as $a): ?>
                                <span class="amenity-badge">
                                    <i class="bi bi-check2 text-success"></i><?= clean($a) ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (count($amenities) > 3): ?>
                                <span class="amenity-badge text-gold">+<?= count($amenities)-3 ?> more</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mt-3">
                            <div>
                                <span class="price-tag"><?= format_currency($room['base_price']) ?></span>
                                <small class="text-muted"> / night</small>
                            </div>
                            <a href="/hotel/pages/rooms.php?type_id=<?= $room['id'] ?>"
                               class="btn btn-outline-gold btn-sm">Book</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5">
            <a href="/hotel/pages/rooms.php" class="btn btn-gold px-5 py-2">
                View All Rooms <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- Why Us -->
<section class="py-5" style="background: linear-gradient(160deg, var(--navy), var(--navy-mid));">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-eyebrow" style="color: var(--gold);">The Grand Horizon Experience</p>
            <h2 class="section-title text-white">Beyond Ordinary Hospitality</h2>
            <div class="gold-line mx-auto"></div>
        </div>
        <div class="row g-4 text-center">
            <?php
            $features = [
                ['bi-shield-check','Secure Booking','Your reservation is protected with end-to-end encryption and PayPal\'s buyer protection.'],
                ['bi-clock-history','Flexible Check-in','Early check-in and late check-out available upon request at no extra charge.'],
                ['bi-star','5-Star Amenities','World-class spa, rooftop pool, gourmet dining, and 24/7 concierge service.'],
                ['bi-arrow-counterclockwise','Free Cancellation','Cancel up to 48 hours before arrival for a full refund, no questions asked.'],
            ];
            foreach ($features as $f): ?>
            <div class="col-md-3">
                <div class="p-4 rounded-3" style="border: 1px solid rgba(201,168,76,.15); background: rgba(255,255,255,.04);">
                    <div class="mb-3" style="font-size: 2.2rem; color: var(--gold);">
                        <i class="bi <?= $f[0] ?>"></i>
                    </div>
                    <h6 style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1.1rem;"><?= $f[1] ?></h6>
                    <p style="color: rgba(255,255,255,.5); font-size: .875rem; line-height: 1.7;"><?= $f[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
