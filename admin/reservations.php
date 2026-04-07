<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();

$pageTitle = 'Reservations';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $resId  = sanitize_int($_POST['res_id'] ?? 0);

    if ($action === 'update_status' && $resId) {
        $newStatus = $_POST['new_status'] ?? '';
        $allowed   = ['pending','confirmed','checked_in','checked_out','cancelled'];
        if (in_array($newStatus, $allowed)) {
            db()->prepare("UPDATE reservations SET status=?, updated_at=NOW() WHERE id=?")
               ->execute([$newStatus, $resId]);
            set_flash('success', 'Reservation status updated to ' . ucfirst($newStatus) . '.');
        }
    }
    header('Location: ' . APP_URL . '/admin/reservations.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
    exit;
}

// Filters
$statusFilter = clean($_GET['status'] ?? '');
$searchQ      = clean($_GET['q']      ?? '');
$page         = max(1, sanitize_int($_GET['page'] ?? 1));
$perPage      = 15;
$offset       = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($statusFilter) {
    $where[]  = 'res.status = ?';
    $params[] = $statusFilter;
}
if ($searchQ) {
    $where[]  = '(res.reservation_code LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
    $like = "%$searchQ%";
    array_push($params, $like, $like, $like, $like);
}

$whereStr = implode(' AND ', $where);

$countStmt = db()->prepare("
    SELECT COUNT(*) FROM reservations res
    JOIN users u ON u.id = res.user_id
    WHERE $whereStr
");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = db()->prepare("
    SELECT res.*,
           rt.name AS room_type_name,
           r.room_number,
           u.first_name, u.last_name, u.email,
           p.status AS payment_status
    FROM reservations res
    JOIN rooms r ON r.id = res.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    JOIN users u ON u.id = res.user_id
    LEFT JOIN payments p ON p.reservation_id = res.id AND p.status = 'completed'
    WHERE $whereStr
    ORDER BY res.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$reservations = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>

<!-- Filters -->
<div class="ghh-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Code, name, email..." value="<?= clean($searchQ) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <?php foreach (['pending','confirmed','checked_in','checked_out','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('_',' ',$s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-gold btn-sm">
                <i class="bi bi-funnel me-1"></i>Filter
            </button>
        </div>
        <?php if ($statusFilter || $searchQ): ?>
        <div class="col-auto">
            <a href="<?= APP_URL ?>/admin/reservations.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x me-1"></i>Clear
            </a>
        </div>
        <?php endif; ?>
        <div class="col-md-auto ms-auto text-muted small align-self-center">
            <?= $total ?> reservation<?= $total != 1 ? 's' : '' ?> found
        </div>
    </form>
</div>

<!-- Table -->
<div class="ghh-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background: var(--navy); color: var(--gold-light); font-size:.78rem; letter-spacing:.07em; text-transform:uppercase;">
                <tr>
                    <th class="ps-3">Code</th>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Check-In</th>
                    <th>Check-Out</th>
                    <th>Nights</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="pe-3">Actions</th>
                </tr>
            </thead>
            <tbody style="font-size: .875rem;">
                <?php if (empty($reservations)): ?>
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x" style="font-size:2rem;"></i>
                        <div class="mt-2">No reservations found.</div>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($reservations as $r): ?>
                <tr>
                    <td class="ps-3">
                        <code style="color:var(--gold-dark);font-size:.78rem;"><?= clean($r['reservation_code']) ?></code>
                    </td>
                    <td>
                        <div class="fw-500"><?= clean($r['first_name'].' '.$r['last_name']) ?></div>
                        <div class="small text-muted"><?= clean($r['email']) ?></div>
                    </td>
                    <td><?= clean($r['room_type_name']) ?> <span class="text-muted">· <?= clean($r['room_number']) ?></span></td>
                    <td><?= date('M j, Y', strtotime($r['check_in'])) ?></td>
                    <td><?= date('M j, Y', strtotime($r['check_out'])) ?></td>
                    <td><?= $r['total_nights'] ?>n</td>
                    <td><strong><?= format_currency($r['total_amount']) ?></strong></td>
                    <td>
                        <?php if ($r['payment_status'] === 'completed'): ?>
                            <span class="badge" style="background: rgba(39,174,96,.15); color: #27AE60;">
                                <i class="bi bi-paypal me-1"></i>Paid
                            </span>
                        <?php else: ?>
                            <span class="badge" style="background: rgba(243,156,18,.15); color: #F39C12;">
                                Unpaid
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?= clean($r['status']) ?>">
                            <?= ucfirst(str_replace('_',' ',$r['status'])) ?>
                        </span>
                    </td>
                    <td class="pe-3">
                        <button class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="modal" data-bs-target="#statusModal"
                                data-id="<?= $r['id'] ?>"
                                data-code="<?= clean($r['reservation_code']) ?>"
                                data-status="<?= clean($r['status']) ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-between align-items-center p-3"
         style="border-top: 1px solid var(--cream-dark);">
        <span class="small text-muted">
            Page <?= $page ?> of <?= $totalPages ?>
        </span>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($searchQ) ?>">
                        <?= $i ?>
                    </a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: 1px solid rgba(201,168,76,.2);">
            <div class="modal-header" style="background: var(--navy); border: none;">
                <h5 class="modal-title text-white" style="font-family: var(--font-serif);">
                    Update Reservation Status
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="res_id" id="modalResId">
                <div class="modal-body p-4">
                    <p class="mb-3 text-muted">
                        Reservation: <strong id="modalCode" style="color: var(--gold-dark);"></strong>
                    </p>
                    <label class="form-label">New Status</label>
                    <select name="new_status" id="modalStatus" class="form-select">
                        <?php foreach (['pending','confirmed','checked_in','checked_out','cancelled'] as $s): ?>
                            <option value="<?= $s ?>"><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('statusModal').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('modalResId').value = btn.dataset.id;
    document.getElementById('modalCode').textContent = btn.dataset.code;
    document.getElementById('modalStatus').value = btn.dataset.status;
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
