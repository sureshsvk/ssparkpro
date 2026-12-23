<?php
require_once 'config/db.php';
require_once 'config/notify.php';

// Helper to keep customers.paid_amount synced with total payments
function syncCustomerPaidAmount($pdo, $customerId) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    $totalPaid = (float)$stmt->fetchColumn();

    $pdo->prepare("UPDATE customers SET paid_amount = ? WHERE id = ?")
        ->execute([$totalPaid, $customerId]);
}

// Add or Update Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payment'])) {
    $id           = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $customer_id  = (int)$_POST['customer_id'];
    $payment_date = $_POST['payment_date'];
    $amount       = (float)$_POST['amount'];
    $payment_mode = $_POST['payment_mode'];
    $reference_no = trim($_POST['reference_no'] ?? '');
    $narration    = trim($_POST['narration'] ?? '');

    if ($id > 0) {
        $old = $pdo->prepare("SELECT customer_id FROM payments WHERE id = ?");
        $old->execute([$id]);
        $prevCustId = (int)$old->fetchColumn();

        $pdo->prepare("UPDATE payments SET customer_id=?, payment_date=?, amount=?, payment_mode=?, reference_no=?, narration=? WHERE id=?")
            ->execute([$customer_id, $payment_date, $amount, $payment_mode, $reference_no, $narration, $id]);

        syncCustomerPaidAmount($pdo, $customer_id);
        if ($prevCustId && $prevCustId !== $customer_id) {
            syncCustomerPaidAmount($pdo, $prevCustId);
        }
    } else {
        $pdo->prepare("INSERT INTO payments (customer_id, payment_date, amount, payment_mode, reference_no, narration) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$customer_id, $payment_date, $amount, $payment_mode, $reference_no, $narration]);

        syncCustomerPaidAmount($pdo, $customer_id);

        // Fetch customer details for ntfy alert
        $cStmt = $pdo->prepare("
            SELECT c.vehicle_no, c.contact_no, ps.slot_code,
                   (c.rent_amount - c.discount_amount - c.paid_amount) AS due_amount
            FROM customers c
            JOIN parking_slots ps ON c.slot_id = ps.id
            WHERE c.id = ?
        ");
        $cStmt->execute([$customer_id]);
        if ($c = $cStmt->fetch()) {
            $due = max(0, (float)$c['due_amount']);
            $msg = "Vehicle: {$c['vehicle_no']} ({$c['slot_code']})\n"
                 . "Received: ₹" . number_format($amount, 2) . " via {$payment_mode}\n"
                 . "Pending Due: ₹" . number_format($due, 2);
            sendOwnerAlert("Payment Received: ₹" . number_format($amount), $msg, 'default', 'money_with_wings,white_check_mark');
        }
    }

    header("Location: payments.php?msg=saved");
    exit;
}

// Delete Payment
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT customer_id FROM payments WHERE id = ?");
    $stmt->execute([$delId]);
    $custId = (int)$stmt->fetchColumn();

    $pdo->prepare("DELETE FROM payments WHERE id = ?")->execute([$delId]);
    if ($custId) {
        syncCustomerPaidAmount($pdo, $custId);
    }
    header("Location: payments.php?msg=deleted");
    exit;
}

// Fetch Payments List
$payments = $pdo->query("
    SELECT p.*, c.vehicle_no, c.contact_no, ps.slot_code
    FROM payments p
    JOIN customers c ON p.customer_id = c.id
    JOIN parking_slots ps ON c.slot_id = ps.id
    ORDER BY p.payment_date DESC, p.id DESC
")->fetchAll();

// Customers list for dropdown
$customersList = $pdo->query("
    SELECT c.id, c.vehicle_no, ps.slot_code, c.rent_amount, c.discount_amount, c.paid_amount
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    ORDER BY c.id DESC
")->fetchAll();

$preCustId = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

require_once 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Receive & Manage Payments</h3>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#payModal" onclick="resetPay()">
        <i class="bi bi-cash-coin me-1"></i>Receive Payment
    </button>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= $_GET['msg'] === 'deleted' ? 'Payment deleted & balance updated.' : 'Payment saved & customer balance updated.' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Vehicle / Slot</th>
                    <th>Amount (₹)</th>
                    <th>Mode</th>
                    <th>Ref No</th>
                    <th>Narration</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?= date('d-m-Y', strtotime($p['payment_date'])) ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['vehicle_no']) ?></strong>
                        <span class="badge bg-dark ms-1"><?= htmlspecialchars($p['slot_code']) ?></span>
                    </td>
                    <td class="fw-bold text-success">₹<?= number_format($p['amount'], 2) ?></td>
                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($p['payment_mode']) ?></span></td>
                    <td><?= htmlspecialchars($p['reference_no'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($p['narration'] ?: '-') ?></td>
                    <td class="text-nowrap">
                        <a href="ledger.php?customer_id=<?= $p['customer_id'] ?>" class="btn btn-sm btn-primary" title="View Ledger">
                            <i class="bi bi-journal-text"></i>
                        </a>
                        <button class="btn btn-sm btn-warning" onclick='editPay(<?= json_encode($p) ?>)' title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="payments.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this payment? Customer balance will be recalculated.')" title="Delete">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Receive Rental Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="p_id">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Customer / Vehicle *</label>
                    <select name="customer_id" id="p_cust" class="form-select" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php foreach ($customersList as $cl):
                            $due = max(0, ($cl['rent_amount'] - $cl['discount_amount']) - $cl['paid_amount']);
                        ?>
                            <option value="<?= $cl['id'] ?>">
                                <?= htmlspecialchars($cl['vehicle_no']) ?> (<?= htmlspecialchars($cl['slot_code']) ?>) — Due: ₹<?= number_format($due, 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="payment_date" id="p_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Amount (₹) *</label>
                        <input type="number" step="0.01" name="amount" id="p_amt" class="form-control" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Payment Mode *</label>
                        <select name="payment_mode" id="p_mode" class="form-select" required>
                            <option value="UPI">UPI</option>
                            <option value="Cash">Cash</option>
                            <option value="Card">Card</option>
                            <option value="NEFT">NEFT</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Ref / UPI ID</label>
                        <input type="text" name="reference_no" id="p_ref" class="form-control" placeholder="Optional">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Narration</label>
                    <textarea name="narration" id="p_narr" class="form-control" rows="2" placeholder="e.g., Dec 2026 rent / balance cleared"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="save_payment" class="btn btn-success w-100">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function resetPay() {
    document.getElementById('p_id').value = '';
    document.querySelector('#payModal form').reset();
}
function editPay(p) {
    document.getElementById('p_id').value = p.id;
    document.getElementById('p_cust').value = p.customer_id;
    document.getElementById('p_date').value = p.payment_date;
    document.getElementById('p_amt').value = p.amount;
    document.getElementById('p_mode').value = p.payment_mode;
    document.getElementById('p_ref').value = p.reference_no || '';
    document.getElementById('p_narr').value = p.narration || '';
    new bootstrap.Modal(document.getElementById('payModal')).show();
}

<?php if ($preCustId > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    resetPay();
    document.getElementById('p_cust').value = <?= $preCustId ?>;
    new bootstrap.Modal(document.getElementById('payModal')).show();
});
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>