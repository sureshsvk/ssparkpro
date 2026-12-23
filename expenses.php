<?php
require_once 'config/db.php';
if (isset($_POST['save_exp'])) {
    if (!empty($_POST['id'])) {
        $pdo->prepare("UPDATE expenses SET expense_date=?, category_id=?, amount=?, paid_type=?, narration=? WHERE id=?")
            ->execute([$_POST['expense_date'], $_POST['category_id'], $_POST['amount'], $_POST['paid_type'], $_POST['narration'], $_POST['id']]);
    } else {
        $pdo->prepare("INSERT INTO expenses (expense_date, category_id, amount, paid_type, narration) VALUES (?,?,?,?,?)")
            ->execute([$_POST['expense_date'], $_POST['category_id'], $_POST['amount'], $_POST['paid_type'], $_POST['narration']]);
    }
    header("Location: expenses.php"); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$_GET['delete']]);
    header("Location: expenses.php"); exit;
}
$expenses = $pdo->query("SELECT e.*, ec.category_name FROM expenses e JOIN expense_categories ec ON e.category_id = ec.id ORDER BY e.expense_date DESC")->fetchAll();
$ecats = $pdo->query("SELECT * FROM expense_categories")->fetchAll();
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Expenses Entry</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expModal" onclick="document.getElementById('e_id').value='';"><i class="bi bi-plus-lg"></i> Add Expense</button>
</div>
<div class="card border-0 shadow-sm rounded-4"><div class="card-body table-responsive">
<table class="table table-hover datatable">
    <thead><tr><th>ID</th><th>Date</th><th>Category</th><th>Amount (₹)</th><th>Paid Type</th><th>Narration</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($expenses as $e): ?>
        <tr>
            <td><?= $e['id'] ?></td>
            <td><?= $e['expense_date'] ?></td>
            <td class="fw-bold"><?= htmlspecialchars($e['category_name']) ?></td>
            <td class="text-danger fw-bold">₹<?= number_format($e['amount'], 2) ?></td>
            <td><span class="badge bg-info text-dark"><?= $e['paid_type'] ?></span></td>
            <td><?= htmlspecialchars($e['narration']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" onclick='editExp(<?= json_encode($e) ?>)'><i class="bi bi-pencil"></i></button>
                <a href="expenses.php?delete=<?= $e['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div></div>

<div class="modal fade" id="expModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content">
    <div class="modal-header"><h5 class="modal-title fw-bold">Expense Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="e_id">
        <div class="mb-3"><label>Date</label><input type="date" name="expense_date" id="e_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="mb-3"><label>Category</label>
            <select name="category_id" id="e_cat" class="form-select" required>
                <?php foreach ($ecats as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3"><label>Amount (₹)</label><input type="number" step="0.01" name="amount" id="e_amt" class="form-control" required></div>
        <div class="mb-3"><label>Paid Type</label>
            <select name="paid_type" id="e_type" class="form-select" required>
                <option>UPI</option><option>Cash</option><option>Card</option><option>NEFT</option><option>Others</option>
            </select>
        </div>
        <div class="mb-3"><label>Narration</label><textarea name="narration" id="e_narr" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="modal-footer"><button type="submit" name="save_exp" class="btn btn-primary">Save Expense</button></div>
</form></div></div>
<script>
function editExp(e){
    document.getElementById('e_id').value=e.id;
    document.getElementById('e_date').value=e.expense_date;
    document.getElementById('e_cat').value=e.category_id;
    document.getElementById('e_amt').value=e.amount;
    document.getElementById('e_type').value=e.paid_type;
    document.getElementById('e_narr').value=e.narration||'';
    new bootstrap.Modal(document.getElementById('expModal')).show();
}
</script>
<?php require_once 'includes/footer.php'; ?>