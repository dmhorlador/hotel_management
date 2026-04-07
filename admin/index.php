<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$pageTitle = 'Dashboard';

// KPIs
$kpis = db()->query("
    SELECT
        (SELECT COUNT(*) FROM reservations) AS total_reservations,
        (SELECT COUNT(*) FROM reservations WHERE status = 'confirmed') AS confirmed,
        (SELECT COUNT(*) FROM reservations WHERE status = 'pending') AS pending,
        (SELECT COUNT(*) FROM reservations WHERE status = 'checked_in') AS checked_in,
        (SELECT COUNT(*) FROM reservations WHERE status = 'cancelled') AS cancelled,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed') AS total_revenue,
        (SELECT COUNT(*) FROM users WHERE role = 'guest') AS total_guests,
        (SELECT COUNT(*) FROM rooms WHERE status = 'available') AS available_rooms
")->fetch();

// Revenue last 7 days
$revenue7 = db()->query("
    SELECT DATE(created_at) AS day,
           COALESCE(SUM(amount), 0) AS revenue,
           COUNT(*) AS count
    FROM payments
    WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll();

// Recent reservations
$recent = db()->query("
    SELECT res.*, rt.name AS room_type_name, r.room_number,
           u.first_name, u.last_name, u.email
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    JOIN users u ON u.id = res.user_id
    ORDER BY res.created_at DESC LIMIT 8
")->fetchAll();

// Room type occupancy
$occupancy = db()->query("
    SELECT rt.name,
           COUNT(r.id) AS total_rooms,
           SUM(r.status = 'occupied') AS occupied
    FROM room_types rt
    JOIN rooms r ON r.room_type_id = rt.id
    GROUP BY rt.id
")->fetchAll();

include __DIR__ . '/header.php';
?>

<!-- KPI Cards -->
<div class="row g-3 mb-5">
    <?php
    $cards = [
        ['Total Revenue',      format_currency((float)$kpis['total_revenue']), 'bi-wallet2',       '#27AE60', 'bg-success'],
        ['Total Reservations', $kpis['total_reservations'],                     'bi-calendar2-check','#2980B9', 'bg-primary'],
        ['Confirmed',          $kpis['confirmed'],                               'bi-check-circle',  '#27AE60', 'bg-success'],
        ['Pending Payment',    $kpis['pending'],                                 'bi-hourglass',     '#F39C12', 'bg-warning'],
        ['Checked In',         $kpis['checked_in'],                             'bi-door-open',     '#8E44AD', 'bg-purple'],
        ['Cancelled',          $kpis['cancelled'],                               'bi-x-circle',      '#C0392B', 'bg-danger'],
        ['Total Guests',       $kpis['total_guests'],                            'bi-people',        '#16A085', 'bg-teal'],
        ['Available Rooms',    $kpis['available_rooms'],                         'bi-building',      '#C9A84C', 'bg-gold'],
    ];
    foreach ($cards as $c): ?>
    <div class="col-6 col-md-3">
        <div class="dashboard-stat h-100" style="border-left-color: <?= $c[3] ?>;">
            <div class="d-flex align-items-center gap-3">
                <div style="font-size: 1.8rem; color: <?= $c[3] ?>; flex-shrink:0;">
                    <i class="bi <?= $c[2] ?>"></i>
                </div>
                <div>
                    <div class="stat-value" style="font-size: 1.6rem;"><?= $c[1] ?></div>
                    <div class="stat-title"><?= $c[0] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
    <!-- Recent Reservations -->
    <div class="col-lg-8">
        <div class="ghh-card">
            <div class="card-header d-flex justify-content-between align-items-center"
                 style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
                <span style="color: var(--gold-light); font-family: var(--font-serif);">
                    <i class="bi bi-calendar-check me-2"></i>Recent Reservations
                </span>
                <a href="<?= APP_URL ?>/admin/reservations.php" class="btn btn-outline-gold btn-sm">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background: var(--cream); font-size: .78rem; letter-spacing: .06em; text-transform: uppercase;">
                            <tr>
                                <th class="ps-3">Code</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Check-In</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: .875rem;">
                            <?php foreach ($recent as $r): ?>
                            <tr>
                                <td class="ps-3">
                                    <code style="color: var(--gold-dark); font-size: .78rem;">
                                        <?= clean($r['reservation_code']) ?>
                                    </code>
                                </td>
                                <td>
                                    <div><?= clean($r['first_name'] . ' ' . $r['last_name']) ?></div>
                                    <div class="small text-muted"><?= clean($r['email']) ?></div>
                                </td>
                                <td><?= clean($r['room_type_name']) ?> · <?= clean($r['room_number']) ?></td>
                                <td><?= format_date($r['check_in']) ?></td>
                                <td><strong><?= format_currency($r['total_amount']) ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?= clean($r['status']) ?>">
                                        <?= ucfirst(str_replace('_',' ',$r['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Room Occupancy -->
    <div class="col-lg-4">
        <div class="ghh-card h-100">
            <div class="card-header" style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
                <span style="color: var(--gold-light); font-family: var(--font-serif);">
                    <i class="bi bi-building me-2"></i>Room Occupancy
                </span>
            </div>
            <div class="card-body p-4">
                <?php foreach ($occupancy as $o):
                    $pct = $o['total_rooms'] > 0 ? round(($o['occupied'] / $o['total_rooms']) * 100) : 0;
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-500"><?= clean($o['name']) ?></span>
                        <span class="small text-muted"><?= $o['occupied'] ?>/<?= $o['total_rooms'] ?></span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 4px;">
                        <div class="progress-bar"
                             style="width: <?= $pct ?>%; background: linear-gradient(to right, var(--gold-dark), var(--gold));">
                        </div>
                    </div>
                    <div class="small text-muted mt-1"><?= $pct ?>% occupied</div>
                </div>
                <?php endforeach; ?>

                <hr style="border-color: var(--cream-dark);">

                <div class="d-flex justify-content-between mt-3">
                    <a href="<?= APP_URL ?>/admin/rooms.php" class="btn btn-outline-gold btn-sm w-100 me-2">
                        <i class="bi bi-building me-1"></i>Manage Rooms
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Revenue Last 7 Days -->
<?php if (!empty($revenue7)): ?>
<div class="ghh-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center"
         style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
        <span style="color: var(--gold-light); font-family: var(--font-serif);">
            <i class="bi bi-graph-up me-2"></i>Revenue — Last 7 Days
        </span>
        <a href="<?= APP_URL ?>/admin/reports.php" class="btn btn-outline-gold btn-sm">Full Report</a>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead style="font-size:.78rem; text-transform:uppercase; letter-spacing:.06em; background: var(--cream);">
                    <tr>
                        <th>Date</th>
                        <th>Transactions</th>
                        <th>Revenue</th>
                        <th>Bar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $maxRev = max(array_column($revenue7, 'revenue')) ?: 1;
                    foreach ($revenue7 as $d):
                        $pct = round(($d['revenue'] / $maxRev) * 100);
                    ?>
                    <tr>
                        <td><?= format_date($d['day']) ?></td>
                        <td><?= $d['count'] ?></td>
                        <td><strong><?= format_currency((float)$d['revenue']) ?></strong></td>
                        <td style="width: 200px;">
                            <div class="progress" style="height: 12px; border-radius: 6px;">
                                <div class="progress-bar"
                                     style="width:<?= $pct ?>%; background: linear-gradient(to right, var(--gold-dark), var(--gold-light));">
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
