<?php
require_once 'config/db.php';
if (isset($_POST['save_cat'])) {
    if (!empty($_POST['id'])) {
        $pdo->prepare("UPDATE rental_categories SET name=?, amount=? WHERE id=?")->execute([$_POST['name'], $_POST['amount'], $_POST['id']]);
    } else {
        $pdo->prepare("INSERT INTO rental_categories (name, amount) VALUES (?, ?)")->execute([$_POST['name'], $_POST['amount']]);
    }
    header("Location: categories.php"); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM rental_categories WHERE id=?")->execute([$_GET['delete']]);
    header("Location: categories.php"); exit;
}
$cats = $pdo->query("SELECT * FROM rental_categories ORDER BY id DESC")->fetchAll();
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Rental Categories</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal" onclick="document.getElementById('cat_id').value='';document.getElementById('cat_name').value='';document.getElementById('cat_amt').value='';"><i class="bi bi-plus-lg"></i> Add Category</button>
</div>
<div class="card border-0 shadow-sm rounded-4"><div class="card-body table-responsive">
<table class="table table-hover datatable">
    <thead><tr><th>ID</th><th>Name</th><th>Amount (₹)</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($cats as $c): ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td class="fw-bold"><?= htmlspecialchars($c['name']) ?></td>
            <td>₹<?= number_format($c['amount'], 2) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" onclick='editCat(<?= json_encode($c) ?>)'><i class="bi bi-pencil"></i></button>
                <a href="categories.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div></div>
<div class="modal fade" id="catModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content">
    <div class="modal-header"><h5 class="modal-title fw-bold">Rental Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="cat_id">
        <div class="mb-3"><label>Name (Monthly/Weekly/Daily)</label><input type="text" name="name" id="cat_name" class="form-control" required></div>
        <div class="mb-3"><label>Amount (₹)</label><input type="number" step="0.01" name="amount" id="cat_amt" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="submit" name="save_cat" class="btn btn-primary">Save</button></div>
</form></div></div>
<script>
function editCat(c){
    document.getElementById('cat_id').value=c.id;
    document.getElementById('cat_name').value=c.name;
    document.getElementById('cat_amt').value=c.amount;
    new bootstrap.Modal(document.getElementById('catModal')).show();
}
</script>
<?php require_once 'includes/footer.php'; ?>