<?php
require_once 'config/db.php';

if (isset($_GET['status']) && isset($_GET['id'])) {
    $pdo->prepare("UPDATE enquiries SET status=? WHERE id=?")->execute([$_GET['status'], (int)$_GET['id']]);
    header("Location: enquiries.php"); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM enquiries WHERE id=?")->execute([(int)$_GET['delete']]);
    header("Location: enquiries.php"); exit;
}

$enquiries = $pdo->query("SELECT * FROM enquiries ORDER BY id DESC")->fetchAll();
require_once 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Customer Enquiries</h3>
    <a href="enquiry.php" target="_blank" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-box-arrow-up-right me-1"></i>Open Public Enquiry Form
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle datatable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Vehicle & Plan</th>
                    <th>Start Date</th>
                    <th>Status</th>
                    <th>Quick Contact</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enquiries as $e):
                    $wa = (strlen($e['contact_no']) === 10) ? '91' . $e['contact_no'] : ltrim($e['contact_no'], '+');
                   // Replace the old match() block with this switch statement:
                    switch ($e['status']) {
                        case 'New':
                            $badge = 'bg-danger';
                            break;
                        case 'Contacted':
                            $badge = 'bg-warning text-dark';
                            break;
                        case 'Converted':
                            $badge = 'bg-success';
                            break;
                        default:
                            $badge = 'bg-secondary';
                            break;
                    }
                ?>
                <tr>
                    <td><?= $e['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($e['customer_name']) ?></strong><br>
                        <small class="text-muted"><?= htmlspecialchars($e['contact_no']) ?></small>
                        <?php if ($e['message']): ?>
                            <div class="small text-secondary fst-italic">"<?= htmlspecialchars($e['message']) ?>"</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($e['vehicle_type']) ?>
                        <?php if ($e['vehicle_no']): ?><br><small class="fw-semibold"><?= htmlspecialchars($e['vehicle_no']) ?></small><?php endif; ?>
                        <br><span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($e['rental_type']) ?></span>
                    </td>
                    <td><?= $e['preferred_date'] ?></td>
                    <td><span class="badge <?= $badge ?>"><?= $e['status'] ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="tel:<?= htmlspecialchars($e['contact_no']) ?>" class="btn btn-sm btn-success" title="Call Customer">
                                <i class="bi bi-telephone-fill"></i>
                            </a>
                            <a href="https://wa.me/<?= $wa ?>" target="_blank" class="btn btn-sm btn-outline-success" title="WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </td>
                    <td>
                        <div class="dropdown d-inline-block">
                            <button class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="enquiries.php?id=<?= $e['id'] ?>&status=Contacted">Mark Contacted</a></li>
                                <li><a class="dropdown-item" href="enquiries.php?id=<?= $e['id'] ?>&status=Converted">Mark Converted</a></li>
                                <li><a class="dropdown-item" href="enquiries.php?id=<?= $e['id'] ?>&status=Closed">Mark Closed</a></li>
                            </ul>
                        </div>
                        <a href="enquiries.php?delete=<?= $e['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete enquiry?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>