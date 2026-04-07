<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pageTitle = 'Rooms Management';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $roomNum  = clean($_POST['room_number'] ?? '');
        $typeId   = sanitize_int($_POST['room_type_id'] ?? 0);
        $floor    = sanitize_int($_POST['floor'] ?? 1);
        $status   = clean($_POST['status'] ?? 'available');
        $notes    = clean($_POST['notes'] ?? '');

        $allowed  = ['available','occupied','maintenance','cleaning'];
        if ($roomNum && $typeId && in_array($status, $allowed)) {
            try {
                db()->prepare("INSERT INTO rooms (room_number, room_type_id, floor, status, notes) VALUES (?,?,?,?,?)")
                   ->execute([$roomNum, $typeId, $floor, $status, $notes]);
                set_flash('success', 'Room ' . $roomNum . ' added successfully.');
            } catch (PDOException $e) {
                set_flash('error', 'Room number already exists.');
            }
        }

    } elseif ($action === 'update_status') {
        $roomId    = sanitize_int($_POST['room_id'] ?? 0);
        $newStatus = clean($_POST['new_status'] ?? '');
        $allowed   = ['available','occupied','maintenance','cleaning'];
        if ($roomId && in_array($newStatus, $allowed)) {
            db()->prepare("UPDATE rooms SET status=? WHERE id=?")->execute([$newStatus, $roomId]);
            set_flash('success', 'Room status updated.');
        }

    } elseif ($action === 'delete') {
        $roomId = sanitize_int($_POST['room_id'] ?? 0);
        // Check no active reservations
        $check = db()->prepare("SELECT COUNT(*) FROM reservations WHERE room_id = ? AND status IN ('pending','confirmed','checked_in')");
        $check->execute([$roomId]);
        if ($check->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete room with active reservations.');
        } else {
            db()->prepare("DELETE FROM rooms WHERE id=?")->execute([$roomId]);
            set_flash('success', 'Room deleted.');
        }
    }

    header('Location: ' . APP_URL . '/admin/rooms.php');
    exit;
}

$rooms     = db()->query("
    SELECT r.*, rt.name AS type_name, rt.base_price
    FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
    ORDER BY r.floor, r.room_number
")->fetchAll();

$roomTypes = db()->query("SELECT id, name FROM room_types ORDER BY base_price")->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="text-muted small"><?= count($rooms) ?> rooms total</div>
    <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addRoomModal">
        <i class="bi bi-plus-lg me-2"></i>Add Room
    </button>
</div>

<!-- Rooms Grid -->
<div class="row g-3">
    <?php foreach ($rooms as $room):
        $statusColors = [
            'available'   => '#27AE60',
            'occupied'    => '#C0392B',
            'maintenance' => '#F39C12',
            'cleaning'    => '#2980B9',
        ];
        $color = $statusColors[$room['status']] ?? '#999';
    ?>
    <div class="col-md-4 col-lg-3">
        <div class="ghh-card p-3 h-100" style="border-left: 3px solid <?= $color ?>;">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h6 class="mb-0" style="font-family: var(--font-serif); font-size: 1.2rem;">
                        Room <?= clean($room['room_number']) ?>
                    </h6>
                    <small class="text-muted">Floor <?= $room['floor'] ?></small>
                </div>
                <span class="status-badge status-<?= $room['status'] === 'available' ? 'confirmed' : ($room['status'] === 'occupied' ? 'cancelled' : 'pending') ?>">
                    <?= ucfirst($room['status']) ?>
                </span>
            </div>

            <div class="small text-muted mb-1"><?= clean($room['type_name']) ?></div>
            <div class="small mb-3" style="color: var(--gold-dark);">
                <?= format_currency($room['base_price']) ?>/night
            </div>

            <?php if ($room['notes']): ?>
            <div class="small text-muted mb-2 fst-italic"><?= clean($room['notes']) ?></div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-auto">
                <button class="btn btn-outline-secondary btn-sm flex-grow-1"
                        data-bs-toggle="modal" data-bs-target="#statusRoomModal"
                        data-id="<?= $room['id'] ?>"
                        data-number="<?= clean($room['room_number']) ?>"
                        data-status="<?= clean($room['status']) ?>">
                    <i class="bi bi-arrow-repeat"></i> Status
                </button>
                <form method="POST" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm"
                            data-confirm="Delete Room <?= clean($room['room_number']) ?>? This cannot be undone.">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Room Modal -->
<div class="modal fade" id="addRoomModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:1px solid rgba(201,168,76,.2);">
            <div class="modal-header" style="background: var(--navy); border: none;">
                <h5 class="modal-title text-white" style="font-family: var(--font-serif);">Add New Room</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_number" class="form-control" required placeholder="e.g. 501">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Floor</label>
                            <input type="number" name="floor" class="form-control" required min="1" max="50" value="1">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Room Type</label>
                            <select name="room_type_id" class="form-select" required>
                                <option value="">Select type...</option>
                                <?php foreach ($roomTypes as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= clean($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="available">Available</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="cleaning">Cleaning</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes <span class="text-muted fw-normal">(Optional)</span></label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Add Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Status Room Modal -->
<div class="modal fade" id="statusRoomModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:1px solid rgba(201,168,76,.2);">
            <div class="modal-header" style="background: var(--navy); border: none;">
                <h5 class="modal-title text-white" style="font-family: var(--font-serif);">Update Room Status</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="room_id" id="srRoomId">
                <div class="modal-body p-4">
                    <p class="text-muted mb-3">Room: <strong id="srRoomNum"></strong></p>
                    <label class="form-label">New Status</label>
                    <select name="new_status" id="srStatus" class="form-select">
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="cleaning">Cleaning</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('statusRoomModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('srRoomId').value = btn.dataset.id;
    document.getElementById('srRoomNum').textContent = 'Room ' + btn.dataset.number;
    document.getElementById('srStatus').value = btn.dataset.status;
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
