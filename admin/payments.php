<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pageTitle = 'Payments';

$search = clean($_GET['q']      ?? '');
$status = clean($_GET['status'] ?? '');
$page   = max(1, sanitize_int($_GET['page'] ?? 1));
$per    = 20;
$offset = ($page - 1) * $per;

$where  = ['1=1'];
$params = [];
if ($status) { $where[] = 'p.status = ?'; $params[] = $status; }
if ($search) {
    $where[] = '(p.paypal_order_id LIKE ? OR p.paypal_transaction_id LIKE ? OR p.payer_email LIKE ? OR res.reservation_code LIKE ?)';
    $l = "%$search%";
    array_push($params, $l, $l, $l, $l);
}
$ws = implode(' AND ', $where);

$countS = db()->prepare("SELECT COUNT(*) FROM payments p JOIN reservations res ON res.id = p.reservation_id WHERE $ws");
$countS->execute($params);
$total = (int)$countS->fetchColumn();
$totalPages = ceil($total / $per);

// Revenue summary
$rev = db()->query("
    SELECT
        COALESCE(SUM(CASE WHEN status='completed' THEN amount END),0) AS total_revenue,
        COUNT(CASE WHEN status='completed' THEN 1 END) AS completed_count,
        COUNT(CASE WHEN status='pending'   THEN 1 END) AS pending_count,
        COUNT(CASE WHEN status='refunded'  THEN 1 END) AS refunded_count
    FROM payments
")->fetch();

$stmt = db()->prepare("
    SELECT p.*, res.reservation_code,
           u.first_name, u.last_name,
           rt.name AS room_type_name
    FROM payments p
    JOIN reservations res ON res.id = p.reservation_id
    JOIN users u ON u.id = res.user_id
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    WHERE $ws
    ORDER BY p.created_at DESC
    LIMIT $per OFFSET $offset
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<!-- Revenue Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="dashboard-stat" style="border-left-color: #27AE60;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-wallet2" style="font-size:2rem;color:#27AE60;"></i>
                <div>
                    <div class="stat-value" style="font-size:1.5rem;"><?= format_currency((float)$rev['total_revenue']) ?></div>
                    <div class="stat-title">Total Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-stat" style="border-left-color: #2980B9;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-check-circle" style="font-size:2rem;color:#2980B9;"></i>
                <div>
                    <div class="stat-value" style="font-size:1.5rem;"><?= $rev['completed_count'] ?></div>
                    <div class="stat-title">Completed</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-stat" style="border-left-color: #F39C12;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-hourglass" style="font-size:2rem;color:#F39C12;"></i>
                <div>
                    <div class="stat-value" style="font-size:1.5rem;"><?= $rev['pending_count'] ?></div>
                    <div class="stat-title">Pending</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-stat" style="border-left-color: #8E44AD;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-arrow-counterclockwise" style="font-size:2rem;color:#8E44AD;"></i>
                <div>
                    <div class="stat-value" style="font-size:1.5rem;"><?= $rev['refunded_count'] ?></div>
                    <div class="stat-title">Refunded</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="ghh-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Transaction ID, order ID, email, code..."
                   value="<?= clean($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="completed" <?= $status==='completed'?'selected':'' ?>>Completed</option>
                <option value="pending"   <?= $status==='pending'  ?'selected':'' ?>>Pending</option>
                <option value="failed"    <?= $status==='failed'   ?'selected':'' ?>>Failed</option>
                <option value="refunded"  <?= $status==='refunded' ?'selected':'' ?>>Refunded</option>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-gold btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
        </div>
        <?php if ($status || $search): ?>
        <div class="col-auto">
            <a href="<?= APP_URL ?>/admin/payments.php" class="btn btn-outline-secondary btn-sm">Clear</a>
        </div>
        <?php endif; ?>
    </form>
</div>

<div class="ghh-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background: var(--navy); color: var(--gold-light); font-size:.78rem; letter-spacing:.07em; text-transform:uppercase;">
                <tr>
                    <th class="ps-3">Reservation</th>
                    <th>Guest</th>
                    <th>Room Type</th>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                    <th class="pe-3">Status</th>
                </tr>
            </thead>
            <tbody style="font-size:.875rem;">
                <?php if (empty($payments)): ?>
                <tr><td colspan="8" class="text-center py-5 text-muted">No payments found.</td></tr>
                <?php else: ?>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="ps-3">
                        <code style="color:var(--gold-dark);font-size:.78rem;"><?= clean($p['reservation_code']) ?></code>
                    </td>
                    <td>
                        <div><?= clean($p['first_name'].' '.$p['last_name']) ?></div>
                        <div class="small text-muted"><?= clean($p['payer_email'] ?? '—') ?></div>
                    </td>
                    <td class="small"><?= clean($p['room_type_name']) ?></td>
                    <td>
                        <code style="font-size:.75rem; color: var(--text-mid);">
                            <?= clean(substr($p['paypal_transaction_id'] ?? '—', 0, 18)) ?>
                            <?= strlen($p['paypal_transaction_id'] ?? '') > 18 ? '...' : '' ?>
                        </code>
                    </td>
                    <td><strong><?= format_currency((float)$p['amount']) ?></strong></td>
                    <td>
                        <span class="badge" style="background:rgba(0,48,135,.1);color:#003087;">
                            <i class="bi bi-paypal me-1"></i><?= ucfirst(clean($p['payment_method'])) ?>
                        </span>
                    </td>
                    <td class="small"><?= date('M j, Y H:i', strtotime($p['created_at'])) ?></td>
                    <td class="pe-3">
                        <?php
                        $badgeStyle = match($p['status']) {
                            'completed' => 'background:rgba(39,174,96,.15);color:#27AE60;',
                            'pending'   => 'background:rgba(243,156,18,.15);color:#F39C12;',
                            'failed'    => 'background:rgba(192,57,43,.15);color:#C0392B;',
                            'refunded'  => 'background:rgba(142,68,173,.15);color:#8E44AD;',
                            default     => 'background:rgba(0,0,0,.1);color:#555;',
                        };
                        ?>
                        <span class="badge" style="<?= $badgeStyle ?>"><?= ucfirst(clean($p['status'])) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-between p-3" style="border-top: 1px solid var(--cream-dark);">
        <span class="small text-muted">Page <?= $page ?> of <?= $totalPages ?></span>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <li class="page-item <?= $i===$page?'active':'' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
