<?php
/** FR-11: the admin manages the category and location lists. */
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $kind  = ($_POST['kind'] ?? '') === 'location' ? 'location' : 'category';
    $error = ($_POST['action'] ?? '') === 'delete'
        ? Lookup::delete($kind, (int) ($_POST['id'] ?? 0))
        : Lookup::add($kind, $_POST['name'] ?? '');
    $error ? flash('error', $error) : flash('success', 'List updated.');
    redirect('admin/lists.php');
}

$lists = ['category' => Lookup::categories(), 'location' => Lookup::locations()];
$pageTitle = 'Categories & locations';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_menu.php';
?>
<h1>Categories &amp; locations</h1>
<div class="dash">
<?php foreach ($lists as $kind => $rows): ?>
    <section class="card">
        <h2><?= $kind === 'category' ? 'Categories' : 'Campus locations' ?></h2>
        <ul class="plain-list">
            <?php foreach ($rows as $r): ?>
                <li>
                    <span><?= e($r['name']) ?></span>
                    <form method="post"><?= csrf_field() ?>
                        <input type="hidden" name="kind" value="<?= $kind ?>">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="link-button danger" name="action" value="delete">Remove</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="kind" value="<?= $kind ?>">
            <input type="text" name="name" placeholder="Add <?= $kind ?>…" required maxlength="60">
            <button class="btn btn-small" name="action" value="add">Add</button>
        </form>
    </section>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
