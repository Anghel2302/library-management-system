<?php
require_once 'includes/auth.php';
admin_only();
$page_title = 'Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['library_name']);
    $days = max(1, (int)$_POST['loan_days']);
    $fine = max(0, (float)$_POST['fine_per_day']);
    $max  = max(1, (int)$_POST['max_books']);
    if ($name === '') {
        flash('danger', 'Library name is required.');
    } else {
        $pdo->prepare('UPDATE settings SET library_name=?, loan_days=?, fine_per_day=?, max_books=? WHERE id=1')
            ->execute([$name, $days, $fine, $max]);
        flash('success', 'Settings saved.');
    }
    redirect('settings.php');
}

$s = settings();
include 'includes/header.php';
?>
<div class="card" style="max-width:600px">
    <div class="card-body">
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Library / School Name</label>
                <input name="library_name" class="form-control" value="<?= e($s['library_name']) ?>" required>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Loan Period (days)</label>
                    <input type="number" min="1" name="loan_days" class="form-control" value="<?= e($s['loan_days']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fine per Day (₱)</label>
                    <input type="number" min="0" step="0.01" name="fine_per_day" class="form-control" value="<?= e($s['fine_per_day']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Max Books per Member</label>
                    <input type="number" min="1" name="max_books" class="form-control" value="<?= e($s['max_books']) ?>">
                </div>
            </div>
            <button class="btn btn-primary"><i class="bi bi-save"></i> Save Settings</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
