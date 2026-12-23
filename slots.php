<?php
require_once 'config/db.php';

$errorMsg = '';
$successMsg = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'saved') $successMsg = 'Parking slot saved successfully.';
    if ($_GET['msg'] === 'deleted') $successMsg = 'Parking slot deleted successfully.';
}

// Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_slot'])) {
    $id           = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $row_id       = strtoupper(trim($_POST['row_id']));
    $slot_number  = trim($_POST['slot_number']);
    $slot_code    = $row_id . $slot_number;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE parking_slots SET row_id=?, slot_number=?, slot_code=?, is_available=? WHERE id=?");
            $stmt->execute([$row_id, $slot_number, $slot_code, $is_available, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO parking_slots (row_id, slot_number, slot_code, is_available) VALUES (?, ?, ?, ?)");
            $stmt->execute([$row_id, $slot_number, $slot_code, $is_available]);
        }
        header("Location: slots.php?msg=saved");
        exit;
    } catch (PDOException $e) {
        // Error code 1062 = Duplicate entry for UNIQUE key
        if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
            $errorMsg = "Slot code <strong>" . htmlspecialchars($slot_code) . "</strong> already exists! Please enter a different slot number.";
        } else {
            $errorMsg = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Delete
if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM parking_slots WHERE id=?")->execute([(int)$_GET['delete']]);
        header("Location: slots.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        // Prevent crash if slot is currently assigned to a customer
        if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451) {
            $errorMsg = "Cannot delete this slot because it is linked to a customer record.";
        } else {
            $errorMsg = "Could not delete slot: " . htmlspecialchars($e->getMessage());
        }
    }
}

$slots = $pdo->query("SELECT * FROM parking_slots ORDER BY row_id, slot_number")->fetchAll();
require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Parking Slot Entry</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#slotFormModal" onclick="resetForm()">
        <i class="bi bi-plus-lg me-1"></i>Add Slot
    </button>
</div>

<!-- Friendly Alert Messages -->
<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $errorMsg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= $successMsg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Row</th>
                    <th>Slot No</th>
                    <th>Parking Code</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($slots as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['row_id']) ?></td>
                    <td><?= htmlspecialchars($s['slot_number']) ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($s['slot_code']) ?></td>
                    <td>
                        <span class="badge <?= $s['is_available'] ? 'bg-success' : 'bg-danger' ?>">
                            <?= $s['is_available'] ? 'Available' : 'Occupied' ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick='editSlot(<?= json_encode($s) ?>)'><i class="bi bi-pencil"></i></button>
                        <a href="slots.php?delete=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this slot?')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="slotFormModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Parking Slot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="slot_id">
                <div class="mb-3">
                    <label class="form-label">Row ID (e.g., A, B, C)</label>
                    <input type="text" name="row_id" id="row_id" class="form-control text-uppercase" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Slot Number (e.g., 101, 102)</label>
                    <input type="text" name="slot_number" id="slot_number" class="form-control" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_available" id="is_available" checked>
                    <label class="form-check-label">Available</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="save_slot" class="btn btn-primary">Save Slot</button>
            </div>
        </form>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('slot_id').value = '';
    document.getElementById('row_id').value = '';
    document.getElementById('slot_number').value = '';
    document.getElementById('is_available').checked = true;
}
function editSlot(s) {
    document.getElementById('slot_id').value = s.id;
    document.getElementById('row_id').value = s.row_id;
    document.getElementById('slot_number').value = s.slot_number;
    document.getElementById('is_available').checked = s.is_available == 1;
    new bootstrap.Modal(document.getElementById('slotFormModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>