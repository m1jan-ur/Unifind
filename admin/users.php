<?php
/** FR-11: the admin can block abusive users. */
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $block = ($_POST['action'] ?? '') === 'block';
    User::setBlocked((int) ($_POST['user_id'] ?? 0), $block);
    flash('success', $block ? 'User blocked.' : 'User unblocked.');
    redirect('admin/users.php');
}

$users = User::all();
$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_menu.php';
?>
<h1>Users</h1>
<div class="card">
<table class="table">
    <thead><tr><th>Name</th><th>E-mail</th><th>Phone</th><th>Role</th><th>Reports</th><th>Joined</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr class="<?= $u['is_blocked'] ? 'blocked' : '' ?>">
            <td><?= e($u['name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['phone'] ?? '') ?></td>
            <td><?= $u['role'] === 'admin' ? '<span class="badge badge-approved">Admin</span>' : 'Student / staff' ?></td>
            <td><?= (int) $u['item_count'] ?></td>
            <td><?= e(format_date($u['created_at'])) ?></td>
            <td>
                <?php if ($u['role'] !== 'admin'): ?>
                    <form method="post"><?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                        <?php if ($u['is_blocked']): ?>
                            <button class="link-button" name="action" value="unblock">Unblock</button>
                        <?php else: ?>
                            <button class="link-button danger" name="action" value="block">Block</button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
