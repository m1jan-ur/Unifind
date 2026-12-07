<?php
/**
 * Item details page.
 * - anyone can view an item
 * - logged-in users can claim a found item (US-05, FR-07)
 * - the reporter sees possible matches and can edit, delete or close the report
 * - the admin sees contact details and all claims
 */
require __DIR__ . '/includes/bootstrap.php';

$itemId = (int) ($_GET['id'] ?? 0);
$item   = Item::find($itemId);
if (!$item || ($item['status'] === 'archived' && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="card narrow"><h1>Item not found</h1><p>It may have been removed or archived.</p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$me      = current_user();
$isOwner = $me && (int) $me['user_id'] === (int) $item['reported_by'];
$claimErrors = [];

// ---------------- Controller part: handle the buttons on this page ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $me = require_login();
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'claim') {
        $claimErrors = Claim::submit($itemId, (int) $me['user_id'], $_POST['proof'] ?? '');
        if (!$claimErrors) {
            flash('success', 'Your claim was sent. The International Exchange Office will check it and notify you.');
            redirect('item.php?id=' . $itemId);
        }
    } elseif ($action === 'delete' && ($isOwner || is_admin())) {
        Item::delete($itemId);
        flash('success', 'The item was deleted.');
        redirect(is_admin() && !$isOwner ? 'admin/items.php' : 'dashboard.php');
    } elseif ($action === 'resolve' && $isOwner && $item['type'] === 'lost') {
        Item::setStatus($itemId, 'returned');
        flash('success', 'Great news! Your report is now closed.');
        redirect('item.php?id=' . $itemId);
    } elseif ($action === 'returned' && is_admin()) {
        Item::setStatus($itemId, 'returned');
        flash('success', 'Item marked as returned to its owner.');
        redirect('item.php?id=' . $itemId);
    }
}

$photos   = Item::photos($itemId);
$matches  = ($isOwner || is_admin()) && in_array($item['status'], ['open', 'claimed'], true) ? Item::findMatches($item) : [];
$claims   = is_admin() ? Claim::forItem($itemId) : [];
$myClaim  = null;
if ($me) {
    foreach (Claim::byUser((int) $me['user_id']) as $c) {
        if ((int) $c['item_id'] === $itemId) {
            $myClaim = $c;
        }
    }
}
$cannotClaim = $me ? Claim::cannotClaimReason($item, (int) $me['user_id']) : null;

$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';
?>
<p><a href="<?= e(url('search.php?type=' . $item['type'])) ?>">← Back to <?= $item['type'] === 'lost' ? 'lost reports' : 'found items' ?></a></p>

<div class="detail">
    <div class="gallery card">
        <?php if ($photos): ?>
            <?php foreach ($photos as $p): ?>
                <img src="<?= e(photo_url($p['file_path'])) ?>" alt="Photo of <?= e($item['title']) ?>">
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-photo big"><?= e(mb_strtoupper(mb_substr($item['category'], 0, 1))) ?></div>
            <p class="muted center"><?= $item['type'] === 'lost' ? 'Lost reports have no photo.' : 'No photo was uploaded.' ?></p>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="badges"><?= type_badge($item['type']) ?> <?= status_badge($item['status']) ?></div>
        <h1><?= e($item['title']) ?></h1>
        <p class="description"><?= nl2br(e($item['description'])) ?></p>
        <dl class="facts">
            <dt>Category</dt><dd><?= e($item['category']) ?></dd>
            <dt>Location</dt><dd><?= e($item['location']) ?></dd>
            <dt><?= $item['type'] === 'lost' ? 'Date lost' : 'Date found' ?></dt><dd><?= e(format_date($item['event_date'])) ?></dd>
            <?php if ($item['type'] === 'found' && $item['storage_place']): ?>
                <dt>Kept at</dt><dd><?= e($item['storage_place']) ?></dd>
            <?php endif; ?>
            <dt>Reported</dt><dd><?= e(format_date($item['created_at'])) ?></dd>
            <?php if (is_admin()): ?>
                <dt>Reporter</dt>
                <dd><?= e($item['reporter_name']) ?> · <?= e($item['reporter_email']) ?><?= $item['reporter_phone'] ? ' · ' . e($item['reporter_phone']) : '' ?></dd>
            <?php endif; ?>
        </dl>

        <?php if ($isOwner || is_admin()): ?>
            <div class="actions">
                <a class="btn btn-outline btn-small" href="<?= e(url('edit_item.php?id=' . $itemId)) ?>">Edit</a>
                <?php if ($isOwner && $item['type'] === 'lost' && $item['status'] !== 'returned'): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resolve">
                        <button class="btn btn-small btn-success" type="submit">I got it back</button></form>
                <?php endif; ?>
                <?php if (is_admin() && $item['type'] === 'found' && $item['status'] === 'claimed' && Claim::hasApprovedClaim($itemId)): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="returned">
                        <button class="btn btn-small btn-success" type="submit">Mark as collected by owner</button></form>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Delete this item permanently?');"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <button class="btn btn-small btn-danger" type="submit">Delete</button></form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($item['type'] === 'found' && !$isOwner): ?>
<section class="card" id="claim">
    <h2>Is this yours?</h2>
    <?php if (!$me): ?>
        <p><a class="btn" href="<?= e(url('login.php?next=' . urlencode(url('item.php?id=' . $itemId)))) ?>">Log in to claim this item</a></p>
    <?php elseif ($myClaim): ?>
        <p>You claimed this item on <?= e(format_date($myClaim['submitted_at'])) ?>. Status: <?= status_badge($myClaim['status']) ?></p>
        <?php if ($myClaim['status'] === 'approved'): ?>
            <div class="alert alert-success">Approved! Collect the item at the International Exchange Office with your student ID.</div>
        <?php endif; ?>
        <?php if ($myClaim['admin_note']): ?><p class="muted">Note from the office: <?= e($myClaim['admin_note']) ?></p><?php endif; ?>
    <?php elseif ($cannotClaim): ?>
        <p class="muted"><?= e($cannotClaim) ?></p>
    <?php else: ?>
        <p class="muted">Describe something only the owner would know: marks, contents, lock-screen picture, serial number… The office compares it with the item before handing it over.</p>
        <?php if ($claimErrors): ?>
            <div class="alert alert-error"><?php foreach ($claimErrors as $err) echo e($err) . '<br>'; ?></div>
        <?php endif; ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="claim">
            <label>Proof of ownership
                <textarea name="proof" rows="3" required minlength="20"><?= old($_POST, 'proof') ?></textarea>
            </label>
            <button class="btn" type="submit">Claim this item</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($matches): ?>
<section>
    <div class="section-head"><h2>Possible matches</h2>
        <span class="muted">Same category and place, within <?= MATCH_DAYS ?> days</span></div>
    <div class="grid"><?php foreach ($matches as $m) echo item_card($m); ?></div>
</section>
<?php endif; ?>

<?php if (is_admin() && $claims): ?>
<section class="card">
    <h2>Claims for this item</h2>
    <table class="table">
        <thead><tr><th>Claimant</th><th>Proof of ownership</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($claims as $c): ?>
            <tr>
                <td><?= e($c['claimant_name']) ?><br><span class="muted"><?= e($c['claimant_email']) ?></span></td>
                <td><?= nl2br(e($c['proof_description'])) ?></td>
                <td><?= e(format_date($c['submitted_at'])) ?></td>
                <td><?= status_badge($c['status']) ?></td>
                <td><?php if ($c['status'] === 'pending'): ?><a href="<?= e(url('admin/claims.php')) ?>">Review</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
