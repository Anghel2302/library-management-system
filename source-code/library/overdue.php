<?php
require_once 'includes/auth.php';
$page_title = 'Overdue Books';

$rows = $pdo->query(
    "SELECT t.*, b.title, m.fullname, m.member_no, m.contact_no, m.course_section,
            DATEDIFF(CURDATE(), t.due_date) AS days_late
       FROM transactions t
       JOIN books b   ON b.id = t.book_id
       JOIN members m ON m.id = t.member_id
      WHERE t.status = 'Borrowed' AND t.due_date < CURDATE()
      ORDER BY t.due_date"
)->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><?= count($rows) ?> overdue book(s) as of <?= nice_date(date('Y-m-d')) ?></span>
        <button onclick="window.print()" class="btn btn-outline-secondary d-print-none"><i class="bi bi-printer"></i> Print</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Member</th><th>Course / Dept.</th><th>Contact</th><th>Book</th><th>Due Date</th><th class="text-center">Days Late</th><th>Fine to Date</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['fullname']) ?><br><small class="text-muted"><?= e($r['member_no']) ?></small></td>
                    <td><?= e($r['course_section']) ?></td>
                    <td><?= e($r['contact_no']) ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= nice_date($r['due_date']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $r['days_late'] ?></span></td>
                    <td class="text-danger fw-semibold"><?= peso(compute_fine($r['due_date'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No overdue books. 🎉</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
