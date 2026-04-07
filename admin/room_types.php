<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pageTitle = 'Room Types';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id          = sanitize_int($_POST['type_id'] ?? 0);
        $name        = clean($_POST['name'] ?? '');
        $desc        = clean($_POST['description'] ?? '');
        $price       = sanitize_float($_POST['base_price'] ?? 0);
        $maxOcc      = sanitize_int($_POST['max_occupancy'] ?? 2);
        $imageUrl    = clean($_POST['image_url'] ?? '');
        $amenities   = array_filter(array_map('trim', explode("\n", $_POST['amenities'] ?? '')));

        if ($name && $price > 0) {
            $amenitiesJson = json_encode(array_values($amenities));
            if ($action === 'add') {
                db()->prepare("INSERT INTO room_types (name, description, base_price, max_occupancy, amenities, image_url) VALUES (?,?,?,?,?,?)")
                   ->execute([$name, $desc, $price, $maxOcc, $amenitiesJson, $imageUrl]);
                set_flash('success', 'Room type "' . $name . '" added.');
            } else {
                db()->prepare("UPDATE room_types SET name=?, description=?, base_price=?, max_occupancy=?, amenities=?, image_url=? WHERE id=?")
                   ->execute([$name, $desc, $price, $maxOcc, $amenitiesJson, $imageUrl, $id]);
                set_flash('success', 'Room type updated.');
            }
        }
    } elseif ($action === 'delete') {
        $id = sanitize_int($_POST['type_id'] ?? 0);
        $check = db()->prepare("SELECT COUNT(*) FROM rooms WHERE room_type_id = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete: rooms of this type exist.');
        } else {
            db()->prepare("DELETE FROM room_types WHERE id=?")->execute([$id]);
            set_flash('success', 'Room type deleted.');
        }
    }

    header('Location: ' . APP_URL . '/admin/room_types.php');
    exit;
}

$types = db()->query("
    SELECT rt.*, COUNT(r.id) AS room_count
    FROM room_types rt
    LEFT JOIN rooms r ON r.room_type_id = rt.id
    GROUP BY rt.id ORDER BY rt.base_price
")->fetchAll();

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-end mb-4">
    <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#typeModal" data-action="add">
        <i class="bi bi-plus-lg me-2"></i>Add Room Type
    </button>
</div>

<div class="row g-4">
    <?php foreach ($types as $t):
        $amenities = json_decode($t['amenities'], true) ?? [];
    ?>
    <div class="col-lg-6">
        <div class="ghh-card overflow-hidden">
            <div class="row g-0">
                <div class="col-4" style="min-height: 160px; position: relative;">
                    <img src="<?= clean($t['image_url']) ?>" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;" alt="">
                </div>
                <div class="col-8">
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 style="font-family: var(--font-serif); font-size: 1.15rem;">
                                <?= clean($t['name']) ?>
                            </h6>
                            <span class="price-tag" style="font-size: 1.1rem;">
                                <?= format_currency($t['base_price']) ?><small class="text-muted">/night</small>
                            </span>
                        </div>
                        <p class="text-muted small mb-2" style="line-height:1.5;">
                            <?= clean(substr($t['description'], 0, 80)) ?>...
                        </p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach (array_slice($amenities, 0, 3) as $a): ?>
                                <span class="amenity-badge"><?= clean($a) ?></span>
                            <?php endforeach; ?>
                            <?php if (count($amenities) > 3): ?>
                                <span class="amenity-badge text-gold">+<?= count($amenities)-3 ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-muted">
                                <i class="bi bi-building me-1"></i><?= $t['room_count'] ?> room<?= $t['room_count']!=1?'s':'' ?>
                                &nbsp;·&nbsp;
                                <i class="bi bi-people me-1"></i>Max <?= $t['max_occupancy'] ?>
                            </span>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline-secondary"
                                        data-bs-toggle="modal" data-bs-target="#typeModal"
                                        data-action="edit"
                                        data-id="<?= $t['id'] ?>"
                                        data-name="<?= clean($t['name']) ?>"
                                        data-desc="<?= clean($t['description']) ?>"
                                        data-price="<?= $t['base_price'] ?>"
                                        data-maxocc="<?= $t['max_occupancy'] ?>"
                                        data-imageurl="<?= clean($t['image_url']) ?>"
                                        data-amenities="<?= clean(implode("\n", $amenities)) ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type_id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            data-confirm="Delete '<?= clean($t['name']) ?>'?">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="typeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border:1px solid rgba(201,168,76,.2);">
            <div class="modal-header" style="background: var(--navy); border:none;">
                <h5 class="modal-title text-white" style="font-family: var(--font-serif);" id="typeModalTitle">
                    Add Room Type
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="typeAction" value="add">
                <input type="hidden" name="type_id" id="typeId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Type Name</label>
                            <input type="text" name="name" id="typeName" class="form-control" required placeholder="e.g. Deluxe Suite">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Base Price / Night</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="base_price" id="typePrice" class="form-control" required min="1" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Max Occupancy</label>
                            <input type="number" name="max_occupancy" id="typeMaxOcc" class="form-control" required min="1" max="10" value="2">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="typeDesc" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Image URL</label>
                            <input type="url" name="image_url" id="typeImageUrl" class="form-control"
                                   placeholder="https://...">
                        </div>
                        <div class="col-12">
                            <label class="form-label">
                                Amenities <span class="text-muted fw-normal">(one per line)</span>
                            </label>
                            <textarea name="amenities" id="typeAmenities" class="form-control" rows="5"
                                      placeholder="Free WiFi&#10;Air Conditioning&#10;Flat-screen TV"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gold" id="typeSubmitBtn">Add Room Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('typeModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    const action = btn.dataset.action;
    document.getElementById('typeAction').value = action;
    document.getElementById('typeModalTitle').textContent = action === 'add' ? 'Add Room Type' : 'Edit Room Type';
    document.getElementById('typeSubmitBtn').textContent  = action === 'add' ? 'Add Room Type' : 'Save Changes';

    if (action === 'edit') {
        document.getElementById('typeId').value       = btn.dataset.id;
        document.getElementById('typeName').value     = btn.dataset.name;
        document.getElementById('typePrice').value    = btn.dataset.price;
        document.getElementById('typeMaxOcc').value   = btn.dataset.maxocc;
        document.getElementById('typeDesc').value     = btn.dataset.desc;
        document.getElementById('typeImageUrl').value = btn.dataset.imageurl;
        document.getElementById('typeAmenities').value = btn.dataset.amenities;
    } else {
        document.getElementById('typeId').value = '';
        document.getElementById('typeName').value = '';
        document.getElementById('typePrice').value = '';
        document.getElementById('typeMaxOcc').value = '2';
        document.getElementById('typeDesc').value = '';
        document.getElementById('typeImageUrl').value = '';
        document.getElementById('typeAmenities').value = '';
    }
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
