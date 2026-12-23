<?php
require_once 'config/db.php';
require_once 'config/notify.php';

$errorMsg = '';

if (isset($_POST['save_customer'])) {
    $id            = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $slot_id       = (int)$_POST['slot_id'];
    $rental_cat_id = (int)$_POST['rental_category_id'];
    $discount_amt  = (float)($_POST['discount_amount'] ?? 0);
    $paid_amt      = (float)($_POST['paid_amount'] ?? 0);
    $status        = $_POST['status'] ?? 'Active';
    $vehicle_no    = strtoupper(trim($_POST['vehicle_no']));
    $contact_no    = trim($_POST['contact_no']);

    // Check if the selected slot is already occupied by another Active customer
    $occCheck = $pdo->prepare("SELECT id, vehicle_no FROM customers WHERE slot_id = ? AND status = 'Active' AND id != ?");
    $occCheck->execute([$slot_id, $id]);
    $existingBooking = $occCheck->fetch();

    if ($existingBooking && $status === 'Active') {
        $slotNameStmt = $pdo->prepare("SELECT slot_code FROM parking_slots WHERE id = ?");
        $slotNameStmt->execute([$slot_id]);
        $sCode = $slotNameStmt->fetchColumn();
        $errorMsg = "Warning: Slot <strong>{$sCode}</strong> is already occupied by vehicle <strong>" . htmlspecialchars($existingBooking['vehicle_no']) . "</strong>! Please choose a free slot.";
    } else {
        // Fetch rent amount automatically
        $rAmt = $pdo->prepare("SELECT amount FROM rental_categories WHERE id=?");
        $rAmt->execute([$rental_cat_id]);
        $rent_amount = (float)$rAmt->fetchColumn();

        $netAmt = max(0, $rent_amount - $discount_amt);
        $dueAmt = max(0, $netAmt - $paid_amt);

        // Fetch slot code & rental category name for alerts
        $sStmt = $pdo->prepare("SELECT slot_code FROM parking_slots WHERE id=?");
        $sStmt->execute([$slot_id]);
        $slotCode = $sStmt->fetchColumn();

        $cStmt = $pdo->prepare("SELECT name FROM rental_categories WHERE id=?");
        $cStmt->execute([$rental_cat_id]);
        $catName = $cStmt->fetchColumn();

        // Handle 3 file uploads
        $aadhar    = uploadDoc('aadhar_copy');
        $rc        = uploadDoc('rc_copy');
        $agreement = uploadDoc('agreement_copy');

        if ($id > 0) {
            $old = $pdo->prepare("SELECT aadhar_copy, rc_copy, agreement_copy, slot_id, status FROM customers WHERE id=?");
            $old->execute([$id]);
            $prev = $old->fetch();

            $aadhar    = $aadhar ?: $prev['aadhar_copy'];
            $rc        = $rc ?: $prev['rc_copy'];
            $agreement = $agreement ?: $prev['agreement_copy'];

            $pdo->prepare("UPDATE customers SET 
                vehicle_no=?, vehicle_details=?, address=?, place=?, contact_no=?, reference_details=?, 
                aadhar_copy=?, rc_copy=?, agreement_copy=?, slot_id=?, rental_category_id=?, 
                in_date=?, in_time=?, rent_amount=?, discount_amount=?, paid_amount=?, narration=?, status=? 
                WHERE id=?")
                ->execute([
                    $vehicle_no, $_POST['vehicle_details'], $_POST['address'], $_POST['place'],
                    $contact_no, $_POST['reference_details'], $aadhar, $rc, $agreement,
                    $slot_id, $rental_cat_id, $_POST['in_date'], $_POST['in_time'],
                    $rent_amount, $discount_amt, $paid_amt, $_POST['narration'], $status, $id
                ]);

            // Sync slot availability
            if ($prev['slot_id'] != $slot_id) {
                $pdo->prepare("UPDATE parking_slots SET is_available=1 WHERE id=?")->execute([$prev['slot_id']]);
            }
            $slotAvail = ($status === 'CheckedOut') ? 1 : 0;
            $pdo->prepare("UPDATE parking_slots SET is_available=? WHERE id=?")->execute([$slotAvail, $slot_id]);

            // Checkout Alert
            if (($prev['status'] ?? 'Active') !== 'CheckedOut' && $status === 'CheckedOut') {
                $dueNote  = $dueAmt > 0 ? "PENDING DUE: ₹" . number_format($dueAmt, 2) : "All dues cleared";
                $msg      = "Vehicle: {$vehicle_no}\n"
                          . "Slot {$slotCode} is now AVAILABLE.\n"
                          . "Contact: {$contact_no}\n"
                          . "Status: {$dueNote}";
                $priority = $dueAmt > 0 ? 'urgent' : 'default';
                $tags     = $dueAmt > 0 ? 'warning,outbox_tray' : 'white_check_mark,car';
                $actions  = "view, Call Customer, tel:{$contact_no}";

                sendOwnerAlert("Checkout: {$slotCode}", $msg, $priority, $tags, $actions);
            }
        } else {
            $pdo->prepare("INSERT INTO customers 
                (vehicle_no, vehicle_details, address, place, contact_no, reference_details, 
                 aadhar_copy, rc_copy, agreement_copy, slot_id, rental_category_id, 
                 in_date, in_time, rent_amount, discount_amount, paid_amount, narration, status) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Active')")
                ->execute([
                    $vehicle_no, $_POST['vehicle_details'], $_POST['address'], $_POST['place'],
                    $contact_no, $_POST['reference_details'], $aadhar, $rc, $agreement,
                    $slot_id, $rental_cat_id, $_POST['in_date'], $_POST['in_time'],
                    $rent_amount, $discount_amt, $paid_amt, $_POST['narration']
                ]);

            $pdo->prepare("UPDATE parking_slots SET is_available=0 WHERE id=?")->execute([$slot_id]);

            // New Parking Alert
            $msg = "Vehicle: {$vehicle_no}\n"
                 . "Slot: {$slotCode} ({$catName})\n"
                 . "Contact: {$contact_no}\n"
                 . "Paid: ₹" . number_format($paid_amt, 2) . " | Due: ₹" . number_format($dueAmt, 2);
            $actions = "view, Call Customer, tel:{$contact_no}";

            sendOwnerAlert("New Parking: {$slotCode}", $msg, 'high', 'car,moneybag', $actions);
        }

        header("Location: customers.php?saved=1");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $c = $pdo->prepare("SELECT slot_id FROM customers WHERE id=?");
    $c->execute([(int)$_GET['delete']]);
    if ($row = $c->fetch()) {
        $pdo->prepare("UPDATE parking_slots SET is_available=1 WHERE id=?")->execute([$row['slot_id']]);
    }
    $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([(int)$_GET['delete']]);
    header("Location: customers.php");
    exit;
}

$customers = $pdo->query("
    SELECT c.*, ps.slot_code, rc.name AS rental_type
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    JOIN rental_categories rc ON c.rental_category_id = rc.id
    ORDER BY c.id DESC
")->fetchAll();

$allSlots = $pdo->query("
    SELECT ps.id, ps.slot_code,
           CASE 
               WHEN EXISTS (
                   SELECT 1 FROM customers c 
                   WHERE c.slot_id = ps.id AND c.status = 'Active'
               ) THEN 0 
               ELSE 1 
           END AS is_available
    FROM parking_slots ps
    ORDER BY ps.slot_code
")->fetchAll();
$rentalCats = $pdo->query("SELECT * FROM rental_categories")->fetchAll();
$preSlotId  = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0;

require_once 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Customer & Vehicle Entry</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#custModal" onclick="resetCust()">
        <i class="bi bi-plus-lg me-1"></i>New Entry
    </button>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $errorMsg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>Customer record saved successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Vehicle No</th>
                    <th>Slot</th>
                    <th>Type</th>
                    <th>Contact</th>
                    <th>IN Date</th>
                    <th>Due (₹)</th>
                    <th>Docs</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c):
                    $due = max(0, ($c['rent_amount'] - $c['discount_amount']) - $c['paid_amount']);
                ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($c['vehicle_no']) ?></strong><br>
                        <small class="text-muted"><?= htmlspecialchars($c['vehicle_details']) ?></small>
                    </td>
                    <td><span class="badge bg-dark"><?= htmlspecialchars($c['slot_code']) ?></span></td>
                    <td><span class="badge bg-primary"><?= htmlspecialchars($c['rental_type']) ?></span></td>
                    <td>
                        <a href="tel:<?= htmlspecialchars($c['contact_no']) ?>" class="text-decoration-none">
                            <?= htmlspecialchars($c['contact_no']) ?>
                        </a>
                    </td>
                    <td><?= $c['in_date'] ?> <?= substr($c['in_time'], 0, 5) ?></td>
                    <td class="fw-bold <?= $due > 0 ? 'text-danger' : 'text-success' ?>">₹<?= number_format($due, 2) ?></td>
                    <td>
                        <?php if ($c['aadhar_copy']): ?><a href="uploads/<?= $c['aadhar_copy'] ?>" target="_blank" class="badge bg-secondary text-decoration-none">Aadhaar</a><?php endif; ?>
                        <?php if ($c['rc_copy']): ?><a href="uploads/<?= $c['rc_copy'] ?>" target="_blank" class="badge bg-secondary text-decoration-none">RC</a><?php endif; ?>
                        <?php if ($c['agreement_copy']): ?><a href="uploads/<?= $c['agreement_copy'] ?>" target="_blank" class="badge bg-secondary text-decoration-none">Agr</a><?php endif; ?>
                    </td>
                    <td><span class="badge <?= $c['status'] == 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= $c['status'] ?></span></td>
                    <td class="text-nowrap">
                        <a href="receipt.php?id=<?= $c['id'] ?>" target="_blank" class="btn btn-sm btn-info text-white" title="Print Receipt / Challan">
                            <i class="bi bi-printer"></i>
                        </a>
                        <button class="btn btn-sm btn-warning" onclick='editCust(<?= json_encode($c) ?>)' title="Edit / Checkout">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="customers.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete entry?')" title="Delete">
                            <i class="bi bi-trash"></i>
                        </a>
                        <a href="payments.php?customer_id=<?= $c['id'] ?>" class="btn btn-sm btn-success" title="Receive Payment">
                            <i class="bi bi-cash-coin"></i>
                        </a>
                        <a href="ledger.php?customer_id=<?= $c['id'] ?>" class="btn btn-sm btn-primary" title="View Ledger">
                            <i class="bi bi-journal-text"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Customer Modal -->
<div class="modal fade" id="custModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Customer Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="c_id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Vehicle No *</label>
                        <input type="text" name="vehicle_no" id="c_vno" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Additional Vehicle Details</label>
                        <input type="text" name="vehicle_details" id="c_vdet" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Number *</label>
                        <input type="tel" name="contact_no" id="c_contact" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Place</label>
                        <input type="text" name="place" id="c_place" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" id="c_addr" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference Details</label>
                        <input type="text" name="reference_details" id="c_ref" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Parking Slot *</label>
                        <select name="slot_id" id="c_slot" class="form-select" required>
                            <!-- Populated dynamically by JS so occupied slots stay hidden on new entries -->
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Rental Type *</label>
                        <select name="rental_category_id" id="c_rcat" class="form-select" required>
                            <?php foreach ($rentalCats as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= $r['name'] ?> (₹<?= $r['amount'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" id="c_status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="CheckedOut">CheckedOut</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">IN Date *</label>
                        <input type="date" name="in_date" id="c_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">IN Time *</label>
                        <input type="time" name="in_time" id="c_time" class="form-control" value="<?= date('H:i') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Discount (₹)</label>
                        <input type="number" step="0.01" name="discount_amount" id="c_disc" class="form-control" value="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Paid Amount (₹)</label>
                        <input type="number" step="0.01" name="paid_amount" id="c_paid" class="form-control" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Aadhaar Copy</label>
                        <input type="file" name="aadhar_copy" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">RC Copy</label>
                        <input type="file" name="rc_copy" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Agreement Copy</label>
                        <input type="file" name="agreement_copy" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Narration</label>
                        <textarea name="narration" id="c_narr" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="save_customer" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<script>
const allSlotsData = <?= json_encode($allSlots) ?>;

// Only show FREE slots on New Entry; keep the customer's current slot visible on Edit
function populateSlotDropdown(currentSlotId = null) {
    const select = document.getElementById('c_slot');
    select.innerHTML = '';
    let count = 0;

    allSlotsData.forEach(s => {
        const isFree = Number(s.is_available) === 1;
        const isCurrent = currentSlotId && Number(s.id) === Number(currentSlotId);

        if (isFree || isCurrent) {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.slot_code + (isCurrent && !isFree ? ' (Current)' : ' (Available)');
            select.appendChild(opt);
            count++;
        }
    });

    if (count === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'No available slots!';
        select.appendChild(opt);
    }
}

function resetCust() {
    document.getElementById('c_id').value = '';
    document.querySelector('#custModal form').reset();
    populateSlotDropdown(null);
}

function editCust(c) {
    document.getElementById('c_id').value = c.id;
    document.getElementById('c_vno').value = c.vehicle_no;
    document.getElementById('c_vdet').value = c.vehicle_details || '';
    document.getElementById('c_contact').value = c.contact_no;
    document.getElementById('c_place').value = c.place || '';
    document.getElementById('c_addr').value = c.address || '';
    document.getElementById('c_ref').value = c.reference_details || '';
    populateSlotDropdown(c.slot_id);
    document.getElementById('c_slot').value = c.slot_id;
    document.getElementById('c_rcat').value = c.rental_category_id;
    document.getElementById('c_status').value = c.status;
    document.getElementById('c_date').value = c.in_date;
    document.getElementById('c_time').value = c.in_time;
    document.getElementById('c_disc').value = c.discount_amount;
    document.getElementById('c_paid').value = c.paid_amount;
    document.getElementById('c_narr').value = c.narration || '';
    new bootstrap.Modal(document.getElementById('custModal')).show();
}

// Auto-open modal with pre-selected slot when redirected from Dashboard
<?php if ($preSlotId > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    resetCust();
    document.getElementById('c_slot').value = <?= $preSlotId ?>;
    new bootstrap.Modal(document.getElementById('custModal')).show();
});
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>