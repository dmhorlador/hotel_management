<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$uid = (int) $_SESSION['user_id'];

// Overview stats
$stats = db()->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(status IN ('confirmed','checked_in','checked_out')) AS confirmed,
      SUM(status = 'pending') AS pending,
      SUM(status = 'cancelled') AS cancelled,
      SUM(CASE WHEN status NOT IN ('cancelled') THEN total_amount ELSE 0 END) AS total_spent
    FROM reservations WHERE user_id = ?
");
$stats->execute([$uid]);
$s = $stats->fetch();

// Upcoming stays
$upcoming = db()->prepare("
    SELECT res.*, rt.name AS room_type_name, r.room_number
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    WHERE res.user_id = ? AND res.status IN ('confirmed','checked_in')
      AND res.check_in >= CURDATE()
    ORDER BY res.check_in ASC LIMIT 3
");
$upcoming->execute([$uid]);
$upcomingStays = $upcoming->fetchAll();

// Recent activity
$recent = db()->prepare("
    SELECT res.*, rt.name AS room_type_name, rt.image_url
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    WHERE res.user_id = ?
    ORDER BY res.updated_at DESC LIMIT 5
");
$recent->execute([$uid]);
$recentActivity = $recent->fetchAll();

// User profile
$user = db()->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$uid]);
$profile = $user->fetch();

