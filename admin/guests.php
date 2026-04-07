<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pageTitle = 'Guests';

// Handle toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $uid    = sanitize_int($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($uid && $action === 'toggle_active') {
        $stmt = db()->prepare("SELECT is_active FROM users WHERE id = ? AND role = 'guest'");
        $stmt->execute([$uid]);
        $u = $stmt->fetch();
        if ($u) {
            db()->prepare("UPDATE users SET is_active = ? WHERE id=?")
               ->execute([$u['is_active'] ? 0 : 1, $uid]);
            set_flash('success', 'Guest account updated.');
        }
    }
    header('Location: ' . APP_URL . '/admin/guests.php');
    exit;
}

$search = clean($_GET['q'] ?? '');
$page   = max(1, sanitize_int($_GET['page'] ?? 1));
$per    = 20;
$offset = ($page - 1) * $per;

$where  = ["role = 'guest'"];
$params = [];
if ($search) {
    $where[]  = '(email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
    $l = "%$search%";
    array_push($params, $l, $l, $l);
}
$whereStr = implode(' AND ', $where);

$total = (int)db()->prepare("SELECT COUNT(*) FROM users WHERE $whereStr")->execute($params) ? 0 : 0;
$countS = db()->prepare("SELECT COUNT(*) FROM users WHERE $whereStr");
$countS->execute($params);
$total = (int)$countS->fetchColumn();
$totalPages = ceil($total / $per);

$stmt = db()->prepare("
    SELECT u.*,
           COUNT(r.id) AS total_reservations,
           COALESCE(SUM(p.amount), 0) AS total_spent
    FROM users u
    LEFT JOIN reservations r ON r.user_id = u.id AND r.status != 'cancelled'
    LEFT JOIN payments p ON p.reservation_id = r.id AND p.status = 'completed'
    WHERE $whereStr
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $per OFFSET $offset
");
$stmt->execute($params);
$guests = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<!-- Search -->
<div class="ghh-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Search Guests</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Name or email..." value="<?= clean($search) ?>">
        </div>
        <div class="col-auto">
            <button class="btn btn-gold btn-sm"><i class="bi bi-search me-1"></i>Search</button>
        </div>
        <?php if ($search): ?>
        <div class="col-auto">
            <a href="<?= APP_URL ?>/admin/guests.php" class="btn btn-outline-secondary btn-sm">Clear</a>
        </div>
        <?php endif; ?>
        <div class="ms-auto col-auto small text-muted align-self-center">
            <?= $total ?> guest<?= $total != 1 ? 's' : '' ?>
        </div>
    </form>
</div>

<div class="ghh-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background: var(--navy); color: var(--gold-light); font-size:.78rem; letter-spacing:.07em; text-transform:uppercase;">
                <tr>
                    <th class="ps-3">Guest</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Reservations</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th class="pe-3">Action</th>
                </tr>
            </thead>
            <tbody style="font-size:.875rem;">
                <?php if (empty($guests)): ?>
                <tr><td colspan="8" class="text-center py-5 text-muted">No guests found.</td></tr>
                <?php else: ?>
                <?php foreach ($guests as $g): ?>
                <tr>
                    <td class="ps-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width:36px;height:36px;background:var(--navy);color:var(--gold-light);font-family:var(--font-serif);font-size:1rem;">
                                <?= strtoupper(substr($g['first_name'],0,1)) ?>
                            </div>
                            <div>
                                <div class="fw-500"><?= clean($g['first_name'].' '.$g['last_name']) ?></div>
                                <div class="small text-muted">ID #<?= $g['id'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= clean($g['email']) ?></td>
                    <td><?= clean($g['phone'] ?: '—') ?></td>
                    <td>
                        <span class="badge" style="background: rgba(41,128,185,.15); color: #2980B9;">
                            <?= $g['total_reservations'] ?>
                        </span>
                    </td>
                    <td><strong><?= format_currency((float)$g['total_spent']) ?></strong></td>
                    <td><?= date('M j, Y', strtotime($g['created_at'])) ?></td>
                    <td>
                        <?php if ($g['is_active']): ?>
                            <span class="badge" style="background:rgba(39,174,96,.15);color:#27AE60;">Active</span>
                        <?php else: ?>
                            <span class="badge" style="background:rgba(192,57,43,.15);color:#C0392B;">Suspended</span>
                        <?php endif; ?>
                    </td>
                    <td class="pe-3">
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="user_id" value="<?= $g['id'] ?>">
                            <button type="submit"
                                    class="btn btn-sm <?= $g['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                    data-confirm="<?= $g['is_active'] ? 'Suspend this guest?' : 'Activate this guest?' ?>">
                                <?= $g['is_active'] ? '<i class="bi bi-slash-circle"></i>' : '<i class="bi bi-check-circle"></i>' ?>
                            </button>
                        </form>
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
                    <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
