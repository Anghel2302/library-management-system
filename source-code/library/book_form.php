<?php
/* Add a new book or edit an existing one (book_form.php?id=5) */
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$book = [
    'isbn' => '', 'title' => '', 'author' => '', 'publisher' => '', 'year_published' => '',
    'category_id' => '', 'shelf_location' => '', 'total_copies' => 1, 'available' => 1,
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch();
    if (!$book) {
        flash('danger', 'Book not found.');
        redirect('books.php');
    }
}
$page_title = $id ? 'Edit Book' : 'Add Book';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $data = [
        'isbn'           => trim($_POST['isbn']),
        'title'          => trim($_POST['title']),
        'author'         => trim($_POST['author']),
        'publisher'      => trim($_POST['publisher']),
        'year_published' => $_POST['year_published'] !== '' ? (int)$_POST['year_published'] : null,
        'category_id'    => $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null,
        'shelf_location' => trim($_POST['shelf_location']),
        'total_copies'   => max(1, (int)$_POST['total_copies']),
    ];

    if ($data['title'] === '')  $errors[] = 'Title is required.';
    if ($data['author'] === '') $errors[] = 'Author is required.';

    if ($id) {
        // Copies already borrowed cannot disappear: available = new total - currently borrowed
        $out = $book['total_copies'] - $book['available'];
        if ($data['total_copies'] < $out) {
            $errors[] = "There are $out copies borrowed right now. Total copies cannot be less than that.";
        }
        $data['available'] = $data['total_copies'] - $out;
    } else {
        $data['available'] = $data['total_copies'];
    }

    if (!$errors) {
        if ($id) {
            $sql = 'UPDATE books SET isbn=:isbn, title=:title, author=:author, publisher=:publisher,
                    year_published=:year_published, category_id=:category_id, shelf_location=:shelf_location,
                    total_copies=:total_copies, available=:available WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO books (isbn, title, author, publisher, year_published, category_id, shelf_location, total_copies, available)
                    VALUES (:isbn, :title, :author, :publisher, :year_published, :category_id, :shelf_location, :total_copies, :available)';
        }
        $pdo->prepare($sql)->execute($data);
        flash('success', $id ? 'Book updated.' : 'Book added.');
        redirect('books.php');
    }
    $book = array_merge($book, $data);
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
include 'includes/header.php';
?>
<div class="card" style="max-width:800px">
    <div class="card-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-8">
                <label class="form-label">Title *</label>
                <input name="title" class="form-control" value="<?= e($book['title']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">ISBN</label>
                <input name="isbn" class="form-control" value="<?= e($book['isbn']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Author *</label>
                <input name="author" class="form-control" value="<?= e($book['author']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Publisher</label>
                <input name="publisher" class="form-control" value="<?= e($book['publisher']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Year Published</label>
                <input type="number" name="year_published" min="1000" max="<?= date('Y') ?>" class="form-control" value="<?= e($book['year_published']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">— None —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $book['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Shelf</label>
                <input name="shelf_location" class="form-control" value="<?= e($book['shelf_location']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Total Copies</label>
                <input type="number" name="total_copies" min="1" class="form-control" value="<?= e($book['total_copies']) ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <a href="books.php" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
