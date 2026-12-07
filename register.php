<?php
/** US-01 / FR-01: create an account with a university e-mail address. */
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $errors = User::validateRegistration($_POST);
    if (!$errors) {
        $userId = User::register($_POST);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        flash('success', 'Welcome to ' . APP_NAME . '! Your account is ready.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h1>Create your account</h1>
    <p class="muted">Only students and staff with an <strong>@<?= e(ALLOWED_EMAIL_DOMAIN) ?></strong> e-mail can join.</p>

    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Full name
            <input type="text" name="name" value="<?= old($_POST, 'name') ?>" required maxlength="100">
        </label>
        <label>University e-mail
            <input type="email" name="email" value="<?= old($_POST, 'email') ?>" required placeholder="you@<?= e(ALLOWED_EMAIL_DOMAIN) ?>">
        </label>
        <label>Phone <span class="muted">(optional, only the office can see it)</span>
            <input type="tel" name="phone" value="<?= old($_POST, 'phone') ?>" maxlength="30">
        </label>
        <div class="row">
            <label>Password
                <input type="password" name="password" required minlength="8">
            </label>
            <label>Repeat password
                <input type="password" name="password_confirm" required minlength="8">
            </label>
        </div>
        <p class="hint">At least 8 characters with a letter and a number.</p>
        <button class="btn btn-block" type="submit">Create account</button>
    </form>
    <p class="muted center">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
