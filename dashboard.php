<?php
/** US-08: a user's own reports, claims and notifications. */
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$uid  = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'read_all') {
    verify_csrf();
    Notification::markAllRead($uid);
    redirect('dashboard.php');
}

$myItems       = Item::byUser($uid);
$myClaims      = Claim::byUser($uid);
$notifications = Notification::forUser($uid);
$unread        = Notification::unreadCount($uid);

$pageTitle = 'My dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="section-head">
    <h1>Hello, <?= e($user['name']) ?></h1>
    <div class="actions">
        <a class="btn btn-small" href="<?= e(url('report.php?type=lost')) ?>">Report lost item</a>
        <a class="btn btn-small btn-outline" href="<?= e(url('report.php?type=found')) ?>">Register found item</a>
    </div>
</div>

<div class="dash">
    <section class="card">
        <div class="section-head">
            <h2>Notifications <?php if ($unread): ?><span class="count"><?= $unread ?> new</span><?php endif; ?></h2>
            <?php if ($unread): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all">
                    <button class="link-button" type="submit">Mark all as read</button></form>
            <?php endif; ?>
        </div>
        <?php if ($notifications): ?>
            <ul class="notifications">
                <?php foreach ($notifications as $n): ?>
                    <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                        <?php if ($n['link']): ?><a href="<?= e(url($n['link'])) ?>"><?= e($n['message']) ?></a><?php else: ?><?= e($n['message']) ?><?php endif; ?>
                        <span class="muted"><?= e(date('M j, H:i', strtotime($n['created_at']))) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">No notifications yet.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>My claims</h2>
        <?php if ($myClaims): ?>
            <table class="table">
                <thead><tr><th>Item</th><th>Submitted</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($myClaims as $c): ?>
                    <tr>
                        <td><a href="<?= e(url('item.php?id=' . $c['item_id'])) ?>"><?= e($c['item_title']) ?></a>
                            <?php if ($c['admin_note']): ?><br><span class="muted"><?= e($c['admin_note']) ?></span><?php endif; ?></td>
                        <td><?= e(format_date($c['submitted_at'])) ?></td>
                        <td><?= status_badge($c['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">You have not claimed any items.</p>
        <?php endif; ?>
    </section>
</div>

<section>
    <h2>My reports</h2>
    <?php if ($myItems): ?>
        <div class="grid"><?php foreach ($myItems as $item) echo item_card($item); ?></div>
    <?php else: ?>
        <p class="empty card">You have not reported anything yet.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
