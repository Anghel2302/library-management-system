<?php
/* Admin only: manage who can log in */
require_once 'includes/auth.php';
admin_only();
$page_title = 'User Accounts';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id       = (int)($_POST['id'] ?? 0);
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $role     = $_POST['role'] === 'Admin' ? 'Admin' : 'Librarian';
    $status   = $_POST['status'] === 'Inactive' ? 'Inactive' : 'Active';
    $password = $_POST['password'];

    $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
    $dup->execute([$username, $id]);

    if ($fullname === '' || $username === '') {
        flash('danger', 'Full name and username are required.');
    } elseif ($dup->fetchColumn()) {
        flash('danger', 'That username is already taken.');
    } elseif (!$id && strlen($password) < 6) {
        flash('danger', 'Password must be at least 6 characters.');
    } elseif ($id == $_SESSION['user_id'] && ($status === 'Inactive' || $role !== 'Admin')) {
        flash('danger', 'You cannot deactivate or demote your own account.');
    } else {
        if ($id) {
            $pdo->prepare('UPDATE users SET fullname=?, username=?, role=?, status=? WHERE id=?')
                ->execute([$fullname, $username, $role, $status, $id]);
            if ($password !== '') {
                if (strlen($password) < 6) {
                    flash('danger', 'Saved, but the new password was too short (min. 6) so it was not changed.');
                    redirect('users.php');
                }
                $pdo->prepare('UPDATE users SET password=? WHERE id=?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'User updated.');
        } else {
            $pdo->prepare('INSERT INTO users (fullname, username, password, role, status) VALUES (?,?,?,?,?)')
                ->execute([$fullname, $username, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
            flash('success', 'User added.');
        }
    }
    redirect('users.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch();
}
$users = $pdo->query('SELECT * FROM users ORDER BY role, fullname')->fetchAll();

include 'includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><?= $edit ? 'Edit User' : 'New User' ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
                    <div class="mb-2"><label class="form-label">Full Name</label><input name="fullname" class="form-control" value="<?= e($edit['fullname'] ?? '') ?>" required></div>
                    <div class="mb-2"><label class="form-label">Username</label><input name="username" class="form-control" value="<?= e($edit['username'] ?? '') ?>" required></div>
                    <div class="mb-2">
                        <label class="form-label">Password <?= $edit ? '<small class="text-muted">(leave blank to keep)</small>' : '' ?></label>
                        <input type="password" name="password" class="form-control" <?= $edit ? '' : 'required minlength="6"' ?>>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <?php foreach (['Librarian', 'Admin'] as $r): ?>
                                    <option <?= ($edit['role'] ?? 'Librarian') === $r ? 'selected' : '' ?>><?= $r ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Active', 'Inactive'] as $st): ?>
                                    <option <?= ($edit['status'] ?? 'Active') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                    <?php if ($edit): ?><a href="users.php" class="btn btn-light">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($u['fullname']) ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['role']) ?></td>
                        <td><span class="badge <?= $u['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($u['status']) ?></span></td>
                        <td class="text-end"><a href="?edit=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
