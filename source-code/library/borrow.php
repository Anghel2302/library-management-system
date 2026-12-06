<?php
/* Lend a book to a member */
require_once 'includes/auth.php';
$page_title = 'Borrow Book';
$set = settings();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $member_id = (int)$_POST['member_id'];
    $book_id   = (int)$_POST['book_id'];
    $due_date  = $_POST['due_date'];

    $member = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $member->execute([$member_id]);
    $member = $member->fetch();

    $book = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $book->execute([$book_id]);
    $book = $book->fetch();

    if (!$member || $member['status'] !== 'Active') $errors[] = 'Please choose an active member.';
    if (!$book) $errors[] = 'Please choose a book.';
    elseif ($book['available'] < 1) $errors[] = 'No copies of this book are available right now.';
    if (!$due_date || $due_date < date('Y-m-d')) $errors[] = 'Due date cannot be in the past.';

    if (!$errors) {
        // Rule: a member can only hold "max_books" at a time
        $c = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status = 'Borrowed'");
        $c->execute([$member_id]);
        if ($c->fetchColumn() >= $set['max_books']) {
            $errors[] = "This member already has {$set['max_books']} borrowed books (the limit).";
        }
        // Rule: no new loans while the member has overdue books
        $o = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status = 'Borrowed' AND due_date < CURDATE()");
        $o->execute([$member_id]);
        if ($o->fetchColumn() > 0) {
            $errors[] = 'This member has an overdue book. It must be returned first.';
        }
    }

    if (!$errors) {
        // Save the loan and reduce available copies together (all or nothing)
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO transactions (book_id, member_id, issued_by, date_borrowed, due_date, status)
                       VALUES (?, ?, ?, CURDATE(), ?, 'Borrowed')")
            ->execute([$book_id, $member_id, $_SESSION['user_id'], $due_date]);
        $pdo->prepare("UPDATE books SET available = available - 1 WHERE id = ? AND available > 0")
            ->execute([$book_id]);
        $pdo->commit();

        flash('success', "\"{$book['title']}\" was lent to {$member['fullname']}. Due on " . nice_date($due_date) . '.');
        redirect('borrow.php');
    }
}

$members = $pdo->query("SELECT id, member_no, fullname, course_section FROM members WHERE status='Active' ORDER BY fullname")->fetchAll();
$books   = $pdo->query("SELECT id, title, author, available FROM books WHERE available > 0 ORDER BY title")->fetchAll();
$default_due = date('Y-m-d', strtotime('+' . (int)$set['loan_days'] . ' days'));

include 'includes/header.php';
?>
<div class="card" style="max-width:700px">
    <div class="card-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Member</label>
                <select name="member_id" class="form-select" required>
                    <option value="">— Choose member —</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($_POST['member_id'] ?? '') == $m['id'] ? 'selected' : '' ?>>
                            <?= e($m['member_no'] . ' — ' . $m['fullname'] . ' (' . $m['course_section'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Book</label>
                <select name="book_id" class="form-select" required>
                    <option value="">— Choose book —</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= ($_POST['book_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['title'] . ' — ' . $b['author'] . ' (' . $b['available'] . ' available)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['due_date'] ?? $default_due) ?>" required>
                <div class="form-text">
                    Default loan period: <?= (int)$set['loan_days'] ?> days ·
                    Fine: <?= peso($set['fine_per_day']) ?> per day late ·
                    Limit: <?= (int)$set['max_books'] ?> books per member
                </div>
            </div>
            <button class="btn btn-primary"><i class="bi bi-box-arrow-right"></i> Lend Book</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
