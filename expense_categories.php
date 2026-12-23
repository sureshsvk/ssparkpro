<?php
require_once 'config/db.php';
if (isset($_POST['save_ecat'])) {
    if (!empty($_POST['id'])) {
        $pdo->prepare("UPDATE expense_categories SET category_name=? WHERE id=?")->execute([$_POST['category_name'], $_POST['id']]);
    } else {
        $pdo->prepare("INSERT INTO expense_categories (category_name) VALUES (?)")->execute([$_POST['category_name']]);
    }
    header("Location: expense_categories.php"); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM expense_categories WHERE id=?")->execute([$_GET['delete']]);
    header("Location: expense_categories.php"); exit;
}
$ecats = $pdo->query("SELECT * FROM expense_categories ORDER BY id DESC")->fetchAll();
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Expense Categories</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ecatModal" onclick="document.getElementById('ecat_id').value='';document.getElementById('ecat_name').value='';"><i class="bi bi-plus-lg"></i> Add Category</button>
</div>
<div class="card border-0 shadow-sm rounded-4"><div class="card-body table-responsive">
<table class="table table-hover datatable">
    <thead><tr><th>ID</th><th>Category Name</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($ecats as $c): ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td class="fw-bold"><?= htmlspecialchars($c['category_name']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" onclick='editECat(<?= json_encode($c) ?>)'><i class="bi bi-pencil"></i></button>
                <a href="expense_categories.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div></div>
<div class="modal fade" id="ecatModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content">
    <div class="modal-header"><h5 class="modal-title fw-bold">Expense Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="ecat_id">
        <div class="mb-3"><label>Category Name</label><input type="text" name="category_name" id="ecat_name" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="submit" name="save_ecat" class="btn btn-primary">Save</button></div>
</form></div></div>
<script>
function editECat(c){
    document.getElementById('ecat_id').value=c.id;
    document.getElementById('ecat_name').value=c.category_name;
    new bootstrap.Modal(document.getElementById('ecatModal')).show();
}
</script>
<?php require_once 'includes/footer.php'; ?>