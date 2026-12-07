<?php
/**
 * UniFind configuration.
 * Change these values to match your XAMPP / server setup.
 */

// ---- Database (XAMPP default: user "root", empty password) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'unifind');
define('DB_USER', 'root');
define('DB_PASS', '');
// The UNIFIND_DSN environment variable is only used by the automated tests.
define('DB_DSN', getenv('UNIFIND_DSN') ?: 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4');

// ---- Application ----
define('APP_NAME', 'UniFind');
// URL path of the project folder. If you copy the folder to C:\xampp\htdocs\unifind
// the site is http://localhost/unifind/ and BASE_URL is '/unifind'.
define('BASE_URL', '/unifind');

// Only university e-mail addresses may register (FR-01).
define('ALLOWED_EMAIL_DOMAIN', 'deu.ac.kr');

// ---- Business rules ----
define('MAX_PHOTOS', 3);                    // FR-04: up to 3 photos per found item
define('MAX_PHOTO_SIZE', 5 * 1024 * 1024);  // FR-04: 5 MB each
define('MATCH_DAYS', 7);                    // FR-06: match lost/found items within 7 days
define('ARCHIVE_DAYS', 90);                 // FR-09: archive open items after 90 days
define('ITEMS_PER_PAGE', 12);

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

date_default_timezone_set('Asia/Seoul');
