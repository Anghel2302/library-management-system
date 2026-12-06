<?php
require_once 'includes/auth.php';
$page_title = 'Members';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    check_csrf();
    $id = (int)$_POST['delete_id'];
    $used = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE member_id = ?');
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) {
        flash('danger', 'This member has borrowing records. Set the member to Inactive instead of deleting.');
    } else {
        $pdo->prepare('DELETE FROM members WHERE id = ?')->execute([$id]);
        flash('success', 'Member deleted.');
    }
    redirect('members.php');
}

$members = $pdo->query(
    "SELECT m.*,
            (SELECT COUNT(*) FROM transactions t WHERE t.member_id = m.id AND t.status = 'Borrowed') AS borrowed,
            (SELECT COALESCE(SUM(fine),0) FROM transactions t WHERE t.member_id = m.id AND t.fine_paid = 0) AS unpaid
       FROM members m ORDER BY m.fullname"
)->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between gap-2">
        <input type="text" id="tableSearch" class="form-control" style="max-width:320px" placeholder="Search name, ID, course...">
        <a href="member_form.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add Member</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 searchable">
            <thead><tr><th>ID No.</th><th>Name</th><th>Type</th><th>Course / Dept.</th><th>Contact</th><th class="text-center">Borrowed</th><th>Unpaid Fine</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
                    <td><?= e($m['member_no']) ?></td>
                    <td class="fw-semibold"><?= e($m['fullname']) ?></td>
                    <td><?= e($m['member_type']) ?></td>
                    <td><?= e($m['course_section']) ?></td>
                    <td><small><?= e($m['contact_no']) ?><br><?= e($m['email']) ?></small></td>
                    <td class="text-center"><?= $m['borrowed'] ?></td>
                    <td class="<?= $m['unpaid'] > 0 ? 'text-danger fw-semibold' : '' ?>"><?= peso($m['unpaid']) ?></td>
                    <td><span class="badge <?= $m['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($m['status']) ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="member_form.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="post" class="d-inline confirm-delete">
                            <?= csrf_field() ?>
                            <input type="hidden" name="delete_id" value="<?= $m['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
