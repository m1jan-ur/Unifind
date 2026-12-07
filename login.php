<?php
/** FR-02: log in. */
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = null;
$next  = $_GET['next'] ?? $_POST['next'] ?? '';
// Only allow redirects back into this site.
if (!str_starts_with($next, BASE_URL . '/') || str_contains($next, '//')) {
    $next = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $result = User::attemptLogin($_POST['email'] ?? '', $_POST['password'] ?? '');
    if (is_string($result)) {
        $error = $result;
    } else {
        session_regenerate_id(true);           // prevents session fixation
        $_SESSION['user_id'] = (int) $result['user_id'];
        flash('success', 'Welcome back, ' . $result['name'] . '!');
        if ($next !== '') {
            header('Location: ' . $next);
            exit;
        }
        redirect($result['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>University e-mail
            <input type="email" name="email" value="<?= old($_POST, 'email') ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
    <p class="muted center">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
