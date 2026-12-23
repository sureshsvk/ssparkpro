<?php
require_once 'config/db.php';
require_once 'includes/header.php';

// Dashboard KPIs
$occupiedCount  = $pdo->query("SELECT COUNT(*) FROM parking_slots WHERE is_available = 0")->fetchColumn();
$availableCount = $pdo->query("SELECT COUNT(*) FROM parking_slots WHERE is_available = 1")->fetchColumn();
$totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalCollected = $pdo->query("SELECT COALESCE(SUM(paid_amount), 0) FROM customers")->fetchColumn();
$totalDues      = $pdo->query("SELECT COALESCE(SUM(GREATEST(0, (rent_amount - discount_amount) - paid_amount)), 0) FROM customers")->fetchColumn();
$totalExpenses  = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();

$slots = $pdo->query("
    SELECT ps.*, rc.name AS rental_type, c.vehicle_no
    FROM parking_slots ps
    LEFT JOIN customers c ON ps.id = c.slot_id AND c.status = 'Active'
    LEFT JOIN rental_categories rc ON c.rental_category_id = rc.id
    ORDER BY ps.row_id, ps.slot_number
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Dashboard Overview</h3>
    <a href="customers.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Vehicle Entry</a>
</div>

<!-- Highlight Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-danger text-white shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Occupied</small><h3 class="fw-bold mb-0"><?= $occupiedCount ?></h3></div>
                <i class="bi bi-car-front-fill fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-success text-white shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Available</small><h3 class="fw-bold mb-0"><?= $availableCount ?></h3></div>
                <i class="bi bi-check-circle-fill fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-primary text-white shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Collected</small><h4 class="fw-bold mb-0">₹<?= number_format($totalCollected) ?></h4></div>
                <i class="bi bi-cash-stack fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-warning text-dark shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Pending Dues</small><h4 class="fw-bold mb-0">₹<?= number_format($totalDues) ?></h4></div>
                <i class="bi bi-exclamation-circle-fill fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-dark text-white shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Expenses</small><h4 class="fw-bold mb-0">₹<?= number_format($totalExpenses) ?></h4></div>
                <i class="bi bi-wallet2 fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card bg-info text-white shadow-sm p-3">
            <div class="d-flex justify-content-between">
                <div><small class="opacity-75">Customers</small><h3 class="fw-bold mb-0"><?= $totalCustomers ?></h3></div>
                <i class="bi bi-people-fill fs-2 opacity-50"></i>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Parking Slot Map -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 py-3 d-flex flex-wrap justify-content-between align-items-center">
        <h5 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>Interactive Parking Slots (Click any slot)</h5>
        <div>
            <span class="badge bg-success-subtle text-success border border-success me-2">Available</span>
            <span class="badge bg-danger-subtle text-danger border border-danger">Occupied</span>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($slots as $s): ?>
                <div class="col-4 col-sm-3 col-md-2">
                    <div class="slot-box <?= $s['is_available'] ? 'slot-available' : 'slot-occupied' ?>" onclick="viewSlot(<?= $s['id'] ?>)">
                        <div class="fs-5"><?= htmlspecialchars($s['slot_code']) ?></div>
                        <?php if (!$s['is_available'] && $s['vehicle_no']): ?>
                            <div class="small fw-normal text-truncate"><?= htmlspecialchars($s['vehicle_no']) ?></div>
                            <span class="badge rounded-pill <?= strtolower($s['rental_type'])=='monthly'?'badge-monthly':(strtolower($s['rental_type'])=='weekly'?'badge-weekly':'badge-daily') ?> mt-1"><?= htmlspecialchars($s['rental_type']) ?></span>
                        <?php else: ?>
                            <div class="small fw-normal">FREE</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Slot Details Modal -->
<div class="modal fade" id="slotModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="slotModalTitle">Slot Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="slotModalBody">Loading...</div>
        </div>
    </div>
</div>

<script>
function viewSlot(slotId) {
    const modal = new bootstrap.Modal(document.getElementById('slotModal'));
    document.getElementById('slotModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    modal.show();

    fetch('api/slot_details.php?id=' + slotId)
        .then(r => r.json())
        .then(data => {
            document.getElementById('slotModalTitle').innerText = 'Slot ' + data.slot.slot_code + (data.slot.is_available == 1 ? ' (Available)' : ' (Occupied)');
            if (data.slot.is_available == 1 || !data.customer) {
                document.getElementById('slotModalBody').innerHTML = `
                    <div class="text-center py-3">
                        <i class="bi bi-check-circle-fill text-success display-4"></i>
                        <p class="mt-2 mb-3">This parking slot is currently empty and ready to book.</p>
                        <a href="customers.php?slot_id=${data.slot.id}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Assign Customer to ${data.slot.slot_code}</a>
                    </div>`;
            } else {
                const c = data.customer;
                const due = Math.max(0, (parseFloat(c.rent_amount) - parseFloat(c.discount_amount)) - parseFloat(c.paid_amount));
                document.getElementById('slotModalBody').innerHTML = `
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between"><span>Vehicle No:</span><strong>${c.vehicle_no}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Details:</span><span>${c.vehicle_details || '-'}</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Rental Category:</span><span class="badge bg-primary">${c.rental_type}</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Contact:</span><a href="tel:${c.contact_no}">${c.contact_no}</a></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Place:</span><span>${c.place || '-'}</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>IN Date & Time:</span><span>${c.in_date} ${c.in_time}</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Paid / Total:</span><span>₹${c.paid_amount} / ₹${c.rent_amount - c.discount_amount}</span></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Pending Due:</span><strong class="${due > 0 ? 'text-danger' : 'text-success'}">₹${due.toFixed(2)}</strong></li>
                    </ul>
                    <div class="mt-3 text-end">
                        <a href="customers.php" class="btn btn-outline-primary btn-sm">Manage in Customers</a>
                    </div>`;
            }
        });
}
</script>

<?php require_once 'includes/footer.php'; ?>