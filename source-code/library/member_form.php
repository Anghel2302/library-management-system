<?php
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$m = ['member_no' => '', 'fullname' => '', 'member_type' => 'Student', 'course_section' => '',
      'contact_no' => '', 'email' => '', 'status' => 'Active'];

if ($id) {
    $s = $pdo->prepare('SELECT * FROM members WHERE id = ?');
    $s->execute([$id]);
    $m = $s->fetch();
    if (!$m) {
        flash('danger', 'Member not found.');
        redirect('members.php');
    }
}
$page_title = $id ? 'Edit Member' : 'Add Member';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $data = [
        'member_no'      => trim($_POST['member_no']),
        'fullname'       => trim($_POST['fullname']),
        'member_type'    => in_array($_POST['member_type'], ['Student', 'Faculty', 'Staff']) ? $_POST['member_type'] : 'Student',
        'course_section' => trim($_POST['course_section']),
        'contact_no'     => trim($_POST['contact_no']),
        'email'          => trim($_POST['email']),
        'status'         => $_POST['status'] === 'Inactive' ? 'Inactive' : 'Active',
    ];
    if ($data['member_no'] === '') $errors[] = 'ID number is required.';
    if ($data['fullname'] === '')  $errors[] = 'Full name is required.';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';

    $dup = $pdo->prepare('SELECT COUNT(*) FROM members WHERE member_no = ? AND id <> ?');
    $dup->execute([$data['member_no'], $id]);
    if ($dup->fetchColumn()) $errors[] = 'That ID number is already registered.';

    if (!$errors) {
        if ($id) {
            $data['id'] = $id;
            $pdo->prepare('UPDATE members SET member_no=:member_no, fullname=:fullname, member_type=:member_type,
                           course_section=:course_section, contact_no=:contact_no, email=:email, status=:status WHERE id=:id')
                ->execute($data);
        } else {
            $pdo->prepare('INSERT INTO members (member_no, fullname, member_type, course_section, contact_no, email, status)
                           VALUES (:member_no, :fullname, :member_type, :course_section, :contact_no, :email, :status)')
                ->execute($data);
        }
        flash('success', $id ? 'Member updated.' : 'Member added.');
        redirect('members.php');
    }
    $m = array_merge($m, $data);
}

include 'includes/header.php';
?>
<div class="card" style="max-width:800px">
    <div class="card-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <label class="form-label">ID Number *</label>
                <input name="member_no" class="form-control" value="<?= e($m['member_no']) ?>" placeholder="2024-00001" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Full Name *</label>
                <input name="fullname" class="form-control" value="<?= e($m['fullname']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Type</label>
                <select name="member_type" class="form-select">
                    <?php foreach (['Student', 'Faculty', 'Staff'] as $t): ?>
                        <option <?= $m['member_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label">Course & Section / Department</label>
                <input name="course_section" class="form-control" value="<?= e($m['course_section']) ?>" placeholder="BSIT 3-A">
            </div>
            <div class="col-md-4">
                <label class="form-label">Contact No.</label>
                <input name="contact_no" class="form-control" value="<?= e($m['contact_no']) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($m['email']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option <?= $m['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option <?= $m['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <a href="members.php" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
