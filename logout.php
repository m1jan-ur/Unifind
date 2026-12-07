<?php
/** Log out (POST only, with CSRF token). */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();

$_SESSION = [];
session_regenerate_id(true);
flash('info', 'You have been logged out.');
redirect('index.php');
