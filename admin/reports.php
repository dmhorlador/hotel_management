<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pageTitle = 'Reports & Analytics';

$year = sanitize_int($_GET['year'] ?? date('Y'));

// Monthly Revenue
$monthly = db()->prepare("
    SELECT MONTH(created_at) AS month,
           MONTHNAME(created_at) AS month_name,
           COALESCE(SUM(amount), 0) AS revenue,
           COUNT(*) AS transactions
    FROM payments
    WHERE status = 'completed' AND YEAR(created_at) = ?
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");
$monthly->execute([$year]);
$monthlyData = $monthly->fetchAll();

// Fill missing months
$allMonths = [];
for ($m = 1; $m <= 12; $m++) {
    $allMonths[$m] = ['month' => $m, 'month_name' => date('F', mktime(0,0,0,$m,1)), 'revenue' => 0, 'transactions' => 0];
}
foreach ($monthlyData as $md) $allMonths[(int)$md['month']] = $md;

// Revenue by room type
$byType = db()->prepare("
    SELECT rt.name, COALESCE(SUM(p.amount), 0) AS revenue, COUNT(p.id) AS count
    FROM room_types rt
    LEFT JOIN rooms r ON r.room_type_id = rt.id
    LEFT JOIN reservations res ON res.room_id = r.id AND res.status != 'cancelled' AND YEAR(res.created_at) = ?
    LEFT JOIN payments p ON p.reservation_id = res.id AND p.status = 'completed'
    GROUP BY rt.id ORDER BY revenue DESC
");
$byType->execute([$year]);
$byTypeData = $byType->fetchAll();
$maxTypeRev = max(array_column($byTypeData, 'revenue') ?: [1]);

// Top guests
$topGuests = db()->prepare("
    SELECT u.first_name, u.last_name, u.email,
           COUNT(res.id) AS bookings,
           COALESCE(SUM(p.amount), 0) AS spent
    FROM users u
    JOIN reservations res ON res.user_id = u.id AND res.status != 'cancelled' AND YEAR(res.created_at) = ?
    LEFT JOIN payments p ON p.reservation_id = res.id AND p.status = 'completed'
    WHERE u.role = 'guest'
    GROUP BY u.id
    ORDER BY spent DESC LIMIT 5
");
$topGuests->execute([$year]);
$topGuestData = $topGuests->fetchAll();

// Cancellation rate
$cancStats = db()->prepare("
    SELECT COUNT(*) AS total,
           SUM(status = 'cancelled') AS cancelled
    FROM reservations WHERE YEAR(created_at) = ?
");
$cancStats->execute([$year]);
$cancData = $cancStats->fetch();
$cancRate = $cancData['total'] > 0 ? round(($cancData['cancelled'] / $cancData['total']) * 100, 1) : 0;

// Available years for filter
$years = db()->query("SELECT DISTINCT YEAR(created_at) AS y FROM payments ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);
if (empty($years)) $years = [date('Y')];

include __DIR__ . '/header.php';
?>

<!-- Year Filter -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="text-muted small">Showing data for fiscal year <strong><?= $year ?></strong></div>
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="form-label mb-0 small">Year:</label>
        <select name="year" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
            <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- Summary Cards -->
<?php
$totalRev = array_sum(array_column($allMonths, 'revenue'));
$totalTx  = array_sum(array_column($allMonths, 'transactions'));
$avgPerTx = $totalTx > 0 ? $totalRev / $totalTx : 0;
?>
<div class="row g-3 mb-5">
    <?php
    $summCards = [
        [format_currency($totalRev), 'Total Revenue', 'bi-wallet2', '#27AE60'],
        [$totalTx,                   'Transactions',  'bi-credit-card', '#2980B9'],
        [format_currency($avgPerTx), 'Avg. per Booking', 'bi-graph-up', '#C9A84C'],
        [$cancRate . '%',            'Cancellation Rate', 'bi-x-circle', '#C0392B'],
    ];
    foreach ($summCards as $c): ?>
    <div class="col-6 col-md-3">
        <div class="dashboard-stat h-100" style="border-left-color: <?= $c[3] ?>;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi <?= $c[2] ?>" style="font-size:1.8rem;color:<?= $c[3] ?>;flex-shrink:0;"></i>
                <div>
                    <div class="stat-value" style="font-size:1.5rem;"><?= $c[0] ?></div>
                    <div class="stat-title"><?= $c[1] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
    <!-- Monthly Revenue Bar Chart (HTML/CSS) -->
    <div class="col-lg-8">
        <div class="ghh-card h-100">
            <div class="card-header" style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
                <span style="color: var(--gold-light); font-family: var(--font-serif);">
                    <i class="bi bi-bar-chart me-2"></i>Monthly Revenue — <?= $year ?>
                </span>
            </div>
            <div class="card-body p-4">
                <?php
                $maxRev = max(array_column($allMonths, 'revenue') ?: [1]);
                ?>
                <div class="d-flex align-items-end gap-2" style="height: 200px;">
                    <?php foreach ($allMonths as $m): ?>
                    <?php $pct = $maxRev > 0 ? round(($m['revenue'] / $maxRev) * 100) : 0; ?>
                    <div class="d-flex flex-column align-items-center flex-grow-1" style="height:100%;">
                        <div class="small text-muted mb-1" style="font-size:.65rem;">
                            <?= $m['revenue'] > 0 ? '$'.number_format($m['revenue']/1000,1).'k' : '' ?>
                        </div>
                        <div class="flex-grow-1 d-flex align-items-end w-100">
                            <div class="w-100 rounded-top"
                                 style="height:<?= max(2, $pct) ?>%;
                                        background: <?= $pct > 0 ? 'linear-gradient(to top, var(--gold-dark), var(--gold-light))' : 'var(--cream-dark)' ?>;
                                        transition: height .3s ease;
                                        min-height: 4px;"
                                 title="<?= $m['month_name'] ?>: <?= format_currency((float)$m['revenue']) ?>">
                            </div>
                        </div>
                        <div class="small text-muted mt-1" style="font-size:.65rem;">
                            <?= substr($m['month_name'], 0, 3) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-3">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" style="font-size:.8rem;">
                            <thead style="background:var(--cream);">
                                <tr>
                                    <th>Month</th><th>Transactions</th><th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allMonths as $m): if ((float)$m['revenue'] === 0.0) continue; ?>
                                <tr>
                                    <td><?= $m['month_name'] ?></td>
                                    <td><?= $m['transactions'] ?></td>
                                    <td><strong><?= format_currency((float)$m['revenue']) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue by Room Type -->
    <div class="col-lg-4">
        <div class="ghh-card h-100">
            <div class="card-header" style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
                <span style="color: var(--gold-light); font-family: var(--font-serif);">
                    <i class="bi bi-building me-2"></i>Revenue by Room Type
                </span>
            </div>
            <div class="card-body p-4">
                <?php foreach ($byTypeData as $t):
                    $pct = $maxTypeRev > 0 ? round(($t['revenue'] / $maxTypeRev) * 100) : 0;
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-500"><?= clean($t['name']) ?></span>
                        <span class="small text-muted"><?= format_currency((float)$t['revenue']) ?></span>
                    </div>
                    <div class="progress" style="height:8px;border-radius:4px;">
                        <div class="progress-bar"
                             style="width:<?= $pct ?>%; background: linear-gradient(to right, var(--gold-dark), var(--gold-light));">
                        </div>
                    </div>
                    <div class="small text-muted mt-1"><?= $t['count'] ?> booking<?= $t['count']!=1?'s':'' ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top Guests -->
<div class="ghh-card">
    <div class="card-header" style="background: var(--navy); border:none; padding: 1rem 1.5rem;">
        <span style="color: var(--gold-light); font-family: var(--font-serif);">
            <i class="bi bi-trophy me-2"></i>Top Guests — <?= $year ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead style="background: var(--cream); font-size:.78rem; letter-spacing:.06em; text-transform:uppercase;">
                <tr>
                    <th class="ps-3">Rank</th><th>Guest</th><th>Email</th><th>Bookings</th><th class="pe-3">Total Spent</th>
                </tr>
            </thead>
            <tbody style="font-size:.875rem;">
                <?php if (empty($topGuestData)): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">No data yet.</td></tr>
                <?php else: ?>
                <?php foreach ($topGuestData as $i => $g): ?>
                <tr>
                    <td class="ps-3">
                        <span style="font-family: var(--font-serif); font-size: 1.2rem; color: <?= $i===0?'var(--gold)':($i===1?'#B0BEC5':'#CD7F32') ?>;">
                            <?= ['🥇','🥈','🥉'][$i] ?? ($i+1) ?>
                        </span>
                    </td>
                    <td><strong><?= clean($g['first_name'].' '.$g['last_name']) ?></strong></td>
                    <td class="text-muted small"><?= clean($g['email']) ?></td>
                    <td>
                        <span class="badge" style="background:rgba(201,168,76,.15);color:var(--gold-dark);">
                            <?= $g['bookings'] ?> booking<?= $g['bookings']!=1?'s':'' ?>
                        </span>
                    </td>
                    <td class="pe-3"><strong style="color:var(--gold-dark);"><?= format_currency((float)$g['spent']) ?></strong></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
