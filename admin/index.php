<?php
/** Admin overview: numbers, claims waiting for review, and the 90-day archive job. */
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'archive') {
    verify_csrf();
    $n = Item::archiveOld();
    flash('success', "$n item(s) older than " . ARCHIVE_DAYS . ' days were archived.');
    redirect('admin/index.php');
}

$stats   = Item::stats();
$pending = array_slice(Claim::all('pending'), 0, 5);

$pageTitle = 'Admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_menu.php';
?>
<h1>International Exchange Office</h1>

<div class="stats">
    <div class="stat card"><strong><?= $stats['pending'] ?></strong><span>claims to review</span></div>
    <div class="stat card"><strong><?= $stats['found'] ?></strong><span>found items in storage</span></div>
    <div class="stat card"><strong><?= $stats['lost'] ?></strong><span>open lost reports</span></div>
    <div class="stat card"><strong><?= $stats['returned'] ?></strong><span>items returned</span></div>
    <div class="stat card"><strong><?= $stats['users'] ?></strong><span>registered users</span></div>
</div>

<section class="card">
    <div class="section-head">
        <h2>Claims waiting for review</h2>
        <a href="<?= e(url('admin/claims.php')) ?>">All claims →</a>
    </div>
    <?php if ($pending): ?>
        <table class="table">
            <thead><tr><th>Item</th><th>Claimant</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pending as $c): ?>
                <tr>
                    <td><a href="<?= e(url('item.php?id=' . $c['item_id'])) ?>"><?= e($c['item_title']) ?></a></td>
                    <td><?= e($c['claimant_name']) ?></td>
                    <td><?= e(format_date($c['submitted_at'])) ?></td>
                    <td><a class="btn btn-small" href="<?= e(url('admin/claims.php#claim-' . $c['claim_id'])) ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">No claims are waiting. </p>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Housekeeping</h2>
    <p class="muted">Open items whose date is more than <?= ARCHIVE_DAYS ?> days ago are moved to the archive (FR-09). On a real server this runs every night as a cron job.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="archive">
        <button class="btn btn-outline" type="submit">Archive old items now</button></form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
