<?php
/** US-06 / FR-08: the admin approves or rejects claims. */
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $claimId = (int) ($_POST['claim_id'] ?? 0);
    $note    = $_POST['note'] ?? '';
    $error   = match ($_POST['action'] ?? '') {
        'approve' => Claim::approve($claimId, (int) $admin['user_id'], $note),
        'reject'  => Claim::reject($claimId, (int) $admin['user_id'], $note),
        default   => 'Unknown action.',
    };
    if ($error) {
        flash('error', $error);
    } else {
        flash('success', $_POST['action'] === 'approve'
            ? 'Claim approved. The owner was notified; other pending claims for this item were rejected.'
            : 'Claim rejected. The user was notified.');
    }
    redirect('admin/claims.php?status=' . urlencode($_GET['status'] ?? 'pending'));
}

$status = in_array($_GET['status'] ?? 'pending', ['pending', 'approved', 'rejected', 'all'], true) ? ($_GET['status'] ?? 'pending') : 'pending';
$claims = Claim::all($status === 'all' ? null : $status);

$pageTitle = 'Claims';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_menu.php';
?>
<h1>Claims</h1>
<div class="tabs">
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
        <a href="<?= e(url('admin/claims.php?status=' . $key)) ?>" class="<?= $status === $key ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$claims): ?>
    <p class="card empty">No <?= $status === 'all' ? '' : e($status) ?> claims.</p>
<?php endif; ?>

<?php foreach ($claims as $c): $item = Item::find((int) $c['item_id']); ?>
    <article class="card claim" id="claim-<?= $c['claim_id'] ?>">
        <div class="claim-item">
            <?php if ($item && $item['photo']): ?>
                <img src="<?= e(photo_url($item['photo'])) ?>" alt="">
            <?php else: ?>
                <div class="no-photo"><?= e(mb_strtoupper(mb_substr($item['category'] ?? '?', 0, 1))) ?></div>
            <?php endif; ?>
            <div>
                <h3><a href="<?= e(url('item.php?id=' . $c['item_id'])) ?>"><?= e($c['item_title']) ?></a></h3>
                <?php if ($item): ?>
                    <p class="muted"><?= e($item['category']) ?> · <?= e($item['location']) ?> · found <?= e(format_date($item['event_date'])) ?></p>
                    <p class="small"><strong>Finder’s description:</strong> <?= e($item['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="claim-proof">
            <p><strong><?= e($c['claimant_name']) ?></strong> · <?= e($c['claimant_email']) ?><?= $c['claimant_phone'] ? ' · ' . e($c['claimant_phone']) : '' ?></p>
            <p class="muted">Claimed <?= e(format_date($c['submitted_at'])) ?> <?= status_badge($c['status']) ?></p>
            <blockquote><?= nl2br(e($c['proof_description'])) ?></blockquote>
            <?php if ($c['status'] === 'pending'): ?>
                <form method="post" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="claim_id" value="<?= $c['claim_id'] ?>">
                    <input type="text" name="note" placeholder="Note to the student (optional)" maxlength="200">
                    <div class="actions">
                        <button class="btn btn-success" name="action" value="approve" type="submit">Approve — proof matches</button>
                        <button class="btn btn-danger" name="action" value="reject" type="submit">Reject</button>
                    </div>
                </form>
            <?php elseif ($c['admin_note']): ?>
                <p class="muted">Note: <?= e($c['admin_note']) ?></p>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
