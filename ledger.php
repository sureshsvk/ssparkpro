<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$customersList = $pdo->query("
    SELECT c.id, c.vehicle_no, ps.slot_code, c.contact_no
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    ORDER BY c.id DESC
")->fetchAll();

$customerId = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$customer = null;
$entries = [];

if ($customerId > 0) {
    $cStmt = $pdo->prepare("
        SELECT c.*, ps.slot_code, rc.name AS rental_type
        FROM customers c
        JOIN parking_slots ps ON c.slot_id = ps.id
        JOIN rental_categories rc ON c.rental_category_id = rc.id
        WHERE c.id = ?
    ");
    $cStmt->execute([$customerId]);
    $customer = $cStmt->fetch();

    if ($customer) {
        $netRent = max(0, (float)$customer['rent_amount'] - (float)$customer['discount_amount']);
        $entries[] = [
            'date'   => $customer['in_date'],
            'type'   => 'Parking Charge',
            'detail' => "{$customer['rental_type']} Rent (Slot {$customer['slot_code']})"
                      . ($customer['discount_amount'] > 0 ? " [Disc: ₹{$customer['discount_amount']}]" : ""),
            'debit'  => $netRent,
            'credit' => 0
        ];

        $pStmt = $pdo->prepare("SELECT * FROM payments WHERE customer_id = ? ORDER BY payment_date ASC, id ASC");
        $pStmt->execute([$customerId]);
        foreach ($pStmt->fetchAll() as $p) {
            $entries[] = [
                'date'   => $p['payment_date'],
                'type'   => 'Payment (' . $p['payment_mode'] . ')',
                'detail' => trim(($p['reference_no'] ? "Ref: {$p['reference_no']} " : "") . $p['narration']),
                'debit'  => 0,
                'credit' => (float)$p['amount']
            ];
        }
    }
}
?>

<style>
@media print {
    .sidebar, .navbar, .no-print { display: none !important; }
    main { width: 100% !important; margin: 0 !important; padding: 0 !important; }
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <h3 class="fw-bold mb-0">Customer Ledger</h3>
    <?php if ($customer): ?>
        <div class="d-flex gap-2">
            <a href="payments.php?customer_id=<?= $customer['id'] ?>" class="btn btn-success btn-sm">
                <i class="bi bi-plus-circle me-1"></i>Receive Payment
            </a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i>Print Ledger
            </button>
        </div>
    <?php endif; ?>
</div>

<form method="GET" class="card border-0 shadow-sm rounded-4 p-3 mb-4 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label fw-semibold">Select Customer / Vehicle</label>
            <select name="customer_id" class="form-select" required>
                <option value="">-- Choose Vehicle --</option>
                <?php foreach ($customersList as $cl): ?>
                    <option value="<?= $cl['id'] ?>" <?= $customerId == $cl['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cl['vehicle_no']) ?> — Slot <?= htmlspecialchars($cl['slot_code']) ?> (<?= htmlspecialchars($cl['contact_no']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>View Ledger</button>
        </div>
    </div>
</form>

<?php if ($customer): ?>
<div class="card border-0 shadow-sm rounded-4 p-4">
    <div class="d-flex flex-wrap justify-content-between border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($customer['vehicle_no']) ?> <span class="badge bg-dark"><?= htmlspecialchars($customer['slot_code']) ?></span></h5>
            <div class="small text-muted">
                <?= htmlspecialchars($customer['vehicle_details']) ?> | Contact: <?= htmlspecialchars($customer['contact_no']) ?> | Plan: <?= htmlspecialchars($customer['rental_type']) ?>
            </div>
        </div>
        <div class="text-md-end mt-2 mt-md-0">
            <div class="small text-muted">IN Date: <?= date('d-m-Y', strtotime($customer['in_date'])) ?></div>
            <span class="badge <?= $customer['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= $customer['status'] ?></span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th>Details</th>
                    <th class="text-end">Debit (₹)</th>
                    <th class="text-end">Credit (₹)</th>
                    <th class="text-end">Balance (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $balance = 0; $totalDebit = 0; $totalCredit = 0;
                foreach ($entries as $e):
                    $totalDebit  += $e['debit'];
                    $totalCredit += $e['credit'];
                    $balance     += ($e['debit'] - $e['credit']);
                ?>
                <tr>
                    <td><?= date('d-m-Y', strtotime($e['date'])) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($e['type']) ?></td>
                    <td><?= htmlspecialchars($e['detail'] ?: '-') ?></td>
                    <td class="text-end text-danger"><?= $e['debit'] > 0 ? number_format($e['debit'], 2) : '-' ?></td>
                    <td class="text-end text-success"><?= $e['credit'] > 0 ? number_format($e['credit'], 2) : '-' ?></td>
                    <td class="text-end fw-bold"><?= number_format($balance, 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="3" class="text-end">Totals / Closing Balance</td>
                    <td class="text-end text-danger">₹<?= number_format($totalDebit, 2) ?></td>
                    <td class="text-end text-success">₹<?= number_format($totalCredit, 2) ?></td>
                    <td class="text-end <?= $balance > 0 ? 'text-danger' : 'text-success' ?>">₹<?= number_format($balance, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php elseif ($customerId > 0): ?>
    <div class="alert alert-warning">Customer record not found.</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>