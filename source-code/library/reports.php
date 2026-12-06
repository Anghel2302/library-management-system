<?php
/* Printable summary reports for a date range */
require_once 'includes/auth.php';
$page_title = 'Reports';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$q = function ($sql) use ($pdo, $from, $to) {
    $s = $pdo->prepare($sql);
    $s->execute([$from, $to]);
    return $s;
};

$total_borrowed = $q("SELECT COUNT(*) FROM transactions WHERE date_borrowed BETWEEN ? AND ?")->fetchColumn();
$total_returned = $q("SELECT COUNT(*) FROM transactions WHERE date_returned BETWEEN ? AND ?")->fetchColumn();
$fines_collected = $q("SELECT COALESCE(SUM(fine),0) FROM transactions WHERE fine_paid = 1 AND date_returned BETWEEN ? AND ?")->fetchColumn();

$top_books = $q(
    "SELECT b.title, b.author, COUNT(*) AS times
       FROM transactions t JOIN books b ON b.id = t.book_id
      WHERE t.date_borrowed BETWEEN ? AND ?
      GROUP BY b.id, b.title, b.author ORDER BY times DESC, b.title LIMIT 10"
)->fetchAll();

$top_members = $q(
    "SELECT m.fullname, m.course_section, COUNT(*) AS times
       FROM transactions t JOIN members m ON m.id = t.member_id
      WHERE t.date_borrowed BETWEEN ? AND ?
      GROUP BY m.id, m.fullname, m.course_section ORDER BY times DESC, m.fullname LIMIT 10"
)->fetchAll();

$by_category = $q(
    "SELECT COALESCE(c.name, 'No category') AS name, COUNT(*) AS times
       FROM transactions t JOIN books b ON b.id = t.book_id
       LEFT JOIN categories c ON c.id = b.category_id
      WHERE t.date_borrowed BETWEEN ? AND ?
      GROUP BY c.id, c.name ORDER BY times DESC"
)->fetchAll();

include 'includes/header.php';
?>
<form class="row g-2 align-items-end mb-3 d-print-none">
    <div class="col-auto"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-auto"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Generate</button></div>
    <div class="col-auto"><button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print</button></div>
</form>

<div class="text-center mb-3">
    <h4 class="mb-0"><?= e(settings()['library_name']) ?></h4>
    <div>Library Activity Report · <?= nice_date($from) ?> to <?= nice_date($to) ?></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">Books Borrowed</div><h3 class="m-0"><?= $total_borrowed ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">Books Returned</div><h3 class="m-0"><?= $total_returned ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="small text-muted">Fines Collected</div><h3 class="m-0"><?= peso($fines_collected) ?></h3></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Most Borrowed Books</div>
            <table class="table mb-0">
                <thead><tr><th>#</th><th>Title</th><th>Author</th><th class="text-end">Times</th></tr></thead>
                <tbody>
                <?php foreach ($top_books as $i => $r): ?>
                    <tr><td><?= $i + 1 ?></td><td><?= e($r['title']) ?></td><td><?= e($r['author']) ?></td><td class="text-end"><?= $r['times'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$top_books): ?><tr><td colspan="4" class="text-muted text-center">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Most Active Borrowers</div>
            <table class="table mb-0">
                <thead><tr><th>#</th><th>Name</th><th>Course / Dept.</th><th class="text-end">Times</th></tr></thead>
                <tbody>
                <?php foreach ($top_members as $i => $r): ?>
                    <tr><td><?= $i + 1 ?></td><td><?= e($r['fullname']) ?></td><td><?= e($r['course_section']) ?></td><td class="text-end"><?= $r['times'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$top_members): ?><tr><td colspan="4" class="text-muted text-center">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Borrowing by Category</div>
            <table class="table mb-0">
                <tbody>
                <?php foreach ($by_category as $r): ?>
                    <tr><td><?= e($r['name']) ?></td><td class="text-end"><?= $r['times'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$by_category): ?><tr><td class="text-muted text-center">No data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<p class="text-muted small mt-3">Generated by <?= e($_SESSION['fullname']) ?> on <?= date('M d, Y h:i A') ?></p>
<?php include 'includes/footer.php'; ?>
