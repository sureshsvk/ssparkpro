<?php
require_once 'config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt =$pdo->prepare("
    SELECT c.*, ps.slot_code, rc.name AS rental_type
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    JOIN rental_categories rc ON c.rental_category_id = rc.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c =$stmt->fetch();

if (!$c) {
    die("Receipt not found.");
}

$netAmt = max(0, (float)$c['rent_amount'] - (float)$c['discount_amount']);$dueAmt = max(0, $netAmt - (float)$c['paid_amount']);
$receiptNo = 'PK-' . str_pad($c['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= $receiptNo ?> - ParkPro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .receipt-box { max-width: 480px; margin: 20px auto; background: #fff; padding: 24px; border-radius: 12px; border: 1px dashed #cbd5e1; }
        .receipt-title { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt-box { margin: 0 auto; border: none; padding: 10px; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="receipt-box shadow-sm">
    <div class="text-center receipt-title">
        <h4 class="fw-bold mb-0"><i class="bi bi-car-front-fill text-primary me-1"></i> ParkPro Parking</h4>
        <small class="text-muted">Parking Receipt / Challan</small>
    </div>

    <div class="d-flex justify-content-between small mb-2">
        <span><strong>Receipt No:</strong> <?= $receiptNo ?></span>
        <span><strong>Date:</strong> <?= date('d-m-Y') ?></span>
    </div>

    <table class="table table-sm table-borderless border-top border-bottom my-2">
        <tbody>
            <tr><td class="text-muted">Vehicle No</td><td class="text-end fw-bold"><?= htmlspecialchars($c['vehicle_no']) ?></td></tr>
            <?php if ($c['vehicle_details']): ?>
            <tr><td class="text-muted">Vehicle Details</td><td class="text-end"><?= htmlspecialchars($c['vehicle_details']) ?></td></tr>
            <?php endif; ?>
            <tr><td class="text-muted">Parking Slot</td><td class="text-end"><span class="badge bg-dark"><?= htmlspecialchars($c['slot_code']) ?></span></td></tr>
            <tr><td class="text-muted">Rental Plan</td><td class="text-end"><?= htmlspecialchars($c['rental_type']) ?></td></tr>
            <tr><td class="text-muted">Contact</td><td class="text-end"><?= htmlspecialchars($c['contact_no']) ?></td></tr>
            <tr><td class="text-muted">IN Date & Time</td><td class="text-end"><?= date('d-m-Y', strtotime($c['in_date'])) ?> <?= substr($c['in_time'], 0, 5) ?></td></tr>
            <tr><td class="text-muted">Status</td><td class="text-end fw-semibold"><?= htmlspecialchars($c['status']) ?></td></tr>
        </tbody>
    </table>

    <table class="table table-sm table-borderless mb-2">
        <tbody>
            <tr><td>Rent Amount</td><td class="text-end">₹<?= number_format($c['rent_amount'], 2) ?></td></tr>
            <tr><td>Discount</td><td class="text-end text-success">- ₹<?= number_format($c['discount_amount'], 2) ?></td></tr>
            <tr class="border-top fw-bold"><td>Net Payable</td><td class="text-end">₹<?= number_format($netAmt, 2) ?></td></tr>
            <tr><td>Paid Amount</td><td class="text-end text-primary fw-bold">₹<?= number_format($c['paid_amount'], 2) ?></td></tr>
            <tr class="border-top">
                <td class="fw-bold">Pending Due</td>
                <td class="text-end fw-bold <?= $dueAmt > 0 ? 'text-danger' : 'text-success' ?>">₹<?= number_format($dueAmt, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <?php if ($c['narration']): ?>
        <div class="small text-muted border-top pt-2">
            <strong>Note:</strong> <?= htmlspecialchars($c['narration']) ?>
        </div>
    <?php endif; ?>

    <div class="text-center mt-4 pt-2 border-top small text-muted">
        Thank you for parking with us! Keep this challan safe.
    </div>

    <div class="d-flex gap-2 mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary w-100"><i class="bi bi-printer me-1"></i>Print / Save PDF</button>
        <a href="customers.php" class="btn btn-outline-secondary w-100">Back</a>
    </div>
</div>

</body>
</html>