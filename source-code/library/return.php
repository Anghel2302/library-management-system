<?php
/* Receive a returned book and compute the fine */
require_once 'includes/auth.php';
$page_title = 'Return Book';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $tx_id = (int)$_POST['tx_id'];
    $paid  = isset($_POST['fine_paid']) ? 1 : 0;

    $s = $pdo->prepare("SELECT t.*, b.title FROM transactions t JOIN books b ON b.id = t.book_id
                        WHERE t.id = ? AND t.status = 'Borrowed'");
    $s->execute([$tx_id]);
    $tx = $s->fetch();

    if (!$tx) {
        flash('danger', 'That transaction was not found or was already returned.');
    } else {
        $fine = compute_fine($tx['due_date']);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE transactions
                          SET status='Returned', date_returned=CURDATE(), fine=?, fine_paid=?, received_by=?
                        WHERE id=?")
            ->execute([$fine, $fine > 0 ? $paid : 1, $_SESSION['user_id'], $tx_id]);
        $pdo->prepare("UPDATE books SET available = available + 1 WHERE id = ?")->execute([$tx['book_id']]);
        $pdo->commit();

        $msg = "\"{$tx['title']}\" was returned.";
        if ($fine > 0) {
            $msg .= ' Fine: ' . peso($fine) . ($paid ? ' (paid).' : ' (not yet paid).');
        }
        flash('success', $msg);
    }
    redirect('return.php');
}

$rows = $pdo->query(
    "SELECT t.*, b.title, b.isbn, m.fullname, m.member_no
       FROM transactions t
       JOIN books b   ON b.id = t.book_id
       JOIN members m ON m.id = t.member_id
      WHERE t.status = 'Borrowed'
      ORDER BY t.due_date"
)->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white">
        <input type="text" id="tableSearch" class="form-control" style="max-width:320px" placeholder="Search member or book...">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 searchable">
            <thead><tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Fine Today</th><th style="width:260px"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $fine = compute_fine($r['due_date']); ?>
                <tr>
                    <td><span class="fw-semibold"><?= e($r['fullname']) ?></span><br><small class="text-muted"><?= e($r['member_no']) ?></small></td>
                    <td><?= e($r['title']) ?><br><small class="text-muted"><?= e($r['isbn']) ?></small></td>
                    <td><?= nice_date($r['date_borrowed']) ?></td>
                    <td class="<?= $r['due_date'] < date('Y-m-d') ? 'text-danger fw-semibold' : '' ?>"><?= nice_date($r['due_date']) ?></td>
                    <td class="<?= $fine > 0 ? 'text-danger fw-semibold' : '' ?>"><?= peso($fine) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tx_id" value="<?= $r['id'] ?>">
                            <?php if ($fine > 0): ?>
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="checkbox" name="fine_paid" id="p<?= $r['id'] ?>" checked>
                                    <label class="form-check-label small" for="p<?= $r['id'] ?>">Fine paid</label>
                                </div>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-success"><i class="bi bi-box-arrow-in-left"></i> Return</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No borrowed books right now.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
