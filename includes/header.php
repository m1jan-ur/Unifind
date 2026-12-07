<?php
/** Page header + navigation (View layer). $pageTitle can be set by the page. */
$me     = current_user();
$unread = $me ? Notification::unreadCount((int) $me['user_id']) : 0;
$here   = basename($_SERVER['SCRIPT_NAME'] ?? '');
$inAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Home') . ' · ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">U</span>
            <span><?= e(APP_NAME) ?><small>Lost &amp; Found</small></span>
        </a>
        <nav class="nav-links">
            <a href="<?= e(url('search.php')) ?>" class="<?= $here === 'search.php' ? 'active' : '' ?>">Search</a>
            <a href="<?= e(url('report.php?type=lost')) ?>">Report lost</a>
            <a href="<?= e(url('report.php?type=found')) ?>">Report found</a>
            <?php if ($me): ?>
                <a href="<?= e(url('dashboard.php')) ?>" class="<?= $here === 'dashboard.php' ? 'active' : '' ?>">
                    My dashboard<?php if ($unread): ?> <span class="count"><?= $unread ?></span><?php endif; ?>
                </a>
                <?php if ($me['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>" class="<?= $inAdmin ? 'active' : '' ?>">Admin</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="link-button" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Log in</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-small">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