$pageTitle = 'My Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">

        <!-- Welcome Header -->
        <div class="row align-items-center mb-5">
            <div class="col">
                <p class="section-eyebrow mb-1">Guest Dashboard</p>
                <h2 class="section-title mb-0">
                    Welcome back, <?= clean($profile['first_name']) ?>
                </h2>
                <p class="text-muted mt-1">
                    <i class="bi bi-clock me-1"></i>
                    <?= date('l, F j, Y') ?>
                </p>
            </div>
            <div class="col-auto d-none d-md-block">
                <div class="d-flex align-items-center gap-3 p-3 rounded-3"
                     style="background: var(--navy); border: 1px solid rgba(201,168,76,.2);">
                    <div style="font-size: 2.5rem; color: var(--gold);">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div>
                        <div style="color: var(--gold-light); font-family: var(--font-serif);">
                            <?= clean($profile['first_name'] . ' ' . $profile['last_name']) ?>
                        </div>
                        <div class="small" style="color: rgba(255,255,255,.5);">
                            <?= clean($profile['email']) ?>
                        </div>
                        <span class="status-badge status-confirmed mt-1 d-inline-block">
                            <i class="bi bi-shield-check me-1"></i>Verified Guest
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI Stats -->
        <div class="row g-3 mb-5">
            <?php
            $kpis = [
                ['Total Bookings',   $s['total']     ?? 0,  'bi-calendar2-check', 'var(--gold)'],
                ['Confirmed Stays',  $s['confirmed'] ?? 0,  'bi-check-circle',    '#27AE60'],
                ['Pending',          $s['pending']   ?? 0,  'bi-hourglass-split', '#F39C12'],
                ['Total Spent',      format_currency((float)($s['total_spent'] ?? 0)), 'bi-wallet2', '#2980B9'],
            ];
            foreach ($kpis as $k): ?>
            <div class="col-6 col-lg-3">
                <div class="dashboard-stat h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div style="font-size: 2rem; color: <?= $k[3] ?>; flex-shrink: 0;">
                            <i class="bi <?= $k[2] ?>"></i>
                        </div>
                        <div>
                            <div class="stat-value" style="font-size: 2rem;"><?= $k[1] ?></div>
                            <div class="stat-title"><?= $k[0] ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <!-- Upcoming Stays -->
            <div class="col-lg-7">
                <div class="ghh-card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between"
                         style="background: var(--navy); border: none; padding: 1.25rem 1.5rem;">
                        <span style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1.1rem;">
                            <i class="bi bi-airplane me-2"></i>Upcoming Stays
                        </span>
                        <a href="<?= APP_URL ?>/pages/my_reservations.php" class="btn btn-outline-gold btn-sm">
                            View All
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($upcomingStays)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="bi bi-calendar-x" style="font-size: 2rem;"></i>
                            <p class="mt-2 mb-0">No upcoming stays scheduled.</p>
                            <a href="<?= APP_URL ?>/pages/rooms.php" class="btn btn-gold btn-sm mt-3">Book a Stay</a>
                        </div>
                        <?php else: ?>
                        <?php foreach ($upcomingStays as $stay): ?>
                        <div class="d-flex align-items-center gap-3 p-4"
                             style="border-bottom: 1px solid var(--cream-dark);">
                            <div class="text-center p-3 rounded-3 flex-shrink-0"
                                 style="background: var(--cream); min-width: 70px;">
                                <div style="font-size: 1.4rem; font-family: var(--font-serif); color: var(--navy); line-height: 1;">
                                    <?= date('d', strtotime($stay['check_in'])) ?>
                                </div>
                                <div style="font-size: .75rem; color: var(--gold-dark); text-transform: uppercase; letter-spacing: .1em;">
                                    <?= date('M', strtotime($stay['check_in'])) ?>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1" style="font-family: var(--font-serif);">
                                    <?= clean($stay['room_type_name']) ?>
                                </h6>
                                <p class="small text-muted mb-1">
                                    Room <?= clean($stay['room_number']) ?> ·
                                    <?= $stay['total_nights'] ?> night<?= $stay['total_nights']>1?'s':'' ?> ·
                                    Check-out: <?= format_date($stay['check_out']) ?>
                                </p>
                                <code style="font-size: .78rem; color: var(--gold-dark);">
                                    <?= clean($stay['reservation_code']) ?>
                                </code>
                            </div>
                            <div class="text-end">
                                <div class="price-tag" style="font-size: 1.2rem;">
                                    <?= format_currency($stay['total_amount']) ?>
                                </div>
                                <span class="status-badge status-<?= $stay['status'] ?>">
                                    <?= ucfirst($stay['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions + Recent Activity -->
            <div class="col-lg-5 d-flex flex-column gap-4">
                <!-- Quick Actions -->
                <div class="ghh-card p-4">
                    <h6 style="font-family: var(--font-serif); color: var(--navy); font-size: 1.1rem;" class="mb-3">
                        <i class="bi bi-lightning-charge text-gold me-2"></i>Quick Actions
                    </h6>
                    <div class="d-flex flex-column gap-2">
                        <a href="<?= APP_URL ?>/pages/rooms.php" class="btn btn-gold text-start">
                            <i class="bi bi-search me-2"></i>Search & Book Rooms
                        </a>
                        <a href="<?= APP_URL ?>/pages/my_reservations.php" class="btn btn-outline-secondary text-start">
                            <i class="bi bi-calendar-check me-2"></i>View All Reservations
                        </a>
                        <a href="<?= APP_URL ?>/pages/profile.php" class="btn btn-outline-secondary text-start">
                            <i class="bi bi-person me-2"></i>Edit Profile
                        </a>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="ghh-card flex-grow-1">
                    <div class="card-header" style="background: var(--navy); border: none; padding: 1.25rem 1.5rem;">
                        <span style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1.1rem;">
                            <i class="bi bi-clock-history me-2"></i>Recent Activity
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentActivity)): ?>
                        <div class="p-4 text-center text-muted small">No activity yet.</div>
                        <?php else: ?>
                        <?php foreach ($recentActivity as $a): ?>
                        <div class="d-flex align-items-center gap-3 p-3"
                             style="border-bottom: 1px solid var(--cream-dark);">
                            <div style="width: 44px; height: 44px; border-radius: 8px; overflow: hidden; flex-shrink: 0;">
                                <img src="<?= clean($a['image_url']) ?>" style="width:100%;height:100%;object-fit:cover;">
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="small fw-500 text-truncate"><?= clean($a['room_type_name']) ?></div>
                                <div class="small text-muted"><?= format_date($a['check_in']) ?></div>
                            </div>
                            <span class="status-badge status-<?= $a['status'] ?>" style="white-space: nowrap;">
                                <?= ucfirst(str_replace('_',' ',$a['status'])) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
