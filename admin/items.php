<?php
/** FR-11: the admin manages every report. */
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $itemId = (int) ($_POST['item_id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'delete':
            Item::delete($itemId);
            flash('success', 'Item deleted.');
            break;
        case 'returned':
            Item::setStatus($itemId, 'returned');
            flash('success', 'Item marked as returned.');
            break;
        case 'archive':
            Item::setStatus($itemId, 'archived');
            flash('success', 'Item archived.');
            break;
        case 'reopen':
            Item::setStatus($itemId, 'open');
            flash('success', 'Item reopened.');
            break;
    }
    redirect('admin/items.php?status=' . urlencode($_GET['status'] ?? ''));
}

$status = in_array($_GET['status'] ?? '', Item::STATUSES, true) ? $_GET['status'] : '';
$items  = Item::all($status ?: null);

$pageTitle = 'Manage items';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_menu.php';
?>
<h1>All items</h1>
<div class="tabs">
    <a href="<?= e(url('admin/items.php')) ?>" class="<?= $status === '' ? 'active' : '' ?>">All</a>
    <?php foreach (Item::STATUSES as $s): ?>
        <a href="<?= e(url('admin/items.php?status=' . $s)) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
<table class="table">
    <thead><tr><th>#</th><th>Item</th><th>Type</th><th>Category / location</th><th>Date</th><th>Reported by</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
        <tr>
            <td><?= $i['item_id'] ?></td>
            <td><a href="<?= e(url('item.php?id=' . $i['item_id'])) ?>"><?= e($i['title']) ?></a></td>
            <td><?= type_badge($i['type']) ?></td>
            <td><?= e($i['category']) ?><br><span class="muted"><?= e($i['location']) ?></span></td>
            <td><?= e(format_date($i['event_date'])) ?></td>
            <td><?= e($i['reporter_name']) ?><br><span class="muted"><?= e($i['reporter_email']) ?></span></td>
            <td><?= status_badge($i['status']) ?></td>
            <td>
                <form method="post" class="row-actions">
                    <?= csrf_field() ?>
                    <input type="hidden" name="item_id" value="<?= $i['item_id'] ?>">
                    <?php if ($i['status'] !== 'returned'): ?><button class="link-button" name="action" value="returned">Returned</button><?php endif; ?>
                    <?php if ($i['status'] !== 'archived'): ?><button class="link-button" name="action" value="archive">Archive</button>
                    <?php else: ?><button class="link-button" name="action" value="reopen">Reopen</button><?php endif; ?>
                    <button class="link-button danger" name="action" value="delete" onclick="return confirm('Delete this item permanently?');">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="8" class="muted center">No items.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
