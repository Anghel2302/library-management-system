<?php
require_once 'includes/auth.php';
$page_title = 'Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['delete_id'])) {
        // Books in this category become "no category" (ON DELETE SET NULL)
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_POST['delete_id']]);
        flash('success', 'Category deleted.');
    } else {
        $name = trim($_POST['name']);
        $desc = trim($_POST['description']);
        $id   = (int)($_POST['id'] ?? 0);
        if ($name === '') {
            flash('danger', 'Category name is required.');
        } else {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?');
            $dup->execute([$name, $id]);
            if ($dup->fetchColumn()) {
                flash('danger', 'That category already exists.');
            } elseif ($id) {
                $pdo->prepare('UPDATE categories SET name=?, description=? WHERE id=?')->execute([$name, $desc, $id]);
                flash('success', 'Category updated.');
            } else {
                $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)')->execute([$name, $desc]);
                flash('success', 'Category added.');
            }
        }
    }
    redirect('categories.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch();
}

$rows = $pdo->query(
    'SELECT c.*, COUNT(b.id) AS book_count FROM categories c
     LEFT JOIN books b ON b.category_id = c.id GROUP BY c.id, c.name, c.description ORDER BY c.name'
)->fetchAll();

include 'includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><?= $edit ? 'Edit Category' : 'New Category' ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input name="name" class="form-control" value="<?= e($edit['name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= e($edit['description'] ?? '') ?></textarea>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                    <?php if ($edit): ?><a href="categories.php" class="btn btn-light">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Description</th><th class="text-center">Books</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($r['name']) ?></td>
                        <td><?= e($r['description']) ?></td>
                        <td class="text-center"><a href="books.php?category=<?= $r['id'] ?>"><?= $r['book_count'] ?></a></td>
                        <td class="text-end text-nowrap">
                            <a href="?edit=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form method="post" class="d-inline confirm-delete">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
