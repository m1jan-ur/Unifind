<?php
/**
 * Loaded at the top of every page: configuration, classes, session and helper functions.
 */
require_once __DIR__ . '/../config/config.php';

spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/../classes/' . basename($class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
