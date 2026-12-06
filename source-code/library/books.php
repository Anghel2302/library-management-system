<?php
require_once 'includes/auth.php';
$page_title = 'Books';

/* Delete a book (only if it has no transaction history) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    check_csrf();
    $id = (int)$_POST['delete_id'];
    $used = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE book_id = ?');
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) {
        flash('danger', 'This book has borrowing records, so it cannot be deleted.');
    } else {
        $pdo->prepare('DELETE FROM books WHERE id = ?')->execute([$id]);
        flash('success', 'Book deleted.');
    }
    redirect('books.php');
}

/* Optional filter by category */
$cat = (int)($_GET['category'] ?? 0);
$sql = 'SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id';
$params = [];
if ($cat) {
    $sql .= ' WHERE b.category_id = ?';
    $params[] = $cat;
}
$sql .= ' ORDER BY b.title';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div class="d-flex gap-2">
            <input type="text" id="tableSearch" class="form-control" placeholder="Search title, author, ISBN...">
            <form method="get">
                <select name="category" class="form-select" onchange="this.form.submit()">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <a href="book_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Book</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 searchable">
            <thead>
            <tr><th>ISBN</th><th>Title</th><th>Author</th><th>Category</th><th>Shelf</th><th class="text-center">Available</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td><small><?= e($b['isbn']) ?></small></td>
                    <td class="fw-semibold"><?= e($b['title']) ?><br><small class="text-muted"><?= e($b['publisher']) ?> <?= e($b['year_published']) ?></small></td>
                    <td><?= e($b['author']) ?></td>
                    <td><?= e($b['category'] ?? '—') ?></td>
                    <td><?= e($b['shelf_location']) ?></td>
                    <td class="text-center">
                        <span class="badge <?= $b['available'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $b['available'] ?> / <?= $b['total_copies'] ?>
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="book_form.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline confirm-delete">
                            <?= csrf_field() ?>
                            <input type="hidden" name="delete_id" value="<?= $b['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$books): ?><tr><td colspan="7" class="text-center text-muted">No books found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
