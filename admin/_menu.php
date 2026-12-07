<?php
/** Sub-navigation shown on every admin page. */
$adminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$pendingClaims = Item::stats()['pending'];
$links = [
    'index.php'  => 'Overview',
    'claims.php' => 'Claims' . ($pendingClaims ? " ($pendingClaims)" : ''),
    'items.php'  => 'Items',
    'users.php'  => 'Users',
    'lists.php'  => 'Categories & locations',
];
?>
<nav class="admin-menu">
    <?php foreach ($links as $file => $label): ?>
        <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $adminPage === $file ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
