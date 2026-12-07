<?php
/**
 * Helper functions used by every page.
 */

/** Escape text before printing it in HTML (prevents XSS). */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/** Build a link inside the project, e.g. url('search.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// ---------------- Flash messages (shown once on the next page) ----------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------------- CSRF protection (NFR-01) ----------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if a POST form does not carry the right token. */
function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Please go back, reload the page and try again.');
    }
}

// ---------------- Login and roles (FR-02) ----------------

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id']) ? User::findById((int) $_SESSION['user_id']) : null;
        if ($user && (int) $user['is_blocked'] === 1) {
            $_SESSION = [];
            $user = null;
        }
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in first.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $user;
}

/** Admin pages call this; students get HTTP 403 Forbidden (test case TC-09). */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        require __DIR__ . '/header.php';
        echo '<section class="card narrow"><h1>403 Forbidden</h1><p>This page is only for the International Exchange Office.</p></section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}

// ---------------- Small display helpers ----------------

function format_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '';
}

function status_badge(string $status): string
{
    $labels = [
        'open' => 'Open', 'claimed' => 'Claimed', 'returned' => 'Returned', 'archived' => 'Archived',
        'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
    ];
    return '<span class="badge badge-' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

function type_badge(string $type): string
{
    return '<span class="badge badge-' . e($type) . '">' . ($type === 'lost' ? 'Lost' : 'Found') . '</span>';
}

function photo_url(?string $fileName): ?string
{
    return $fileName ? UPLOAD_URL . rawurlencode(basename($fileName)) : null;
}

/** Keep the value a user typed when a form is shown again after an error. */
function old(array $source, string $key, string $default = ''): string
{
    return e($source[$key] ?? $default);
}

/** Item card used on the home page, search results and dashboard. */
function item_card(array $item): string
{
    $img = photo_url($item['photo'] ?? null);
    $media = $img
        ? '<img src="' . e($img) . '" alt="' . e($item['title']) . '">'
        : '<div class="no-photo">' . e(mb_strtoupper(mb_substr($item['category'], 0, 1))) . '</div>';
    return '<a class="item-card" href="' . e(url('item.php?id=' . $item['item_id'])) . '">'
        . '<div class="item-media">' . $media . '</div>'
        . '<div class="item-body">'
        . '<div class="badges">' . type_badge($item['type']) . ' ' . status_badge($item['status']) . '</div>'
        . '<h3>' . e($item['title']) . '</h3>'
        . '<p class="meta">' . e($item['category']) . ' · ' . e($item['location']) . '</p>'
        . '<p class="meta">' . ($item['type'] === 'lost' ? 'Lost on ' : 'Found on ') . e(format_date($item['event_date'])) . '</p>'
        . '</div></a>';
}
