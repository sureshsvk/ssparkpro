<?php
require_once 'config/db.php';
require_once 'includes/header.php';

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');

$slotsReport = $pdo->query("SELECT * FROM parking_slots ORDER BY row_id, slot_number")->fetchAll();
$rentalReport = $pdo->query("
    SELECT rc.name, COUNT(c.id) AS total_vehicles, COALESCE(SUM(c.paid_amount),0) AS collected
    FROM rental_categories rc
    LEFT JOIN customers c ON rc.id = c.rental_category_id
    GROUP BY rc.id
")->fetchAll();

$custReport = $pdo->query("
    SELECT c.*, ps.slot_code, rc.name AS rental_type
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    JOIN rental_categories rc ON c.rental_category_id = rc.id
    ORDER BY c.id DESC
")->fetchAll();

$expCatReport = $pdo->prepare("
    SELECT ec.category_name, COALESCE(SUM(e.amount),0) AS total
    FROM expense_categories ec
    LEFT JOIN expenses e ON ec.id = e.category_id AND e.expense_date BETWEEN ? AND ?
    GROUP BY ec.id
");
$expCatReport->execute([$fromDate, $toDate]);
$expByCat = $expCatReport->fetchAll();

$expDateReport = $pdo->prepare("SELECT e.*, ec.category_name FROM expenses e JOIN expense_categories ec ON e.category_id = ec.id WHERE e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date DESC");
$expDateReport->execute([$fromDate, $toDate]);
$expByDate = $expDateReport->fetchAll();
?>

<h3 class="fw-bold mb-4">Reports & Analytics</h3>

<ul class="nav nav-pills mb-4" id="reportTabs">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-slots">1. Parking Slots</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-rental">2. Rental Category</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-customers">3. Customer Report</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-expenses">4. Expenses Report</button></li>
</ul>

<div class="tab-content">
    <!-- 1. Parking Slots -->
    <div class="tab-pane fade show active" id="tab-slots">
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($slotsReport as $s): ?>
                    <div class="p-3 rounded-3 text-center fw-bold <?= $s['is_available'] ? 'bg-success text-white' : 'bg-danger text-white' ?>" style="min-width:90px;">
                        <?= htmlspecialchars($s['slot_code']) ?><br>
                        <small class="fw-normal"><?= $s['is_available'] ? 'Available' : 'Occupied' ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 2. Rental Category -->
    <div class="tab-pane fade" id="tab-rental">
        <div class="row g-3">
            <?php foreach ($rentalReport as $r): 
                $cls = strtolower($r['name'])=='monthly'?'bg-primary':(strtolower($r['name'])=='weekly'?'bg-info':'bg-warning text-dark');
            ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 <?= $cls ?> text-white">
                    <h5><?= htmlspecialchars($r['name']) ?></h5>
                    <h2 class="fw-bold"><?= $r['total_vehicles'] ?> Vehicles</h2>
                    <p class="mb-0">Collected: ₹<?= number_format($r['collected'], 2) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 3. Customer Report -->
    <div class="tab-pane fade" id="tab-customers">
        <div class="card border-0 shadow-sm rounded-4 p-3 table-responsive">
            <table class="table table-hover datatable">
                <thead><tr><th>Vehicle</th><th>Slot</th><th>Type</th><th>Net Rent</th><th>Collected</th><th>Pending Due</th></tr></thead>
                <tbody>
                    <?php foreach ($custReport as $c): 
                        $net = $c['rent_amount'] - $c['discount_amount'];
                        $due = max(0, $net - $c['paid_amount']);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($c['vehicle_no']) ?></td>
                        <td><?= htmlspecialchars($c['slot_code']) ?></td>
                        <td><?= htmlspecialchars($c['rental_type']) ?></td>
                        <td>₹<?= number_format($net, 2) ?></td>
                        <td class="text-success fw-bold">₹<?= number_format($c['paid_amount'], 2) ?></td>
                        <td class="text-danger fw-bold">₹<?= number_format($due, 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. Expenses Report -->
    <div class="tab-pane fade" id="tab-expenses">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-auto"><input type="date" name="from_date" value="<?= $fromDate ?>" class="form-control"></div>
            <div class="col-auto"><input type="date" name="to_date" value="<?= $toDate ?>" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
        </form>
        <div class="row g-3 mb-3">
            <?php foreach ($expByCat as $ec): ?>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm p-3 rounded-4">
                    <small class="text-muted"><?= htmlspecialchars($ec['category_name']) ?></small>
                    <h4 class="fw-bold text-danger mb-0">₹<?= number_format($ec['total'], 2) ?></h4>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="card border-0 shadow-sm rounded-4 p-3 table-responsive">
            <table class="table table-hover datatable">
                <thead><tr><th>Date</th><th>Category</th><th>Paid Type</th><th>Amount</th><th>Narration</th></tr></thead>
                <tbody>
                    <?php foreach ($expByDate as $e): ?>
                    <tr>
                        <td><?= $e['expense_date'] ?></td>
                        <td><?= htmlspecialchars($e['category_name']) ?></td>
                        <td><?= $e['paid_type'] ?></td>
                        <td class="fw-bold text-danger">₹<?= number_format($e['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($e['narration']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>